<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDataSekolahTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminMasterUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminMasterUser = User::create([
            'nama_lengkap' => 'Admin Database',
            'username' => 'admindatabase',
            'email' => 'admin_db@santrisehat.id',
            'password' => bcrypt('password'),
            'role' => UserRole::AdminMaster,
            'is_active' => true,
        ]);
    }

    public function test_admindata_dashboard_displays_all_schools_without_truncation(): void
    {
        $schools = [
            'MTs' => 623,
            'SMK' => 329,
            'SMAT' => 266,
            'MA' => 265,
            'SMP' => 243,
            'SMAI' => 97,
            'MI' => 4,
            'STAI DUBA' => 4,
            'NO MD' => 1,
        ];

        $i = 1;
        foreach ($schools as $sekolahName => $count) {
            Santri::create([
                'id_santri' => 'SAN-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'nama' => 'Santri ' . $sekolahName,
                'jenis_kelamin' => 'L',
                'sekolah' => $sekolahName,
                'status' => 'AKTIF',
            ]);
            $i++;
        }

        $response = $this->actingAs($this->adminMasterUser)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertDontSee('Distribusi Demografi Santri per Lembaga');
        $response->assertDontSee('Komposisi lengkap seluruh santri aktif poskestren berdasarkan unit sekolah dan lembaga pendidikan');
        $response->assertSee('Unit Lembaga Pendidikan / Sekolah');

        $sekolahSummary = $response->viewData('sekolahSummaryList');
        $this->assertNotNull($sekolahSummary);
        $this->assertCount(count($schools), $sekolahSummary);

        $schoolNames = $sekolahSummary->pluck('nama_sekolah')->all();
        foreach (array_keys($schools) as $expectedSchool) {
            $this->assertContains($expectedSchool, $schoolNames, "Unit sekolah {$expectedSchool} harus ada di data demografi");
            $response->assertSee($expectedSchool);
        }
    }

    public function test_admindata_dashboard_displays_asrama_distribution_and_chart_config(): void
    {
        $dorms = ['Al-Falah', 'Sunan Ampel', 'DMB I', 'DMB II'];

        $i = 100;
        foreach ($dorms as $dormName) {
            Santri::create([
                'id_santri' => 'SAN-' . $i,
                'nama' => 'Santri ' . $dormName,
                'jenis_kelamin' => 'L',
                'asrama' => $dormName,
                'status' => 'AKTIF',
            ]);
            $i++;
        }

        $response = $this->actingAs($this->adminMasterUser)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Distribusi Santri per Asrama');
        $response->assertSee('Distribusi Kamar & Asrama');
        $response->assertDontSee('Distribusi Demografi Santri per Lembaga');

        $asramaSummary = $response->viewData('asramaSummaryList');
        $this->assertNotNull($asramaSummary);
        $this->assertCount(count($dorms), $asramaSummary);

        $dormNames = $asramaSummary->pluck('nama_asrama')->all();
        foreach ($dorms as $expectedDorm) {
            $this->assertContains($expectedDorm, $dormNames, "Asrama {$expectedDorm} harus ada di data sebaran asrama");
            $response->assertSee($expectedDorm);
        }
    }
}
