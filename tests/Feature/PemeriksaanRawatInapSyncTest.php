<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PelayananType;
use App\Enums\PendaftaranStatus;
use App\Enums\SantriGender;
use App\Enums\SantriStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\MasterKamar;
use App\Models\MasterPenyakit;
use App\Models\MasterTindakan;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\RawatInap;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PemeriksaanRawatInapSyncTest extends TestCase
{
    use RefreshDatabase;

    protected User $dokter;
    protected User $perawat;
    protected Santri $santriPutra;
    protected Santri $santriPutri;
    protected Pendaftaran $pendaftaranPutra;
    protected MasterPenyakit $penyakit;
    protected MasterTindakan $tindakan;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create([
            'nama_klinik' => 'Poskestren Test',
            'alamat' => 'Pamekasan Madura',
            'telepon' => '081234567890',
            'email' => 'poskestren@test.id',
        ]);

        $this->dokter = User::factory()->create([
            'role' => UserRole::Dokter->value,
            'status' => UserStatus::Aktif->value,
        ]);

        $this->perawat = User::factory()->create([
            'role' => UserRole::Perawat->value,
            'status' => UserStatus::Aktif->value,
        ]);

        $this->santriPutra = Santri::create([
            'id_santri' => 'SAN-001',
            'no_induk' => 'NIS-001',
            'no_rm' => 'RM-0001',
            'nama' => 'Ahmad Faiz',
            'jenis_kelamin' => SantriGender::L->value,
            'tanggal_lahir' => '2008-01-01',
            'asrama' => 'Asrama Al-Ghazali',
            'kamar' => '01',
            'status' => SantriStatus::Aktif->value,
        ]);

        $this->santriPutri = Santri::create([
            'id_santri' => 'SAN-002',
            'no_induk' => 'NIS-002',
            'no_rm' => 'RM-0002',
            'nama' => 'Fatimah Zahra',
            'jenis_kelamin' => SantriGender::P->value,
            'tanggal_lahir' => '2009-02-02',
            'asrama' => 'Asrama Khadijah',
            'kamar' => '02',
            'status' => SantriStatus::Aktif->value,
        ]);

        $this->pendaftaranPutra = Pendaftaran::create([
            'no_pendaftaran' => 'REG-TEST-001',
            'nomor_antrean' => 1,
            'id_santri' => $this->santriPutra->id_santri,
            'jenis_pelayanan' => PelayananType::RawatJalan->value,
            'tujuan' => 'PEMERIKSAAN',
            'keluhan_awal' => 'Demam tinggi menggigil 3 hari',
            'status' => PendaftaranStatus::MenungguPemeriksaan->value,
            'tanggal_daftar' => now('Asia/Jakarta')->toDateString(),
            'jam_daftar' => '08:00:00',
            'petugas' => $this->dokter->id_user,
        ]);

        $this->penyakit = MasterPenyakit::create([
            'kode_penyakit' => 'A01.0',
            'nama_penyakit' => 'Demam Tifoid',
            'kategori' => 'Infeksius',
            'status' => 'AKTIF',
        ]);

        $this->tindakan = MasterTindakan::create([
            'kode_tindakan' => 'TND-01',
            'nama_tindakan' => 'Pemasangan Infus RL',
            'harga' => 25000,
            'status' => 'AKTIF',
        ]);

        // Ensure default MasterKamar exists
        MasterKamar::firstOrCreate(
            ['nama_kamar' => 'Kamar Shofa'],
            ['kapasitas_bed' => 3, 'kategori' => 'Putra', 'status' => 'AKTIF', 'keterangan' => 'Bangsal Putra']
        );
        MasterKamar::firstOrCreate(
            ['nama_kamar' => 'Kamar Marwah'],
            ['kapasitas_bed' => 3, 'kategori' => 'Putri', 'status' => 'AKTIF', 'keterangan' => 'Bangsal Putri']
        );
    }

    /**
     * Test Pemeriksaan form view loads live MasterKamar and bed layout status.
     */
    public function test_pemeriksaan_create_view_loads_live_master_kamar_and_bed_layout(): void
    {
        $response = $this->actingAs($this->dokter)->get(route('pemeriksaan.create', $this->pendaftaranPutra->id_pendaftaran));

        $response->assertStatus(200);
        $response->assertSee('Sinkronisasi Alokasi Bangsal');
        $response->assertSee('Kamar Shofa');
        $response->assertSee('Kamar Marwah');
        $response->assertSee('Tersedia');
        $response->assertSee('Bed Kosong');
    }

    /**
     * Test Doctor allocating a specific available bed directly creates RawatInap and updates bed status.
     */
    public function test_doctor_rawat_inap_with_room_and_bed_directly_admits_patient(): void
    {
        $payload = [
            'id_pendaftaran' => $this->pendaftaranPutra->id_pendaftaran,
            'keluhan' => 'Demam tinggi menggigil 3 hari dehidrasi',
            'tekanan_darah' => '110/70',
            'nadi' => 88,
            'suhu' => 39.0,
            'id_penyakit' => $this->penyakit->id_penyakit,
            'id_tindakan' => $this->tindakan->id_tindakan,
            'jumlah_tindakan' => 1,
            'keputusan_akhir' => 'RAWAT_INAP',
            'kamar_rawat' => 'Kamar Shofa',
            'bed_rawat' => 'Bed 1',
        ];

        $response = $this->actingAs($this->dokter)->post(route('pemeriksaan.store'), $payload);

        $response->assertRedirect(route('pemeriksaan.index'));

        // 1. Rawat inap created
        $this->assertDatabaseHas('rawat_inap', [
            'id_pendaftaran' => $this->pendaftaranPutra->id_pendaftaran,
            'id_santri' => $this->santriPutra->id_santri,
            'kamar' => 'Kamar Shofa',
            'tempat_tidur' => 'Bed 1',
            'status' => 'DIRAWAT',
        ]);

        // 2. Pendaftaran status and jenis_pelayanan updated
        $this->pendaftaranPutra->refresh();
        $this->assertEquals(PendaftaranStatus::Dirawat->value, $this->pendaftaranPutra->status);
        $this->assertEquals('RAWAT_INAP', $this->pendaftaranPutra->jenis_pelayanan);

        // 3. Rawat inap module shows patient in active patients and bed as occupied
        $riResponse = $this->actingAs($this->perawat)->get(route('rawat-inap.index'));
        $riResponse->assertStatus(200);
        $riResponse->assertSee('Ahmad Faiz');
        $riResponse->assertSee('Kamar Shofa');
        $riResponse->assertSee('Bed 1');
    }

    /**
     * Test Doctor selecting ANTREAN puts patient in Rawat Inap admission queue.
     */
    public function test_doctor_rawat_inap_with_antrean_queues_patient_in_admission_tab(): void
    {
        $payload = [
            'id_pendaftaran' => $this->pendaftaranPutra->id_pendaftaran,
            'keluhan' => 'Lemas muntah-muntah, butuh observasi bangsal',
            'tekanan_darah' => '100/60',
            'nadi' => 92,
            'suhu' => 38.5,
            'id_penyakit' => $this->penyakit->id_penyakit,
            'keputusan_akhir' => 'RAWAT_INAP',
            'kamar_rawat' => 'ANTREAN',
            'bed_rawat' => 'ANTREAN',
        ];

        $response = $this->actingAs($this->dokter)->post(route('pemeriksaan.store'), $payload);

        $response->assertRedirect(route('pemeriksaan.index'));

        // 1. Pendaftaran updated to MENUNGGU_RAWAT_INAP and RAWAT_INAP service
        $this->pendaftaranPutra->refresh();
        $this->assertEquals(PendaftaranStatus::MenungguRawatInap->value, $this->pendaftaranPutra->status);
        $this->assertEquals('RAWAT_INAP', $this->pendaftaranPutra->jenis_pelayanan);

        // 2. Patient appears in Rawat Inap admission candidates for "Admisi Pasien Baru"
        $queueResponse = $this->actingAs($this->perawat)->get(route('rawat-inap.index'));
        $queueResponse->assertStatus(200);
        $queueResponse->assertSee('Ahmad Faiz');
        $queueResponse->assertSee('Admisi Pasien Baru');
        $queueResponse->assertDontSee('Antrean Masuk Admisi');
    }

    /**
     * Test Pemeriksaan for female santri shows Putri room recommendation.
     */
    public function test_female_santri_examination_displays_putri_recommendation(): void
    {
        $regPutri = Pendaftaran::create([
            'no_pendaftaran' => 'REG-TEST-002',
            'nomor_antrean' => 2,
            'id_santri' => $this->santriPutri->id_santri,
            'jenis_pelayanan' => PelayananType::RawatJalan->value,
            'tujuan' => 'PEMERIKSAAN',
            'keluhan_awal' => 'Demam dan sakit tenggorokan',
            'status' => PendaftaranStatus::MenungguPemeriksaan->value,
            'tanggal_daftar' => now('Asia/Jakarta')->toDateString(),
            'jam_daftar' => '09:00:00',
            'petugas' => $this->dokter->id_user,
        ]);

        $response = $this->actingAs($this->dokter)->get(route('pemeriksaan.create', $regPutri->id_pendaftaran));

        $response->assertStatus(200);
        $response->assertSee('Santri Putri');
        $response->assertSee('Bangsal Putri');
    }

    /**
     * Test Doctor choosing an occupied bed automatically reallocates to an empty bed in same room.
     */
    public function test_occupied_bed_automatically_reallocates_to_next_empty_bed(): void
    {
        // Admit Ahmad Faiz to Bed 1 in Kamar Shofa
        RawatInap::create([
            'no_rawat_inap' => 'RI-TEST-0001',
            'id_pendaftaran' => $this->pendaftaranPutra->id_pendaftaran,
            'id_santri' => $this->santriPutra->id_santri,
            'asal' => 'PEMERIKSAAN',
            'kamar' => 'Kamar Shofa',
            'tempat_tidur' => 'Bed 1',
            'tanggal_masuk' => now('Asia/Jakarta'),
            'status' => 'DIRAWAT',
            'penanggung_jawab' => $this->dokter->id_user,
            'created_by' => $this->dokter->id_user,
        ]);

        // Second patient registered
        $santri2 = Santri::create([
            'id_santri' => 'SAN-003',
            'no_induk' => 'NIS-003',
            'no_rm' => 'RM-0003',
            'nama' => 'Zaidan Robbani',
            'jenis_kelamin' => SantriGender::L->value,
            'status' => SantriStatus::Aktif->value,
        ]);

        $reg2 = Pendaftaran::create([
            'no_pendaftaran' => 'REG-TEST-003',
            'nomor_antrean' => 3,
            'id_santri' => $santri2->id_santri,
            'jenis_pelayanan' => PelayananType::RawatJalan->value,
            'tujuan' => 'PEMERIKSAAN',
            'keluhan_awal' => 'Diare dehidrasi',
            'status' => PendaftaranStatus::MenungguPemeriksaan->value,
            'tanggal_daftar' => now('Asia/Jakarta')->toDateString(),
            'jam_daftar' => '09:30:00',
            'petugas' => $this->dokter->id_user,
        ]);

        // Doctor submits Bed 1 again (which is occupied)
        $payload = [
            'id_pendaftaran' => $reg2->id_pendaftaran,
            'keluhan' => 'Diare cair',
            'tekanan_darah' => '100/70',
            'nadi' => 85,
            'suhu' => 38.0,
            'id_penyakit' => $this->penyakit->id_penyakit,
            'keputusan_akhir' => 'RAWAT_INAP',
            'kamar_rawat' => 'Kamar Shofa',
            'bed_rawat' => 'Bed 1',
        ];

        $response = $this->actingAs($this->dokter)->post(route('pemeriksaan.store'), $payload);
        $response->assertRedirect(route('pemeriksaan.index'));

        // Should reallocate to Bed 2 (next empty bed)
        $this->assertDatabaseHas('rawat_inap', [
            'id_pendaftaran' => $reg2->id_pendaftaran,
            'kamar' => 'Kamar Shofa',
            'tempat_tidur' => 'Bed 2',
            'status' => 'DIRAWAT',
        ]);
    }
}

