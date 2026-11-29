<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthPhase2Test extends TestCase
{
    use RefreshDatabase;

    /**
     * Test guest sees welcome landing on root and is redirected to login when accessing protected dashboard.
     */
    public function test_guest_access_root_shows_welcome_and_dashboard_redirects_to_login(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('SantriSehat');

        $responseDashboard = $this->get('/dashboard');
        $responseDashboard->assertRedirect('/login');
    }

    /**
     * Test login page renders with status 200.
     */
    public function test_login_page_renders_successfully(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('SantriSehat');
        $response->assertSee('Masuk ke Sistem');
    }

    /**
     * Test admin logs in with MD5 password and it automatically upgrades to Bcrypt.
     */
    public function test_admin_md5_password_login_and_upgrade_to_bcrypt(): void
    {
        // 1. Create admin user with pure legacy MD5 password
        $admin = User::create([
            'username' => 'admin',
            'nama_lengkap' => 'Administrator',
            'password' => md5('admin123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $this->assertEquals(32, strlen($admin->fresh()->password));

        // 2. Perform Login with plain password
        $response = $this->post('/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);

        // 3. Verify password upgraded to Bcrypt
        $adminFresh = $admin->fresh();
        $this->assertNotEquals(32, strlen($adminFresh->password));
        $this->assertTrue(Hash::check('admin123', $adminFresh->password));
        $this->assertNotNull($adminFresh->last_login);
    }

    /**
     * Test nonaktif user cannot log in.
     */
    public function test_inactive_user_cannot_login(): void
    {
        User::create([
            'username' => 'petugas_nonaktif',
            'nama_lengkap' => 'Petugas Nonaktif',
            'password' => Hash::make('password123'),
            'role' => UserRole::Fo,
            'status' => UserStatus::Nonaktif,
        ]);

        $response = $this->post('/login', [
            'username' => 'petugas_nonaktif',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    /**
     * Test wrong password is rejected.
     */
    public function test_wrong_password_is_rejected(): void
    {
        User::create([
            'username' => 'admin_test',
            'nama_lengkap' => 'Admin Test',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $response = $this->post('/login', [
            'username' => 'admin_test',
            'password' => 'wrong_password',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    /**
     * Test RBAC middleware protects admin routes from other roles.
     */
    public function test_rbac_middleware_protects_routes(): void
    {
        $apoteker = User::create([
            'username' => 'apoteker_test',
            'nama_lengkap' => 'Apoteker Test',
            'password' => Hash::make('password123'),
            'role' => UserRole::Apoteker,
            'status' => UserStatus::Aktif,
        ]);

        // Apoteker accessing admin-only users route -> 403
        $response = $this->actingAs($apoteker)->get('/users');
        $response->assertStatus(403);

        $admin = User::create([
            'username' => 'admin_role_test',
            'nama_lengkap' => 'Admin Role Test',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        // Admin accessing users route -> allowed
        $responseAdmin = $this->actingAs($admin)->get('/users');
        $responseAdmin->assertSuccessful();
    }

    /**
     * Test logout clears session and redirects to login.
     */
    public function test_logout_clears_session(): void
    {
        $admin = User::create([
            'username' => 'admin_logout',
            'nama_lengkap' => 'Admin Logout',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $response = $this->actingAs($admin)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'LOGOUT',
            'username' => 'admin_logout',
        ]);
    }

    /**
     * Test ping route returns status ok for network connectivity detection.
     */
    public function test_ping_endpoint_for_network_detection(): void
    {
        $response = $this->get('/ping');

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'ok',
        ]);
    }
}

