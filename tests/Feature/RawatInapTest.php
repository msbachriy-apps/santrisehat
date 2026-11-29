<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PelayananType;
use App\Enums\PendaftaranStatus;
use App\Enums\SantriGender;
use App\Enums\SantriStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\RawatInap;
use App\Models\RawatInapObservasi;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RawatInapTest extends TestCase
{
    use RefreshDatabase;

    protected User $dokter;
    protected User $perawat;
    protected User $admin;
    protected User $fo;
    protected Santri $santri;
    protected Pendaftaran $pendaftaran;
    protected RawatInap $rawatInap;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create([
            'nama_klinik' => 'POSKESTREN DARUL ULUM',
            'biaya_rawat_inap' => 50000.00,
        ]);

        $this->dokter = User::create([
            'username' => 'dr_ahmad',
            'nama_lengkap' => 'dr. Ahmad Fauzi',
            'password' => Hash::make('password123'),
            'role' => UserRole::Dokter,
            'status' => UserStatus::Aktif,
        ]);

        $this->perawat = User::create([
            'username' => 'perawat_yusuf',
            'nama_lengkap' => 'Yusuf Habibi, A.Md.Kep',
            'password' => Hash::make('password123'),
            'role' => UserRole::Perawat,
            'status' => UserStatus::Aktif,
        ]);

        $this->admin = User::create([
            'username' => 'admin_inap',
            'nama_lengkap' => 'Admin Inap',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $this->fo = User::create([
            'username' => 'fo_rawat',
            'nama_lengkap' => 'FO Rawat',
            'password' => Hash::make('password123'),
            'role' => UserRole::Fo,
            'status' => UserStatus::Aktif,
        ]);

        $this->santri = Santri::create([
            'id_santri' => 'SAN-002',
            'nama' => 'Abdullah Mansur',
            'no_induk' => 'NIS-2024-002',
            'no_rm' => 'RM-0002',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'Asrama Ibnu Sina',
            'kamar' => 'Kamar 10',
            'status' => SantriStatus::Aktif,
        ]);

        $this->pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-20261018-002',
            'nomor_antrean' => 2,
            'id_santri' => $this->santri->id_santri,
            'jenis_pelayanan' => PelayananType::RawatInap,
            'status' => PendaftaranStatus::MenungguPemeriksaan,
            'tanggal_daftar' => '2026-10-18',
            'jam_daftar' => '09:00:00',
            'petugas' => $this->perawat->id_user,
        ]);

        $this->rawatInap = RawatInap::create([
            'no_rawat_inap' => 'RI-20261018-0001',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_santri' => $this->santri->id_santri,
            'asal' => 'PEMERIKSAAN',
            'kamar' => 'Shofa',
            'tempat_tidur' => '01',
            'tanggal_masuk' => '2026-10-18 09:30:00',
            'diagnosa_awal' => 'Obs. Febris H-3 suspect DHF',
            'status' => 'DIRAWAT',
            'penanggung_jawab' => $this->perawat->id_user,
            'created_by' => $this->perawat->id_user,
        ]);
    }

    public function test_perawat_and_dokter_can_view_rawat_inap_dashboard(): void
    {
        $response = $this->actingAs($this->perawat)->get(route('rawat-inap.index'));

        $response->assertStatus(200);
        $response->assertSee('Kamar Shofa');
        $response->assertSee('Abdullah Mansur');
        $response->assertSee('DIRAWAT');
    }

    public function test_fo_is_forbidden_from_rawat_inap_module(): void
    {
        $response = $this->actingAs($this->fo)->get(route('rawat-inap.index'));
        $response->assertStatus(403);
    }

    public function test_perawat_can_record_daily_soap_observation(): void
    {
        $payload = [
            'tekanan_darah' => '115/75',
            'nadi' => 84,
            'suhu' => 37.4,
            'respirasi' => 19,
            'kondisi_pasien' => 'Pasien tampak lebih segar, nafsu makan mulai membaik, demam mulai turun.',
        ];

        $response = $this->actingAs($this->perawat)->post(
            route('rawat-inap.visit', $this->rawatInap->id_rawat_inap),
            $payload
        );

        $response->assertRedirect();

        $this->assertDatabaseHas('rawat_inap_observasi', [
            'id_rawat_inap' => $this->rawatInap->id_rawat_inap,
            'diperiksa_oleh' => $this->perawat->id_user,
            'tekanan_darah' => '115/75',
            'nadi' => 84,
            'suhu' => 37.4,
            'respirasi' => 19,
        ]);
    }

    public function test_dokter_can_checkout_inpatient_and_release_bed(): void
    {
        $payload = [
            'tanggal_keluar' => '2026-10-20 10:00:00',
            'hasil_akhir' => 'SEMBUH',
            'catatan_keluar' => 'Pasien telah afebris 24 jam, trombosit stabil, diperbolehkan kembali ke asrama.',
        ];

        $response = $this->actingAs($this->dokter)->post(
            route('rawat-inap.checkout', $this->rawatInap->id_rawat_inap),
            $payload
        );

        $response->assertRedirect();

        $this->rawatInap->refresh();
        $this->assertEquals('SELESAI', $this->rawatInap->status);
        $this->assertEquals('SEMBUH', $this->rawatInap->hasil_akhir);
        $this->assertNotNull($this->rawatInap->tanggal_keluar);
    }

    public function test_app_timezone_is_configured_to_asia_jakarta(): void
    {
        $this->assertEquals('Asia/Jakarta', config('app.timezone'));
    }

    public function test_durasi_rawat_formatting_under_and_over_24_hours(): void
    {
        // 1. Kurang dari 1 jam
        $this->assertEquals('15 menit berjalan', RawatInap::formatDurasiRawat(now()->subMinutes(15)));

        // 2. Kurang dari 24 jam (misal 6 jam berjalan)
        $this->assertEquals('6 jam berjalan', RawatInap::formatDurasiRawat(now()->subHours(6)));

        // 3. Pas 24 jam (Hari ke-2 (1 hari))
        $this->assertEquals('Hari ke-2 (1 hari)', RawatInap::formatDurasiRawat(now()->subHours(24)));

        // 4. Lebih dari 24 jam (Hari ke-2 (1 hari 2 jam))
        $this->assertEquals('Hari ke-2 (1 hari 2 jam)', RawatInap::formatDurasiRawat(now()->subHours(26)));

        // 5. Lebih dari 48 jam (Hari ke-3 (2 hari 5 jam))
        $this->assertEquals('Hari ke-3 (2 hari 5 jam)', RawatInap::formatDurasiRawat(now()->subDays(2)->subHours(5)));
    }

    public function test_rawat_inap_show_and_index_displays_durasi_berjalan(): void
    {
        $this->rawatInap->update([
            'tanggal_masuk' => now()->subHours(6)->toDateTimeString(),
        ]);

        $responseIndex = $this->actingAs($this->perawat)->get(route('rawat-inap.index'));
        $responseIndex->assertStatus(200);
        $responseIndex->assertSee('6 jam berjalan');
        $responseIndex->assertDontSee('dari sekarang');

        $responseShow = $this->actingAs($this->perawat)->get(route('rawat-inap.show', $this->rawatInap->id_rawat_inap));
        $responseShow->assertStatus(200);
        $responseShow->assertSee('6 jam berjalan');
        $responseShow->assertDontSee('dari sekarang');
    }

    public function test_checkout_automatically_calculates_payment_using_dynamic_tarif_pengaturan_per_24_hours(): void
    {
        $pembayaran = \App\Models\Pembayaran::create([
            'no_pembayaran' => 'PAY-20261018-0002',
            'id_pendaftaran' => $this->pendaftaran->id_pendaftaran,
            'id_rawat_inap' => $this->rawatInap->id_rawat_inap,
            'biaya_pendaftaran' => 3000.00,
            'biaya_rawat_inap' => 0.00,
            'grand_total' => 3000.00,
            'status' => 'BELUM_LUNAS',
            'created_by' => $this->perawat->id_user,
        ]);

        // Durasi 26 jam lalu (melewati 24 jam pertama -> dihitung 2 hari rawat)
        $this->rawatInap->update([
            'tanggal_masuk' => now()->subHours(26)->toDateTimeString(),
        ]);

        $response = $this->actingAs($this->dokter)->post(
            route('rawat-inap.checkout', $this->rawatInap->id_rawat_inap),
            [
                'hasil_akhir' => 'PULANG',
                'catatan_keluar' => 'Pasien telah sembuh dan diizinkan pulang.',
            ]
        );
        $response->assertRedirect();

        $pembayaran->refresh();
        // 2 hari x Rp 50.000 (tarif di pengaturan) = Rp 100.000 biaya kamar
        $this->assertEquals(100000.00, (float) $pembayaran->biaya_rawat_inap);
        // Otomatis terbit surat izin pulang (Rp 5.000) + registrasi (Rp 3.000)
        $this->assertEquals(5000.00, (float) $pembayaran->biaya_surat);
        $this->assertEquals(108000.00, (float) $pembayaran->grand_total);
    }

    public function test_rawat_inap_index_does_not_contain_antrean_masuk_admisi_tab(): void
    {
        $response = $this->actingAs($this->perawat)->get(route('rawat-inap.index'));

        $response->assertStatus(200);
        $response->assertSee('Pasien Sedang Dirawat');
        $response->assertSee('Riwayat Checkout Selesai');
        $response->assertDontSee('Antrean Masuk Admisi');
    }

    public function test_admission_candidates_excludes_currently_hospitalized_and_checked_out_patients(): void
    {
        // 1. Santri yang sedang dirawat aktif (Abdullah Mansur dari setUp)
        // Sudah ada $this->rawatInap dengan status DIRAWAT

        // 2. Santri yang sudah selesai / checkout
        $santriSelesai = Santri::create([
            'id_santri' => 'SAN-003',
            'nama' => 'Santri Selesai Rawat',
            'no_induk' => 'NIS-2024-003',
            'no_rm' => 'RM-0003',
            'jenis_kelamin' => SantriGender::L,
            'status' => SantriStatus::Aktif,
        ]);
        $regSelesai = Pendaftaran::create([
            'no_pendaftaran' => 'REG-20261018-003',
            'nomor_antrean' => 3,
            'id_santri' => $santriSelesai->id_santri,
            'jenis_pelayanan' => PelayananType::RawatInap,
            'status' => PendaftaranStatus::Selesai,
            'tanggal_daftar' => '2026-10-18',
            'jam_daftar' => '08:00:00',
            'petugas' => $this->perawat->id_user,
        ]);
        RawatInap::create([
            'no_rawat_inap' => 'RI-20261018-0002',
            'id_pendaftaran' => $regSelesai->id_pendaftaran,
            'id_santri' => $santriSelesai->id_santri,
            'asal' => 'PENDAFTARAN',
            'kamar' => 'Shofa',
            'tempat_tidur' => '02',
            'tanggal_masuk' => '2026-10-18 08:30:00',
            'tanggal_keluar' => '2026-10-19 09:00:00',
            'status' => 'SELESAI',
            'hasil_akhir' => 'SEMBUH',
            'penanggung_jawab' => $this->perawat->id_user,
            'created_by' => $this->perawat->id_user,
        ]);

        // 3. Santri baru yang MENUNGGU rawat inap (harus muncul di candidates)
        $santriMenunggu = Santri::create([
            'id_santri' => 'SAN-004',
            'nama' => 'Santri Menunggu Inap',
            'no_induk' => 'NIS-2024-004',
            'no_rm' => 'RM-0004',
            'jenis_kelamin' => SantriGender::L,
            'status' => SantriStatus::Aktif,
        ]);
        $regMenunggu = Pendaftaran::create([
            'no_pendaftaran' => 'REG-20261018-004',
            'nomor_antrean' => 4,
            'id_santri' => $santriMenunggu->id_santri,
            'jenis_pelayanan' => PelayananType::RawatInap,
            'status' => PendaftaranStatus::MenungguRawatInap,
            'tanggal_daftar' => '2026-10-18',
            'jam_daftar' => '10:00:00',
            'petugas' => $this->perawat->id_user,
        ]);

        $response = $this->actingAs($this->perawat)->get(route('rawat-inap.index'));
        $response->assertStatus(200);

        /** @var \Illuminate\Database\Eloquent\Collection $candidates */
        $candidates = $response->viewData('candidates');

        // Santri yang menunggu harus ada di candidates
        $this->assertTrue($candidates->contains('id_pendaftaran', $regMenunggu->id_pendaftaran));

        // Santri yang sedang dirawat aktif TIDAK boleh ada di candidates
        $this->assertFalse($candidates->contains('id_pendaftaran', $this->pendaftaran->id_pendaftaran));

        // Santri yang sudah selesai / checkout TIDAK boleh ada di candidates
        $this->assertFalse($candidates->contains('id_pendaftaran', $regSelesai->id_pendaftaran));

        // Di HTML view index, Santri Menunggu Inap ada di opsi modal, sedangkan santri selesai tidak ada
        $response->assertSee('Santri Menunggu Inap');
        $response->assertDontSee('Santri Selesai Rawat (RM: RM-0003)');
    }

    public function test_penanggung_jawab_uses_first_examiner_from_pemeriksaan_when_admitted_by_another_nurse(): void
    {
        $dokterPertama = User::create([
            'username' => 'dr_pertama',
            'nama_lengkap' => 'dr. Pemeriksa Pertama',
            'password' => Hash::make('secret123'),
            'role' => UserRole::Dokter,
            'status' => UserStatus::Aktif,
        ]);

        $santri = Santri::create([
            'id_santri' => 'NIS-PJ-001',
            'no_induk' => 'NIS-PJ-001',
            'no_rm' => 'RM-PJ-01',
            'nama' => 'Santri Uji PJ',
            'jenis_kelamin' => SantriGender::L,
            'status' => SantriStatus::Aktif,
        ]);

        $pendaftaran = Pendaftaran::create([
            'no_pendaftaran' => 'REG-PJ-001',
            'nomor_antrean' => 99,
            'id_santri' => $santri->id_santri,
            'jenis_pelayanan' => PelayananType::RawatJalan,
            'status' => PendaftaranStatus::SelesaiPemeriksaan,
            'tanggal_daftar' => now()->toDateString(),
            'jam_daftar' => '08:00:00',
            'petugas' => $this->perawat->id_user,
        ]);

        \App\Models\Pemeriksaan::create([
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'id_santri' => $santri->id_santri,
            'tanggal_pemeriksaan' => now(),
            'keluhan' => 'Demam tinggi',
            'diagnosa' => 'Obs Febris',
            'keputusan_akhir' => 'RAWAT_INAP',
            'diperiksa_oleh' => $dokterPertama->id_user,
            'created_by' => $dokterPertama->id_user,
            'status' => 'SELESAI',
        ]);

        // Perawat melakukan admisi kamar, namun penanggung_jawab harus tetap dokter pemeriksa pertama
        $response = $this->actingAs($this->perawat)->post(route('rawat-inap.admisi'), [
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'kamar' => 'Kamar Marwah',
            'tempat_tidur' => 'Bed 1',
            'konfirmasi_alih_layanan' => 1,
        ]);

        $response->assertSessionHasNoErrors();

        $response->assertRedirect();
        $rawatInap = RawatInap::where('id_pendaftaran', $pendaftaran->id_pendaftaran)->firstOrFail();

        $this->assertEquals($dokterPertama->id_user, $rawatInap->penanggung_jawab);
        $this->assertEquals($this->perawat->id_user, $rawatInap->created_by);
    }
}
