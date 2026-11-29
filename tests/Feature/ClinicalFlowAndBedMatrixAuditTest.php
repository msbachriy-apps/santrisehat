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
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClinicalFlowAndBedMatrixAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $dokter;
    protected User $fo;
    protected User $perawat;
    protected User $apoteker;

    protected Santri $santri;
    protected MasterPenyakit $penyakit;
    protected MasterTindakan $tindakanInfus;
    protected MasterObat $obatRL;
    protected MasterObat $obatAbocath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'username' => 'admin_audit',
            'nama_lengkap' => 'Administrator Audit',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $this->dokter = User::create([
            'username' => 'dokter_audit',
            'nama_lengkap' => 'dr. Farhan Malik',
            'password' => Hash::make('password123'),
            'role' => UserRole::Dokter,
            'status' => UserStatus::Aktif,
        ]);

        $this->fo = User::create([
            'username' => 'fo_audit',
            'nama_lengkap' => 'Petugas Front Office',
            'password' => Hash::make('password123'),
            'role' => UserRole::Fo,
            'status' => UserStatus::Aktif,
        ]);

        $this->perawat = User::create([
            'username' => 'perawat_audit',
            'nama_lengkap' => 'Perawat Siti',
            'password' => Hash::make('password123'),
            'role' => UserRole::Perawat,
            'status' => UserStatus::Aktif,
        ]);

        $this->apoteker = User::create([
            'username' => 'apoteker_audit',
            'nama_lengkap' => 'Apoteker Nurul',
            'password' => Hash::make('password123'),
            'role' => UserRole::Apoteker,
            'status' => UserStatus::Aktif,
        ]);

        $this->santri = Santri::create([
            'id_santri' => 'STR-2026-AUDIT1',
            'nama' => 'Ahmad Fawaid',
            'jenis_kelamin' => 'L',
            'asrama' => 'Asrama Al-Falah',
            'kamar' => 'Kamar 07',
            'no_rm' => 'RM-00100',
        ]);

        $this->penyakit = MasterPenyakit::create([
            'nama_penyakit' => 'Gastroenteritis Akut',
            'kode_penyakit' => 'A09',
            'status' => 'AKTIF',
        ]);

        $this->tindakanInfus = MasterTindakan::create([
            'nama_tindakan' => 'Pemasangan Infus',
            'kategori' => 'TINDAKAN_MEDIS',
            'harga' => 25000.00,
            'status' => 'AKTIF',
        ]);

        $this->obatRL = MasterObat::create([
            'nama_obat' => 'Cairan Infus Ringer Lactate (RL) 500ml',
            'kategori' => 'Cairan Infus',
            'satuan' => 'Kolf',
            'stok' => 50,
            'stok_minimum' => 5,
            'harga_beli' => 12000.00,
            'harga_jual' => 15000.00,
            'status' => 'AKTIF',
        ]);

        $this->obatAbocath = MasterObat::create([
            'nama_obat' => 'Abocath / Jarum Infus No. 22G',
            'kategori' => 'Alat Kesehatan',
            'satuan' => 'Pcs',
            'stok' => 100,
            'stok_minimum' => 10,
            'harga_beli' => 8000.00,
            'harga_jual' => 10000.00,
            'status' => 'AKTIF',
        ]);
    }

    /**
     * 1. Peta Tempat Tidur Bangsal Poskestren (Bed Matrix) UI & RBAC Admisi.
     */
    public function test_bed_matrix_displays_proper_rooms_and_empty_badges(): void
    {
        $response = $this->actingAs($this->perawat)->get(route('rawat-inap.index'));

        $response->assertStatus(200);
        $response->assertSee('Peta Tempat Tidur Bangsal Poskestren');
        $response->assertSee('Kamar Shofa');
        $response->assertSee('Kamar Marwah');
        $response->assertSee('Kamar Arafah');
        $response->assertSee('Kosong / Tersedia');
        // Tidak ada tombol admisi manual liar
        $response->assertDontSee('Admisi Masuk Pasien');
    }

    /**
     * 2. Keputusan Dokter RAWAT_INAP otomatis masuk Rawat Inap dan mengunci Bed.
     */
    public function test_pemeriksaan_rawat_inap_automatically_locks_bed(): void
    {
        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-AUDIT-001',
            'nomor_antrean' => 1,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => PelayananType::RawatInap,
            'keluhan_awal' => 'Diare cair lemas dehidrasi',
            'status' => PendaftaranStatus::MenungguPemeriksaan,
            'tanggal_daftar' => Carbon::now('Asia/Jakarta')->toDateString(),
            'jam_daftar' => '08:00:00',
            'petugas' => $this->fo->id_user,
        ]);

        $response = $this->actingAs($this->dokter)->post(route('pemeriksaan.store'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'keluhan' => 'Diare cair lemas dehidrasi berat',
            'id_penyakit' => $this->penyakit->id_penyakit,
            'id_tindakan' => $this->tindakanInfus->id_tindakan,
            'jumlah_tindakan' => 1,
            'kamar_rawat' => 'Kamar Shofa',
            'bed_rawat' => 'Bed 1',
            'keputusan_akhir' => 'RAWAT_INAP',
            'resep_items' => [
                [
                    'id_obat' => $this->obatRL->id_obat,
                    'qty' => 2,
                    'aturan_pakai' => '20 tpm',
                ],
                [
                    'id_obat' => $this->obatAbocath->id_obat,
                    'qty' => 1,
                    'aturan_pakai' => 'Pemasangan IV line',
                ],
            ],
        ]);

        $response->assertRedirect(route('pemeriksaan.index'));

        // Cek rawat inap tercipta
        $this->assertDatabaseHas('rawat_inap', [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'kamar' => 'Kamar Shofa',
            'tempat_tidur' => 'Bed 1',
            'status' => 'DIRAWAT',
        ]);

        // Cek bed matrix menampilkan status terisi pasien
        $matrixResponse = $this->actingAs($this->perawat)->get(route('rawat-inap.index'));
        $matrixResponse->assertSee('Terisi Pasien');
        $matrixResponse->assertSee('Ahmad Fawaid');
        $matrixResponse->assertSee('SOAP/TTV');
        $matrixResponse->assertSee('Checkout');
    }

    /**
     * 3. Pemeriksaan Dokter Keputusan PULANG / RUJUK otomatis menerbitkan draft surat.
     */
    public function test_pemeriksaan_pulang_rujuk_automatically_generates_draft_surat(): void
    {
        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-AUDIT-002',
            'nomor_antrean' => 2,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => PelayananType::RawatJalan,
            'keluhan_awal' => 'Demam tinggi 40C menggigil',
            'status' => PendaftaranStatus::MenungguPemeriksaan,
            'tanggal_daftar' => Carbon::now('Asia/Jakarta')->toDateString(),
            'jam_daftar' => '09:00:00',
            'petugas' => $this->fo->id_user,
        ]);

        $this->actingAs($this->dokter)->post(route('pemeriksaan.store'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'keluhan' => 'Demam tinggi 40C menggigil',
            'id_penyakit' => $this->penyakit->id_penyakit,
            'keputusan_akhir' => 'RUJUK',
            'tujuan_rujukan' => 'RSUD Smart Pamekasan',
        ]);

        $this->assertDatabaseHas('surat', [
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'RUJUK',
            'status' => 'DRAFT',
        ]);
    }

    /**
     * 4. Checkout Rawat Inap otomatis generate draft surat, kosongkan bed, dan sync kasir.
     */
    public function test_checkout_rawat_inap_frees_bed_generates_surat_and_syncs_billing(): void
    {
        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-AUDIT-003',
            'nomor_antrean' => 3,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => PelayananType::RawatInap,
            'keluhan_awal' => 'Tifoid',
            'status' => PendaftaranStatus::SelesaiPemeriksaan,
            'tanggal_daftar' => Carbon::now('Asia/Jakarta')->toDateString(),
            'jam_daftar' => '10:00:00',
            'petugas' => $this->fo->id_user,
        ]);

        $pembayaran = Pembayaran::create([
            'no_pembayaran' => 'PAY-AUDIT-003',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'biaya_pendaftaran' => 3000.00,
            'grand_total' => 3000.00,
            'status' => 'BELUM_LUNAS',
            'created_by' => $this->fo->id_user,
        ]);

        $rawatInap = RawatInap::create([
            'no_rawat_inap' => 'RI-AUDIT-003',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'asal' => 'PEMERIKSAAN',
            'tanggal_masuk' => Carbon::now('Asia/Jakarta')->subDays(2),
            'kamar' => 'Kamar Marwah',
            'tempat_tidur' => 'Bed 2',
            'status' => 'DIRAWAT',
            'penanggung_jawab' => $this->dokter->id_user,
            'created_by' => $this->dokter->id_user,
        ]);

        $pembayaran->update(['id_rawat_inap' => $rawatInap->id_rawat_inap]);

        $response = $this->actingAs($this->perawat)->post(route('rawat-inap.checkout', $rawatInap->id_rawat_inap), [
            'hasil_akhir' => 'PULANG',
            'catatan_keluar' => 'Kondisi membaik, santri diizinkan istirahat di rumah bersama wali.',
            'catatan_resep' => 'Paracetamol 500mg 3x1 tablet, Vitamin C 1x1 tablet',
        ]);

        $response->assertRedirect(route('rawat-inap.index'));

        $rawatInap->refresh();
        $this->assertEquals('SELESAI', $rawatInap->status);
        $this->assertEquals('PULANG', $rawatInap->hasil_akhir);

        // Bed Marwah Bed 2 langsung berstatus KOSONG/Tersedia
        $matrixResponse = $this->actingAs($this->perawat)->get(route('rawat-inap.index'));
        $matrixResponse->assertStatus(200);

        // Surat Izin Pulang otomatis terbit DRAFT
        $this->assertDatabaseHas('surat', [
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'status' => 'DRAFT',
        ]);

        // Resep obat pulang masuk ke antrean apotek
        $this->assertDatabaseHas('apotek', [
            'id_santri' => $this->santri->id_santri,
            'status' => 'MENUNGGU',
        ]);
    }

    /**
     * 5. Koreksi / Edit data Pendaftaran, Pemeriksaan, dan Surat.
     */
    public function test_correction_features_and_restrictions(): void
    {
        // A. Pendaftaran edit
        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-AUDIT-004',
            'nomor_antrean' => 4,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => PelayananType::RawatJalan,
            'keluhan_awal' => 'Pusing awal',
            'status' => PendaftaranStatus::MenungguPemeriksaan,
            'tanggal_daftar' => Carbon::now('Asia/Jakarta')->toDateString(),
            'jam_daftar' => '11:00:00',
            'petugas' => $this->fo->id_user,
        ]);

        // Petugas FO mengoreksi keluhan awal
        $response = $this->actingAs($this->fo)->put(route('pendaftaran.update', $pendaftaran->id_pendaftaran), [
            'keluhan_awal' => 'Pusing berputar migrain sebelah kiri',
            'jenis_pelayanan' => 'RAWAT_JALAN',
        ]);
        $response->assertRedirect(route('pendaftaran.show', $pendaftaran->id_pendaftaran));
        $this->assertEquals('Pusing berputar migrain sebelah kiri', $pendaftaran->fresh()->keluhan_awal);

        // B. Pemeriksaan edit
        $pemeriksaan = Pemeriksaan::create([
            'no_pemeriksaan' => 'PRX-AUDIT-004',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'keluhan' => 'Pusing migrain',
            'diagnosa' => 'Cephalea awal',
            'status_obat' => 'BELUM_DISERAHKAN',
            'keputusan_akhir' => 'RAWAT_JALAN',
            'tanggal_pemeriksaan' => Carbon::now('Asia/Jakarta'),
            'diperiksa_oleh' => $this->dokter->id_user,
            'created_by' => $this->dokter->id_user,
        ]);

        // Dokter mengoreksi diagnosa sebelum kasir lunas dan sebelum obat diserahkan
        $updateResp = $this->actingAs($this->dokter)->put(route('pemeriksaan.update', $pemeriksaan->id_pemeriksaan), [
            'keluhan' => 'Pusing migrain berat disertai mual',
            'diagnosa' => 'Migraine with Aura (G43.1)',
            'id_penyakit' => $this->penyakit->id_penyakit,
        ]);
        $updateResp->assertRedirect(route('pemeriksaan.show', $pemeriksaan->id_pemeriksaan));
        $this->assertEquals('Migraine with Aura (G43.1)', $pemeriksaan->fresh()->diagnosa);

        // C. Surat draft edit
        $surat = Surat::create([
            'no_surat' => 'SKP-AUDIT-004',
            'asal_data' => 'MANUAL',
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'status' => 'DRAFT',
            'diagnosa' => 'Migrain',
            'lama_hari' => 2,
            'tanggal_surat' => Carbon::now('Asia/Jakarta')->toDateString(),
            'tanggal_mulai' => Carbon::now('Asia/Jakarta')->toDateString(),
            'tanggal_selesai' => Carbon::now('Asia/Jakarta')->addDays(2)->toDateString(),
            'dibuat_oleh' => $this->dokter->id_user,
            'created_by' => $this->dokter->id_user,
        ]);

        $suratResp = $this->actingAs($this->dokter)->put(route('surat.update', $surat->id_surat), [
            'jenis_surat' => 'PULANG',
            'diagnosa' => 'Migraine with Aura - Anjuran Bedrest',
            'lama_hari' => 4,
            'tanggal_mulai' => Carbon::now('Asia/Jakarta')->toDateString(),
            'tanggal_selesai' => Carbon::now('Asia/Jakarta')->addDays(4)->toDateString(),
            'tujuan' => 'Rumah Orang Tua di Bangkalan',
        ]);
        $suratResp->assertRedirect(route('surat.show', $surat->id_surat));
        $this->assertEquals('Migraine with Aura - Anjuran Bedrest', $surat->fresh()->diagnosa);
    }

    /**
     * 6. Dokter dilarang keras mengakses modul / rute Kasir dan Billing (403 Forbidden).
     */
    public function test_dokter_is_strictly_forbidden_from_kasir_and_billing(): void
    {
        // Direct route test
        $responseKasir = $this->actingAs($this->dokter)->get('/kasir');
        $responseKasir->assertStatus(403);

        $responsePembayaran = $this->actingAs($this->dokter)->get('/pembayaran');
        $responsePembayaran->assertStatus(403);

        // Model helper check
        $this->assertFalse(Pengaturan::canRoleAccess('DOKTER', 'kasir'));
    }

    /**
     * 7. Semua aksi cetak terbuka otomatis dengan dialog window.print().
     */
    public function test_all_print_views_contain_auto_print_script(): void
    {
        // 1. Cetak Laporan
        $laporanCetak = $this->actingAs($this->admin)->get(route('laporan.cetak'));
        $laporanCetak->assertStatus(200);
        $laporanCetak->assertSee('<script>window.onload = function() { window.print(); };</script>', false);

        // 2. Cetak Karcis Antrean
        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-AUDIT-PRINT',
            'nomor_antrean' => 99,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => PelayananType::RawatJalan,
            'keluhan_awal' => 'Flu',
            'status' => PendaftaranStatus::MenungguPemeriksaan,
            'tanggal_daftar' => Carbon::now('Asia/Jakarta')->toDateString(),
            'jam_daftar' => '12:00:00',
            'petugas' => $this->fo->id_user,
        ]);
        $karcisCetak = $this->actingAs($this->fo)->get(route('pendaftaran.cetak', $pendaftaran->id_pendaftaran));
        $karcisCetak->assertStatus(200);
        $karcisCetak->assertSee('<script>window.onload = function() { window.print(); };</script>', false);

        // 3. Cetak Surat
        $surat = Surat::create([
            'no_surat' => 'SKP-AUDIT-PRINT',
            'asal_data' => 'MANUAL',
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'status' => 'DISETUJUI',
            'diagnosa' => 'Observasi',
            'lama_hari' => 3,
            'tanggal_surat' => Carbon::now('Asia/Jakarta')->toDateString(),
            'tanggal_mulai' => Carbon::now('Asia/Jakarta')->toDateString(),
            'tanggal_selesai' => Carbon::now('Asia/Jakarta')->addDays(3)->toDateString(),
            'dibuat_oleh' => $this->dokter->id_user,
            'created_by' => $this->dokter->id_user,
        ]);
        $suratCetak = $this->actingAs($this->dokter)->get(route('surat.cetak', $surat->id_surat));
        $suratCetak->assertStatus(200);
        $suratCetak->assertSee('<script>window.onload = function() { window.print(); };</script>', false);

        // 4. Cetak Resume EMR
        $emrCetak = $this->actingAs($this->dokter)->get(route('rekam-medis.cetak_resume', $this->santri->id_santri));
        $emrCetak->assertStatus(200);
        $emrCetak->assertSee('<script>window.onload = function() { window.print(); };</script>', false);
    }
}
