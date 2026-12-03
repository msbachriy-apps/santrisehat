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
use App\Models\LogAktivitas;
use App\Models\Pembayaran;
use App\Models\PembayaranDetail;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\Surat;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PembayaranRefundSuratTest extends TestCase
{
    use RefreshDatabase;

    protected User $kasir;
    protected User $admin;
    protected User $apotekerUser;
    protected Santri $santri;
    protected Pendaftaran $pendaftaran;
    protected Pemeriksaan $pemeriksaan;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create([
            'nama_klinik' => 'POSKESTREN DARUL ULUM',
            'biaya_pendaftaran' => 5000.00,
            'biaya_surat' => 5000.00,
        ]);

        $this->kasir = User::create([
            'username' => 'kasir_poskestren',
            'nama_lengkap' => 'Petugas Kasir',
            'password' => Hash::make('password123'),
            'role' => UserRole::Fo,
            'status' => UserStatus::Aktif,
        ]);

        $this->admin = User::create([
            'username' => 'admin_poskestren',
            'nama_lengkap' => 'Super Administrator',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $this->apotekerUser = User::create([
            'username' => 'user_apoteker',
            'nama_lengkap' => 'Apoteker Farmasi',
            'password' => Hash::make('password123'),
            'role' => UserRole::Apoteker,
            'status' => UserStatus::Aktif,
        ]);

        $this->santri = Santri::create([
            'id_santri' => 'SAN-991',
            'nama' => 'Ahmad Fawaid',
            'no_induk' => 'NIS-2024-991',
            'no_rm' => 'RM-0991',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'Asrama Al-Ghazali',
            'kamar' => '05',
            'status' => SantriStatus::Aktif,
        ]);

        $this->pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-20261021-991',
            'nomor_antrean' => 12,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => PelayananType::RawatJalan,
            'status' => PendaftaranStatus::SelesaiPemeriksaan,
            'tanggal_daftar' => '2026-10-21',
            'jam_daftar' => '08:00:00',
        ]);

        $this->pemeriksaan = Pemeriksaan::create([
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'keluhan' => 'Demam tinggi, pilek',
            'diagnosa' => 'Febris Akut',
            'keputusan_akhir' => 'RAWAT_JALAN',
            'status_obat' => 'TIDAK_ADA_RESEP',
            'tanggal_pemeriksaan' => '2026-10-21',
            'diperiksa_oleh' => $this->kasir->id_user,
            'created_by' => $this->kasir->id_user,
        ]);
    }

    public function test_refund_surat_berhasil_pada_pembayaran_lunas_dan_surat_otomatis_batal(): void
    {
        // 1. Buat surat izin pulang resmi
        /** @var Surat $surat */
        $surat = Surat::create([
            'no_surat' => 'SKP-20261021-0012',
            'asal_data' => 'PEMERIKSAAN',
            'id_santri' => $this->santri->id_santri,
            'id_pemeriksaan' => $this->pemeriksaan->id_pemeriksaan,
            'jenis_surat' => 'PULANG',
            'tujuan' => 'Rumah Orang Tua',
            'status' => 'DISETUJUI',
            'tanggal_surat' => Carbon::now('Asia/Jakarta'),
            'dibuat_oleh' => $this->kasir->id_user,
            'created_by' => $this->kasir->id_user,
        ]);

        // 2. Buat pembayaran LUNAS yang menagih biaya registrasi + biaya surat
        /** @var Pembayaran $pembayaran */
        $pembayaran = Pembayaran::create([
            'no_pembayaran' => 'INV-20261021-0012',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_pemeriksaan' => $this->pemeriksaan->id_pemeriksaan,
            'id_surat' => $surat->id_surat,
            'biaya_pendaftaran' => 5000.00,
            'biaya_tindakan' => 0.00,
            'biaya_rawat_inap' => 0.00,
            'biaya_surat' => 5000.00,
            'biaya_lain' => 0.00,
            'diskon' => 0.00,
            'grand_total' => 10000.00,
            'total_bayar' => 10000.00,
            'status' => PembayaranStatus::Lunas->value,
            'tanggal_bayar' => Carbon::now('Asia/Jakarta'),
            'kasir' => $this->kasir->id_user,
            'catatan' => 'Pembayaran lunas loket kasir',
        ]);

        PembayaranDetail::create([
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'nama_biaya' => 'Biaya Registrasi Pendaftaran',
            'qty' => 1,
            'harga' => 5000.00,
            'subtotal' => 5000.00,
            'keterangan' => 'REGISTRASI',
        ]);

        PembayaranDetail::create([
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'nama_biaya' => 'Biaya Penerbitan Surat Resmi (1 Dokumen)',
            'qty' => 1,
            'harga' => 5000.00,
            'subtotal' => 5000.00,
            'keterangan' => 'SURAT',
        ]);

        // 3. Kasir memproses refund biaya surat (karena santri tidak jadi pulang)
        $response = $this->actingAs($this->kasir)->post(route('pembayaran.refund_surat', $pembayaran->id_pembayaran), [
            'nominal_refund' => 5000.00,
            'alasan' => 'Santri tidak jadi pulang, dirawat di poskestren',
        ]);

        $response->assertRedirect(route('pembayaran.show', $pembayaran->id_pembayaran));
        $response->assertSessionHas('success');

        // 4. Pastikan surat otomatis BATAL
        $surat->refresh();
        $this->assertSame('BATAL', $surat->status);
        $this->assertStringContainsString('DIBATALKAN KASIR', (string) $surat->isi_surat);
        $this->assertStringContainsString('Santri tidak jadi pulang', (string) $surat->isi_surat);

        // 5. Pastikan pembayaran kasir ter-update secara akurat
        $pembayaran->refresh();
        $this->assertEquals(0.00, (float) $pembayaran->biaya_surat);
        $this->assertEquals(5000.00, (float) $pembayaran->grand_total);
        $this->assertEquals(5000.00, (float) $pembayaran->total_bayar);
        $this->assertStringContainsString('REFUND SURAT Rp 5.000', (string) $pembayaran->catatan);
        $this->assertStringContainsString('Santri tidak jadi pulang', (string) $pembayaran->catatan);

        // 6. Pastikan rincian item pembayaran_detail surat diperbarui
        $detailSurat = PembayaranDetail::where('id_pembayaran', $pembayaran->id_pembayaran)
            ->where(function ($q): void {
                $q->where('keterangan', 'SURAT')->orWhere('nama_biaya', 'like', '%Surat%');
            })
            ->first();

        $this->assertNotNull($detailSurat);
        $this->assertEquals(0.00, (float) $detailSurat->subtotal);
        $this->assertStringContainsString('REFUND', $detailSurat->nama_biaya);
        $this->assertStringContainsString('DIBATALKAN', $detailSurat->nama_biaya);

        // 7. Log aktivitas kasir tercatat
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'KASIR',
            'modul' => 'KASIR',
        ]);
    }

    public function test_refund_surat_by_harga_parsial(): void
    {
        /** @var Surat $surat */
        $surat = Surat::create([
            'no_surat' => 'SKP-20261021-0013',
            'asal_data' => 'PEMERIKSAAN',
            'id_santri' => $this->santri->id_santri,
            'id_pemeriksaan' => $this->pemeriksaan->id_pemeriksaan,
            'jenis_surat' => 'PULANG',
            'status' => 'DISETUJUI',
            'tanggal_surat' => Carbon::now('Asia/Jakarta'),
            'dibuat_oleh' => $this->kasir->id_user,
            'created_by' => $this->kasir->id_user,
        ]);

        /** @var Pembayaran $pembayaran */
        $pembayaran = Pembayaran::create([
            'no_pembayaran' => 'INV-20261021-0013',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_pemeriksaan' => $this->pemeriksaan->id_pemeriksaan,
            'id_surat' => $surat->id_surat,
            'biaya_pendaftaran' => 5000.00,
            'biaya_surat' => 10000.00, // Misal tarif surat khusus Rp 10.000
            'grand_total' => 15000.00,
            'total_bayar' => 15000.00,
            'status' => PembayaranStatus::Lunas->value,
            'tanggal_bayar' => Carbon::now('Asia/Jakarta'),
            'kasir' => $this->kasir->id_user,
        ]);

        PembayaranDetail::create([
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'nama_biaya' => 'Biaya Penerbitan Surat Khusus (2 Dokumen)',
            'qty' => 2,
            'harga' => 5000.00,
            'subtotal' => 10000.00,
            'keterangan' => 'SURAT',
        ]);

        // Refund sebagian "by harga": misal refund Rp 5.000 dari Rp 10.000
        $response = $this->actingAs($this->kasir)->post(route('pembayaran.refund_surat', $pembayaran->id_pembayaran), [
            'nominal_refund' => 5000.00,
            'alasan' => 'Batal 1 lembar surat pulang',
        ]);

        $response->assertRedirect(route('pembayaran.show', $pembayaran->id_pembayaran));

        $pembayaran->refresh();
        $this->assertEquals(5000.00, (float) $pembayaran->biaya_surat);
        $this->assertEquals(10000.00, (float) $pembayaran->grand_total);
        $this->assertEquals(10000.00, (float) $pembayaran->total_bayar);

        $surat->refresh();
        $this->assertSame('BATAL', $surat->status);
    }

    public function test_refund_surat_pada_tagihan_belum_lunas(): void
    {
        /** @var Surat $surat */
        $surat = Surat::create([
            'no_surat' => 'SKP-20261021-0014',
            'asal_data' => 'PEMERIKSAAN',
            'id_santri' => $this->santri->id_santri,
            'id_pemeriksaan' => $this->pemeriksaan->id_pemeriksaan,
            'jenis_surat' => 'PULANG',
            'status' => 'DISETUJUI',
            'tanggal_surat' => Carbon::now('Asia/Jakarta'),
            'dibuat_oleh' => $this->kasir->id_user,
            'created_by' => $this->kasir->id_user,
        ]);

        /** @var Pembayaran $pembayaran */
        $pembayaran = Pembayaran::create([
            'no_pembayaran' => 'PAY-0014',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_pemeriksaan' => $this->pemeriksaan->id_pemeriksaan,
            'id_surat' => $surat->id_surat,
            'biaya_pendaftaran' => 5000.00,
            'biaya_surat' => 5000.00,
            'grand_total' => 10000.00,
            'total_bayar' => 0.00,
            'status' => PembayaranStatus::BelumLunas->value,
            'kasir' => null,
        ]);

        PembayaranDetail::create([
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'nama_biaya' => 'Biaya Penerbitan Surat Resmi',
            'qty' => 1,
            'harga' => 5000.00,
            'subtotal' => 5000.00,
            'keterangan' => 'SURAT',
        ]);

        $response = $this->actingAs($this->kasir)->post(route('pembayaran.refund_surat', $pembayaran->id_pembayaran), [
            'nominal_refund' => 5000.00,
            'alasan' => 'Dibatalkan sebelum pelunasan kasir',
        ]);

        $response->assertRedirect(route('pembayaran.show', $pembayaran->id_pembayaran));

        $pembayaran->refresh();
        $this->assertEquals(0.00, (float) $pembayaran->biaya_surat);
        $this->assertEquals(5000.00, (float) $pembayaran->grand_total);
        $this->assertEquals(0.00, (float) $pembayaran->total_bayar);

        $surat->refresh();
        $this->assertSame('BATAL', $surat->status);
    }

    public function test_refund_surat_gagal_jika_nominal_melebihi_biaya_surat(): void
    {
        /** @var Pembayaran $pembayaran */
        $pembayaran = Pembayaran::create([
            'no_pembayaran' => 'INV-20261021-0015',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'biaya_pendaftaran' => 5000.00,
            'biaya_surat' => 5000.00,
            'grand_total' => 10000.00,
            'total_bayar' => 10000.00,
            'status' => PembayaranStatus::Lunas->value,
            'kasir' => $this->kasir->id_user,
        ]);

        PembayaranDetail::create([
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'nama_biaya' => 'Biaya Penerbitan Surat Resmi',
            'qty' => 1,
            'harga' => 5000.00,
            'subtotal' => 5000.00,
            'keterangan' => 'SURAT',
        ]);

        $response = $this->actingAs($this->kasir)->post(route('pembayaran.refund_surat', $pembayaran->id_pembayaran), [
            'nominal_refund' => 10000.00, // Melebihi Rp 5.000
            'alasan' => 'Mencoba refund berlebih',
        ]);

        $response->assertSessionHasErrors(['nominal_refund']);

        $pembayaran->refresh();
        $this->assertEquals(5000.00, (float) $pembayaran->biaya_surat);
        $this->assertEquals(10000.00, (float) $pembayaran->grand_total);
    }

    public function test_refund_surat_gagal_jika_tidak_ada_biaya_surat(): void
    {
        /** @var Pembayaran $pembayaran */
        $pembayaran = Pembayaran::create([
            'no_pembayaran' => 'INV-20261021-0016',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'biaya_pendaftaran' => 5000.00,
            'biaya_surat' => 0.00,
            'grand_total' => 5000.00,
            'total_bayar' => 5000.00,
            'status' => PembayaranStatus::Lunas->value,
            'kasir' => $this->kasir->id_user,
        ]);

        $response = $this->actingAs($this->kasir)->post(route('pembayaran.refund_surat', $pembayaran->id_pembayaran), [
            'nominal_refund' => 5000.00,
            'alasan' => 'Mencoba refund tanpa biaya surat',
        ]);

        $response->assertSessionHasErrors(['nominal_refund']);
    }

    public function test_refund_surat_via_json_api(): void
    {
        /** @var Surat $surat */
        $surat = Surat::create([
            'no_surat' => 'SKP-20261021-0017',
            'asal_data' => 'PEMERIKSAAN',
            'id_santri' => $this->santri->id_santri,
            'id_pemeriksaan' => $this->pemeriksaan->id_pemeriksaan,
            'jenis_surat' => 'PULANG',
            'status' => 'DISETUJUI',
            'tanggal_surat' => Carbon::now('Asia/Jakarta'),
            'dibuat_oleh' => $this->kasir->id_user,
            'created_by' => $this->kasir->id_user,
        ]);

        /** @var Pembayaran $pembayaran */
        $pembayaran = Pembayaran::create([
            'no_pembayaran' => 'INV-20261021-0017',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_pemeriksaan' => $this->pemeriksaan->id_pemeriksaan,
            'id_surat' => $surat->id_surat,
            'biaya_pendaftaran' => 5000.00,
            'biaya_surat' => 5000.00,
            'grand_total' => 10000.00,
            'total_bayar' => 10000.00,
            'status' => PembayaranStatus::Lunas->value,
            'kasir' => $this->kasir->id_user,
        ]);

        PembayaranDetail::create([
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'nama_biaya' => 'Biaya Penerbitan Surat',
            'qty' => 1,
            'harga' => 5000.00,
            'subtotal' => 5000.00,
            'keterangan' => 'SURAT',
        ]);

        $response = $this->actingAs($this->kasir)->postJson(route('pembayaran.refund_surat', $pembayaran->id_pembayaran), [
            'nominal_refund' => 5000.00,
            'alasan' => 'AJAX request refund',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => true,
        ]);
        $response->assertJsonPath('data.nominal_refund', 5000);
        $response->assertJsonPath('data.biaya_surat_akhir', 0);
        $response->assertJsonPath('data.grand_total_akhir', 5000);

        $surat->refresh();
        $this->assertSame('BATAL', $surat->status);
    }

    public function test_akses_refund_dibatasi_hanya_untuk_role_kasir_dan_admin(): void
    {
        /** @var Pembayaran $pembayaran */
        $pembayaran = Pembayaran::create([
            'no_pembayaran' => 'INV-20261021-0018',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'biaya_pendaftaran' => 5000.00,
            'biaya_surat' => 5000.00,
            'grand_total' => 10000.00,
            'total_bayar' => 10000.00,
            'status' => PembayaranStatus::Lunas->value,
            'kasir' => $this->kasir->id_user,
        ]);

        // Tamu (Unauthenticated) -> redirect login
        $guestResponse = $this->post(route('pembayaran.refund_surat', $pembayaran->id_pembayaran), [
            'nominal_refund' => 5000.00,
        ]);
        $guestResponse->assertRedirect(route('login'));

        // Role Apoteker (Unauthorized untuk Kasir) -> 403 Forbidden
        $unauthorizedResponse = $this->actingAs($this->apotekerUser)->post(route('pembayaran.refund_surat', $pembayaran->id_pembayaran), [
            'nominal_refund' => 5000.00,
        ]);
        $unauthorizedResponse->assertStatus(403);
    }

    public function test_refund_buttons_hidden_and_double_refund_blocked_when_already_refunded(): void
    {
        /** @var Pembayaran $pembayaran */
        $pembayaran = Pembayaran::create([
            'no_pembayaran' => 'INV-20261021-0099',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'biaya_pendaftaran' => 0.00,
            'biaya_surat' => 10000.00,
            'grand_total' => 10000.00,
            'total_bayar' => 10000.00,
            'status' => 'REFUND',
            'catatan' => '[REFUND OTOMATIS KARENA SURAT DIBATALKAN]',
            'kasir' => $this->kasir->id_user,
        ]);

        PembayaranDetail::create([
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'nama_biaya' => 'Biaya Administrasi Surat Resmi',
            'qty' => 1,
            'harga' => 10000.00,
            'subtotal' => 10000.00,
            'keterangan' => 'SURAT',
        ]);

        $showResponse = $this->actingAs($this->kasir)->get(route('pembayaran.show', $pembayaran->id_pembayaran));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('DIBATALKAN / REFUND');
        $showResponse->assertSee('Sudah Direfund');
        $showResponse->assertDontSee('openModalRefundSurat()');

        $doubleRefundResponse = $this->actingAs($this->kasir)->post(route('pembayaran.refund_surat', $pembayaran->id_pembayaran), [
            'nominal_refund' => 10000.00,
            'alasan' => 'Mencoba refund ganda',
        ]);
        $doubleRefundResponse->assertSessionHasErrors(['nominal_refund']);
    }

    public function test_refund_button_disabled_when_belum_lunas_and_active_only_when_lunas_not_refunded(): void
    {
        /** @var Surat $surat */
        $surat = Surat::create([
            'no_surat' => 'SKP-20261021-0101',
            'asal_data' => 'PEMERIKSAAN',
            'id_santri' => $this->santri->id_santri,
            'id_pemeriksaan' => $this->pemeriksaan->id_pemeriksaan,
            'jenis_surat' => 'PULANG',
            'tujuan' => 'Rumah Orang Tua',
            'status' => 'DISETUJUI',
            'tanggal_surat' => Carbon::now('Asia/Jakarta'),
            'dibuat_oleh' => $this->kasir->id_user,
            'created_by' => $this->kasir->id_user,
        ]);

        // 1. Tagihan BELUM_LUNAS dengan biaya surat > 0 -> tombol refund tampil nonaktif (disabled), modal tidak dirender
        /** @var Pembayaran $belumLunas */
        $belumLunas = Pembayaran::create([
            'no_pembayaran' => 'INV-20261021-0101',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_pemeriksaan' => $this->pemeriksaan->id_pemeriksaan,
            'id_surat' => $surat->id_surat,
            'biaya_pendaftaran' => 5000.00,
            'biaya_surat' => 5000.00,
            'grand_total' => 10000.00,
            'total_bayar' => 0.00,
            'status' => PembayaranStatus::BelumLunas->value,
        ]);

        PembayaranDetail::create([
            'id_pembayaran' => $belumLunas->id_pembayaran,
            'nama_biaya' => 'Biaya Penerbitan Surat Resmi (1 Dokumen)',
            'qty' => 1,
            'harga' => 5000.00,
            'subtotal' => 5000.00,
            'keterangan' => 'SURAT',
        ]);

        $resBelumLunas = $this->actingAs($this->kasir)->get(route('pembayaran.show', $belumLunas->id_pembayaran));
        $resBelumLunas->assertStatus(200);
        $resBelumLunas->assertSee('Refund Biaya Surat');
        $resBelumLunas->assertSee('Refund hanya dapat dilakukan setelah tagihan dibayar (LUNAS).');
        $resBelumLunas->assertSee('aria-disabled="true"', false);
        $resBelumLunas->assertDontSee('openModalRefundSurat()');
        $resBelumLunas->assertDontSee('DIBATALKAN / REFUND');

        // 2. Tagihan LUNAS (belum direfund) -> tombol refund aktif dan modal tersedia
        $belumLunas->update([
            'status' => PembayaranStatus::Lunas->value,
            'total_bayar' => 10000.00,
            'tanggal_bayar' => Carbon::now('Asia/Jakarta'),
            'kasir' => $this->kasir->id_user,
        ]);

        $resLunas = $this->actingAs($this->kasir)->get(route('pembayaran.show', $belumLunas->id_pembayaran));
        $resLunas->assertStatus(200);
        $resLunas->assertSee('openModalRefundSurat()');
        $resLunas->assertSee('Refund Biaya Surat (Batal Pulang)');

        // 3. Tagihan LUNAS setelah refund sebagian surat (catatan REFUND SURAT, biaya_surat = 0) -> tombol refund nonaktif
        $this->actingAs($this->kasir)->post(route('pembayaran.refund_surat', $belumLunas->id_pembayaran), [
            'nominal_refund' => 5000.00,
            'alasan' => 'Pasien batal pulang',
        ])->assertRedirect();

        $resAfterRefund = $this->actingAs($this->kasir)->get(route('pembayaran.show', $belumLunas->id_pembayaran));
        $resAfterRefund->assertStatus(200);
        $resAfterRefund->assertSee('Refund Biaya Surat (Sudah Direfund)');
        $resAfterRefund->assertSee('DIBATALKAN / REFUND');
        $resAfterRefund->assertDontSee('openModalRefundSurat()');
    }
}
