<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MasterKamar;
use App\Models\MasterObat;
use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KamarAndPrintStandardizationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $perawat;
    protected User $apoteker;
    protected Santri $santri;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'ADMIN',
            'status' => 'AKTIF',
        ]);

        $this->perawat = User::factory()->create([
            'role' => 'PERAWAT',
            'status' => 'AKTIF',
        ]);

        $this->apoteker = User::factory()->create([
            'role' => 'APOTEKER',
            'status' => 'AKTIF',
        ]);

        $this->santri = Santri::create([
            'id_santri' => 'SAN-999',
            'no_induk' => 'NIS-TEST-999',
            'no_rm' => 'RM-9999',
            'nama' => 'Santri Uji Coba',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2008-01-01',
            'asrama' => 'Asrama Al-Ghazali',
            'kamar' => '05',
            'status' => 'AKTIF',
        ]);

        Pengaturan::create([
            'nama_klinik' => 'POSKESTREN TEST KLINIK',
            'alamat' => 'Jl. Pesantren No. 1 Pamekasan',
            'telepon' => '081234567890',
            'email' => 'poskestren@test.id',
        ]);
    }

    /**
     * Test room creation, updating, and toggling active/inactive status (renovation/sterilization).
     */
    public function test_kamar_management_lifecycle(): void
    {
        // 1. Create a new room
        $createResp = $this->actingAs($this->perawat)->post(route('rawat-inap.kamar.store'), [
            'nama_kamar' => 'Kamar Mina',
            'kapasitas_bed' => 4,
            'keterangan' => 'Gedung Asrama Barat Lt. 2',
        ]);

        $createResp->assertRedirect();
        $createResp->assertSessionHas('success');

        $this->assertDatabaseHas('master_kamar', [
            'nama_kamar' => 'Kamar Mina',
            'kapasitas_bed' => 4,
            'status' => 'AKTIF',
        ]);

        $kamar = MasterKamar::where('nama_kamar', 'Kamar Mina')->firstOrFail();

        // 2. Update room details
        $updateResp = $this->actingAs($this->perawat)->put(route('rawat-inap.kamar.update', $kamar->id_kamar), [
            'nama_kamar' => 'Ruang Mina Utama',
            'kapasitas_bed' => 5,
            'status' => 'AKTIF',
            'keterangan' => 'Renovasi selesai kapasitas 5 bed',
        ]);

        $updateResp->assertRedirect();
        $this->assertDatabaseHas('master_kamar', [
            'id_kamar' => $kamar->id_kamar,
            'nama_kamar' => 'Ruang Mina Utama',
            'kapasitas_bed' => 5,
        ]);

        // 3. Toggle to NONAKTIF (Renovation / Sterilization)
        $toggleResp = $this->actingAs($this->perawat)->post(route('rawat-inap.kamar.toggle', $kamar->id_kamar));
        $toggleResp->assertRedirect();
        $this->assertDatabaseHas('master_kamar', [
            'id_kamar' => $kamar->id_kamar,
            'status' => 'NONAKTIF',
        ]);

        // 4. Toggle back to AKTIF
        $toggleBackResp = $this->actingAs($this->perawat)->post(route('rawat-inap.kamar.toggle', $kamar->id_kamar));
        $toggleBackResp->assertRedirect();
        $this->assertDatabaseHas('master_kamar', [
            'id_kamar' => $kamar->id_kamar,
            'status' => 'AKTIF',
        ]);
    }

    /**
     * Test inpatient index page contains the header button, single overview card, and room shortcut.
     */
    public function test_rawat_inap_index_ui_elements(): void
    {
        $response = $this->actingAs($this->perawat)->get(route('rawat-inap.index'));

        $response->assertStatus(200);
        $response->assertSee('Atur Bangsal &amp; Kamar', false);
        $response->assertSee('Ringkasan Kapasitas Bangsal &amp; Kamar', false);
        $response->assertSee('Total Kamar Aktif');
        $response->assertSee('Total Bed');
        $response->assertSee('Bed Terisi');
        $response->assertSee('Bed Kosong / Tersedia');
        $response->assertSee('Rincian');
        $response->assertSee('modalAturKamar');
        $response->assertSee('modalRincianKamar');
    }

    /**
     * Test pharmacy etiket print page uses standardized kop and contains required elements.
     */
    public function test_cetak_etiket_rendering(): void
    {
        $obat = MasterObat::create([
            'kode_obat' => 'OBT-ETIKET-01',
            'nama_obat' => 'Amoxicillin 500mg',
            'satuan' => 'Tablet',
            'stok' => 50,
            'harga_beli' => 1000,
            'harga_jual' => 1500,
            'status' => 'AKTIF',
        ]);

        $pendaftaran = \App\Models\Pendaftaran::create([
            'no_pendaftaran' => 'REG-ETIKET-001',
            'nomor_antrean' => 10,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Batuk pilek',
            'status' => 'MENUNGGU_APOTEK',
            'tanggal_daftar' => now('Asia/Jakarta')->toDateString(),
            'jam_daftar' => '08:30:00',
            'petugas' => $this->admin->id_user,
        ]);

        $pemeriksaan = \App\Models\Pemeriksaan::create([
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'diperiksa_oleh' => $this->admin->id_user,
            'created_by' => $this->admin->id_user,
            'resep_obat' => json_encode([
                [
                    'id_obat' => $obat->id_obat,
                    'qty' => 10,
                    'aturan_pakai' => '3x1 sesudah makan',
                ],
            ]),
            'status_obat' => 'MENUNGGU',
            'tanggal_pemeriksaan' => now('Asia/Jakarta')->toDateTimeString(),
        ]);

        $pembayaran = \App\Models\Pembayaran::create([
            'no_pembayaran' => 'PAY-ETIKET-001',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_pemeriksaan' => $pemeriksaan->id_pemeriksaan,
            'biaya_pendaftaran' => 3000,
            'biaya_tindakan' => 0,
            'grand_total' => 18000,
            'status' => 'LUNAS',
            'created_by' => $this->admin->id_user,
        ]);

        $apotek = \App\Models\Apotek::create([
            'no_apotek' => 'APT-ETIKET-001',
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'id_pemeriksaan' => $pemeriksaan->id_pemeriksaan,
            'id_santri' => $this->santri->id_santri,
            'status' => 'MENUNGGU',
            'tanggal_penyerahan' => now('Asia/Jakarta')->toDateTimeString(),
            'diserahkan_oleh' => $this->apoteker->id_user,
            'created_by' => $this->apoteker->id_user,
        ]);

        $response = $this->actingAs($this->apoteker)->get(route('apotek.cetak-etiket', $apotek->id_apotek));

        $response->assertStatus(200);
        $response->assertSee('ETIKET ATURAN PAKAI OBAT');
        $response->assertSee('Amoxicillin 500mg');
        $response->assertSee('3x1 sesudah makan');
        $response->assertSee('POSKESTREN TEST KLINIK');
    }
}
