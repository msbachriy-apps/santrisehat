<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PendaftaranStatus;
use App\Models\Pembayaran;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\Surat;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SuratService
{
    /**
     * Create a clinical letter (referral or sick leave).
     *
     * @param  array{
     *     id_santri: string,
     *     jenis_surat: string,
     *     asal_data?: string|null,
     *     id_pemeriksaan?: int|null,
     *     id_rawat_inap?: int|null,
     *     tujuan_rujukan?: string|null,
     *     tujuan?: string|null,
     *     diagnosis?: string|null,
     *     isi_surat?: string|null,
     *     nama_penanggung_jawab?: string|null,
     *     no_wa?: string|null,
     *     tanggal_mulai?: string|null,
     *     tanggal_selesai?: string|null,
     *     lama_hari?: int|null
     * }  $data
     */
    public function buatSurat(array $data, User|int $author): Surat
    {
        $authorId = $author instanceof User ? (int) $author->id_user : (int) $author;

        if (empty($data['id_pemeriksaan']) && empty($data['id_rawat_inap']) && ($data['asal_data'] ?? 'MANUAL') === 'MANUAL') {
            $today = Carbon::now('Asia/Jakarta')->toDateString();

            $hasActivePendaftaran = \App\Models\Pendaftaran::query()
                ->where('id_santri', $data['id_santri'])
                ->whereDate('tanggal_daftar', $today)
                ->whereNotIn('status', ['BATAL', 'SELESAI'])
                ->exists();

            $hasActiveRawatInap = \App\Models\RawatInap::query()
                ->where('id_santri', $data['id_santri'])
                ->whereNotIn('status', ['SELESAI', 'BATAL'])
                ->exists();

            if ($hasActivePendaftaran || $hasActiveRawatInap) {
                throw ValidationException::withMessages([
                    'id_santri' => 'Santri/pasien masih dalam proses pendaftaran atau rawat inap aktif hari ini. Pembuatan surat hanya dapat dilakukan melalui hasil keputusan pemeriksaan atau checkout rawat inap.',
                ]);
            }
        }

        return DB::transaction(function () use ($data, $authorId): Surat {
            $jenis = strtoupper(trim($data['jenis_surat']));
            $prefix = $jenis === 'RUJUK' ? 'SRJ' : 'SKP';

            $dateStr = Carbon::now('Asia/Jakarta')->format('Ymd');
            $nextId = ((int) (Surat::query()->max('id_surat') ?? 0)) + 1;
            $noSurat = sprintf('%s-%s-%04d', $prefix, $dateStr, $nextId);

            $lamaHari = max(1, (int) ($data['lama_hari'] ?? 1));
            if (! empty($data['tanggal_mulai']) && ! empty($data['tanggal_selesai'])) {
                $start = Carbon::parse($data['tanggal_mulai']);
                $end = Carbon::parse($data['tanggal_selesai']);
                $lamaHari = max(1, (int) $start->diffInDays($end) + 1);
            } elseif (! empty($data['tanggal_mulai']) && ! empty($data['lama_hari'])) {
                $lamaHari = max(1, (int) $data['lama_hari']);
                $data['tanggal_selesai'] = Carbon::parse($data['tanggal_mulai'])->addDays($lamaHari - 1)->toDateString();
            }

            $diagnosis = $data['diagnosis'] ?? null;
            $tujuan = $data['tujuan'] ?? $data['tujuan_rujukan'] ?? null;

            /** @var Surat $surat */
            $surat = Surat::query()->create([
                'no_surat' => $noSurat,
                'asal_data' => $data['asal_data'] ?? 'MANUAL',
                'id_santri' => $data['id_santri'],
                'id_pemeriksaan' => $data['id_pemeriksaan'] ?? null,
                'id_rawat_inap' => $data['id_rawat_inap'] ?? null,
                'jenis_surat' => $jenis,
                'tujuan_rujukan' => $data['tujuan_rujukan'] ?? $tujuan,
                'tujuan' => $tujuan,
                'diagnosis' => $diagnosis,
                'diagnosa' => $diagnosis,
                'isi_surat' => $data['isi_surat'] ?? null,
                'nama_penanggung_jawab' => $data['nama_penanggung_jawab'] ?? null,
                'no_wa' => $data['no_wa'] ?? null,
                'tanggal_mulai' => $data['tanggal_mulai'] ?? null,
                'tanggal_selesai' => $data['tanggal_selesai'] ?? null,
                'lama_hari' => $lamaHari,
                'tanggal_surat' => Carbon::now('Asia/Jakarta'),
                'dibuat_oleh' => $authorId,
                'status' => 'DRAFT',
                'created_by' => $authorId,
            ]);

            // Sinkronkan ke kasir & tagihan pembayaran (meskipun santri belum memiliki pendaftaran sebelumnya)
            $this->sinkronkanPembayaranSurat($surat, $authorId);

            return $surat->load(['santri', 'pemeriksaan', 'rawatInap', 'pembuat']);
        });
    }

    /**
     * Update draft medical letter data.
     *
     * @param  array{
     *     jenis_surat?: string|null,
     *     tujuan_rujukan?: string|null,
     *     tujuan?: string|null,
     *     diagnosis?: string|null,
     *     diagnosa?: string|null,
     *     isi_surat?: string|null,
     *     nama_penanggung_jawab?: string|null,
     *     no_wa?: string|null,
     *     tanggal_mulai?: string|null,
     *     tanggal_selesai?: string|null,
     *     lama_hari?: int|null
     * }  $data
     *
     * @throws ValidationException
     */
    public function updateSurat(int $idSurat, array $data, User|int $updater): Surat
    {
        $updaterId = $updater instanceof User ? (int) $updater->id_user : (int) $updater;

        /** @var Surat|null $surat */
        $surat = Surat::query()->where('id_surat', $idSurat)->first();

        if (! $surat) {
            throw ValidationException::withMessages([
                'id_surat' => 'Data surat tidak ditemukan.',
            ]);
        }

        if ($surat->status !== 'DRAFT') {
            throw ValidationException::withMessages([
                'status' => 'Surat yang sudah disetujui atau dicetak tidak dapat diedit kembali.',
            ]);
        }

        $lamaHari = max(1, (int) ($data['lama_hari'] ?? $surat->lama_hari));
        if (! empty($data['tanggal_mulai']) && ! empty($data['tanggal_selesai'])) {
            $start = Carbon::parse($data['tanggal_mulai']);
            $end = Carbon::parse($data['tanggal_selesai']);
            $lamaHari = max(1, (int) $start->diffInDays($end) + 1);
        } elseif (! empty($data['tanggal_mulai']) && ! empty($data['lama_hari'])) {
            $lamaHari = max(1, (int) $data['lama_hari']);
            $data['tanggal_selesai'] = Carbon::parse($data['tanggal_mulai'])->addDays($lamaHari - 1)->toDateString();
        }

        $diagnosis = $data['diagnosis'] ?? ($data['diagnosa'] ?? $surat->diagnosis);
        $tujuan = $data['tujuan'] ?? ($data['tujuan_rujukan'] ?? $surat->tujuan);

        $surat->update([
            'jenis_surat' => ! empty($data['jenis_surat']) ? strtoupper(trim((string) $data['jenis_surat'])) : $surat->jenis_surat,
            'tujuan_rujukan' => $data['tujuan_rujukan'] ?? $tujuan,
            'tujuan' => $tujuan,
            'diagnosis' => $diagnosis,
            'diagnosa' => $diagnosis,
            'isi_surat' => $data['isi_surat'] ?? $surat->isi_surat,
            'nama_penanggung_jawab' => $data['nama_penanggung_jawab'] ?? $surat->nama_penanggung_jawab,
            'no_wa' => $data['no_wa'] ?? $surat->no_wa,
            'tanggal_mulai' => $data['tanggal_mulai'] ?? $surat->tanggal_mulai,
            'tanggal_selesai' => $data['tanggal_selesai'] ?? $surat->tanggal_selesai,
            'lama_hari' => $lamaHari,
            'updated_by' => $updaterId,
        ]);

        return $surat->fresh(['santri', 'pemeriksaan', 'rawatInap', 'pembuat', 'penyetuju']) ?? $surat;
    }

    /**
     * Approve official medical letter and sync surat fee to Kasir if configured.
     *
     * @throws ValidationException
     */
    public function approveSurat(int $idSurat, User|int $approver): Surat
    {
        $approverId = $approver instanceof User ? (int) $approver->id_user : (int) $approver;

        /** @var Surat|null $surat */
        $surat = Surat::query()->where('id_surat', $idSurat)->first();

        if (! $surat) {
            throw ValidationException::withMessages([
                'id_surat' => 'Data surat tidak ditemukan.',
            ]);
        }

        if ($approver instanceof User) {
            $roleRaw = is_object($approver->role) ? $approver->role->value : (string) $approver->role;
            $role = strtolower(trim($roleRaw));
            $isSuperAdmin = in_array($role, ['admin', 'superadmin', 'super_admin'], true);

            $isRujuk = in_array(strtoupper((string) $surat->jenis_surat), ['RUJUK', 'RUJUKAN'], true);
            $isPulang = in_array(strtoupper((string) $surat->jenis_surat), ['PULANG', 'IZIN_PULANG'], true);

            if ($isRujuk && ! in_array($role, ['dokter', 'perawat'], true) && ! $isSuperAdmin) {
                abort(403, 'Surat Rujukan hanya dapat disetujui oleh Dokter atau Perawat.');
            }

            if ($isPulang && ! in_array($role, ['pengurus', 'perawat', 'dokter'], true) && ! $isSuperAdmin) {
                abort(403, 'Surat Izin Pulang hanya dapat disetujui oleh Pengurus, Perawat, atau Dokter.');
            }
        }

        $now = Carbon::now('Asia/Jakarta');
        $signerRole = $approver instanceof User
            ? (is_object($approver->role) ? $approver->role->value : (string) $approver->role)
            : null;
        $signerName = $approver instanceof User
            ? ($approver->name ?: ($approver->nama_lengkap ?: $approver->username))
            : null;

        $surat->update([
            'status' => 'DISETUJUI',
            'disetujui_oleh' => $approverId,
            'tanggal_disetujui' => $now,
            'approved_at' => $now,
            'signer_role' => $signerRole,
            'signer_name' => $signerName,
            'updated_by' => $approverId,
        ]);

        // Sinkronisasikan biaya surat ke Pembayaran Kasir
        $this->sinkronkanPembayaranSurat($surat, $approverId);

        $surat->refresh();

        return $surat->load(['santri', 'penyetuju', 'pembuat']);
    }

    /**
     * Get print-ready payload for surat and mark as printed.
     *
     * @return array{
     *     surat: Surat,
     *     klinik: Pengaturan|null,
     *     kop_surat: array{nama_klinik: string, alamat: string, telepon: string, pimpinan: string}
     * }
     *
     * @throws ValidationException
     */
    public function cetakSurat(int $idSurat, User|int $printer): array
    {
        $printerId = $printer instanceof User ? (int) $printer->id_user : (int) $printer;

        /** @var Surat|null $surat */
        $surat = Surat::query()->with(['santri', 'pemeriksaan', 'rawatInap', 'pembuat', 'penyetuju'])->find($idSurat);

        if (! $surat) {
            throw ValidationException::withMessages([
                'id_surat' => 'Data surat tidak ditemukan.',
            ]);
        }

        $now = Carbon::now('Asia/Jakarta');
        $surat->update([
            'status' => 'DICETAK',
            'tanggal_cetak' => $now,
            'updated_by' => $printerId,
        ]);

        /** @var Pengaturan|null $klinik */
        $klinik = Pengaturan::query()->first();

        $surat->refresh();

        return [
            'surat' => $surat->load(['santri', 'pembuat', 'penyetuju']),
            'klinik' => $klinik,
            'kop_surat' => [
                'nama_klinik' => ! empty($klinik->nama_klinik) ? (string) $klinik->nama_klinik : 'POSKESTREN DARUL ULUM BANYUANYAR',
                'alamat' => ! empty($klinik->alamat) ? (string) $klinik->alamat : 'Potoan Daya, Palengaan, Pamekasan, Jawa Timur',
                'telepon' => ! empty($klinik->telepon) ? (string) $klinik->telepon : '(0324) 123456',
                'pimpinan' => ! empty($klinik->pimpinan) ? (string) $klinik->pimpinan : 'Pimpinan Poskestren',
            ],
        ];
    }

    /**
     * Cancel an issued or draft medical letter.
     *
     * @throws ValidationException
     */
    public function batalSurat(int $idSurat, User|int $actor): Surat
    {
        $actorId = $actor instanceof User ? (int) $actor->id_user : (int) $actor;

        /** @var Surat|null $surat */
        $surat = Surat::query()->where('id_surat', $idSurat)->first();

        if (! $surat) {
            throw ValidationException::withMessages([
                'id_surat' => 'Data surat tidak ditemukan.',
            ]);
        }

        if ($surat->status === 'BATAL') {
            throw ValidationException::withMessages([
                'status' => 'Surat ini sudah dibatalkan sebelumnya.',
            ]);
        }

        $surat->update([
            'status' => 'BATAL',
            'updated_by' => $actorId,
        ]);

        // Jika surat terhubung ke Pembayaran yang belum lunas, sesuaikan atau batalkan tagihan
        /** @var \App\Models\Pembayaran|null $pembayaran */
        $pembayaran = \App\Models\Pembayaran::query()->where('id_surat', $surat->id_surat)->first();
        if ($pembayaran && $pembayaran->status !== 'LUNAS') {
            if ($pembayaran->pendaftaran && $pembayaran->pendaftaran->jenis_pelayanan === 'SURAT') {
                $pembayaran->update([
                    'status' => 'BATAL',
                    'catatan' => trim(($pembayaran->catatan ?? '') . ' [DIBATALKAN KARENA SURAT DIBATALKAN]'),
                    'updated_by' => $actorId,
                ]);
                $pembayaran->pendaftaran->update([
                    'status' => 'BATAL',
                    'updated_by' => $actorId,
                ]);
            } else {
                $pembayaran->update([
                    'id_surat' => null,
                    'updated_by' => $actorId,
                ]);
                if (class_exists(\App\Services\BillingService::class)) {
                    app(\App\Services\BillingService::class)->syncBillingDetails($pembayaran);
                }
            }
        } elseif ($pembayaran && $pembayaran->status === 'LUNAS') {
            $pembayaran->update([
                'status' => 'REFUND',
                'catatan' => trim(($pembayaran->catatan ?? '') . ' [REFUND OTOMATIS KARENA SURAT DIBATALKAN]'),
                'updated_by' => $actorId,
            ]);
            if ($pembayaran->pendaftaran && $pembayaran->pendaftaran->jenis_pelayanan === 'SURAT') {
                $pembayaran->pendaftaran->update([
                    'status' => 'BATAL',
                    'updated_by' => $actorId,
                ]);
            }
            if (class_exists(\App\Models\TransaksiKeuangan::class) && (float) $pembayaran->grand_total > 0) {
                \App\Models\TransaksiKeuangan::recordRefundFromPembayaran(
                    $pembayaran->fresh() ?? $pembayaran,
                    (float) $pembayaran->grand_total,
                    'Refund otomatis karena surat dibatalkan',
                    $actorId
                );
            }
        }

        return $surat->fresh(['santri', 'pembuat', 'penyetuju']) ?? $surat;
    }

    /**
     * Synchronize and ensure a Pembayaran billing record exists for the given Surat,
     * so it immediately appears in Kasir & Pembayaran even if created without previous registration.
     */
    public function sinkronkanPembayaranSurat(Surat $surat, int $userId): ?Pembayaran
    {
        // 1. Cek apakah surat sudah terhubung langsung ke record Pembayaran
        /** @var Pembayaran|null $pembayaran */
        $pembayaran = null;
        if (! empty($surat->id_pemeriksaan)) {
            $pembayaran = Pembayaran::query()->where('id_pemeriksaan', $surat->id_pemeriksaan)->first();
        }
        if (! $pembayaran && ! empty($surat->id_rawat_inap)) {
            $pembayaran = Pembayaran::query()->where('id_rawat_inap', $surat->id_rawat_inap)->first();
        }
        if (! $pembayaran) {
            $pembayaran = Pembayaran::query()->where('id_surat', $surat->id_surat)->first();
        }

        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();
        $dateStr = $now->format('Ymd');
        $timeNow = $now->toTimeString();

        // 2. Jika belum ada pembayaran terhubung, cari pendaftaran aktif santri hari ini
        if (! $pembayaran) {
            /** @var Pendaftaran|null $pendaftaran */
            $pendaftaran = null;

            if (! empty($surat->id_pemeriksaan)) {
                $pendaftaran = Pendaftaran::query()->whereHas('pemeriksaan', fn ($q) => $q->where('id_pemeriksaan', $surat->id_pemeriksaan))->first();
            }
            if (! $pendaftaran && ! empty($surat->id_rawat_inap)) {
                $pendaftaran = Pendaftaran::query()->whereHas('rawatInaps', fn ($q) => $q->where('id_rawat_inap', $surat->id_rawat_inap))->first();
            }
            if (! $pendaftaran) {
                $pendaftaran = Pendaftaran::query()
                    ->where('id_santri', $surat->id_santri)
                    ->whereDate('tanggal_daftar', $today)
                    ->whereNotIn('status', ['BATAL', 'BATAL_KEDALUWARSA'])
                    ->latest('id_pendaftaran')
                    ->first();
            }

            // Jika santri sama sekali belum memiliki pendaftaran hari ini (kasus pembuatan surat langsung tanpa antrean),
            // buat pendaftaran administratif khusus persuratan
            if (! $pendaftaran) {
                $nextRegId = ((int) (Pendaftaran::query()->max('id_pendaftaran') ?? 0)) + 1;
                $noPendaftaran = sprintf('REG-%s-%04d', $dateStr, $nextRegId);
                $jenisLabel = strtoupper((string) $surat->jenis_surat) === 'RUJUK' ? 'Rujukan' : 'Izin Pulang';

                $pendaftaran = Pendaftaran::query()->create([
                    'no_pendaftaran' => $noPendaftaran,
                    'id_santri' => $surat->id_santri,
                    'tujuan' => 'PEMERIKSAAN',
                    'nomor_antrean' => null,
                    'tanggal_daftar' => $today,
                    'jam_daftar' => $timeNow,
                    'jenis_pelayanan' => 'SURAT',
                    'keluhan_awal' => 'Penerbitan Surat ' . $jenisLabel . ' (' . $surat->no_surat . ')',
                    'status' => PendaftaranStatus::MenungguPembayaran->value,
                    'created_by' => $userId,
                ]);
            }

            // Cari atau buat record Pembayaran untuk pendaftaran tersebut
            $pembayaran = Pembayaran::query()->where('id_pendaftaran', $pendaftaran->id_pendaftaran)->first();

            if (! $pembayaran) {
                $nextPaymentId = ((int) (Pembayaran::query()->max('id_pembayaran') ?? 0)) + 1;
                $noPembayaran = sprintf('PAY-%s-%04d', $dateStr, $nextPaymentId);

                $biayaSuratConfig = (float) (Pengaturan::query()->value('biaya_surat') ?? BillingService::DEFAULT_BIAYA_SURAT);
                $biayaPendaftaran = $pendaftaran->jenis_pelayanan === 'SURAT'
                    ? 0.00
                    : (float) (Pengaturan::query()->value('biaya_pendaftaran') ?? 3000.00);

                $grandTotal = $biayaPendaftaran + $biayaSuratConfig;

                $pembayaran = Pembayaran::query()->create([
                    'no_pembayaran' => $noPembayaran,
                    'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                    'id_pemeriksaan' => $surat->id_pemeriksaan,
                    'id_rawat_inap' => $surat->id_rawat_inap,
                    'id_surat' => $surat->id_surat,
                    'biaya_pendaftaran' => $biayaPendaftaran,
                    'biaya_tindakan' => 0.00,
                    'biaya_rawat_inap' => 0.00,
                    'biaya_surat' => $biayaSuratConfig,
                    'biaya_lain' => 0.00,
                    'diskon' => 0.00,
                    'grand_total' => $grandTotal,
                    'total_bayar' => $grandTotal,
                    'status' => 'BELUM_LUNAS',
                    'created_by' => $userId,
                ]);
            } else {
                if (empty($pembayaran->id_surat)) {
                    $pembayaran->update([
                        'id_surat' => $surat->id_surat,
                        'updated_by' => $userId,
                    ]);
                }
            }
        } else {
            if (empty($pembayaran->id_surat)) {
                $pembayaran->update([
                    'id_surat' => $surat->id_surat,
                    'updated_by' => $userId,
                ]);
            }
        }

        // Sinkronkan rincian biaya surat ke tabel pembayaran_detail
        if ($pembayaran && class_exists(BillingService::class)) {
            app(BillingService::class)->syncBillingDetails($pembayaran);
        }

        return $pembayaran;
    }
}
