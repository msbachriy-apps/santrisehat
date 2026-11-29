<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PendaftaranStatus;
use App\Http\Requests\AdmisiRawatInapRequest;
use App\Http\Requests\CatatVisitRequest;
use App\Http\Requests\CheckoutRawatInapRequest;
use App\Models\MasterObat;
use App\Models\MasterTindakan;
use App\Models\Pendaftaran;
use App\Models\RawatInap;
use App\Models\User;
use App\Services\InpatientService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RawatInapController extends Controller
{
    public function __construct(
        protected InpatientService $inpatientService
    ) {}

    /**
     * Display bed occupancy monitoring, active hospitalized santri, and checkout history.
     */
    public function index(Request $request): View|JsonResponse
    {
        $monitoring = $this->inpatientService->getMonitoringKamar();
        $tab = $request->input('tab', 'aktif');
        $search = trim((string) $request->input('q', ''));

        // Riwayat pasien selesai rawat inap
        $historyQuery = RawatInap::query()
            ->where('status', 'SELESAI')
            ->with(['santri', 'pendaftaran', 'penanggungJawab'])
            ->orderBy('tanggal_keluar', 'desc');

        if ($search !== '') {
            $historyQuery->whereHas('santri', function ($q) use ($search): void {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('no_rm', 'like', "%{$search}%")
                    ->orWhere('no_induk', 'like', "%{$search}%");
            });
        }

        $history = $historyQuery->paginate(15)->withQueryString();

        $candidates = $this->getEligibleAdmissionCandidates();

        if ($request->expectsJson() && ! $request->acceptsHtml()) {
            return response()->json([
                'status' => true,
                'data' => $monitoring,
                'candidates' => $candidates,
                'antrean_masuk' => $candidates,
                'history' => $history->items(),
            ]);
        }

        $allKamars = \App\Models\MasterKamar::query()->orderBy('id_kamar', 'asc')->get();

        $masterTindakan = MasterTindakan::query()
            ->where('status', 'AKTIF')
            ->orderBy('nama_tindakan', 'asc')
            ->get();

        $masterObat = MasterObat::query()
            ->where('status', 'AKTIF')
            ->orderBy('nama_obat', 'asc')
            ->get();

        /** @var \Illuminate\Database\Eloquent\Collection<int, RawatInap> $activePatients */
        $activePatients = $monitoring['active_patients'];
        if ($search !== '') {
            $activePatients = $activePatients->filter(function ($ri) use ($search): bool {
                $nama = strtolower($ri->santri?->nama ?? '');
                $noRm = strtolower($ri->santri?->no_rm ?? '');
                $kamar = strtolower($ri->kamar ?? '');
                $bed = strtolower($ri->tempat_tidur ?? '');
                $q = strtolower($search);

                return str_contains($nama, $q) || str_contains($noRm, $q) || str_contains($kamar, $q) || str_contains($bed, $q);
            });
        }

        return view('rawat_inap.index', [
            'monitoring' => $monitoring,
            'activePatients' => $activePatients,
            'bedLayout' => $monitoring['bed_layout'],
            'summary' => $monitoring['summary'],
            'history' => $history,
            'candidates' => $candidates,
            'masterTindakan' => $masterTindakan,
            'masterObat' => $masterObat,
            'allKamars' => $allKamars,
            'activeTab' => $tab,
            'searchQuery' => $search,
        ]);
    }

    /**
     * Display admission form for an inpatient candidate.
     */
    public function create(Request $request): View
    {
        $selectedPendaftaranId = (int) $request->input('pendaftaran_id', 0);
        $selectedKamar = (string) $request->input('kamar', '');
        $selectedBed = (string) $request->input('bed', '');

        $candidates = $this->getEligibleAdmissionCandidates();

        $selectedPendaftaran = $selectedPendaftaranId > 0
            ? Pendaftaran::with(['santri', 'pemeriksaan'])->find($selectedPendaftaranId)
            : null;

        $masterTindakan = MasterTindakan::query()
            ->where('status', 'AKTIF')
            ->orderBy('nama_tindakan', 'asc')
            ->get();

        $masterObat = MasterObat::query()
            ->where('status', 'AKTIF')
            ->orderBy('nama_obat', 'asc')
            ->get();

        return view('rawat_inap.create', [
            'candidates' => $candidates,
            'selectedPendaftaran' => $selectedPendaftaran,
            'selectedKamar' => $selectedKamar,
            'selectedBed' => $selectedBed,
            'masterTindakan' => $masterTindakan,
            'masterObat' => $masterObat,
            'bedLayout' => InpatientService::DEFAULT_BED_LAYOUT,
        ]);
    }

    /**
     * Get eligible santri / pendaftaran candidates for inpatient admission.
     * Excludes patients who are currently hospitalized ('DIRAWAT') and registrations already completed / checked out.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Pendaftaran>
     */
    protected function getEligibleAdmissionCandidates(): \Illuminate\Database\Eloquent\Collection
    {
        $today = \Carbon\Carbon::now('Asia/Jakarta')->toDateString();

        return Pendaftaran::query()
            ->where(function ($q): void {
                $q->whereIn('status', [
                    PendaftaranStatus::MenungguRawatInap->value,
                    'MENUNGGU_RAWAT_INAP',
                    PendaftaranStatus::DirujukInap->value,
                    'DIRUJUK_INAP',
                ])
                ->orWhere(function ($sub): void {
                    $sub->where('status', PendaftaranStatus::SelesaiPemeriksaan->value)
                        ->whereHas('pemeriksaan', function ($p): void {
                            $p->where('keputusan_akhir', 'RAWAT_INAP')
                                ->orWhere('keputusan', 'RAWAT_INAP');
                        });
                })
                ->orWhere(function ($sub): void {
                    $sub->where('jenis_pelayanan', 'RAWAT_INAP')
                        ->whereIn('status', [
                            'MENUNGGU',
                            'MENUNGGU_PEMERIKSAAN',
                            PendaftaranStatus::MenungguPemeriksaan->value,
                        ]);
                });
            })
            ->whereNotIn('status', [
                PendaftaranStatus::Dirawat->value,
                'DIRAWAT',
                PendaftaranStatus::Selesai->value,
                'SELESAI',
                PendaftaranStatus::Batal->value,
                'BATAL',
                PendaftaranStatus::BatalKedaluwarsa->value,
                'BATAL_KEDALUWARSA',
                PendaftaranStatus::MenungguPembayaran->value,
                'MENUNGGU_PEMBAYARAN',
                PendaftaranStatus::MenungguSurat->value,
                'MENUNGGU_SURAT',
                PendaftaranStatus::MenungguObat->value,
                'MENUNGGU_OBAT',
            ])
            ->whereDoesntHave('rawatInaps')
            ->whereDoesntHave('santri.rawatInaps', function ($q) use ($today): void {
                $q->where('status', 'DIRAWAT')
                    ->orWhereDate('tanggal_masuk', $today);
            })
            ->with(['santri', 'pemeriksaan'])
            ->orderBy('id_pendaftaran', 'desc')
            ->get();
    }

    /**
     * Admit a santri into inpatient care with bed pessimistic lock.
     */
    public function admisi(AdmisiRawatInapRequest $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var array{
         *     id_pendaftaran: int,
         *     kamar: string,
         *     tempat_tidur: string,
         *     keluhan_masuk?: string|null,
         *     diagnosa_awal?: string|null,
         *     id_tindakan?: int|null,
         *     jumlah_tindakan?: int|null,
         *     tindakan_lain?: string|null,
         *     catatan_resep?: string|null
         * } $validated */
        $validated = $request->validated();

        $santriId = $request->input('santri_id') ?? $request->input('id_santri');
        if (! $santriId && ! empty($validated['id_pendaftaran'])) {
            $santriId = Pendaftaran::where('id_pendaftaran', $validated['id_pendaftaran'])->value('id_santri');
        }

        if ($santriId) {
            $sudahRawatHariIni = RawatInap::query()
                ->where('id_santri', $santriId)
                ->whereDate('tanggal_masuk', \Carbon\Carbon::now('Asia/Jakarta')->toDateString())
                ->exists();

            if ($sudahRawatHariIni) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Santri ini sudah memiliki riwayat rawat inap hari ini. Batas maksimal 1 kali rawat inap per hari.',
                    ], 422);
                }

                return back()
                    ->with('error', 'Santri ini sudah memiliki riwayat rawat inap hari ini. Batas maksimal 1 kali rawat inap per hari.')
                    ->withErrors(['id_santri' => 'Santri ini sudah memiliki riwayat rawat inap hari ini. Batas maksimal 1 kali rawat inap per hari.'])
                    ->withInput();
            }

            // Skenario A: Jika dikonfirmasi alih layanan ke Rawat Inap, ubah status rawat jalan menjadi DIRUJUK_INAP
            if ($request->boolean('konfirmasi_alih_layanan')) {
                Pendaftaran::query()
                    ->where('id_santri', $santriId)
                    ->whereDate('tanggal_daftar', \Carbon\Carbon::now('Asia/Jakarta')->toDateString())
                    ->where('jenis_pelayanan', \App\Enums\PelayananType::RawatJalan->value)
                    ->whereNotIn('status', [
                        \App\Enums\PendaftaranStatus::Batal->value,
                        \App\Enums\PendaftaranStatus::Selesai->value,
                        \App\Enums\PendaftaranStatus::DirujukInap->value,
                        'BATAL',
                        'SELESAI',
                        'DIRUJUK_INAP',
                    ])
                    ->update([
                        'status' => \App\Enums\PendaftaranStatus::DirujukInap->value,
                        'updated_by' => $user->id_user,
                    ]);
            }
        }

        $rawatInap = $this->inpatientService->admisiSantri($validated, $user);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Santri berhasil dialokasikan ke tempat tidur rawat inap.',
                'data' => $rawatInap,
            ], 201);
        }

        return redirect()->route('rawat-inap.show', $rawatInap->id_rawat_inap)
            ->with('success', "Santri {$rawatInap->santri->nama} berhasil masuk ke kamar {$rawatInap->kamar} ({$rawatInap->tempat_tidur}).");
    }

    /**
     * Record daily clinical visit / SOAP note during hospitalization.
     */
    public function visit(int $id, CatatVisitRequest $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var array{
         *     kondisi_pasien: string,
         *     tekanan_darah?: string|null,
         *     nadi?: int|null,
         *     respirasi?: int|null,
         *     suhu?: float|null,
         *     id_tindakan?: int|null,
         *     jumlah_tindakan?: int|null,
         *     tindakan_lain?: string|null,
         *     tindakan?: string|null,
         *     catatan?: string|null,
         *     catatan_resep?: string|null
         * } $validated */
        $validated = $request->validated();

        $observasi = $this->inpatientService->catatVisitHarian($id, $validated, $user);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Catatan visit dan observasi harian rawat inap berhasil disimpan.',
                'data' => $observasi,
            ], 201);
        }

        return redirect()->route('rawat-inap.show', $id)
            ->with('success', 'Catatan observasi visit medis harian berhasil dicatat.');
    }

    /**
     * Discharge / Checkout patient, recalculate room cost, and free bed.
     */
    public function checkout(int $id, CheckoutRawatInapRequest $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var array{
         *     hasil_akhir: string,
         *     catatan_keluar?: string|null
         * } $validated */
        $validated = $request->validated();

        $result = $this->inpatientService->checkoutSantri($id, $validated, $user);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Santri berhasil dicheckout dari rawat inap dan tempat tidur telah tersedia kembali.',
                'data' => $result,
            ], 200);
        }

        return redirect()->route('rawat-inap.index')
            ->with('success', 'Pasien rawat inap berhasil dicheckout. Tempat tidur telah siap dan tagihan diperbarui di kasir.');
    }

    /**
     * Cancel a pending inpatient pharmacy request before it is approved by the pharmacy.
     */
    public function batalPermintaanApotek(int $id, int $apotekId, Request $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $apotek = $this->inpatientService->batalPermintaanApotek($id, $apotekId, $user);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => "Permintaan obat {$apotek->no_apotek} berhasil dibatalkan.",
                'data' => $apotek,
            ], 200);
        }

        return redirect()->route('rawat-inap.show', $id)
            ->with('success', "Permintaan obat/alkes ({$apotek->no_apotek}) berhasil dibatalkan.");
    }

    /**
     * Show detail of an inpatient stay.
     */
    public function show(Request $request, int $id): View|JsonResponse
    {
        /** @var RawatInap $rawatInap */
        $rawatInap = RawatInap::query()
            ->with([
                'santri',
                'pendaftaran',
                'pemeriksaan',
                'tindakan',
                'penanggungJawab',
                'observasis.petugas',
                'observasis.tindakan',
                'apoteks.details.obat',
                'apoteks.petugas',
            ])
            ->findOrFail($id);

        $masterTindakan = MasterTindakan::query()
            ->where('status', 'AKTIF')
            ->orderBy('nama_tindakan', 'asc')
            ->get();

        $masterObat = MasterObat::query()
            ->where('status', 'AKTIF')
            ->orderBy('nama_obat', 'asc')
            ->get();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'data' => $rawatInap,
            ]);
        }

        return view('rawat_inap.show', [
            'rawatInap' => $rawatInap,
            'masterTindakan' => $masterTindakan,
            'masterObat' => $masterObat,
        ]);
    }

    /**
     * Store a newly created room / ward / bed.
     */
    public function storeKamar(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kamar' => ['required', 'string', 'max:100'],
            'nomor_bed' => ['nullable', 'string', 'max:50'],
            'kapasitas_bed' => ['nullable', 'integer', 'min:1', 'max:50'],
            'kategori' => ['nullable', 'string', 'in:Putra,Putri,Umum'],
            'status' => ['nullable', 'string', 'in:AKTIF,NONAKTIF,PERBAIKAN'],
            'fasilitas' => ['nullable', 'string', 'max:500'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'nama_kamar.required' => 'Nama kamar / bangsal wajib diisi.',
        ]);

        $namaKamar = trim($validated['nama_kamar']);
        $kategori = $validated['kategori'] ?? 'Putra';
        $status = $validated['status'] ?? 'AKTIF';
        $nomorBed = ! empty($validated['nomor_bed']) ? trim($validated['nomor_bed']) : null;

        // Cek apakah kamar sudah ada di database
        $existing = \App\Models\MasterKamar::where('nama_kamar', $namaKamar)->first();

        if ($existing) {
            $beds = $existing->getBedLabels();

            if ($nomorBed !== null) {
                if (in_array($nomorBed, $beds, true)) {
                    return back()
                        ->withErrors(['nomor_bed' => "Nomor bed {$nomorBed} sudah ada di dalam {$namaKamar}."])
                        ->withInput()
                        ->with('error', "Nomor bed {$nomorBed} sudah terdaftar di {$namaKamar}.");
                }

                $beds[] = $nomorBed;
            } else {
                $nextNum = count($beds) + 1;
                $beds[] = "Bed {$nextNum}";
            }

            $existing->update([
                'daftar_bed' => implode(', ', $beds),
                'kapasitas_bed' => count($beds),
                'kategori' => $kategori,
                'status' => $status,
                'fasilitas' => $validated['fasilitas'] ?? $existing->fasilitas,
                'keterangan' => $validated['keterangan'] ?? $existing->keterangan,
                'updated_by' => $request->user()?->id_user,
            ]);

            \App\Models\LogAktivitas::catat(
                'MASTER_DATA',
                "Menambahkan bed baru pada bangsal: {$namaKamar}",
                'RAWAT_INAP'
            );

            return back()->with('success', "Tempat tidur baru (" . ($nomorBed ?? 'Bed') . ") berhasil ditambahkan ke {$namaKamar}.");
        }

        // Buat kamar baru
        $kapasitas = max(1, (int) ($validated['kapasitas_bed'] ?? 1));
        $beds = [];
        if ($nomorBed !== null) {
            $beds[] = $nomorBed;
            $kapasitas = 1;
        } else {
            for ($i = 1; $i <= $kapasitas; $i++) {
                $beds[] = "Bed {$i}";
            }
        }

        $kamar = \App\Models\MasterKamar::create([
            'nama_kamar' => $namaKamar,
            'kapasitas_bed' => $kapasitas,
            'daftar_bed' => implode(', ', $beds),
            'kategori' => $kategori,
            'status' => $status,
            'fasilitas' => $validated['fasilitas'] ?? null,
            'keterangan' => $validated['keterangan'] ?? null,
            'created_by' => $request->user()?->id_user,
        ]);

        \App\Models\LogAktivitas::catat(
            'MASTER_DATA',
            "Menambahkan bangsal/kamar baru: {$kamar->nama_kamar} dengan kapasitas {$kamar->kapasitas_bed} bed",
            'RAWAT_INAP'
        );

        return back()->with('success', "Kamar {$kamar->nama_kamar} berhasil ditambahkan dengan kapasitas {$kamar->kapasitas_bed} tempat tidur.");
    }

    /**
     * Update room details (name, capacity, status, note, or specific bed).
     */
    public function updateKamar(Request $request, int $id): RedirectResponse
    {
        /** @var \App\Models\MasterKamar $kamar */
        $kamar = \App\Models\MasterKamar::findOrFail($id);

        $validated = $request->validate([
            'nama_kamar' => ['required', 'string', 'max:100', 'unique:master_kamar,nama_kamar,' . $id . ',id_kamar'],
            'kapasitas_bed' => ['nullable', 'integer', 'min:1', 'max:50'],
            'nomor_bed_lama' => ['nullable', 'string', 'max:50'],
            'nomor_bed_baru' => ['nullable', 'string', 'max:50'],
            'kategori' => ['nullable', 'string', 'in:Putra,Putri,Umum'],
            'status' => ['required', 'in:AKTIF,NONAKTIF,PERBAIKAN'],
            'fasilitas' => ['nullable', 'string', 'max:500'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $oldBed = ! empty($validated['nomor_bed_lama']) ? trim($validated['nomor_bed_lama']) : null;
        $newBed = ! empty($validated['nomor_bed_baru']) ? trim($validated['nomor_bed_baru']) : null;

        $beds = $kamar->getBedLabels();

        if ($oldBed && $newBed && $oldBed !== $newBed) {
            if (in_array($newBed, $beds, true)) {
                return back()->withErrors(['nomor_bed_baru' => "Nomor bed {$newBed} sudah ada di {$kamar->nama_kamar}."])
                    ->withInput()
                    ->with('error', "Nomor bed {$newBed} sudah terdaftar di {$kamar->nama_kamar}.");
            }

            $idx = array_search($oldBed, $beds, true);
            if ($idx !== false) {
                $beds[$idx] = $newBed;
                RawatInap::where('kamar', $kamar->nama_kamar)
                    ->where('tempat_tidur', $oldBed)
                    ->where('status', 'DIRAWAT')
                    ->update(['tempat_tidur' => $newBed]);
            }
        }

        $kapasitas = ! empty($validated['kapasitas_bed']) ? (int) $validated['kapasitas_bed'] : count($beds);

        while (count($beds) < $kapasitas) {
            $beds[] = 'Bed ' . (count($beds) + 1);
        }

        if (count($beds) > $kapasitas) {
            for ($i = count($beds) - 1; $i >= $kapasitas; $i--) {
                $checkBed = $beds[$i];
                $isOccupied = RawatInap::where('kamar', $kamar->nama_kamar)
                    ->where('tempat_tidur', $checkBed)
                    ->where('status', 'DIRAWAT')
                    ->exists();
                if ($isOccupied) {
                    return back()->with('error', "Tidak dapat memperkecil kapasitas karena {$checkBed} sedang ditempati pasien.");
                }
                array_pop($beds);
            }
        }

        $oldNama = $kamar->nama_kamar;
        $newNama = trim($validated['nama_kamar']);

        if ($oldNama !== $newNama) {
            RawatInap::where('kamar', $oldNama)
                ->where('status', 'DIRAWAT')
                ->update(['kamar' => $newNama]);
        }

        $kamar->update([
            'nama_kamar' => $newNama,
            'kapasitas_bed' => count($beds),
            'daftar_bed' => implode(', ', $beds),
            'kategori' => $validated['kategori'] ?? ($kamar->kategori ?? 'Putra'),
            'status' => $validated['status'],
            'fasilitas' => $validated['fasilitas'] ?? null,
            'keterangan' => $validated['keterangan'] ?? null,
            'updated_by' => $request->user()?->id_user,
        ]);

        \App\Models\LogAktivitas::catat(
            'MASTER_DATA',
            "Memperbarui data kamar: {$kamar->nama_kamar} (Status: {$kamar->status}, Kapasitas: {$kamar->kapasitas_bed} bed)",
            'RAWAT_INAP'
        );

        return back()->with('success', "Data kamar {$kamar->nama_kamar} berhasil diperbarui.");
    }

    /**
     * Toggle active/inactive status of a room (e.g. during renovation or sterilization).
     */
    public function toggleKamar(Request $request, int $id): RedirectResponse
    {
        /** @var \App\Models\MasterKamar $kamar */
        $kamar = \App\Models\MasterKamar::findOrFail($id);

        $newStatus = $kamar->status === 'AKTIF' ? 'NONAKTIF' : 'AKTIF';
        $kamar->update([
            'status' => $newStatus,
            'updated_by' => $request->user()?->id_user,
        ]);

        $statusText = $newStatus === 'AKTIF' ? 'diaktifkan kembali' : 'dinonaktifkan (sedang sterilisasi/renovasi)';

        \App\Models\LogAktivitas::catat(
            'MASTER_DATA',
            "Mengubah status kamar {$kamar->nama_kamar} menjadi {$newStatus}",
            'RAWAT_INAP'
        );

        return back()->with('success', "Kamar {$kamar->nama_kamar} berhasil {$statusText}.");
    }

    /**
     * Delete room or single bed if not occupied.
     */
    public function destroyKamar(Request $request, int $id): RedirectResponse
    {
        /** @var \App\Models\MasterKamar $kamar */
        $kamar = \App\Models\MasterKamar::findOrFail($id);

        $bed = $request->input('bed');
        if ($bed) {
            $isOccupied = RawatInap::query()
                ->where('kamar', $kamar->nama_kamar)
                ->where('tempat_tidur', $bed)
                ->where('status', 'DIRAWAT')
                ->exists();

            if ($isOccupied) {
                return back()->with('error', "Tempat tidur {$bed} di kamar {$kamar->nama_kamar} sedang terisi pasien aktif dan dilarang untuk dihapus.");
            }

            $beds = $kamar->getBedLabels();
            $newBeds = array_values(array_filter($beds, fn($b) => $b !== $bed));
            $kamar->update([
                'daftar_bed' => implode(', ', $newBeds),
                'kapasitas_bed' => count($newBeds),
                'updated_by' => $request->user()?->id_user,
            ]);

            \App\Models\LogAktivitas::catat(
                'MASTER_DATA',
                "Menghapus tempat tidur {$bed} di kamar {$kamar->nama_kamar}",
                'RAWAT_INAP'
            );

            return back()->with('success', "Tempat tidur {$bed} di {$kamar->nama_kamar} berhasil dihapus.");
        }

        $isUsed = RawatInap::query()
            ->where('kamar', $kamar->nama_kamar)
            ->where('status', 'DIRAWAT')
            ->exists();

        if ($isUsed) {
            return back()->with('error', "Kamar {$kamar->nama_kamar} tidak dapat dihapus karena masih ada santri yang sedang dirawat.");
        }

        $nama = $kamar->nama_kamar;
        $kamar->delete();

        \App\Models\LogAktivitas::catat(
            'MASTER_DATA',
            "Menghapus kamar {$nama}",
            'RAWAT_INAP'
        );

        return back()->with('success', "Kamar {$nama} berhasil dihapus dari sistem.");
    }
}
