<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PelayananType;
use App\Enums\PendaftaranStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Apotek;
use App\Models\MasterObat;
use App\Models\MasterPenyakit;
use App\Models\MasterTindakan;
use App\Models\Pembayaran;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\RawatInap;
use App\Models\Santri;
use App\Models\Surat;
use App\Models\User;
use App\Services\BillingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ComprehensiveClinicalFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $dokter;
    protected User $fo;
    protected User $perawat;
    protected User $apoteker;

    protected Santri $santri;
    protected MasterPenyakit $penyakit;
    protected MasterTindakan $tindakanJahit;
    protected MasterTindakan $tindakanInfus;
    protected MasterTindakan $tindakanVisit;

    protected MasterObat $obatAmox;
    protected MasterObat $obatRL;
    protected MasterObat $obatInfusSet;
    protected MasterObat $obatAbocath;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create([
            'nama_klinik' => 'POSKESTREN SANTRISEHAT',
            'biaya_pendaftaran' => 3000.00,
            'biaya_surat' => 10000.00,
            'biaya_rawat_inap' => 20000.00,
        ]);

        $this->admin = User::create([
            'username' => 'admin_comp',
            'nama_lengkap' => 'Administrator Utama',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $this->dokter = User::create([
            'username' => 'dokter_comp',
            'nama_lengkap' => 'dr. Farhan Malik',
            'password' => Hash::make('password123'),
            'role' => UserRole::Dokter,
            'status' => UserStatus::Aktif,
        ]);

        $this->fo = User::create([
            'username' => 'fo_comp',
            'nama_lengkap' => 'Front Office Staff',
            'password' => Hash::make('password123'),
            'role' => UserRole::Fo,
            'status' => UserStatus::Aktif,
        ]);

        $this->perawat = User::create([
            'username' => 'perawat_comp',
            'nama_lengkap' => 'Perawat Siti',
            'password' => Hash::make('password123'),
            'role' => UserRole::Perawat,
            'status' => UserStatus::Aktif,
        ]);

        $this->apoteker = User::create([
            'username' => 'apoteker_comp',
            'nama_lengkap' => 'Apoteker Nurul, S.Farm.',
            'password' => Hash::make('password123'),
            'role' => UserRole::Apoteker,
            'status' => UserStatus::Aktif,
        ]);

        $this->santri = Santri::create([
            'id_santri' => 'STR-2026-COMP01',
            'nama' => 'Ahmad Fawaid',
            'jenis_kelamin' => 'L',
            'asrama' => 'Asrama Al-Falah',
            'kamar' => 'Kamar 07',
            'no_rm' => 'RM-00100',
            'nama_ayah' => 'H. Abdullah',
            'no_hp_wali' => '081234567890',
        ]);

        $this->penyakit = MasterPenyakit::create([
            'nama_penyakit' => 'Faringitis Akut & Vulnus',
            'kode_penyakit' => 'J02.9',
            'status' => 'AKTIF',
        ]);

        $this->tindakanJahit = MasterTindakan::create([
            'nama_tindakan' => 'Jahit Luka / Hecting Sederhana',
            'kategori' => 'TINDAKAN_MEDIS',
            'harga' => 25000.00,
            'status' => 'AKTIF',
        ]);

        $this->tindakanInfus = MasterTindakan::create([
            'nama_tindakan' => 'Pemasangan Infus',
            'kategori' => 'TINDAKAN_MEDIS',
            'harga' => 25000.00,
            'status' => 'AKTIF',
        ]);

        $this->tindakanVisit = MasterTindakan::create([
            'nama_tindakan' => 'Visit Dokter & Observasi Medis',
            'kategori' => 'VISIT_DOKTER',
            'harga' => 20000.00,
            'status' => 'AKTIF',
        ]);

        $this->obatAmox = MasterObat::create([
            'nama_obat' => 'Amoxicillin 500mg Kaplet',
            'kategori' => 'Antibiotik',
            'satuan' => 'Strip',
            'stok' => 50,
            'stok_minimum' => 10,
            'harga_beli' => 8000.00,
            'harga_jual' => 12000.00,
            'status' => 'AKTIF',
        ]);

        $this->obatRL = MasterObat::create([
            'nama_obat' => 'Cairan Infus Ringer Lactate (RL) 500ml',
            'kategori' => 'Cairan Infus',
            'satuan' => 'Kolf',
            'stok' => 40,
            'stok_minimum' => 5,
            'harga_beli' => 12000.00,
            'harga_jual' => 15000.00,
            'status' => 'AKTIF',
        ]);

        $this->obatInfusSet = MasterObat::create([
            'nama_obat' => 'Infus Set Dewasa Makro',
            'kategori' => 'Alat Kesehatan',
            'satuan' => 'Pcs',
            'stok' => 30,
            'stok_minimum' => 5,
            'harga_beli' => 7000.00,
            'harga_jual' => 10000.00,
            'status' => 'AKTIF',
        ]);

        $this->obatAbocath = MasterObat::create([
            'nama_obat' => 'Abocath / Jarum Infus No. 22G',
            'kategori' => 'Alat Kesehatan',
            'satuan' => 'Pcs',
            'stok' => 35,
            'stok_minimum' => 5,
            'harga_beli' => 8000.00,
            'harga_jual' => 11000.00,
            'status' => 'AKTIF',
        ]);
    }

    /**
     * SKENARIO 1: RAWAT JALAN NORMAL DENGAN OBAT & TINDAKAN
     */
    public function test_skenario_1_rawat_jalan_normal_dengan_obat_dan_tindakan(): void
    {
        // 1. Pendaftaran pasien poli rawat jalan (biaya pendaftaran default Rp 3.000 tercatat)
        $regResponse = $this->actingAs($this->fo)->post(route('pendaftaran.store'), [
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Luka robek di lutut kiri dan demam',
        ]);
        $regResponse->assertRedirect();

        $pendaftaran = Pendaftaran::where('id_santri', $this->santri->id_santri)->latest('id_pendaftaran')->first();
        $this->assertNotNull($pendaftaran);
        $this->assertEquals('RAWAT_JALAN', is_object($pendaftaran->jenis_pelayanan) ? $pendaftaran->jenis_pelayanan->value : (string) $pendaftaran->jenis_pelayanan);
        $this->assertEquals('MENUNGGU_PEMERIKSAAN', is_object($pendaftaran->status) ? $pendaftaran->status->value : (string) $pendaftaran->status);

        $pembayaran = $pendaftaran->pembayarans()->first();
        $this->assertNotNull($pembayaran);
        $this->assertEquals(3000.00, (float) $pembayaran->biaya_pendaftaran);

        // Verifikasi cetak tiket antrean (membuka di tab baru target="_blank" dan auto-print)
        $pendaftaranIndex = $this->actingAs($this->fo)->get(route('pendaftaran.index'));
        $pendaftaranIndex->assertSee('target="_blank"', false);
        $pendaftaranIndex->assertSee(route('pendaftaran.cetak', $pendaftaran->id_pendaftaran), false);

        $cetakAntrean = $this->actingAs($this->fo)->get(route('pendaftaran.cetak', $pendaftaran->id_pendaftaran));
        $cetakAntrean->assertStatus(200);
        $cetakAntrean->assertSee('window.print()', false);

        // 2. Dokter melakukan pemeriksaan: input TTV, diagnosa ICD-10, tindakan jahit luka, resep obat, keputusan RAWAT_JALAN
        $examResponse = $this->actingAs($this->dokter)->post(route('pemeriksaan.store'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'keluhan' => 'Luka robek pada lutut kiri, nyeri dan demam',
            'tekanan_darah' => '120/80',
            'nadi' => 84,
            'respirasi' => 20,
            'suhu' => 38.2,
            'id_penyakit' => $this->penyakit->id_penyakit,
            'diagnosa' => 'Vulnus Laceratum Genue Sinistra',
            'id_tindakan' => $this->tindakanJahit->id_tindakan, // Rp 25.000
            'jumlah_tindakan' => 1,
            'keputusan_akhir' => 'RAWAT_JALAN',
            'resep_items' => [
                [
                    'id_obat' => $this->obatAmox->id_obat,
                    'qty' => 10,
                    'aturan_pakai' => '3x1 sesudah makan',
                    'keterangan' => 'Antibiotik jahit luka',
                ],
            ],
        ]);
        $examResponse->assertRedirect();

        $pemeriksaan = $pendaftaran->fresh()->pemeriksaan;
        $this->assertNotNull($pemeriksaan);
        $this->assertEquals('RAWAT_JALAN', $pemeriksaan->keputusan_akhir);
        $this->assertEquals('BELUM_DISERAHKAN', $pemeriksaan->status_obat);

        // 3. Verifikasi antrean apotek terbit berstatus MENUNGGU
        $apotek = Apotek::where('id_pemeriksaan', $pemeriksaan->id_pemeriksaan)->first();
        $this->assertNotNull($apotek);
        $this->assertEquals('MENUNGGU', $apotek->status);
        $this->assertCount(1, $apotek->details);

        // 4. Apoteker serahkan obat: verifikasi stok obat terpotong atomik dan log stok_keluar tercatat
        $stokAwal = $this->obatAmox->stok; // 50
        $dispenseResponse = $this->actingAs($this->apoteker)->post(route('apotek.dispense'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'items' => [
                [
                    'id_obat' => $this->obatAmox->id_obat,
                    'qty' => 10,
                    'aturan_pakai' => '3x1 sesudah makan',
                ],
            ],
            'catatan_apoteker' => 'Obat telah diserahkan dan diedukasi',
        ]);
        $dispenseResponse->assertRedirect();

        $this->assertEquals('SELESAI', $apotek->fresh()->status);
        $this->assertEquals('SUDAH_DISERAHKAN', $pemeriksaan->fresh()->status_obat);
        $this->assertEquals($stokAwal - 10, $this->obatAmox->fresh()->stok); // 40
        $this->assertDatabaseHas('stok_keluar', [
            'id_obat' => $this->obatAmox->id_obat,
            'jumlah' => 10,
        ]);

        // 5. Verifikasi rincian tagihan kasir:
        // Grand Total = Biaya Pendaftaran (3.000) + Tarif Tindakan (25.000) + Tarif Obat Berbayar (12.000)
        $pembayaran->refresh();
        $pembayaran->update(['biaya_lain' => 12000.00]); // Biaya obat berbayar
        app(BillingService::class)->syncBillingDetails($pembayaran);

        $this->assertEquals(3000.00, (float) $pembayaran->fresh()->biaya_pendaftaran);
        $this->assertEquals(25000.00, (float) $pembayaran->fresh()->biaya_tindakan);
        $this->assertEquals(12000.00, (float) $pembayaran->fresh()->biaya_lain);
        $this->assertEquals(40000.00, (float) $pembayaran->fresh()->grand_total);

        // 6. Kasir melakukan pelunasan: status berubah LUNAS dan terbit nomor invoice unik
        $bayarResponse = $this->actingAs($this->fo)->post(route('pembayaran.bayar', $pembayaran->id_pembayaran), [
            'nominal_bayar' => 50000.00,
            'metode_pembayaran' => 'TUNAI',
        ]);
        $bayarResponse->assertRedirect();

        $pembayaran->refresh();
        $this->assertEquals('LUNAS', $pembayaran->status);
        $this->assertNotNull($pembayaran->no_pembayaran);
        $this->assertStringStartsWith('INV-', $pembayaran->no_pembayaran);
        $this->assertNotNull($pembayaran->tanggal_bayar);

        // 7. Verifikasi cetak kuitansi kasir memiliki atribut target="_blank" dan auto-print script
        $kasirShowLunas = $this->actingAs($this->fo)->get(route('pembayaran.show', $pembayaran->id_pembayaran));
        $kasirShowLunas->assertSee('target="_blank"', false);
        $kasirShowLunas->assertSee(route('pembayaran.cetak_nota', $pembayaran->id_pembayaran), false);

        $cetakNota = $this->actingAs($this->fo)->get(route('pembayaran.cetak_nota', $pembayaran->id_pembayaran));
        $cetakNota->assertStatus(200);
        $cetakNota->assertSee('window.print()', false);
    }

    /**
     * SKENARIO 2: RAWAT JALAN DENGAN KEPUTUSAN PULANG (AUTO DRAFT SURAT IZIN)
     */
    public function test_skenario_2_rawat_jalan_dengan_keputusan_pulang_auto_draft_surat_izin(): void
    {
        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-SK2-001',
            'nomor_antrean' => 201,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => PelayananType::RawatJalan,
            'status' => PendaftaranStatus::MenungguPemeriksaan,
            'tanggal_daftar' => Carbon::now('Asia/Jakarta')->toDateString(),
            'jam_daftar' => '08:30:00',
            'petugas' => $this->fo->id_user,
        ]);

        Pembayaran::create([
            'no_pembayaran' => 'PAY-SK2-001',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'biaya_pendaftaran' => 3000.00,
            'biaya_tindakan' => 0.00,
            'grand_total' => 3000.00,
            'total_bayar' => 0.00,
            'status' => 'BELUM_LUNAS',
            'created_by' => $this->fo->id_user,
        ]);

        // Dokter periksa pasien dengan keputusan PULANG (istirahat di rumah)
        $response = $this->actingAs($this->dokter)->post(route('pemeriksaan.store'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'keluhan' => 'Demam naik turun 3 hari disertai lemas dan nyeri otot',
            'tekanan_darah' => '110/70',
            'nadi' => 82,
            'suhu' => 38.7,
            'diagnosa' => 'Febris Akut Susp. Dengue Fever',
            'keputusan_akhir' => 'PULANG',
            'lama_hari' => 3,
            'catatan' => 'Dianjurkan istirahat total dan pemulihan di rumah santri 3 hari.',
        ]);
        $response->assertRedirect();

        // Verifikasi otomatis menerbitkan draft surat izin pulang santri tanpa input ulang
        $surat = Surat::where('id_santri', $this->santri->id_santri)->latest('id_surat')->first();
        $this->assertNotNull($surat);
        $this->assertEquals('PULANG', $surat->jenis_surat);
        $this->assertEquals('DRAFT', $surat->status);
        $this->assertEquals('Febris Akut Susp. Dengue Fever', $surat->diagnosa);
        $this->assertEquals(3, $surat->lama_hari);
        $this->assertEquals($this->santri->id_santri, $surat->id_santri);

        // Dokter menyetujui surat (ACC/Disetujui)
        $approveResp = $this->actingAs($this->dokter)->post(route('surat.approve', $surat->id_surat));
        $approveResp->assertRedirect();

        $this->assertEquals('DISETUJUI', $surat->fresh()->status);

        // Verifikasi tombol cetak surat berstatus siap cetak (target="_blank" dan window.print)
        $showSurat = $this->actingAs($this->dokter)->get(route('surat.show', $surat->id_surat));
        $showSurat->assertSee('target="_blank"', false);
        $showSurat->assertSee(route('surat.cetak', $surat->id_surat), false);

        $cetakSurat = $this->actingAs($this->dokter)->get(route('surat.cetak', $surat->id_surat));
        $cetakSurat->assertStatus(200);
        $cetakSurat->assertSee('window.print()', false);
    }

    /**
     * SKENARIO 3: RAWAT JALAN DENGAN KEPUTUSAN RUJUK (AUTO DRAFT SURAT RUJUKAN)
     */
    public function test_skenario_3_rawat_jalan_dengan_keputusan_rujuk_auto_draft_surat_rujukan(): void
    {
        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-SK3-001',
            'nomor_antrean' => 301,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => PelayananType::RawatJalan,
            'status' => PendaftaranStatus::MenungguPemeriksaan,
            'tanggal_daftar' => Carbon::now('Asia/Jakarta')->toDateString(),
            'jam_daftar' => '09:00:00',
            'petugas' => $this->fo->id_user,
        ]);

        Pembayaran::create([
            'no_pembayaran' => 'PAY-SK3-001',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'biaya_pendaftaran' => 3000.00,
            'biaya_tindakan' => 0.00,
            'grand_total' => 3000.00,
            'total_bayar' => 0.00,
            'status' => 'BELUM_LUNAS',
            'created_by' => $this->fo->id_user,
        ]);

        // Dokter periksa pasien gawat darurat dengan keputusan RUJUK ke RSUD
        $response = $this->actingAs($this->dokter)->post(route('pemeriksaan.store'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'keluhan' => 'Nyeri perut kanan bawah akut, mual muntah, tanda rangsang peritoneal (+)',
            'tekanan_darah' => '100/60',
            'nadi' => 104,
            'suhu' => 39.0,
            'id_penyakit' => $this->penyakit->id_penyakit,
            'diagnosa' => 'Akut Abdomen Susp. Appendisitis Perforasi',
            'keputusan_akhir' => 'RUJUK',
            'tujuan_rujukan' => 'RSUD Smart Pamekasan',
            'catatan' => 'Mohon evaluasi bedah cito dan USG abdomen lanjutan.',
        ]);
        $response->assertRedirect();

        // Verifikasi sistem otomatis membuat draft Surat Rujukan di modul Surat
        $surat = Surat::where('id_santri', $this->santri->id_santri)->latest('id_surat')->first();
        $this->assertNotNull($surat);
        $this->assertEquals('RUJUK', $surat->jenis_surat);
        $this->assertEquals('DRAFT', $surat->status);
        $this->assertEquals('RSUD Smart Pamekasan', $surat->tujuan_rujukan);
        $this->assertEquals('Akut Abdomen Susp. Appendisitis Perforasi', $surat->diagnosa);
        $this->assertStringContainsString('Mohon evaluasi bedah cito', (string) $surat->isi_surat);
    }

    /**
     * SKENARIO 4: ALUR RAWAT INAP LENGKAP & PETA TEMPAT TIDUR
     */
    public function test_skenario_4_alur_rawat_inap_lengkap_dan_peta_tempat_tidur(): void
    {
        // 1. Pendaftaran dengan tujuan RAWAT_INAP
        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-SK4-001',
            'nomor_antrean' => 401,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => PelayananType::RawatInap,
            'status' => PendaftaranStatus::MenungguRawatInap,
            'tanggal_daftar' => Carbon::now('Asia/Jakarta')->toDateString(),
            'jam_daftar' => '07:30:00',
            'petugas' => $this->fo->id_user,
        ]);

        Pembayaran::create([
            'no_pembayaran' => 'PAY-SK4-001',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'biaya_pendaftaran' => 3000.00,
            'biaya_tindakan' => 0.00,
            'grand_total' => 3000.00,
            'total_bayar' => 0.00,
            'status' => 'BELUM_LUNAS',
            'created_by' => $this->fo->id_user,
        ]);

        // 2. Alokasi bangsal: Masuk Kamar Shofa Bed 1
        $admisiResp = $this->actingAs($this->perawat)->post(route('rawat-inap.admisi'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'kamar' => 'Kamar Shofa',
            'tempat_tidur' => 'Bed 1',
            'keluhan_masuk' => 'Observasi demam tifoid hari ke-4 dan dehidrasi',
            'diagnosa_awal' => 'Demam Tifoid',
        ]);
        $admisiResp->assertRedirect();

        $rawatInap = RawatInap::where('id_pendaftaran', $pendaftaran->id_pendaftaran)->first();
        $this->assertNotNull($rawatInap);
        $this->assertEquals('DIRAWAT', $rawatInap->status);
        $this->assertEquals('Kamar Shofa', $rawatInap->kamar);
        $this->assertEquals('Bed 1', $rawatInap->tempat_tidur);

        // Verifikasi alokasi bangsal pada Peta Tempat Tidur (Bed Matrix)
        $matrixResp = $this->actingAs($this->perawat)->get(route('rawat-inap.index'));
        $matrixResp->assertStatus(200);
        $matrixResp->assertSee('Kamar Shofa');
        $matrixResp->assertSee('Bed 1');
        $matrixResp->assertSee('Ahmad Fawaid');
        $matrixResp->assertSee('Terisi');

        // 3. Perawat mencatat 2 kali lembar observasi SOAP/TTV harian beserta tindakan visit tambahan
        // Visit 1:
        $visit1 = $this->actingAs($this->perawat)->post(route('rawat-inap.visit', $rawatInap->id_rawat_inap), [
            'kondisi_pasien' => 'Hari 1: Lemah, mual berkurang, suhu 38.5 C',
            'tekanan_darah' => '110/70',
            'suhu' => 38.5,
            'nadi' => 80,
            'id_tindakan' => $this->tindakanVisit->id_tindakan, // Rp 20.000
            'jumlah_tindakan' => 1,
        ]);
        $visit1->assertRedirect();

        // Visit 2:
        $visit2 = $this->actingAs($this->perawat)->post(route('rawat-inap.visit', $rawatInap->id_rawat_inap), [
            'kondisi_pasien' => 'Hari 2: Demam reda, nafsu makan membaik, suhu 36.8 C',
            'tekanan_darah' => '120/80',
            'suhu' => 36.8,
            'nadi' => 76,
            'id_tindakan' => $this->tindakanVisit->id_tindakan, // Rp 20.000
            'jumlah_tindakan' => 1,
        ]);
        $visit2->assertRedirect();

        $this->assertCount(2, $rawatInap->observasis);

        // Verifikasi tindakan visit otomatis menambahkan item tagihan ke kasir (2 x Rp 20.000 = Rp 40.000)
        $pembayaran = Pembayaran::where('id_pendaftaran', $pendaftaran->id_pendaftaran)->first();
        $this->assertEquals(40000.00, (float) $pembayaran->fresh()->biaya_tindakan);

        // 4. Checkout pasien sembuh/pulang
        $checkoutResp = $this->actingAs($this->perawat)->post(route('rawat-inap.checkout', $rawatInap->id_rawat_inap), [
            'hasil_akhir' => 'PULANG',
            'catatan_keluar' => 'Kondisi telah stabil dan bebas demam selama 24 jam.',
        ]);
        $checkoutResp->assertRedirect();

        // Verifikasi tempat tidur kembali Kosong / Siap Huni
        $rawatInap->refresh();
        $this->assertEquals('SELESAI', $rawatInap->status);

        $matrixAfterCheckout = $this->actingAs($this->perawat)->get(route('rawat-inap.index'));
        $matrixAfterCheckout->assertSee('Tersedia');

        // Verifikasi sistem otomatis menerbitkan draft surat izin pulang santri
        $suratCheckout = Surat::where('id_rawat_inap', $rawatInap->id_rawat_inap)->first();
        $this->assertNotNull($suratCheckout);
        $this->assertEquals('PULANG', $suratCheckout->jenis_surat);
        $this->assertEquals('DRAFT', $suratCheckout->status);

        // Verifikasi kalkulasi Kasir mencakup biaya pendaftaran, kamar inap, dan visit
        $pembayaran->refresh();
        $this->assertEquals(3000.00, (float) $pembayaran->biaya_pendaftaran);
        $this->assertEquals(40000.00, (float) $pembayaran->biaya_tindakan);
        $this->assertEquals(20000.00, (float) $pembayaran->biaya_rawat_inap);
        $this->assertEquals(10000.00, (float) $pembayaran->biaya_surat);
        $this->assertEquals(73000.00, (float) $pembayaran->grand_total);
    }

    /**
     * SKENARIO 5: SKENARIO TINDAKAN INFUS
     */
    public function test_skenario_5_skenario_tindakan_infus(): void
    {
        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-SK5-001',
            'nomor_antrean' => 501,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => PelayananType::RawatJalan,
            'status' => PendaftaranStatus::MenungguPemeriksaan,
            'tanggal_daftar' => Carbon::now('Asia/Jakarta')->toDateString(),
            'jam_daftar' => '10:00:00',
            'petugas' => $this->fo->id_user,
        ]);

        Pembayaran::create([
            'no_pembayaran' => 'PAY-SK5-001',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'biaya_pendaftaran' => 3000.00,
            'biaya_tindakan' => 0.00,
            'grand_total' => 3000.00,
            'total_bayar' => 0.00,
            'status' => 'BELUM_LUNAS',
            'created_by' => $this->fo->id_user,
        ]);

        // 1. Dokter memilih tindakan "Pemasangan Infus" dan meresepkan RL, Abocath, Infus Set
        $stokRLAwal = $this->obatRL->stok; // 40
        $stokAbocathAwal = $this->obatAbocath->stok; // 35
        $stokSetAwal = $this->obatInfusSet->stok; // 30

        $examResp = $this->actingAs($this->dokter)->post(route('pemeriksaan.store'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'keluhan' => 'Diare cair > 5 kali dan muntah, tanda dehidrasi sedang',
            'tekanan_darah' => '95/60',
            'nadi' => 100,
            'suhu' => 38.0,
            'id_penyakit' => $this->penyakit->id_penyakit,
            'diagnosa' => 'Gastroenteritis Akut Dehidrasi Sedang',
            'id_tindakan' => $this->tindakanInfus->id_tindakan, // Jasa pasang infus Rp 25.000
            'jumlah_tindakan' => 1,
            'keputusan_akhir' => 'RAWAT_INAP',
            'kamar_rawat' => 'Kamar Shofa',
            'bed_rawat' => 'Bed 2',
            'resep_items' => [
                ['id_obat' => $this->obatRL->id_obat, 'qty' => 2, 'aturan_pakai' => '20 tpm makro', 'keterangan' => 'Rehidrasi'],
                ['id_obat' => $this->obatInfusSet->id_obat, 'qty' => 1, 'aturan_pakai' => '1 set', 'keterangan' => 'Pemasangan awal'],
                ['id_obat' => $this->obatAbocath->id_obat, 'qty' => 1, 'aturan_pakai' => '1 pcs', 'keterangan' => 'Jarum no 22G'],
            ],
        ]);
        $examResp->assertRedirect();

        // Verifikasi jasa pasang infus masuk ke tagihan kasir (Rp 25.000)
        $pembayaran = Pembayaran::where('id_pendaftaran', $pendaftaran->id_pendaftaran)->first();
        $this->assertEquals(25000.00, (float) $pembayaran->biaya_tindakan);

        // Verifikasi alkes & obat infus masuk antrean apotek
        $apotek = Apotek::where('id_pemeriksaan', $pendaftaran->fresh()->pemeriksaan->id_pemeriksaan)->first();
        $this->assertNotNull($apotek);
        $this->assertEquals('MENUNGGU', $apotek->status);
        $this->assertCount(3, $apotek->details);

        // Apoteker serahkan item resep infus dan memotong stok fisik
        $dispense = $this->actingAs($this->apoteker)->post(route('apotek.dispense'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'items' => [
                ['id_obat' => $this->obatRL->id_obat, 'qty' => 2, 'aturan_pakai' => '20 tpm'],
                ['id_obat' => $this->obatInfusSet->id_obat, 'qty' => 1, 'aturan_pakai' => '1 set'],
                ['id_obat' => $this->obatAbocath->id_obat, 'qty' => 1, 'aturan_pakai' => '1 pcs'],
            ],
        ]);
        $dispense->assertRedirect();

        $this->assertEquals($stokRLAwal - 2, $this->obatRL->fresh()->stok);
        $this->assertEquals($stokSetAwal - 1, $this->obatInfusSet->fresh()->stok);
        $this->assertEquals($stokAbocathAwal - 1, $this->obatAbocath->fresh()->stok);

        // Verifikasi status rawat inap aktif untuk pemantauan observasi botol infus
        $rawatInap = RawatInap::where('id_pendaftaran', $pendaftaran->id_pendaftaran)->first();
        $this->assertNotNull($rawatInap);
        $this->assertEquals('DIRAWAT', $rawatInap->status);
        $this->assertEquals('Kamar Shofa', $rawatInap->kamar);
        $this->assertEquals('Bed 2', $rawatInap->tempat_tidur);
    }

    /**
     * SKENARIO 6: VALIDASI KEAMANAN RBAC DOKTER
     */
    public function test_skenario_6_validasi_keamanan_rbac_dokter(): void
    {
        $pembayaran = Pembayaran::create([
            'no_pembayaran' => 'PAY-SK6-001',
            'id_pendaftaran' => Pendaftaran::create([
                'no_pendaftaran' => 'REG-SK6-001',
                'nomor_antrean' => 601,
                'id_santri' => $this->santri->id_santri,
                'jenis_pelayanan' => PelayananType::RawatJalan,
                'status' => PendaftaranStatus::MenungguPembayaran,
                'tanggal_daftar' => Carbon::now('Asia/Jakarta')->toDateString(),
                'jam_daftar' => '11:00:00',
                'petugas' => $this->fo->id_user,
            ])->id_pendaftaran,
            'biaya_pendaftaran' => 3000.00,
            'biaya_tindakan' => 20000.00,
            'grand_total' => 23000.00,
            'total_bayar' => 0.00,
            'status' => 'BELUM_LUNAS',
            'created_by' => $this->fo->id_user,
        ]);

        // 1. Coba akses GET /kasir -> 403 Forbidden
        $respKasir = $this->actingAs($this->dokter)->get('/kasir');
        $respKasir->assertStatus(403);

        // 2. Coba akses GET /kasir/antrean -> 403 Forbidden
        $respKasirAntrean = $this->actingAs($this->dokter)->get('/kasir/antrean');
        $respKasirAntrean->assertStatus(403);

        // 3. Coba akses GET /pembayaran -> 403 Forbidden
        $respPembayaran = $this->actingAs($this->dokter)->get('/pembayaran');
        $respPembayaran->assertStatus(403);

        // 4. Coba akses GET /pembayaran/{id} -> 403 Forbidden
        $respPembayaranShow = $this->actingAs($this->dokter)->get(route('pembayaran.show', $pembayaran->id_pembayaran));
        $respPembayaranShow->assertStatus(403);

        // 5. Coba request POST pembayaran/pelunasan tagihan kasir menggunakan akun Dokter -> 403 Forbidden
        $respPayDokter = $this->actingAs($this->dokter)->post(route('pembayaran.bayar', $pembayaran->id_pembayaran), [
            'nominal_bayar' => 30000.00,
            'metode_pembayaran' => 'TUNAI',
        ]);
        $respPayDokter->assertStatus(403);

        $respKasirBayar = $this->actingAs($this->dokter)->post('/kasir/bayar', [
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'nominal_bayar' => 30000.00,
            'metode_pembayaran' => 'TUNAI',
        ]);
        $respKasirBayar->assertStatus(403);
    }

    /**
     * SKENARIO 7: FITUR KOREKSI / EDIT DATA
     */
    public function test_skenario_7_fitur_koreksi_atau_edit_data(): void
    {
        // 1. Uji edit data pendaftaran (ubah keluhan awal) sebelum pasien diperiksa dokter -> Sukses
        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-SK7-001',
            'nomor_antrean' => 701,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => PelayananType::RawatJalan,
            'keluhan_awal' => 'Batuk berdahak',
            'status' => PendaftaranStatus::MenungguPemeriksaan,
            'tanggal_daftar' => Carbon::now('Asia/Jakarta')->toDateString(),
            'jam_daftar' => '12:00:00',
            'petugas' => $this->fo->id_user,
        ]);

        $updateRegResp = $this->actingAs($this->fo)->put(route('pendaftaran.update', $pendaftaran->id_pendaftaran), [
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Batuk pilek dan radang tenggorokan hebat sejak 3 hari',
        ]);
        $updateRegResp->assertRedirect();
        $this->assertEquals('Batuk pilek dan radang tenggorokan hebat sejak 3 hari', $pendaftaran->fresh()->keluhan_awal);

        // 2. Buat pemeriksaan pasien (status pendaftaran menjadi SELESAI_PEMERIKSAAN)
        $pembayaran = Pembayaran::create([
            'no_pembayaran' => 'PAY-SK7-001',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'biaya_pendaftaran' => 3000.00,
            'biaya_tindakan' => 0.00,
            'grand_total' => 3000.00,
            'total_bayar' => 0.00,
            'status' => 'BELUM_LUNAS',
            'created_by' => $this->fo->id_user,
        ]);

        $pemeriksaan = Pemeriksaan::create([
            'no_pemeriksaan' => 'PER-SK7-001',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'diperiksa_oleh' => $this->dokter->id_user,
            'tanggal_pemeriksaan' => Carbon::now('Asia/Jakarta'),
            'keluhan' => $pendaftaran->keluhan_awal,
            'diagnosa' => 'Faringitis Akut',
            'keputusan_akhir' => 'RAWAT_JALAN',
            'status_obat' => 'BELUM_DISERAHKAN',
            'status' => 'SELESAI',
            'created_by' => $this->dokter->id_user,
        ]);
        $pendaftaran->update(['status' => PendaftaranStatus::SelesaiPemeriksaan->value]);

        // Coba edit pendaftaran saat status sudah SELESAI_PEMERIKSAAN -> Ditolak / Divalidasi
        $rejectedRegResp = $this->actingAs($this->fo)->putJson(route('pendaftaran.update', $pendaftaran->id_pendaftaran), [
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Coba ubah keluhan setelah diperiksa',
        ]);
        $rejectedRegResp->assertStatus(422);

        // 3. Uji koreksi data pemeriksaan sebelum kasir melunasi tagihan -> Sukses sinkronisasi ulang tagihan kasir
        $editExamResp = $this->actingAs($this->dokter)->put(route('pemeriksaan.update', $pemeriksaan->id_pemeriksaan), [
            'keluhan' => 'Koreksi: Faringitis dengan demam tinggi',
            'diagnosa' => 'Tonsilofaringitis Akut Eksudativa',
            'id_tindakan' => $this->tindakanJahit->id_tindakan, // Tambah tindakan Rp 25.000
            'jumlah_tindakan' => 1,
            'keputusan_akhir' => 'RAWAT_JALAN',
            'resep_items' => [
                ['id_obat' => $this->obatAmox->id_obat, 'qty' => 10, 'aturan_pakai' => '3x1'],
            ],
        ]);
        $editExamResp->assertRedirect();

        $this->assertEquals('Tonsilofaringitis Akut Eksudativa', $pemeriksaan->fresh()->diagnosa);
        $this->assertEquals(25000.00, (float) $pembayaran->fresh()->biaya_tindakan);
        $this->assertEquals(28000.00, (float) $pembayaran->fresh()->grand_total);

        // 4. Uji koreksi surat medis saat status masih DRAFT -> Sukses
        $surat = Surat::create([
            'no_surat' => 'SKP-SK7-001',
            'asal_data' => 'MANUAL',
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'status' => 'DRAFT',
            'diagnosa' => 'Tonsilitis',
            'lama_hari' => 2,
            'tanggal_surat' => Carbon::now('Asia/Jakarta')->toDateString(),
            'tanggal_mulai' => Carbon::now('Asia/Jakarta')->toDateString(),
            'tanggal_selesai' => Carbon::now('Asia/Jakarta')->addDays(2)->toDateString(),
            'dibuat_oleh' => $this->dokter->id_user,
            'created_by' => $this->dokter->id_user,
        ]);

        $editSuratResp = $this->actingAs($this->dokter)->put(route('surat.update', $surat->id_surat), [
            'jenis_surat' => 'PULANG',
            'diagnosa' => 'Tonsilitis Akut - Anjuran Bedrest Total 4 Hari',
            'lama_hari' => 4,
            'tanggal_mulai' => Carbon::now('Asia/Jakarta')->toDateString(),
            'tanggal_selesai' => Carbon::now('Asia/Jakarta')->addDays(3)->toDateString(),
            'tujuan' => 'Rumah Orang Tua di Bangkalan',
        ]);
        $editSuratResp->assertRedirect();
        $this->assertEquals('Tonsilitis Akut - Anjuran Bedrest Total 4 Hari', $surat->fresh()->diagnosa);
        $this->assertEquals(4, $surat->fresh()->lama_hari);
    }

    /**
     * SKENARIO 8: EDGE CASES & PENANGANAN KEGAGALAN (FAILURES)
     */
    public function test_skenario_8_edge_cases_dan_penanganan_kegagalan(): void
    {
        // 1. Stok Obat Habis / Defisit: Apotek mencoba menyerahkan resep dengan jumlah obat melebihi stok yang tersedia
        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-SK8-001',
            'nomor_antrean' => 801,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => PelayananType::RawatJalan,
            'status' => PendaftaranStatus::SelesaiPemeriksaan,
            'tanggal_daftar' => Carbon::now('Asia/Jakarta')->toDateString(),
            'jam_daftar' => '13:00:00',
            'petugas' => $this->fo->id_user,
        ]);

        $pembayaran = Pembayaran::create([
            'no_pembayaran' => 'PAY-SK8-001',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'biaya_pendaftaran' => 3000.00,
            'biaya_tindakan' => 0.00,
            'grand_total' => 3000.00,
            'total_bayar' => 0.00,
            'status' => 'BELUM_LUNAS',
            'created_by' => $this->fo->id_user,
        ]);

        $pemeriksaan = Pemeriksaan::create([
            'no_pemeriksaan' => 'PER-SK8-001',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'diperiksa_oleh' => $this->dokter->id_user,
            'tanggal_pemeriksaan' => Carbon::now('Asia/Jakarta'),
            'keluhan' => 'Demam dan infeksi',
            'status_obat' => 'BELUM_DISERAHKAN',
            'status' => 'SELESAI',
            'created_by' => $this->dokter->id_user,
        ]);

        $apotek = Apotek::create([
            'no_apotek' => 'APT-SK8-001',
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'id_pemeriksaan' => $pemeriksaan->id_pemeriksaan,
            'id_santri' => $this->santri->id_santri,
            'tanggal_penyerahan' => Carbon::now('Asia/Jakarta'),
            'status' => 'MENUNGGU',
            'diserahkan_oleh' => $this->apoteker->id_user,
            'created_by' => $this->dokter->id_user,
        ]);

        $stokTersedia = $this->obatAmox->stok; // 50
        $dispenseDefisitResp = $this->actingAs($this->apoteker)->postJson(route('apotek.dispense'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'items' => [
                [
                    'id_obat' => $this->obatAmox->id_obat,
                    'qty' => 100, // Melebihi stok yang ada (50)
                ],
            ],
        ]);
        $dispenseDefisitResp->assertStatus(422);
        $dispenseDefisitResp->assertJson(['error_code' => 'INSUFFICIENT_STOCK']);

        // Verifikasi transaksi dibatalkan (rollback) & stok tidak terpotong menjadi minus
        $this->assertEquals($stokTersedia, $this->obatAmox->fresh()->stok);
        $this->assertEquals('MENUNGGU', $apotek->fresh()->status);

        // 2. Tolak Admisi Liar: Mencoba membuat data rawat inap langsung tanpa relasi ID pendaftaran yang valid
        $admisiLiarResp = $this->actingAs($this->perawat)->postJson(route('rawat-inap.admisi'), [
            'id_pendaftaran' => 999999, // ID tidak ada di tabel pendaftaran
            'kamar' => 'Kamar Shofa',
            'tempat_tidur' => 'Bed 1',
        ]);
        $admisiLiarResp->assertStatus(422);
        $this->assertDatabaseMissing('rawat_inap', [
            'id_pendaftaran' => 999999,
        ]);

        // 3. Pencegahan Double Checkout: Mencoba checkout pada pasien rawat inap yang sudah berstatus SELESAI
        $rawatInap = RawatInap::create([
            'no_rawat_inap' => 'RI-SK8-001',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'asal' => 'PENDAFTARAN',
            'tanggal_masuk' => Carbon::now('Asia/Jakarta')->subDays(2),
            'kamar' => 'Kamar Shofa',
            'tempat_tidur' => 'Bed 3',
            'status' => 'DIRAWAT',
            'penanggung_jawab' => $this->perawat->id_user,
            'created_by' => $this->perawat->id_user,
        ]);

        // Checkout pertama (sukses)
        $checkout1 = $this->actingAs($this->perawat)->post(route('rawat-inap.checkout', $rawatInap->id_rawat_inap), [
            'hasil_akhir' => 'SEMBUH',
        ]);
        $checkout1->assertRedirect();
        $this->assertEquals('SELESAI', $rawatInap->fresh()->status);

        // Checkout kedua pada pasien yang sama -> Ditolak
        $checkout2 = $this->actingAs($this->perawat)->postJson(route('rawat-inap.checkout', $rawatInap->id_rawat_inap), [
            'hasil_akhir' => 'SEMBUH',
        ]);
        $checkout2->assertStatus(422);

        // 4. Pencegahan Double Payment: Mencoba bayar ulang tagihan kasir yang sudah LUNAS
        // Pelunasan pertama (sukses)
        $pay1 = $this->actingAs($this->fo)->post(route('pembayaran.bayar', $pembayaran->id_pembayaran), [
            'nominal_bayar' => 100000.00,
            'metode_pembayaran' => 'TUNAI',
        ]);
        $pay1->assertRedirect();
        $this->assertEquals('LUNAS', $pembayaran->fresh()->status);

        // Pelunasan kedua pada tagihan yang sama -> Ditolak
        $pay2 = $this->actingAs($this->fo)->postJson(route('pembayaran.bayar', $pembayaran->id_pembayaran), [
            'nominal_bayar' => 100000.00,
            'metode_pembayaran' => 'TUNAI',
        ]);
        $pay2->assertStatus(422);
    }
}
