<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PendaftaranStatus;
use App\Http\Requests\SimpanPemeriksaanRequest;
use App\Models\Apotek;
use App\Models\ApotekDetail;
use App\Models\MasterObat;
use App\Models\MasterPenyakit;
use App\Models\MasterTindakan;
use App\Models\Pembayaran;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\User;
use App\Services\BillingService;
use App\Services\ClinicalService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PemeriksaanController extends Controller
{
    public function __construct(
        protected ClinicalService $clinicalService,
        protected ?BillingService $billingService = null
    ) {
        $this->billingService = $billingService ?? app(BillingService::class);
    }

    /**
     * Display medical examination queue and history with filters and stats.
     */
    public function index(Request $request): View|JsonResponse
    {
        Pendaftaran::bersihkanAntreanKedaluwarsa();

        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();
        $periode = (string) $request->input('periode', '');
        $legacyTanggal = $request->input('tanggal');

        if ($periode === '') {
            if ($request->filled('tanggal_mulai') || $request->filled('tanggal_selesai') || ($legacyTanggal && $legacyTanggal !== $today)) {
                $periode = 'custom';
            } else {
                $periode = 'hari_ini';
            }
        }

        if (! in_array($periode, ['hari_ini', 'minggu_ini', 'bulan_ini', 'custom'], true)) {
            $periode = 'hari_ini';
        }

        switch ($periode) {
            case 'minggu_ini':
                $startDate = $now->copy()->startOfWeek()->toDateString();
                $endDate = $now->copy()->endOfWeek()->toDateString();
                break;
            case 'bulan_ini':
                $startDate = $now->copy()->startOfMonth()->toDateString();
                $endDate = $now->copy()->endOfMonth()->toDateString();
                break;
            case 'custom':
                $startDate = (string) ($request->input('tanggal_mulai') ?: ($legacyTanggal ?: $today));
                $endDate = (string) ($request->input('tanggal_selesai') ?: $startDate);
                if ($startDate > $endDate) {
                    [$startDate, $endDate] = [$endDate, $startDate];
                }
                break;
            case 'hari_ini':
            default:
                $startDate = $today;
                $endDate = $today;
                break;
        }

        $date = $startDate;
        $search = trim((string) $request->input('q', ''));
        $tab = $request->input('tab', 'antrean');

        // Antrean Pasien Menunggu Poli / Dokter (Carry-Over aktif dari kemarin tetap tampil pada mode Hari Ini)
        $antreanQuery = Pendaftaran::query()
            ->with(['santri'])
            ->where(function ($q) use ($periode, $startDate, $endDate, $today): void {
                if ($periode === 'hari_ini' && $startDate === $today && $endDate === $today) {
                    $q->whereDate('tanggal_daftar', $today)
                        ->orWhereDate('created_at', $today)
                        ->orWhereIn('status', [
                            'MENUNGGU',
                            'DIPERIKSA',
                            'MENUNGGU_PEMERIKSAAN',
                            PendaftaranStatus::MenungguPemeriksaan->value,
                        ]);
                } else {
                    $q->where(function ($sub) use ($startDate, $endDate): void {
                        $sub->whereBetween('tanggal_daftar', [$startDate, $endDate])
                            ->orWhereBetween('created_at', ["{$startDate} 00:00:00", "{$endDate} 23:59:59"]);
                    });
                }
            })
            ->whereIn('status', [
                'MENUNGGU',
                'DIPERIKSA',
                'MENUNGGU_PEMERIKSAAN',
                PendaftaranStatus::MenungguPemeriksaan->value,
            ])
            ->where('jenis_pelayanan', '!=', 'RAWAT_INAP')
            ->orderBy('tanggal_daftar', 'desc')
            ->orderBy('jam_daftar', 'desc')
            ->orderBy('id_pendaftaran', 'desc');

        if ($search !== '') {
            $antreanQuery->where(function ($sub) use ($search): void {
                $sub->where('nomor_antrean', 'like', "%{$search}%")
                    ->orWhere('keluhan_awal', 'like', "%{$search}%")
                    ->orWhereHas('santri', function ($q) use ($search): void {
                        $q->where('nama', 'like', "%{$search}%")
                            ->orWhere('no_rm', 'like', "%{$search}%")
                            ->orWhere('no_induk', 'like', "%{$search}%")
                            ->orWhere('asrama', 'like', "%{$search}%")
                            ->orWhere('kamar', 'like', "%{$search}%");
                    });
            });
        }

        $antrean = $antreanQuery->get();

        // Riwayat Pemeriksaan Terpilih
        $riwayatQuery = Pemeriksaan::query()
            ->whereDate('tanggal_pemeriksaan', '>=', $startDate)
            ->whereDate('tanggal_pemeriksaan', '<=', $endDate)
            ->with(['santri', 'pendaftaran', 'penyakit', 'tindakan', 'dokter'])
            ->orderBy('id_pemeriksaan', 'desc');

        if ($search !== '') {
            $riwayatQuery->where(function ($sub) use ($search): void {
                $sub->where('diagnosis', 'like', "%{$search}%")
                    ->orWhere('terapi', 'like', "%{$search}%")
                    ->orWhere('resep_obat', 'like', "%{$search}%")
                    ->orWhere('anamnesa', 'like', "%{$search}%")
                    ->orWhereHas('santri', function ($q) use ($search): void {
                        $q->where('nama', 'like', "%{$search}%")
                            ->orWhere('no_rm', 'like', "%{$search}%")
                            ->orWhere('no_induk', 'like', "%{$search}%")
                            ->orWhere('asrama', 'like', "%{$search}%")
                            ->orWhere('kamar', 'like', "%{$search}%");
                    })
                    ->orWhereHas('pendaftaran', function ($q) use ($search): void {
                        $q->where('nomor_antrean', 'like', "%{$search}%")
                            ->orWhere('keluhan_awal', 'like', "%{$search}%");
                    })
                    ->orWhereHas('penyakit', function ($q) use ($search): void {
                        $q->where('nama_penyakit', 'like', "%{$search}%")
                            ->orWhere('kode_icd', 'like', "%{$search}%");
                    })
                    ->orWhereHas('tindakan', function ($q) use ($search): void {
                        $q->where('nama_tindakan', 'like', "%{$search}%");
                    });
            });
        }

        $riwayat = $riwayatQuery->paginate(15)->withQueryString();

        // Statistik
        $totalAntrean = Pendaftaran::query()
            ->where(function ($q) use ($periode, $startDate, $endDate, $today): void {
                if ($periode === 'hari_ini' && $startDate === $today && $endDate === $today) {
                    $q->whereDate('tanggal_daftar', $today)
                        ->orWhereDate('created_at', $today)
                        ->orWhereIn('status', [
                            'MENUNGGU',
                            'DIPERIKSA',
                            'MENUNGGU_PEMERIKSAAN',
                            PendaftaranStatus::MenungguPemeriksaan->value,
                        ]);
                } else {
                    $q->where(function ($sub) use ($startDate, $endDate): void {
                        $sub->whereBetween('tanggal_daftar', [$startDate, $endDate])
                            ->orWhereBetween('created_at', ["{$startDate} 00:00:00", "{$endDate} 23:59:59"]);
                    });
                }
            })
            ->whereIn('status', [
                'MENUNGGU',
                'DIPERIKSA',
                'MENUNGGU_PEMERIKSAAN',
                PendaftaranStatus::MenungguPemeriksaan->value,
            ])
            ->where('jenis_pelayanan', '!=', 'RAWAT_INAP')
            ->count();

        $totalSelesai = Pemeriksaan::query()
            ->whereDate('tanggal_pemeriksaan', '>=', $startDate)
            ->whereDate('tanggal_pemeriksaan', '<=', $endDate)
            ->count();

        $totalRawatInap = Pemeriksaan::query()
            ->whereDate('tanggal_pemeriksaan', '>=', $startDate)
            ->whereDate('tanggal_pemeriksaan', '<=', $endDate)
            ->where('keputusan_akhir', 'RAWAT_INAP')
            ->count();

        $totalRujuk = Pemeriksaan::query()
            ->whereDate('tanggal_pemeriksaan', '>=', $startDate)
            ->whereDate('tanggal_pemeriksaan', '<=', $endDate)
            ->where('keputusan_akhir', 'RUJUK')
            ->count();

        $totalPulang = Pemeriksaan::query()
            ->whereDate('tanggal_pemeriksaan', '>=', $startDate)
            ->whereDate('tanggal_pemeriksaan', '<=', $endDate)
            ->where('keputusan_akhir', 'PULANG')
            ->count();

        $totalDialihkanSurat = $totalRujuk + $totalPulang;

        if ($request->expectsJson() && ! $request->acceptsHtml()) {
            return response()->json([
                'status' => true,
                'data' => $antrean,
                'total' => $antrean->count(),
                'riwayat' => $riwayat->items(),
                'stats' => [
                    'menunggu' => $totalAntrean,
                    'selesai' => $totalSelesai,
                    'rawat_inap' => $totalRawatInap,
                    'dialihkan_surat' => $totalDialihkanSurat,
                    'rujuk' => $totalRujuk,
                    'pulang' => $totalPulang,
                ],
            ]);
        }

        return view('pemeriksaan.index', [
            'antrean' => $antrean,
            'riwayat' => $riwayat,
            'selectedDate' => $date,
            'periode' => $periode,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'searchQuery' => $search,
            'activeTab' => $tab,
            'totalAntrean' => $totalAntrean,
            'totalSelesai' => $totalSelesai,
            'totalRawatInap' => $totalRawatInap,
            'totalDialihkanSurat' => $totalDialihkanSurat,
            'totalRujuk' => $totalRujuk,
            'totalPulang' => $totalPulang,
        ]);
    }

    /**
     * Display examination form for a queued registration.
     */
    public function create(Request $request, int $id): View|RedirectResponse
    {
        /** @var Pendaftaran $pendaftaran */
        $pendaftaran = Pendaftaran::query()
            ->with(['santri'])
            ->findOrFail($id);

        if ($pendaftaran->pemeriksaan()->exists()) {
            return redirect()->route('pemeriksaan.show', $pendaftaran->pemeriksaan->id_pemeriksaan)
                ->with('info', 'Pasien ini telah selesai diperiksa.');
        }

        $masterPenyakit = MasterPenyakit::query()
            ->where('status', 'AKTIF')
            ->orderBy('nama_penyakit', 'asc')
            ->get();

        $masterTindakan = MasterTindakan::query()
            ->where('status', 'AKTIF')
            ->orderBy('nama_tindakan', 'asc')
            ->get();

        $masterObat = MasterObat::query()
            ->where('status', 'AKTIF')
            ->where('stok', '>', 0)
            ->orderBy('nama_obat', 'asc')
            ->get();

        // Riwayat pemeriksaan pasien sebelumnya
        $riwayatMedis = Pemeriksaan::query()
            ->where('id_santri', $pendaftaran->id_santri)
            ->with(['penyakit', 'tindakan', 'dokter'])
            ->orderBy('tanggal_pemeriksaan', 'desc')
            ->limit(5)
            ->get();

        $inpatientService = app(\App\Services\InpatientService::class);
        $monitoringKamar = $inpatientService->getMonitoringKamar();
        $masterKamars = \App\Models\MasterKamar::query()
            ->orderBy('id_kamar', 'asc')
            ->get();

        $bedLayoutJs = [];
        foreach ($monitoringKamar['bed_layout'] as $kamar => $beds) {
            $bedLayoutJs[$kamar] = array_map(function ($b) {
                return [
                    'tempat_tidur' => $b['tempat_tidur'],
                    'status' => $b['status'],
                    'kategori' => $b['kategori'] ?? 'Putra',
                    'pasien_nama' => $b['pasien']?->santri?->nama ?? null,
                    'pasien_norm' => $b['pasien']?->santri?->no_rm ?? null,
                ];
            }, $beds);
        }

        return view('pemeriksaan.create', [
            'pendaftaran' => $pendaftaran,
            'santri' => $pendaftaran->santri,
            'masterPenyakit' => $masterPenyakit,
            'masterTindakan' => $masterTindakan,
            'masterObat' => $masterObat,
            'riwayatMedis' => $riwayatMedis,
            'bedLayout' => $monitoringKamar['bed_layout'],
            'bedLayoutJs' => $bedLayoutJs,
            'summaryKamar' => $monitoringKamar['summary'],
            'masterKamars' => $masterKamars,
        ]);
    }

    /**
     * Store doctor examination result, diagnoses, treatments, and prescriptions.
     */
    public function store(SimpanPemeriksaanRequest $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var array{
         *     id_pendaftaran: int,
         *     keluhan: string,
         *     keluhan_utama?: string|null,
         *     tekanan_darah?: string|null,
         *     nadi?: int|null,
         *     respirasi?: int|null,
         *     suhu?: float|null,
         *     id_penyakit?: int|null,
         *     diagnosa?: string|null,
         *     diagnosa_lain?: string|null,
         *     id_tindakan?: int|null,
         *     tindakan_lain?: string|null,
         *     jumlah_tindakan?: int,
         *     catatan?: string|null,
         *     keputusan_akhir?: string,
         *     resep_items?: array<int, array{id_obat: int, qty: int, aturan_pakai?: string|null, keterangan?: string|null}>
         * } $validated */
        $validated = $request->validated();

        $pemeriksaan = $this->clinicalService->simpanPemeriksaan($validated, $user);

        \App\Models\LogAktivitas::catat(
            'PEMERIKSAAN',
            'Menyimpan pemeriksaan rekam medis santri ' . ($pemeriksaan->santri->nama ?? '') . ' (' . ($pemeriksaan->no_pemeriksaan ?? '') . ') - Keputusan: ' . ($pemeriksaan->keputusan_akhir ?? 'RAWAT_JALAN'),
            'PEMERIKSAAN',
            ['id_pemeriksaan' => $pemeriksaan->id_pemeriksaan, 'no_pemeriksaan' => $pemeriksaan->no_pemeriksaan]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Hasil pemeriksaan medis dan resep berhasil disimpan.',
                'data' => $pemeriksaan,
            ], 201);
        }

        return redirect()->route('pemeriksaan.index')
            ->with('success', "Pemeriksaan pasien {$pemeriksaan->santri->nama} berhasil disimpan ({$pemeriksaan->no_pemeriksaan}).");
    }

    /**
     * Display the specified examination details.
     */
    public function show(Request $request, int $id): View|JsonResponse
    {
        /** @var Pemeriksaan $pemeriksaan */
        $pemeriksaan = Pemeriksaan::query()
            ->with(['santri', 'pendaftaran', 'penyakit', 'tindakan', 'dokter', 'rawatInap', 'surats', 'pembayarans', 'apoteks.details.obat'])
            ->findOrFail($id);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'data' => $pemeriksaan,
            ]);
        }

        return view('pemeriksaan.show', [
            'pemeriksaan' => $pemeriksaan,
        ]);
    }

    /**
     * Show form for editing / correcting examination record.
     */
    public function edit(int $id): View|RedirectResponse
    {
        /** @var Pemeriksaan $pemeriksaan */
        $pemeriksaan = Pemeriksaan::query()
            ->with(['santri', 'pendaftaran', 'penyakit', 'tindakan', 'dokter', 'pembayarans', 'apoteks.details.obat'])
            ->findOrFail($id);

        /** @var Pembayaran|null $pembayaran */
        $pembayaran = Pembayaran::query()
            ->where('id_pemeriksaan', $pemeriksaan->id_pemeriksaan)
            ->orWhere('id_pendaftaran', $pemeriksaan->id_pendaftaran)
            ->first();

        if ($pembayaran && $pembayaran->status === 'LUNAS') {
            return redirect()->route('pemeriksaan.show', $pemeriksaan->id_pemeriksaan)
                ->with('error', 'Pemeriksaan tidak dapat diedit karena tagihan kasir telah berstatus LUNAS.');
        }

        /** @var Apotek|null $apotek */
        $apotek = Apotek::query()
            ->where('id_pemeriksaan', $pemeriksaan->id_pemeriksaan)
            ->first();

        if ($pemeriksaan->status_obat === 'SUDAH_DISERAHKAN' || ($apotek && $apotek->status === 'SUDAH_DISERAHKAN')) {
            return redirect()->route('pemeriksaan.show', $pemeriksaan->id_pemeriksaan)
                ->with('error', 'Pemeriksaan tidak dapat diedit karena obat telah diserahkan oleh Apoteker.');
        }

        $penyakitList = MasterPenyakit::query()
            ->where('status', 'AKTIF')
            ->orderBy('nama_penyakit', 'asc')
            ->get();

        $tindakanList = MasterTindakan::query()
            ->where('status', 'AKTIF')
            ->orderBy('nama_tindakan', 'asc')
            ->get();

        $obatList = MasterObat::query()
            ->where('status', 'AKTIF')
            ->where('stok', '>', 0)
            ->orderBy('nama_obat', 'asc')
            ->get();

        return view('pemeriksaan.edit', [
            'pemeriksaan' => $pemeriksaan,
            'penyakitList' => $penyakitList,
            'tindakanList' => $tindakanList,
            'obatList' => $obatList,
        ]);
    }

    /**
     * Update / correct examination data.
     */
    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        /** @var Pemeriksaan $pemeriksaan */
        $pemeriksaan = Pemeriksaan::query()
            ->with(['santri', 'pendaftaran', 'penyakit', 'tindakan', 'dokter'])
            ->findOrFail($id);

        $validated = $request->validate([
            'keluhan' => ['required', 'string', 'max:2000'],
            'keluhan_utama' => ['nullable', 'string', 'max:2000'],
            'tekanan_darah' => ['nullable', 'string', 'max:20'],
            'nadi' => ['nullable', 'integer', 'between:30,250'],
            'respirasi' => ['nullable', 'integer', 'between:8,80'],
            'suhu' => ['nullable', 'numeric', 'between:30.0,45.0'],
            'id_penyakit' => ['nullable', 'integer', 'exists:master_penyakit,id_penyakit'],
            'diagnosa' => ['nullable', 'string', 'max:1000'],
            'diagnosa_lain' => ['nullable', 'string', 'max:1000'],
            'id_tindakan' => ['nullable', 'integer', 'exists:master_tindakan,id_tindakan'],
            'tindakan_lain' => ['nullable', 'string', 'max:255'],
            'jumlah_tindakan' => ['nullable', 'integer', 'min:1', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'resep_obat' => ['nullable', 'string'],
            'resep_items' => ['nullable', 'array'],
            'resep_items.*.id_obat' => ['required_with:resep_items', 'integer', 'exists:master_obat,id_obat'],
            'resep_items.*.qty' => ['required_with:resep_items', 'integer', 'min:1', 'max:1000'],
            'resep_items.*.aturan_pakai' => ['nullable', 'string', 'max:100'],
            'resep_items.*.keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var User|null $user */
        $user = Auth::user();
        $examinerId = $user ? (int) $user->id_user : 1;

        try {
            $updated = $this->clinicalService->updatePemeriksaan($pemeriksaan, $validated, $examinerId);
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
            }

            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        \App\Models\LogAktivitas::catat(
            'KOREKSI_PEMERIKSAAN',
            'Mengoreksi data pemeriksaan medis santri ' . ($updated->santri->nama ?? '') . ' (' . ($updated->no_pemeriksaan ?? '') . ')',
            'PEMERIKSAAN',
            ['id_pemeriksaan' => $updated->id_pemeriksaan, 'no_pemeriksaan' => $updated->no_pemeriksaan]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Data pemeriksaan berhasil diperbarui.',
                'data' => $updated,
            ]);
        }

        return redirect()->route('pemeriksaan.show', $updated->id_pemeriksaan)
            ->with('success', "Data pemeriksaan {$updated->santri->nama} ({$updated->no_pemeriksaan}) berhasil dikoreksi.");
    }

    /**
     * Antrean endpoint - returns JSON if requested by AJAX / API, otherwise displays index view.
     */
    public function antrean(Request $request): View|JsonResponse
    {
        Pendaftaran::bersihkanAntreanKedaluwarsa();

        if ($request->wantsJson() || $request->ajax() || ($request->expectsJson() && ! $request->acceptsHtml())) {
            $today = Carbon::now('Asia/Jakarta')->toDateString();

            $antrean = Pendaftaran::query()
                ->where(function ($q) use ($today): void {
                    $q->whereDate('tanggal_daftar', $today)
                        ->orWhereDate('created_at', $today)
                        ->orWhereIn('status', [
                            'MENUNGGU',
                            'DIPERIKSA',
                            'MENUNGGU_PEMERIKSAAN',
                            PendaftaranStatus::MenungguPemeriksaan->value,
                        ]);
                })
                ->whereIn('status', [
                    'MENUNGGU',
                    'DIPERIKSA',
                    'MENUNGGU_PEMERIKSAAN',
                    PendaftaranStatus::MenungguPemeriksaan->value,
                ])
                ->where('jenis_pelayanan', '!=', 'RAWAT_INAP')
                ->with(['santri'])
                ->orderByRaw("CASE WHEN DATE(COALESCE(tanggal_daftar, created_at)) < ? THEN 0 ELSE 1 END", [$today])
                ->orderBy('tanggal_daftar', 'asc')
                ->orderBy('id_pendaftaran', 'asc')
                ->get();

            return response()->json([
                'status' => true,
                'data' => $antrean,
                'total' => $antrean->count(),
            ]);
        }

        return $this->index($request);
    }
}
