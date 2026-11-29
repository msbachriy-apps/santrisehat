<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserAndProfileTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $dokter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'username' => 'admin_sistem',
            'nama_lengkap' => 'Administrator Poskestren',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $this->dokter = User::create([
            'username' => 'dr_ahmad',
            'nama_lengkap' => 'dr. Ahmad Dahlan',
            'password' => Hash::make('password123'),
            'role' => UserRole::Dokter,
            'status' => UserStatus::Aktif,
        ]);
    }

    public function test_admin_can_access_users_index_blade_view(): void
    {
        $response = $this->actingAs($this->admin)->get(route('users.index'));

        $response->assertStatus(200);
        $response->assertSee('Manajemen Pengguna Sistem');
        $response->assertSee('Administrator Poskestren');
        $response->assertSee('dr. Ahmad Dahlan');
        $response->assertSee('@admin_sistem');
        $response->assertSee('@dr_ahmad');
    }

    public function test_non_admin_cannot_access_users_index(): void
    {
        $response = $this->actingAs($this->dokter)->get(route('users.index'));

        $response->assertStatus(403);
    }

    public function test_admin_can_create_new_user(): void
    {
        $response = $this->actingAs($this->admin)->post(route('users.store'), [
            'nama_lengkap' => 'Ns. Fatimah, S.Kep.',
            'username' => 'perawat_fatimah',
            'password' => 'secret123',
            'role' => UserRole::Perawat->value,
            'status' => UserStatus::Aktif->value,
        ]);

        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', [
            'username' => 'perawat_fatimah',
            'nama_lengkap' => 'Ns. Fatimah, S.Kep.',
            'role' => 'PERAWAT',
        ]);
    }

    public function test_admin_can_update_user(): void
    {
        $response = $this->actingAs($this->admin)->put(route('users.update', $this->dokter->id_user), [
            'nama_lengkap' => 'dr. Ahmad Dahlan, Sp.PD',
            'username' => 'dr_ahmad',
            'role' => UserRole::Dokter->value,
            'status' => UserStatus::Aktif->value,
        ]);

        $response->assertRedirect(route('users.index'));
        $this->dokter->refresh();
        $this->assertEquals('dr. Ahmad Dahlan, Sp.PD', $this->dokter->nama_lengkap);
    }

    public function test_admin_can_delete_user_but_not_self(): void
    {
        // Try deleting another user
        $response = $this->actingAs($this->admin)->delete(route('users.destroy', $this->dokter->id_user));
        $response->assertRedirect(route('users.index'));
        $this->assertSoftDeleted('users', ['id_user' => $this->dokter->id_user]);

        // Try deleting self
        $responseSelf = $this->actingAs($this->admin)->delete(route('users.destroy', $this->admin->id_user));
        $responseSelf->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', ['id_user' => $this->admin->id_user, 'deleted_at' => null]);
    }

    public function test_user_can_access_own_profile_view(): void
    {
        $response = $this->actingAs($this->dokter)->get(route('profil.index'));

        $response->assertStatus(200);
        $response->assertSee('Profil Saya &amp; Keamanan Akun', false);
        $response->assertSee('dr. Ahmad Dahlan');
        $response->assertSee('@dr_ahmad');
    }

    public function test_user_can_update_own_profile(): void
    {
        $response = $this->actingAs($this->dokter)->put(route('profil.update'), [
            'nama_lengkap' => 'dr. Ahmad Dahlan, M.Biomed',
            'username' => 'dr_ahmad_new',
        ]);

        $response->assertRedirect(route('profil.index'));
        $this->dokter->refresh();
        $this->assertEquals('dr. Ahmad Dahlan, M.Biomed', $this->dokter->nama_lengkap);
        $this->assertEquals('dr_ahmad_new', $this->dokter->username);
    }

    public function test_user_can_update_own_password(): void
    {
        $response = $this->actingAs($this->dokter)->put(route('profil.password'), [
            'current_password' => 'password123',
            'password' => 'newpassword456',
            'password_confirmation' => 'newpassword456',
        ]);

        $response->assertRedirect(route('profil.index'));
        $this->dokter->refresh();
        $this->assertTrue(Hash::check('newpassword456', $this->dokter->password));
    }

    public function test_user_password_update_fails_if_wrong_current_password(): void
    {
        $response = $this->actingAs($this->dokter)->put(route('profil.password'), [
            'current_password' => 'wrongpassword',
            'password' => 'newpassword456',
            'password_confirmation' => 'newpassword456',
        ]);

        $response->assertSessionHasErrors(['current_password']);
        $this->dokter->refresh();
        $this->assertTrue(Hash::check('password123', $this->dokter->password));
    }

    public function test_admin_master_is_forbidden_from_users_and_pengaturan(): void
    {
        $adminMaster = User::create([
            'username' => 'admin_santri_khusus',
            'nama_lengkap' => 'Petugas Khusus Data Santri',
            'password' => Hash::make('password123'),
            'role' => UserRole::AdminMaster,
            'status' => UserStatus::Aktif,
        ]);

        // admin_master cannot access user management
        $this->actingAs($adminMaster)->get(route('users.index'))->assertStatus(403);
        $this->actingAs($adminMaster)->post(route('users.store'), [
            'nama_lengkap' => 'Hacker User',
            'username' => 'hacker',
            'password' => 'secret123',
            'role' => UserRole::Dokter->value,
            'status' => UserStatus::Aktif->value,
        ])->assertStatus(403);

        // admin_master cannot access system settings
        $this->actingAs($adminMaster)->get(route('pengaturan.index'))->assertStatus(403);
    }

    public function test_dokter_can_edit_own_medical_complementary_data(): void
    {
        $response = $this->actingAs($this->dokter)->put(route('profil.update'), [
            'nama_lengkap' => 'dr. Ahmad Dahlan, Sp.A',
            'username' => 'dr_ahmad',
            'sip' => '446/092/SIP.D/432.302/2026',
            'spesialisasi' => 'Dokter Spesialis Anak',
            'no_hp' => '081234567890',
            'jenis_kelamin' => 'L',
            'alamat' => 'Pamekasan, Madura',
            'jadwal_praktik' => 'Senin - Rabu (09:00 - 13:00 WIB)',
        ]);

        $response->assertRedirect(route('profil.index'));
        $this->dokter->refresh();

        $this->assertEquals('dr. Ahmad Dahlan, Sp.A', $this->dokter->nama_lengkap);
        $this->assertEquals('446/092/SIP.D/432.302/2026', $this->dokter->sip);
        $this->assertEquals('Dokter Spesialis Anak', $this->dokter->spesialisasi);
        $this->assertEquals('081234567890', $this->dokter->no_hp);
        $this->assertEquals('L', $this->dokter->jenis_kelamin);
        $this->assertEquals('Pamekasan, Madura', $this->dokter->alamat);
        $this->assertEquals('Senin - Rabu (09:00 - 13:00 WIB)', $this->dokter->jadwal_praktik);
        $this->assertTrue($this->dokter->isDokter());
        $this->assertTrue($this->dokter->isMedis());
    }

    public function test_dokter_can_upload_and_delete_digital_signature(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $file = \Illuminate\Http\UploadedFile::fake()->image('signature.png', 200, 100);

        $response = $this->actingAs($this->dokter)->put(route('profil.update'), [
            'nama_lengkap' => 'dr. Ahmad Dahlan',
            'username' => 'dr_ahmad',
            'tanda_tangan' => $file,
        ]);

        $response->assertRedirect(route('profil.index'));
        $this->dokter->refresh();

        $this->assertNotNull($this->dokter->tanda_tangan);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($this->dokter->tanda_tangan);
        $this->assertNotNull($this->dokter->tanda_tangan_url);

        // Test delete signature
        $responseDelete = $this->actingAs($this->dokter)->put(route('profil.update'), [
            'nama_lengkap' => 'dr. Ahmad Dahlan',
            'username' => 'dr_ahmad',
            'hapus_tanda_tangan' => 1,
        ]);

        $responseDelete->assertRedirect(route('profil.index'));
        $this->dokter->refresh();
        $this->assertNull($this->dokter->tanda_tangan);
        $this->assertNull($this->dokter->tanda_tangan_url);
    }

    public function test_admin_can_create_user_with_medical_fields(): void
    {
        $response = $this->actingAs($this->admin)->post(route('users.store'), [
            'nama_lengkap' => 'Ns. Siti Aminah, S.Kep',
            'username' => 'perawat_siti',
            'password' => 'secret123',
            'role' => UserRole::Perawat->value,
            'status' => UserStatus::Aktif->value,
            'sip' => 'STR-12345-PERAWAT',
            'spesialisasi' => 'Perawat Rawat Inap',
            'no_hp' => '087712345678',
        ]);

        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', [
            'username' => 'perawat_siti',
            'sip' => 'STR-12345-PERAWAT',
            'spesialisasi' => 'Perawat Rawat Inap',
            'no_hp' => '087712345678',
        ]);
    }
}
