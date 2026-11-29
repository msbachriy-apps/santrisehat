<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\SantriGender;
use App\Enums\SantriStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\LogAktivitas;
use App\Models\MasterObat;
use App\Models\MasterPenyakit;
use App\Models\MasterTindakan;
use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PengaturanTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $perawat;
    protected Santri $santri;
    protected MasterObat $obat;
    protected MasterPenyakit $penyakit;
    protected MasterTindakan $tindakan;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create([
            'id_pengaturan' => 1,
            'nama_klinik' => 'Poskestren SantriSehat Test',
            'biaya_pendaftaran' => 3000.00,
            'biaya_surat' => 5000.00,
        ]);

        $this->admin = User::create([
            'username' => 'admin_utama',
            'nama_lengkap' => 'Administrator Poskestren',
            'password' => Hash::make('secret123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $this->perawat = User::create([
            'username' => 'perawat_ani',
            'nama_lengkap' => 'Ani Nuraini',
            'password' => Hash::make('secret123'),
            'role' => UserRole::Perawat,
            'status' => UserStatus::Aktif,
        ]);

        $this->santri = Santri::create([
            'id_santri' => 'NIS-2026-001',
            'no_induk' => 'NIS-2026-001',
            'no_rm' => 'RM-0001',
            'nama' => 'Muhammad Zaid',
            'jenis_kelamin' => SantriGender::L,
            'status' => SantriStatus::Aktif,
        ]);

        $this->obat = MasterObat::create([
            'kode_obat' => 'OBT-001',
            'nama_obat' => 'Paracetamol 500mg',
            'satuan' => 'Tablet',
            'harga_beli' => 1000.00,
            'harga_jual' => 2500.00,
            'stok' => 100,
            'stok_minimum' => 10,
        ]);

        $this->penyakit = MasterPenyakit::create([
            'kode_icd' => 'R50.9',
            'nama_penyakit' => 'Febris / Demam',
        ]);

        $this->tindakan = MasterTindakan::create([
            'nama_tindakan' => 'Konsultasi & Pemeriksaan Fisik',
            'harga' => 10000.00,
        ]);
    }

    public function test_admin_can_access_pengaturan_page_with_stats(): void
    {
        $response = $this->actingAs($this->admin)->get(route('pengaturan.index'));

        $response->assertStatus(200);
        $response->assertSee('Pengaturan Sistem &amp; Poskestren', false);
        $response->assertSee('Reset Data Pelayanan');
        $response->assertSee('Zona Berbahaya: Reset Seluruh Data Transaksi Pelayanan');
    }

    public function test_non_admin_cannot_access_pengaturan_or_reset(): void
    {
        $responseIndex = $this->actingAs($this->perawat)->get(route('pengaturan.index'));
        $responseIndex->assertStatus(403);

        $responseReset = $this->actingAs($this->perawat)->post(route('pengaturan.reset-data'), [
            'admin_password' => 'secret123',
        ]);
        $responseReset->assertStatus(403);
    }

    public function test_admin_can_update_pengaturan_identitas_and_tarif(): void
    {
        $response = $this->actingAs($this->admin)->post(route('pengaturan.update'), [
            'nama_klinik' => 'Klinik Pratama Santri Modern',
            'pimpinan' => 'dr. H. Abdullah',
            'alamat' => 'Jl. Pesantren No. 12',
            'telepon' => '081234567890',
            'email' => 'klinik@santrimodern.sch.id',
            'website' => 'https://santrimodern.sch.id',
            'biaya_pendaftaran' => 5000,
            'biaya_surat' => 10000,
        ]);

        $response->assertRedirect(route('pengaturan.index'));
        $this->assertDatabaseHas('pengaturan', [
            'id_pengaturan' => 1,
            'nama_klinik' => 'Klinik Pratama Santri Modern',
            'biaya_pendaftaran' => 5000.00,
        ]);
    }

    public function test_admin_can_update_unified_pengaturan_profil_branding_and_tarif(): void
    {
        $response = $this->actingAs($this->admin)->post(route('pengaturan.update'), [
            'nama_instansi' => 'Pondok Pesantren Nurul Huda',
            'nama_klinik' => 'Klinik Poskestren Terpadu',
            'pimpinan' => 'dr. H. Ahmad Fauzi',
            'alamat' => 'Jl. Kiai Asad No. 99',
            'kelurahan' => 'Sukamaju',
            'kecamatan' => 'Palengaan',
            'kabupaten' => 'Pamekasan',
            'provinsi' => 'Jawa Timur',
            'telepon' => '08987654321',
            'email' => 'poskestren@nurulhuda.ac.id',
            'website' => 'https://nurulhuda.ac.id',
            'biaya_pendaftaran' => 3500,
            'biaya_surat' => 6000,
            'biaya_rawat_inap' => 25000,
            'tampilkan_logo_kop' => '1',
        ]);

        $response->assertRedirect(route('pengaturan.index'));
        $this->assertDatabaseHas('pengaturan', [
            'id_pengaturan' => 1,
            'nama_instansi' => 'Pondok Pesantren Nurul Huda',
            'nama_klinik' => 'Klinik Poskestren Terpadu',
            'kelurahan' => 'Sukamaju',
            'biaya_pendaftaran' => 3500.00,
            'biaya_surat' => 6000.00,
            'biaya_rawat_inap' => 25000.00,
            'tampilkan_logo_kop' => true,
        ]);
    }

    public function test_reset_data_validates_required_password(): void
    {
        $response = $this->actingAs($this->admin)->post(route('pengaturan.reset-data'), []);

        $response->assertSessionHasErrors('admin_password');
    }

    public function test_reset_data_aborts_when_admin_password_is_incorrect(): void
    {
        // Seed an operational record
        DB::table('pendaftaran')->insert([
            'id_pendaftaran' => 201,
            'no_pendaftaran' => 'REG-001',
            'nomor_antrean' => 1,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'MENUNGGU_PEMERIKSAAN',
            'tanggal_daftar' => '2026-10-18',
            'jam_daftar' => '08:00:00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->post(route('pengaturan.reset-data'), [
            'admin_password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('admin_password');
        $this->assertDatabaseHas('pendaftaran', ['id_pendaftaran' => 201]);
    }

    public function test_reset_data_purges_all_operational_service_tables_and_preserves_master_data_and_settings(): void
    {
        // 1. Seed complete transactional operational chain across all 10 service tables
        Schema::disableForeignKeyConstraints();

        DB::table('pendaftaran')->insert([
            'id_pendaftaran' => 101,
            'no_pendaftaran' => 'REG-RESET-001',
            'nomor_antrean' => 1,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'MENUNGGU_PEMERIKSAAN',
            'tanggal_daftar' => '2026-10-18',
            'jam_daftar' => '08:00:00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('pemeriksaan')->insert([
            'id_pemeriksaan' => 101,
            'id_pendaftaran' => 101,
            'id_santri' => $this->santri->id_santri,
            'diperiksa_oleh' => $this->admin->id_user,
            'tanggal_pemeriksaan' => now(),
            'created_by' => $this->admin->id_user,
            'keluhan_utama' => 'Demam',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('rawat_inap')->insert([
            'id_rawat_inap' => 101,
            'no_rawat_inap' => 'RI-RESET-001',
            'id_pendaftaran' => 101,
            'id_santri' => $this->santri->id_santri,
            'asal' => 'PEMERIKSAAN',
            'tanggal_masuk' => now(),
            'penanggung_jawab' => $this->admin->id_user,
            'created_by' => $this->admin->id_user,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('rawat_inap_observasi')->insert([
            'id_observasi' => 101,
            'id_rawat_inap' => 101,
            'tanggal_observasi' => now(),
            'diperiksa_oleh' => $this->admin->id_user,
            'created_at' => now(),
        ]);

        DB::table('surat')->insert([
            'id_surat' => 101,
            'no_surat' => 'SRT-RESET-001',
            'asal_data' => 'PEMERIKSAAN',
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'tanggal_surat' => now(),
            'created_by' => $this->admin->id_user,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('pembayaran')->insert([
            'id_pembayaran' => 101,
            'no_pembayaran' => 'BYR-RESET-001',
            'id_pendaftaran' => 101,
            'total_bayar' => 10000.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('pembayaran_detail')->insert([
            'id_detail' => 101,
            'id_pembayaran' => 101,
            'nama_biaya' => 'Biaya Pendaftaran',
            'qty' => 1,
            'harga' => 10000.00,
            'subtotal' => 10000.00,
            'created_at' => now(),
        ]);

        DB::table('apotek')->insert([
            'id_apotek' => 101,
            'no_apotek' => 'APT-RESET-001',
            'id_pembayaran' => 101,
            'id_santri' => $this->santri->id_santri,
            'tanggal_penyerahan' => now(),
            'status' => 'MENUNGGU',
            'diserahkan_oleh' => $this->admin->id_user,
            'created_by' => $this->admin->id_user,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('apotek_detail')->insert([
            'id_detail' => 101,
            'id_apotek' => 101,
            'id_obat' => $this->obat->id_obat,
            'qty' => 5,
            'created_at' => now(),
        ]);

        DB::table('stok_keluar')->insert([
            'id_stok_keluar' => 101,
            'id_obat' => $this->obat->id_obat,
            'tanggal_keluar' => now(),
            'jumlah' => 5,
            'petugas' => $this->admin->id_user,
            'created_at' => now(),
        ]);

        Schema::enableForeignKeyConstraints();

        // Verify that transactional data exists
        $this->assertEquals(1, DB::table('pendaftaran')->count());
        $this->assertEquals(1, DB::table('pemeriksaan')->count());
        $this->assertEquals(1, DB::table('rawat_inap')->count());
        $this->assertEquals(1, DB::table('rawat_inap_observasi')->count());
        $this->assertEquals(1, DB::table('surat')->count());
        $this->assertEquals(1, DB::table('pembayaran')->count());
        $this->assertEquals(1, DB::table('pembayaran_detail')->count());
        $this->assertEquals(1, DB::table('apotek')->count());
        $this->assertEquals(1, DB::table('apotek_detail')->count());
        $this->assertEquals(1, DB::table('stok_keluar')->count());

        // Perform Reset Data with correct admin password
        $response = $this->actingAs($this->admin)->post(route('pengaturan.reset-data'), [
            'admin_password' => 'secret123',
        ]);

        $response->assertRedirect(route('pengaturan.index'));
        $response->assertSessionHas('success');

        // ASSERT: All 10 transactional tables are purged
        $this->assertEquals(0, DB::table('pendaftaran')->count());
        $this->assertEquals(0, DB::table('pemeriksaan')->count());
        $this->assertEquals(0, DB::table('rawat_inap')->count());
        $this->assertEquals(0, DB::table('rawat_inap_observasi')->count());
        $this->assertEquals(0, DB::table('surat')->count());
        $this->assertEquals(0, DB::table('pembayaran')->count());
        $this->assertEquals(0, DB::table('pembayaran_detail')->count());
        $this->assertEquals(0, DB::table('apotek')->count());
        $this->assertEquals(0, DB::table('apotek_detail')->count());
        $this->assertEquals(0, DB::table('stok_keluar')->count());

        // ASSERT: Master data and settings MUST BE PRESERVED
        $this->assertGreaterThan(0, Santri::count());
        $this->assertDatabaseHas('santri', ['id_santri' => 'NIS-2026-001', 'nama' => 'Muhammad Zaid']);

        $this->assertGreaterThan(0, MasterObat::count());
        $this->assertDatabaseHas('master_obat', ['nama_obat' => 'Paracetamol 500mg']);

        $this->assertGreaterThan(0, MasterPenyakit::count());
        $this->assertDatabaseHas('master_penyakit', ['kode_icd' => 'R50.9']);

        $this->assertGreaterThan(0, MasterTindakan::count());
        $this->assertDatabaseHas('master_tindakan', ['nama_tindakan' => 'Konsultasi & Pemeriksaan Fisik']);

        $this->assertGreaterThan(0, User::count());
        $this->assertDatabaseHas('users', ['username' => 'admin_utama']);
        $this->assertDatabaseHas('users', ['username' => 'perawat_ani']);

        $this->assertGreaterThan(0, Pengaturan::count());
    }

    public function test_reset_data_api_json_response(): void
    {
        $response = $this->actingAs($this->admin)->postJson(route('pengaturan.reset-data'), [
            'admin_password' => 'secret123',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => true,
        ]);
        $response->assertJsonFragment([
            'status' => true,
        ]);
    }

    public function test_reset_santri_requires_admin_role(): void
    {
        $response = $this->actingAs($this->perawat)->post(route('pengaturan.reset-santri'), [
            'admin_password' => 'secret123',
        ]);

        $response->assertForbidden();
    }

    public function test_reset_santri_validates_required_password(): void
    {
        $response = $this->actingAs($this->admin)->post(route('pengaturan.reset-santri'), []);

        $response->assertSessionHasErrors('admin_password');
    }

    public function test_reset_santri_aborts_when_admin_password_is_incorrect(): void
    {
        $response = $this->actingAs($this->admin)->post(route('pengaturan.reset-santri'), [
            'admin_password' => 'wrong-admin-pass',
        ]);

        $response->assertSessionHasErrors('admin_password_santri');
        $this->assertDatabaseHas('santri', ['id_santri' => $this->santri->id_santri]);
    }

    public function test_reset_santri_purges_all_santri_and_operational_records_while_preserving_other_master_data(): void
    {
        // 1. Seed operational records tied to santri
        Schema::disableForeignKeyConstraints();

        DB::table('pendaftaran')->insert([
            'id_pendaftaran' => 301,
            'no_pendaftaran' => 'REG-SANTRI-001',
            'nomor_antrean' => 1,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'MENUNGGU_PEMERIKSAAN',
            'tanggal_daftar' => '2026-10-18',
            'jam_daftar' => '08:00:00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('pemeriksaan')->insert([
            'id_pemeriksaan' => 301,
            'id_pendaftaran' => 301,
            'id_santri' => $this->santri->id_santri,
            'diperiksa_oleh' => $this->admin->id_user,
            'tanggal_pemeriksaan' => now(),
            'created_by' => $this->admin->id_user,
            'keluhan_utama' => 'Batuk pilek',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::enableForeignKeyConstraints();

        $this->assertGreaterThan(0, Santri::count());
        $this->assertEquals(1, DB::table('pendaftaran')->count());
        $this->assertEquals(1, DB::table('pemeriksaan')->count());

        // Perform Reset Santri with correct password
        $response = $this->actingAs($this->admin)->post(route('pengaturan.reset-santri'), [
            'admin_password' => 'secret123',
        ]);

        $response->assertRedirect(route('pengaturan.index'));
        $response->assertSessionHas('success');

        // ASSERT: Santri and operational records are purged
        $this->assertEquals(0, Santri::count());
        $this->assertEquals(0, DB::table('pendaftaran')->count());
        $this->assertEquals(0, DB::table('pemeriksaan')->count());

        // ASSERT: Other master data must strictly be preserved
        $this->assertGreaterThan(0, MasterObat::count());
        $this->assertDatabaseHas('master_obat', ['nama_obat' => 'Paracetamol 500mg']);

        $this->assertGreaterThan(0, MasterPenyakit::count());
        $this->assertDatabaseHas('master_penyakit', ['kode_icd' => 'R50.9']);

        $this->assertGreaterThan(0, MasterTindakan::count());
        $this->assertDatabaseHas('master_tindakan', ['nama_tindakan' => 'Konsultasi & Pemeriksaan Fisik']);

        $this->assertGreaterThan(0, User::count());
        $this->assertDatabaseHas('users', ['username' => 'admin_utama']);
        $this->assertDatabaseHas('users', ['username' => 'perawat_ani']);

        $this->assertGreaterThan(0, Pengaturan::count());
    }

    public function test_reset_santri_api_json_response(): void
    {
        $response = $this->actingAs($this->admin)->postJson(route('pengaturan.reset-santri'), [
            'admin_password' => 'secret123',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => true,
        ]);
    }

    public function test_admin_can_update_role_permissions_matrix(): void
    {
        $payload = [
            'role_permissions' => [
                'pemeriksaan' => ['DOKTER', 'PERAWAT'],
                'laporan' => ['PENGURUS', 'PERAWAT'],
                'master_obat' => ['APOTEKER', 'PERAWAT'],
            ],
        ];

        $response = $this->actingAs($this->admin)->post(route('pengaturan.update-roles'), $payload);

        $response->assertRedirect(route('pengaturan.index', ['tab' => 'roles']));
        $response->assertSessionHas('success');

        $permissions = Pengaturan::getRolePermissions();
        $this->assertTrue(in_array('PERAWAT', $permissions['laporan'], true));
        $this->assertTrue(in_array('PERAWAT', $permissions['master_obat'], true));
        $this->assertTrue(Pengaturan::canRoleAccess('PERAWAT', 'laporan'));
    }

    public function test_dynamic_role_permission_enforcement_in_routes(): void
    {
        // 1. By default, PERAWAT cannot access laporan
        $responseBefore = $this->actingAs($this->perawat)->get(route('laporan.kunjungan'));
        $responseBefore->assertStatus(403);

        // 2. Grant PERAWAT access to 'laporan' module
        $currentPermissions = Pengaturan::getRolePermissions();
        $currentPermissions['laporan'] = array_unique(array_merge($currentPermissions['laporan'], ['PERAWAT']));

        $this->actingAs($this->admin)->post(route('pengaturan.update-roles'), [
            'role_permissions' => $currentPermissions,
        ]);

        // 3. Now PERAWAT can access laporan
        $responseAfter = $this->actingAs($this->perawat)->get(route('laporan.kunjungan'));
        $responseAfter->assertStatus(200);

        // 4. Revoke 'pemeriksaan' module from PERAWAT
        $currentPermissions['pemeriksaan'] = ['DOKTER']; // PERAWAT removed
        $this->actingAs($this->admin)->post(route('pengaturan.update-roles'), [
            'role_permissions' => $currentPermissions,
        ]);

        // 5. PERAWAT is now blocked from accessing pemeriksaan
        $responsePemeriksaan = $this->actingAs($this->perawat)->get(route('pemeriksaan.index'));
        $responsePemeriksaan->assertStatus(403);
    }

    public function test_reset_role_permissions_to_defaults(): void
    {
        // Alter permissions first
        $this->actingAs($this->admin)->post(route('pengaturan.update-roles'), [
            'role_permissions' => [
                'laporan' => ['PERAWAT'],
                'pemeriksaan' => ['FO'],
            ],
        ]);

        $this->assertTrue(Pengaturan::canRoleAccess('PERAWAT', 'laporan'));
        $this->assertFalse(Pengaturan::canRoleAccess('PERAWAT', 'pemeriksaan'));

        // Reset to defaults
        $response = $this->actingAs($this->admin)->post(route('pengaturan.update-roles'), [
            'reset_defaults' => 1,
        ]);

        $response->assertRedirect(route('pengaturan.index', ['tab' => 'roles']));
        $response->assertSessionHas('success');

        // Verify restored to default
        $this->assertFalse(Pengaturan::canRoleAccess('PERAWAT', 'laporan'));
        $this->assertTrue(Pengaturan::canRoleAccess('PERAWAT', 'pemeriksaan'));
        $this->assertTrue(Pengaturan::canRoleAccess('FO', 'pendaftaran'));
    }

    public function test_super_admin_always_has_full_access_unconditionally(): void
    {
        // Empty out all permissions for everyone
        $emptyPermissions = [];
        foreach (array_keys(Pengaturan::getModuleList()) as $mod) {
            $emptyPermissions[$mod] = [];
        }

        $this->actingAs($this->admin)->post(route('pengaturan.update-roles'), [
            'role_permissions' => $emptyPermissions,
        ]);

        // Admin still has access everywhere
        $this->assertTrue(Pengaturan::canRoleAccess('ADMIN', 'pemeriksaan'));
        $this->assertTrue(Pengaturan::canRoleAccess('ADMIN', 'laporan'));
        $this->assertTrue(Pengaturan::canRoleAccess('ADMIN', 'users'));
        $this->assertTrue(Pengaturan::canRoleAccess('ADMIN', 'pengaturan'));
        $this->assertFalse(Pengaturan::canRoleAccess('ADMIN_MASTER', 'users'));
        $this->assertFalse(Pengaturan::canRoleAccess('ADMIN_MASTER', 'pengaturan'));

        $response = $this->actingAs($this->admin)->get(route('laporan.kunjungan'));
        $response->assertStatus(200);

        $responsePemeriksaan = $this->actingAs($this->admin)->get(route('pemeriksaan.index'));
        $responsePemeriksaan->assertStatus(200);
    }

    public function test_activity_logs_are_displayed_in_pengaturan_tab_logs(): void
    {
        LogAktivitas::catat('LOGIN', 'Pengguna login dari IP 192.168.1.50', 'AUTH', null, $this->admin);
        LogAktivitas::catat('PENDAFTARAN', 'Mendaftarkan santri Muhammad Zaid', 'PENDAFTARAN', null, $this->perawat);

        $response = $this->actingAs($this->admin)->get(route('pengaturan.index', ['tab' => 'logs']));

        $response->assertStatus(200);
        $response->assertSee('Log Pemantauan Aktivitas Sistem (Audit Trail)');
        $response->assertSee('Pengguna login dari IP 192.168.1.50');
        $response->assertSee('Mendaftarkan santri Muhammad Zaid');
    }

    public function test_activity_logs_can_be_filtered(): void
    {
        LogAktivitas::catat('LOGIN', 'User Admin logged in', 'AUTH', null, $this->admin);
        LogAktivitas::catat('PEMERIKSAAN', 'Pemeriksaan tensi darah santri', 'PEMERIKSAAN', null, $this->perawat);

        // Filter by modul=PEMERIKSAAN
        $response = $this->actingAs($this->admin)->get(route('pengaturan.index', [
            'tab' => 'logs',
            'modul' => 'PEMERIKSAAN',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Pemeriksaan tensi darah santri');
        $response->assertDontSee('User Admin logged in');
    }

    public function test_admin_can_clear_logs_with_password(): void
    {
        LogAktivitas::catat('LOGIN', 'Log to be purged', 'AUTH', null, $this->admin);
        $this->assertGreaterThan(0, LogAktivitas::count());

        $response = $this->actingAs($this->admin)->post(route('pengaturan.clear-logs'), [
            'admin_password' => 'secret123',
            'filter_days' => 0,
        ]);

        $response->assertRedirect(route('pengaturan.index', ['tab' => 'logs']));
        $response->assertSessionHas('success');

        // Only the self-audit log created during clearLogs remains
        $this->assertEquals(1, LogAktivitas::count());
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'PENGATURAN',
            'modul' => 'PENGATURAN',
        ]);
    }

    public function test_clear_logs_aborts_with_wrong_password(): void
    {
        LogAktivitas::catat('LOGIN', 'Log preserved', 'AUTH', null, $this->admin);

        $response = $this->actingAs($this->admin)->post(route('pengaturan.clear-logs'), [
            'admin_password' => 'wrong-pass',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('log_aktivitas', [
            'deskripsi' => 'Log preserved',
        ]);
    }

    public function test_admin_can_save_multiple_tv_video_playlist_links_and_display_renders_auto_next(): void
    {
        $playlist = implode("\n", [
            'https://www.youtube.com/watch?v=MzuKOouEHnM',
            'https://youtu.be/1M732qR84bU',
            'https://www.youtube.com/watch?v=37_3Qc1y6wM',
        ]);

        $response = $this->actingAs($this->admin)->post(route('pengaturan.update'), [
            'nama_klinik' => 'Poskestren SantriSehat Test',
            'video_url_tv' => $playlist,
        ]);

        $response->assertRedirect(route('pengaturan.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('pengaturan', [
            'id_pengaturan' => 1,
            'video_url_tv' => $playlist,
        ]);

        $tvResponse = $this->get(route('tv.display'));
        $tvResponse->assertOk();
        $tvResponse->assertSee('MzuKOouEHnM,1M732qR84bU,37_3Qc1y6wM');
        $tvResponse->assertSee('Auto-Next (1/3)');
    }
}


