<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PelayananType;
use App\Enums\PembayaranStatus;
use App\Enums\PendaftaranStatus;
use App\Enums\SantriStatus;
use App\Models\Pembayaran;
use App\Models\PembayaranDetail;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\RawatInap;
use App\Models\Santri;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrationQueueService
{
    /**
     * Cache lock key to serialize daily registration & queue number assignment.
     */
    public const string LOCK_KEY = 'santrisehat_pendaftaran_harian';

    /**
     * Timeout for acquiring the atomic lock in seconds.
     */
    public const int LOCK_TIMEOUT_SECONDS = 10;

    /**
     * Wait time when blocking for the atomic lock in seconds.
     */
    public const int LOCK_WAIT_SECONDS = 5;

    /**
     * Register a santri for clinical service with concurrency safety.
     *
     * @return array{
     *     pendaftaran: Pendaftaran,
     *     pembayaran: Pembayaran,
     *     santri: Santri,
     *     nomor_antrean: string,
     *     nomor_antrean_angka: int,
     *     nomor_antrean_label: string,
     *     no_pendaftaran: string,
     *     no_pembayaran: string,
     *     id_pendaftaran: int,
     *     id_santri: string,
     *     nama: string,
     *     tanggal: string,
     *     tujuan: string,
     *     estimasi_poli: string,
     *     barcode_payload: string
     * }
     *
     * @throws ValidationException
     */
    public function register(
        string $santriId,
        PelayananType|string $pelayanan = PelayananType::RawatJalan,
        ?string $keluhanAwal = null,
        ?int $userId = null,
        bool $allowNonAktif = false
    ): array {
        $pelayananType = is_string($pelayanan)
            ? (PelayananType::tryFrom($pelayanan) ?? PelayananType::RawatJalan)
            : $pelayanan;

        return $this->executeWithLock(function () use ($santriId, $pelayananType, $keluhanAwal, $userId, $allowNonAktif): array {
            return DB::transaction(function () use ($santriId, $pelayananType, $keluhanAwal, $userId, $allowNonAktif): array {
                return $this->processRegistration($santriId, $pelayananType, $keluhanAwal, $userId, $allowNonAktif);
            }, 5);
        });
    }

    /**
     * Execute an action inside an atomic lock, falling back to direct execution
     * if the underlying cache driver doesn't support lock contracts.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    protected function executeWithLock(Closure $callback): mixed
    {
        try {
            $lock = Cache::lock(self::LOCK_KEY, self::LOCK_TIMEOUT_SECONDS);

            return $lock->block(self::LOCK_WAIT_SECONDS, $callback);
        } catch (\BadMethodCallException) {
            // Driver does not support atomic locks (e.g. file driver).
            // Concurrency is still protected via DB::transaction with pessimistic lockForUpdate().
            return $callback();
        }
    }

    /**
     * Internal atomic processing of santri registration.
     *
     * @return array{
     *     pendaftaran: Pendaftaran,
     *     pembayaran: Pembayaran,
     *     santri: Santri,
     *     nomor_antrean: string,
     *     nomor_antrean_angka: int,
     *     nomor_antrean_label: string,
     *     no_pendaftaran: string,
     *     no_pembayaran: string,
     *     id_pendaftaran: int,
     *     id_santri: string,
     *     nama: string,
     *     tanggal: string,
     *     tujuan: string,
     *     estimasi_poli: string,
     *     barcode_payload: string
     * }
     */
    protected function processRegistration(
        string $santriId,
        PelayananType $pelayananType,
        ?string $keluhanAwal,
        ?int $userId,
        bool $allowNonAktif = false
    ): array {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $timeNow = Carbon::now('Asia/Jakarta')->format('H:i:s');

        // 1. Verifikasi santri aktif
        /** @var Santri|null $santri */
        $santri = Santri::query()
            ->where('id_santri', $santriId)
            ->lockForUpdate()
            ->first();

        if (! $santri) {
            throw ValidationException::withMessages([
                'id_santri' => 'Data santri tidak ditemukan.',
            ]);
        }

        if (! $allowNonAktif && $santri->status !== SantriStatus::Aktif) {
            throw ValidationException::withMessages([
                'id_santri' => 'Status santri tidak aktif (Alumni/Keluar). Silakan hubungi petugas loket pendaftaran.',
            ]);
        }

        // 2. Cek duplikasi pendaftaran di hari yang sama untuk Rawat Jalan & deteksi santri aktif di bangsal (Skenario B)
        if ($pelayananType === PelayananType::RawatJalan) {
            /** @var RawatInap|null $activeRi */
            $activeRi = RawatInap::query()
                ->where('id_santri', $santriId)
                ->where('status', 'DIRAWAT')
                ->lockForUpdate()
                ->first();

            if ($activeRi) {
                throw ValidationException::withMessages([
                    'id_santri' => "Santri masih berstatus pasien aktif di Rawat Inap (Kamar: {$activeRi->kamar} - Bed: {$activeRi->tempat_tidur}). Selesaikan proses rawat inap terlebih dahulu.",
                ]);
            }

            Pendaftaran::bersihkanAntreanKedaluwarsa();

            $existing = Pendaftaran::query()
                ->where('id_santri', $santriId)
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
                ->where('jenis_pelayanan', PelayananType::RawatJalan->value)
                ->whereNotIn('status', [
                    PendaftaranStatus::Batal->value,
                    PendaftaranStatus::Selesai->value,
                    'BATAL',
                    'SELESAI',
                    'BATAL_KEDALUWARSA',
                ])
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'id_santri' => 'Santri ini sudah terdaftar di antrean Rawat Jalan dan masih dalam proses pelayanan.',
                ]);
            }
        }

        // 3. Batasan Rawat Inap: Maksimal 1 kali / tidak sedang dalam perawatan aktif
        if ($pelayananType === PelayananType::RawatInap) {
            $existingRiToday = Pendaftaran::query()
                ->where('id_santri', $santriId)
                ->whereDate('tanggal_daftar', $today)
                ->where('jenis_pelayanan', PelayananType::RawatInap->value)
                ->where('status', '!=', PendaftaranStatus::Batal->value)
                ->lockForUpdate()
                ->first();

            $isHospitalized = RawatInap::query()
                ->where('id_santri', $santriId)
                ->where('status', 'DIRAWAT')
                ->lockForUpdate()
                ->exists();

            if ($existingRiToday || $isHospitalized) {
                throw ValidationException::withMessages([
                    'id_santri' => 'Santri ini sudah memiliki pendaftaran Rawat Inap pada hari ini / sedang dalam perawatan.',
                ]);
            }
        }

        // 4. Generate daily sequential queue number (A-001 / B-001)
        [$formattedQueue, $queueInteger] = $this->resolveNextDailyQueueNumber($pelayananType, $today);

        // 5. Generate no_pendaftaran unik (REG-YYYYMMDD-XXXX)
        $dateStr = Carbon::parse($today)->format('Ymd');
        $nextPendaftaranId = ((int) (Pendaftaran::query()->max('id_pendaftaran') ?? 0)) + 1;
        $noPendaftaran = sprintf('REG-%s-%04d', $dateStr, $nextPendaftaranId);

        // 6. Simpan pendaftaran
        /** @var Pendaftaran $pendaftaran */
        $pendaftaran = Pendaftaran::query()->create([
            'no_pendaftaran' => $noPendaftaran,
            'id_santri' => $santriId,
            'tujuan' => $pelayananType->defaultDestination(),
            'nomor_antrean' => $formattedQueue,
            'tanggal_daftar' => $today,
            'jam_daftar' => $timeNow,
            'jenis_pelayanan' => $pelayananType->value,
            'keluhan_awal' => $keluhanAwal ?? '',
            'status' => $pelayananType->initialStatus(),
            'created_by' => $userId,
        ]);

        // 7. Generate nomor pembayaran & record pembayaran awal
        $nextPaymentId = ((int) (Pembayaran::query()->max('id_pembayaran') ?? 0)) + 1;
        $noPembayaran = sprintf('PAY-%s-%04d', $dateStr, $nextPaymentId);

        $biayaPendaftaran = (float) (Pengaturan::query()->value('biaya_pendaftaran') ?? 3000.00);

        /** @var Pembayaran $pembayaran */
        $pembayaran = Pembayaran::query()->create([
            'no_pembayaran' => $noPembayaran,
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'biaya_pendaftaran' => $biayaPendaftaran,
            'biaya_tindakan' => 0.00,
            'biaya_rawat_inap' => 0.00,
            'biaya_surat' => 0.00,
            'biaya_lain' => 0.00,
            'diskon' => 0.00,
            'grand_total' => $biayaPendaftaran,
            'total_bayar' => $biayaPendaftaran,
            'status' => PembayaranStatus::BelumLunas->value,
            'created_by' => $userId,
        ]);

        if ($biayaPendaftaran > 0) {
            PembayaranDetail::query()->create([
                'id_pembayaran' => $pembayaran->id_pembayaran,
                'nama_biaya' => 'Biaya Registrasi Pendaftaran',
                'harga' => $biayaPendaftaran,
                'qty' => 1,
                'subtotal' => $biayaPendaftaran,
                'keterangan' => 'REGISTRASI',
                'created_at' => Carbon::now('Asia/Jakarta'),
            ]);
        }

        $estimasiPoli = $pelayananType === PelayananType::RawatInap
            ? 'Ruang Rawat Inap'
            : 'Poli Rawat Jalan / Ruang Pemeriksaan';

        return [
            'pendaftaran' => $pendaftaran,
            'pembayaran' => $pembayaran,
            'santri' => $santri,
            'nomor_antrean' => $formattedQueue,
            'nomor_antrean_angka' => $queueInteger,
            'nomor_antrean_label' => $formattedQueue,
            'no_pendaftaran' => $noPendaftaran,
            'no_pembayaran' => $noPembayaran,
            'id_pendaftaran' => (int) $pendaftaran->id_pendaftaran,
            'id_santri' => $santri->id_santri,
            'nama' => (string) $santri->nama,
            'tanggal' => Carbon::parse($today)->format('d/m/Y'),
            'tujuan' => (string) $pendaftaran->tujuan,
            'estimasi_poli' => $estimasiPoli,
            'barcode_payload' => $noPendaftaran,
        ];
    }

    /**
     * Resolves the next daily queue number for the service type.
     *
     * @return array{0: string, 1: int} [formattedQueueNumber, integerNumber]
     */
    public function resolveNextDailyQueueNumber(PelayananType $pelayananType, ?string $date = null): array
    {
        $today = $date ?? Carbon::now('Asia/Jakarta')->toDateString();
        $prefix = $pelayananType->queuePrefix();

        /** @var Pendaftaran|null $lastRecord */
        $lastRecord = Pendaftaran::query()
            ->whereDate('tanggal_daftar', $today)
            ->where(function ($query) use ($prefix, $pelayananType): void {
                $query->where('nomor_antrean', 'like', "{$prefix}%")
                    ->orWhere('jenis_pelayanan', $pelayananType->value);
            })
            ->lockForUpdate()
            ->orderBy('id_pendaftaran', 'desc')
            ->first();

        $lastNumber = 0;
        if ($lastRecord && ! empty($lastRecord->nomor_antrean)) {
            $digits = preg_replace('/[^0-9]/', '', (string) $lastRecord->nomor_antrean);
            if ($digits !== null && $digits !== '') {
                $lastNumber = (int) $digits;
            }
        }

        $nextNumber = $lastNumber + 1;
        $formatted = sprintf('%s-%03d', $prefix, $nextNumber);

        return [$formatted, $nextNumber];
    }

    /**
     * Generate daily queue label without persisting a record.
     */
    public function previewNextQueueNumber(PelayananType $pelayananType, ?CarbonInterface $date = null): string
    {
        $targetDate = $date ? $date->toDateString() : Carbon::now('Asia/Jakarta')->toDateString();
        [$formatted] = $this->resolveNextDailyQueueNumber($pelayananType, $targetDate);

        return $formatted;
    }
}
