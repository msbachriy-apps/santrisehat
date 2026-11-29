<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PelayananType;
use App\Enums\PendaftaranStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Apotek;
use App\Models\ApotekDetail;
use App\Models\MasterObat;
use App\Models\Pembayaran;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\RawatInap;
use App\Models\Santri;
use App\Models\User;
use App\Services\BillingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InpatientBillingApotekTest extends TestCase
{
    use RefreshDatabase;

    protected User $dokter;
    protected Santri $santri;
    protected MasterObat $obat;
    protected Pendaftaran $pendaftaran;
    protected RawatInap $rawatInap;
    protected Pembayaran $pembayaran;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create([
            'nama_klinik' => 'POSKESTREN SANTRISEHAT',
            'biaya_pendaftaran' => 3000.00,
            'biaya_surat' => 5000.00,
            'biaya_rawat_inap' => 50000.00,
        ]);

        $this->dokter = User::create([
            'username' => 'dokter_inpatient',
            'password' => Hash::make('password123'),
            'nama_lengkap' => 'dr. Inpatient Specialist',
            'role' => UserRole::Dokter,
            'status' => UserStatus::Aktif,
        ]);

        $this->santri = Santri::create([
            'id_santri' => 'SAN-INP-001',
            'nama' => 'Santri Rawat Inap Test',
            'no_induk' => '1234567890',
            'no_rm' => 'RM-00099',
            'jenis_kelamin' => 'L',
            'status' => 'AKTIF',
        ]);

        $this->obat = MasterObat::create([
            'kode_obat' => 'OBT-INP-01',
            'nama_obat' => 'Paracetamol 500mg Infus',
            'satuan' => 'Botol',
            'harga_beli' => 15000.00,
            'harga_jual' => 20000.00,
            'stok' => 100,
            'status' => 'AKTIF',
            'created_by' => $this->dokter->id_user,
        ]);

        $this->pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-20261021-991',
            'nomor_antrean' => 991,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => PelayananType::RawatInap->value,
            'status' => PendaftaranStatus::Dirawat->value,
            'keluhan' => 'Demam tinggi butuh infus',
            'tanggal_daftar' => '2026-10-21',
            'jam_daftar' => '09:00:00',
            'petugas' => $this->dokter->id_user,
        ]);

        $this->rawatInap = RawatInap::create([
            'no_rawat_inap' => 'RI-20261021-0881',
            'id_rawat_inap' => 881,
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'asal' => 'PEMERIKSAAN',
            'kamar' => 'Kamar Shofa',
            'tempat_tidur' => 'Bed 01',
            'diagnosa_awal' => 'Febris Akut',
            'status' => 'DIRAWAT',
            'penanggung_jawab' => $this->dokter->id_user,
            'tanggal_masuk' => Carbon::now('Asia/Jakarta')->subHours(30)->toDateTimeString(),
            'created_by' => $this->dokter->id_user,
        ]);

        $this->pembayaran = Pembayaran::create([
            'no_pembayaran' => 'PAY-20261021-991',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_rawat_inap' => $this->rawatInap->id_rawat_inap,
            'biaya_pendaftaran' => 3000.00,
            'biaya_rawat_inap' => 0.00,
            'grand_total' => 3000.00,
            'status' => 'BELUM_LUNAS',
            'created_by' => $this->dokter->id_user,
        ]);
    }

    public function test_inpatient_checkout_with_apotek_records_calculates_without_query_exception(): void
    {
        // Buat record resep apotek rawat inap yang terkait ke id_rawat_inap
        $apotek = Apotek::create([
            'no_apotek' => 'APT-20261021-0881',
            'id_pembayaran' => $this->pembayaran->id_pembayaran,
            'id_rawat_inap' => $this->rawatInap->id_rawat_inap,
            'id_santri' => $this->santri->id_santri,
            'tanggal_penyerahan' => now(),
            'catatan_resep' => 'Infus Paracetamol bangsal',
            'status' => 'SELESAI',
            'diserahkan_oleh' => $this->dokter->id_user,
            'created_by' => $this->dokter->id_user,
        ]);

        ApotekDetail::create([
            'id_apotek' => $apotek->id_apotek,
            'id_obat' => $this->obat->id_obat,
            'qty' => 2,
            'aturan_pakai' => '2 x sehari infus',
            'keterangan' => 'Pemakaian bangsal',
        ]);

        /** @var BillingService $billingService */
        $billingService = app(BillingService::class);

        // 1. Eksekusi hitungTotalTagihan: tidak boleh ada QueryException 1054
        $tagihan = $billingService->hitungTotalTagihan($this->pendaftaran->id_pendaftaran);

        $this->assertIsArray($tagihan);
        $this->assertEquals($this->pendaftaran->id_pendaftaran, $tagihan['id_pendaftaran']);
        // 2 x 20.000 = 40.000 biaya obat
        $this->assertEquals(40000.00, $tagihan['biaya_obat']);
        // 30 jam inap = ceil(30/24) = 2 hari x Rp 50.000 = Rp 100.000
        $this->assertEquals(100000.00, $tagihan['biaya_rawat_inap']);

        // 2. Eksekusi cekKelayakanBayar: tidak boleh ada QueryException 1054
        $kelayakan = $billingService->cekKelayakanBayar($this->pembayaran);
        $this->assertIsArray($kelayakan);
        $this->assertArrayHasKey('badges', $kelayakan);
    }

    public function test_checkout_rawat_inap_route_succeeds_without_unknown_column_exception(): void
    {
        $response = $this->actingAs($this->dokter)->post(
            route('rawat-inap.checkout', $this->rawatInap->id_rawat_inap),
            [
                'hasil_akhir' => 'SEMBUH',
                'catatan_keluar' => 'Pasien telah sembuh.',
            ]
        );

        $response->assertRedirect();
        $this->rawatInap->refresh();
        $this->assertEquals('SELESAI', $this->rawatInap->status);
        $this->assertEquals('SEMBUH', $this->rawatInap->hasil_akhir);

        $this->pembayaran->refresh();
        $this->assertEquals(100000.00, (float) $this->pembayaran->biaya_rawat_inap);
        $this->assertEquals(103000.00, (float) $this->pembayaran->grand_total);
    }
}
