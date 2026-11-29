<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PelayananType;
use App\Enums\SantriStatus;
use App\Enums\UserRole;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KioskAndKartuQrTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-19 09:00:00');

        Pengaturan::query()->create([
            'nama_klinik' => 'POSKESTREN SANTRISEHAT',
            'nama_pesantren' => 'POSKESTREN DARUL ULUM BANYUANYAR',
            'alamat' => 'Pamekasan, Madura',
            'biaya_pendaftaran' => 0,
        ]);
    }

    public function test_welcome_kiosk_page_renders_successfully(): void
    {
        $response = $this->get('/welcome');

        $response->assertStatus(200);
        $response->assertSee('SantriSehat');
        $response->assertSee('Scan QR Code');
        $response->assertSee('Ketik Manual');
        $response->assertSee('POSKESTREN DARUL ULUM BANYUANYAR');
    }

    public function test_landing_portal_renders_kiosk_and_login_button_for_guests(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('SantriSehat');
        $response->assertSee('Pendaftaran Mandiri Santri');
        $response->assertSee('Scan QR Code');
        $response->assertSee('Ketik Manual');
        $response->assertSee('Masuk Sistem Staf');
        $response->assertSee(route('login'));
        $response->assertSee('POSKESTREN DARUL ULUM BANYUANYAR');
    }

    public function test_landing_portal_redirects_to_dashboard_when_authenticated(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin->value]);

        $response = $this->actingAs($user)->get('/');
        $response->assertRedirect(route('dashboard'));

        $responseWelcome = $this->actingAs($user)->get('/welcome');
        $responseWelcome->assertRedirect(route('dashboard'));
    }

    public function test_kiosk_routes_render_dedicated_kiosk_page(): void
    {
        $responseKiosk = $this->get('/kiosk');
        $responseKiosk->assertStatus(200);
        $responseKiosk->assertSee('Scan QR Code');

        $responsePendaftaran = $this->get('/pendaftaran/kiosk');
        $responsePendaftaran->assertStatus(200);
        $responsePendaftaran->assertSee('Scan QR Code');
    }

    public function test_kiosk_search_finds_santri_by_nis_and_name(): void
    {
        $santri = Santri::query()->create([
            'id_santri' => '2026099',
            'no_induk' => '2026099',
            'no_rm' => 'RM-00099',
            'nama' => 'Ahmad Albar',
            'jenis_kelamin' => 'L',
            'status' => SantriStatus::Aktif->value,
            'asrama' => 'Al-Falah',
            'kamar' => '03',
        ]);

        // Search by name
        $responseName = $this->getJson('/kiosk/search?q=Ahmad');
        $responseName->assertStatus(200);
        $responseName->assertJsonFragment(['nama' => 'Ahmad Albar', 'no_induk' => '2026099']);

        // Search by scanned NIS with prefix
        $responseNis = $this->getJson('/kiosk/search?q=NIS-2026099');
        $responseNis->assertStatus(200);
        $responseNis->assertJsonFragment(['nama' => 'Ahmad Albar', 'no_induk' => '2026099']);
    }

    public function test_kiosk_registration_generates_queue_number_successfully(): void
    {
        $santri = Santri::query()->create([
            'id_santri' => '2026088',
            'no_induk' => '2026088',
            'no_rm' => 'RM-00088',
            'nama' => 'Zaidan Zaki',
            'jenis_kelamin' => 'L',
            'status' => SantriStatus::Aktif->value,
        ]);

        $payload = [
            'id_santri' => '2026088',
            'keluhan_awal' => 'Pusing dan meriang',
            'jenis_pelayanan' => PelayananType::RawatJalan->value,
        ];

        $response = $this->postJson('/kiosk/register', $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => true,
            'nama' => 'Zaidan Zaki',
        ]);
        $response->assertJsonStructure([
            'nomor_antrean',
            'nomor_antrean_label',
            'no_pendaftaran',
            'id_pendaftaran',
        ]);

        $this->assertDatabaseHas('pendaftaran', [
            'id_santri' => '2026088',
            'keluhan_awal' => 'Pusing dan meriang',
        ]);
    }

    public function test_cetak_kartu_qr_renders_with_santri_nis(): void
    {
        $santri = Santri::query()->create([
            'id_santri' => '2026077',
            'no_induk' => '2026077',
            'no_rm' => 'RM-00077',
            'nama' => 'Faris Farhan',
            'jenis_kelamin' => 'L',
            'status' => SantriStatus::Aktif->value,
            'alamat' => 'Pamekasan',
        ]);

        // Unauthenticated access must be redirected to login
        $this->get("/santri/{$santri->id_santri}/kartu")->assertRedirect(route('login'));

        $user = User::factory()->create(['role' => UserRole::Admin->value]);
        $response = $this->actingAs($user)->get("/santri/{$santri->id_santri}/kartu");

        $response->assertStatus(200);
        $response->assertSee('Cetak Kartu Santri Sehat (QR Code)');
        $response->assertSee('Faris Farhan');
        $response->assertSee('NIS-2026077');
        $response->assertSee('qrcode_1');
        $response->assertSee('RM-00077');
        $response->assertSee('Download HD (PNG)');
    }

    public function test_cetak_kartu_massal_accessible_by_authenticated_staff(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin->value]);

        Santri::query()->create([
            'id_santri' => '2026001',
            'no_induk' => '2026001',
            'nama' => 'Santri Satu',
            'jenis_kelamin' => 'L',
            'status' => SantriStatus::Aktif->value,
        ]);

        $response = $this->actingAs($user)->get('/santri/cetak-kartu?status=AKTIF');

        $response->assertStatus(200);
        $response->assertSee('Cetak Kartu Santri Sehat (QR Code)');
        $response->assertSee('Santri Satu');
    }

    public function test_kiosk_rejects_alumni_and_nonactive_santri_with_clean_message(): void
    {
        $alumni = Santri::query()->create([
            'id_santri' => '2026095',
            'no_induk' => '2026095',
            'no_rm' => 'RM-00095',
            'nama' => 'Alumni Hebat',
            'jenis_kelamin' => 'L',
            'status' => SantriStatus::Alumni->value,
        ]);

        $payload = [
            'id_santri' => '2026095',
            'keluhan_awal' => 'Batuk pilek',
            'jenis_pelayanan' => PelayananType::RawatJalan->value,
        ];

        // 1. Rejection on /kiosk/register
        $response = $this->postJson('/kiosk/register', $payload);
        $response->assertStatus(422);
        $response->assertJson([
            'status' => false,
            'message' => 'Status santri tidak aktif (Alumni/Keluar). Silakan hubungi petugas loket pendaftaran.',
        ]);

        // 2. Rejection on /kiosk/daftar alias
        $responseAlias = $this->postJson('/kiosk/daftar', $payload);
        $responseAlias->assertStatus(422);
        $responseAlias->assertJson([
            'status' => false,
            'message' => 'Status santri tidak aktif (Alumni/Keluar). Silakan hubungi petugas loket pendaftaran.',
        ]);

        // Ensure no registration was generated
        $this->assertDatabaseMissing('pendaftaran', [
            'id_santri' => '2026095',
        ]);
    }

    public function test_kiosk_cek_santri_endpoint_validates_active_vs_alumni(): void
    {
        $aktif = Santri::query()->create([
            'id_santri' => '2026096',
            'no_induk' => '2026096',
            'no_rm' => 'RM-00096',
            'nama' => 'Santri Aktif',
            'jenis_kelamin' => 'L',
            'status' => SantriStatus::Aktif->value,
        ]);

        $alumni = Santri::query()->create([
            'id_santri' => '2026097',
            'no_induk' => '2026097',
            'no_rm' => 'RM-00097',
            'nama' => 'Santri Alumni',
            'jenis_kelamin' => 'L',
            'status' => SantriStatus::Alumni->value,
        ]);

        // Cek santri aktif -> 200 OK
        $resAktif = $this->getJson('/kiosk/cek-santri?id_santri=2026096');
        $resAktif->assertStatus(200);
        $resAktif->assertJson(['status' => true, 'status_santri' => 'AKTIF']);

        // Cek santri alumni -> 422 Rejection
        $resAlumni = $this->getJson('/kiosk/cek-santri?id_santri=2026097');
        $resAlumni->assertStatus(422);
        $resAlumni->assertJson([
            'status' => false,
            'message' => 'Status santri tidak aktif (Alumni/Keluar). Silakan hubungi petugas loket pendaftaran.',
            'status_santri' => 'ALUMNI',
        ]);
    }

    public function test_manual_pendaftaran_allows_alumni_without_altering_master_status(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin->value]);

        $alumni = Santri::query()->create([
            'id_santri' => '2026098',
            'no_induk' => '2026098',
            'no_rm' => 'RM-00098',
            'nama' => 'Hasan Alumni',
            'jenis_kelamin' => 'L',
            'status' => SantriStatus::Alumni->value,
        ]);

        $payload = [
            'id_santri' => '2026098',
            'jenis_pelayanan' => PelayananType::RawatJalan->value,
            'keluhan_awal' => 'Konsultasi bekas luka',
        ];

        // Petugas mendaftarkan melalui /pendaftaran
        $response = $this->actingAs($user)->postJson(route('pendaftaran.store'), $payload);

        $response->assertStatus(201);
        $response->assertJson(['status' => true]);

        // Verifikasi pendaftaran berhasil dibuat
        $this->assertDatabaseHas('pendaftaran', [
            'id_santri' => '2026098',
            'keluhan_awal' => 'Konsultasi bekas luka',
        ]);

        // Master data status santri TETAP 'ALUMNI' (tidak berubah menjadi AKTIF)
        $this->assertEquals(SantriStatus::Alumni, $alumni->fresh()->status);
    }

    public function test_kiosk_renders_pendaftaran_pasien_baru_and_dual_mode_tabs(): void
    {
        $response = $this->get('/kiosk');

        $response->assertStatus(200);
        $response->assertSee('Pendaftaran Pasien Baru');
        $response->assertSee('Santri Baru &bull; Asatidz / Pasien Umum', false);
        $response->assertSee('1. Santri Baru');
        $response->assertSee('2. Umum');
        $response->assertSee('formKioskSantriBaru');
        $response->assertSee('formKioskAsatidzUmum');
    }

    public function test_kiosk_register_baru_santri_mode_creates_santri_and_queue(): void
    {
        $payload = [
            'jenis_pasien' => 'SANTRI_BARU',
            'nama_lengkap' => 'Muhammad Wildan Fauzi',
            'nis' => '355999',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Pamekasan',
            'tanggal_lahir' => '2008-05-12',
            'asrama' => 'Asrama Al-Ghazali',
            'kamar' => 'Kamar 07',
            'sekolah' => 'SMA Tahfidz',
            'kelas' => 'X IPA 1',
            'nama_wali' => 'H. Fauzi Rahman',
            'no_hp_wali' => '081234567890',
            'alamat' => 'Jl. Pesantren No. 12',
            'kelurahan' => 'Bugih',
            'kecamatan' => 'Pamekasan',
            'kabupaten' => 'Pamekasan',
            'provinsi' => 'Jawa Timur',
            'alergi' => 'Antibiotik Amoksisilin',
            'riwayat_penyakit' => 'Asma',
            'keluhan_awal' => 'Demam tinggi dan sakit kepala',
        ];

        $response = $this->postJson('/kiosk/daftar-baru', $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => true,
            'nama' => 'MUHAMMAD WILDAN FAUZI',
        ]);
        $response->assertJsonStructure([
            'nomor_antrean',
            'nomor_antrean_label',
            'no_rm',
            'print_url',
        ]);

        $this->assertDatabaseHas('santri', [
            'nama' => 'MUHAMMAD WILDAN FAUZI',
            'no_induk' => '355999',
            'asrama' => 'Asrama Al-Ghazali',
            'kamar' => 'Kamar 07',
            'sekolah' => 'SMA Tahfidz',
            'kelas' => 'X IPA 1',
            'nama_ayah' => 'H. Fauzi Rahman',
            'alergi' => 'Antibiotik Amoksisilin',
        ]);

        $this->assertDatabaseHas('pendaftaran', [
            'keluhan_awal' => 'Demam tinggi dan sakit kepala',
            'jenis_pelayanan' => 'RAWAT_JALAN',
        ]);
    }

    public function test_kiosk_register_baru_asatidz_umum_mode_creates_patient_and_queue(): void
    {
        $payload = [
            'jenis_pasien' => 'ASATIDZ_UMUM',
            'kategori_pasien' => 'ASATIDZ / GURU',
            'nama_lengkap' => 'Ustadz Abdullah Said',
            'jenis_kelamin' => 'L',
            'no_hp' => '087788991122',
            'unit_tugas' => 'Guru Madrasah Aliyah',
            'alamat' => 'Komplek Ndhalem Timur',
            'keluhan_awal' => 'Tenggorokan sakit dan batuk kering',
        ];

        $response = $this->postJson('/kiosk/daftar-baru', $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => true,
            'nama' => 'USTADZ ABDULLAH SAID',
        ]);
        $response->assertJsonStructure([
            'nomor_antrean',
            'nomor_antrean_label',
            'no_rm',
            'print_url',
        ]);

        $this->assertDatabaseHas('santri', [
            'nama' => 'USTADZ ABDULLAH SAID',
            'asrama' => 'ASATIDZ / GURU',
            'kamar' => 'Guru Madrasah Aliyah',
            'no_hp_wali' => '087788991122',
            'alamat' => 'Komplek Ndhalem Timur',
        ]);

        $this->assertDatabaseHas('pendaftaran', [
            'keluhan_awal' => 'Tenggorokan sakit dan batuk kering',
            'jenis_pelayanan' => 'RAWAT_JALAN',
        ]);
    }
}
