<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Apotek;
use App\Models\LogAktivitas;
use App\Models\MasterObat;
use App\Models\Pembayaran;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\RawatInap;
use App\Models\Santri;
use App\Models\Surat;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PengaturanService
{
    /**
     * Retrieve the singleton settings record with sensible defaults.
     */
    public function getSettings(): Pengaturan
    {
        /** @var Pengaturan $setting */
        $setting = Pengaturan::query()->firstOrCreate(
            ['id_pengaturan' => 1],
            [
                'nama_instansi' => 'Pondok Pesantren Mambaul Ulum Bata-Bata',
                'nama_klinik' => 'Balai Pengobatan Masyarakat & Santri (BPMS)',
                'pimpinan' => 'Kepala Poskestren',
                'alamat' => 'Potoan Dajah, Palengaan, Pamekasan, Jawa Timur 69362',
                'kelurahan' => 'Potoan Dajah',
                'kecamatan' => 'Palengaan',
                'kabupaten' => 'Pamekasan',
                'provinsi' => 'Jawa Timur',
                'telepon' => '(0324) 123456',
                'email' => 'poskestren@banyuanyar.net',
                'website' => 'https://banyuanyar.net',
                'biaya_pendaftaran' => 3000.00,
                'biaya_surat' => 5000.00,
                'biaya_rawat_inap' => 20000.00,
                'tampilkan_logo_kop' => true,
            ]
        );

        return $setting;
    }

    /**
     * Get aggregate statistics across clinical and master records.
     *
     * @return array<string, int>
     */
    public function getSystemStats(): array
    {
        return [
            'santri' => Santri::query()->count(),
            'pendaftaran' => Pendaftaran::query()->count(),
            'pemeriksaan' => Pemeriksaan::query()->count(),
            'rawat_inap' => RawatInap::query()->count(),
            'apotek' => Apotek::query()->count(),
            'pembayaran' => Pembayaran::query()->count(),
            'surat' => Surat::query()->count(),
            'obat' => MasterObat::query()->count(),
            'logs' => LogAktivitas::query()->count(),
        ];
    }

    /**
     * Update clinic profile, default rates, and uploaded logo/favicon branding.
     *
     * @param array<string, mixed> $data
     */
    public function updateSettings(array $data, ?UploadedFile $logoFile = null, ?UploadedFile $faviconFile = null): Pengaturan
    {
        $setting = $this->getSettings();

        if ($logoFile !== null) {
            if ($setting->logo && Storage::disk('public')->exists($setting->logo)) {
                Storage::disk('public')->delete($setting->logo);
            }

            $logoPath = $logoFile->store('branding', 'public');
            $data['logo'] = $logoPath;
        }

        if ($faviconFile !== null) {
            if ($setting->favicon && Storage::disk('public')->exists($setting->favicon)) {
                Storage::disk('public')->delete($setting->favicon);
            }

            $faviconPath = $faviconFile->store('branding', 'public');
            $data['favicon'] = $faviconPath;
        }

        $setting->update($data);

        LogAktivitas::catat(
            'PENGATURAN',
            'Memperbarui profil identitas, tarif layanan, dan logo poskestren (' . ($data['nama_klinik'] ?? $setting->nama_klinik) . ')',
            'PENGATURAN'
        );

        return $setting->fresh();
    }

    /**
     * Reset operational/service transactional data while preserving master data and system settings.
     */
    public function resetOperationalData(): void
    {
        $tablesToReset = [
            'stok_keluar',
            'apotek_detail',
            'apotek',
            'pembayaran_detail',
            'pembayaran',
            'surat',
            'rawat_inap_observasi',
            'rawat_inap',
            'pemeriksaan',
            'pendaftaran',
        ];

        Schema::disableForeignKeyConstraints();

        try {
            foreach ($tablesToReset as $table) {
                DB::table($table)->delete();

                if (DB::getDriverName() === 'sqlite') {
                    if (Schema::hasTable('sqlite_sequence')) {
                        DB::table('sqlite_sequence')->where('name', $table)->delete();
                    }
                } elseif (DB::getDriverName() === 'mysql') {
                    DB::statement("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");
                }
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        // Reset antrean monitor TV & cache panggilan aktif
        Cache::forget('antrean_active_call');
        Cache::put('antrean_display_reset_timestamp', now()->timestamp);

        LogAktivitas::catat(
            'RESET_DATA',
            'Melakukan reset seluruh data operasional transaksi pelayanan klinis (10 tabel pelayanan)',
            'PENGATURAN'
        );
    }

    /**
     * Reset master data santri along with their associated clinical/transactional records,
     * while strictly preserving master obat, master penyakit, master tindakan, users, and system settings.
     */
    public function resetSantriData(): int
    {
        $santriCount = Santri::query()->count();

        $tablesToReset = [
            'stok_keluar',
            'apotek_detail',
            'apotek',
            'pembayaran_detail',
            'pembayaran',
            'surat',
            'rawat_inap_observasi',
            'rawat_inap',
            'pemeriksaan',
            'pendaftaran',
            'santri',
        ];

        Schema::disableForeignKeyConstraints();

        try {
            foreach ($tablesToReset as $table) {
                DB::table($table)->delete();

                if (DB::getDriverName() === 'sqlite') {
                    if (Schema::hasTable('sqlite_sequence')) {
                        DB::table('sqlite_sequence')->where('name', $table)->delete();
                    }
                } elseif (DB::getDriverName() === 'mysql') {
                    DB::statement("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");
                }
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        // Reset antrean monitor TV & cache panggilan aktif
        Cache::forget('antrean_active_call');
        Cache::put('antrean_display_reset_timestamp', now()->timestamp);

        LogAktivitas::catat(
            'RESET_SANTRI',
            "Melakukan reset seluruh master data santri ({$santriCount} santri) beserta riwayat transaksi pelayanan terkait",
            'PENGATURAN'
        );

        return $santriCount;
    }
}
