<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PelayananType;
use App\Enums\PendaftaranStatus;
use App\Enums\SantriGender;
use App\Enums\SantriStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Apotek;
use App\Models\ApotekDetail;
use App\Models\MasterObat;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\StokKeluar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApotekTest extends TestCase
{
    use RefreshDatabase;

    protected User $apoteker;
    protected User $admin;
    protected User $dokter;
    protected User $fo;
    protected Santri $santri;
    protected MasterObat $obat1;
    protected MasterObat $obat2;
    protected Pendaftaran $pendaftaran;
    protected Pemeriksaan $pemeriksaan;
    protected Apotek $apotek;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create([
            'nama_klinik' => 'POSKESTREN DARUL ULUM',
        ]);

        $this->apoteker = User::create([
            'username' => 'apoteker_dewi',
            'nama_lengkap' => 'Dewi Sartika, S.Farm., Apt.',
            'password' => Hash::make('password123'),
            'role' => UserRole::Apoteker,
            'status' => UserStatus::Aktif,
        ]);

        $this->admin = User::create([
            'username' => 'admin_farmasi',
            'nama_lengkap' => 'Admin Farmasi',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $this->dokter = User::create([
            'username' => 'dr_farmasi',
            'nama_lengkap' => 'dr. Farmasi',
            'password' => Hash::make('password123'),
            'role' => UserRole::Dokter,
            'status' => UserStatus::Aktif,
        ]);

        $this->fo = User::create([
            'username' => 'fo_farmasi',
            'nama_lengkap' => 'FO Farmasi',
            'password' => Hash::make('password123'),
            'role' => UserRole::Fo,
            'status' => UserStatus::Aktif,
        ]);

        $this->santri = Santri::create([
            'id_santri' => 'SAN-003',
            'nama' => 'Fathur Rahman',
            'no_induk' => 'NIS-2024-003',
            'no_rm' => 'RM-0003',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'Asrama Al-Farabi',
            'kamar' => '03',
            'status' => SantriStatus::Aktif,
        ]);

        $this->obat1 = MasterObat::create([
            'kode_obat' => 'AMX-500',
            'nama_obat' => 'Amoxicillin 500mg',
            'kategori' => 'Antibiotik',
            'satuan' => 'Kaplet',
            'stok' => 50,
            'stok_minimum' => 10,
            'harga_beli' => 800.00,
            'harga_jual' => 1200.00,
        ]);

        $this->obat2 = MasterObat::create([
            'kode_obat' => 'PCT-500',
            'nama_obat' => 'Paracetamol 500mg',
            'kategori' => 'Analgesik',
            'satuan' => 'Tablet',
            'stok' => 100,
            'stok_minimum' => 20,
            'harga_beli' => 300.00,
            'harga_jual' => 500.00,
        ]);

        $this->pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-20261018-003',
            'nomor_antrean' => 3,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => PelayananType::RawatJalan,
            'status' => PendaftaranStatus::SelesaiPemeriksaan,
            'tanggal_daftar' => '2026-10-18',
            'jam_daftar' => '10:00:00',
            'petugas' => $this->dokter->id_user,
        ]);

        $this->pemeriksaan = Pemeriksaan::create([
            'no_pemeriksaan' => 'PER-20261018-0003',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'diperiksa_oleh' => $this->dokter->id_user,
            'created_by' => $this->dokter->id_user,
            'tekanan_darah' => '120/80',
            'suhu' => 38.0,
            'keluhan_utama' => 'Faringitis dan batuk berdahak',
            'diagnosa' => 'Faringitis Akut',
            'catatan_resep' => 'Amoxicillin 3x1 dan Paracetamol 3x1 bila demam',
            'status_obat' => 'BELUM_DISERAHKAN',
            'tanggal_pemeriksaan' => '2026-10-18 10:15:00',
        ]);

        $pembayaran = \App\Models\Pembayaran::create([
            'no_pembayaran' => 'PAY-20261018-0003',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_pemeriksaan' => $this->pemeriksaan->id_pemeriksaan,
            'biaya_pendaftaran' => 5000.00,
            'biaya_tindakan' => 0.00,
            'grand_total' => 5000.00,
            'total_bayar' => 0.00,
            'status' => 'BELUM_LUNAS',
            'created_by' => $this->dokter->id_user,
        ]);

        $this->apotek = Apotek::create([
            'no_apotek' => 'APT-20261018-0001',
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'id_pemeriksaan' => $this->pemeriksaan->id_pemeriksaan,
            'id_santri' => $this->santri->id_santri,
            'tanggal_penyerahan' => '2026-10-18 10:20:00',
            'catatan_resep' => 'Resep dari poli umum',
            'status' => 'MENUNGGU',
            'diserahkan_oleh' => $this->apoteker->id_user,
            'created_by' => $this->dokter->id_user,
        ]);

        ApotekDetail::create([
            'id_apotek' => $this->apotek->id_apotek,
            'id_obat' => $this->obat1->id_obat,
            'qty' => 10,
            'aturan_pakai' => '3x1 sesudah makan dihabiskan',
        ]);

        ApotekDetail::create([
            'id_apotek' => $this->apotek->id_apotek,
            'id_obat' => $this->obat2->id_obat,
            'qty' => 10,
            'aturan_pakai' => '3x1 jika demam',
        ]);
    }

    public function test_apoteker_can_access_apotek_index_and_see_prescription_queue(): void
    {
        $response = $this->actingAs($this->apoteker)->get(route('apotek.index'));

        $response->assertStatus(200);
        $response->assertSee('Fathur Rahman');
        $response->assertSee('Menunggu Dispensing Obat');
        $response->assertSee('btn-panggil-antrean', false);
        $response->assertSee('panggilan-antrean.js', false);

        // Apoteker can trigger voice call endpoint
        $respPanggil = $this->actingAs($this->apoteker)->postJson("/pendaftaran/{$this->pendaftaran->id_pendaftaran}/panggil");
        $respPanggil->assertSuccessful();
        $respPanggil->assertJsonFragment([
            'status' => true,
            'nomor_antrean' => (string) $this->pendaftaran->nomor_antrean,
        ]);
    }

    public function test_fo_is_forbidden_from_apotek(): void
    {
        $response = $this->actingAs($this->fo)->get(route('apotek.index'));
        $response->assertStatus(403);
    }

    public function test_apoteker_can_view_prescription_review_and_dispense_form(): void
    {
        $response = $this->actingAs($this->apoteker)->get(route('apotek.show', $this->apotek->id_apotek));

        $response->assertStatus(200);
        $response->assertSee('Amoxicillin 500mg');
        $response->assertSee('Paracetamol 500mg');
    }

    public function test_apoteker_can_dispense_medicines_with_atomic_stock_decrement(): void
    {
        $payload = [
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_pemeriksaan' => $this->pemeriksaan->id_pemeriksaan,
            'items' => [
                [
                    'id_obat' => $this->obat1->id_obat,
                    'qty' => 10,
                    'aturan_pakai' => '3x1 sesudah makan dihabiskan',
                ],
                [
                    'id_obat' => $this->obat2->id_obat,
                    'qty' => 10,
                    'aturan_pakai' => '3x1 jika demam',
                ],
            ],
            'catatan_apoteker' => 'Obat telah diserahkan dan diedukasi',
        ];

        $response = $this->actingAs($this->apoteker)->post(
            route('apotek.dispense'),
            $payload
        );

        $response->assertRedirect();

        // 1. Apotek status should be SELESAI
        $this->apotek->refresh();
        $this->assertEquals('SELESAI', $this->apotek->status);
        $this->assertEquals($this->apoteker->id_user, $this->apotek->diserahkan_oleh);

        // 2. Pemeriksaan status_obat should be SUDAH_DISERAHKAN
        $this->pemeriksaan->refresh();
        $this->assertEquals('SUDAH_DISERAHKAN', $this->pemeriksaan->status_obat);

        // 3. Stok decremented: 50 - 10 = 40 for obat1, 100 - 10 = 90 for obat2
        $this->obat1->refresh();
        $this->obat2->refresh();
        $this->assertEquals(40, $this->obat1->stok);
        $this->assertEquals(90, $this->obat2->stok);

        // 4. StokKeluar mutation logged
        $this->assertDatabaseHas('stok_keluar', [
            'id_obat' => $this->obat1->id_obat,
            'jumlah' => 10,
        ]);
        $this->assertDatabaseHas('stok_keluar', [
            'id_obat' => $this->obat2->id_obat,
            'jumlah' => 10,
        ]);
    }

    public function test_resep_and_farmasi_alias_routes(): void
    {
        $responseResep = $this->actingAs($this->apoteker)->get(route('resep.index'));
        $responseResep->assertStatus(200);

        $responseFarmasi = $this->actingAs($this->apoteker)->get(route('farmasi.index'));
        $responseFarmasi->assertStatus(200);
    }

    public function test_sidebar_contains_valid_resep_link(): void
    {
        $response = $this->actingAs($this->apoteker)->get(route('apotek.index'));
        $response->assertStatus(200);
        $response->assertDontSee('href="#"', false);
        $response->assertSee(route('apotek.index'), false);
    }
}
