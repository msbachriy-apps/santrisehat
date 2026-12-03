<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PelayananType;
use App\Enums\PendaftaranStatus;
use App\Enums\SantriGender;
use App\Enums\SantriStatus;
use App\Http\Requests\KioskRegisterQueueRequest;
use App\Http\Requests\KioskSearchSantriRequest;
use App\Models\LogAktivitas;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\Santri;
use App\Services\RegistrationQueueService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KioskController extends Controller
{
    /**
     * Show the landing portal welcome page (Portal Kiosk Mandiri & Login Gateway).
     */
    public function welcome(Request $request): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('dashboard');
        }

        $pengaturan = null;
        try {
            $pengaturan = Pengaturan::query()->first();
        } catch (\Throwable) {
        }

        return view('welcome', [
            'pengaturan' => $pengaturan,
        ]);
    }

    /**
     * Show the dedicated self-service kiosk registration page.
     */
    public function index(Request $request): View
    {
        $pengaturan = null;
        try {
            $pengaturan = Pengaturan::query()->first();
        } catch (\Throwable) {
        }

        $asramaList = [];
        $kamarList = [];
        $sekolahList = [];
        $kelasList = [];

        try {
            $asramaList = Santri::getDistinctAsrama();
            $kamarList = Santri::getDistinctKamar();
            $sekolahList = Santri::getDistinctSekolah();
            $kelasList = Santri::getDistinctKelas();
        } catch (\Throwable) {
        }

        return view('kiosk.index', [
            'pengaturan' => $pengaturan,
            'listAsrama' => $asramaList,
            'asramaList' => $asramaList,
            'kamarList' => $kamarList,
            'sekolahList' => $sekolahList,
            'kelasList' => $kelasList,
        ]);
    }

    /**
     * Search santri for kiosk autocomplete / barcode scan.
     */
    public function searchSantri(KioskSearchSantriRequest $request): JsonResponse
    {
        $q = $request->searchQuery();
        $cleanQ = preg_replace('/^nis[-_:\s]*/i', '', $q) ?? $q;
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        /** @var Collection<int, Santri> $santris */
        $santris = Santri::query()
            ->where(function ($query) use ($q, $cleanQ): void {
                $query->where('nama', 'like', "%{$q}%")
                    ->orWhere('no_induk', 'like', "%{$q}%")
                    ->orWhere('no_induk', 'like', "%{$cleanQ}%")
                    ->orWhere('no_rm', 'like', "%{$q}%")
                    ->orWhere('id_santri', 'like', "%{$q}%")
                    ->orWhere('id_santri', 'like', "%{$cleanQ}%");
            })
            ->orderByRaw("CASE 
                WHEN no_induk = ? THEN 1 
                WHEN no_induk = ? THEN 2
                WHEN id_santri = ? THEN 3
                WHEN status = 'AKTIF' THEN 4 
                ELSE 5 
            END", [$cleanQ, $q, $cleanQ])
            ->orderBy('nama', 'asc')
            ->limit(12)
            ->get();

        Pendaftaran::bersihkanAntreanKedaluwarsa();

        $santriIds = $santris->pluck('id_santri')->all();

        $activeRegistrations = Pendaftaran::query()
            ->whereIn('id_santri', $santriIds)
            ->where(function ($q) use ($today): void {
                $q->whereDate('tanggal_daftar', $today)
                    ->orWhereDate('created_at', $today)
                    ->orWhereIn('status', [
                        'MENUNGGU',
                        'DIPERIKSA',
                        'MENUNGGU_PEMERIKSAAN',
                        'MENUNGGU_RAWAT_INAP',
                        PendaftaranStatus::MenungguPemeriksaan->value,
                        PendaftaranStatus::MenungguRawatInap->value,
                    ]);
            })
            ->whereNotIn('status', [
                PendaftaranStatus::Batal->value,
                'BATAL',
                'BATAL_KEDALUWARSA',
            ])
            ->orderBy('id_pendaftaran', 'desc')
            ->get()
            ->keyBy('id_santri');

        $rows = $santris->map(function (Santri $s) use ($activeRegistrations): array {
            $reg = $activeRegistrations->get($s->id_santri);

            return [
                'id_santri' => $s->id_santri,
                'no_induk' => $s->no_induk,
                'nis_label' => $s->nis_label,
                'tipe_pasien' => $s->tipe_pasien,
                'no_rm' => $s->no_rm,
                'nama' => $s->nama,
                'asrama' => $s->asrama ?? '',
                'kamar' => $s->kamar ?? '',
                'status' => $s->status instanceof SantriStatus ? $s->status->value : (string) $s->status,
                'sudah_daftar' => $reg !== null,
                'no_antrean' => $reg ? $reg->nomor_antrean : null,
                'status_antrean' => $reg ? (string) $reg->status : null,
                'no_pendaftaran' => $reg ? $reg->no_pendaftaran : null,
            ];
        });

        return response()->json($rows);
    }

    /**
     * Check santri status and eligibility for kiosk queue ticket.
     */
    public function cekSantri(Request $request): JsonResponse
    {
        $id = trim((string) ($request->input('id_santri') ?? $request->input('nis') ?? $request->input('no_rm') ?? $request->input('q') ?? ''));
        $cleanId = preg_replace('/^nis[-_:\s]*/i', '', $id) ?? $id;

        if ($cleanId === '') {
            return response()->json([
                'status' => false,
                'message' => 'Parameter identitas santri tidak boleh kosong.',
            ], 422);
        }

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

        $statusStr = $santri->status instanceof SantriStatus ? $santri->status->value : (string) $santri->status;

        if ($santri->status !== SantriStatus::Aktif) {
            return response()->json([
                'status' => false,
                'message' => 'Status santri tidak aktif (Alumni/Keluar). Silakan hubungi petugas loket pendaftaran.',
                'status_santri' => $statusStr,
                'santri' => [
                    'id_santri' => $santri->id_santri,
                    'no_induk' => $santri->no_induk,
                    'nis_label' => $santri->nis_label,
                    'tipe_pasien' => $santri->tipe_pasien,
                    'no_rm' => $santri->no_rm,
                    'nama' => $santri->nama,
                    'status' => $statusStr,
                ],
            ], 422);
        }

        // Skenario B: Cek apakah santri sedang dirawat aktif di Rawat Inap
        $activeRi = \App\Models\RawatInap::query()
            ->where('id_santri', $santri->id_santri)
            ->where('status', 'DIRAWAT')
            ->first();

        if ($activeRi) {
            return response()->json([
                'status' => false,
                'message' => "Santri masih berstatus pasien aktif di Rawat Inap (Kamar: {$activeRi->kamar} - Bed: {$activeRi->tempat_tidur}). Selesaikan proses rawat inap terlebih dahulu.",
                'is_hospitalized' => true,
                'rawat_inap' => [
                    'kamar' => $activeRi->kamar,
                    'tempat_tidur' => $activeRi->tempat_tidur,
                ],
            ], 422);
        }

        return response()->json([
            'status' => true,
            'message' => 'Santri berstatus aktif dan siap mendaftar.',
            'status_santri' => $statusStr,
            'santri' => [
                'id_santri' => $santri->id_santri,
                'no_induk' => $santri->no_induk,
                'nis_label' => $santri->nis_label,
                'tipe_pasien' => $santri->tipe_pasien,
                'no_rm' => $santri->no_rm,
                'nama' => $santri->nama,
                'status' => $statusStr,
                'asrama' => $santri->asrama ?? '',
                'kamar' => $santri->kamar ?? '',
            ],
        ]);
    }

    /**
     * Handle public self-registration for clinical outpatient/inpatient queue.
     */
    public function register(
        KioskRegisterQueueRequest $request,
        RegistrationQueueService $queueService
    ): JsonResponse {
        try {
            $idSantri = (string) $request->validated('id_santri');
            $pelayanan = $request->pelayananType();
            $keluhan = (string) ($request->validated('keluhan_awal') ?? '');

            // Validasi status santri sebelum mencetak tiket antrean di Kiosk
            /** @var Santri|null $santri */
            $santri = Santri::query()->where('id_santri', $idSantri)->first();
            if ($santri && $santri->status !== SantriStatus::Aktif) {
                return response()->json([
                    'status' => false,
                    'message' => 'Status santri tidak aktif (Alumni/Keluar). Silakan hubungi petugas loket pendaftaran.',
                    'status_santri' => $santri->status instanceof SantriStatus ? $santri->status->value : (string) $santri->status,
                ], 422);
            }

            $data = $queueService->register(
                santriId: $idSantri,
                pelayanan: $pelayanan,
                keluhanAwal: $keluhan !== '' ? $keluhan : null,
                userId: Auth::id(),
                allowNonAktif: false
            );

            return response()->json([
                'status' => true,
                'message' => 'Pendaftaran berhasil! Silakan datang ke klinik dan tunjukkan nomor antrean Anda.',
                'no_pendaftaran' => $data['no_pendaftaran'],
                'nomor_antrean' => $data['nomor_antrean_angka'],
                'nomor_antrean_label' => $data['nomor_antrean_label'],
                'id_pendaftaran' => $data['id_pendaftaran'],
                'nama' => $data['nama'],
                'tanggal' => $data['tanggal'],
                'tujuan' => $data['tujuan'],
                'estimasi_poli' => $data['estimasi_poli'],
                'barcode_payload' => $data['barcode_payload'],
                'data' => $data,
            ]);
        } catch (ValidationException $e) {
            $firstMessage = collect($e->errors())->flatten()->first() ?? 'Data pendaftaran tidak valid.';

            return response()->json([
                'status' => false,
                'message' => $firstMessage,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'Terjadi kesalahan sistem saat memproses nomor antrean. Silakan coba sesaat lagi.',
            ], 500);
        }
    }

    /**
     * Handle public self-registration for clinical outpatient/inpatient queue (alias / helper).
     */
    public function daftar(
        KioskRegisterQueueRequest $request,
        RegistrationQueueService $queueService
    ): JsonResponse {
        return $this->register($request, $queueService);
    }

    /**
     * Handle public self-registration for new santri (without existing NIS or card).
     */
    public function registerBaru(
        Request $request,
        RegistrationQueueService $queueService
    ): JsonResponse {
        $jenisPasien = strtoupper(trim((string) $request->input('jenis_pasien', 'SANTRI_BARU')));
        $isAsatidzUmum = in_array($jenisPasien, ['ASATIDZ_UMUM', 'UMUM', 'ASATIDZ', 'GURU']);

        if ($isAsatidzUmum) {
            $validator = Validator::make($request->all(), [
                'nama_lengkap' => ['required', 'string', 'max:150'],
                'jenis_kelamin' => ['required', 'in:L,P'],
                'kategori_pasien' => ['nullable', 'string', 'max:80'],
                'no_hp' => ['nullable', 'string', 'max:30'],
                'unit_tugas' => ['nullable', 'string', 'max:100'],
                'alamat' => ['nullable', 'string', 'max:255'],
                'poli' => ['nullable', 'string', 'max:100'],
                'keluhan_awal' => ['required', 'string', 'max:500'],
            ], [
                'nama_lengkap.required' => 'Nama lengkap pasien wajib diisi.',
                'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih (Laki-laki / Perempuan).',
                'jenis_kelamin.in' => 'Pilihan jenis kelamin tidak valid.',
                'keluhan_awal.required' => 'Keluhan atau alasan kunjungan wajib diisi.',
            ]);
        } else {
            $validator = Validator::make($request->all(), [
                'nama_lengkap' => ['required', 'string', 'max:150'],
                'jenis_kelamin' => ['required', 'in:L,P'],
                'tanggal_lahir' => ['nullable', 'date'],
                'tempat_lahir' => ['nullable', 'string', 'max:100'],
                'asrama' => ['nullable', 'string', 'max:100'],
                'kamar' => ['nullable', 'string', 'max:50'],
                'sekolah' => ['nullable', 'string', 'max:100'],
                'kelas' => ['nullable', 'string', 'max:50'],
                'nis' => ['nullable', 'string', 'max:30', 'unique:santri,no_induk'],
                'golongan_darah' => ['nullable', 'in:A,B,AB,O'],
                'nama_ayah' => ['nullable', 'string', 'max:150'],
                'nama_ibu' => ['nullable', 'string', 'max:150'],
                'nama_wali' => ['nullable', 'string', 'max:150'],
                'no_hp_wali' => ['nullable', 'string', 'max:30'],
                'alamat' => ['nullable', 'string', 'max:255'],
                'kelurahan' => ['nullable', 'string', 'max:100'],
                'kecamatan' => ['nullable', 'string', 'max:100'],
                'kabupaten' => ['nullable', 'string', 'max:100'],
                'provinsi' => ['nullable', 'string', 'max:100'],
                'alergi' => ['nullable', 'string', 'max:255'],
                'riwayat_penyakit' => ['nullable', 'string', 'max:255'],
                'poli' => ['nullable', 'string', 'max:100'],
                'keluhan_awal' => ['required', 'string', 'max:500'],
            ], [
                'nama_lengkap.required' => 'Nama lengkap santri wajib diisi.',
                'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih (Laki-laki / Perempuan).',
                'jenis_kelamin.in' => 'Pilihan jenis kelamin tidak valid.',
                'keluhan_awal.required' => 'Keluhan atau alasan kunjungan wajib diisi.',
                'nis.unique' => 'Nomor Induk Santri (NIS) tersebut sudah terdaftar di sistem.',
            ]);
        }

        if ($validator->fails()) {
            $firstMessage = collect($validator->errors())->flatten()->first() ?? 'Data pendaftaran pasien baru tidak valid.';

            return response()->json([
                'status' => false,
                'message' => $firstMessage,
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        $namaLengkap = strtoupper(trim((string) $validated['nama_lengkap']));
        $jenisKelamin = (string) $validated['jenis_kelamin'];
        $poli = ! empty($validated['poli']) ? trim((string) $validated['poli']) : 'Rawat Jalan';
        $keluhanAwal = trim((string) $validated['keluhan_awal']);
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        try {
            return DB::transaction(function () use (
                $isAsatidzUmum,
                $validated,
                $namaLengkap,
                $jenisKelamin,
                $poli,
                $keluhanAwal,
                $today,
                $queueService
            ): JsonResponse {
                if ($isAsatidzUmum) {
                    $kategori = ! empty($validated['kategori_pasien']) ? trim((string) $validated['kategori_pasien']) : 'UMUM';
                    $unitTugas = ! empty($validated['unit_tugas']) ? trim((string) $validated['unit_tugas']) : null;
                    $noHp = ! empty($validated['no_hp']) ? trim((string) $validated['no_hp']) : null;
                    $alamat = ! empty($validated['alamat']) ? trim((string) $validated['alamat']) : null;

                    // Cek duplikasi pendaftaran di hari yang sama
                    $existingToday = Pendaftaran::query()
                        ->join('santri', 'pendaftaran.id_santri', '=', 'santri.id_santri')
                        ->whereDate('pendaftaran.tanggal_daftar', $today)
                        ->where('pendaftaran.status', '!=', PendaftaranStatus::Batal->value)
                        ->whereRaw('LOWER(TRIM(santri.nama)) = ?', [strtolower($namaLengkap)])
                        ->where('santri.asrama', $kategori)
                        ->lockForUpdate()
                        ->first(['pendaftaran.*', 'santri.nama', 'santri.asrama', 'santri.no_rm']);

                    if ($existingToday) {
                        return response()->json([
                            'status' => false,
                            'message' => "Pasien '{$namaLengkap}' ({$kategori}) sudah mendaftar antrean hari ini dengan Nomor Antrean {$existingToday->nomor_antrean}.",
                            'nomor_antrean' => $existingToday->nomor_antrean,
                            'id_pendaftaran' => $existingToday->id_pendaftaran,
                            'sudah_daftar' => true,
                        ], 422);
                    }

                    // Cari atau buat master pasien umum di tabel santri
                    $santri = Santri::query()
                        ->where('tipe_pasien', Santri::TIPE_UMUM)
                        ->whereRaw('LOWER(TRIM(nama)) = ?', [strtolower($namaLengkap)])
                        ->where('asrama', $kategori)
                        ->lockForUpdate()
                        ->first();

                    if (! $santri) {
                        $santri = new Santri();
                        $santri->id_santri = Santri::generateUniqueId();
                        $santri->no_rm = Santri::generateUniqueNoRm();
                        $santri->nama = $namaLengkap;
                        $santri->jenis_kelamin = $jenisKelamin;
                        $santri->asrama = $kategori;
                        $santri->kamar = $unitTugas;
                        $santri->no_hp_wali = $noHp;
                        $santri->alamat = $alamat;
                        $santri->status = SantriStatus::Aktif;
                        $santri->tipe_pasien = Santri::TIPE_UMUM;
                        $santri->save();
                    }
                } else {
                    $tanggalLahir = ! empty($validated['tanggal_lahir']) ? Carbon::parse((string) $validated['tanggal_lahir'])->format('Y-m-d') : null;
                    $tempatLahir = ! empty($validated['tempat_lahir']) ? trim((string) $validated['tempat_lahir']) : null;
                    $asrama = ! empty($validated['asrama']) ? trim((string) $validated['asrama']) : null;
                    $kamar = ! empty($validated['kamar']) ? trim((string) $validated['kamar']) : null;
                    $sekolah = ! empty($validated['sekolah']) ? trim((string) $validated['sekolah']) : null;
                    $kelas = ! empty($validated['kelas']) ? trim((string) $validated['kelas']) : null;
                    $nis = ! empty($validated['nis']) ? trim((string) $validated['nis']) : null;
                    $namaWali = ! empty($validated['nama_wali']) ? trim((string) $validated['nama_wali']) : null;
                    $noHpWali = ! empty($validated['no_hp_wali']) ? trim((string) $validated['no_hp_wali']) : null;
                    $alamat = ! empty($validated['alamat']) ? trim((string) $validated['alamat']) : null;
                    $kelurahan = ! empty($validated['kelurahan']) ? trim((string) $validated['kelurahan']) : null;
                    $kecamatan = ! empty($validated['kecamatan']) ? trim((string) $validated['kecamatan']) : null;
                    $kabupaten = ! empty($validated['kabupaten']) ? trim((string) $validated['kabupaten']) : null;
                    $provinsi = ! empty($validated['provinsi']) ? trim((string) $validated['provinsi']) : null;
                    $alergi = ! empty($validated['alergi']) ? trim((string) $validated['alergi']) : null;
                    $riwayatPenyakit = ! empty($validated['riwayat_penyakit']) ? trim((string) $validated['riwayat_penyakit']) : null;

                    // 1. Validasi NIS terhadap id_santri jika diisi
                    if ($nis !== null) {
                        $nisExists = Santri::query()
                            ->where('no_induk', $nis)
                            ->orWhere('id_santri', $nis)
                            ->lockForUpdate()
                            ->exists();

                        if ($nisExists) {
                            return response()->json([
                                'status' => false,
                                'message' => "Nomor Induk Santri (NIS) '{$nis}' sudah terdaftar. Silakan cari nama atau scan kartu di layar utama.",
                            ], 422);
                        }
                    }

                    // 2. Pencegahan Registrasi Ganda di hari yang sama
                    $queryCheck = Pendaftaran::query()
                        ->join('santri', 'pendaftaran.id_santri', '=', 'santri.id_santri')
                        ->whereDate('pendaftaran.tanggal_daftar', $today)
                        ->where('pendaftaran.status', '!=', PendaftaranStatus::Batal->value)
                        ->whereRaw('LOWER(TRIM(santri.nama)) = ?', [strtolower($namaLengkap)]);

                    if ($asrama !== null) {
                        $queryCheck->whereRaw('LOWER(TRIM(santri.asrama)) = ?', [strtolower($asrama)]);
                    }
                    if ($tanggalLahir !== null) {
                        $queryCheck->where('santri.tanggal_lahir', $tanggalLahir);
                    }

                    $existingToday = $queryCheck->lockForUpdate()->first(['pendaftaran.*', 'santri.nama', 'santri.asrama', 'santri.no_rm']);

                    if ($existingToday) {
                        return response()->json([
                            'status' => false,
                            'message' => "Santri '{$namaLengkap}' sudah mendaftar antrean hari ini dengan Nomor Antrean {$existingToday->nomor_antrean}.",
                            'nomor_antrean' => $existingToday->nomor_antrean,
                            'id_pendaftaran' => $existingToday->id_pendaftaran,
                            'sudah_daftar' => true,
                        ], 422);
                    }

                    // 3. Pembuatan Santri Baru
                    /** @var Santri|null $santri */
                    $santri = null;
                    if ($nis !== null) {
                        $santri = Santri::query()->where('no_induk', $nis)->lockForUpdate()->first();
                    }

                    if (! $santri) {
                        $qFinder = Santri::query()
                            ->where('tipe_pasien', Santri::TIPE_SANTRI)
                            ->whereRaw('LOWER(TRIM(nama)) = ?', [strtolower($namaLengkap)]);
                        if ($tanggalLahir) {
                            $qFinder->where('tanggal_lahir', $tanggalLahir);
                        }
                        if ($asrama) {
                            $qFinder->whereRaw('LOWER(TRIM(asrama)) = ?', [strtolower($asrama)]);
                        }
                        $santri = $qFinder->lockForUpdate()->first();
                    }

                    if (! $santri) {
                        $noRm = Santri::generateUniqueNoRm();
                        $idSantri = $nis ?: Santri::generateUniqueId();

                        $santri = new Santri();
                        $santri->id_santri = $idSantri;
                        $santri->no_induk = $nis;
                        $santri->no_rm = $noRm;
                        $santri->nama = $namaLengkap;
                        $santri->jenis_kelamin = $jenisKelamin;
                        $santri->tempat_lahir = $tempatLahir;
                        $santri->tanggal_lahir = $tanggalLahir;
                        $santri->golongan_darah = ! empty($validated['golongan_darah']) ? trim((string) $validated['golongan_darah']) : null;
                        $santri->asrama = $asrama;
                        $santri->kamar = $kamar;
                        $santri->sekolah = $sekolah;
                        $santri->kelas = $kelas;
                        $santri->nama_ayah = ! empty($validated['nama_ayah']) ? trim((string) $validated['nama_ayah']) : $namaWali;
                        $santri->nama_ibu = ! empty($validated['nama_ibu']) ? trim((string) $validated['nama_ibu']) : null;
                        $santri->no_hp_wali = $noHpWali;
                        $santri->alamat = $alamat;
                        $santri->kelurahan = $kelurahan;
                        $santri->kecamatan = $kecamatan;
                        $santri->kabupaten = $kabupaten;
                        $santri->provinsi = $provinsi;
                        $santri->alergi = $alergi;
                        $santri->riwayat_penyakit = $riwayatPenyakit;
                        $santri->status = SantriStatus::Aktif;
                        $santri->tipe_pasien = Santri::TIPE_SANTRI;
                        $santri->save();
                    } else {
                        if ($santri->status !== SantriStatus::Aktif) {
                            return response()->json([
                                'status' => false,
                                'message' => 'Status santri tidak aktif (Alumni/Keluar). Silakan hubungi petugas loket pendaftaran.',
                            ], 422);
                        }

                        if ($kamar && empty($santri->kamar)) {
                            $santri->kamar = $kamar;
                            $santri->save();
                        }
                    }
                }

                // 4. Penerbitan Antrean Poli Rawat Jalan
                $queueData = $queueService->register(
                    santriId: $santri->id_santri,
                    pelayanan: PelayananType::RawatJalan,
                    keluhanAwal: $keluhanAwal,
                    userId: Auth::id(),
                    allowNonAktif: false
                );

                // Audit Log Aktivitas
                $logLabel = $isAsatidzUmum ? 'KIOSK_PENDAFTARAN_ASATIDZ_UMUM' : 'KIOSK_PENDAFTARAN_SANTRI_BARU';
                LogAktivitas::catat(
                    $logLabel,
                    "Pendaftaran mandiri pasien baru ({$santri->nama}, RM: {$santri->no_rm}) dengan nomor antrean {$queueData['nomor_antrean_label']}",
                    'PENDAFTARAN',
                    [
                        'id_santri' => $santri->id_santri,
                        'no_rm' => $santri->no_rm,
                        'nomor_antrean' => $queueData['nomor_antrean_label'],
                        'poli' => $poli,
                        'jenis_pasien' => $isAsatidzUmum ? 'ASATIDZ_UMUM' : 'SANTRI_BARU',
                    ]
                );

                return response()->json([
                    'status' => true,
                    'message' => 'Pendaftaran pasien baru berhasil dan nomor antrean diterbitkan!',
                    'no_pendaftaran' => $queueData['no_pendaftaran'],
                    'nomor_antrean' => $queueData['nomor_antrean_angka'],
                    'nomor_antrean_label' => $queueData['nomor_antrean_label'],
                    'id_pendaftaran' => $queueData['id_pendaftaran'],
                    'nama' => $santri->nama,
                    'no_rm' => $santri->no_rm,
                    'no_induk' => $santri->nis_label,
                    'asrama' => $santri->asrama ?: '-',
                    'kamar' => $santri->kamar ?: '-',
                    'poli' => $poli,
                    'tanggal' => $queueData['tanggal'],
                    'tujuan' => $queueData['tujuan'],
                    'estimasi_poli' => $queueData['estimasi_poli'],
                    'print_url' => route('kiosk.cetak', ['id' => $queueData['id_pendaftaran']]),
                    'data' => $queueData,
                ]);
            }, 5);
        } catch (ValidationException $e) {
            $firstMessage = collect($e->errors())->flatten()->first() ?? 'Data pendaftaran tidak valid.';

            return response()->json([
                'status' => false,
                'message' => $firstMessage,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'Terjadi kesalahan sistem saat memproses antrean pasien baru: ' . $e->getMessage(),
            ], 500);
        }
    }
}
