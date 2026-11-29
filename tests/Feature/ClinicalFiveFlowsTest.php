<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PelayananType;
use App\Enums\PembayaranStatus;
use App\Enums\PendaftaranStatus;
use App\Enums\SantriGender;
use App\Enums\SantriStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Apotek;
use App\Models\MasterKamar;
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
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClinicalFiveFlowsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $dokter;
    protected User $fo;
    protected User $perawat;
    protected User $apoteker;

    protected Santri $santri1;
    protected Santri $santri2;
    protected Santri $santri3;

    protected MasterPenyakit $penyakitDemam;
    protected MasterPenyakit $penyakitGastritis;
    protected MasterTindakan $tindakanKonsultasi;
    protected MasterTindakan $tindakanInfus;
    protected MasterTindakan $tindakanVisit;

    protected MasterObat $obatParacetamol;
    protected MasterObat $obatAmoxicillin;
    protected MasterObat $obatCairanRL;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create([
            'nama_klinik' => 'POSKESTREN SANTRISEHAT UMMUL QURO',
            'alamat' => 'Jl. Pesantren No. 99 Pamekasan',
            'no_telepon' => '081234567890',
            'biaya_pendaftaran' => 5000.00,
            'biaya_surat' => 10000.00,
            'biaya_kamar_per_hari' => 50000.00,
        ]);

        $this->admin = User::create([
            'username' => 'admin_five',
            'nama_lengkap' => 'Administrator Utama',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $this->dokter = User::create([
            'username' => 'dokter_five',
            'nama_lengkap' => 'dr. Zaidan Akbar',
            'password' => Hash::make('password123'),
            'role' => UserRole::Dokter,
            'status' => UserStatus::Aktif,
        ]);

        $this->fo = User::create([
            'username' => 'fo_five',
            'nama_lengkap' => 'Petugas Front Office',
            'password' => Hash::make('password123'),
            'role' => UserRole::Fo,
            'status' => UserStatus::Aktif,
        ]);

        $this->perawat = User::create([
            'username' => 'perawat_five',
            'nama_lengkap' => 'Perawat Siti',
            'password' => Hash::make('password123'),
            'role' => UserRole::Perawat,
            'status' => UserStatus::Aktif,
        ]);

        $this->apoteker = User::create([
            'username' => 'apoteker_five',
            'nama_lengkap' => 'Apoteker Nurul',
            'password' => Hash::make('password123'),
            'role' => UserRole::Apoteker,
            'status' => UserStatus::Aktif,
        ]);

        $this->santri1 = Santri::create([
            'id_santri' => 'STR-2026-001',
            'nama' => 'Muhammad Bilal',
            'jenis_kelamin' => SantriGender::L,
            'status' => SantriStatus::Aktif,
            'asrama' => 'Asrama Al-Ikhlas',
            'kamar' => 'Kamar 10',
            'no_rm' => 'RM-10001',
        ]);

        $this->santri2 = Santri::create([
            'id_santri' => 'STR-2026-002',
            'nama' => 'Fathur Rahman',
            'jenis_kelamin' => SantriGender::L,
            'status' => SantriStatus::Aktif,
            'asrama' => 'Asrama Al-Furqon',
            'kamar' => 'Kamar 02',
            'no_rm' => 'RM-10002',
        ]);

        $this->santri3 = Santri::create([
            'id_santri' => 'STR-2026-003',
            'nama' => 'Aisyah Humaira',
            'jenis_kelamin' => SantriGender::P,
            'status' => SantriStatus::Aktif,
            'asrama' => 'Asrama Khadijah',
            'kamar' => 'Kamar 05',
            'no_rm' => 'RM-10003',
        ]);

        $this->penyakitDemam = MasterPenyakit::create([
            'kode_penyakit' => 'A01.0',
            'nama_penyakit' => 'Demam Tifoid',
            'kategori' => 'Infeksi',
            'status' => 'AKTIF',
        ]);

        $this->penyakitGastritis = MasterPenyakit::create([
            'kode_penyakit' => 'K29.7',
            'nama_penyakit' => 'Gastritis Akut',
            'kategori' => 'Pencernaan',
            'status' => 'AKTIF',
        ]);

        $this->tindakanKonsultasi = MasterTindakan::create([
            'nama_tindakan' => 'Konsultasi Dokter & Pemeriksaan Fisik',
            'harga' => 15000.00,
            'status' => 'AKTIF',
        ]);

        $this->tindakanInfus = MasterTindakan::create([
            'nama_tindakan' => 'Pemasangan Infus & Cairan',
            'harga' => 25000.00,
            'status' => 'AKTIF',
        ]);

        $this->tindakanVisit = MasterTindakan::create([
            'nama_tindakan' => 'Visit Dokter Rawat Inap',
            'harga' => 20000.00,
            'status' => 'AKTIF',
        ]);

        $this->obatParacetamol = MasterObat::create([
            'nama_obat' => 'Paracetamol 500mg',
            'satuan' => 'Tablet',
            'stok' => 100,
            'stok_minimum' => 10,
            'status' => 'AKTIF',
        ]);

        $this->obatAmoxicillin = MasterObat::create([
            'nama_obat' => 'Amoxicillin 500mg',
            'satuan' => 'Kapsul',
            'stok' => 50,
            'stok_minimum' => 5,
            'status' => 'AKTIF',
        ]);

        $this->obatCairanRL = MasterObat::create([
            'nama_obat' => 'Ringer Lactate (RL) 500ml',
            'satuan' => 'Kolf',
            'stok' => 40,
            'stok_minimum' => 5,
            'status' => 'AKTIF',
        ]);

        MasterKamar::firstOrCreate(
            ['nama_kamar' => 'Kamar Shofa'],
            ['kapasitas_bed' => 3, 'status' => 'AKTIF']
        );
    }

    /**
     * Flow 1: Pendaftaran Poli -> Dokter Input Tindakan & Resep -> Apotek Dispense (Stok Berkurang) -> Kasir Bayar Tunai (Status Pendaftaran SELESAI, Pembayaran LUNAS).
     */
    public function test_flow_1_standard_outpatient(): void
    {
        // 1. Pendaftaran Poli Rawat Jalan
        $respDaftar = $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri1->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Demam tinggi dan pusing sejak kemarin',
        ]);
        $respDaftar->assertRedirect();

        $pendaftaran = Pendaftaran::where('id_santri', $this->santri1->id_santri)->latest('id_pendaftaran')->firstOrFail();
        $this->assertEquals(PendaftaranStatus::MenungguPemeriksaan->value, $pendaftaran->status);
        $this->assertEquals('A-001', $pendaftaran->nomor_antrean);

        // 2. Dokter Input Pemeriksaan, Tindakan & Resep Obat
        $respPeriksa = $this->actingAs($this->dokter)->post(route('pemeriksaan.store'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'keluhan' => 'Pasien mengeluh demam tinggi disertai sakit kepala',
            'tekanan_darah' => '120/80',
            'nadi' => 84,
            'respirasi' => 20,
            'suhu' => 38.6,
            'id_penyakit' => $this->penyakitDemam->id_penyakit,
            'diagnosa' => 'Demam Tifoid Akut',
            'id_tindakan' => $this->tindakanKonsultasi->id_tindakan,
            'jumlah_tindakan' => 1,
            'keputusan_akhir' => 'RAWAT_JALAN',
            'resep_items' => [
                [
                    'id_obat' => $this->obatParacetamol->id_obat,
                    'qty' => 10,
                    'aturan_pakai' => '3x1 tablet sesudah makan',
                ],
            ],
        ]);
        $respPeriksa->assertRedirect();

        $pemeriksaan = Pemeriksaan::where('id_pendaftaran', $pendaftaran->id_pendaftaran)->firstOrFail();
        $this->assertEquals('SELESAI', $pemeriksaan->status);
        $this->assertEquals(PendaftaranStatus::SelesaiPemeriksaan->value, $pendaftaran->fresh()->status);

        // Tiket Apotek terbit otomatis dalam antrean MENUNGGU
        $tiketApotek = Apotek::where('id_pemeriksaan', $pemeriksaan->id_pemeriksaan)->firstOrFail();
        $this->assertEquals('MENUNGGU', $tiketApotek->status);

        // 3. Apotek Dispense Resep (Stok Obat Berkurang & Kartu Stok Keluar Terbit)
        $stokAwal = $this->obatParacetamol->fresh()->stok;
        $respDispense = $this->actingAs($this->apoteker)->post(route('apotek.dispense'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'items' => [
                [
                    'id_obat' => $this->obatParacetamol->id_obat,
                    'qty' => 10,
                    'aturan_pakai' => '3x1 tablet sesudah makan',
                    'keterangan' => 'Penyerahan resep poli',
                ],
            ],
            'catatan_apoteker' => 'Obat telah diserahkan dan diedukasi.',
        ]);
        $respDispense->assertRedirect();

        $this->assertEquals($stokAwal - 10, $this->obatParacetamol->fresh()->stok);
        $this->assertDatabaseHas('apotek', [
            'id_pemeriksaan' => $pemeriksaan->id_pemeriksaan,
            'status' => 'SELESAI',
        ]);
        $this->assertDatabaseHas('stok_keluar', [
            'id_obat' => $this->obatParacetamol->id_obat,
            'jumlah' => 10,
        ]);

        // 4. Kasir Bayar Tunai (Status Pendaftaran SELESAI, Pembayaran LUNAS)
        $pembayaran = Pembayaran::where('id_pendaftaran', $pendaftaran->id_pendaftaran)->firstOrFail();
        $respBayar = $this->actingAs($this->fo)->post(route('pembayaran.bayar', $pembayaran->id_pembayaran), [
            'metode_pembayaran' => 'TUNAI',
            'total_bayar' => 50000.00,
        ]);
        $respBayar->assertRedirect();

        $pembayaran->refresh();
        $this->assertEquals(PembayaranStatus::Lunas->value, $pembayaran->status);
        $this->assertEquals(PendaftaranStatus::Selesai->value, $pendaftaran->fresh()->status);
    }

    /**
     * Flow 2: Pendaftaran Poli -> Dokter Alihkan ke RAWAT_INAP -> Peta Bangsal Terisi & Bed Terkunci -> Resep Awal Apotek Terlayani.
     */
    public function test_flow_2_outpatient_to_inpatient_redirection(): void
    {
        // 1. Pendaftaran Poli
        $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri2->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Nyeri ulu hati hebat disertai muntah-muntah',
        ]);
        $pendaftaran = Pendaftaran::where('id_santri', $this->santri2->id_santri)->latest('id_pendaftaran')->firstOrFail();

        // 2. Dokter Periksa & Memutuskan RAWAT_INAP (Kamar Shofa Bed 1)
        $respPeriksa = $this->actingAs($this->dokter)->post(route('pemeriksaan.store'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'keluhan' => 'Pasien dehidrasi sedang dengan gastritis akut',
            'tekanan_darah' => '90/60',
            'nadi' => 96,
            'respirasi' => 24,
            'suhu' => 37.8,
            'id_penyakit' => $this->penyakitGastritis->id_penyakit,
            'diagnosa' => 'Gastritis Akut Dehidrasi Sedang',
            'id_tindakan' => $this->tindakanInfus->id_tindakan,
            'jumlah_tindakan' => 1,
            'keputusan_akhir' => 'RAWAT_INAP',
            'kamar_rawat' => 'Kamar Shofa',
            'bed_rawat' => 'Bed 1',
            'resep_items' => [
                [
                    'id_obat' => $this->obatCairanRL->id_obat,
                    'qty' => 2,
                    'aturan_pakai' => 'Infus 20 tpm',
                ],
            ],
        ]);
        $respPeriksa->assertRedirect();

        // 3. Peta Bangsal Terisi & Bed Terkunci
        $rawatInap = RawatInap::where('id_pendaftaran', $pendaftaran->id_pendaftaran)->firstOrFail();
        $this->assertEquals('DIRAWAT', $rawatInap->status);
        $this->assertEquals('Kamar Shofa', $rawatInap->kamar);
        $this->assertEquals('Bed 1', $rawatInap->tempat_tidur);

        // Verifikasi pendaftaran berstatus DIRAWAT
        $this->assertEquals(PendaftaranStatus::Dirawat->value, $pendaftaran->fresh()->status);

        // 4. Resep Awal Apotek Terlayani
        $stokAwalRL = $this->obatCairanRL->fresh()->stok;
        $this->actingAs($this->apoteker)->post(route('apotek.dispense'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'items' => [
                [
                    'id_obat' => $this->obatCairanRL->id_obat,
                    'qty' => 2,
                    'aturan_pakai' => 'Infus 20 tpm',
                    'keterangan' => 'Cairan infus rawat inap awal',
                ],
            ],
            'catatan_apoteker' => 'Infus diserahkan ke perawat bangsal.',
        ]);

        $this->assertEquals($stokAwalRL - 2, $this->obatCairanRL->fresh()->stok);
        // Karena pasien sedang dirawat, pendaftaran tetap berstatus DIRAWAT
        $this->assertEquals(PendaftaranStatus::Dirawat->value, $pendaftaran->fresh()->status);
    }

    /**
     * Flow 3: Pendaftaran Poli -> Dokter Putuskan PULANG / RUJUK -> Verifikasi terbit otomatis record di modul Surat DRAFT -> Approval Surat -> Cetak.
     */
    public function test_flow_3_outpatient_discharge_referral_with_auto_letter(): void
    {
        // 1. Pendaftaran
        $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri3->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Suspek fraktur tangan kanan butuh rujukan RSUD',
        ]);
        $pendaftaran = Pendaftaran::where('id_santri', $this->santri3->id_santri)->latest('id_pendaftaran')->firstOrFail();

        // 2. Dokter memutuskan RUJUK
        $this->actingAs($this->dokter)->post(route('pemeriksaan.store'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'keluhan' => 'Trauma pergelangan tangan kanan setelah olahraga',
            'tekanan_darah' => '110/70',
            'nadi' => 80,
            'respirasi' => 18,
            'suhu' => 36.8,
            'id_penyakit' => $this->penyakitDemam->id_penyakit,
            'diagnosa' => 'Suspek Fraktur Distal Radius Dextra',
            'keputusan_akhir' => 'RUJUK',
            'tujuan_rujukan' => 'RSUD Mohammad Noer Pamekasan',
            'catatan' => 'Rujuk segera ke Sp.OT RSUD Mohammad Noer Pamekasan untuk penanganan definitif',
        ]);

        // 3. Verifikasi Otomatis Terbit Record di Modul Surat dengan status DRAFT
        $surat = Surat::where('id_santri', $this->santri3->id_santri)->latest('id_surat')->firstOrFail();
        $this->assertEquals('RUJUK', $surat->jenis_surat);
        $this->assertEquals('DRAFT', $surat->status);
        $this->assertNotEmpty($surat->no_surat);

        // 4. Approval Surat oleh Dokter / Admin
        $respApprove = $this->actingAs($this->dokter)->post(route('surat.approve', $surat->id_surat));
        $respApprove->assertRedirect();
        $this->assertEquals('DISETUJUI', $surat->fresh()->status);

        // 5. Cetak Surat Resmi (A5 layout)
        $respCetak = $this->actingAs($this->dokter)->get(route('surat.cetak', $surat->id_surat));
        $respCetak->assertOk();
        $respCetak->assertSee('SURAT RUJUKAN');
        $respCetak->assertSee($this->santri3->nama);
    }

    /**
     * Flow 4: Rawat Inap Berjalan -> Input Visit Harian / Terapi Infus (Potong Stok Apotek) -> Checkout SEMBUH -> Apotek Dispense -> Kasir Pelunasan.
     */
    public function test_flow_4_inpatient_recovery_visit_and_discharge_sembuh(): void
    {
        // Setup pasien sudah dirawat di bangsal
        $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri1->id_santri,
            'jenis_pelayanan' => 'RAWAT_INAP',
            'keluhan_awal' => 'Opname tifoid',
        ]);
        $pendaftaran = Pendaftaran::where('id_santri', $this->santri1->id_santri)->latest('id_pendaftaran')->firstOrFail();

        $this->actingAs($this->perawat)->post(route('rawat-inap.admisi'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'kamar' => 'Kamar Shofa',
            'tempat_tidur' => 'Bed 2',
            'keluhan_masuk' => 'Demam Tifoid hari ke-4',
            'diagnosa_awal' => 'Demam Tifoid',
        ]);
        $rawatInap = RawatInap::where('id_pendaftaran', $pendaftaran->id_pendaftaran)->firstOrFail();

        // 1. Visit Harian Dokter / Perawat dengan terapi infus & potong stok langsung
        $stokAwalRL = $this->obatCairanRL->fresh()->stok;
        $respVisit = $this->actingAs($this->dokter)->post(route('rawat-inap.visit', $rawatInap->id_rawat_inap), [
            'kondisi_pasien' => 'Pasien tampak membaik, demam turun',
            'suhu' => 37.1,
            'tekanan_darah' => '110/70',
            'nadi' => 78,
            'respirasi' => 20,
            'id_tindakan' => $this->tindakanVisit->id_tindakan,
            'jumlah_tindakan' => 1,
            'catatan_resep' => 'Maintenance RL 1 kolf',
            'resep_items' => [
                [
                    'id_obat' => $this->obatCairanRL->id_obat,
                    'qty' => 1,
                    'aturan_pakai' => '1 kolf habis dalam 12 jam',
                ],
            ],
            'dispense_langsung' => 1,
        ]);
        $respVisit->assertRedirect();

        // Stok cairan infus berkurang & kartu stok tercatat
        $this->assertEquals($stokAwalRL - 1, $this->obatCairanRL->fresh()->stok);
        $this->assertDatabaseHas('stok_keluar', [
            'id_obat' => $this->obatCairanRL->id_obat,
            'jumlah' => 1,
        ]);

        // 2. Checkout SEMBUH dengan paket obat pulang
        $stokAwalAmox = $this->obatAmoxicillin->fresh()->stok;
        $respCheckout = $this->actingAs($this->dokter)->post(route('rawat-inap.checkout', $rawatInap->id_rawat_inap), [
            'hasil_akhir' => 'SEMBUH',
            'catatan_keluar' => 'Pasien sembuh klinis, boleh pulang ke asrama',
            'catatan_resep' => 'Amoxicillin 500mg 3x1',
            'resep_items' => [
                [
                    'id_obat' => $this->obatAmoxicillin->id_obat,
                    'qty' => 10,
                    'aturan_pakai' => '3x1 tablet sampai habis',
                ],
            ],
            'dispense_langsung' => 1,
        ]);
        $respCheckout->assertRedirect();

        $rawatInap->refresh();
        $this->assertEquals('SELESAI', $rawatInap->status);
        $this->assertEquals('SEMBUH', $rawatInap->hasil_akhir);
        $this->assertDatabaseMissing('surat', ['id_rawat_inap' => $rawatInap->id_rawat_inap]);
        $this->assertEquals($stokAwalAmox - 10, $this->obatAmoxicillin->fresh()->stok);

        // 3. Kasir Pelunasan Total (Kamar + Tindakan Visit + Obat)
        $pembayaran = Pembayaran::where('id_pendaftaran', $pendaftaran->id_pendaftaran)->firstOrFail();
        $this->assertGreaterThan(0, (float) $pembayaran->grand_total);

        $respBayar = $this->actingAs($this->fo)->post(route('pembayaran.bayar', $pembayaran->id_pembayaran), [
            'metode_pembayaran' => 'TUNAI',
            'total_bayar' => 300000.00,
        ]);
        $respBayar->assertRedirect();

        $pembayaran->refresh();
        $this->assertEquals(PembayaranStatus::Lunas->value, $pembayaran->status);
        $this->assertEquals(PendaftaranStatus::Selesai->value, $pendaftaran->fresh()->status);
    }

    /**
     * Flow 5: Rawat Inap Berjalan -> Checkout RUJUK / PULANG -> Verifikasi terbit otomatis Draft Surat Medis -> Bed Bangsal Kembali Kosong -> Kasir Selesai.
     */
    public function test_flow_5_inpatient_referral_auto_letter_and_bed_release(): void
    {
        // 1. Admisi Rawat Inap
        $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri2->id_santri,
            'jenis_pelayanan' => 'RAWAT_INAP',
            'keluhan_awal' => 'Sesak napas berat',
        ]);
        $pendaftaran = Pendaftaran::where('id_santri', $this->santri2->id_santri)->latest('id_pendaftaran')->firstOrFail();

        $this->actingAs($this->perawat)->post(route('rawat-inap.admisi'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'kamar' => 'Kamar Shofa',
            'tempat_tidur' => 'Bed 3',
            'keluhan_masuk' => 'Serangan asma berat tidak respon nebulizer',
            'diagnosa_awal' => 'Status Asmatikus',
        ]);
        $rawatInap = RawatInap::where('id_pendaftaran', $pendaftaran->id_pendaftaran)->firstOrFail();

        // 2. Dokter Checkout dengan hasil RUJUK
        $respCheckout = $this->actingAs($this->dokter)->post(route('rawat-inap.checkout', $rawatInap->id_rawat_inap), [
            'hasil_akhir' => 'RUJUK',
            'catatan_keluar' => 'Perlu penanganan ICU dan ventilator di Rumah Sakit Rujukan',
        ]);
        $respCheckout->assertRedirect();

        // 3. Verifikasi Terbit Otomatis Draft Surat Medis (Rujukan)
        $suratInap = Surat::where('id_rawat_inap', $rawatInap->id_rawat_inap)->firstOrFail();
        $this->assertEquals('RUJUK', $suratInap->jenis_surat);
        $this->assertEquals('DRAFT', $suratInap->status);
        $this->assertStringContainsString('Rujukan', $suratInap->isi_surat);

        // 4. Verifikasi Bed Bangsal Kembali Kosong
        $rawatInap->refresh();
        $this->assertEquals('SELESAI', $rawatInap->status);

        $activeOnBed3 = RawatInap::where('kamar', 'Kamar Shofa')
            ->where('tempat_tidur', 'Bed 3')
            ->where('status', 'DIRAWAT')
            ->exists();
        $this->assertFalse($activeOnBed3);

        // 5. Kasir Selesai Pelunasan
        $pembayaran = Pembayaran::where('id_pendaftaran', $pendaftaran->id_pendaftaran)->firstOrFail();
        $this->actingAs($this->fo)->post(route('pembayaran.bayar', $pembayaran->id_pembayaran), [
            'metode_pembayaran' => 'TUNAI',
            'total_bayar' => 200000.00,
        ]);

        $this->assertEquals(PembayaranStatus::Lunas->value, $pembayaran->fresh()->status);
    }

    /**
     * Test 6: Limit Validation Test: Uji penolakan pendaftaran kedua untuk Rawat Jalan dan Rawat Inap di hari yang sama.
     */
    public function test_limit_validation_same_day_rejection(): void
    {
        // 1. Pendaftaran Rawat Jalan pertama: Berhasil
        $resp1 = $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri1->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Pendaftaran pertama RJ',
        ]);
        $resp1->assertRedirect();

        // Pendaftaran Rawat Jalan kedua di hari yang sama: Ditolak dengan pesan validasi
        $resp2 = $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri1->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Pendaftaran kedua RJ',
        ]);
        $resp2->assertSessionHasErrors(['id_santri']);
        $this->assertEquals(
            'Santri ini sudah terdaftar di antrean Rawat Jalan untuk hari ini.',
            session('errors')->first('id_santri')
        );

        // 2. Pendaftaran Rawat Inap pertama: Berhasil
        $respInap1 = $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri3->id_santri,
            'jenis_pelayanan' => 'RAWAT_INAP',
            'keluhan_awal' => 'Pendaftaran pertama RI',
        ]);
        $respInap1->assertRedirect();

        // Pendaftaran Rawat Inap kedua di hari yang sama: Ditolak dengan pesan validasi
        $respInap2 = $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri3->id_santri,
            'jenis_pelayanan' => 'RAWAT_INAP',
            'keluhan_awal' => 'Pendaftaran kedua RI',
        ]);
        $respInap2->assertSessionHasErrors(['id_santri']);
        $this->assertEquals(
            'Santri ini sudah memiliki pendaftaran Rawat Inap pada hari ini / sedang dalam perawatan.',
            session('errors')->first('id_santri')
        );
    }

    /**
     * Test 7: Auto-Letter Trigger Verification: Verifikasi trigger otomatis pembuatan surat pada PULANG/RUJUK di poli & checkout rawat inap.
     */
    public function test_auto_letter_trigger_verification(): void
    {
        // A. Trigger dari Poli (Keputusan PULANG)
        $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri1->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Sakit kepala butuh istirahat',
        ]);
        $pendaftaranPoli = Pendaftaran::where('id_santri', $this->santri1->id_santri)->latest('id_pendaftaran')->firstOrFail();

        $this->actingAs($this->dokter)->post(route('pemeriksaan.store'), [
            'id_pendaftaran' => $pendaftaranPoli->id_pendaftaran,
            'keluhan' => 'Cephalgia primer hebat',
            'tekanan_darah' => '115/75',
            'nadi' => 80,
            'respirasi' => 18,
            'suhu' => 37.0,
            'id_penyakit' => $this->penyakitDemam->id_penyakit,
            'diagnosa' => 'Tension Headache',
            'keputusan_akhir' => 'PULANG',
            'lama_hari' => 3,
            'catatan' => 'Istirahat di kamar asrama selama 3 hari',
        ]);

        $suratPoli = Surat::where('id_santri', $this->santri1->id_santri)->latest('id_surat')->firstOrFail();
        $this->assertEquals('PULANG', $suratPoli->jenis_surat);
        $this->assertEquals('DRAFT', $suratPoli->status);
        $this->assertEquals('PEMERIKSAAN', $suratPoli->asal_data);

        // B. Trigger dari Checkout Rawat Inap (Keputusan RUJUK)
        $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri2->id_santri,
            'jenis_pelayanan' => 'RAWAT_INAP',
            'keluhan_awal' => 'Kondisi gawat butuh opname',
        ]);
        $pendaftaranInap = Pendaftaran::where('id_santri', $this->santri2->id_santri)->latest('id_pendaftaran')->firstOrFail();

        $this->actingAs($this->perawat)->post(route('rawat-inap.admisi'), [
            'id_pendaftaran' => $pendaftaranInap->id_pendaftaran,
            'kamar' => 'Kamar Shofa',
            'tempat_tidur' => 'Bed 1',
            'keluhan_masuk' => 'Observasi ketat',
            'diagnosa_awal' => 'Observasi Febris H-5',
        ]);
        $rawatInap = RawatInap::where('id_pendaftaran', $pendaftaranInap->id_pendaftaran)->firstOrFail();

        $this->actingAs($this->dokter)->post(route('rawat-inap.checkout', $rawatInap->id_rawat_inap), [
            'hasil_akhir' => 'RUJUK',
            'catatan_keluar' => 'Rujuk segera ke faskes tingkat lanjut RSUD',
        ]);

        $suratInap = Surat::where('id_rawat_inap', $rawatInap->id_rawat_inap)->firstOrFail();
        $this->assertEquals('RUJUK', $suratInap->jenis_surat);
        $this->assertEquals('DRAFT', $suratInap->status);
        $this->assertEquals('RAWAT_INAP', $suratInap->asal_data);
    }

    /**
     * Test 8: Cross-Service Active Alerts: Dua Arah (Scenario A & Scenario B).
     */
    public function test_cross_service_alerts_two_way_protection(): void
    {
        // 1. Endpoint helper GET /api/santri/{id}/status-hari-ini
        $respHelper = $this->actingAs($this->fo)->getJson('/api/santri/' . $this->santri1->id_santri . '/status-hari-ini');
        $respHelper->assertOk();
        $respHelper->assertJson(['status' => true]);

        // Scenario A: Santri sedang aktif di Rawat Jalan
        $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri1->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Keluhan pusing awal',
        ]);
        $pendaftaranRj = Pendaftaran::where('id_santri', $this->santri1->id_santri)->latest('id_pendaftaran')->firstOrFail();

        // Helper API mendeteksi santri aktif di Rawat Jalan
        $respHelperRj = $this->actingAs($this->fo)->getJson('/api/santri/' . $this->santri1->id_santri . '/status-hari-ini');
        $respHelperRj->assertOk();
        $this->assertTrue($respHelperRj->json('data.has_active_rawat_jalan'));

        // Coba daftarkan ke Rawat Inap TANPA konfirmasi alih layanan -> Ditolak 422 / session error
        $respInapNoConfirm = $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri1->id_santri,
            'jenis_pelayanan' => 'RAWAT_INAP',
            'keluhan_awal' => 'Alih ke opname tanpa konfirmasi',
            'konfirmasi_alih_layanan' => 0,
        ]);
        $respInapNoConfirm->assertSessionHasErrors(['id_santri']);

        // Daftarkan ke Rawat Inap DENGAN konfirmasi alih layanan (konfirmasi_alih_layanan = 1) -> Sukses
        $respInapConfirm = $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri1->id_santri,
            'jenis_pelayanan' => 'RAWAT_INAP',
            'keluhan_awal' => 'Alih ke opname dengan konfirmasi',
            'konfirmasi_alih_layanan' => 1,
        ]);
        $respInapConfirm->assertRedirect();

        // Status pendaftaran rawat jalan sebelumnya berubah menjadi DIRUJUK_INAP
        $this->assertEquals(PendaftaranStatus::DirujukInap->value, $pendaftaranRj->fresh()->status);

        // Admisi Rawat Inap
        $pendaftaranRi = Pendaftaran::where('id_santri', $this->santri1->id_santri)
            ->where('jenis_pelayanan', 'RAWAT_INAP')
            ->latest('id_pendaftaran')
            ->firstOrFail();

        $this->actingAs($this->perawat)->post(route('rawat-inap.admisi'), [
            'id_pendaftaran' => $pendaftaranRi->id_pendaftaran,
            'kamar' => 'Kamar Shofa',
            'tempat_tidur' => 'Bed 1',
            'keluhan_masuk' => 'Pusing hebat butuh bed rest',
            'diagnosa_awal' => 'Vertigo Akut',
        ]);
        $rawatInap = RawatInap::where('id_pendaftaran', $pendaftaranRi->id_pendaftaran)->firstOrFail();
        $this->assertEquals('DIRAWAT', $rawatInap->status);

        // Scenario B: Santri masih berstatus DIRAWAT di bangsal -> Coba daftarkan ke Rawat Jalan
        $respDaftarPoliConflict = $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri1->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Daftar poli padahal masih dirawat',
        ]);
        $respDaftarPoliConflict->assertSessionHasErrors(['id_santri']);
        $errorMsg = session('errors')->first('id_santri');
        $this->assertStringContainsString('masih berstatus pasien aktif di Rawat Inap', $errorMsg);
        $this->assertStringContainsString('Kamar Shofa', $errorMsg);
        $this->assertStringContainsString('Bed 1', $errorMsg);

        // Scenario B pada Kiosk Santri (KioskController@cekSantri)
        $respKiosk = $this->postJson(route('kiosk.cek-santri'), [
            'id_santri' => $this->santri1->id_santri,
        ]);
        $respKiosk->assertStatus(422);
        $respKiosk->assertJsonPath('status', false);
        $this->assertStringContainsString('masih berstatus pasien aktif di Rawat Inap', (string) $respKiosk->json('message'));
    }

    /**
     * Test 9: Inpatient Ward Medication Stock Deduction & History Logging.
     */
    public function test_inpatient_ward_medication_realtime_deduction_and_history(): void
    {
        $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri2->id_santri,
            'jenis_pelayanan' => 'RAWAT_INAP',
            'keluhan_awal' => 'Observasi harian obat bangsal',
        ]);
        $pendaftaran = Pendaftaran::where('id_santri', $this->santri2->id_santri)->latest('id_pendaftaran')->firstOrFail();

        $this->actingAs($this->perawat)->post(route('rawat-inap.admisi'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'kamar' => 'Kamar Shofa',
            'tempat_tidur' => 'Bed 2',
            'keluhan_masuk' => 'Observasi terapi bangsal',
            'diagnosa_awal' => 'Febris H-3',
        ]);
        $rawatInap = RawatInap::where('id_pendaftaran', $pendaftaran->id_pendaftaran)->firstOrFail();

        $this->obatCairanRL->update(['harga_jual' => 25000.00]);
        $stokAwalRL = $this->obatCairanRL->fresh()->stok;

        // Visit input obat bangsal
        $this->actingAs($this->dokter)->post(route('rawat-inap.visit', $rawatInap->id_rawat_inap), [
            'kondisi_pasien' => 'Pemberian cairan rehidrasi',
            'id_tindakan' => $this->tindakanVisit->id_tindakan,
            'jumlah_tindakan' => 1,
            'resep_items' => [
                [
                    'id_obat' => $this->obatCairanRL->id_obat,
                    'qty' => 3,
                    'aturan_pakai' => '3 kolf/24 jam',
                ],
            ],
            'dispense_langsung' => 1,
        ]);

        // Verifikasi stok berkurang real-time
        $this->assertEquals($stokAwalRL - 3, $this->obatCairanRL->fresh()->stok);

        // Verifikasi catatan kartu stok keluar dengan format baku
        $expectedKeterangan = "Pemakaian Bangsal - Pasien: {$this->santri2->nama} (RM: {$this->santri2->no_rm})";
        $this->assertDatabaseHas('stok_keluar', [
            'id_obat' => $this->obatCairanRL->id_obat,
            'jumlah' => 3,
            'keterangan' => $expectedKeterangan,
        ]);

        // Verifikasi akumulasi tagihan kasir memuat item OBAT_BANGSAL
        /** @var \App\Services\BillingService $billingService */
        $billingService = app(\App\Services\BillingService::class);
        $tagihan = $billingService->hitungTotalTagihan($pendaftaran->id_pendaftaran);
        $this->assertGreaterThan(0, $tagihan['biaya_obat']);
        $hasBangsalItem = collect($tagihan['items'])->contains(fn ($it) => $it['kategori'] === 'OBAT_BANGSAL');
        $this->assertTrue($hasBangsalItem);
    }

    /**
     * Test 10: Cashier Validation & Precision Discount Calculation.
     */
    public function test_cashier_payment_validation_and_precision_discounts(): void
    {
        $this->actingAs($this->fo)->post('/pendaftaran', [
            'id_santri' => $this->santri3->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan_awal' => 'Konsultasi poli umum',
        ]);
        $pendaftaran = Pendaftaran::where('id_santri', $this->santri3->id_santri)->latest('id_pendaftaran')->firstOrFail();

        $pembayaran = Pembayaran::where('id_pendaftaran', $pendaftaran->id_pendaftaran)->firstOrFail();

        /** @var \App\Services\BillingService $billingService */
        $billingService = app(\App\Services\BillingService::class);

        // 1. Validasi Kesiapan: Poli belum selesai -> is_ready_to_pay FALSE
        $kelayakanAwal = $billingService->cekKelayakanBayar($pembayaran);
        $this->assertFalse($kelayakanAwal['is_ready_to_pay']);
        $this->assertStringContainsString('dokter', strtolower((string) $kelayakanAwal['alasan']));

        // Dokter menyelesaikan pemeriksaan tanpa resep
        $this->actingAs($this->dokter)->post(route('pemeriksaan.store'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'keluhan' => 'Keluhan teratasi',
            'diagnosa' => 'Observasi Normal',
            'id_tindakan' => $this->tindakanKonsultasi->id_tindakan,
            'jumlah_tindakan' => 1,
            'keputusan_akhir' => 'RAWAT_JALAN',
        ]);

        // Kesiapan setelah poli selesai -> is_ready_to_pay TRUE
        $kelayakanSelesai = $billingService->cekKelayakanBayar($pembayaran->fresh());
        $this->assertTrue($kelayakanSelesai['is_ready_to_pay']);

        // 2. Kalkulasi Diskon Nominal: potongan = min(diskon_nominal, subtotal)
        $subtotal = 5000.00 + 15000.00; // Pendaftaran (5000) + Konsultasi (15000) = 20000
        $respNominal = $billingService->prosesPembayaran([
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'nominal_bayar' => 20000.00,
            'metode_pembayaran' => 'TUNAI',
            'mode_diskon' => 'NOMINAL',
            'diskon_nominal' => 5000.00,
        ], $this->fo);

        $this->assertEquals(15000.00, $respNominal['grand_total']);
        $this->assertEquals(5000.00, $respNominal['kembalian']);
        $this->assertEquals(PembayaranStatus::Lunas->value, $pembayaran->fresh()->status);

        // Cetak struk thermal 80mm
        $respCetak = $this->actingAs($this->fo)->get(route('pembayaran.cetak_nota', $pembayaran->id_pembayaran));
        $respCetak->assertOk();
        $respCetak->assertSee('Subtotal Tagihan');
        $respCetak->assertSee('Potongan Diskon');
    }
}
