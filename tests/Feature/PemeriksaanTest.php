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
use App\Models\MasterPenyakit;
use App\Models\MasterTindakan;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\RawatInap;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PemeriksaanTest extends TestCase
{
    use RefreshDatabase;

    protected User $dokter;
    protected User $perawat;
    protected User $admin;
    protected User $fo;
    protected User $apoteker;
    protected Santri $santri;
    protected MasterPenyakit $penyakit;
    protected MasterTindakan $tindakan;
    protected MasterObat $obat;
    protected Pendaftaran $pendaftaran;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create([
            'nama_klinik' => 'POSKESTREN DARUL ULUM',
            'biaya_pendaftaran' => 5000.00,
        ]);

        $this->dokter = User::create([
            'username' => 'dr_fauzi',
            'nama_lengkap' => 'dr. Ahmad Fauzi',
            'password' => Hash::make('password123'),
            'role' => UserRole::Dokter,
            'status' => UserStatus::Aktif,
        ]);

        $this->perawat = User::create([
            'username' => 'perawat_siti',
            'nama_lengkap' => 'Siti Nurhaliza, S.Kep',
            'password' => Hash::make('password123'),
            'role' => UserRole::Perawat,
            'status' => UserStatus::Aktif,
        ]);

        $this->admin = User::create([
            'username' => 'admin_klinik',
            'nama_lengkap' => 'Administrator',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $this->fo = User::create([
            'username' => 'fo_petugas',
            'nama_lengkap' => 'Petugas Front Office',
            'password' => Hash::make('password123'),
            'role' => UserRole::Fo,
            'status' => UserStatus::Aktif,
        ]);

        $this->apoteker = User::create([
            'username' => 'apoteker_user',
            'nama_lengkap' => 'Apoteker Farmasi',
            'password' => Hash::make('password123'),
            'role' => UserRole::Apoteker,
            'status' => UserStatus::Aktif,
        ]);

        $this->santri = Santri::create([
            'id_santri' => 'SAN-001',
            'nama' => 'Muhammad Wildan',
            'no_induk' => 'NIS-2024-001',
            'no_rm' => 'RM-0001',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'Asrama Al-Ghazali',
            'kamar' => 'Kamar 05',
            'kelas' => '12 IPA 1',
            'status' => SantriStatus::Aktif,
            'alergi' => 'Amoxicillin',
        ]);

        $this->penyakit = MasterPenyakit::create([
            'kode_icd' => 'A09',
            'nama_penyakit' => 'Gastroenteritis and colitis of unspecified origin',
            'kategori' => 'Infeksi Saluran Pencernaan',
        ]);

        $this->tindakan = MasterTindakan::create([
            'nama_tindakan' => 'Pemeriksaan Dokter & Injeksi Ranitidin',
            'harga' => 25000.00,
            'tarif' => 25000.00,
            'status' => 'AKTIF',
        ]);

        $this->obat = MasterObat::create([
            'kode_obat' => 'OBT-001',
            'nama_obat' => 'Paracetamol 500mg',
            'kategori' => 'Analgesik / Antipiretik',
            'satuan' => 'Tablet',
            'stok' => 100,
            'stok_minimum' => 10,
            'harga_beli' => 500.00,
            'harga_jual' => 1000.00,
        ]);

        $this->pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-20261018-001',
            'nomor_antrean' => 1,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => PelayananType::RawatJalan,
            'keluhan_awal' => 'Demam dan diare sejak semalam',
            'status' => PendaftaranStatus::MenungguPemeriksaan,
            'tanggal_daftar' => \Carbon\Carbon::now('Asia/Jakarta')->toDateString(),
            'jam_daftar' => '08:00:00',
            'petugas' => $this->fo->id_user,
        ]);
    }

    public function test_dokter_can_access_pemeriksaan_index_and_see_patient_queue(): void
    {
        $response = $this->actingAs($this->dokter)->get(route('pemeriksaan.index'));

        $response->assertStatus(200);
        $response->assertSee('Muhammad Wildan');
        $response->assertSee('Demam dan diare sejak semalam');
    }

    public function test_non_medical_staff_is_forbidden_from_pemeriksaan(): void
    {
        $response = $this->actingAs($this->fo)->get(route('pemeriksaan.index'));
        $response->assertStatus(403);

        $responseApoteker = $this->actingAs($this->apoteker)->get(route('pemeriksaan.index'));
        $responseApoteker->assertStatus(403);
    }

    public function test_dokter_can_view_pemeriksaan_create_form(): void
    {
        $response = $this->actingAs($this->dokter)->get(route('pemeriksaan.create', $this->pendaftaran->id_pendaftaran));

        $response->assertStatus(200);
        $response->assertSee('Muhammad Wildan');
        $response->assertSee('Amoxicillin'); // riwayat alergi should be visible
        $response->assertSee('Gastroenteritis');
    }

    public function test_dokter_can_submit_examination_and_auto_triggers_flow(): void
    {
        $payload = [
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'tekanan_darah' => '120/80',
            'nadi' => 82,
            'suhu' => 37.8,
            'respirasi' => 20,
            'keluhan_utama' => 'Mual muntah disertai pusing berputar',
            'anamnesa' => 'Pasien mengonsumsi makanan pedas kemarin sore',
            'id_penyakit' => $this->penyakit->id_penyakit,
            'id_tindakan' => $this->tindakan->id_tindakan,
            'resep_obat' => json_encode([
                [
                    'id_obat' => $this->obat->id_obat,
                    'nama_obat' => $this->obat->nama_obat,
                    'jumlah' => 10,
                    'aturan_pakai' => '3x1 sesudah makan',
                ],
            ]),
            'keputusan_akhir' => 'RAWAT_JALAN',
            'catatan_dokter' => 'Banyak minum air putih hangat dan hindari pedas',
        ];

        $response = $this->actingAs($this->dokter)->post(route('pemeriksaan.store'), $payload);

        $response->assertRedirect();

        // 1. Pemeriksaan record saved
        $this->assertDatabaseHas('pemeriksaan', [
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'diperiksa_oleh' => $this->dokter->id_user,
            'tekanan_darah' => '120/80',
            'nadi' => 82,
            'suhu' => 37.8,
            'respirasi' => 20,
            'id_penyakit' => $this->penyakit->id_penyakit,
            'id_tindakan' => $this->tindakan->id_tindakan,
            'keputusan_akhir' => 'RAWAT_JALAN',
        ]);

        // 2. Pendaftaran status updated to SELESAI_PEMERIKSAAN
        $this->pendaftaran->refresh();
        $this->assertEquals(PendaftaranStatus::SelesaiPemeriksaan->value, $this->pendaftaran->status->value ?? $this->pendaftaran->status);

        // 3. Draft Apotek record automatically generated
        $this->assertDatabaseHas('apotek', [
            'id_santri' => $this->santri->id_santri,
            'status' => 'MENUNGGU',
        ]);

        // 4. Pembayaran detail synchronized with procedure
        $this->assertDatabaseHas('pembayaran_detail', [
            'id_tindakan' => $this->tindakan->id_tindakan,
        ]);
    }

    public function test_dokter_submitting_rawat_inap_automatically_creates_inpatient_record(): void
    {
        $payload = [
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'tekanan_darah' => '110/70',
            'nadi' => 90,
            'suhu' => 39.2,
            'respirasi' => 22,
            'keluhan_utama' => 'Demam tinggi 3 hari dan dehidrasi sedang',
            'anamnesa' => 'Anamnesa mengindikasikan butuh rehidrasi cairan intravena',
            'id_penyakit' => $this->penyakit->id_penyakit,
            'id_tindakan' => $this->tindakan->id_tindakan,
            'keputusan_akhir' => 'RAWAT_INAP',
            'kamar_rawat' => 'Shofa',
            'bed_rawat' => '02',
            'catatan_dokter' => 'Pasien diopname di bangsal Shofa',
        ];

        $response = $this->actingAs($this->dokter)->post(route('pemeriksaan.store'), $payload);

        $response->assertRedirect();

        // Rawat inap record should be automatically created
        $this->assertDatabaseHas('rawat_inap', [
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'kamar' => 'Shofa',
            'tempat_tidur' => '02',
            'status' => 'DIRAWAT',
        ]);

        // Rawat inap initial observation created
        $rawatInap = RawatInap::where('id_pendaftaran', $this->pendaftaran->id_pendaftaran)->first();
        $this->assertNotNull($rawatInap);
        $this->assertDatabaseHas('rawat_inap_observasi', [
            'id_rawat_inap' => $rawatInap->id_rawat_inap,
            'tekanan_darah' => '110/70',
            'suhu' => 39.2,
        ]);
    }

    public function test_pemeriksaan_validation_rejects_missing_required_fields(): void
    {
        $response = $this->actingAs($this->dokter)->post(route('pemeriksaan.store'), []);

        $response->assertSessionHasErrors(['id_pendaftaran']);
    }

    public function test_dokter_can_search_tindakan_and_obat_via_ajax(): void
    {
        // 1. Search tindakan
        $resTindakan = $this->actingAs($this->dokter)
            ->getJson(route('tindakan.search', ['q' => 'Injeksi']));

        $resTindakan->assertStatus(200);
        $resTindakan->assertJsonFragment(['nama_tindakan' => 'Pemeriksaan Dokter & Injeksi Ranitidin']);

        // 2. Search obat
        $resObat = $this->actingAs($this->dokter)
            ->getJson(route('obat.search', ['q' => 'Paracetamol']));

        $resObat->assertStatus(200);
        $resObat->assertJsonFragment(['nama_obat' => 'Paracetamol 500mg']);
    }
}
