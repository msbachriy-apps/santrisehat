<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PelayananType;
use App\Enums\PendaftaranStatus;
use App\Enums\SantriGender;
use App\Enums\SantriStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Apotek;
use App\Models\MasterObat;
use App\Models\Pembayaran;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\StokKeluar;
use App\Models\StokMasuk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ObatStokKartuTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $apoteker;
    protected User $dokter;
    protected MasterObat $obat;
    protected Santri $santri;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create([
            'nama_klinik' => 'POSKESTREN SANTRISEHAT',
            'biaya_pendaftaran' => 3000.00,
        ]);

        $this->admin = User::create([
            'username' => 'admin_farmasi',
            'nama_lengkap' => 'Admin Farmasi',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $this->apoteker = User::create([
            'username' => 'apt_nurul',
            'nama_lengkap' => 'apt. Nurul Hidayati, S.Farm',
            'password' => Hash::make('password123'),
            'role' => UserRole::Apoteker,
            'status' => UserStatus::Aktif,
        ]);

        $this->dokter = User::create([
            'username' => 'dr_ahmad',
            'nama_lengkap' => 'dr. Ahmad',
            'password' => Hash::make('password123'),
            'role' => UserRole::Dokter,
            'status' => UserStatus::Aktif,
        ]);

        $this->santri = Santri::create([
            'id_santri' => 'SAN-099',
            'nama' => 'Ahmad Muzakki',
            'no_induk' => 'NIS-2024-099',
            'no_rm' => 'RM-0099',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'Asrama Sunan Giri',
            'status' => SantriStatus::Aktif,
        ]);

        $this->obat = MasterObat::create([
            'kode_obat' => 'AMX-500',
            'nama_obat' => 'Amoxicillin 500mg',
            'kategori' => 'Antibiotik',
            'satuan' => 'Kaplet',
            'stok' => 50,
            'stok_minimum' => 15,
            'harga_beli' => 800.00,
            'harga_jual' => 1200.00,
            'lokasi_rak' => 'Rak A-1',
            'status' => 'AKTIF',
        ]);
    }

    public function test_inbound_stok_masuk_increments_stock_and_creates_log(): void
    {
        $payload = [
            'id_obat' => $this->obat->id_obat,
            'tanggal_masuk' => '2026-10-18',
            'jumlah' => 100,
            'no_batch' => 'BATCH-2026-A1',
            'expired_date' => '2028-10-18',
            'supplier' => 'PBF Kimia Farma Trading',
            'keterangan' => 'Pengadaan rutin semester ganjil',
        ];

        $response = $this->actingAs($this->apoteker)->post(route('obat.stok-masuk'), $payload);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Verify database records
        $this->assertDatabaseHas('stok_masuk', [
            'id_obat' => $this->obat->id_obat,
            'jumlah' => 100,
            'no_batch' => 'BATCH-2026-A1',
            'supplier' => 'PBF Kimia Farma Trading',
        ]);

        $this->obat->refresh();
        $this->assertEquals(150, $this->obat->stok);
    }

    public function test_kartu_stok_displays_chronological_ledger_and_running_balance(): void
    {
        // 1. Create Inbound Entry
        StokMasuk::create([
            'id_obat' => $this->obat->id_obat,
            'tanggal_masuk' => '2026-10-10 10:00:00',
            'jumlah' => 50,
            'no_batch' => 'B-01',
            'supplier' => 'Supplier A',
            'petugas' => $this->apoteker->id_user,
        ]);

        // 2. Create Outbound Entry
        StokKeluar::create([
            'id_obat' => $this->obat->id_obat,
            'tanggal_keluar' => '2026-10-12 11:00:00',
            'jumlah' => 10,
            'petugas' => $this->apoteker->id_user,
        ]);

        $response = $this->actingAs($this->apoteker)->get(route('obat.kartu-stok', $this->obat->id_obat));

        $response->assertStatus(200);
        $response->assertSee('Kartu Stok & Riwayat Mutasi');
        $response->assertSee('Amoxicillin 500mg');
        $response->assertSee('B-01');
        $response->assertSee('Supplier A');
    }

    public function test_serahkan_obat_in_apotek_deducts_stock_and_creates_stok_keluar(): void
    {
        // Create registration, exam, and initial payment
        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-20261018-099',
            'nomor_antrean' => 1,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => PelayananType::RawatJalan,
            'keluhan_awal' => 'Infeksi tenggorokan',
            'status' => PendaftaranStatus::SelesaiPemeriksaan,
            'tanggal_daftar' => '2026-10-18',
            'jam_daftar' => '09:00:00',
            'petugas' => $this->admin->id_user,
        ]);

        $pembayaran = Pembayaran::create([
            'no_pembayaran' => 'PAY-20261018-099',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'grand_total' => 20000.00,
            'total_bayar' => 0.00,
            'status' => 'BELUM_LUNAS',
            'created_by' => $this->admin->id_user,
        ]);

        $pemeriksaan = Pemeriksaan::create([
            'no_pemeriksaan' => 'PRX-20261018-099',
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'keluhan' => 'Infeksi tenggorokan',
            'catatan_resep' => json_encode([
                [
                    'id_obat' => $this->obat->id_obat,
                    'qty' => 15,
                    'aturan_pakai' => '3x1 sesudah makan',
                ],
            ]),
            'status_obat' => 'BELUM_DISERAHKAN',
            'keputusan_akhir' => 'RAWAT_JALAN',
            'diperiksa_oleh' => $this->dokter->id_user,
            'created_by' => $this->dokter->id_user,
            'tanggal_pemeriksaan' => now(),
        ]);

        $apotek = Apotek::create([
            'no_apotek' => 'APT-20261018-099',
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'id_pemeriksaan' => $pemeriksaan->id_pemeriksaan,
            'id_santri' => $this->santri->id_santri,
            'tanggal_penyerahan' => now(),
            'catatan_resep' => $pemeriksaan->catatan_resep,
            'status' => 'MENUNGGU',
            'diserahkan_oleh' => $this->dokter->id_user,
            'created_by' => $this->dokter->id_user,
        ]);

        // Apoteker dispenses the medication
        $response = $this->actingAs($this->apoteker)->post(route('apotek.dispense'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'items' => [
                [
                    'id_obat' => $this->obat->id_obat,
                    'qty' => 15,
                    'aturan_pakai' => '3x1 sesudah makan',
                ],
            ],
            'catatan_penyerahan' => 'Habiskan antibiotik sesuai anjuran',
        ]);

        $response->assertRedirect();

        // 1. Master Obat stock decremented: 50 - 15 = 35
        $this->obat->refresh();
        $this->assertEquals(35, $this->obat->stok);

        // 2. Stok keluar log created
        $this->assertDatabaseHas('stok_keluar', [
            'id_obat' => $this->obat->id_obat,
            'jumlah' => 15,
        ]);

        // 3. Status pemeriksaan and apotek updated
        $pemeriksaan->refresh();
        $this->assertEquals('SUDAH_DISERAHKAN', $pemeriksaan->status_obat);

        $apotek->refresh();
        $this->assertEquals('SELESAI', $apotek->status);
    }
}
