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
use App\Models\ApotekDetail;
use App\Models\MasterObat;
use App\Models\Pembayaran;
use App\Models\PembayaranDetail;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PembayaranTest extends TestCase
{
    use RefreshDatabase;

    protected User $fo;
    protected User $admin;
    protected User $dokter;
    protected Santri $santri;
    protected Pendaftaran $pendaftaran;
    protected Pembayaran $pembayaran;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create([
            'nama_klinik' => 'POSKESTREN DARUL ULUM',
            'biaya_pendaftaran' => 5000.00,
        ]);

        $this->fo = User::create([
            'username' => 'kasir_fo',
            'nama_lengkap' => 'Kasir Front Office',
            'password' => Hash::make('password123'),
            'role' => UserRole::Fo,
            'status' => UserStatus::Aktif,
        ]);

        $this->admin = User::create([
            'username' => 'admin_kasir',
            'nama_lengkap' => 'Admin Kasir',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $this->dokter = User::create([
            'username' => 'dr_klinisi',
            'nama_lengkap' => 'dr. Klinisi',
            'password' => Hash::make('password123'),
            'role' => UserRole::Dokter,
            'status' => UserStatus::Aktif,
        ]);

        $this->santri = Santri::create([
            'id_santri' => 'SAN-004',
            'nama' => 'Ilyas Pratama',
            'no_induk' => 'NIS-2024-004',
            'no_rm' => 'RM-0004',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'Asrama Al-Biruni',
            'kamar' => '04',
            'status' => SantriStatus::Aktif,
        ]);

        $this->pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-20261018-004',
            'nomor_antrean' => 4,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => PelayananType::RawatJalan,
            'status' => PendaftaranStatus::SelesaiPemeriksaan,
            'tanggal_daftar' => '2026-10-18',
            'jam_daftar' => '11:00:00',
            'petugas' => $this->fo->id_user,
        ]);

        $this->pembayaran = Pembayaran::create([
            'no_pembayaran' => 'PAY-20261018-0001',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'biaya_pendaftaran' => 5000.00,
            'biaya_tindakan' => 20000.00,
            'biaya_rawat_inap' => 0.00,
            'biaya_surat' => 0.00,
            'biaya_lain' => 0.00,
            'diskon' => 0.00,
            'grand_total' => 25000.00,
            'status' => PembayaranStatus::BelumLunas->value,
        ]);

        PembayaranDetail::create([
            'id_pembayaran' => $this->pembayaran->id_pembayaran,
            'nama_biaya' => 'Pemeriksaan Dokter dan Nebulisasi',
            'harga' => 20000.00,
            'subtotal' => 20000.00,
            'qty' => 1,
            'keterangan' => 'TINDAKAN',
        ]);
    }

    public function test_fo_can_access_pembayaran_index_and_see_bills(): void
    {
        $response = $this->actingAs($this->fo)->get(route('pembayaran.index'));

        $response->assertStatus(200);
        $response->assertSee('PAY-20261018-0001');
        $response->assertSee('Ilyas Pratama');
        $response->assertSee('25.000');
        $response->assertSee('Pendapatan Hari Ini');
        $response->assertSee('Pasien Rawat Inap');
        $response->assertSee('Rawat Jalan');
    }

    public function test_daftar_tagihan_pasien_ordered_by_newest_first(): void
    {
        $pembayaranLama = Pembayaran::create([
            'no_pembayaran' => 'PAY-20261018-0002',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'biaya_pendaftaran' => 5000.00,
            'biaya_tindakan' => 10000.00,
            'grand_total' => 15000.00,
            'status' => PembayaranStatus::BelumLunas->value,
            'created_at' => Carbon::now()->subMinutes(30),
        ]);

        $pembayaranBaru = Pembayaran::create([
            'no_pembayaran' => 'PAY-20261018-0003',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'biaya_pendaftaran' => 5000.00,
            'biaya_tindakan' => 20000.00,
            'grand_total' => 25000.00,
            'status' => PembayaranStatus::BelumLunas->value,
            'created_at' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->fo)->get(route('pembayaran.index'));

        $response->assertStatus(200);
        $response->assertSee('Urut Terbaru');

        $content = (string) $response->getContent();
        $posBaru = strpos($content, 'PAY-20261018-0003');
        $posLama = strpos($content, 'PAY-20261018-0002');

        $this->assertNotFalse($posBaru);
        $this->assertNotFalse($posLama);
        $this->assertTrue($posBaru < $posLama, 'Tagihan terbaru harus muncul sebelum tagihan yang lebih lama.');
    }

    public function test_dokter_is_forbidden_from_kasir_module(): void
    {
        $response = $this->actingAs($this->dokter)->get(route('pembayaran.index'));
        $response->assertStatus(403);
    }

    public function test_fo_can_view_bill_detail_and_payment_breakdown(): void
    {
        $response = $this->actingAs($this->fo)->get(route('pembayaran.show', $this->pembayaran->id_pembayaran));

        $response->assertStatus(200);
        $response->assertSee('Ilyas Pratama');
        $response->assertSee('Pemeriksaan Dokter dan Nebulisasi');
        $response->assertSee('Form Pelunasan Tagihan');
    }

    public function test_fo_can_process_payment_settlement_and_update_to_lunas(): void
    {
        $payload = [
            'metode_pembayaran' => 'TUNAI',
            'nominal_bayar' => 30000.00,
            'diskon' => 0,
            'catatan' => 'Uang tunai Rp 30.000, kembali Rp 5.000',
        ];

        $response = $this->actingAs($this->fo)->post(
            route('pembayaran.bayar', $this->pembayaran->id_pembayaran),
            $payload
        );

        $response->assertRedirect();

        $this->pembayaran->refresh();
        $this->assertEquals(PembayaranStatus::Lunas->value, $this->pembayaran->status->value ?? $this->pembayaran->status);
        $this->assertEquals('TUNAI', $this->pembayaran->metode_pembayaran);
        $this->assertEquals(30000.00, (float)$this->pembayaran->total_bayar);
        $this->assertEquals($this->fo->id_user, $this->pembayaran->kasir);
    }

    public function test_can_render_thermal_receipt_view(): void
    {
        // Mark as lunas first
        $this->pembayaran->update([
            'status' => PembayaranStatus::Lunas->value,
            'total_bayar' => 25000.00,
            'metode_pembayaran' => 'TUNAI',
            'kasir' => $this->fo->id_user,
        ]);

        $response = $this->actingAs($this->fo)->get(route('pembayaran.cetak_nota', $this->pembayaran->id_pembayaran));

        $response->assertStatus(200);
        $response->assertSee('POSKESTREN DARUL ULUM');
        $response->assertSee('PAY-20261018-0001');
        $response->assertSee('Ilyas Pratama');
        $response->assertSee('25.000');
    }

    public function test_billing_breakdown_itemization_and_deduplication(): void
    {
        $tindakanHecting = \App\Models\MasterTindakan::create([
            'nama_tindakan' => 'Jahit Luka Sederhana (Hecting)',
            'harga' => 35000.00,
            'satuan' => 'tindakan',
            'jenis_input' => 'normal',
            'status' => 'AKTIF',
        ]);

        $queueService = app(\App\Services\RegistrationQueueService::class);
        $clinicalService = app(\App\Services\ClinicalService::class);

        $santriBaru = \App\Models\Santri::create([
            'id_santri' => 'SAN-005',
            'nama' => 'M. Rizky Maulana',
            'no_induk' => 'NIS-2024-005',
            'no_rm' => 'RM-0005',
            'jenis_kelamin' => \App\Enums\SantriGender::L,
            'asrama' => 'Asrama Al-Mubarok',
            'kamar' => '05',
            'status' => \App\Enums\SantriStatus::Aktif,
        ]);

        // 1. Registrasi Pasien (Biaya pendaftaran Rp 3.000)
        $regResult = $queueService->register(
            $santriBaru->id_santri,
            'RAWAT_JALAN',
            'Luka robek di telapak tangan',
            $this->fo->id_user
        );

        $pendaftaran = $regResult['pendaftaran'];
        $pembayaran = $regResult['pembayaran'];

        $biayaDaftar = (float)(Pengaturan::value('biaya_pendaftaran') ?? 3000.00);

        // Detail registrasi harus ada di pembayaran_detail dan grand_total = biayaDaftar
        $this->assertDatabaseHas('pembayaran_detail', [
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'nama_biaya' => 'Biaya Registrasi Pendaftaran',
            'subtotal' => $biayaDaftar,
        ]);
        $this->assertEquals($biayaDaftar, (float)$pembayaran->fresh()->grand_total);

        // 2. Dokter melakukan pemeriksaan & hecting (jenis_input normal -> jumlah_tindakan dipaksa 1)
        $clinicalService->simpanPemeriksaan([
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'keluhan' => 'Luka robek 3 cm',
            'id_tindakan' => $tindakanHecting->id_tindakan,
            'jumlah_tindakan' => 2, // sengaja diinput 2, harus dinormalkan ke 1 karena flat paket
            'diagnosa' => 'Vulnus Laceratum',
            'keputusan_akhir' => 'RAWAT_JALAN',
        ], $this->dokter->id_user);

        // 3. Verifikasi tagihan sinkron: $biayaDaftar (daftar) + 35.000 (hecting)
        $expectedTotal = $biayaDaftar + 35000.00;
        $pembayaran->refresh();
        $this->assertEquals($biayaDaftar, (float)$pembayaran->biaya_pendaftaran);
        $this->assertEquals(35000.00, (float)$pembayaran->biaya_tindakan);
        $this->assertEquals($expectedTotal, (float)$pembayaran->grand_total);

        // 4. Buka halaman rincian tagihan kasir
        $response = $this->actingAs($this->fo)->get(route('pembayaran.show', $pembayaran->id_pembayaran));
        $response->assertStatus(200);

        // Harus menampilkan item tanpa duplikasi nama
        $response->assertSee('Biaya Registrasi Pendaftaran');
        $response->assertSee('Jahit Luka Sederhana (Hecting)');
        $response->assertSee('Rp ' . number_format($expectedTotal, 0, ',', '.'));
        $response->assertSee('name="nominal_bayar" value="' . (int)$expectedTotal . '"', false);
    }

    /**
     * Test cashier views (index & show) contain patient calling buttons for pending payments.
     */
    public function test_cashier_views_contain_patient_calling_buttons(): void
    {
        // 1. Kasir Index
        $indexResp = $this->actingAs($this->fo)->get(route('pembayaran.index'));
        $indexResp->assertStatus(200);
        $indexResp->assertSee('btn-panggil-antrean', false);
        $indexResp->assertSee('data-tujuan="Loket Pembayaran Kasir"', false);

        // 2. Kasir Show
        $showResp = $this->actingAs($this->fo)->get(route('pembayaran.show', $this->pembayaran->id_pembayaran));
        $showResp->assertStatus(200);
        $showResp->assertSee('btn-panggil-antrean', false);
        $showResp->assertSee('Panggil ke Kasir', false);
    }

    /**
     * Test pembayaran.show with Apotek dispensing details resolves without QueryException (1054 Unknown column).
     */
    public function test_pembayaran_show_with_apotek_details_does_not_throw_unknown_column_exception(): void
    {
        $obat = MasterObat::create([
            'kode_obat' => 'OBT-TEST-001',
            'nama_obat' => 'Paracetamol 500mg',
            'satuan' => 'tablet',
            'harga_beli' => 500.00,
            'harga_jual' => 1000.00,
            'stok' => 100,
            'stok_minimal' => 10,
            'status' => 'AKTIF',
        ]);

        $pemeriksaan = Pemeriksaan::create([
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'keluhan' => 'Demam dan pusing',
            'diagnosa' => 'Febris',
            'keputusan_akhir' => 'RAWAT_JALAN',
            'status_obat' => 'SELESAI',
            'tanggal_pemeriksaan' => '2026-10-18',
            'diperiksa_oleh' => $this->dokter->id_user,
            'created_by' => $this->dokter->id_user,
        ]);

        $rawatInap = \App\Models\RawatInap::create([
            'no_rawat_inap' => 'RWI-20261018-001',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'asal' => 'PEMERIKSAAN',
            'kamar' => 'Shofa',
            'tempat_tidur' => '01',
            'tanggal_masuk' => now()->subDay(),
            'tanggal_keluar' => now(),
            'status' => 'SELESAI',
            'penanggung_jawab' => $this->fo->id_user,
            'created_by' => $this->fo->id_user,
        ]);

        $apotek = Apotek::create([
            'no_apotek' => 'APT-20261018-001',
            'id_pemeriksaan' => $pemeriksaan->id_pemeriksaan,
            'id_rawat_inap' => $rawatInap->id_rawat_inap,
            'id_pembayaran' => $this->pembayaran->id_pembayaran,
            'id_santri' => $this->santri->id_santri,
            'status' => 'SELESAI',
            'tanggal_penyerahan' => now(),
            'diserahkan_oleh' => $this->fo->id_user,
            'created_by' => $this->fo->id_user,
        ]);

        ApotekDetail::create([
            'id_apotek' => $apotek->id_apotek,
            'id_obat' => $obat->id_obat,
            'qty' => 10,
            'aturan_pakai' => '3x1 sesudah makan',
        ]);

        // Akses route GET /pembayaran/{id} via FO / Kasir
        $response = $this->actingAs($this->fo)->get(route('pembayaran.show', $this->pembayaran->id_pembayaran));

        $response->assertSuccessful();
        $response->assertSee('Paracetamol 500mg');
        $response->assertSee('10.000'); // 10 x 1000
    }

    /**
     * Skenario 1: Resep obat di apotek belum diserahkan -> tombol bayar disabled & banner peringatan muncul.
     */
    public function test_unready_payment_with_pending_prescription_shows_warning_banner_and_disables_button(): void
    {
        $pemeriksaan = Pemeriksaan::create([
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'keluhan' => 'Batuk pilek',
            'diagnosa' => 'ISPA',
            'status' => 'SELESAI',
            'status_obat' => 'BELUM_DISERAHKAN',
            'resep_obat' => 'Amoxicillin 500mg 3x1',
            'tanggal_pemeriksaan' => '2026-10-18',
            'diperiksa_oleh' => $this->dokter->id_user,
            'created_by' => $this->dokter->id_user,
        ]);

        $this->pembayaran->update([
            'id_pemeriksaan' => $pemeriksaan->id_pemeriksaan,
        ]);

        $response = $this->actingAs($this->fo)->get(route('pembayaran.show', $this->pembayaran->id_pembayaran));

        $response->assertStatus(200);
        $response->assertSee('Menunggu Penyelesaian Layanan Medis');
        $response->assertSee('Resep obat di Apotek belum diserahkan');
        $response->assertSee('Bayar Sekarang (Terkunci)');
    }

    /**
     * Skenario 2: Selesaikan resep di apotek -> tombol bayar aktif otomatis & badge hijau muncul.
     */
    public function test_completing_prescription_dispensing_activates_pay_button(): void
    {
        $pemeriksaan = Pemeriksaan::create([
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'keluhan' => 'Batuk pilek',
            'diagnosa' => 'ISPA',
            'status' => 'SELESAI',
            'status_obat' => 'SELESAI',
            'resep_obat' => 'Amoxicillin 500mg 3x1',
            'tanggal_pemeriksaan' => '2026-10-18',
            'diperiksa_oleh' => $this->dokter->id_user,
            'created_by' => $this->dokter->id_user,
        ]);

        Apotek::create([
            'no_apotek' => 'APT-20261018-099',
            'id_pemeriksaan' => $pemeriksaan->id_pemeriksaan,
            'id_pembayaran' => $this->pembayaran->id_pembayaran,
            'id_santri' => $this->santri->id_santri,
            'status' => 'SELESAI',
            'tanggal_penyerahan' => now(),
            'diserahkan_oleh' => $this->fo->id_user,
            'created_by' => $this->fo->id_user,
        ]);

        $this->pembayaran->update([
            'id_pemeriksaan' => $pemeriksaan->id_pemeriksaan,
        ]);

        $response = $this->actingAs($this->fo)->get(route('pembayaran.show', $this->pembayaran->id_pembayaran));

        $response->assertStatus(200);
        $response->assertSee('Layanan Lengkap – Siap Dibayar');
        $response->assertSee('Bayar Sekarang &amp; Lunasi Transaksi', false);
    }

    /**
     * Skenario 3: POST /pembayaran/{id}/proses menolak transaksi belum layak dengan kode 422.
     */
    public function test_post_pembayaran_proses_rejects_unready_transaction_with_422(): void
    {
        // Pasien poli rawat jalan masih menunggu / belum diperiksa
        $this->pendaftaran->update([
            'status' => PendaftaranStatus::MenungguPemeriksaan,
        ]);

        $response = $this->actingAs($this->fo)->postJson(
            route('pembayaran.proses', $this->pembayaran->id_pembayaran),
            [
                'metode_pembayaran' => 'TUNAI',
                'nominal_bayar' => 50000,
            ]
        );

        $response->assertStatus(422);
        $response->assertJson([
            'status' => false,
        ]);
        $response->assertJsonPath('kelayakan_bayar.is_ready_to_pay', false);
    }

    /**
     * Skenario 4: Kalkulasi diskon persen dan nominal presisi.
     */
    public function test_precision_discounts_and_change_calculation(): void
    {
        // Tagihan awal: biaya_pendaftaran = 5000, biaya_tindakan = 20000 -> subtotal = 25000
        // Uji 1: Diskon nominal Rp 5.000 -> grand_total = 20.000, bayar 50.000 -> kembalian 30.000
        $responseNominal = $this->actingAs($this->fo)->postJson(
            route('pembayaran.proses', $this->pembayaran->id_pembayaran),
            [
                'metode_pembayaran' => 'TUNAI',
                'mode_diskon' => 'nominal',
                'diskon_nominal' => 5000,
                'nominal_bayar' => 50000,
            ]
        );

        $responseNominal->assertStatus(200);
        $this->pembayaran->refresh();
        $this->assertEquals(5000.00, (float)$this->pembayaran->diskon);
        $this->assertEquals(20000.00, (float)$this->pembayaran->grand_total);
        $this->assertEquals(50000.00, (float)$this->pembayaran->total_bayar);
        $this->assertEquals(30000.00, (float)$responseNominal->json('data.kembalian'));

        // Reset untuk uji persen
        $this->pembayaran->update([
            'status' => PembayaranStatus::BelumLunas->value,
            'diskon' => 0,
            'grand_total' => 25000,
            'total_bayar' => 0,
        ]);

        // Uji 2: Diskon persen 20% dari 25.000 = 5.000 -> grand_total = 20.000, bayar 20.000 -> kembalian 0
        $responsePersen = $this->actingAs($this->fo)->postJson(
            route('pembayaran.proses', $this->pembayaran->id_pembayaran),
            [
                'metode_pembayaran' => 'TUNAI',
                'mode_diskon' => 'persen',
                'diskon_persen' => 20,
                'nominal_bayar' => 20000,
            ]
        );

        $responsePersen->assertStatus(200);
        $this->pembayaran->refresh();
        $this->assertEquals(5000.00, (float)$this->pembayaran->diskon);
        $this->assertEquals(20000.00, (float)$this->pembayaran->grand_total);
        $this->assertEquals(0.00, (float)$responsePersen->json('data.kembalian'));
    }

    /**
     * Skenario 5: Penolakan uang kurang dengan pesan "Uang yang diterima kurang".
     */
    public function test_underpaid_payment_rejected_with_exact_message(): void
    {
        $response = $this->actingAs($this->fo)->postJson(
            route('pembayaran.proses', $this->pembayaran->id_pembayaran),
            [
                'metode_pembayaran' => 'TUNAI',
                'mode_diskon' => 'nominal',
                'diskon_nominal' => 0,
                'nominal_bayar' => 10000, // Tagihan 25.000, bayar 10.000
            ]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['nominal_bayar']);
        $response->assertSeeText('Uang yang diterima kurang');
    }

    /**
     * Skenario 6: Pasien rawat inap belum dicheckout -> pembayaran terkunci.
     */
    public function test_inpatient_not_checked_out_locks_payment(): void
    {
        $rawatInap = \App\Models\RawatInap::create([
            'no_rawat_inap' => 'RWI-20261018-099',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'asal' => 'PEMERIKSAAN',
            'kamar' => 'Shofa',
            'tempat_tidur' => '02',
            'tanggal_masuk' => now()->subDay(),
            'status' => 'DIRAWAT', // Masih dirawat
            'penanggung_jawab' => $this->fo->id_user,
            'created_by' => $this->fo->id_user,
        ]);

        $this->pembayaran->update([
            'id_rawat_inap' => $rawatInap->id_rawat_inap,
        ]);

        $response = $this->actingAs($this->fo)->postJson(
            route('pembayaran.proses', $this->pembayaran->id_pembayaran),
            [
                'metode_pembayaran' => 'TUNAI',
                'nominal_bayar' => 50000,
            ]
        );

        $response->assertStatus(422);
        $response->assertJsonPath('kelayakan_bayar.is_ready_to_pay', false);
        $response->assertSeeText('Pasien rawat inap belum dicheckout atau tempat tidur belum dilepas');
    }

    /**
     * Skenario 7: Surat medis draf (rujukan / izin pulang) belum disetujui -> pembayaran terkunci.
     */
    public function test_draft_medical_letter_locks_payment(): void
    {
        \App\Models\Surat::create([
            'no_surat' => 'SKP-20261018-0099',
            'id_santri' => $this->santri->id_santri,
            'asal_data' => 'MANUAL',
            'jenis_surat' => 'PULANG',
            'tanggal_surat' => now(),
            'status' => 'DRAFT', // Masih draft
            'dibuat_oleh' => $this->fo->id_user,
            'created_by' => $this->fo->id_user,
        ]);

        $response = $this->actingAs($this->fo)->postJson(
            route('pembayaran.proses', $this->pembayaran->id_pembayaran),
            [
                'metode_pembayaran' => 'TUNAI',
                'nominal_bayar' => 50000,
            ]
        );

        $response->assertStatus(422);
        $response->assertJsonPath('kelayakan_bayar.is_ready_to_pay', false);
        $response->assertSeeText('Draf surat medis');
    }

    /**
     * Skenario 8: Nota kasir menampilkan rincian kalkulasi akurat (Subtotal kotor, Diskon, Grand Total, Bayar, Kembalian)
     * dan tidak ada label kuantitas ganda (misal: x5 kapsul x5).
     */
    public function test_cetak_nota_displays_correct_itemized_subtotal_discount_and_no_duplicate_qty_labels(): void
    {
        // 1. Buat detail obat dengan nama lama berakhiran (x5 kapsul)
        \App\Models\PembayaranDetail::create([
            'id_pembayaran' => $this->pembayaran->id_pembayaran,
            'nama_biaya' => 'Amoxicillin 500mg Kapsul (x5 kapsul)',
            'harga' => 0.00,
            'subtotal' => 0.00,
            'qty' => 5,
            'keterangan' => 'OBAT_FARMASI',
        ]);

        // Tagihan: pendaftaran (5.000) + tindakan (20.000) + obat (0) = 25.000
        // Berikan diskon Rp 10.000 -> grand_total harus 15.000, bayar 20.000 -> kembalian 5.000
        $responseProses = $this->actingAs($this->fo)->post(
            route('pembayaran.bayar', $this->pembayaran->id_pembayaran),
            [
                'metode_pembayaran' => 'TUNAI',
                'mode_diskon' => 'nominal',
                'diskon_nominal' => 10000,
                'nominal_bayar' => 20000,
            ]
        );

        $responseProses->assertRedirect();
        $this->pembayaran->refresh();
        $this->assertEquals(10000.00, (float) $this->pembayaran->diskon);
        $this->assertEquals(15000.00, (float) $this->pembayaran->grand_total);
        $this->assertEquals(20000.00, (float) $this->pembayaran->total_bayar);

        // Cetak Nota
        $responseNota = $this->actingAs($this->fo)->get(route('pembayaran.cetak_nota', $this->pembayaran->id_pembayaran));
        $responseNota->assertStatus(200);

        // Pastikan angka matematis pada nota konsisten:
        // Subtotal = 25.000 (bukan 35.000 atau angka ngawur)
        $responseNota->assertSee('Subtotal Tagihan');
        $responseNota->assertSee('25.000');

        // Diskon = - Rp 10.000
        $responseNota->assertSee('Potongan Diskon');
        $responseNota->assertSee('- Rp 10.000');

        // Grand Total = Rp 15.000
        $responseNota->assertSee('GRAND TOTAL');
        $responseNota->assertSee('15.000');

        // Bayar & Kembalian
        $responseNota->assertSee('Bayar (TUNAI)');
        $responseNota->assertSee('20.000');
        $responseNota->assertSee('Kembalian');
        $responseNota->assertSee('5.000');

        // Pastikan nama obat tidak ada duplikasi kuantitas '(x5 kapsul) (x5)'
        $html = $responseNota->getContent();
        $this->assertStringNotContainsString('(x5 kapsul) (x5)', $html);
        $this->assertStringNotContainsString('(x5) (x5)', $html);
    }
}

