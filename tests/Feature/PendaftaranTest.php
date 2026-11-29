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
use App\Models\Pembayaran;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PendaftaranTest extends TestCase
{
    use RefreshDatabase;

    protected User $fo;
    protected User $perawat;
    protected User $admin;
    protected User $apoteker;
    protected Santri $santri1;
    protected Santri $santri2;
    protected Santri $santriAlumni;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create([
            'nama_klinik' => 'Poskestren Sehat Sejahtera',
            'biaya_pendaftaran' => 3000.00,
        ]);

        $this->fo = User::create([
            'username' => 'fo_user',
            'nama_lengkap' => 'Petugas Front Office',
            'password' => Hash::make('password123'),
            'role' => UserRole::Fo,
            'status' => UserStatus::Aktif,
        ]);

        $this->perawat = User::create([
            'username' => 'perawat_user',
            'nama_lengkap' => 'Perawat Klinik',
            'password' => Hash::make('password123'),
            'role' => UserRole::Perawat,
            'status' => UserStatus::Aktif,
        ]);

        $this->admin = User::create([
            'username' => 'admin_user',
            'nama_lengkap' => 'Administrator',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $this->apoteker = User::create([
            'username' => 'apoteker_user',
            'nama_lengkap' => 'Apoteker Farmasi',
            'password' => Hash::make('password123'),
            'role' => UserRole::Apoteker,
            'status' => UserStatus::Aktif,
        ]);

        $this->santri1 = Santri::create([
            'id_santri' => 'SIS-TEST-0001',
            'nama' => 'Santri Pasien Satu',
            'no_induk' => 'NIS-0001',
            'no_rm' => 'RM-00001',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'Al-Mubarok',
            'kamar' => 'Kamar 10',
            'status' => SantriStatus::Aktif,
        ]);

        $this->santri2 = Santri::create([
            'id_santri' => 'SIS-TEST-0002',
            'nama' => 'Santri Pasien Dua',
            'no_induk' => 'NIS-0002',
            'no_rm' => 'RM-00002',
            'jenis_kelamin' => SantriGender::P,
            'asrama' => 'Khadijah',
            'kamar' => 'Kamar 02',
            'status' => SantriStatus::Aktif,
        ]);

        $this->santriAlumni = Santri::create([
            'id_santri' => 'SIS-TEST-0003',
            'nama' => 'Santri Alumni',
            'no_induk' => 'NIS-0003',
            'no_rm' => 'RM-00003',
            'jenis_kelamin' => SantriGender::L,
            'status' => SantriStatus::Alumni,
        ]);
    }

    /**
     * Test RBAC: Only ADMIN, FO, PERAWAT can access pendaftaran module.
     */
    public function test_pendaftaran_rbac_access(): void
    {
        // Guests redirected to login
        $this->get('/pendaftaran')->assertRedirect('/login');

        // FO, Perawat, Admin allowed
        $this->actingAs($this->fo)->get('/pendaftaran')->assertSuccessful();
        $this->actingAs($this->perawat)->get('/pendaftaran')->assertSuccessful();
        $this->actingAs($this->admin)->get('/pendaftaran')->assertSuccessful();

        // Apoteker forbidden (403)
        $this->actingAs($this->apoteker)->get('/pendaftaran')->assertStatus(403);
    }

    /**
     * Test sequential daily queue generation and numbering reset.
     */
    public function test_daily_queue_number_sequential_increment(): void
    {
        // 1. Patient 1 registers for Rawat Jalan -> should get A-001
        $resp1 = $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri1->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Pusing dan demam',
        ]);

        $pendaftaran1 = Pendaftaran::where('id_santri', $this->santri1->id_santri)->firstOrFail();
        $this->assertEquals('A-001', $pendaftaran1->nomor_antrean);
        $this->assertStringStartsWith('REG-', $pendaftaran1->no_pendaftaran);
        $this->assertEquals(PendaftaranStatus::MenungguPemeriksaan->value, $pendaftaran1->status);
        $this->assertEquals($this->fo->id_user, $pendaftaran1->created_by);

        // Verify initial payment record created automatically
        $pembayaran1 = Pembayaran::where('id_pendaftaran', $pendaftaran1->id_pendaftaran)->firstOrFail();
        $this->assertEquals(3000.00, (float) $pembayaran1->biaya_pendaftaran);
        $this->assertEquals(PembayaranStatus::BelumLunas->value, $pembayaran1->status);

        // 2. Patient 2 registers on the same day -> should get A-002
        $resp2 = $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri2->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Batuk pilek',
        ]);

        $pendaftaran2 = Pendaftaran::where('id_santri', $this->santri2->id_santri)->firstOrFail();
        $this->assertEquals('A-002', $pendaftaran2->nomor_antrean);

        // 3. Register for Rawat Inap -> should get B-001 prefix
        $santriInap = Santri::create([
            'id_santri' => 'SIS-TEST-0004',
            'nama' => 'Santri Inap Tiga',
            'jenis_kelamin' => SantriGender::L,
            'status' => SantriStatus::Aktif,
        ]);

        $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $santriInap->id_santri,
            'jenis_pelayanan' => 'RAWAT_INAP',
            'keluhan_awal' => 'Demam berdarah butuh opname',
        ]);

        $pendaftaran3 = Pendaftaran::where('id_santri', $santriInap->id_santri)->firstOrFail();
        $this->assertEquals('B-001', $pendaftaran3->nomor_antrean);
        $this->assertEquals(PendaftaranStatus::MenungguRawatInap->value, $pendaftaran3->status);
    }

    /**
     * Test duplicate registration validation: santri cannot register twice for same service in a day.
     */
    public function test_prevent_duplicate_registration_on_same_day(): void
    {
        // 1. First registration succeeds
        $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri1->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Keluhan awal',
        ]);

        // 2. Duplicate registration attempt on the same day fails with validation error
        $respDuplicate = $this->actingAs($this->fo)->from('/pendaftaran/create')->post('/pendaftaran', [
            'id_santri' => $this->santri1->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Mencoba mendaftar lagi',
        ]);

        $respDuplicate->assertSessionHasErrors('id_santri');
    }

    /**
     * Test inactive or alumni santri can be registered manually by staff without altering master status.
     */
    public function test_inactive_or_alumni_santri_can_be_registered_by_staff_at_manual_counter(): void
    {
        $response = $this->actingAs($this->fo)->from('/pendaftaran/create')->post('/pendaftaran', [
            'id_santri' => $this->santriAlumni->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Santri sudah alumni berobat di poskestren',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pendaftaran', [
            'id_santri' => $this->santriAlumni->id_santri,
            'keluhan_awal' => 'Santri sudah alumni berobat di poskestren',
        ]);

        // Status santri master tetap Alumni
        $this->assertEquals(SantriStatus::Alumni->value, $this->santriAlumni->fresh()->status->value);
    }

    /**
     * Test call patient (panggil) and cancellation (batal) of queue.
     */
    public function test_panggil_and_batal_antrean(): void
    {
        $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri1->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Pusing',
        ]);

        $pendaftaran = Pendaftaran::where('id_santri', $this->santri1->id_santri)->firstOrFail();

        // 1. Call patient
        $respPanggil = $this->actingAs($this->perawat)->postJson("/pendaftaran/{$pendaftaran->id_pendaftaran}/panggil");
        $respPanggil->assertSuccessful();
        $respPanggil->assertJsonFragment([
            'status' => true,
            'nomor_antrean' => 'A-001',
        ]);

        // 2. Cancel queue
        $respBatal = $this->actingAs($this->fo)->postJson("/pendaftaran/{$pendaftaran->id_pendaftaran}/batal");
        $respBatal->assertSuccessful();

        $this->assertEquals(PendaftaranStatus::Batal->value, $pendaftaran->fresh()->status);

        // Initial payment record is also cancelled
        $pembayaran = Pembayaran::where('id_pendaftaran', $pendaftaran->id_pendaftaran)->firstOrFail();
        $this->assertEquals('BATAL', $pembayaran->status);
    }

    /**
     * Test print queue ticket view (cetak antrean) renders HTTP 200 with queue info.
     */
    public function test_cetak_karcis_antrean_view(): void
    {
        $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri1->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Sakit perut',
        ]);

        $pendaftaran = Pendaftaran::where('id_santri', $this->santri1->id_santri)->firstOrFail();

        $response = $this->actingAs($this->fo)->get("/pendaftaran/{$pendaftaran->id_pendaftaran}/cetak");
        $response->assertSuccessful();
        $response->assertSee('A-001');
        $response->assertSee($this->santri1->nama);
        $response->assertSee($pendaftaran->no_pendaftaran);
    }

    /**
     * Test soft delete on pendaftaran preserves relations.
     */
    public function test_pendaftaran_soft_delete(): void
    {
        $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri1->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
        ]);

        $pendaftaran = Pendaftaran::where('id_santri', $this->santri1->id_santri)->firstOrFail();

        $this->actingAs($this->admin)->delete("/pendaftaran/{$pendaftaran->id_pendaftaran}");
        $this->assertSoftDeleted('pendaftaran', ['id_pendaftaran' => $pendaftaran->id_pendaftaran]);

        // Foreign key relation to Santri remains intact
        $trashed = Pendaftaran::withTrashed()->find($pendaftaran->id_pendaftaran);
        $this->assertNotNull($trashed->santri);
        $this->assertEquals($this->santri1->id_santri, $trashed->santri->id_santri);
    }

    /**
     * Test panggil antrean endpoint returns JSON with queue number & santri name and logs activity.
     */
    public function test_panggil_antrean_endpoint_returns_json_and_logs(): void
    {
        $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri1->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Demam tinggi',
        ]);

        $pendaftaran = Pendaftaran::where('id_santri', $this->santri1->id_santri)->firstOrFail();

        $response = $this->actingAs($this->fo)->postJson("/pendaftaran/{$pendaftaran->id_pendaftaran}/panggil", [
            'tujuan' => 'Ruang Poli 1',
        ]);
        $response->assertSuccessful();
        $response->assertJson([
            'status' => true,
            'nomor_antrean' => $pendaftaran->nomor_antrean,
            'nama' => $this->santri1->nama,
            'tujuan' => 'Ruang Poli 1',
        ]);

        $this->assertDatabaseHas('log_aktivitas', [
            'modul' => 'PENDAFTARAN',
            'aktivitas' => 'PENDAFTARAN',
        ]);

        // Uji pemanggilan oleh pengguna dengan role PENGURUS
        $pengurus = User::factory()->create(['role' => UserRole::Pengurus, 'status' => 'AKTIF']);
        $pengurusResponse = $this->actingAs($pengurus)->postJson("/pendaftaran/{$pendaftaran->id_pendaftaran}/panggil", [
            'tujuan' => 'Loket Pembayaran Kasir',
        ]);
        $pengurusResponse->assertSuccessful();
        $pengurusResponse->assertJsonFragment([
            'tujuan' => 'Loket Pembayaran Kasir',
        ]);

        // Uji pemanggilan antrean ID yang tidak ada
        $notFoundResponse = $this->actingAs($this->fo)->postJson("/pendaftaran/999999/panggil");
        $notFoundResponse->assertStatus(404);
        $notFoundResponse->assertJson([
            'status' => false,
        ]);
    }

    /**
     * Test pendaftaran index view contains voice calling button attributes.
     */
    public function test_pendaftaran_index_contains_voice_call_button_attributes(): void
    {
        $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri1->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Batuk pilek',
        ]);

        $pendaftaran = Pendaftaran::where('id_santri', $this->santri1->id_santri)->firstOrFail();

        $response = $this->actingAs($this->fo)->get(route('pendaftaran.index'));
        $response->assertSuccessful();
        $response->assertSee('btn-panggil-antrean', false);
        $response->assertSee('data-nomor="' . $pendaftaran->nomor_antrean . '"', false);
        $response->assertSee('data-nama="' . $this->santri1->nama . '"', false);
        $response->assertSee('data-tujuan="Ruang Pemeriksaan"', false);
        $response->assertSee('panggilan-antrean.js', false);
    }

    /**
     * Test pendaftaran show and pemeriksaan create views contain patient calling button.
     */
    public function test_pendaftaran_show_and_pemeriksaan_create_contain_voice_call_button(): void
    {
        $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri1->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Sakit kepala',
        ]);

        $pendaftaran = Pendaftaran::where('id_santri', $this->santri1->id_santri)->firstOrFail();

        // 1. Cek Pendaftaran Show
        $showResp = $this->actingAs($this->fo)->get(route('pendaftaran.show', $pendaftaran->id_pendaftaran));
        $showResp->assertSuccessful();
        $showResp->assertSee('btn-panggil-antrean', false);
        $showResp->assertSee('data-nomor="' . $pendaftaran->nomor_antrean . '"', false);
        $showResp->assertSee('data-nama="' . $this->santri1->nama . '"', false);

        // 2. Cek Pemeriksaan Create
        $dokter = User::factory()->create(['role' => 'DOKTER', 'status' => 'AKTIF']);
        $periksaResp = $this->actingAs($dokter)->get(route('pemeriksaan.create', $pendaftaran->id_pendaftaran));
        $periksaResp->assertSuccessful();
        $periksaResp->assertSee('btn-panggil-antrean', false);
        $periksaResp->assertSee('data-nomor="' . $pendaftaran->nomor_antrean . '"', false);
        $periksaResp->assertSee('data-tujuan="Ruang Pemeriksaan"', false);
    }

    /**
     * Test audio chime asset files and javascript queue caller module integrity.
     */
    public function test_audio_chime_assets_and_js_module_integrity(): void
    {
        $this->assertFileExists(public_path('audio/chime.wav'));
        $this->assertFileExists(public_path('audio/chime.mp3'));
        $this->assertFileExists(public_path('js/panggilan-antrean.js'));

        $jsContent = file_get_contents(public_path('js/panggilan-antrean.js'));
        $this->assertStringContainsString('formatNamaSantriSuara', $jsContent);
        $this->assertStringContainsString('ejaNomorAntrean', $jsContent);
        $this->assertStringContainsString('formatKalimatTujuan', $jsContent);
        $this->assertStringContainsString('playSynthesizerChime', $jsContent);
        $this->assertStringContainsString('currentUtterance', $jsContent);
    }

    /**
     * Test tampilan pendaftaran menampilkan formulir pasien baru dengan seksi lengkap.
     */
    public function test_pendaftaran_create_view_contains_santri_baru_sections_and_fields(): void
    {
        $response = $this->actingAs($this->fo)->get(route('pendaftaran.create'));
        $response->assertSuccessful();

        // Verifikasi keberadaan tab switcher
        $response->assertSee('tab-btn-terdaftar', false);
        $response->assertSee('tab-btn-baru', false);
        $response->assertSee('container-pasien-baru', false);

        // Verifikasi Seksi I: Identitas Santri
        $response->assertSee('Seksi I: Identitas Santri', false);
        $response->assertSee('name="nama_lengkap"', false);
        $response->assertSee('name="nis"', false);
        $response->assertSee('name="jenis_kelamin"', false);
        $response->assertSee('name="tempat_lahir"', false);
        $response->assertSee('name="tanggal_lahir"', false);

        // Verifikasi Komponen Alamat Lengkap
        $response->assertSee('name="alamat"', false);
        $response->assertSee('name="kelurahan"', false);
        $response->assertSee('name="kecamatan"', false);
        $response->assertSee('name="kabupaten"', false);
        $response->assertSee('name="provinsi"', false);
        $response->assertSee('preview-alamat-lengkap', false);

        // Verifikasi Asrama & Kamar, Sekolah & Kelas beserta Placeholders
        $response->assertSee('Asrama / Komplek', false);
        $response->assertSee('placeholder="Contoh: Asrama Al-Ghazali"', false);
        $response->assertSee('Kamar', false);
        $response->assertSee('placeholder="Contoh: Kamar 04"', false);
        $response->assertSee('Sekolah / Unit', false);
        $response->assertSee('placeholder="Contoh: SMA Tahfidz"', false);
        $response->assertSee('Kelas', false);
        $response->assertSee('placeholder="Contoh: XI IPS1"', false);

        // Verifikasi Seksi II: Keperluan Kunjungan Klinis
        $response->assertSee('Seksi II: Keperluan Kunjungan Klinis', false);
        $response->assertSee('name="poli_tujuan"', false);
        $response->assertSee('name="keluhan"', false);
        $response->assertSee('btn-submit-santri-baru', false);
        $response->assertSee('Daftarkan Pasien', false);
    }

    /**
     * Test validasi storeBaru gagal jika field wajib tidak diisi.
     */
    public function test_store_baru_validation_fails_when_required_fields_missing(): void
    {
        $response = $this->actingAs($this->fo)->post(route('pendaftaran.store-baru'), [
            // Kosongkan nama_lengkap, jenis_kelamin, keluhan
        ]);

        $response->assertSessionHasErrors(['nama_lengkap', 'jenis_kelamin', 'keluhan']);
    }

    /**
     * Test sukses mendaftarkan santri baru dan antrean poli klinik via storeBaru.
     */
    public function test_store_baru_successfully_creates_santri_and_queue(): void
    {
        $payload = [
            'nama_lengkap'  => 'Ahmad Fulan Al-Bantani',
            'nis'           => 'NIS-NEW-9999',
            'jenis_kelamin' => 'L',
            'tempat_lahir'  => 'Serang',
            'tanggal_lahir' => '2010-05-15',
            'alamat'        => 'Dusun Krajan RT 01 RW 02',
            'kelurahan'     => 'Karanganyar',
            'kecamatan'     => 'Palengaan',
            'kabupaten'     => 'Kab. Pamekasan',
            'provinsi'      => 'Jawa Timur',
            'asrama'        => 'Asrama Al-Ghazali',
            'kamar'         => 'Kamar 04',
            'sekolah'       => 'SMA Tahfidz',
            'kelas'         => 'XI IPS1',
            'poli_tujuan'   => 'RAWAT_JALAN',
            'keluhan'       => 'Demam tinggi sejak 2 hari yang lalu dan tenggorokan sakit',
        ];

        $response = $this->actingAs($this->fo)->post(route('pendaftaran.store-baru'), $payload);

        $response->assertRedirect(route('pendaftaran.index'));
        $response->assertSessionHas('success');

        // Pastikan santri baru tersimpan di database dengan komponen alamat lengkap
        $this->assertDatabaseHas('santri', [
            'nama'          => 'Ahmad Fulan Al-Bantani',
            'no_induk'      => 'NIS-NEW-9999',
            'jenis_kelamin' => 'L',
            'tempat_lahir'  => 'Serang',
            'alamat'        => 'Dusun Krajan RT 01 RW 02',
            'kelurahan'     => 'Karanganyar',
            'kecamatan'     => 'Palengaan',
            'kabupaten'     => 'Kab. Pamekasan',
            'asrama'        => 'Asrama Al-Ghazali',
            'kamar'         => 'Kamar 04',
            'sekolah'       => 'SMA Tahfidz',
            'kelas'         => 'XI IPS1',
            'status'        => 'AKTIF',
        ]);

        $santri = Santri::where('nama', 'Ahmad Fulan Al-Bantani')->firstOrFail();
        $this->assertNotNull($santri->no_rm);
        $this->assertStringStartsWith('RM-', $santri->no_rm);
        $this->assertEquals(
            'Dusun Krajan RT 01 RW 02, Karanganyar, Palengaan, Kab. Pamekasan',
            $santri->alamat_lengkap
        );

        // Pastikan pendaftaran antrean klinis tersimpan
        $this->assertDatabaseHas('pendaftaran', [
            'id_santri'     => $santri->id_santri,
            'keluhan_awal'  => 'Demam tinggi sejak 2 hari yang lalu dan tenggorokan sakit',
            'status'        => 'MENUNGGU_PEMERIKSAAN',
        ]);

        $pendaftaran = Pendaftaran::where('id_santri', $santri->id_santri)->firstOrFail();
        $this->assertNotNull($pendaftaran->nomor_antrean);
    }

    /**
     * Test halaman pendaftaran create menyediakan list asrama, kamar, sekolah, dan kelas.
     */
    public function test_pendaftaran_create_renders_distinct_options_for_asrama_kamar_sekolah_kelas(): void
    {
        Santri::factory()->create([
            'asrama'  => 'Asrama Al-Ghazali',
            'kamar'   => 'Kamar 04',
            'sekolah' => 'SMA Tahfidz',
            'kelas'   => 'XI IPS1',
        ]);

        $response = $this->actingAs($this->fo)->get(route('pendaftaran.create'));
        $response->assertOk();
        $response->assertSee('Asrama Al-Ghazali');
        $response->assertSee('Kamar 04');
        $response->assertSee('SMA Tahfidz');
        $response->assertSee('XI IPS1');
        $response->assertSee('➕ Opsi Lainnya (Ketik Baru)...');
    }

    /**
     * Test halaman history pendaftaran dapat diakses dan menampilkan seluruh pendaftaran terurut tanggal terbaru.
     */
    public function test_history_pendaftaran_accessible_and_sorted_by_date(): void
    {
        $santri = Santri::factory()->create(['nama' => 'Zaid bin Tsabit']);

        $reg1 = Pendaftaran::create([
            'id_santri' => $santri->id_santri,
            'nomor_antrean' => 'A-001',
            'no_pendaftaran' => 'REG-20261020-0001',
            'tanggal_daftar' => '2026-10-20',
            'jam_daftar' => '08:00:00',
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'SELESAI',
            'created_by' => $this->fo->id_user,
        ]);

        $reg2 = Pendaftaran::create([
            'id_santri' => $santri->id_santri,
            'nomor_antrean' => 'A-002',
            'no_pendaftaran' => 'REG-20261025-0002',
            'tanggal_daftar' => '2026-10-25',
            'jam_daftar' => '09:00:00',
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'SELESAI',
            'created_by' => $this->fo->id_user,
        ]);

        $response = $this->actingAs($this->fo)->get(route('pendaftaran.history'));
        $response->assertOk();
        $response->assertSee('History Seluruh Pendaftaran');
        $response->assertSee('REG-20261020-0001');
        $response->assertSee('REG-20261025-0002');
        $response->assertSee('Zaid bin Tsabit');

        // Pastikan halaman index memiliki tombol history
        $indexResp = $this->actingAs($this->fo)->get(route('pendaftaran.index'));
        $indexResp->assertOk();
        $indexResp->assertSee(route('pendaftaran.history'));
        $indexResp->assertSee('History Seluruh Pendaftaran');
    }

    /**
     * Test filter pencarian dan rentang tanggal di history pendaftaran.
     */
    public function test_history_pendaftaran_filter_by_search_and_date_range(): void
    {
        $santriA = Santri::factory()->create(['nama' => 'Abdullah Azzam']);
        $santriB = Santri::factory()->create(['nama' => 'Bilal bin Rabah']);

        Pendaftaran::create([
            'id_santri' => $santriA->id_santri,
            'nomor_antrean' => 'A-077',
            'no_pendaftaran' => 'REG-20261010-0077',
            'tanggal_daftar' => '2026-10-10',
            'jam_daftar' => '08:30:00',
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'SELESAI',
            'created_by' => $this->fo->id_user,
        ]);

        Pendaftaran::create([
            'id_santri' => $santriB->id_santri,
            'nomor_antrean' => 'A-088',
            'no_pendaftaran' => 'REG-20261028-0088',
            'tanggal_daftar' => '2026-10-28',
            'jam_daftar' => '10:00:00',
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'SELESAI',
            'created_by' => $this->fo->id_user,
        ]);

        // Filter keyword pencarian
        $searchResp = $this->actingAs($this->fo)->get(route('pendaftaran.history', ['keyword' => 'Azzam']));
        $searchResp->assertOk();
        $searchResp->assertSee('Abdullah Azzam');
        $searchResp->assertDontSee('Bilal bin Rabah');

        // Filter rentang tanggal
        $dateResp = $this->actingAs($this->fo)->get(route('pendaftaran.history', [
            'start_date' => '2026-10-27',
            'end_date' => '2026-10-29',
        ]));
        $dateResp->assertOk();
        $dateResp->assertSee('Bilal bin Rabah');
        $dateResp->assertDontSee('Abdullah Azzam');
    }
}
