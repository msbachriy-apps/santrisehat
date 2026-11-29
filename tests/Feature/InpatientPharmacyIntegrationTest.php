<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Apotek;
use App\Models\MasterKamar;
use App\Models\MasterObat;
use App\Models\Pendaftaran;
use App\Models\RawatInap;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InpatientPharmacyIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $dokter;
    protected User $perawat;
    protected User $apoteker;
    protected Santri $santri;
    protected MasterObat $obatParacetamol;
    protected MasterObat $alkesSpuit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dokter = User::factory()->create([
            'role' => 'DOKTER',
            'status' => 'AKTIF',
            'nama_lengkap' => 'dr. Zaid Inpatient',
        ]);

        $this->perawat = User::factory()->create([
            'role' => 'PERAWAT',
            'status' => 'AKTIF',
            'nama_lengkap' => 'Ns. Fatimah Ward',
        ]);

        $this->apoteker = User::factory()->create([
            'role' => 'APOTEKER',
            'status' => 'AKTIF',
            'nama_lengkap' => 'Apt. Umar Pharmacy',
        ]);

        $this->santri = Santri::factory()->create([
            'nama' => 'Ahmad Santri Rawat',
            'no_rm' => 'RM-INP-001',
            'asrama' => 'Al-Falah',
            'kamar' => 'Kamar 01',
        ]);

        $this->obatParacetamol = MasterObat::create([
            'kode_obat' => 'OBT-PCT-INF',
            'nama_obat' => 'Paracetamol Infus 500mg/100ml',
            'satuan' => 'botol',
            'stok' => 50,
            'stok_minimum' => 5,
            'harga_beli' => 20000,
            'harga_jual' => 25000,
            'status' => 'AKTIF',
        ]);

        $this->alkesSpuit = MasterObat::create([
            'kode_obat' => 'ALK-SPU-3CC',
            'nama_obat' => 'Spuit 3cc Disposable Terumo',
            'satuan' => 'pcs',
            'stok' => 100,
            'stok_minimum' => 10,
            'harga_beli' => 2500,
            'harga_jual' => 3500,
            'status' => 'AKTIF',
        ]);

        MasterKamar::firstOrCreate(
            ['nama_kamar' => 'Kamar Shofa'],
            [
                'tarif_per_hari' => 50000,
                'kapasitas' => 4,
                'tersedia' => 3,
                'kategori' => 'PUTRA',
                'status' => 'TERSEDIA',
            ]
        );
    }

    public function test_inpatient_observation_with_prescription_enters_pharmacy_queue_and_can_be_dispensed(): void
    {
        // 1. Registrasi & Admisi Pasien ke Rawat Inap
        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-' . date('Ymd') . '-099',
            'nomor_antrean' => 'B-099',
            'id_santri' => $this->santri->id_santri,
            'tanggal_daftar' => now(),
            'jam_daftar' => '08:00:00',
            'keluhan_awal' => 'Demam tinggi 3 hari, lemas',
            'status' => 'DIRAWAT',
            'tujuan' => 'RAWAT_INAP',
            'jenis_pelayanan' => 'RAWAT_INAP',
            'created_by' => $this->perawat->id_user,
        ]);

        $rawatInap = RawatInap::create([
            'no_rawat_inap' => 'RI-' . date('Ymd') . '-0099',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'asal' => 'PENDAFTARAN',
            'tanggal_masuk' => now()->subDay(),
            'keluhan_masuk' => 'Demam tinggi 39C',
            'diagnosa_awal' => 'Febris susp Demam Tifoid',
            'kamar' => 'Kamar Shofa',
            'tempat_tidur' => 'Bed 1',
            'status' => 'DIRAWAT',
            'penanggung_jawab' => $this->dokter->id_user,
            'created_by' => $this->perawat->id_user,
        ]);

        // Buat record pembayaran awal
        $pembayaran = \App\Models\Pembayaran::create([
            'no_invoice' => 'INV-' . date('Ymd') . '-0099',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_rawat_inap' => $rawatInap->id_rawat_inap,
            'id_santri' => $this->santri->id_santri,
            'total_tagihan' => 0,
            'status' => 'MENUNGGU',
            'created_by' => $this->perawat->id_user,
        ]);

        // 2. Dokter mencatat visit observasi harian dengan resep terapi obat/alkes
        $resepTeks = 'Paracetamol Infus 1 botol, Spuit 3cc 2 pcs, aturan infus 20 tpm';
        $responseVisit = $this->actingAs($this->dokter)->post(route('rawat-inap.visit', $rawatInap->id_rawat_inap), [
            'kondisi_pasien' => 'S: Pasien mengeluh pusing dan demam. O: TD 110/70, Nadi 84, Suhu 38.6C. A: Febris hari ke-4. P: Terapi infus paracetamol.',
            'tekanan_darah' => '110/70',
            'suhu' => 38.6,
            'nadi' => 84,
            'respirasi' => 20,
            'catatan' => 'Pantau suhu setiap 4 jam',
            'catatan_resep' => $resepTeks,
        ]);

        $responseVisit->assertRedirect(route('rawat-inap.show', $rawatInap->id_rawat_inap));

        // Verifikasi record di apotek tercipta dengan status MENUNGGU
        $this->assertDatabaseHas('apotek', [
            'id_rawat_inap' => $rawatInap->id_rawat_inap,
            'id_santri' => $this->santri->id_santri,
            'catatan_resep' => $resepTeks,
            'status' => 'MENUNGGU',
        ]);

        $apotek = Apotek::where('id_rawat_inap', $rawatInap->id_rawat_inap)->firstOrFail();
        $this->assertEquals('MENUNGGU', $apotek->status);

        // 3. Verifikasi pendaftaran ini muncul di antrean Apotek
        $pharmacyService = app(\App\Services\PharmacyService::class);
        $antrean = $pharmacyService->getAntreanResep();
        $this->assertTrue($antrean->contains('id_pendaftaran', $pendaftaran->id_pendaftaran), 'Pasien rawat inap dengan order resep harus masuk ke antrean apotek!');

        // 4. Apoteker membuka halaman daftar antrean apotek
        $responseApotekIndex = $this->actingAs($this->apoteker)->get(route('apotek.index'));
        $responseApotekIndex->assertOk();
        $responseApotekIndex->assertSee('Ahmad Santri Rawat');
        $responseApotekIndex->assertSee('Rawat Inap');
        $responseApotekIndex->assertSee('Kamar Shofa');

        // 5. Apoteker membuka telaah resep pasien
        $responseApotekShow = $this->actingAs($this->apoteker)->get(route('apotek.show', $pendaftaran->id_pendaftaran));
        $responseApotekShow->assertOk();
        $responseApotekShow->assertSee($resepTeks);

        // 6. Apoteker menyerahkan obat & alkes dan memotong stok farmasi
        $stokAwalPct = $this->obatParacetamol->fresh()->stok;
        $stokAwalSpuit = $this->alkesSpuit->fresh()->stok;

        $responseDispense = $this->actingAs($this->apoteker)->post(route('apotek.serahkan', $pendaftaran->id_pendaftaran), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'items' => [
                [
                    'id_obat' => $this->obatParacetamol->id_obat,
                    'qty' => 1,
                    'aturan_pakai' => '1 botol via drip infus',
                    'keterangan' => 'Terapi penurun panas bangsal',
                ],
                [
                    'id_obat' => $this->alkesSpuit->id_obat,
                    'qty' => 2,
                    'aturan_pakai' => '1x pakai',
                    'keterangan' => 'Alkes injeksi',
                ],
            ],
            'catatan_apoteker' => 'Telah diserahkan ke Ns. Jaga Bangsal Kamar Shofa',
        ]);

        $responseDispense->assertRedirect(route('apotek.index'));

        // Verifikasi stok berkurang
        $this->assertEquals($stokAwalPct - 1, $this->obatParacetamol->fresh()->stok);
        $this->assertEquals($stokAwalSpuit - 2, $this->alkesSpuit->fresh()->stok);

        // Verifikasi status apotek menjadi SELESAI
        $apotek->refresh();
        $this->assertEquals('SELESAI', $apotek->status);
        $this->assertEquals($this->apoteker->id_user, $apotek->diserahkan_oleh);

        // Verifikasi pasien TETAP dalam status DIRAWAT di bangsal rawat inap
        $rawatInap->refresh();
        $this->assertEquals('DIRAWAT', $rawatInap->status);
        $pendaftaran->refresh();
        $this->assertEquals('DIRAWAT', $pendaftaran->status);

        // Verifikasi pasien sekarang SUDAH TIDAK ADA di antrean resep menunggu
        $antreanUpdated = $pharmacyService->getAntreanResep();
        $this->assertFalse($antreanUpdated->contains('id_pendaftaran', $pendaftaran->id_pendaftaran), 'Pasien yang obatnya sudah diserahkan harus hilang dari antrean apotek!');
    }

    public function test_inpatient_observation_with_structured_resep_items_keeps_stock_until_pharmacist_dispenses(): void
    {
        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-' . date('Ymd') . '-100',
            'nomor_antrean' => 'B-100',
            'id_santri' => $this->santri->id_santri,
            'tanggal_daftar' => now(),
            'jam_daftar' => '09:00:00',
            'keluhan_awal' => 'Rawat inap terapi lanjut',
            'status' => 'DIRAWAT',
            'tujuan' => 'RAWAT_INAP',
            'jenis_pelayanan' => 'RAWAT_INAP',
            'created_by' => $this->perawat->id_user,
        ]);

        $rawatInap = RawatInap::create([
            'no_rawat_inap' => 'RI-' . date('Ymd') . '-0100',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'asal' => 'PENDAFTARAN',
            'tanggal_masuk' => now()->subDay(),
            'keluhan_masuk' => 'Lemas dan butuh terapi infus',
            'kamar' => 'Kamar Shofa',
            'tempat_tidur' => 'Bed 2',
            'status' => 'DIRAWAT',
            'penanggung_jawab' => $this->dokter->id_user,
            'created_by' => $this->perawat->id_user,
        ]);

        \App\Models\Pembayaran::create([
            'no_invoice' => 'INV-' . date('Ymd') . '-0100',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_rawat_inap' => $rawatInap->id_rawat_inap,
            'id_santri' => $this->santri->id_santri,
            'total_tagihan' => 0,
            'status' => 'MENUNGGU',
            'created_by' => $this->perawat->id_user,
        ]);

        $stokAwalPct = $this->obatParacetamol->fresh()->stok;

        // Dokter menginput visit dengan resep_items (tanpa dispense langsung)
        $this->actingAs($this->dokter)->post(route('rawat-inap.visit', $rawatInap->id_rawat_inap), [
            'kondisi_pasien' => 'Pasien butuh Paracetamol infus tambahan',
            'catatan_resep' => 'Paracetamol infus 2 botol',
            'resep_items' => [
                [
                    'id_obat' => $this->obatParacetamol->id_obat,
                    'qty' => 2,
                    'aturan_pakai' => 'Drip pelan 20 tpm',
                ],
            ],
            // dispense_langsung TIDAK dikirim (default = false)
        ]);

        // Stok TIDAK BOLEH berkurang dulu, karena menunggu apoteker
        $this->assertEquals($stokAwalPct, $this->obatParacetamol->fresh()->stok);

        // Apotek record terbuat dengan status MENUNGGU dan detail item sudah ada
        $apotek = Apotek::where('id_rawat_inap', $rawatInap->id_rawat_inap)->firstOrFail();
        $this->assertEquals('MENUNGGU', $apotek->status);
        $this->assertCount(1, $apotek->details);

        // Apoteker membuka telaah resep & melihat item sudah ter-load
        $responseShow = $this->actingAs($this->apoteker)->get(route('apotek.show', $pendaftaran->id_pendaftaran));
        $responseShow->assertOk();
        $responseShow->assertSee('Paracetamol Infus 500mg/100ml');

        // Apoteker melakukan dispense
        $this->actingAs($this->apoteker)->post(route('apotek.serahkan', $pendaftaran->id_pendaftaran), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'items' => [
                [
                    'id_obat' => $this->obatParacetamol->id_obat,
                    'qty' => 2,
                    'aturan_pakai' => 'Drip pelan 20 tpm',
                ],
            ],
            'catatan_apoteker' => 'Diserahkan langsung ke perawat jaga',
        ]);

        // Sekarang stok baru berkurang
        $this->assertEquals($stokAwalPct - 2, $this->obatParacetamol->fresh()->stok);
        $apotek->refresh();
        $this->assertEquals('SELESAI', $apotek->status);
    }

    public function test_form_permintaan_obat_rawat_inap_memiliki_layout_grid_rapi_dan_tombol_bersih(): void
    {
        $kamar = MasterKamar::create([
            'nama_kamar' => 'Multazam',
            'kapasitas' => 2,
            'status' => 'TERSEDIA',
        ]);

        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-' . date('Ymd') . '-999',
            'nomor_antrean' => 'B-999',
            'id_santri' => $this->santri->id_santri,
            'tanggal_daftar' => now(),
            'jam_daftar' => '08:00:00',
            'keluhan_awal' => 'Observasi harian kamar',
            'status' => 'DIRAWAT',
            'tujuan' => 'RAWAT_INAP',
            'jenis_pelayanan' => 'RAWAT_INAP',
            'created_by' => $this->perawat->id_user,
        ]);

        $rawatInap = RawatInap::create([
            'no_rawat_inap' => 'RI-' . date('Ymd') . '-0999',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'asal' => 'PENDAFTARAN',
            'tanggal_masuk' => now(),
            'keluhan_masuk' => 'Observasi bangsal',
            'kamar' => $kamar->nama_kamar,
            'tempat_tidur' => 'Bed 1',
            'status' => 'DIRAWAT',
            'penanggung_jawab' => $this->dokter->id_user,
            'created_by' => $this->perawat->id_user,
        ]);

        // Cek halaman detail rawat inap (show.blade.php)
        $responseShow = $this->actingAs($this->perawat)->get(route('rawat-inap.show', $rawatInap->id_rawat_inap));
        $responseShow->assertOk();
        $responseShow->assertSee('Permintaan Obat, Cairan Infus &amp; Alkes', false);
        $responseShow->assertSee('Tambah Item');
        $responseShow->assertDontSee('+ +Tambah Item');
        $responseShow->assertSee('containerObatInap');
        $responseShow->assertSee('col-span-12 md:col-span-5');
        $responseShow->assertSee('Cari nama obat / infus...');
        $responseShow->assertSee('stok-info');
        $responseShow->assertSee('stok-angka');
        $responseShow->assertSee('modalVisit');
        $responseShow->assertSee('bukaModalVisit()');
        $responseShow->assertSee('Catatan Observasi &amp; Visit SOAP Harian', false);

        // Cek halaman index rawat inap (modal observasi)
        $responseIndex = $this->actingAs($this->perawat)->get(route('rawat-inap.index'));
        $responseIndex->assertOk();
        $responseIndex->assertSee('containerObatObsModal');
        $responseIndex->assertDontSee('+ +Tambah Item');
        $responseIndex->assertSee('col-span-12 md:col-span-5');
    }

    public function test_observasi_ke_2_dan_selanjutnya_dapat_menambah_obat_dan_muncul_di_apotek_untuk_di_acc(): void
    {
        $kamar = MasterKamar::firstOrCreate(
            ['nama_kamar' => 'Kamar Shofa'],
            [
                'tarif_per_hari' => 50000,
                'kapasitas' => 4,
                'tersedia' => 3,
                'kategori' => 'PUTRA',
                'status' => 'TERSEDIA',
            ]
        );

        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-' . date('Ymd') . '-777',
            'nomor_antrean' => 'B-777',
            'id_santri' => $this->santri->id_santri,
            'tanggal_daftar' => now(),
            'jam_daftar' => '08:00:00',
            'keluhan_awal' => 'Demam dan lemas butuh rawat inap',
            'status' => 'DIRAWAT',
            'tujuan' => 'RAWAT_INAP',
            'jenis_pelayanan' => 'RAWAT_INAP',
            'created_by' => $this->perawat->id_user,
        ]);

        $rawatInap = RawatInap::create([
            'no_rawat_inap' => 'RI-' . date('Ymd') . '-0777',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'asal' => 'PENDAFTARAN',
            'tanggal_masuk' => now()->subDays(2),
            'keluhan_masuk' => 'Demam hari ke-3',
            'diagnosa_awal' => 'Febris Obs',
            'kamar' => $kamar->nama_kamar,
            'tempat_tidur' => 'Bed 1',
            'status' => 'DIRAWAT',
            'penanggung_jawab' => $this->dokter->id_user,
            'created_by' => $this->perawat->id_user,
        ]);

        $pembayaran = \App\Models\Pembayaran::create([
            'no_invoice' => 'INV-' . date('Ymd') . '-0777',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_rawat_inap' => $rawatInap->id_rawat_inap,
            'id_santri' => $this->santri->id_santri,
            'total_tagihan' => 0,
            'status' => 'MENUNGGU',
            'created_by' => $this->perawat->id_user,
        ]);

        $pharmacyService = app(\App\Services\PharmacyService::class);

        // --- OBSERVASI 1 ---
        // Dokter mencatat visit hari ke-1 dengan Paracetamol Infus
        $stokAwalPct = $this->obatParacetamol->fresh()->stok;
        $this->actingAs($this->dokter)->post(route('rawat-inap.visit', $rawatInap->id_rawat_inap), [
            'kondisi_pasien' => 'Observasi hari 1: Pasien demam 38.5C',
            'tekanan_darah' => '110/70',
            'suhu' => 38.5,
            'resep_items' => [
                [
                    'id_obat' => $this->obatParacetamol->id_obat,
                    'qty' => 1,
                    'aturan_pakai' => 'Drip infus 20 tpm',
                ],
            ],
        ])->assertRedirect(route('rawat-inap.show', $rawatInap->id_rawat_inap));

        // Verifikasi Apotek order ke-1 terbuat dengan status MENUNGGU
        $apotek1 = Apotek::where('id_rawat_inap', $rawatInap->id_rawat_inap)->firstOrFail();
        $this->assertEquals('MENUNGGU', $apotek1->status);

        // Pasien muncul di antrean apotek
        $this->assertTrue($pharmacyService->getAntreanResep()->contains('id_pendaftaran', $pendaftaran->id_pendaftaran));

        // Apoteker membuka telaah dan melakukan ACC & dispense untuk order 1
        $this->actingAs($this->apoteker)->post(route('apotek.serahkan', $pendaftaran->id_pendaftaran), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_apotek' => $apotek1->id_apotek,
            'items' => [
                [
                    'id_obat' => $this->obatParacetamol->id_obat,
                    'qty' => 1,
                    'aturan_pakai' => 'Drip infus 20 tpm',
                ],
            ],
            'catatan_apoteker' => 'Diserahkan ke perawat bangsal untuk order 1',
        ])->assertRedirect(route('apotek.index'));

        // Order 1 status menjadi SELESAI dan stok Paracetamol berkurang 1
        $apotek1->refresh();
        $this->assertEquals('SELESAI', $apotek1->status);
        $this->assertEquals($stokAwalPct - 1, $this->obatParacetamol->fresh()->stok);

        // Setelah order 1 selesai, pasien sementara hilang dari antrean apotek
        $this->assertFalse($pharmacyService->getAntreanResep()->contains('id_pendaftaran', $pendaftaran->id_pendaftaran));

        // --- OBSERVASI 2 (Permintaan Obat & Alkes Tambahan) ---
        // Dokter/Perawat mencatat observasi ke-2 dan menambah Alkes Spuit 3cc
        $stokAwalSpuit = $this->alkesSpuit->fresh()->stok;
        $this->actingAs($this->dokter)->post(route('rawat-inap.visit', $rawatInap->id_rawat_inap), [
            'kondisi_pasien' => 'Observasi hari 2: Demam turun, butuh injeksi vitamin',
            'tekanan_darah' => '120/80',
            'suhu' => 37.0,
            'resep_items' => [
                [
                    'id_obat' => $this->alkesSpuit->id_obat,
                    'qty' => 2,
                    'aturan_pakai' => '1x pakai untuk injeksi',
                ],
            ],
            'catatan_resep' => 'Permintaan Spuit 3cc tambahan bangsal',
        ])->assertRedirect(route('rawat-inap.show', $rawatInap->id_rawat_inap));

        // Verifikasi Apotek order ke-2 terbuat dengan status MENUNGGU
        $this->assertEquals(2, Apotek::where('id_rawat_inap', $rawatInap->id_rawat_inap)->count());
        $apotek2 = Apotek::where('id_rawat_inap', $rawatInap->id_rawat_inap)
            ->where('status', 'MENUNGGU')
            ->firstOrFail();
        $this->assertNotEquals($apotek1->id_apotek, $apotek2->id_apotek);

        // PENTING: Pasien rawat inap harus MUNCUL KEMBALI di antrean apotek karena observasi ke-2!
        $this->assertTrue(
            $pharmacyService->getAntreanResep()->contains('id_pendaftaran', $pendaftaran->id_pendaftaran),
            'Pasien rawat inap dengan observasi ke-2 harus muncul kembali di antrean apotek!'
        );

        // Apoteker melihat antrean di /apotek
        $resApotekIndex = $this->actingAs($this->apoteker)->get(route('apotek.index'));
        $resApotekIndex->assertOk();
        $resApotekIndex->assertSee('Ahmad Santri Rawat');

        // Apoteker membuka halaman apotek show untuk order observasi ke-2
        $resApotekShow = $this->actingAs($this->apoteker)->get(route('apotek.show', $apotek2->id_apotek));
        $resApotekShow->assertOk();
        $resApotekShow->assertSee('Spuit 3cc Disposable Terumo');
        // Harus ada tombol ACC karena status order ke-2 adalah MENUNGGU
        $resApotekShow->assertSee('ACC &amp; Serahkan Obat ke Bangsal', false);

        // Apoteker meng-ACC dan menyerahkan order observasi ke-2
        $this->actingAs($this->apoteker)->post(route('apotek.serahkan', $pendaftaran->id_pendaftaran), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_apotek' => $apotek2->id_apotek,
            'items' => [
                [
                    'id_obat' => $this->alkesSpuit->id_obat,
                    'qty' => 2,
                    'aturan_pakai' => '1x pakai untuk injeksi',
                ],
            ],
            'catatan_apoteker' => 'Diserahkan ke perawat untuk observasi 2',
        ])->assertRedirect(route('apotek.index'));

        // Order 2 status menjadi SELESAI dan stok Spuit berkurang 2
        $apotek2->refresh();
        $this->assertEquals('SELESAI', $apotek2->status);
        $this->assertEquals($stokAwalSpuit - 2, $this->alkesSpuit->fresh()->stok);

        // Verifikasi di rawat inap detail (show.blade.php):
        // Memuat kedua observasi dan riwayat permintaan farmasi bangsal
        $resRawatInapShow = $this->actingAs($this->perawat)->get(route('rawat-inap.show', $rawatInap->id_rawat_inap));
        $resRawatInapShow->assertOk();
        $resRawatInapShow->assertSee('Daftar Permintaan Farmasi / Apotek Bangsal');
        $resRawatInapShow->assertSee($apotek1->no_apotek);
        $resRawatInapShow->assertSee($apotek2->no_apotek);
        $resRawatInapShow->assertSee('SUDAH DI-ACC / DISERAHKAN');
        $resRawatInapShow->assertSee('Catatan Obat, Alat &amp; Terapi Farmasi', false);
        $resRawatInapShow->assertSee('Tindakan Medis &amp; Terapi Perawatan / Alat', false);
        $resRawatInapShow->assertSee('Permintaan Spuit 3cc tambahan bangsal');
    }

    public function test_inpatient_cannot_checkout_while_pharmacy_request_is_pending_until_cancelled_from_inpatient(): void
    {
        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-' . date('Ymd') . '-102',
            'nomor_antrean' => 'B-102',
            'id_santri' => $this->santri->id_santri,
            'tanggal_daftar' => now(),
            'jam_daftar' => '10:00:00',
            'keluhan_awal' => 'Rawat inap uji checkout guard',
            'status' => 'DIRAWAT',
            'tujuan' => 'RAWAT_INAP',
            'jenis_pelayanan' => 'RAWAT_INAP',
            'created_by' => $this->perawat->id_user,
        ]);

        $rawatInap = RawatInap::create([
            'no_rawat_inap' => 'RI-' . date('Ymd') . '-0102',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'asal' => 'PENDAFTARAN',
            'tanggal_masuk' => now()->subDay(),
            'keluhan_masuk' => 'Demam tinggi',
            'kamar' => 'Kamar Shofa',
            'tempat_tidur' => 'Bed 1',
            'status' => 'DIRAWAT',
            'penanggung_jawab' => $this->dokter->id_user,
            'created_by' => $this->perawat->id_user,
        ]);

        // Buat permintaan obat bangsal yang masih MENUNGGU ACC apotek
        $this->actingAs($this->perawat)->post(route('rawat-inap.visit', $rawatInap->id_rawat_inap), [
            'kondisi_pasien' => 'Butuh paracetamol infus',
            'catatan_resep' => 'Paracetamol Infus 1 botol',
            'resep_items' => [
                [
                    'id_obat' => $this->obatParacetamol->id_obat,
                    'qty' => 1,
                    'aturan_pakai' => 'Drip 20 tpm',
                ],
            ],
        ])->assertRedirect(route('rawat-inap.show', $rawatInap->id_rawat_inap));

        $apotek = Apotek::where('id_rawat_inap', $rawatInap->id_rawat_inap)->firstOrFail();
        $this->assertEquals('MENUNGGU', $apotek->status);

        // 1. Checkout harus ditolak selama permintaan masih MENUNGGU
        $resBlocked = $this->actingAs($this->perawat)->post(route('rawat-inap.checkout', $rawatInap->id_rawat_inap), [
            'hasil_akhir' => 'SEMBUH',
        ]);
        $resBlocked->assertSessionHasErrors('checkout');
        $this->assertEquals('DIRAWAT', $rawatInap->fresh()->status);

        // 2. Batalkan permintaan dari Rawat Inap
        $resCancel = $this->actingAs($this->perawat)->post(
            route('rawat-inap.permintaan-apotek.batal', [$rawatInap->id_rawat_inap, $apotek->id_apotek])
        );
        $resCancel->assertRedirect(route('rawat-inap.show', $rawatInap->id_rawat_inap));
        $resCancel->assertSessionHas('success');

        $apotek->refresh();
        $this->assertEquals('BATAL', $apotek->status);

        // 3. Setelah dibatalkan, checkout berhasil
        $resCheckout = $this->actingAs($this->perawat)->post(route('rawat-inap.checkout', $rawatInap->id_rawat_inap), [
            'hasil_akhir' => 'SEMBUH',
        ]);
        $resCheckout->assertRedirect(route('rawat-inap.index'));
        $resCheckout->assertSessionHas('success');
        $this->assertEquals('SELESAI', $rawatInap->fresh()->status);
    }

    public function test_inpatient_cannot_cancel_already_approved_pharmacy_request(): void
    {
        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-' . date('Ymd') . '-103',
            'nomor_antrean' => 'B-103',
            'id_santri' => $this->santri->id_santri,
            'tanggal_daftar' => now(),
            'jam_daftar' => '11:00:00',
            'keluhan_awal' => 'Rawat inap uji batal setelah ACC',
            'status' => 'DIRAWAT',
            'tujuan' => 'RAWAT_INAP',
            'jenis_pelayanan' => 'RAWAT_INAP',
            'created_by' => $this->perawat->id_user,
        ]);

        $rawatInap = RawatInap::create([
            'no_rawat_inap' => 'RI-' . date('Ymd') . '-0103',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'asal' => 'PENDAFTARAN',
            'tanggal_masuk' => now()->subDay(),
            'keluhan_masuk' => 'Demam',
            'kamar' => 'Kamar Shofa',
            'tempat_tidur' => 'Bed 2',
            'status' => 'DIRAWAT',
            'penanggung_jawab' => $this->dokter->id_user,
            'created_by' => $this->perawat->id_user,
        ]);

        $pembayaran = \App\Models\Pembayaran::create([
            'no_pembayaran' => 'PAY-' . date('Ymd') . '-0103',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_rawat_inap' => $rawatInap->id_rawat_inap,
            'status' => 'BELUM_LUNAS',
            'created_by' => $this->perawat->id_user,
        ]);

        $apotek = Apotek::create([
            'no_apotek' => 'APT-' . date('Ymd') . '-9903',
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'id_rawat_inap' => $rawatInap->id_rawat_inap,
            'id_santri' => $this->santri->id_santri,
            'tanggal_penyerahan' => now(),
            'status' => 'SELESAI',
            'catatan_resep' => 'Sudah diserahkan',
            'diserahkan_oleh' => $this->apoteker->id_user,
            'created_by' => $this->perawat->id_user,
        ]);

        $res = $this->actingAs($this->perawat)->post(
            route('rawat-inap.permintaan-apotek.batal', [$rawatInap->id_rawat_inap, $apotek->id_apotek])
        );
        $res->assertSessionHasErrors('id_apotek');
        $this->assertEquals('SELESAI', $apotek->fresh()->status);
    }
}
