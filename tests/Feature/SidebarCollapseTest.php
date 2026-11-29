<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SidebarCollapseTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::create([
            'username' => 'admin_sidebar',
            'nama_lengkap' => 'Administrator Sidebar',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);
    }

    /**
     * Test layout renders sidebar with collapse toggle, backdrop, and tooltips.
     */
    public function test_layout_renders_sidebar_with_collapse_elements(): void
    {
        $response = $this->actingAs($this->adminUser)->get('/dashboard');

        $response->assertStatus(200);

        // Sidebar and toggle controls
        $response->assertSee('id="app-sidebar"', false);
        $response->assertSee('id="sidebar-toggle-btn"', false);
        $response->assertSee('id="sidebar-toggle-icon"', false);
        $response->assertSee('id="sidebar-backdrop"', false);
        $response->assertSee('id="sidebar-floating-tooltip"', false);

        // Collapse utility classes & attributes
        $response->assertSee('sidebar-hide-on-collapse');
        $response->assertSee('sidebar-nav-link');
        $response->assertSee('data-tooltip="Dashboard"', false);
        $response->assertSee('data-tooltip="Pendaftaran Pasien"', false);
        $response->assertSee('data-tooltip="Keluar Sistem"', false);

        // FOUC prevention script
        $response->assertSee("localStorage.getItem('sidebar_collapsed')", false);
        $response->assertSee('window.toggleSidebar', false);
    }
}
