<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PelayananType;
use App\Enums\PembayaranStatus;
use App\Enums\PendaftaranStatus;
use App\Enums\SantriGender;
use App\Enums\SantriStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Apotek;
use App\Models\Pembayaran;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\RawatInap;
use App\Models\Santri;
use App\Models\User;
use App\Services\RegistrationQueueService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MidnightQueueCarryOverTest extends TestCase
{
    use RefreshDatabase;

    protected User $dokter;
    protected User $fo;
    protected User $apoteker;
    protected Santri $santriYesterday;
    protected Santri $santriToday;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-10-25 08:00:00', 'Asia/Jakarta'));

        Pengaturan::create([
            'nama_klinik' => 'POSKESTREN SANTRISEHAT',
            'biaya_pendaftaran' => 5000.00,
        ]);

        $this->dokter = User::create([
            'username' => 'dr_andi',
            'nama_lengkap' => 'dr. Andi Kurniawan',
            'password' => Hash::make('password123'),
            'role' => UserRole::Dokter,
            'status' => UserStatus::Aktif,
        ]);

        $this->fo = User::create([
            'username' => 'fo_petugas',
            'nama_lengkap' => 'Petugas Front Office',
            'password' => Hash::make('password123'),
            'role' => UserRole::Fo,
            'status' => UserStatus::Aktif,
        ]);

        $this->apoteker = User::create([
            'username' => 'apt_siti',
            'nama_lengkap' => 'Siti Apoteker',
            'password' => Hash::make('password123'),
            'role' => UserRole::Apoteker,
            'status' => UserStatus::Aktif,
        ]);

        $this->santriYesterday = Santri::create([
            'id_santri' => '355001',
            'no_induk' => '355001',
            'no_rm' => 'RM-355001',
            'nama' => 'Ahmad Santri Malam',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'Sunan Ampel',
            'kamar' => 'Kamar 01',
            'status' => SantriStatus::Aktif,
        ]);

        $this->santriToday = Santri::create([
            'id_santri' => '355002',
            'no_induk' => '355002',
            'no_rm' => 'RM-355002',
            'nama' => 'Muhammad Santri Pagi',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'Sunan Giri',
            'kamar' => 'Kamar 02',
            'status' => SantriStatus::Aktif,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Uji simulasi: buat data antrean dengan created_at kemarin jam 23:59 dengan status 'MENUNGGU',
     * lalu pastikan data tersebut tetap muncul di layar Poli dan Kiosk hari ini.
     */
    public function test_simulasi_antrean_kemarin_2359_tetap_muncul_di_poli_dan_kiosk_hari_ini(): void
    {
        $now = Carbon::now('Asia/Jakarta');
        $yesterday = $now->copy()->subDay()->toDateString();
        $yesterdayMidnight = Carbon::parse($yesterday . ' 23:59:00', 'Asia/Jakarta');

        // Buat antrean kemarin jam 23:59 berstatus MENUNGGU
        $pendaftaranKemarin = Pendaftaran::create([
            'no_pendaftaran' => 'REG-' . Carbon::parse($yesterday)->format('Ymd') . '-0001',
            'id_santri' => $this->santriYesterday->id_santri,
            'nomor_antrean' => 'A-001',
            'tanggal_daftar' => $yesterday,
            'jam_daftar' => '23:59:00',
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Demam tinggi malam hari',
            'status' => 'MENUNGGU',
            'created_at' => $yesterdayMidnight,
            'updated_at' => $yesterdayMidnight,
        ]);

        // 1. Pastikan muncul di Layar Poli (PemeriksaanController@index & @antrean)
        $respPoliView = $this->actingAs($this->dokter)->get(route('pemeriksaan.index'));
        $respPoliView->assertStatus(200);
        $respPoliView->assertSee('Ahmad Santri Malam');
        $respPoliView->assertSee('A-001');

        $respPoliJson = $this->actingAs($this->dokter)->getJson(route('pemeriksaan.antrean'));
        $respPoliJson->assertStatus(200);
        $respPoliJson->assertJsonFragment([
            'nomor_antrean' => 'A-001',
            'id_santri' => $this->santriYesterday->id_santri,
        ]);

        // 2. Pastikan muncul di Layar Kiosk saat santri mengecek NIS/ID
        $respKioskSearch = $this->getJson(route('kiosk.search', ['q' => $this->santriYesterday->no_induk]));
        $respKioskSearch->assertStatus(200);
        $dataKiosk = $respKioskSearch->json();
        $this->assertNotEmpty($dataKiosk);
        $this->assertEquals($this->santriYesterday->id_santri, $dataKiosk[0]['id_santri']);
        $this->assertTrue($dataKiosk[0]['sudah_daftar']);
        $this->assertEquals('A-001', $dataKiosk[0]['no_antrean']);
    }

    /**
     * Pastikan nomor tiket Kiosk direset ke 1 untuk tanggal baru, dan pasien kemarin diposisikan prioritas teratas.
     */
    public function test_reset_tiket_nomor_antrean_baru_dan_prioritas_kemarin_di_teratas(): void
    {
        $now = Carbon::now('Asia/Jakarta');
        $yesterday = $now->copy()->subDay()->toDateString();
        $yesterdayMidnight = Carbon::parse($yesterday . ' 23:59:00', 'Asia/Jakarta');

        // Pasien sisa kemarin
        $pendaftaranKemarin = Pendaftaran::create([
            'no_pendaftaran' => 'REG-' . Carbon::parse($yesterday)->format('Ymd') . '-0001',
            'id_santri' => $this->santriYesterday->id_santri,
            'nomor_antrean' => 'A-015', // Nomor kemarin A-015
            'tanggal_daftar' => $yesterday,
            'jam_daftar' => '23:59:00',
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Sakit perut malam',
            'status' => PendaftaranStatus::MenungguPemeriksaan->value,
            'created_at' => $yesterdayMidnight,
            'updated_at' => $yesterdayMidnight,
        ]);

        // Pasien baru mendaftar hari ini lewat RegistrationQueueService
        /** @var RegistrationQueueService $queueService */
        $queueService = app(RegistrationQueueService::class);
        $regResult = $queueService->register(
            santriId: $this->santriToday->id_santri,
            pelayanan: PelayananType::RawatJalan,
            keluhanAwal: 'Batuk baru hari ini',
            userId: $this->fo->id_user
        );

        // Verifikasi tiket hari ini direset mulai dari A-001
        $this->assertEquals('A-001', $regResult['nomor_antrean']);

        // Verifikasi query antrean poli menempatkan pasien sisa kemarin di urutan teratas (priority 0)
        $respPoliJson = $this->actingAs($this->dokter)->getJson(route('pemeriksaan.antrean'));
        $respPoliJson->assertStatus(200);
        $antreanList = $respPoliJson->json('data');

        $this->assertCount(2, $antreanList);
        // Urutan 1 adalah pasien kemarin yang masih membawa nomor aslinya A-015
        $this->assertEquals($this->santriYesterday->id_santri, $antreanList[0]['id_santri']);
        $this->assertEquals('A-015', $antreanList[0]['nomor_antrean']);

        // Urutan 2 adalah pasien baru hari ini dengan nomor A-001
        $this->assertEquals($this->santriToday->id_santri, $antreanList[1]['id_santri']);
        $this->assertEquals('A-001', $antreanList[1]['nomor_antrean']);
    }

    /**
     * Uji pembersihan antrean menggantung (Auto-Expire > 24 jam) & antrean < 24 jam tetap aktif.
     */
    public function test_auto_expire_antrean_menggantung_lebih_dari_24_jam(): void
    {
        $now = Carbon::now('Asia/Jakarta');
        // Buat antrean 25 jam yang lalu (lebih dari 24 jam) berstatus MENUNGGU tanpa tindakan
        $twentyFiveHoursAgo = $now->copy()->subHours(25);
        // Buat antrean 15 jam yang lalu (belum 24 jam) -> TIDAK boleh kedaluwarsa
        $fifteenHoursAgo = $now->copy()->subHours(15);

        $expiredRegistration = Pendaftaran::create([
            'no_pendaftaran' => 'REG-' . $twentyFiveHoursAgo->format('Ymd') . '-9999',
            'id_santri' => $this->santriYesterday->id_santri,
            'nomor_antrean' => 'A-099',
            'tanggal_daftar' => $twentyFiveHoursAgo->toDateString(),
            'jam_daftar' => $twentyFiveHoursAgo->format('H:i:s'),
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Keluhan kemarin tidak dilayani > 24 jam',
            'status' => 'MENUNGGU',
            'created_at' => $twentyFiveHoursAgo,
            'updated_at' => $twentyFiveHoursAgo,
        ]);

        $stillValidRegistration = Pendaftaran::create([
            'no_pendaftaran' => 'REG-' . $fifteenHoursAgo->format('Ymd') . '-9998',
            'id_santri' => $this->santriToday->id_santri,
            'nomor_antrean' => 'A-098',
            'tanggal_daftar' => $fifteenHoursAgo->toDateString(),
            'jam_daftar' => $fifteenHoursAgo->format('H:i:s'),
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Keluhan baru 15 jam belum 24 jam',
            'status' => 'MENUNGGU',
            'created_at' => $fifteenHoursAgo,
            'updated_at' => $fifteenHoursAgo,
        ]);

        // Jalankan pembersihan lewat query Poli
        $response = $this->actingAs($this->dokter)->getJson(route('pemeriksaan.antrean'));
        $response->assertStatus(200);

        // Antrean > 24 jam harus berubah menjadi BATAL_KEDALUWARSA
        $this->assertDatabaseHas('pendaftaran', [
            'id_pendaftaran' => $expiredRegistration->id_pendaftaran,
            'status' => 'BATAL_KEDALUWARSA',
        ]);

        // Antrean 15 jam (< 24 jam) harus tetap MENUNGGU
        $this->assertDatabaseHas('pendaftaran', [
            'id_pendaftaran' => $stillValidRegistration->id_pendaftaran,
            'status' => 'MENUNGGU',
        ]);

        // Tidak boleh muncul di antrean aktif poli
        $response->assertJsonMissing([
            'id_pendaftaran' => $expiredRegistration->id_pendaftaran,
            'nomor_antrean' => 'A-099',
        ]);
    }

    /**
     * Uji carry-over antrean Apotek (resep kemarin yang berstatus MENUNGGU tetap muncul hari ini).
     */
    public function test_antrean_apotek_carry_over(): void
    {
        $now = Carbon::now('Asia/Jakarta');
        $yesterday = $now->copy()->subDay()->toDateString();
        $yesterdayMidnight = Carbon::parse($yesterday . ' 23:30:00', 'Asia/Jakarta');

        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-' . Carbon::parse($yesterday)->format('Ymd') . '-0077',
            'id_santri' => $this->santriYesterday->id_santri,
            'nomor_antrean' => 'A-077',
            'tanggal_daftar' => $yesterday,
            'jam_daftar' => '23:30:00',
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'MENUNGGU_OBAT',
            'created_at' => $yesterdayMidnight,
        ]);

        $pemeriksaan = Pemeriksaan::create([
            'no_pemeriksaan' => 'PEM-' . Carbon::parse($yesterday)->format('Ymd') . '-0077',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_santri' => $this->santriYesterday->id_santri,
            'diperiksa_oleh' => $this->dokter->id_user,
            'id_dokter' => $this->dokter->id_user,
            'created_by' => $this->dokter->id_user,
            'tanggal_pemeriksaan' => $yesterday,
            'keluhan' => 'Radang tenggorokan',
            'diagnosa' => 'Faringitis Akut',
            'status_obat' => 'BELUM_DISERAHKAN',
            'created_at' => $yesterdayMidnight,
        ]);

        $respApotek = $this->actingAs($this->apoteker)->getJson(route('apotek.antrean'));
        $respApotek->assertStatus(200);
        $respApotek->assertJsonFragment([
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'nomor_antrean' => 'A-077',
        ]);
    }

    /**
     * Uji carry-over Kasir / Pembayaran (tagihan kemarin berstatus BELUM_LUNAS tetap tampil di kasir hari ini).
     */
    public function test_kasir_pembayaran_carry_over(): void
    {
        $now = Carbon::now('Asia/Jakarta');
        $yesterday = $now->copy()->subDay()->toDateString();
        $yesterdayMidnight = Carbon::parse($yesterday . ' 23:45:00', 'Asia/Jakarta');

        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-' . Carbon::parse($yesterday)->format('Ymd') . '-0088',
            'id_santri' => $this->santriYesterday->id_santri,
            'nomor_antrean' => 'A-088',
            'tanggal_daftar' => $yesterday,
            'jam_daftar' => '23:45:00',
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'MENUNGGU_PEMBAYARAN',
            'created_at' => $yesterdayMidnight,
        ]);

        $pembayaran = Pembayaran::create([
            'no_pembayaran' => 'PAY-' . Carbon::parse($yesterday)->format('Ymd') . '-0088',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'biaya_pendaftaran' => 5000.00,
            'grand_total' => 5000.00,
            'total_bayar' => 0.00,
            'status' => 'BELUM_LUNAS',
            'created_at' => $yesterdayMidnight,
        ]);

        $respKasir = $this->actingAs($this->fo)->getJson(route('kasir.antrean'));
        $respKasir->assertStatus(200);
        $respKasir->assertJsonFragment([
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'no_pembayaran' => $pembayaran->no_pembayaran,
            'status' => 'BELUM_LUNAS',
        ]);
    }

    /**
     * Uji tab Pasien Sedang Dirawat di Rawat Inap (pasien multi-hari tetap terus tampil).
     */
    public function test_rawat_inap_pasien_sedang_dirawat_multi_hari_tetap_tampil(): void
    {
        $threeDaysAgo = Carbon::now('Asia/Jakarta')->subDays(3)->toDateString();

        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-20261018-0001',
            'id_santri' => $this->santriYesterday->id_santri,
            'nomor_antrean' => 'B-001',
            'tanggal_daftar' => $threeDaysAgo,
            'jam_daftar' => '10:00:00',
            'jenis_pelayanan' => 'RAWAT_INAP',
            'status' => 'DIRAWAT',
        ]);

        $inpatient = RawatInap::create([
            'no_rawat_inap' => 'RI-20261018-0001',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_santri' => $this->santriYesterday->id_santri,
            'kamar' => 'Kamar Shofa',
            'tempat_tidur' => 'Bed 1',
            'tanggal_masuk' => $threeDaysAgo,
            'jam_masuk' => '10:00:00',
            'diagnosa_awal' => 'Demam Berdarah Dengue',
            'asal' => 'PEMERIKSAAN',
            'penanggung_jawab' => $this->dokter->id_user,
            'created_by' => $this->dokter->id_user,
            'status' => 'DIRAWAT',
        ]);

        $respInap = $this->actingAs($this->dokter)->get(route('rawat-inap.index', ['tab' => 'aktif']));
        $respInap->assertStatus(200);
        $respInap->assertSee('Ahmad Santri Malam');
        $respInap->assertSee('Kamar Shofa');
        $respInap->assertSee('Bed 1');
    }

    public function test_rawat_inap_registration_never_expires_after_24_hours(): void
    {
        $twoDaysAgo = Carbon::now('Asia/Jakarta')->subHours(48);

        $inapReg = Pendaftaran::create([
            'no_pendaftaran' => 'REG-' . $twoDaysAgo->format('Ymd') . '-8888',
            'id_santri' => $this->santriYesterday->id_santri,
            'nomor_antrean' => 'B-088',
            'tanggal_daftar' => $twoDaysAgo->toDateString(),
            'jam_daftar' => $twoDaysAgo->format('H:i:s'),
            'jenis_pelayanan' => 'RAWAT_INAP',
            'status' => 'MENUNGGU_RAWAT_INAP',
            'created_at' => $twoDaysAgo,
            'updated_at' => $twoDaysAgo,
        ]);

        Pendaftaran::bersihkanAntreanKedaluwarsa();

        $this->assertDatabaseHas('pendaftaran', [
            'id_pendaftaran' => $inapReg->id_pendaftaran,
            'status' => 'MENUNGGU_RAWAT_INAP',
        ]);
    }
}
