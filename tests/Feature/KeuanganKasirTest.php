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
use App\Models\Pembayaran;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\TransaksiKeuangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KeuanganKasirTest extends TestCase
{
    use RefreshDatabase;

    protected User $kasir;
    protected User $admin;
    protected Santri $santri;
    protected Pendaftaran $pendaftaran;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create([
            'nama_klinik' => 'POSKESTREN DARUL ULUM',
            'biaya_pendaftaran' => 5000.00,
        ]);

        $this->kasir = User::create([
            'username' => 'kasir_santri',
            'nama_lengkap' => 'Petugas Kasir',
            'password' => Hash::make('password123'),
            'role' => UserRole::Fo,
            'status' => UserStatus::Aktif,
        ]);

        $this->admin = User::create([
            'username' => 'admin_santri',
            'nama_lengkap' => 'Super Administrator',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $this->santri = Santri::create([
            'id_santri' => 'SAN-1001',
            'nama' => 'Ahmad Fauzi',
            'no_induk' => 'NIS-1001',
            'no_rm' => 'RM-1001',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'Sunan Ampel',
            'kamar' => 'Kamar A-01',
            'status' => SantriStatus::Aktif,
        ]);

        $this->pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-20261124-0001',
            'id_santri' => $this->santri->id_santri,
            'tanggal_daftar' => '2026-11-24',
            'jam_daftar' => '08:00:00',
            'jenis_pelayanan' => PelayananType::RawatJalan->value,
            'status' => PendaftaranStatus::Selesai->value,
            'keluhan_awal' => 'Demam dan pusing',
            'petugas' => $this->kasir->id_user,
        ]);
    }

    public function test_tombol_kelola_keuangan_menggantikan_sistem_kasir_online(): void
    {
        $response = $this->actingAs($this->kasir)->get(route('pembayaran.index'));

        $response->assertStatus(200);
        $response->assertSee('Kelola Keuangan');
        $response->assertSee(route('keuangan.index'));
        $response->assertDontSee('Sistem Kasir Online');
    }

    public function test_akses_keuangan_dan_buku_kas(): void
    {
        $response = $this->actingAs($this->kasir)->get(route('keuangan.index'));

        $response->assertStatus(200);
        $response->assertSee('Kelola Keuangan &amp; Arus Kas', false);
        $response->assertSee('Saldo Kas Bersih');
        $response->assertSee('Total Uang Masuk');
        $response->assertSee('Total Uang Keluar');
        $response->assertSee('Catat Uang Masuk');
        $response->assertSee('Catat Uang Keluar');
    }

    public function test_catat_uang_masuk_manual(): void
    {
        $payload = [
            'jenis' => 'MASUK',
            'kategori' => 'INFAQ_SEDEKAH',
            'nama_transaksi' => 'Infaq Donatur Operasional Klinik',
            'nominal' => 250000,
            'tanggal_transaksi' => Carbon::today()->toDateString(),
            'metode_pembayaran' => 'TUNAI',
            'penerima_penyetor' => 'H. Mukhlis',
            'keterangan' => 'Donasi kas operasional',
        ];

        $response = $this->actingAs($this->kasir)->post(route('keuangan.store'), $payload);

        $response->assertRedirect(route('keuangan.index', ['tab' => 'masuk']));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('transaksi_keuangan', [
            'jenis' => 'MASUK',
            'sumber' => 'MANUAL',
            'kategori' => 'INFAQ_SEDEKAH',
            'nominal' => 250000.00,
            'nama_transaksi' => 'Infaq Donatur Operasional Klinik',
            'penerima_penyetor' => 'H. Mukhlis',
        ]);
    }

    public function test_catat_uang_keluar_manual(): void
    {
        $payload = [
            'jenis' => 'KELUAR',
            'kategori' => 'OPERASIONAL_KLINIK',
            'nama_transaksi' => 'Beli ATK dan Kertas Resep Kasir',
            'nominal' => 45000,
            'tanggal_transaksi' => Carbon::today()->toDateString(),
            'metode_pembayaran' => 'TUNAI',
            'penerima_penyetor' => 'Toko Barokah',
            'keterangan' => 'Kertas A4 dan tinta printer',
        ];

        $response = $this->actingAs($this->kasir)->post(route('keuangan.store'), $payload);

        $response->assertRedirect(route('keuangan.index', ['tab' => 'keluar']));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('transaksi_keuangan', [
            'jenis' => 'KELUAR',
            'sumber' => 'MANUAL',
            'kategori' => 'OPERASIONAL_KLINIK',
            'nominal' => 45000.00,
            'nama_transaksi' => 'Beli ATK dan Kertas Resep Kasir',
            'penerima_penyetor' => 'Toko Barokah',
        ]);
    }

    public function test_pembayaran_pasien_lunas_otomatis_tercatat_di_transaksi_keuangan(): void
    {
        $pembayaran = Pembayaran::create([
            'no_pembayaran' => 'PAY-20261124-0001',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'biaya_pendaftaran' => 5000.00,
            'biaya_tindakan' => 20000.00,
            'biaya_lain' => 15000.00,
            'grand_total' => 40000.00,
            'status' => PembayaranStatus::BelumLunas->value,
        ]);

        $response = $this->actingAs($this->kasir)->post(route('pembayaran.bayar', $pembayaran->id_pembayaran), [
            'metode_pembayaran' => 'TUNAI',
            'jumlah_bayar' => 50000,
        ]);

        $response->assertRedirect();
        $pembayaran->refresh();
        $this->assertEquals('LUNAS', (string) $pembayaran->status);

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'jenis' => 'MASUK',
            'sumber' => 'OTOMATIS',
            'kategori' => 'PELAYANAN_PASIEN',
        ]);
    }

    public function test_proteksi_hapus_transaksi_otomatis_kasir(): void
    {
        $pembayaran = Pembayaran::create([
            'no_pembayaran' => 'PAY-20261124-0002',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'biaya_pendaftaran' => 5000.00,
            'grand_total' => 5000.00,
            'status' => PembayaranStatus::Lunas->value,
        ]);

        $trxOtomatis = TransaksiKeuangan::recordIncomeFromPembayaran($pembayaran, $this->kasir->id_user);

        $response = $this->actingAs($this->kasir)->delete(route('keuangan.destroy', $trxOtomatis->id_transaksi));

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('transaksi_keuangan', [
            'id_transaksi' => $trxOtomatis->id_transaksi,
            'deleted_at' => null,
        ]);
    }

    public function test_hapus_transaksi_manual_berhasil(): void
    {
        $trxManual = TransaksiKeuangan::create([
            'kode_transaksi' => TransaksiKeuangan::generateKodeTransaksi('KELUAR'),
            'jenis' => 'KELUAR',
            'sumber' => 'MANUAL',
            'kategori' => 'OPERASIONAL_KLINIK',
            'nama_transaksi' => 'Biaya Kurir Paket',
            'nominal' => 15000,
            'tanggal_transaksi' => Carbon::today(),
            'metode_pembayaran' => 'TUNAI',
            'id_user' => $this->kasir->id_user,
        ]);

        $response = $this->actingAs($this->kasir)->delete(route('keuangan.destroy', $trxManual->id_transaksi));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertSoftDeleted('transaksi_keuangan', [
            'id_transaksi' => $trxManual->id_transaksi,
        ]);
    }

    public function test_cetak_rekap_keuangan(): void
    {
        TransaksiKeuangan::create([
            'kode_transaksi' => TransaksiKeuangan::generateKodeTransaksi('MASUK'),
            'jenis' => 'MASUK',
            'sumber' => 'MANUAL',
            'kategori' => 'INFAQ_SEDEKAH',
            'nama_transaksi' => 'Infaq Santri',
            'nominal' => 100000,
            'tanggal_transaksi' => Carbon::today(),
            'metode_pembayaran' => 'TUNAI',
            'id_user' => $this->kasir->id_user,
        ]);

        $response = $this->actingAs($this->kasir)->get(route('keuangan.cetak_rekap'));

        $response->assertStatus(200);
        $response->assertSee('LAPORAN ARUS KAS &amp; BUKU KEUANGAN', false);
        $response->assertSee('Infaq Santri');
        $response->assertSee('100.000');
    }

    public function test_tarif_kamar_nol_tetap_terhitung_durasi_tapi_biaya_gratis(): void
    {
        Pengaturan::query()->update(['biaya_rawat_inap' => 0.00]);

        $rawatInap = \App\Models\RawatInap::create([
            'no_rawat_inap' => 'RI-20261127-0099',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'asal' => 'PENDAFTARAN',
            'kamar' => 'Kamar Shofa',
            'tempat_tidur' => 'Bed 1',
            'tanggal_masuk' => Carbon::now('Asia/Jakarta')->subHours(20),
            'status' => 'DIRAWAT',
            'penanggung_jawab' => $this->kasir->id_user,
            'created_by' => $this->kasir->id_user,
        ]);

        $tagihan = app(\App\Services\BillingService::class)->hitungTotalTagihan($this->pendaftaran->id_pendaftaran);

        $this->assertEquals(0.00, $tagihan['biaya_rawat_inap']);
        $this->assertGreaterThanOrEqual(1, $tagihan['durasi_inap_hari']);
        $kamarItem = collect($tagihan['items'])->firstWhere('kategori', 'KAMAR_INAP');
        $this->assertNotNull($kamarItem);
        $this->assertEquals(0.00, $kamarItem['subtotal']);
    }

    public function test_kasir_menghitung_obat_gratis_dan_berbayar_sesuai_harga_apotek(): void
    {
        $obatGratis = \App\Models\MasterObat::create([
            'kode_obat' => 'OBT-FREE-01',
            'nama_obat' => 'Paracetamol Subsidi',
            'satuan' => 'Tablet',
            'harga_jual' => 0.00,
            'stok' => 50,
            'stok_minimum' => 5,
            'status' => 'AKTIF',
        ]);

        $obatBerbayar = \App\Models\MasterObat::create([
            'kode_obat' => 'OBT-PAID-01',
            'nama_obat' => 'Vitamin Khusus',
            'satuan' => 'Botol',
            'harga_jual' => 7500.00,
            'stok' => 20,
            'stok_minimum' => 5,
            'status' => 'AKTIF',
        ]);

        $pembayaran = Pembayaran::create([
            'no_pembayaran' => 'PAY-20261127-0099',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'biaya_pendaftaran' => 5000.00,
            'status' => PembayaranStatus::BelumLunas->value,
        ]);

        $apotek = \App\Models\Apotek::create([
            'no_apotek' => 'APT-20261127-0099',
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'id_santri' => $this->santri->id_santri,
            'status' => 'SELESAI',
            'tanggal_penyerahan' => Carbon::now('Asia/Jakarta'),
            'diserahkan_oleh' => $this->kasir->id_user,
            'created_by' => $this->kasir->id_user,
        ]);

        \App\Models\ApotekDetail::create([
            'id_apotek' => $apotek->id_apotek,
            'id_obat' => $obatGratis->id_obat,
            'qty' => 3,
            'aturan_pakai' => '3x1',
        ]);

        \App\Models\ApotekDetail::create([
            'id_apotek' => $apotek->id_apotek,
            'id_obat' => $obatBerbayar->id_obat,
            'qty' => 2,
            'aturan_pakai' => '1x1',
        ]);

        $tagihan = app(\App\Services\BillingService::class)->hitungTotalTagihan($this->pendaftaran->id_pendaftaran);

        $this->assertEquals(15000.00, $tagihan['biaya_obat']);
        $this->assertEquals(20000.00, $tagihan['grand_total']);
    }
}
