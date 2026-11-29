<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MasterStatus;
use App\Enums\SantriGender;
use App\Enums\SantriStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\MasterObat;
use App\Models\MasterPenyakit;
use App\Models\MasterTindakan;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $adminMaster;
    protected User $fo;
    protected User $perawat;
    protected User $dokter;
    protected User $apoteker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'username' => 'admin_master_test',
            'nama_lengkap' => 'Admin Master Test',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $this->adminMaster = User::create([
            'username' => 'admin_master_santri_test',
            'nama_lengkap' => 'Admin Master Data Santri',
            'password' => Hash::make('password123'),
            'role' => UserRole::AdminMaster,
            'status' => UserStatus::Aktif,
        ]);

        $this->fo = User::create([
            'username' => 'fo_test',
            'nama_lengkap' => 'Front Office Test',
            'password' => Hash::make('password123'),
            'role' => UserRole::Fo,
            'status' => UserStatus::Aktif,
        ]);

        $this->perawat = User::create([
            'username' => 'perawat_test',
            'nama_lengkap' => 'Perawat Test',
            'password' => Hash::make('password123'),
            'role' => UserRole::Perawat,
            'status' => UserStatus::Aktif,
        ]);

        $this->dokter = User::create([
            'username' => 'dokter_test',
            'nama_lengkap' => 'Dokter Test',
            'password' => Hash::make('password123'),
            'role' => UserRole::Dokter,
            'status' => UserStatus::Aktif,
        ]);

        $this->apoteker = User::create([
            'username' => 'apoteker_test',
            'nama_lengkap' => 'Apoteker Test',
            'password' => Hash::make('password123'),
            'role' => UserRole::Apoteker,
            'status' => UserStatus::Aktif,
        ]);
    }

    /**
     * Test RBAC: Unauthenticated guests are redirected to login for master routes.
     */
    public function test_guests_cannot_access_master_data_routes(): void
    {
        $this->get('/santri')->assertRedirect('/login');
        $this->get('/obat')->assertRedirect('/login');
        $this->get('/penyakit')->assertRedirect('/login');
        $this->get('/tindakan')->assertRedirect('/login');
    }

    /**
     * Test RBAC: Master Santri allowed for ADMIN, ADMIN_MASTER, FO, PERAWAT; forbidden for others.
     */
    public function test_master_santri_rbac_protection(): void
    {
        $this->actingAs($this->adminMaster)->get('/santri')->assertSuccessful();
        $this->actingAs($this->fo)->get('/santri')->assertSuccessful();
        $this->actingAs($this->perawat)->get('/santri')->assertSuccessful();
        $this->actingAs($this->admin)->get('/santri')->assertSuccessful();

        $this->actingAs($this->apoteker)->get('/santri')->assertStatus(403);
    }

    /**
     * Test RBAC: Master Obat allowed for ADMIN, APOTEKER; forbidden for FO, DOKTER, and ADMIN_MASTER.
     */
    public function test_master_obat_rbac_protection(): void
    {
        $this->actingAs($this->admin)->get('/obat')->assertSuccessful();
        $this->actingAs($this->apoteker)->get('/obat')->assertSuccessful();

        $this->actingAs($this->adminMaster)->get('/obat')->assertStatus(403);
        $this->actingAs($this->fo)->get('/obat')->assertStatus(403);
        $this->actingAs($this->dokter)->get('/obat')->assertStatus(403);
    }

    /**
     * Test RBAC: Master Penyakit & Tindakan allowed for ADMIN, ADMIN_MASTER, DOKTER, PERAWAT; forbidden for FO, APOTEKER.
     */
    public function test_master_penyakit_and_tindakan_rbac_protection(): void
    {
        $this->actingAs($this->dokter)->get('/penyakit')->assertSuccessful();
        $this->actingAs($this->perawat)->get('/penyakit')->assertSuccessful();
        $this->actingAs($this->admin)->get('/tindakan')->assertSuccessful();
        $this->actingAs($this->dokter)->get('/tindakan')->assertSuccessful();

        $this->actingAs($this->adminMaster)->get('/penyakit')->assertSuccessful();
        $this->actingAs($this->adminMaster)->get('/tindakan')->assertSuccessful();
        $this->actingAs($this->adminMaster)->get('/laporan')->assertSuccessful();
        $this->actingAs($this->fo)->get('/penyakit')->assertStatus(403);
        $this->actingAs($this->apoteker)->get('/tindakan')->assertStatus(403);
    }

    /**
     * Test Santri CRUD with auto PK generation.
     */
    public function test_santri_crud_and_auto_pk(): void
    {
        // 1. Create Santri without providing id_santri
        $response = $this->actingAs($this->fo)->post('/santri', [
            'nama' => 'Muhammad Ali',
            'no_induk' => 'NIS-001',
            'no_rm' => 'RM-00001',
            'jenis_kelamin' => 'L',
            'asrama' => 'Al-Falah',
            'kamar' => 'Kamar 01',
            'status' => 'AKTIF',
        ]);

        $response->assertRedirect('/santri');
        $this->assertDatabaseHas('santri', [
            'nama' => 'Muhammad Ali',
            'no_induk' => 'NIS-001',
            'no_rm' => 'RM-00001',
            'created_by' => $this->fo->id_user,
        ]);

        $santri = Santri::where('no_induk', 'NIS-001')->firstOrFail();
        $this->assertEquals('NIS-001', $santri->id_santri);

        // 2. View Santri Show & Edit
        $this->actingAs($this->fo)->get("/santri/{$santri->id_santri}")->assertSuccessful();
        $this->actingAs($this->fo)->get("/santri/{$santri->id_santri}/edit")->assertSuccessful();

        // 3. Update Santri
        $updateResp = $this->actingAs($this->fo)->put("/santri/{$santri->id_santri}", [
            'nama' => 'Muhammad Ali Updated',
            'no_induk' => 'NIS-001',
            'no_rm' => 'RM-00001',
            'jenis_kelamin' => 'L',
            'asrama' => 'Al-Hikmah',
            'kamar' => 'Kamar 05',
            'status' => 'AKTIF',
        ]);

        $updateResp->assertRedirect('/santri');
        $this->assertEquals('Muhammad Ali Updated', $santri->fresh()->nama);
        $this->assertEquals('Al-Hikmah', $santri->fresh()->asrama);
        $this->assertEquals($this->fo->id_user, $santri->fresh()->updated_by);
    }

    /**
     * Test creating Santri without NIS (no_induk):
     * - Nama is required.
     * - NIS is optional and can be left empty.
     * - id_santri is generated automatically using unique code (SIS-YYYYMMDD-XXXX).
     * - no_rm is generated automatically using unique code (RM-XXXXX).
     */
    public function test_santri_can_be_created_without_nis_and_generates_auto_unique_id_and_rm(): void
    {
        $response = $this->actingAs($this->fo)->post('/santri', [
            'nama' => 'Santri Mandiri Tanpa NIS',
            'no_induk' => '',
            'id_santri' => '',
            'no_rm' => '',
            'jenis_kelamin' => 'L',
        ]);

        $response->assertRedirect('/santri');

        /** @var Santri $santri */
        $santri = Santri::where('nama', 'Santri Mandiri Tanpa NIS')->firstOrFail();

        $this->assertNull($santri->no_induk);
        $this->assertNotEmpty($santri->id_santri);
        $this->assertStringStartsWith('SIS-', $santri->id_santri);
        $this->assertNotEmpty($santri->no_rm);
        $this->assertStringStartsWith('RM-', $santri->no_rm);
    }

    /**
     * Test creating Santri requires nama.
     */
    public function test_santri_creation_requires_nama(): void
    {
        $response = $this->actingAs($this->fo)->post('/santri', [
            'nama' => '',
            'no_induk' => 'NIS-99999',
            'jenis_kelamin' => 'L',
        ]);

        $response->assertSessionHasErrors('nama');
    }

    public function test_admin_master_can_update_santri_data(): void
    {
        $santri = Santri::create([
            'id_santri' => 'SIS-TEST-AM-01',
            'nama' => 'Santri Awal',
            'no_induk' => 'NIS-AM-01',
            'no_rm' => 'RM-AM-01',
            'jenis_kelamin' => SantriGender::L,
            'status' => SantriStatus::Aktif,
        ]);

        $response = $this->actingAs($this->adminMaster)->put("/santri/{$santri->id_santri}", [
            'nama' => 'Santri Diupdate Admin Master',
            'no_induk' => 'NIS-AM-01',
            'no_rm' => 'RM-AM-01',
            'jenis_kelamin' => 'L',
            'asrama' => 'Asrama Putra',
            'kamar' => 'Kamar 10',
            'status' => 'AKTIF',
        ]);

        $response->assertRedirect('/santri');
        $this->assertEquals('Santri Diupdate Admin Master', $santri->fresh()->nama);
        $this->assertEquals('Kamar 10', $santri->fresh()->kamar);
        $this->assertEquals($this->adminMaster->id_user, $santri->fresh()->updated_by);
    }

    /**
     * Test uniqueness validation: duplicate no_rm or no_induk is rejected.
     */
    public function test_santri_duplicate_no_rm_and_no_induk_validation(): void
    {
        Santri::create([
            'id_santri' => 'SIS-EXISTING-001',
            'nama' => 'Santri Pertama',
            'no_induk' => 'NIS-DUP',
            'no_rm' => 'RM-DUP',
            'jenis_kelamin' => SantriGender::L,
            'status' => SantriStatus::Aktif,
        ]);

        // 1. Try creating duplicate NIS
        $respNIS = $this->actingAs($this->fo)->from('/santri/create')->post('/santri', [
            'nama' => 'Santri Kedua',
            'no_induk' => 'NIS-DUP',
            'no_rm' => 'RM-UNIQUE-002',
            'jenis_kelamin' => 'L',
        ]);

        $respNIS->assertSessionHasErrors('no_induk');

        // 2. Try creating duplicate No. RM
        $respRM = $this->actingAs($this->fo)->from('/santri/create')->post('/santri', [
            'nama' => 'Santri Ketiga',
            'no_induk' => 'NIS-UNIQUE-003',
            'no_rm' => 'RM-DUP',
            'jenis_kelamin' => 'P',
        ]);

        $respRM->assertSessionHasErrors('no_rm');
    }

    /**
     * Test Santri soft delete functionality and relations preservation.
     */
    public function test_santri_soft_delete(): void
    {
        $santri = Santri::create([
            'id_santri' => 'NIS-DEL-01',
            'nama' => 'Santri Akan Dihapus',
            'no_induk' => 'NIS-DEL-01',
            'no_rm' => 'RM-DEL-01',
            'jenis_kelamin' => SantriGender::L,
            'status' => SantriStatus::Aktif,
        ]);

        $response = $this->actingAs($this->admin)->delete("/santri/{$santri->id_santri}");
        $response->assertRedirect('/santri');

        // Assert soft deleted
        $this->assertSoftDeleted('santri', [
            'id_santri' => 'NIS-DEL-01',
        ]);
        $this->assertNotNull(Santri::withTrashed()->find('NIS-DEL-01')->deleted_at);
    }

    /**
     * Test Santri instant search JSON endpoint for Select2 / AJAX.
     */
    public function test_santri_instant_search_endpoint(): void
    {
        Santri::create([
            'id_santri' => '100200',
            'nama' => 'Zaidan Robbani',
            'no_induk' => '100200',
            'no_rm' => 'RM-99001',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'Sunan Giri',
            'status' => SantriStatus::Aktif,
        ]);

        $response = $this->actingAs($this->fo)->getJson('/santri/search?q=Zaidan');
        $response->assertSuccessful();
        $response->assertJsonFragment([
            'id_santri' => '100200',
            'nama' => 'Zaidan Robbani',
            'no_rm' => 'RM-99001',
        ]);
    }

    /**
     * Test Master Obat CRUD and warning stok_minimum.
     */
    public function test_master_obat_crud_and_stock_alert(): void
    {
        // 1. Create Medicine
        $response = $this->actingAs($this->apoteker)->post('/obat', [
            'nama_obat' => 'Amoxicillin 500mg',
            'satuan' => 'Kapsul',
            'stok' => 5,
            'stok_minimum' => 10,
            'lokasi_rak' => 'Rak B-01',
            'status' => 'AKTIF',
        ]);

        $response->assertRedirect('/obat');
        $this->assertDatabaseHas('master_obat', [
            'nama_obat' => 'Amoxicillin 500mg',
            'satuan' => 'Kapsul',
            'stok' => 5,
            'stok_minimum' => 10,
        ]);

        $obat = MasterObat::where('nama_obat', 'Amoxicillin 500mg')->firstOrFail();

        // 2. Adjust Stock
        $this->actingAs($this->apoteker)->post("/obat/{$obat->id_obat}/adjust-stock", [
            'jumlah' => 20,
            'keterangan' => 'Pengadaan stok baru',
        ]);

        $this->assertEquals(25, $obat->fresh()->stok);

        // 3. Soft delete
        $this->actingAs($this->admin)->delete("/obat/{$obat->id_obat}");
        $this->assertSoftDeleted('master_obat', ['id_obat' => $obat->id_obat]);
    }

    /**
     * Test Master Penyakit & Master Tindakan CRUD.
     */
    public function test_master_penyakit_and_tindakan_crud(): void
    {
        // 1. Penyakit ICD-10
        $respPenyakit = $this->actingAs($this->dokter)->post('/penyakit', [
            'nama_penyakit' => 'Demam Tifoid',
            'kode_icd' => 'A01.0',
            'keterangan' => 'Infeksi Salmonella typhi',
            'status' => 'AKTIF',
        ]);
        $respPenyakit->assertRedirect('/penyakit');
        $this->assertDatabaseHas('master_penyakit', [
            'nama_penyakit' => 'Demam Tifoid',
            'kode_icd' => 'A01.0',
        ]);

        // Search Penyakit
        $searchPenyakit = $this->actingAs($this->perawat)->getJson('/penyakit/search?q=Tifoid');
        $searchPenyakit->assertSuccessful();
        $searchPenyakit->assertJsonFragment([
            'nama_penyakit' => 'Demam Tifoid',
            'kode_icd' => 'A01.0',
        ]);

        // 2. Tindakan Medis with decimal tariff
        $respTindakan = $this->actingAs($this->dokter)->post('/tindakan', [
            'nama_tindakan' => 'Jahit Luka Ringan',
            'harga' => 25000.00,
            'satuan' => 'Tindakan',
            'status' => 'AKTIF',
        ]);
        $respTindakan->assertRedirect('/tindakan');
        $this->assertDatabaseHas('master_tindakan', [
            'nama_tindakan' => 'Jahit Luka Ringan',
            'harga' => 25000.00,
        ]);

        // Search Tindakan
        $searchTindakan = $this->actingAs($this->perawat)->getJson('/tindakan/search?q=Jahit');
        $searchTindakan->assertSuccessful();
        $searchTindakan->assertJsonFragment([
            'nama_tindakan' => 'Jahit Luka Ringan',
            'harga' => 25000.0,
        ]);
    }

    /**
     * Test Alamat Asal Lengkap = dsn, desa, kcmtn, kab/kota format.
     */
    public function test_santri_alamat_asal_lengkap_accessor_combines_dsn_desa_kcmtn_kabkota(): void
    {
        $santri = Santri::create([
            'id_santri' => '2026888',
            'no_induk' => '2026888',
            'nama' => 'Santri Alamat Lengkap',
            'jenis_kelamin' => SantriGender::L,
            'alamat' => 'Dusun Krajan RT 01 RW 02',
            'kelurahan' => 'Sidomulyo',
            'kecamatan' => 'Batu',
            'kabupaten' => 'Kota Batu',
            'provinsi' => 'Jawa Timur',
            'status' => SantriStatus::Aktif,
        ]);

        $this->assertEquals(
            'Dusun Krajan RT 01 RW 02, Sidomulyo, Batu, Kota Batu',
            $santri->alamat_lengkap
        );
        $this->assertEquals(
            'Dusun Krajan RT 01 RW 02, Sidomulyo, Batu, Kota Batu',
            $santri->alamat_asal_lengkap
        );
    }
}
