<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\SantriStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SantriSearchAndFilterTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'username' => 'admin_santri_filter',
            'nama_lengkap' => 'Admin Santri Filter Test',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        Santri::create([
            'id_santri' => '2026001',
            'no_induk' => '2026001',
            'no_rm' => 'RM-0001',
            'nama' => 'Muhammad Ali',
            'jenis_kelamin' => 'L',
            'asrama' => 'Al-Falah',
            'kamar' => 'Kamar 01',
            'status' => SantriStatus::Aktif->value,
        ]);

        Santri::create([
            'id_santri' => '2026002',
            'no_induk' => '2026002',
            'no_rm' => 'RM-0002',
            'nama' => 'Fatimah Az-Zahra',
            'jenis_kelamin' => 'P',
            'asrama' => 'Khadijah',
            'kamar' => 'Kamar 02',
            'status' => SantriStatus::Aktif->value,
        ]);

        Santri::create([
            'id_santri' => '2026003',
            'no_induk' => '2026003',
            'no_rm' => 'RM-0003',
            'nama' => 'Mohammad Hatta',
            'jenis_kelamin' => 'L',
            'asrama' => 'Ar-Rasyid',
            'kamar' => 'Kamar 03',
            'status' => SantriStatus::Alumni->value,
        ]);
    }

    public function test_full_page_load_renders_full_view_with_stats(): void
    {
        $response = $this->actingAs($this->admin)->get(route('santri.index'));

        $response->assertStatus(200);
        $response->assertSee('Data Santri Poskestren');
        $response->assertSee('Total Santri');
        $response->assertSee('Muhammad Ali');
        $response->assertSee('Fatimah Az-Zahra');
        $response->assertSee('data-no-loading="true"', false);
    }

    public function test_ajax_search_returns_fast_partial_table_without_full_layout(): void
    {
        $response = $this->actingAs($this->admin)->get(route('santri.index', [
            'keyword' => 'Hatta',
        ]), [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response->assertStatus(200);
        // Should contain matched santri
        $response->assertSee('Mohammad Hatta');
        // Should NOT contain unrelated santri
        $response->assertDontSee('Muhammad Ali');
        $response->assertDontSee('Fatimah Az-Zahra');
        // Should NOT contain full html outer tags (partial response)
        $response->assertDontSee('<!DOCTYPE html>', false);
        $response->assertDontSee('<title>', false);
    }

    public function test_filter_by_asrama_and_status(): void
    {
        $response = $this->actingAs($this->admin)->get(route('santri.index', [
            'asrama' => 'Al-Falah',
            'status' => 'AKTIF',
        ]), [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response->assertStatus(200);
        $response->assertSee('Muhammad Ali');
        $response->assertDontSee('Fatimah Az-Zahra');
        $response->assertDontSee('Mohammad Hatta');
    }

    public function test_filter_by_gender(): void
    {
        $response = $this->actingAs($this->admin)->get(route('santri.index', [
            'jk' => 'P',
        ]), [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response->assertStatus(200);
        $response->assertSee('Fatimah Az-Zahra');
        $response->assertDontSee('Muhammad Ali');
    }

    public function test_page_renders_cleanly_when_cache_has_corrupted_or_array_values(): void
    {
        // Simulate corrupted cache containing array or non-string values
        \Illuminate\Support\Facades\Cache::put('santri_list_asrama', [
            ['nested' => 'array'],
            'Al-Falah',
            null,
            123,
            '',
        ], 300);

        $response = $this->actingAs($this->admin)->get(route('santri.index'));

        $response->assertStatus(200);
        $response->assertSee('Al-Falah');
        $response->assertDontSee('htmlspecialchars(): Argument #1');
    }
}
