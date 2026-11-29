<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\MasterObat;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\RawatInap;
use App\Models\Santri;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardMultiRoleTest extends TestCase
{
    use RefreshDatabase;

    private User $dokterUser;
    private User $perawatUser;
    private User $apotekerUser;
    private User $foUser;
    private User $kasirUser;
    private User $adminMasterUser;
    private User $adminUser;
    private User $pengurusUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dokterUser = User::create([
            'username' => 'dokter_test',
            'nama_lengkap' => 'dr. Medis Pratama',
            'password' => Hash::make('password123'),
            'role' => UserRole::Dokter,
            'status' => UserStatus::Aktif,
        ]);

        $this->perawatUser = User::create([
            'username' => 'perawat_test',
            'nama_lengkap' => 'Ns. Siti Fatimah',
            'password' => Hash::make('password123'),
            'role' => UserRole::Perawat,
            'status' => UserStatus::Aktif,
        ]);

        $this->apotekerUser = User::create([
            'username' => 'apoteker_test',
            'nama_lengkap' => 'Apt. Rahmatullah, S.Farm',
            'password' => Hash::make('password123'),
            'role' => UserRole::Apoteker,
            'status' => UserStatus::Aktif,
        ]);

        $this->foUser = User::create([
            'username' => 'fo_test',
            'nama_lengkap' => 'Ahmad Loket Subhan',
            'password' => Hash::make('password123'),
            'role' => UserRole::Fo,
            'status' => UserStatus::Aktif,
        ]);

        $this->kasirUser = User::create([
            'username' => 'kasir_test',
            'nama_lengkap' => 'Siti Kasir Keuangan',
            'password' => Hash::make('password123'),
            'role' => UserRole::Kasir,
            'status' => UserStatus::Aktif,
        ]);

        $this->adminMasterUser = User::create([
            'username' => 'admin_master_test',
            'nama_lengkap' => 'Ustadz Master Data Santri',
            'password' => Hash::make('password123'),
            'role' => UserRole::AdminMaster,
            'status' => UserStatus::Aktif,
        ]);

        $this->adminUser = User::create([
            'username' => 'admin_test',
            'nama_lengkap' => 'Superadmin Poskestren',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $this->pengurusUser = User::create([
            'username' => 'pengurus_test',
            'nama_lengkap' => 'Ustadz Pengurus Harian',
            'password' => Hash::make('password123'),
            'role' => UserRole::Pengurus,
            'status' => UserStatus::Aktif,
        ]);
    }

    /**
     * Test Role Medis (Dokter & Perawat) renders exactly 6 Medis cards and split activity tables with actual patients.
     */
    public function test_dashboard_renders_medis_cards_and_activity_for_dokter_and_perawat(): void
    {
        $santri = Santri::create([
            'no_induk' => 'NIS-MEDIS-001',
            'no_rm' => 'RM-MEDIS-001',
            'nama' => 'Santri Medis Uji',
            'jenis_kelamin' => 'L',
            'asrama' => 'Asrama Al-Ikhlas',
            'kamar' => 'Kamar 01',
            'status' => 'AKTIF',
        ]);

        $today = Carbon::today('Asia/Jakarta')->toDateString();

        Pendaftaran::create([
            'no_pendaftaran' => 'REG-MEDIS-001',
            'nomor_antrean' => 'POLI-01',
            'id_santri' => $santri->id_santri,
            'tanggal_daftar' => $today,
            'jam_daftar' => '08:00:00',
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'MENUNGGU_PEMERIKSAAN',
            'keluhan_awal' => 'Demam dan pusing',
        ]);

        foreach ([$this->dokterUser, $this->perawatUser] as $medisUser) {
            $response = $this->actingAs($medisUser)->get('/dashboard');

            $response->assertStatus(200);
            $response->assertViewHas('roleGroup', 'medis');
            $response->assertViewHas('cards');

            /** @var array $cards */
            $cards = $response->viewData('cards');
            $this->assertCount(6, $cards);

            $labels = array_column($cards, 'label');
            $this->assertEquals([
                'ANTREAN POLI',
                'SEDANG DIPERIKSA',
                'PASIEN DIRAWAT',
                'BED TERSEDIA',
                'PERLU OBSERVASI',
                'SELESAI HARI INI',
            ], $labels);

            // Subtext checks
            $subtexts = array_column($cards, 'subtext');
            $this->assertEquals([
                'Menunggu Periksa',
                'Pemeriksaan Aktif',
                'Bed Terisi',
                'Kapasitas Kosong',
                'Jadwal Cek TTV',
                'Layanan Tuntas',
            ], $subtexts);

            // Medis activity view partial assertions
            $response->assertSee('Antrean Pasien Poli Hari Ini');
            $response->assertSee('Pasien Rawat Inap Aktif (Bangsal)');
            $response->assertSee('POLI-01');
            $response->assertSee('Santri Medis Uji');
            $response->assertSee('Periksa');
        }
    }

    /**
     * Test Role Apoteker / Farmasi renders exactly 6 Apoteker cards and split activity tables.
     */
    public function test_dashboard_renders_apoteker_cards_and_activity(): void
    {
        $response = $this->actingAs($this->apotekerUser)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertViewHas('roleGroup', 'apoteker');
        $response->assertViewHas('cards');

        /** @var array $cards */
        $cards = $response->viewData('cards');
        $this->assertCount(6, $cards);

        $labels = array_column($cards, 'label');
        $this->assertEquals([
            'RESEP MASUK',
            'MENUNGGU RACIK',
            'SELESAI DISERAHKAN',
            'RESEP RAWAT INAP',
            'STOK KRITIS',
            'HAMPIR KEDALUWARSA',
        ], $labels);

        $subtexts = array_column($cards, 'subtext');
        $this->assertEquals([
            'Total Hari Ini',
            'Perlu Disiapkan',
            'Obat Diterima Santri',
            'Permintaan Bangsal',
            'Di Bawah Batas Minimum',
            'Masa Simpan Menipis',
        ], $subtexts);

        // Apoteker activity view partial assertions
        $response->assertSee('Antrean Penyiapan Resep Poli');
        $response->assertSee('Peringatan Stok Obat Menipis / Kritis');
    }

    /**
     * Test Role Pendaftaran / Front Office renders exactly 6 Pendaftaran cards and antrean loket table.
     */
    public function test_dashboard_renders_pendaftaran_and_fo_cards_and_activity(): void
    {
        $response = $this->actingAs($this->foUser)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertViewHas('roleGroup', 'pendaftaran');
        $response->assertViewHas('cards');

        /** @var array $cards */
        $cards = $response->viewData('cards');
        $this->assertCount(6, $cards);

        $labels = array_column($cards, 'label');
        $this->assertEquals([
            'DAFTAR HARI INI',
            'ANTREAN MENUNGGU',
            'SEDANG DIPERIKSA',
            'SIAP DIBAYAR',
            'TRANSAKSI LUNAS',
            'PENDAPATAN HARI INI',
        ], $labels);

        $subtexts = array_column($cards, 'subtext');
        $this->assertEquals([
            'Registrasi Pasien',
            'Di Ruang Tunggu',
            'Di Ruang Periksa',
            'Siap Dilunasi Kasir',
            'Pembayaran Tuntas',
            'Total Kas Masuk',
        ], $subtexts);

        // Front Office (Pendaftaran & Pembayaran) activity view partial assertions
        $response->assertSee('Antrean Registrasi Loket Hari Ini');
        $response->assertSee('Kasir Siap Bayar');
        $response->assertDontSee('PINTASAN FRONT OFFICE');
        $response->assertDontSee('PINTASAN');
        $response->assertSee('Rekap Kasir FO Hari Ini');
    }

    /**
     * Test Role Admin Master / Data Master renders exactly 6 AdminData cards and kelengkapan data table.
     */
    public function test_dashboard_renders_admindata_and_master_data_cards_and_activity(): void
    {
        $response = $this->actingAs($this->adminMasterUser)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertViewHas('roleGroup', 'admindata');
        $response->assertViewHas('cards');

        /** @var array $cards */
        $cards = $response->viewData('cards');
        $this->assertCount(6, $cards);

        $labels = array_column($cards, 'label');
        $this->assertEquals([
            'SANTRI AKTIF',
            'BELUM ADA RM',
            'MASTER TINDAKAN',
            'MASTER PENYAKIT',
            'KAMAR ASRAMA',
            'REKAP LAPORAN',
        ], $labels);

        $subtexts = array_column($cards, 'subtext');
        $this->assertEquals([
            'Santri Terdaftar',
            'Perlu Generate RM',
            'Tarif Prosedur Medis',
            'Diagnosa ICD-10',
            'Distribusi Bangsal',
            'Total Riwayat Pelayanan',
        ], $subtexts);

        // AdminData activity view partial assertions
        $response->assertSee('Perlu Kelengkapan Data Santri');
        $response->assertSee('Distribusi Kamar & Asrama');
        $response->assertDontSee('PINTASAN ADMIN MASTER');
        $response->assertSee('Tarif & Tindakan Medis');
        $response->assertSee('Penyakit ICD-10');
        $response->assertSee('Laporan & Rekapitulasi');
        $response->assertSee('Unit Lembaga Pendidikan / Sekolah');
        $response->assertViewHas('sekolahSummaryList');
    }

    /**
     * Test Role Kasir / Keuangan renders exactly 6 Kasir cards and ready to pay table.
     */
    public function test_dashboard_renders_kasir_cards_and_activity(): void
    {
        $response = $this->actingAs($this->kasirUser)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertViewHas('roleGroup', 'kasir');
        $response->assertViewHas('cards');

        /** @var array $cards */
        $cards = $response->viewData('cards');
        $this->assertCount(6, $cards);

        $labels = array_column($cards, 'label');
        $this->assertEquals([
            'SIAP DIBAYAR',
            'MENUNGGU KLINIS',
            'TRANSAKSI LUNAS',
            'PENDAPATAN HARI INI',
            'TAGIHAN TERTUNDA',
            'DISKON TERSALUR',
        ], $labels);

        $subtexts = array_column($cards, 'subtext');
        $this->assertEquals([
            'Layanan Sudah Tuntas',
            'Menunggu Poli / Apotek',
            'Transaksi Selesai',
            'Total Kas Masuk',
            'Belum Diselesaikan',
            'Subsidi Santri',
        ], $subtexts);

        // Kasir activity view partial assertions
        $response->assertSee('Daftar Antrean Kasir Siap Bayar');
    }

    /**
     * Test Role Superadmin / Admin / Pengurus renders executive cards and audit trail activity.
     */
    public function test_dashboard_renders_admin_and_pengurus_cards_and_activity(): void
    {
        foreach ([$this->adminUser, $this->pengurusUser] as $admin) {
            $response = $this->actingAs($admin)->get('/dashboard');

            $response->assertStatus(200);
            $response->assertViewHas('roleGroup', 'admin');
            $response->assertViewHas('cards');

            /** @var array $cards */
            $cards = $response->viewData('cards');
            $this->assertCount(6, $cards);

            $labels = array_column($cards, 'label');
            $this->assertEquals([
                'DAFTAR HARI INI',
                'ANTREAN DOKTER',
                'RAWAT INAP',
                'ANTREAN KASIR',
                'STOK KRITIS',
                'DATABASE SANTRI',
            ], $labels);

            $subtexts = array_column($cards, 'subtext');
            $this->assertEquals([
                'Registrasi Pasien',
                'Menunggu Periksa',
                'Pasien Dirawat',
                'Belum Lunas',
                'Obat Batas Minimum',
                'Santri Terdaftar',
            ], $subtexts);

            // Admin activity view partial assertions
            $response->assertSee('Pendaftaran Pasien Hari Ini');
            $response->assertSee('Log Aktivitas Petugas Terkini');
            $response->assertSee('Verifikasi Surat Poskestren Terkini');
        }
    }
}
