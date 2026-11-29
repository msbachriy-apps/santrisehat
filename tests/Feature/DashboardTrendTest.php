<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Pendaftaran;
use App\Models\Santri;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardTrendTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::create([
            'username' => 'admin_trend',
            'nama_lengkap' => 'Administrator Trend',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);
    }

    /**
     * Test authenticated user can access dashboard and view trend chart components.
     */
    public function test_dashboard_renders_with_trend_chart_and_default_weekly_data(): void
    {
        $santri = Santri::create([
            'no_induk' => 'NIS-TREND-001',
            'no_rm' => 'RM-TREND-001',
            'nama' => 'Santri Trend 1',
            'jenis_kelamin' => 'L',
            'asrama' => 'Asrama Al-Falah',
            'kamar' => 'Kamar 01',
            'status' => 'AKTIF',
        ]);

        $today = Carbon::today('Asia/Jakarta')->toDateString();

        Pendaftaran::create([
            'no_pendaftaran' => 'REG-TREND-001',
            'nomor_antrean' => 'A-01',
            'id_santri' => $santri->id_santri,
            'tanggal_daftar' => $today,
            'jam_daftar' => '08:30:00',
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'SELESAI',
        ]);

        $response = $this->actingAs($this->adminUser)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Tren Kunjungan Pasien');
        $response->assertSee('Minggu Ini');
        $response->assertSee('Bulan Ini');
        $response->assertSee('Tahun Ini');
        $response->assertSee('Kustom');
        $response->assertSee('Rawat Jalan Murni');
        $response->assertSee('Alih Rawat Inap');
        $response->assertSee('Izin Pulang ke Rumah');
        $response->assertSee('Rujukan RS / Faskes Luar');
        $response->assertSee('chartTrendKunjungan');
        $response->assertViewHas('trendData');

        /** @var array $trendData */
        $trendData = $response->viewData('trendData');
        $this->assertEquals('minggu_ini', $trendData['periode']);
        $this->assertCount(7, $trendData['labels']);
        $this->assertEquals(1, $trendData['summary']['total_kunjungan']);
        $this->assertEquals(0, $trendData['summary']['total_rawat_jalan_murni']);
        $this->assertEquals(0, $trendData['summary']['total_alih_rawat_inap']);
        $this->assertArrayHasKey('dataRujukan', $trendData);
        $this->assertArrayHasKey('dataIzinPulang', $trendData);
        $this->assertArrayHasKey('dataRawatJalanMurni', $trendData);
        $this->assertArrayHasKey('dataAlihRawatInap', $trendData);
    }

    /**
     * Test dashboard returns monthly trend data (30 days or bulan ini).
     */
    public function test_dashboard_monthly_trend_filter(): void
    {
        $santri = Santri::create([
            'no_induk' => 'NIS-TREND-002',
            'no_rm' => 'RM-TREND-002',
            'nama' => 'Santri Trend 2',
            'jenis_kelamin' => 'P',
            'asrama' => 'Asrama Khadijah',
            'kamar' => 'Kamar 05',
            'status' => 'AKTIF',
        ]);

        $tenDaysAgo = Carbon::today('Asia/Jakarta')->subDays(10)->toDateString();

        Pendaftaran::create([
            'no_pendaftaran' => 'REG-TREND-002',
            'nomor_antrean' => 'A-02',
            'id_santri' => $santri->id_santri,
            'tanggal_daftar' => $tenDaysAgo,
            'jam_daftar' => '09:00:00',
            'jenis_pelayanan' => 'RAWAT_INAP',
            'status' => 'SELESAI',
        ]);

        $response = $this->actingAs($this->adminUser)->get('/dashboard?periode=bulanan');

        $response->assertStatus(200);
        /** @var array $trendData */
        $trendData = $response->viewData('trendData');
        $this->assertEquals('bulanan', $trendData['periode']);
        $this->assertCount(30, $trendData['labels']);
        $this->assertGreaterThanOrEqual(1, $trendData['summary']['total_kunjungan']);
        $this->assertEquals(1, $trendData['summary']['total_rawat_inap']);
    }

    /**
     * Test dashboard returns yearly trend data grouped per month (Januari - Desember).
     */
    public function test_dashboard_yearly_trend_filter(): void
    {
        $santri = Santri::create([
            'no_induk' => 'NIS-YEAR-001',
            'no_rm' => 'RM-YEAR-001',
            'nama' => 'Santri Year 1',
            'jenis_kelamin' => 'L',
            'asrama' => 'Asrama Al-Ghazali',
            'kamar' => 'Kamar 01',
            'status' => 'AKTIF',
        ]);

        $year = Carbon::now('Asia/Jakarta')->year;

        // Create visit in Maret (month 3)
        Pendaftaran::create([
            'no_pendaftaran' => 'REG-YEAR-001',
            'nomor_antrean' => 'A-99',
            'id_santri' => $santri->id_santri,
            'tanggal_daftar' => sprintf('%04d-03-15', $year),
            'jam_daftar' => '08:30:00',
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'SELESAI',
        ]);

        $response = $this->actingAs($this->adminUser)->get('/dashboard?periode=tahun_ini');

        $response->assertStatus(200);
        /** @var array $trendData */
        $trendData = $response->viewData('trendData');
        $this->assertEquals('tahun_ini', $trendData['periode']);
        $this->assertCount(12, $trendData['labels']);
        $this->assertEquals('Januari', $trendData['labels'][0]);
        $this->assertEquals('Maret', $trendData['labels'][2]);
        $this->assertEquals('Desember', $trendData['labels'][11]);
        $this->assertEquals(1, $trendData['dataTotal'][2]); // Month index 2 is Maret
        $this->assertEquals(1, $trendData['summary']['total_kunjungan']);
        $this->assertArrayHasKey('dataPulangRujuk', $trendData);
    }

    /**
     * Test dashboard returns custom date range trend data.
     */
    public function test_dashboard_custom_date_range_filter(): void
    {
        $santri = Santri::create([
            'no_induk' => 'NIS-TREND-003',
            'no_rm' => 'RM-TREND-003',
            'nama' => 'Santri Trend 3',
            'jenis_kelamin' => 'L',
            'asrama' => 'Asrama Al-Ghazali',
            'kamar' => 'Kamar 10',
            'status' => 'AKTIF',
        ]);

        $targetDate = '2026-10-10';

        Pendaftaran::create([
            'no_pendaftaran' => 'REG-TREND-003',
            'nomor_antrean' => 'A-03',
            'id_santri' => $santri->id_santri,
            'tanggal_daftar' => $targetDate,
            'jam_daftar' => '10:15:00',
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'SELESAI',
        ]);

        $response = $this->actingAs($this->adminUser)->get('/dashboard?periode=custom&tanggal_awal=2026-10-08&tanggal_akhir=2026-10-12');

        $response->assertStatus(200);
        /** @var array $trendData */
        $trendData = $response->viewData('trendData');
        $this->assertEquals('custom', $trendData['periode']);
        $this->assertEquals('2026-10-08', $trendData['startDate']);
        $this->assertEquals('2026-10-12', $trendData['endDate']);
        $this->assertCount(5, $trendData['labels']); // 8, 9, 10, 11, 12 = 5 days
        $this->assertEquals(1, $trendData['summary']['total_kunjungan']);
    }

    /**
     * Test dashboard returns JSON via AJAX when requested.
     */
    public function test_dashboard_returns_json_response_for_ajax_calls(): void
    {
        $response = $this->actingAs($this->adminUser)->getJson('/dashboard?periode=minggu_ini');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data' => [
                'periode',
                'startDate',
                'endDate',
                'startDateFormatted',
                'endDateFormatted',
                'labels',
                'fullDates',
                'dataTotal',
                'dataRawatJalan',
                'dataRawatInap',
                'dataPulangRujuk',
                'dataPulang',
                'dataPulangAsrama',
                'summary' => [
                    'total_kunjungan',
                    'total_rawat_jalan',
                    'total_rawat_inap',
                    'total_pulang_rujuk',
                    'total_pulang',
                    'total_pulang_asrama',
                    'rata_rata_harian',
                    'puncak_kunjungan',
                    'hari_puncak',
                    'jumlah_hari',
                    'persen_rj',
                    'persen_ri',
                    'persen_pulang_rujuk',
                    'persen_pulang',
                    'persen_pulang_asrama',
                ],
                'topAsrama',
            ],
        ]);
        $response->assertJson([
            'success' => true,
            'data' => [
                'periode' => 'minggu_ini',
            ],
        ]);
    }

    /**
     * Test dashboard accurately counts pulang rujuk, pulang, and pulang ke asrama dispositions.
     */
    public function test_dashboard_tracks_patient_dispositions_correctly(): void
    {
        $santri = Santri::create([
            'no_induk' => 'NIS-DISPO-001',
            'no_rm' => 'RM-DISPO-001',
            'nama' => 'Santri Disposition 1',
            'jenis_kelamin' => 'L',
            'asrama' => 'Asrama Al-Ghazali',
            'kamar' => 'Kamar 01',
            'status' => 'AKTIF',
        ]);

        $today = Carbon::today('Asia/Jakarta')->toDateString();

        $reg1 = Pendaftaran::create([
            'no_pendaftaran' => 'REG-DISPO-001',
            'nomor_antrean' => 'A-10',
            'id_santri' => $santri->id_santri,
            'tanggal_daftar' => $today,
            'jam_daftar' => '08:00:00',
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'SELESAI',
        ]);

        // Examination with RUJUK
        \App\Models\Pemeriksaan::create([
            'no_pemeriksaan' => 'PERIKSA-DISPO-001',
            'id_pendaftaran' => $reg1->id_pendaftaran,
            'id_santri' => $santri->id_santri,
            'tanggal_pemeriksaan' => Carbon::now('Asia/Jakarta'),
            'diperiksa_oleh' => $this->adminUser->id_user,
            'created_by' => $this->adminUser->id_user,
            'keputusan_akhir' => 'RUJUK',
            'status' => 'SELESAI',
        ]);

        $reg2 = Pendaftaran::create([
            'no_pendaftaran' => 'REG-DISPO-002',
            'nomor_antrean' => 'A-11',
            'id_santri' => $santri->id_santri,
            'tanggal_daftar' => $today,
            'jam_daftar' => '09:00:00',
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'SELESAI',
        ]);

        // Examination with PULANG
        \App\Models\Pemeriksaan::create([
            'no_pemeriksaan' => 'PERIKSA-DISPO-002',
            'id_pendaftaran' => $reg2->id_pendaftaran,
            'id_santri' => $santri->id_santri,
            'tanggal_pemeriksaan' => Carbon::now('Asia/Jakarta'),
            'diperiksa_oleh' => $this->adminUser->id_user,
            'created_by' => $this->adminUser->id_user,
            'keputusan_akhir' => 'PULANG',
            'status' => 'SELESAI',
        ]);

        $reg3 = Pendaftaran::create([
            'no_pendaftaran' => 'REG-DISPO-003',
            'nomor_antrean' => 'A-12',
            'id_santri' => $santri->id_santri,
            'tanggal_daftar' => $today,
            'jam_daftar' => '10:00:00',
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'SELESAI',
        ]);

        // Examination with RAWAT_JALAN (pulang ke asrama)
        \App\Models\Pemeriksaan::create([
            'no_pemeriksaan' => 'PERIKSA-DISPO-003',
            'id_pendaftaran' => $reg3->id_pendaftaran,
            'id_santri' => $santri->id_santri,
            'tanggal_pemeriksaan' => Carbon::now('Asia/Jakarta'),
            'diperiksa_oleh' => $this->adminUser->id_user,
            'created_by' => $this->adminUser->id_user,
            'keputusan_akhir' => 'RAWAT_JALAN',
            'status' => 'SELESAI',
        ]);

        $response = $this->actingAs($this->adminUser)->get('/dashboard');

        $response->assertStatus(200);
        /** @var array $trendData */
        $trendData = $response->viewData('trendData');
        $this->assertEquals(1, $trendData['summary']['total_rujukan']);
        $this->assertEquals(1, $trendData['summary']['total_izin_pulang']);
        $this->assertEquals(1, $trendData['summary']['total_rawat_jalan_murni']);
        $this->assertEquals(1, $trendData['summary']['total_pulang_rujuk']);
        $this->assertEquals(1, $trendData['summary']['total_pulang']);
        $this->assertEquals(1, $trendData['summary']['total_pulang_asrama']);
    }

    /**
     * Test dashboard renders diagnosa trend pie chart and replaces akses cepat layanan.
     */
    public function test_dashboard_renders_diagnosa_trend_piechart_and_removes_akses_cepat(): void
    {
        $santri = Santri::create([
            'no_induk' => 'NIS-DIAG-001',
            'no_rm' => 'RM-DIAG-001',
            'nama' => 'Santri Diagnosa 1',
            'jenis_kelamin' => 'L',
            'asrama' => 'Asrama Al-Ikhlas',
            'kamar' => 'Kamar 03',
            'status' => 'AKTIF',
        ]);

        $reg = Pendaftaran::create([
            'no_pendaftaran' => 'REG-DIAG-001',
            'nomor_antrean' => 'A-20',
            'id_santri' => $santri->id_santri,
            'tanggal_daftar' => Carbon::today('Asia/Jakarta')->toDateString(),
            'jam_daftar' => '08:00:00',
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'status' => 'SELESAI',
        ]);

        \App\Models\Pemeriksaan::create([
            'no_pemeriksaan' => 'PERIKSA-DIAG-001',
            'id_pendaftaran' => $reg->id_pendaftaran,
            'id_santri' => $santri->id_santri,
            'tanggal_pemeriksaan' => Carbon::now('Asia/Jakarta'),
            'diperiksa_oleh' => $this->adminUser->id_user,
            'created_by' => $this->adminUser->id_user,
            'diagnosa' => 'ISPA (Infeksi Saluran Pernapasan)',
            'keputusan_akhir' => 'RAWAT_JALAN',
            'status' => 'SELESAI',
        ]);

        $response = $this->actingAs($this->adminUser)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertDontSee('Akses Cepat Layanan');
        $response->assertSee('Trend Diagnosa Penyakit');
        $response->assertSee('chartPieDiagnosa');
        $response->assertSee('Obat Batas Minimum');
        $response->assertViewHas('topDiagnosa');
        $response->assertViewHas('totalKasusDiagnosa');

        $topDiagnosa = $response->viewData('topDiagnosa');
        $this->assertNotEmpty($topDiagnosa);
        $this->assertEquals('ISPA (Infeksi Saluran Pernapasan)', $topDiagnosa[0]['nama']);
        $this->assertEquals(1, $topDiagnosa[0]['total']);
        $this->assertEquals(100.0, $topDiagnosa[0]['persentase']);

        // Check AJAX endpoint
        $ajaxResponse = $this->actingAs($this->adminUser)
            ->getJson('/dashboard?periode=minggu_ini');
        $ajaxResponse->assertStatus(200);
        $ajaxResponse->assertJsonStructure([
            'success',
            'data' => [
                'topDiagnosa' => [
                    '*' => ['nama', 'kode', 'total', 'persentase'],
                ],
                'totalKasusDiagnosa',
            ],
        ]);
    }
}
