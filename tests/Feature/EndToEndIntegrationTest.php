<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MasterStatus;
use App\Enums\PembayaranStatus;
use App\Enums\PendaftaranStatus;
use App\Enums\SantriGender;
use App\Enums\SantriStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Apotek;
use App\Models\MasterObat;
use App\Models\MasterPenyakit;
use App\Models\MasterTindakan;
use App\Models\Pembayaran;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\RawatInap;
use App\Models\Santri;
use App\Models\StokKeluar;
use App\Models\StokMasuk;
use App\Models\Surat;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EndToEndIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $fo;
    protected User $dokter;
    protected User $perawat;
    protected User $apoteker;
    protected User $pengurus;
    protected User $adminMaster;

    protected Santri $santri;
    protected MasterPenyakit $penyakit;
    protected MasterTindakan $tindakan;
    protected MasterObat $obat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'username' => 'superadmin',
            'nama_lengkap' => 'Super Administrator',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $this->adminMaster = User::create([
            'username' => 'adminmaster',
            'nama_lengkap' => 'Admin Master Data Santri',
            'password' => Hash::make('password123'),
            'role' => UserRole::AdminMaster,
            'status' => UserStatus::Aktif,
        ]);

        $this->fo = User::create([
            'username' => 'petugas_fo',
            'nama_lengkap' => 'Petugas Front Office',
            'password' => Hash::make('password123'),
            'role' => UserRole::Fo,
            'status' => UserStatus::Aktif,
        ]);

        $this->dokter = User::create([
            'username' => 'dr_fauzi',
            'nama_lengkap' => 'dr. Achmad Fauzi, Sp.PD',
            'password' => Hash::make('password123'),
            'role' => UserRole::Dokter,
            'status' => UserStatus::Aktif,
        ]);

        $this->perawat = User::create([
            'username' => 'perawat_siti',
            'nama_lengkap' => 'Ns. Siti Aminah, S.Kep.',
            'password' => Hash::make('password123'),
            'role' => UserRole::Perawat,
            'status' => UserStatus::Aktif,
        ]);

        $this->apoteker = User::create([
            'username' => 'apoteker_rahma',
            'nama_lengkap' => 'apt. Rahmawati, S.Farm.',
            'password' => Hash::make('password123'),
            'role' => UserRole::Apoteker,
            'status' => UserStatus::Aktif,
        ]);

        $this->pengurus = User::create([
            'username' => 'pengurus_poskestren',
            'nama_lengkap' => 'Ustadz Mansur (Pengurus)',
            'password' => Hash::make('password123'),
            'role' => UserRole::Pengurus,
            'status' => UserStatus::Aktif,
        ]);

        // Setup Master Data
        $this->santri = Santri::create([
            'id_santri' => 'SIS-2026-0001',
            'no_induk' => '202601001',
            'no_rm' => 'RM-00001',
            'nama' => 'Ahmad Fawaid',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'Al-Mubarok',
            'kamar' => 'Kamar 07',
            'status' => SantriStatus::Aktif,
        ]);

        $this->penyakit = MasterPenyakit::create([
            'kode_penyakit' => 'A09',
            'nama_penyakit' => 'Gastroenteritis Akut (Diare)',
            'kategori' => 'Infeksi Pencernaan',
            'status' => MasterStatus::Aktif,
        ]);

        $this->tindakan = MasterTindakan::create([
            'kode_tindakan' => 'TND-001',
            'nama_tindakan' => 'Pemberian Terapi Injeksi & Observasi',
            'kategori' => 'Tindakan Keperawatan',
            'harga' => 15000.00,
            'jenis_input' => 'normal',
            'status' => MasterStatus::Aktif,
        ]);

        $this->obat = MasterObat::create([
            'kode_obat' => 'OBT-001',
            'nama_obat' => 'Paracetamol 500mg Tablet',
            'kategori' => 'Analgesik Antipiretik',
            'satuan' => 'tablet',
            'harga_beli' => 300.00,
            'harga_jual' => 500.00,
            'stok' => 100,
            'stok_minimum' => 15,
            'status' => MasterStatus::Aktif,
        ]);
    }

    /**
     * Test complete Outpatient Journey:
     * Pendaftaran -> Pemeriksaan Dokter -> Apotek (Resep & Stok Decrement) -> Kasir (Billing Lunas) -> EMR History.
     */
    public function test_complete_outpatient_workflow_integration(): void
    {
        // 1. FRONT OFFICE: Pendaftaran Pasien
        $respDaftar = $this->actingAs($this->fo)->post(route('pendaftaran.store'), [
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => 'RAWAT_JALAN',
            'keluhan' => 'Demam tinggi sejak kemarin sore, pusing dan lemas.',
            'tensi' => '110/70',
            'suhu' => 38.5,
            'berat_badan' => 54,
            'tinggi_badan' => 165,
        ]);

        $pendaftaran = Pendaftaran::where('id_santri', $this->santri->id_santri)->latest('id_pendaftaran')->firstOrFail();
        $respDaftar->assertRedirect(route('pendaftaran.cetak', $pendaftaran->id_pendaftaran));
        $statusVal = is_object($pendaftaran->status) ? $pendaftaran->status->value : (string) $pendaftaran->status;
        $this->assertEquals(PendaftaranStatus::MenungguPemeriksaan->value, $statusVal);
        $this->assertNotEmpty($pendaftaran->nomor_antrean);

        // Verification: Initial billing record generated
        $pembayaran = Pembayaran::where('id_pendaftaran', $pendaftaran->id_pendaftaran)->first();
        $this->assertNotNull($pembayaran);
        $statusPembayaran = is_object($pembayaran->status) ? $pembayaran->status->value : (string) $pembayaran->status;
        $this->assertEquals(PembayaranStatus::BelumLunas->value, $statusPembayaran);

        // 2. DOKTER: Pemeriksaan Klinis & Resep Obat
        $respPeriksa = $this->actingAs($this->dokter)->post(route('pemeriksaan.store'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'keluhan' => 'Demam tinggi 38.5C, mual dan sakit kepala.',
            'tekanan_darah' => '110/70',
            'suhu' => 38.5,
            'nadi' => 84,
            'respirasi' => 20,
            'id_penyakit' => $this->penyakit->id_penyakit,
            'diagnosa' => $this->penyakit->nama_penyakit,
            'id_tindakan' => $this->tindakan->id_tindakan,
            'jumlah_tindakan' => 1,
            'keputusan_akhir' => 'RAWAT_JALAN',
            'resep_items' => [
                [
                    'id_obat' => $this->obat->id_obat,
                    'qty' => 10,
                    'aturan_pakai' => '3x1 tablet sesudah makan',
                    'keterangan' => 'Diminum saat demam',
                ],
            ],
        ]);

        $respPeriksa->assertRedirect(route('pemeriksaan.index'));
        $pemeriksaan = Pemeriksaan::where('id_pendaftaran', $pendaftaran->id_pendaftaran)->firstOrFail();
        $this->assertEquals('RAWAT_JALAN', $pemeriksaan->keputusan_akhir);
        $this->assertEquals('BELUM_DISERAHKAN', $pemeriksaan->status_obat);

        // Pendaftaran status must transition to SELESAI_PEMERIKSAAN
        $freshStatus = is_object($pendaftaran->fresh()->status) ? $pendaftaran->fresh()->status->value : (string) $pendaftaran->fresh()->status;
        $this->assertEquals(PendaftaranStatus::SelesaiPemeriksaan->value, $freshStatus);

        // Action fee must be synchronized to pembayaran_detail
        $this->assertDatabaseHas('pembayaran_detail', [
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'id_tindakan' => $this->tindakan->id_tindakan,
            'subtotal' => 15000.00,
        ]);

        // Resep queue must appear in Apotek queue
        $this->assertDatabaseHas('apotek', [
            'id_pemeriksaan' => $pemeriksaan->id_pemeriksaan,
            'id_santri' => $this->santri->id_santri,
            'status' => 'MENUNGGU',
        ]);

        // 3. APOTEKER: Telaah Resep & Penyerahan Obat (Atomic Stock Decrement)
        $initialStock = $this->obat->fresh()->stok; // 100
        $this->assertEquals(100, $initialStock);

        $respDispense = $this->actingAs($this->apoteker)->post(route('apotek.dispense'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'items' => [
                [
                    'id_obat' => $this->obat->id_obat,
                    'qty' => 10,
                    'aturan_pakai' => '3x1 tablet sesudah makan',
                    'keterangan' => 'Diminum saat demam',
                ],
            ],
            'catatan_apoteker' => 'Telah diedukasi aturan minum obat.',
        ]);

        $respDispense->assertRedirect(route('apotek.index'));

        // Verify stock mutation: exactly 10 units deducted
        $this->assertEquals(90, $this->obat->fresh()->stok);

        // Verify log mutasi stok keluar created
        $this->assertDatabaseHas('stok_keluar', [
            'id_obat' => $this->obat->id_obat,
            'jumlah' => 10,
            'petugas' => $this->apoteker->id_user,
        ]);

        // Apotek record status updated to SELESAI
        $apotekRecord = Apotek::where('id_pemeriksaan', $pemeriksaan->id_pemeriksaan)->firstOrFail();
        $this->assertEquals('SELESAI', $apotekRecord->status);
        $this->assertEquals('SUDAH_DISERAHKAN', $pemeriksaan->fresh()->status_obat);

        // 4. KASIR: Kalkulasi Tagihan & Pelunasan Transaksi
        $respKasirShow = $this->actingAs($this->fo)->get(route('pembayaran.show', $pembayaran->id_pembayaran));
        $respKasirShow->assertSuccessful();

        // Tagihan calculation: Biaya Pendaftaran (3000) + Biaya Tindakan (15000) = 18000
        $respBayar = $this->actingAs($this->fo)->post(route('pembayaran.bayar', $pembayaran->id_pembayaran), [
            'metode_pembayaran' => 'TUNAI',
            'diskon' => 3000,
            'total_bayar' => 20000,
            'catatan' => 'Lunas dengan uang pas',
        ]);

        $respBayar->assertRedirect(route('pembayaran.show', $pembayaran->id_pembayaran));

        $pembayaran->refresh();
        $statusLunas = is_object($pembayaran->status) ? $pembayaran->status->value : (string) $pembayaran->status;
        $this->assertEquals(PembayaranStatus::Lunas->value, $statusLunas);
        $this->assertEquals(20000.00, (float) $pembayaran->grand_total);
        $this->assertEquals(3000.00, (float) $pembayaran->diskon);
        $this->assertEquals('TUNAI', $pembayaran->metode_pembayaran);
        $this->assertNotNull($pembayaran->tanggal_bayar);

        // Cetak Nota Kwitansi Kasir
        $respNota = $this->actingAs($this->fo)->get(route('pembayaran.cetak', $pembayaran->id_pembayaran));
        $respNota->assertSuccessful();
        $respNota->assertSee('Ahmad Fawaid');

        // 5. REKAM MEDIS: Riwayat EMR & Resume Medis
        $respEMR = $this->actingAs($this->dokter)->get(route('rekam-medis.show', $this->santri->id_santri));
        $respEMR->assertSuccessful();
        $respEMR->assertSee($this->penyakit->nama_penyakit);
        $respEMR->assertSee('Paracetamol 500mg Tablet');
    }

    /**
     * Test Inpatient Workflow with Visit Observations & Inpatient Letter:
     * Pemeriksaan Dokter (RAWAT_INAP) -> Admisi Bed -> Visit Harian -> Surat Pulang -> Checkout.
     */
    public function test_inpatient_admission_visit_and_surat_workflow(): void
    {
        // 1. Pendaftaran
        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-2026-9001',
            'no_antrean' => 'A-01',
            'id_santri' => $this->santri->id_santri,
            'tanggal_daftar' => Carbon::today(),
            'jam_daftar' => '08:00:00',
            'jenis_pelayanan' => 'RAWAT_INAP',
            'keluhan' => 'Tifus / demam tinggi lemas tidak bisa jalan.',
            'status' => PendaftaranStatus::MenungguPemeriksaan,
            'created_by' => $this->fo->id_user,
        ]);

        // 2. Dokter merujuk Rawat Inap
        $this->actingAs($this->dokter)->post(route('pemeriksaan.store'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'keluhan' => 'Demam tinggi menggigil, lidah kotor khas tifoid.',
            'tekanan_darah' => '100/60',
            'suhu' => 39.2,
            'id_penyakit' => $this->penyakit->id_penyakit,
            'diagnosa' => 'Suspect Demam Tifoid',
            'id_tindakan' => $this->tindakan->id_tindakan,
            'jumlah_tindakan' => 1,
            'keputusan_akhir' => 'RAWAT_INAP',
            'kamar_rawat' => 'Kamar Shofa',
            'bed_rawat' => 'Bed 1',
        ]);

        // Verify Rawat Inap record automatically created
        $rawatInap = RawatInap::where('id_pendaftaran', $pendaftaran->id_pendaftaran)->firstOrFail();
        $this->assertEquals('DIRAWAT', $rawatInap->status);
        $this->assertEquals('Kamar Shofa', $rawatInap->kamar);
        $this->assertEquals('Bed 1', $rawatInap->tempat_tidur);

        // 3. Catat Visit Harian / Observasi
        $respVisit = $this->actingAs($this->perawat)->post(route('rawat-inap.observasi', $rawatInap->id_rawat_inap), [
            'tekanan_darah' => '115/75',
            'suhu' => 37.8,
            'nadi' => 80,
            'respirasi' => 18,
            'kondisi_pasien' => 'Suhu mulai turun, sudah bisa makan bubur.',
            'tindakan' => 'Penggantian cairan infus RL 500ml',
            'catatan' => 'Lanjutkan bedrest.',
        ]);

        $respVisit->assertRedirect(route('rawat-inap.show', $rawatInap->id_rawat_inap));
        $this->assertDatabaseHas('rawat_inap_observasi', [
            'id_rawat_inap' => $rawatInap->id_rawat_inap,
            'kondisi_pasien' => 'Suhu mulai turun, sudah bisa makan bubur.',
        ]);

        // 4. Terbitkan Surat Sakit / Izin Pulang Santri
        $respSurat = $this->actingAs($this->dokter)->post(route('surat.store'), [
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'asal_data' => 'RAWAT_INAP',
            'id_rawat_inap' => $rawatInap->id_rawat_inap,
            'diagnosis' => 'Post Rawat Inap Tifoid',
            'isi_surat' => 'Diberikan izin istirahat pemulihan kesehatan di rumah.',
            'nama_penanggung_jawab' => 'H. Abdul Ghofur (Wali)',
            'no_wa' => '081234567890',
            'tanggal_mulai' => Carbon::today()->toDateString(),
            'tanggal_selesai' => Carbon::today()->addDays(3)->toDateString(),
            'lama_hari' => 3,
        ]);

        $surat = Surat::where('id_santri', $this->santri->id_santri)->latest('id_surat')->firstOrFail();
        $this->assertEquals('PULANG', $surat->jenis_surat);

        // Approve surat
        $this->actingAs($this->dokter)->post(route('surat.approve', $surat->id_surat))->assertRedirect();
        $this->assertEquals('DISETUJUI', $surat->fresh()->status);

        // Cetak surat template
        $respCetakSurat = $this->actingAs($this->dokter)->get(route('surat.cetak', $surat->id_surat));
        $respCetakSurat->assertSuccessful();
        $respCetakSurat->assertSee('SURAT REKOMENDASI IZIN PULANG');

        // 5. Checkout Rawat Inap
        $respCheckout = $this->actingAs($this->perawat)->post(route('rawat-inap.checkout', $rawatInap->id_rawat_inap), [
            'hasil_akhir' => 'SEMBUH',
            'catatan_keluar' => 'Kondisi membaik, anjuran kontrol ulang jika demam kambuh.',
        ]);

        $respCheckout->assertRedirect(route('rawat-inap.index'));
        $this->assertEquals('SELESAI', $rawatInap->fresh()->status);
        $this->assertEquals('SEMBUH', $rawatInap->fresh()->hasil_akhir);
        $this->assertNotNull($rawatInap->fresh()->tanggal_keluar);
    }
}
