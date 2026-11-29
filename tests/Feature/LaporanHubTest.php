<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PelayananType;
use App\Enums\PembayaranStatus;
use App\Enums\PendaftaranStatus;
use App\Enums\SantriGender;
use App\Enums\SantriStatus;
use App\Enums\UserRole;
use App\Models\MasterObat;
use App\Models\MasterPenyakit;
use App\Models\Pembayaran;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanHubTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Santri $santriPutra;
    protected Santri $santriPutri;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-25 10:00:00');

        Pengaturan::query()->create([
            'nama_klinik' => 'POSKESTREN SANTRISEHAT',
            'nama_pesantren' => 'POSKESTREN DARUL ULUM BANYUANYAR',
            'alamat' => 'Pamekasan, Madura',
            'biaya_pendaftaran' => 0,
        ]);

        $this->admin = User::factory()->create([
            'role' => UserRole::Admin->value,
        ]);

        $this->santriPutra = Santri::query()->create([
            'id_santri' => 'STR-2026-001',
            'no_induk' => '2026001',
            'no_rm' => 'RM-001',
            'nama' => 'Ahmad Zainuddin',
            'jenis_kelamin' => 'L',
            'asrama' => 'Al-Ghazali',
            'kamar' => '01',
            'status' => SantriStatus::Aktif->value,
        ]);

        $this->santriPutri = Santri::query()->create([
            'id_santri' => 'STR-2026-002',
            'no_induk' => '2026002',
            'no_rm' => 'RM-002',
            'nama' => 'Fatimah Zahra',
            'jenis_kelamin' => 'P',
            'asrama' => 'Khadijah',
            'kamar' => '02',
            'status' => SantriStatus::Aktif->value,
        ]);
    }

    public function test_laporan_index_renders_custom_filters_and_poskestren_monitoring(): void
    {
        $response = $this->actingAs($this->admin)->get(route('laporan.index'));

        $response->assertStatus(200);
        $response->assertSee('Laporan &amp; Audit', false);
        $response->assertSee('Laporan Rekapitulasi');
        $response->assertSee('Laporan &amp; Statistik Poskestren', false);
        $response->assertSee('Filter Periode Cepat:');
        $response->assertSee('Hari Ini');
        $response->assertSee('7 Hari Terakhir');
        $response->assertSee('Bulan Ini');
        $response->assertSee('Bulan Lalu');
        $response->assertSee('Tahun Ini');
        $response->assertSee('Asrama Santri');
        $response->assertSee('Surveilans Klaster Asrama Santri');
        $response->assertSee('Peringatan Stok Obat &amp; Fast-Moving', false);
        $response->assertSee('Cetak Rekapitulasi');
        $response->assertSee('Export Data CSV');
    }

    public function test_laporan_index_filters_by_quick_preset(): void
    {
        // 1. Preset Today
        $resToday = $this->actingAs($this->admin)->get(route('laporan.index', ['preset' => 'today']));
        $resToday->assertStatus(200);
        $resToday->assertViewHas('activePreset', 'today');
        $resToday->assertViewHas('startDate', '2026-10-25');
        $resToday->assertViewHas('endDate', '2026-10-25');

        // 2. Preset 7 Days
        $res7Days = $this->actingAs($this->admin)->get(route('laporan.index', ['preset' => '7days']));
        $res7Days->assertStatus(200);
        $res7Days->assertViewHas('activePreset', '7days');
        $res7Days->assertViewHas('startDate', '2026-10-19');
        $res7Days->assertViewHas('endDate', '2026-10-25');
    }

    public function test_laporan_index_filters_by_asrama_and_gender(): void
    {
        // Buat data pendaftaran
        $p1 = Pendaftaran::query()->create([
            'no_pendaftaran' => 'REG-001',
            'id_santri' => $this->santriPutra->id_santri,
            'tanggal_daftar' => '2026-10-25',
            'jam_daftar' => '08:00:00',
            'jenis_pelayanan' => PelayananType::RawatJalan->value,
            'keluhan_awal' => 'Demam',
            'status' => PendaftaranStatus::Selesai->value,
        ]);

        $p2 = Pendaftaran::query()->create([
            'no_pendaftaran' => 'REG-002',
            'id_santri' => $this->santriPutri->id_santri,
            'tanggal_daftar' => '2026-10-25',
            'jam_daftar' => '09:00:00',
            'jenis_pelayanan' => PelayananType::RawatJalan->value,
            'keluhan_awal' => 'Batuk',
            'status' => PendaftaranStatus::Selesai->value,
        ]);

        // Filter Asrama Al-Ghazali (Hanya santri putra)
        $resAsrama = $this->actingAs($this->admin)->get(route('laporan.index', [
            'asrama' => 'Al-Ghazali',
        ]));
        $resAsrama->assertStatus(200);
        $kunjungan = $resAsrama->viewData('kunjungan');
        $this->assertEquals(1, $kunjungan['summary']['total_kunjungan']);
        $this->assertEquals(1, $kunjungan['summary']['total_putra']);
        $this->assertEquals(0, $kunjungan['summary']['total_putri']);

        // Filter Gender P (Hanya santri putri)
        $resGender = $this->actingAs($this->admin)->get(route('laporan.index', [
            'gender' => 'P',
        ]));
        $resGender->assertStatus(200);
        $kunjunganG = $resGender->viewData('kunjungan');
        $this->assertEquals(1, $kunjunganG['summary']['total_kunjungan']);
        $this->assertEquals(0, $kunjunganG['summary']['total_putra']);
        $this->assertEquals(1, $kunjunganG['summary']['total_putri']);
    }

    public function test_laporan_identifies_critically_low_stock_medicines(): void
    {
        MasterObat::query()->create([
            'kode_obat' => 'OBT-001',
            'nama_obat' => 'Paracetamol 500mg',
            'satuan' => 'Tablet',
            'stok' => 5, // Stok Kritis <= 10
            'stok_minimum' => 20,
            'status' => 'AKTIF',
        ]);

        MasterObat::query()->create([
            'kode_obat' => 'OBT-002',
            'nama_obat' => 'Amoxicillin 500mg',
            'satuan' => 'Kapsul',
            'stok' => 150, // Stok Aman
            'stok_minimum' => 30,
            'status' => 'AKTIF',
        ]);

        $response = $this->actingAs($this->admin)->get(route('laporan.index'));

        $response->assertStatus(200);
        $response->assertSee('Paracetamol 500mg');
        $response->assertSee('Sisa: 5 Tablet');
    }

    public function test_laporan_cetak_renders_comprehensive_poskestren_document(): void
    {
        $response = $this->actingAs($this->admin)->get(route('laporan.cetak', [
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->toDateString(),
        ]));

        $response->assertStatus(200);
        $response->assertSee('REKAPITULASI LAPORAN PELAYANAN MEDIS &amp; KEUANGAN POSKESTREN', false);
        $response->assertSee('Ringkasan Pelayanan Pasien Santri');
        $response->assertSee('Sebaran Kasus per Asrama Santri');
        $response->assertSee('Admisi Rawat Inap &amp; Logistik Kritis', false);
        $response->assertSee('Pola 10 Besar Morbiditas Penyakit Santri');
        $response->assertSee('Daftar Obat Paling Banyak Diresepkan');
        $response->assertSee('Rekapitulasi Penerimaan Keuangan &amp; Audit Kasir', false);
        $response->assertSee('Penanggung Jawab Medis');
        $response->assertSee('Keputusan Akhir');
        $response->assertSee('Acuan Tindakan Pemeliharaan Kesehatan Lingkungan Pesantren');
    }

    public function test_laporan_displays_asrama_terbanyak_disposisi_dan_rekomendasi_kesehatan_masyarakat(): void
    {
        $response = $this->actingAs($this->admin)->get(route('laporan.index'));

        $response->assertStatus(200);
        $response->assertSee('Acuan Tindakan Pemeliharaan Kesehatan Masyarakat Pondok');
        $response->assertSee('Surveilans Klaster Asrama Santri (Terbanyak Periksa)');
        $response->assertSee('Keputusan Terakhir &amp; Disposisi Pasien', false);
        $response->assertSee('Poli Pemeriksaan Dokter');
        $response->assertSee('Hasil Rawat Inap Bangsal');
        $response->assertSee('Salin Rekomendasi');
        $response->assertViewHas('surveilansAsramaDetail');
        $response->assertViewHas('rekapDisposisi');
        $response->assertViewHas('rekomendasiMasyarakat');
    }

    public function test_laporan_ajax_returns_extended_surveillance_data(): void
    {
        $response = $this->actingAs($this->admin)->getJson(route('laporan.index'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'data' => [
                'kunjungan',
                'keuangan',
                'morbiditas',
                'mutasi_obat',
                'rawat_inap_stats',
                'obat_alerts',
                'surveilans_asrama',
                'surveilans_asrama_detail',
                'rekap_disposisi',
                'rekomendasi_masyarakat',
            ],
        ]);
    }
}
