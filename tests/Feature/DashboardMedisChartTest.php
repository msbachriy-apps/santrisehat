<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\MasterPenyakit;
use App\Models\MasterTindakan;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\Santri;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardMedisChartTest extends TestCase
{
    use RefreshDatabase;

    protected User $dokterUser;
    protected User $perawatUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dokterUser = User::create([
            'nama_lengkap' => 'dr. Zaid Medis',
            'username' => 'dokter_medis',
            'email' => 'dokter_medis@santrisehat.id',
            'password' => bcrypt('password'),
            'role' => UserRole::Dokter,
            'is_active' => true,
        ]);

        $this->perawatUser = User::create([
            'nama_lengkap' => 'Ns. Umar Perawat',
            'username' => 'perawat_medis',
            'email' => 'perawat_medis@santrisehat.id',
            'password' => bcrypt('password'),
            'role' => UserRole::Perawat,
            'is_active' => true,
        ]);
    }

    public function test_dokter_dashboard_renders_dual_pie_charts_for_icd10_and_disposisi(): void
    {
        $santri = Santri::create([
            'id_santri' => 'SAN-MEDIS-01',
            'nama' => 'Ahmad Santri',
            'jenis_kelamin' => 'L',
            'status' => 'AKTIF',
            'asrama' => 'Al-Falah',
        ]);

        $penyakit = MasterPenyakit::create([
            'kode_icd' => 'J06.9',
            'nama_penyakit' => 'ISPA Akut',
            'kategori' => 'Respirasi',
            'status' => 'AKTIF',
        ]);

        $tindakan = MasterTindakan::create([
            'kode_tindakan' => 'TND-01',
            'nama_tindakan' => 'Nebulisasi Salbutamol',
            'tarif' => 25000,
            'kategori' => 'Terapi Uap',
            'status' => 'AKTIF',
        ]);

        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-MEDIS-01',
            'id_santri' => $santri->id_santri,
            'nomor_antrean' => 'A-01',
            'tanggal_daftar' => Carbon::today('Asia/Jakarta')->toDateString(),
            'jam_daftar' => '08:00:00',
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Sesak dan batuk pilek',
            'status' => 'SELESAI',
            'created_by' => $this->dokterUser->id_user,
        ]);

        Pemeriksaan::create([
            'no_pemeriksaan' => 'PERIKSA-MEDIS-01',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_santri' => $santri->id_santri,
            'id_penyakit' => $penyakit->id_penyakit,
            'id_tindakan' => $tindakan->id_tindakan,
            'tanggal_pemeriksaan' => Carbon::now('Asia/Jakarta'),
            'diperiksa_oleh' => $this->dokterUser->id_user,
            'created_by' => $this->dokterUser->id_user,
            'diagnosa' => 'ISPA Akut',
            'keputusan_akhir' => 'RAWAT_JALAN',
            'status' => 'SELESAI',
        ]);

        $response = $this->actingAs($this->dokterUser)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Trend Diagnosa Penyakit (Top ICD-10)');
        $response->assertSee('chartPieDiagnosa');
        $response->assertSee('Distribusi Disposisi & Tindakan Medis', false);
        $response->assertSee('chartPieDisposisi');
        $response->assertSee('Prosedur Tindakan Medis');
        $response->assertSee('Nebulisasi Salbutamol');
        $response->assertViewHas('secondaryChartConfig');
        $response->assertViewHas('topTindakanMedis');

        $secondary = $response->viewData('secondaryChartConfig');
        $this->assertNotNull($secondary);
        $this->assertEquals('Distribusi Disposisi & Tindakan Medis', $secondary['title']);
        $this->assertNotEmpty($secondary['items']);
    }

    public function test_perawat_dashboard_renders_dual_pie_charts(): void
    {
        $response = $this->actingAs($this->perawatUser)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Trend Diagnosa Penyakit (Top ICD-10)');
        $response->assertSee('chartPieDiagnosa');
        $response->assertSee('Distribusi Disposisi & Tindakan Medis', false);
        $response->assertSee('chartPieDisposisi');
    }

    public function test_ajax_dashboard_returns_secondary_chart_data(): void
    {
        $response = $this->actingAs($this->dokterUser)->getJson('/dashboard?periode=bulan_ini');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'topDiagnosa',
                'secondaryChartConfig' => [
                    'title',
                    'subtitle',
                    'items',
                    'total',
                    'topTindakan',
                ],
                'topTindakanMedis',
            ],
        ]);
    }
}
