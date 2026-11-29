<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PelayananType;
use App\Enums\PembayaranStatus;
use App\Enums\PendaftaranStatus;
use App\Enums\SantriStatus;
use App\Http\Requests\PendaftaranRequest;
use App\Models\MasterKamar;
use App\Models\Pembayaran;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\RawatInap;
use App\Models\Santri;
use App\Models\User;
use App\Services\RegistrationQueueService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PendaftaranController extends Controller
{
    /**
     * Display a listing of patient registrations and clinical queue.
     */
    public function index(Request $request): View|JsonResponse
    {
        Pendaftaran::bersihkanAntreanKedaluwarsa();

        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $cutoff24 = Carbon::now('Asia/Jakarta')->subHours(24);
        $cutoffDateTime = $cutoff24->format('Y-m-d H:i:s');
        $query = Pendaftaran::query()->with(['santri', 'creator']);

        if ($request->has('tanggal')) {
            $tgl = (string) $request->input('tanggal');
            if ($tgl !== '' && $tgl !== 'all') {
                $query->where(function ($q) use ($tgl): void {
                    $q->whereDate('tanggal_daftar', $tgl)
                        ->orWhereDate('created_at', $tgl);
                });
            }
        } else {
            // Default: tampilkan pendaftaran hari ini ATAU antrean aktif sisa kemarin yang belum selesai (maksimal 24 jam)
            $query->where(function ($q) use ($today, $cutoff24, $cutoffDateTime): void {
                $q->whereDate('tanggal_daftar', $today)
                    ->orWhereDate('created_at', $today)
                    ->orWhere(function ($sub) use ($cutoff24, $cutoffDateTime): void {
                        $sub->whereIn('status', [
                            'MENUNGGU',
                            'DIPERIKSA',
                            'MENUNGGU_PEMERIKSAAN',
                            'MENUNGGU_RAWAT_INAP',
                            PendaftaranStatus::MenungguPemeriksaan->value,
                            PendaftaranStatus::MenungguRawatInap->value,
                        ])
                        ->where(function ($timeSub) use ($cutoff24, $cutoffDateTime): void {
                            $timeSub->where('created_at', '>=', $cutoff24)
                                ->orWhere(function ($rawSub) use ($cutoffDateTime): void {
                                    $rawSub->whereNull('created_at')
                                        ->whereRaw("CONCAT(tanggal_daftar, ' ', jam_daftar) >= ?", [$cutoffDateTime]);
                                });
                        });
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('jenis') || $request->filled('jenis_pelayanan')) {
            $jenis = (string) ($request->input('jenis') ?? $request->input('jenis_pelayanan'));
            $query->where('jenis_pelayanan', strtoupper($jenis));
        }

        if ($request->filled('keyword') || $request->filled('q')) {
            $kw = (string) ($request->input('keyword') ?? $request->input('q'));
            $query->where(function ($q) use ($kw): void {
                $q->where('nomor_antrean', 'like', "%{$kw}%")
                    ->orWhere('no_pendaftaran', 'like', "%{$kw}%")
                    ->orWhereHas('santri', function ($sub) use ($kw): void {
                        $sub->where('nama', 'like', "%{$kw}%")
                            ->orWhere('id_santri', 'like', "%{$kw}%")
                            ->orWhere('no_rm', 'like', "%{$kw}%")
                            ->orWhere('no_induk', 'like', "%{$kw}%");
                    });
            });
        }

        $query->orderByRaw("CASE WHEN status IN ('MENUNGGU', 'DIPERIKSA', 'MENUNGGU_PEMERIKSAAN', 'MENUNGGU_RAWAT_INAP') AND DATE(COALESCE(tanggal_daftar, created_at)) < ? THEN 0 ELSE 1 END", [$today])
            ->orderBy('id_pendaftaran', 'desc');

        if ($request->expectsJson() && ! $request->has('page')) {
            return response()->json([
                'status' => true,
                'data' => $query->get(),
            ]);
        }

        $perPage = max(10, min(100, (int) $request->input('per_page', 15)));
        $pendaftarans = $query->paginate($perPage)->withQueryString();

        // Statistics
        $totalHariIni = Pendaftaran::query()->whereDate('tanggal_daftar', $today)->count();
        $totalMenungguPemeriksaan = Pendaftaran::query()
            ->where(function ($q) use ($today, $cutoff24, $cutoffDateTime): void {
                $q->whereDate('tanggal_daftar', $today)
                    ->orWhere(function ($sub) use ($cutoff24, $cutoffDateTime): void {
                        $sub->whereIn('status', ['MENUNGGU', 'DIPERIKSA', 'MENUNGGU_PEMERIKSAAN', PendaftaranStatus::MenungguPemeriksaan->value])
                            ->where(function ($timeSub) use ($cutoff24, $cutoffDateTime): void {
                                $timeSub->where('created_at', '>=', $cutoff24)
                                    ->orWhere(function ($rawSub) use ($cutoffDateTime): void {
                                        $rawSub->whereNull('created_at')
                                            ->whereRaw("CONCAT(tanggal_daftar, ' ', jam_daftar) >= ?", [$cutoffDateTime]);
                                    });
                            });
                    });
            })
            ->whereIn('status', ['MENUNGGU', 'DIPERIKSA', 'MENUNGGU_PEMERIKSAAN', PendaftaranStatus::MenungguPemeriksaan->value])
            ->count();
        $totalMenungguRawatInap = Pendaftaran::query()
            ->where(function ($q) use ($today, $cutoff24, $cutoffDateTime): void {
                $q->whereDate('tanggal_daftar', $today)
                    ->orWhere(function ($sub) use ($cutoff24, $cutoffDateTime): void {
                        $sub->whereIn('status', ['MENUNGGU_RAWAT_INAP', PendaftaranStatus::MenungguRawatInap->value])
                            ->where(function ($timeSub) use ($cutoff24, $cutoffDateTime): void {
                                $timeSub->where('created_at', '>=', $cutoff24)
                                    ->orWhere(function ($rawSub) use ($cutoffDateTime): void {
                                        $rawSub->whereNull('created_at')
                                            ->whereRaw("CONCAT(tanggal_daftar, ' ', jam_daftar) >= ?", [$cutoffDateTime]);
                                    });
                            });
                    });
            })
            ->whereIn('status', ['MENUNGGU_RAWAT_INAP', PendaftaranStatus::MenungguRawatInap->value])
            ->count();
        $totalSelesai = Pendaftaran::query()->whereDate('tanggal_daftar', $today)->where('status', PendaftaranStatus::Selesai->value)->count();
        $totalBatal = Pendaftaran::query()->whereDate('tanggal_daftar', $today)->whereIn('status', [PendaftaranStatus::Batal->value, 'BATAL', 'BATAL_KEDALUWARSA'])->count();

        $queueService = app(RegistrationQueueService::class);
        $previewAntreanRJ = $queueService->previewNextQueueNumber(PelayananType::RawatJalan);
        $previewAntreanRI = $queueService->previewNextQueueNumber(PelayananType::RawatInap);

        return view('pendaftaran.index', [
            'pendaftarans' => $pendaftarans,
            'totalHariIni' => $totalHariIni,
            'totalMenungguPemeriksaan' => $totalMenungguPemeriksaan,
            'totalMenungguRawatInap' => $totalMenungguRawatInap,
            'totalSelesai' => $totalSelesai,
            'totalBatal' => $totalBatal,
            'previewAntreanRJ' => $previewAntreanRJ,
            'previewAntreanRI' => $previewAntreanRI,
            'activeDate' => $request->input('tanggal', $today),
            'filters' => $request->all(),
        ]);
    }

    /**
     * Tampilkan riwayat / history seluruh pendaftaran pasien (semua waktu).
     * Dilengkapi fitur pencarian kata kunci dan filter rentang tanggal pendaftaran,
     * serta diurutkan berdasarkan tanggal pendaftaran terbaru.
     */
    public function history(Request $request): View|JsonResponse
    {
        Pendaftaran::bersihkanAntreanKedaluwarsa();

        $query = Pendaftaran::query()->with(['santri', 'creator', 'pemeriksaan.dokter', 'pembayarans']);

        // Filter Rentang Tanggal Pendaftaran
        if ($request->filled('start_date') || $request->filled('end_date')) {
            $startDate = (string) $request->input('start_date');
            $endDate = (string) $request->input('end_date', $startDate);

            if ($startDate !== '') {
                $query->whereDate('tanggal_daftar', '>=', $startDate);
            }
            if ($endDate !== '') {
                $query->whereDate('tanggal_daftar', '<=', $endDate);
            }
        } elseif ($request->filled('tanggal') && $request->input('tanggal') !== 'all') {
            $tgl = (string) $request->input('tanggal');
            $query->whereDate('tanggal_daftar', $tgl);
        }

        // Pencarian Kata Kunci
        if ($request->filled('keyword') || $request->filled('q')) {
            $kw = (string) ($request->input('keyword') ?? $request->input('q'));
            $query->where(function ($q) use ($kw): void {
                $q->where('nomor_antrean', 'like', "%{$kw}%")
                    ->orWhere('no_pendaftaran', 'like', "%{$kw}%")
                    ->orWhere('keluhan_awal', 'like', "%{$kw}%")
                    ->orWhereHas('santri', function ($sub) use ($kw): void {
                        $sub->where('nama', 'like', "%{$kw}%")
                            ->orWhere('id_santri', 'like', "%{$kw}%")
                            ->orWhere('no_rm', 'like', "%{$kw}%")
                            ->orWhere('no_induk', 'like', "%{$kw}%")
                            ->orWhere('asrama', 'like', "%{$kw}%");
                    });
            });
        }

        // Filter Status
        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        // Filter Jenis Pelayanan
        if ($request->filled('jenis') || $request->filled('jenis_pelayanan')) {
            $jenis = (string) ($request->input('jenis') ?? $request->input('jenis_pelayanan'));
            $query->where('jenis_pelayanan', strtoupper($jenis));
        }

        // Filter Asrama Santri
        if ($request->filled('asrama')) {
            $asrama = (string) $request->input('asrama');
            $query->whereHas('santri', function ($q) use ($asrama): void {
                $q->where('asrama', $asrama);
            });
        }

        // Urutkan berdasarkan tanggal pendaftaran & jam pendaftaran terbaru (sort by tgl pendaftaran)
        $query->orderBy('tanggal_daftar', 'desc')
            ->orderBy('jam_daftar', 'desc')
            ->orderBy('id_pendaftaran', 'desc');

        if ($request->expectsJson() && ! $request->has('page')) {
            return response()->json([
                'status' => true,
                'data' => $query->get(),
            ]);
        }

        $perPage = max(10, min(100, (int) $request->input('per_page', 20)));
        $pendaftarans = $query->paginate($perPage)->withQueryString();

        // Agregat Statistik Riwayat Seluruh Pendaftaran
        $totalSemua = Pendaftaran::query()->count();
        $totalRawatJalan = Pendaftaran::query()->where('jenis_pelayanan', 'RAWAT_JALAN')->count();
        $totalRawatInap = Pendaftaran::query()->where('jenis_pelayanan', 'RAWAT_INAP')->count();
        $totalSelesai = Pendaftaran::query()->whereIn('status', ['SELESAI', PendaftaranStatus::Selesai->value])->count();
        $totalBatal = Pendaftaran::query()->whereIn('status', ['BATAL', 'BATAL_KEDALUWARSA', PendaftaranStatus::Batal->value, PendaftaranStatus::BatalKedaluwarsa->value])->count();
        $asramaList = Santri::getDistinctAsrama();

        return view('pendaftaran.history', [
            'pendaftarans' => $pendaftarans,
            'totalSemua' => $totalSemua,
            'totalRawatJalan' => $totalRawatJalan,
            'totalRawatInap' => $totalRawatInap,
            'totalSelesai' => $totalSelesai,
            'totalBatal' => $totalBatal,
            'asramaList' => $asramaList,
            'filters' => $request->all(),
        ]);
    }

    /**
     * Show the registration form.
     */
    public function create(RegistrationQueueService $queueService): View
    {
        $previewAntreanRJ = $queueService->previewNextQueueNumber(PelayananType::RawatJalan);
        $previewAntreanRI = $queueService->previewNextQueueNumber(PelayananType::RawatInap);

        return view('pendaftaran.create', [
            'previewAntreanRJ' => $previewAntreanRJ,
            'previewAntreanRI' => $previewAntreanRI,
            'asramaList'       => Santri::getDistinctAsrama(),
            'kamarList'        => Santri::getDistinctKamar(),
            'sekolahList'      => Santri::getDistinctSekolah(),
            'kelasList'        => Santri::getDistinctKelas(),
        ]);
    }

    /**
     * Store new santri and register clinical queue in an atomic database transaction.
     */
    public function storeBaru(
        Request $request,
        RegistrationQueueService $queueService
    ): RedirectResponse|JsonResponse {
        $request->validate([
            'nama_lengkap'  => 'required|string|max:255',
            'nis'           => ['nullable', 'string', 'max:50', \Illuminate\Validation\Rule::unique('santri', 'no_induk')],
            'jenis_kelamin' => 'required|in:L,P',
            'tempat_lahir'  => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'alamat'        => 'nullable|string',
            'kelurahan'     => 'nullable|string|max:100',
            'kecamatan'     => 'nullable|string|max:100',
            'kabupaten'     => 'nullable|string|max:100',
            'provinsi'      => 'nullable|string|max:100',
            'alamat_lengkap'=> 'nullable|string',
            'asrama'        => 'nullable|string|max:100',
            'kamar'         => 'nullable|string|max:100',
            'sekolah'       => 'nullable|string|max:100',
            'kelas'         => 'nullable|string|max:50',
            'keluhan'       => 'required|string|max:1000',
            'poli_tujuan'   => 'nullable|string',
        ], [
            'nama_lengkap.required'  => 'Nama lengkap santri wajib diisi.',
            'nis.unique'             => 'Nomor Induk Santri (NIS) sudah terdaftar di database.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih (Laki-laki / Perempuan).',
            'jenis_kelamin.in'       => 'Pilihan jenis kelamin tidak valid (harus L atau P).',
            'keluhan.required'       => 'Keluhan utama klinis santri wajib diisi.',
        ]);

        /** @var Santri|null $santri */
        $santri = null;
        /** @var Pendaftaran|null $pendaftaran */
        $pendaftaran = null;

        try {
            DB::transaction(function () use ($request, $queueService, &$santri, &$pendaftaran): void {
                // 1. Generate No RM Otomatis jika santri baru belum ada No RM
                $lastSantri = Santri::withTrashed()->latest('created_at')->first();
                $nextNumber = 1;
                if ($lastSantri && ! empty($lastSantri->no_rm)) {
                    $digits = preg_replace('/[^0-9]/', '', (string) $lastSantri->no_rm);
                    $nextNumber = $digits !== '' ? (((int) $digits) + 1) : 1;
                }
                $noRm = 'RM-' . str_pad((string) $nextNumber, 6, '0', STR_PAD_LEFT);
                if (Santri::withTrashed()->where('no_rm', $noRm)->exists()) {
                    $noRm = Santri::generateUniqueNoRm();
                }

                $cleanNis = ! empty($request->nis) ? trim((string) $request->nis) : null;
                $idSantri = $cleanNis ?: Santri::generateUniqueId();

                // 2. Simpan Data Santri Baru dengan komponen alamat lengkap
                $santri = Santri::create([
                    'id_santri'     => $idSantri,
                    'no_induk'      => $cleanNis,
                    'no_rm'         => $noRm,
                    'nama'          => trim((string) $request->nama_lengkap),
                    'jenis_kelamin' => $request->jenis_kelamin,
                    'tempat_lahir'  => $request->tempat_lahir,
                    'tanggal_lahir' => $request->tanggal_lahir,
                    'alamat'        => $request->alamat,
                    'kelurahan'     => $request->kelurahan,
                    'kecamatan'     => $request->kecamatan,
                    'kabupaten'     => $request->kabupaten,
                    'provinsi'      => $request->provinsi ?: 'Jawa Timur',
                    'asrama'        => $request->asrama,
                    'kamar'         => $request->kamar,
                    'sekolah'       => $request->sekolah,
                    'kelas'         => $request->kelas,
                    'status'        => SantriStatus::Aktif,
                    'created_by'    => Auth::id() ? (int) Auth::id() : null,
                ]);

                // 3. Tentukan Poli Tujuan / Layanan
                $poliRaw = strtoupper(trim((string) $request->input('poli_tujuan', 'RAWAT_JALAN')));
                $pelayanan = ($poliRaw === 'RAWAT_INAP' || $poliRaw === 'BANGSAL')
                    ? PelayananType::RawatInap
                    : PelayananType::RawatJalan;

                // 4. Daftarkan ke Antrean Klinis
                $result = $queueService->register(
                    santriId: $santri->id_santri,
                    pelayanan: $pelayanan,
                    keluhanAwal: (string) $request->keluhan,
                    userId: Auth::id() ? (int) Auth::id() : null,
                    allowNonAktif: true
                );

                $pendaftaran = $result['pendaftaran'];

                \App\Models\LogAktivitas::catat(
                    'PENDAFTARAN',
                    'Mendaftarkan santri baru (' . $santri->nama . ' - ' . $santri->no_rm . ') antrean #' . $pendaftaran->nomor_antrean,
                    'PENDAFTARAN',
                    ['id_pendaftaran' => $pendaftaran->id_pendaftaran, 'no_pendaftaran' => $pendaftaran->no_pendaftaran, 'id_santri' => $santri->id_santri]
                );
            });

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => true,
                    'message' => 'Santri baru berhasil didaftarkan dengan No. RM: ' . $santri->no_rm,
                    'data' => [
                        'santri' => $santri,
                        'pendaftaran' => $pendaftaran,
                    ],
                    'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                    'no_rm' => $santri->no_rm,
                    'nomor_antrean' => $pendaftaran->nomor_antrean,
                ], 201);
            }

            return redirect()->route('pendaftaran.index')->with('success', 'Santri baru berhasil didaftarkan dengan No. RM: ' . $santri->no_rm);
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => collect($e->errors())->flatten()->first() ?? 'Validasi gagal.',
                    'errors' => $e->errors(),
                ], 422);
            }

            return back()->withInput()->withErrors($e->errors());
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Gagal mendaftarkan santri baru: ' . $e->getMessage(),
                ], 500);
            }

            return back()->withInput()->with('error', 'Gagal mendaftarkan santri baru: ' . $e->getMessage());
        }
    }

    /**
     * Register a santri and generate atomic sequential queue number.
     */
    public function store(
        PendaftaranRequest $request,
        RegistrationQueueService $queueService
    ): RedirectResponse|JsonResponse {
        try {
            $idSantri = (string) $request->validated('id_santri');
            $pelayanan = (string) $request->validated('jenis_pelayanan');
            $keluhan = (string) ($request->validated('keluhan_awal') ?? '');

            // Skenario A: Jika dikonfirmasi alih layanan ke Rawat Inap, ubah status rawat jalan menjadi DIRUJUK_INAP
            if ($pelayanan === 'RAWAT_INAP' && $request->boolean('konfirmasi_alih_layanan')) {
                $today = Carbon::now('Asia/Jakarta')->toDateString();
                Pendaftaran::query()
                    ->where('id_santri', $idSantri)
                    ->whereDate('tanggal_daftar', $today)
                    ->where('jenis_pelayanan', PelayananType::RawatJalan->value)
                    ->whereNotIn('status', [
                        PendaftaranStatus::Batal->value,
                        PendaftaranStatus::Selesai->value,
                        PendaftaranStatus::DirujukInap->value,
                        'BATAL',
                        'SELESAI',
                        'DIRUJUK_INAP',
                    ])
                    ->update([
                        'status' => PendaftaranStatus::DirujukInap->value,
                        'updated_by' => Auth::id() ? (int) Auth::id() : null,
                    ]);
            }

            $result = $queueService->register(
                santriId: $idSantri,
                pelayanan: $pelayanan,
                keluhanAwal: $keluhan !== '' ? $keluhan : null,
                userId: Auth::id() ? (int) Auth::id() : null,
                allowNonAktif: true
            );

            \App\Models\LogAktivitas::catat(
                'PENDAFTARAN',
                'Mendaftarkan antrean pasien santri (' . ($result['no_pendaftaran'] ?? '') . ') antrean #' . ($result['nomor_antrean'] ?? ''),
                'PENDAFTARAN',
                ['id_pendaftaran' => $result['id_pendaftaran'], 'no_pendaftaran' => $result['no_pendaftaran']]
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => true,
                    'message' => 'Pendaftaran berhasil disimpan. Nomor antrean: ' . $result['nomor_antrean'],
                    'data' => $result,
                    'no_pendaftaran' => $result['no_pendaftaran'],
                    'nomor_antrean' => $result['nomor_antrean'],
                    'id_pendaftaran' => $result['id_pendaftaran'],
                ], 201);
            }

            return redirect()->route('pendaftaran.cetak', ['id' => $result['id_pendaftaran']])
                ->with('success', 'Pendaftaran berhasil! Nomor antrean: ' . $result['nomor_antrean']);
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => collect($e->errors())->flatten()->first() ?? 'Validasi gagal.',
                    'errors' => $e->errors(),
                ], 422);
            }

            return back()->withInput()->withErrors($e->errors());
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage(),
                ], 500);
            }

            return back()->withInput()->with('error', 'Gagal memproses pendaftaran: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified registration.
     */
    public function show(int $id, Request $request): View|JsonResponse
    {
        /** @var Pendaftaran $pendaftaran */
        $pendaftaran = Pendaftaran::query()->with(['santri', 'creator', 'pemeriksaan', 'pembayarans'])->findOrFail($id);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'data' => $pendaftaran,
            ]);
        }

        return view('pendaftaran.show', [
            'pendaftaran' => $pendaftaran,
        ]);
    }

    /**
     * Show form for editing registration (complaint / service type) before doctor examination.
     */
    public function edit(int $id): View|RedirectResponse
    {
        /** @var Pendaftaran $pendaftaran */
        $pendaftaran = Pendaftaran::query()->with(['santri', 'pemeriksaan'])->findOrFail($id);

        if ($pendaftaran->pemeriksaan()->exists() || ! in_array($pendaftaran->status, [PendaftaranStatus::MenungguPemeriksaan->value, PendaftaranStatus::MenungguRawatInap->value, 'MENUNGGU_PEMERIKSAAN', 'MENUNGGU_RAWAT_INAP'], true)) {
            return redirect()->route('pendaftaran.show', $id)
                ->with('error', 'Pendaftaran tidak dapat dikoreksi karena pasien sudah diperiksa oleh dokter atau telah selesai diproses.');
        }

        return view('pendaftaran.edit', [
            'pendaftaran' => $pendaftaran,
            'santri' => $pendaftaran->santri,
        ]);
    }

    /**
     * Update complaint / service type for registration before doctor examination.
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        /** @var Pendaftaran $pendaftaran */
        $pendaftaran = Pendaftaran::query()->with(['santri', 'pemeriksaan'])->findOrFail($id);

        if ($pendaftaran->pemeriksaan()->exists() || ! in_array($pendaftaran->status, [PendaftaranStatus::MenungguPemeriksaan->value, PendaftaranStatus::MenungguRawatInap->value, 'MENUNGGU_PEMERIKSAAN', 'MENUNGGU_RAWAT_INAP'], true)) {
            $msg = 'Pendaftaran tidak dapat dikoreksi karena pasien sudah diperiksa oleh dokter atau telah selesai diproses.';
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => $msg], 422);
            }
            return redirect()->route('pendaftaran.show', $id)->with('error', $msg);
        }

        $validated = $request->validate([
            'jenis_pelayanan' => ['required', 'string', 'in:RAWAT_JALAN,RAWAT_INAP'],
            'keluhan_awal' => ['nullable', 'string', 'max:1000'],
        ]);

        $pelayanan = strtoupper(trim((string) $validated['jenis_pelayanan']));
        $newStatus = ($pelayanan === 'RAWAT_INAP')
            ? PendaftaranStatus::MenungguRawatInap->value
            : PendaftaranStatus::MenungguPemeriksaan->value;

        $pendaftaran->update([
            'jenis_pelayanan' => $pelayanan,
            'keluhan_awal' => $validated['keluhan_awal'] ?? null,
            'status' => $newStatus,
            'updated_by' => Auth::id(),
        ]);

        \App\Models\LogAktivitas::catat(
            'PENDAFTARAN',
            'Memperbarui keluhan awal / jenis pelayanan pendaftaran antrean #' . $pendaftaran->nomor_antrean,
            'PENDAFTARAN',
            ['id_pendaftaran' => $pendaftaran->id_pendaftaran]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Data pendaftaran berhasil diperbarui.',
                'data' => $pendaftaran->fresh(),
            ]);
        }

        return redirect()->route('pendaftaran.show', $id)
            ->with('success', 'Data pendaftaran (keluhan / jenis pelayanan) berhasil diperbarui.');
    }

    /**
     * Display printable queue ticket (thermal-friendly).
     */
    public function cetakAntrean(int $id): View
    {
        /** @var Pendaftaran $pendaftaran */
        $pendaftaran = Pendaftaran::query()->with(['santri', 'creator'])->findOrFail($id);

        $pengaturan = null;
        try {
            $pengaturan = Pengaturan::query()->first();
        } catch (\Throwable) {
        }

        return view('pendaftaran.cetak_antrean', [
            'pendaftaran' => $pendaftaran,
            'pengaturan' => $pengaturan,
        ]);
    }

    /**
     * Call the patient queue (audio / visual signal trigger).
     */
    public function panggil(Request $request, int $id): JsonResponse|RedirectResponse
    {
        try {
            /** @var Pendaftaran|null $pendaftaran */
            $pendaftaran = Pendaftaran::query()->with('santri')->find($id);

            if (! $pendaftaran) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Data antrean pendaftaran #' . $id . ' tidak ditemukan.',
                    ], 404);
                }

                return back()->with('error', 'Data pendaftaran tidak ditemukan.');
            }

            $namaSantri = $pendaftaran->santri?->nama ?? 'Pasien Santri';
            $tujuan = (string) ($request->input('tujuan') ?: ($pendaftaran->jenis_pelayanan === 'RAWAT_INAP' ? 'Ruang Rawat Inap' : 'Ruang Pemeriksaan'));
            $msg = "Antrean {$pendaftaran->nomor_antrean} ({$namaSantri}) sedang dipanggil.";
            $callId = (string) \Illuminate\Support\Str::uuid();

            $asrama = $pendaftaran->santri?->asrama ? ($pendaftaran->santri->asrama . ($pendaftaran->santri->kamar ? ' / Kmr ' . $pendaftaran->santri->kamar : '')) : 'Santri';
            $dokter = $pendaftaran->pemeriksaan?->dokter?->nama_lengkap ?? null;

            $callData = [
                'call_id' => $callId,
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'nomor_antrean' => $pendaftaran->nomor_antrean,
                'nama' => $namaSantri,
                'asrama' => $asrama,
                'tujuan' => $tujuan,
                'dokter' => $dokter,
                'jenis_pelayanan' => $pendaftaran->jenis_pelayanan,
                'timestamp' => now()->timestamp,
                'waktu' => now('Asia/Jakarta')->format('H:i:s'),
            ];

            \Illuminate\Support\Facades\Cache::put('antrean_active_call', $callData, now()->addMinutes(15));

            \App\Models\LogAktivitas::catat(
                'PENDAFTARAN',
                "Memanggil antrean {$pendaftaran->nomor_antrean} ({$namaSantri}) menuju {$tujuan} melalui pengeras suara",
                'PENDAFTARAN',
                [
                    'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                    'nomor_antrean' => $pendaftaran->nomor_antrean,
                    'tujuan' => $tujuan,
                    'call_id' => $callId,
                ]
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => true,
                    'message' => $msg,
                    'nomor_antrean' => $pendaftaran->nomor_antrean,
                    'nama' => $namaSantri,
                    'asrama' => $asrama,
                    'tujuan' => $tujuan,
                    'dokter' => $dokter,
                    'call_id' => $callId,
                    'timestamp' => now()->timestamp,
                ]);
            }

            return back()->with('success', $msg);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('PendaftaranController::panggil error: ' . $e->getMessage(), [
                'id_pendaftaran' => $id,
                'exception' => $e,
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Gagal memanggil antrean: ' . $e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'Gagal memanggil antrean: ' . $e->getMessage());
        }
    }

    /**
     * Get the latest active call for queue screen display (Polling).
     */
    public function activeCall(): JsonResponse
    {
        Pendaftaran::bersihkanAntreanKedaluwarsa();

        $activeCall = \Illuminate\Support\Facades\Cache::get('antrean_active_call');

        // Validasi integritas: Jika active call mengacu pada pendaftaran yang sudah dihapus/direset/kedaluwarsa > 24 jam, bersihkan cache
        if ($activeCall && ! empty($activeCall['id_pendaftaran'])) {
            $pendaftaran = Pendaftaran::query()
                ->where('id_pendaftaran', $activeCall['id_pendaftaran'])
                ->first();

            $isExpiredOrInvalid = false;
            if (! $pendaftaran) {
                $isExpiredOrInvalid = true;
            } elseif (in_array($pendaftaran->status, ['BATAL', 'SELESAI', 'BATAL_KEDALUWARSA', PendaftaranStatus::Batal->value, PendaftaranStatus::BatalKedaluwarsa->value, PendaftaranStatus::Selesai->value])) {
                $isExpiredOrInvalid = true;
            } else {
                $createdAt = $pendaftaran->created_at ?? Carbon::parse($pendaftaran->tanggal_daftar . ' ' . $pendaftaran->jam_daftar, 'Asia/Jakarta');
                if ($createdAt->diffInHours(Carbon::now('Asia/Jakarta')) >= 24) {
                    $isExpiredOrInvalid = true;
                }
            }

            if ($isExpiredOrInvalid) {
                \Illuminate\Support\Facades\Cache::forget('antrean_active_call');
                $activeCall = null;
            }
        }

        return response()->json([
            'status' => true,
            'has_call' => ! empty($activeCall),
            'call' => $activeCall,
        ]);
    }

    /**
     * Render the Waiting Room TV / Monitor Display Antrean.
     */
    public function displayAntrean(Request $request): View
    {
        Pendaftaran::bersihkanAntreanKedaluwarsa();

        $pengaturan = null;
        try {
            $pengaturan = Pengaturan::query()->first();
        } catch (\Throwable) {
        }

        $dokterJaga = null;
        try {
            $dokterJaga = User::getPetugasMedisAktifLogin();
        } catch (\Throwable) {
        }

        return view('antrean.display', [
            'pengaturan' => $pengaturan,
            'dokterJaga' => $dokterJaga,
        ]);
    }

    /**
     * Real-time live data feed for Display Antrean (Active call, waiting lists per department).
     */
    public function displayData(): JsonResponse
    {
        Pendaftaran::bersihkanAntreanKedaluwarsa();

        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $cutoff24 = Carbon::now('Asia/Jakarta')->subHours(24);
        $cutoffDateTime = $cutoff24->format('Y-m-d H:i:s');

        // 1. Antrean Poli / Pemeriksaan (MENUNGGU / DIPERIKSA / MENUNGGU_PEMERIKSAAN)
        $antreanPoli = Pendaftaran::query()
            ->with(['santri'])
            ->where(function ($q) use ($today, $cutoff24, $cutoffDateTime): void {
                $q->whereDate('tanggal_daftar', $today)
                    ->orWhereDate('created_at', $today)
                    ->orWhere(function ($sub) use ($cutoff24, $cutoffDateTime): void {
                        $sub->whereIn('status', [
                            'MENUNGGU',
                            'DIPERIKSA',
                            'SEDANG_DIPERIKSA',
                            'MENUNGGU_PEMERIKSAAN',
                            PendaftaranStatus::MenungguPemeriksaan->value,
                        ])
                        ->where(function ($timeSub) use ($cutoff24, $cutoffDateTime): void {
                            $timeSub->where('created_at', '>=', $cutoff24)
                                ->orWhere(function ($rawSub) use ($cutoffDateTime): void {
                                    $rawSub->whereNull('created_at')
                                        ->whereRaw("CONCAT(tanggal_daftar, ' ', jam_daftar) >= ?", [$cutoffDateTime]);
                                });
                        });
                    });
            })
            ->whereIn('status', [
                'MENUNGGU',
                'DIPERIKSA',
                'SEDANG_DIPERIKSA',
                'MENUNGGU_PEMERIKSAAN',
                'MENUNGGU_RAWAT_INAP',
                PendaftaranStatus::MenungguPemeriksaan->value,
                PendaftaranStatus::MenungguRawatInap->value,
            ])
            ->whereNotIn('status', [
                'BATAL',
                'SELESAI',
                'BATAL_KEDALUWARSA',
                'SELESAI_PEMERIKSAAN',
                'DIRAWAT',
                'DIRUJUK_INAP',
                'MENUNGGU_PEMBAYARAN',
                'MENUNGGU_OBAT',
                'MENUNGGU_SURAT',
                PendaftaranStatus::Batal->value,
                PendaftaranStatus::BatalKedaluwarsa->value,
                PendaftaranStatus::Selesai->value,
                PendaftaranStatus::SelesaiPemeriksaan->value,
                PendaftaranStatus::Dirawat->value,
            ])
            ->where('jenis_pelayanan', '!=', 'RAWAT_INAP')
            ->orderByRaw("CASE WHEN status IN ('DIPERIKSA', 'SEDANG_DIPERIKSA') THEN 0 ELSE 1 END")
            ->orderByRaw("CASE WHEN DATE(COALESCE(tanggal_daftar, created_at)) < ? THEN 0 ELSE 1 END", [$today])
            ->orderBy('tanggal_daftar', 'asc')
            ->orderBy('id_pendaftaran', 'asc')
            ->limit(15)
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id_pendaftaran,
                'nomor' => $p->nomor_antrean,
                'nama' => $p->santri?->nama ?? 'Santri',
                'asrama' => $p->santri?->asrama ? ($p->santri->asrama . ($p->santri->kamar ? ' / Kmr ' . $p->santri->kamar : '')) : '-',
                'ruangan' => match ($p->tujuan) {
                    'PEMERIKSAAN' => 'Ruang Pemeriksaan',
                    'RAWAT_INAP' => 'Ruang Rawat Inap',
                    default => ($p->tujuan ?: 'Ruang Pemeriksaan'),
                },
                'status' => (string) $p->status,
                'status_label' => in_array($p->status, ['DIPERIKSA', 'SEDANG_DIPERIKSA']) ? 'Sedang Diperiksa' : 'Menunggu Pemeriksaan',
                'status_badge' => in_array($p->status, ['DIPERIKSA', 'SEDANG_DIPERIKSA']) ? 'emerald' : 'amber',
                'kategori' => 'POLI',
            ]);

        // 2. Antrean Kasir (BELUM_LUNAS dalam batas 24 jam & bukan dari pendaftaran batal/kedaluwarsa)
        // Pasien yang baru mendaftar di loket belum selesai periksa dokter;
        // Pembayaran adalah pelayanan terakhir setelah pemeriksaan dokter / rawat inap selesai.
        $antreanKasir = Pembayaran::query()
            ->with(['pendaftaran', 'pendaftaran.santri'])
            ->where('status', 'BELUM_LUNAS')
            ->where(function ($q) use ($cutoff24, $cutoffDateTime): void {
                $q->where('created_at', '>=', $cutoff24)
                    ->orWhereHas('pendaftaran', function ($pQuery) use ($cutoff24, $cutoffDateTime): void {
                        $pQuery->where('created_at', '>=', $cutoff24)
                            ->orWhereRaw("CONCAT(tanggal_daftar, ' ', jam_daftar) >= ?", [$cutoffDateTime]);
                    });
            })
            ->whereHas('pendaftaran', function ($pQuery): void {
                $pQuery->whereNotIn('status', [
                    'BATAL',
                    'BATAL_KEDALUWARSA',
                    'MENUNGGU',
                    'DIPANGGIL',
                    'DIPERIKSA',
                    'SEDANG_DIPERIKSA',
                    'MENUNGGU_PEMERIKSAAN',
                    'MENUNGGU_RAWAT_INAP',
                    PendaftaranStatus::MenungguPemeriksaan->value,
                    PendaftaranStatus::MenungguRawatInap->value,
                    PendaftaranStatus::Batal->value,
                    PendaftaranStatus::BatalKedaluwarsa->value,
                ]);
            })
            ->orderBy('id_pembayaran', 'asc')
            ->limit(15)
            ->get()
            ->map(fn ($pb) => [
                'id' => $pb->id_pembayaran,
                'nomor' => $pb->pendaftaran?->nomor_antrean ?? ('PAY-' . $pb->id_pembayaran),
                'nama' => $pb->pendaftaran?->santri?->nama ?? ($pb->santri?->nama ?? 'Santri'),
                'asrama' => $pb->pendaftaran?->santri?->asrama ? ($pb->pendaftaran->santri->asrama . ($pb->pendaftaran->santri->kamar ? ' / Kmr ' . $pb->pendaftaran->santri->kamar : '')) : '-',
                'ruangan' => 'Loket Kasir & Pembayaran',
                'status' => $pb->status,
                'status_label' => 'Menunggu Pembayaran',
                'status_badge' => 'purple',
                'kategori' => 'KASIR',
            ]);

        // 3. Antrean Apotek (MENUNGGU / DIPROSES dalam batas 24 jam & bukan dari pendaftaran batal/kedaluwarsa)
        $antreanApotek = \App\Models\Apotek::query()
            ->with(['santri', 'pemeriksaan.pendaftaran.santri', 'pembayaran.pendaftaran.santri', 'rawatInap.pendaftaran.santri'])
            ->whereIn('status', ['MENUNGGU', 'DIPROSES'])
            ->where(function ($q) use ($cutoff24, $cutoffDateTime): void {
                $q->where('created_at', '>=', $cutoff24)
                    ->orWhereHas('pemeriksaan.pendaftaran', function ($pQuery) use ($cutoff24, $cutoffDateTime): void {
                        $pQuery->where('created_at', '>=', $cutoff24)
                            ->orWhereRaw("CONCAT(tanggal_daftar, ' ', jam_daftar) >= ?", [$cutoffDateTime]);
                    });
            })
            ->whereDoesntHave('pemeriksaan.pendaftaran', function ($pQuery): void {
                $pQuery->whereIn('status', [
                    'BATAL',
                    'BATAL_KEDALUWARSA',
                    PendaftaranStatus::Batal->value,
                    PendaftaranStatus::BatalKedaluwarsa->value,
                ]);
            })
            ->orderBy('id_apotek', 'asc')
            ->limit(15)
            ->get()
            ->map(function ($ap) {
                $pendaftaran = $ap->pemeriksaan?->pendaftaran 
                    ?? $ap->pembayaran?->pendaftaran 
                    ?? $ap->rawatInap?->pendaftaran;
                $santri = $ap->santri ?? $pendaftaran?->santri;

                return [
                    'id' => $ap->id_apotek,
                    'nomor' => $pendaftaran?->nomor_antrean ?? $ap->no_apotek ?? ('APT-' . $ap->id_apotek),
                    'nama' => $santri?->nama ?? 'Santri',
                    'asrama' => $santri?->asrama ? ($santri->asrama . ($santri->kamar ? ' / Kmr ' . $santri->kamar : '')) : '-',
                    'ruangan' => 'Apotek & Pengambilan Obat',
                    'status' => $ap->status,
                    'status_label' => $ap->status === 'DIPROSES' ? 'Sedang Diracik' : 'Menunggu Antrean Obat',
                    'status_badge' => $ap->status === 'DIPROSES' ? 'indigo' : 'amber',
                    'kategori' => 'APOTEK',
                ];
            });

        // 4. Daftar antrean monitor display dikhususkan untuk antrean pemeriksaan dokter
        $antreanSemua = $antreanPoli;

        $activeCall = \Illuminate\Support\Facades\Cache::get('antrean_active_call');

        // Validasi integritas: Jika active call mengacu pada pendaftaran yang sudah dihapus/direset/kedaluwarsa > 24 jam, bersihkan cache
        if ($activeCall && ! empty($activeCall['id_pendaftaran'])) {
            $pendaftaran = Pendaftaran::query()
                ->where('id_pendaftaran', $activeCall['id_pendaftaran'])
                ->first();

            $isExpiredOrInvalid = false;
            if (! $pendaftaran) {
                $isExpiredOrInvalid = true;
            } elseif (in_array($pendaftaran->status, ['BATAL', 'SELESAI', 'BATAL_KEDALUWARSA', PendaftaranStatus::Batal->value, PendaftaranStatus::BatalKedaluwarsa->value, PendaftaranStatus::Selesai->value])) {
                $isExpiredOrInvalid = true;
            } else {
                $createdAt = $pendaftaran->created_at ?? Carbon::parse($pendaftaran->tanggal_daftar . ' ' . $pendaftaran->jam_daftar, 'Asia/Jakarta');
                if ($createdAt->diffInHours(Carbon::now('Asia/Jakarta')) >= 24) {
                    $isExpiredOrInvalid = true;
                }
            }

            if ($isExpiredOrInvalid) {
                \Illuminate\Support\Facades\Cache::forget('antrean_active_call');
                $activeCall = null;
            }
        }

        $resetTimestamp = (int) \Illuminate\Support\Facades\Cache::get('antrean_display_reset_timestamp', 0);
        $dokterJaga = User::getPetugasMedisAktifLogin();

        return response()->json([
            'status' => true,
            'active_call' => $activeCall,
            'antrean_poli' => $antreanPoli,
            'antrean_kasir' => $antreanKasir,
            'antrean_apotek' => $antreanApotek,
            'antrean_semua' => $antreanSemua,
            'dokter_jaga' => $dokterJaga ? [
                'nama' => $dokterJaga->nama_lengkap,
                'role' => $dokterJaga->role === 'PERAWAT' ? 'Perawat Jaga Poskestren' : 'Dokter Jaga Poskestren',
            ] : null,
            'reset_timestamp' => $resetTimestamp,
            'server_time' => Carbon::now('Asia/Jakarta')->format('H:i:s'),
            'server_date' => Carbon::now('Asia/Jakarta')->translatedFormat('l, d F Y'),
        ]);
    }

    /**
     * Reset Waiting Room TV Display state (clear active call and emit reset timestamp).
     */
    public function resetDisplay(): JsonResponse
    {
        \Illuminate\Support\Facades\Cache::forget('antrean_active_call');
        \Illuminate\Support\Facades\Cache::put('antrean_display_reset_timestamp', now()->timestamp);

        \App\Models\LogAktivitas::catat(
            'PENDAFTARAN',
            'Mereset tampilan antrean layar monitor TV',
            'PENDAFTARAN'
        );

        return response()->json([
            'status' => true,
            'message' => 'Layar display antrean berhasil direset.',
            'reset_timestamp' => now()->timestamp,
        ]);
    }

    /**
     * High-fidelity Indonesian TTS voice stream generator & cache for Queue Paging.
     */
    public function ttsAudio(Request $request)
    {
        $text = trim((string) $request->query('text', ''));
        if ($text === '') {
            return response()->noContent(400);
        }

        // Normalisasi singkatan nama santri agar dieja per huruf (ach -> A C H, moh -> M O H, dsb.)
        $text = preg_replace('/\b(ach)\b\.?/i', 'A C H', $text) ?? $text;
        $text = preg_replace('/\b(moh|moch)\b\.?/i', 'M O H', $text) ?? $text;
        $text = preg_replace('/\b(muh)\b\.?/i', 'M U H', $text) ?? $text;
        $text = preg_replace('/\b(abd)\b\.?/i', 'A B D', $text) ?? $text;
        $text = preg_replace('/\b(st)\b\.?/i', 'S T', $text) ?? $text;
        $text = preg_replace('/\b(hj)\b\.?/i', 'H J', $text) ?? $text;
        $text = preg_replace('/\b(kh)\b\.?/i', 'K H', $text) ?? $text;
        $text = preg_replace('/\b([a-zA-Z])\./', '$1', $text) ?? $text;

        // Limit length
        $text = mb_substr($text, 0, 300);
        $cacheKey = md5($text);
        $cacheDir = storage_path('app/public/audio_tts');
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }
        $cacheFile = $cacheDir . DIRECTORY_SEPARATOR . $cacheKey . '.mp3';

        if (file_exists($cacheFile) && filesize($cacheFile) > 1000) {
            return response()->file($cacheFile, [
                'Content-Type' => 'audio/mpeg',
                'Cache-Control' => 'public, max-age=604800, immutable',
            ]);
        }

        try {
            $client = new \GuzzleHttp\Client(['timeout' => 4]);
            $response = $client->get('https://translate.google.com/translate_tts', [
                'query' => [
                    'ie' => 'UTF-8',
                    'tl' => 'id',
                    'client' => 'tw-ob',
                    'q' => $text,
                ],
                'headers' => [
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                ],
            ]);

            if ($response->getStatusCode() === 200) {
                $body = $response->getBody()->getContents();
                if (strlen($body) > 1000) {
                    file_put_contents($cacheFile, $body);
                    return response($body, 200, [
                        'Content-Type' => 'audio/mpeg',
                        'Cache-Control' => 'public, max-age=604800, immutable',
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Silently fallback if external TTS unreachable
        }

        return response()->json(['error' => 'TTS service temporarily unavailable, fallback to Web Speech API'], 503);
    }

    /**
     * Update queue status (e.g. into examination or finished).
     */
    public function updateStatus(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $request->validate([
            'status' => ['required', 'string'],
        ]);

        /** @var Pendaftaran $pendaftaran */
        $pendaftaran = Pendaftaran::query()->findOrFail($id);
        $newStatus = (string) $request->input('status');

        $pendaftaran->update([
            'status' => $newStatus,
            'updated_by' => Auth::id(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Status pendaftaran berhasil diperbarui.',
                'data' => $pendaftaran->fresh(),
            ]);
        }

        return back()->with('success', 'Status pendaftaran berhasil diperbarui.');
    }

    /**
     * Cancel the registration and void pending billing.
     */
    public function batal(Request $request, int $id): JsonResponse|RedirectResponse
    {
        /** @var Pendaftaran $pendaftaran */
        $pendaftaran = Pendaftaran::query()->findOrFail($id);

        if (in_array($pendaftaran->status, [PendaftaranStatus::Selesai->value, PendaftaranStatus::Batal->value], true)) {
            $msg = 'Pendaftaran ini sudah ' . strtolower((string) $pendaftaran->status) . ' dan tidak dapat dibatalkan.';
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $pendaftaran->update([
            'status' => PendaftaranStatus::Batal->value,
            'updated_by' => Auth::id(),
        ]);

        // Cancel unpaid billing
        Pembayaran::query()
            ->where('id_pendaftaran', $pendaftaran->id_pendaftaran)
            ->where('status', PembayaranStatus::BelumLunas->value)
            ->update([
                'status' => 'BATAL',
                'updated_by' => Auth::id(),
            ]);

        $msg = 'Pendaftaran ' . $pendaftaran->nomor_antrean . ' berhasil dibatalkan.';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => $msg,
            ]);
        }

        return redirect()->route('pendaftaran.index')->with('success', $msg);
    }

    /**
     * Remove the registration (soft delete).
     */
    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        /** @var Pendaftaran $pendaftaran */
        $pendaftaran = Pendaftaran::query()->findOrFail($id);
        $noAntrean = $pendaftaran->nomor_antrean;
        $pendaftaran->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Pendaftaran ' . $noAntrean . ' berhasil dihapus (soft delete).',
            ]);
        }

        return redirect()->route('pendaftaran.index')->with('success', 'Pendaftaran ' . $noAntrean . ' berhasil dihapus.');
    }

    /**
     * Helper endpoint to check today's cross-service clinical activity for a santri.
     */
    public function statusHariIni(string $id): JsonResponse
    {
        $cleanId = preg_replace('/^nis[-_:\s]*/i', '', $id) ?? $id;

        /** @var Santri|null $santri */
        $santri = Santri::query()
            ->where('id_santri', $cleanId)
            ->orWhere('id_santri', $id)
            ->orWhere('no_induk', $cleanId)
            ->orWhere('no_induk', $id)
            ->orWhere('no_rm', $id)
            ->first();

        if (! $santri) {
            return response()->json([
                'status' => false,
                'message' => 'Data santri tidak ditemukan.',
            ], 404);
        }

        $today = Carbon::now('Asia/Jakarta')->toDateString();

        // 1. Deteksi Rawat Inap Aktif (status = 'DIRAWAT')
        /** @var RawatInap|null $activeRi */
        $activeRi = RawatInap::query()
            ->where('id_santri', $santri->id_santri)
            ->where('status', 'DIRAWAT')
            ->first();

        // 2. Deteksi Rawat Jalan Aktif hari ini
        /** @var Pendaftaran|null $activeRj */
        $activeRj = Pendaftaran::query()
            ->where('id_santri', $santri->id_santri)
            ->whereDate('tanggal_daftar', $today)
            ->where('jenis_pelayanan', PelayananType::RawatJalan->value)
            ->whereNotIn('status', [
                PendaftaranStatus::Batal->value,
                PendaftaranStatus::Selesai->value,
                PendaftaranStatus::DirujukInap->value,
                'BATAL',
                'SELESAI',
                'DIRUJUK_INAP',
            ])
            ->orderByDesc('id_pendaftaran')
            ->first();

        $rawatInapData = null;
        if ($activeRi) {
            $rawatInapData = [
                'id_rawat_inap' => $activeRi->id_rawat_inap,
                'id_pendaftaran' => $activeRi->id_pendaftaran,
                'kamar' => $activeRi->kamar,
                'tempat_tidur' => $activeRi->tempat_tidur,
                'tanggal_masuk' => $activeRi->tanggal_masuk ? Carbon::parse($activeRi->tanggal_masuk)->format('Y-m-d H:i') : null,
                'keluhan_masuk' => $activeRi->keluhan_masuk,
                'diagnosa_awal' => $activeRi->diagnosa_awal,
                'status' => $activeRi->status,
            ];
        }

        $rawatJalanData = null;
        if ($activeRj) {
            $rawatJalanData = [
                'id_pendaftaran' => $activeRj->id_pendaftaran,
                'no_pendaftaran' => $activeRj->no_pendaftaran,
                'nomor_antrean' => $activeRj->nomor_antrean,
                'status' => (string) $activeRj->status,
                'status_label' => $activeRj->status instanceof PendaftaranStatus ? $activeRj->status->label() : (string) $activeRj->status,
                'tanggal_daftar' => (string) $activeRj->tanggal_daftar,
            ];
        }

        $statusStr = $santri->status instanceof \App\Enums\SantriStatus ? $santri->status->value : (string) $santri->status;

        $message = 'Santri siap dilayani.';
        if ($activeRi) {
            $message = "Santri masih berstatus pasien aktif di Rawat Inap (Kamar: {$activeRi->kamar} - Bed: {$activeRi->tempat_tidur}). Selesaikan proses rawat inap terlebih dahulu.";
        } elseif ($activeRj) {
            $message = 'Santri ini sedang terdaftar di Rawat Jalan. Lanjutkan untuk mengalihkan ke Rawat Inap?';
        }

        $dataPayload = [
            'santri' => [
                'id_santri' => $santri->id_santri,
                'nama' => $santri->nama,
                'no_rm' => $santri->no_rm,
                'no_induk' => $santri->no_induk,
                'asrama' => $santri->asrama ?? '',
                'kamar' => $santri->kamar ?? '',
                'status' => $statusStr,
            ],
            'is_rawat_inap_aktif' => (bool) $activeRi,
            'has_active_rawat_inap' => (bool) $activeRi,
            'rawat_inap' => $rawatInapData,
            'is_rawat_jalan_aktif' => (bool) $activeRj,
            'has_active_rawat_jalan' => (bool) $activeRj,
            'rawat_jalan' => $rawatJalanData,
            'can_admit_inpatient' => ! $activeRi,
            'can_register_outpatient' => ! $activeRi,
            'message' => $message,
        ];

        return response()->json(array_merge([
            'status' => true,
            'data' => $dataPayload,
        ], $dataPayload));
    }
}
