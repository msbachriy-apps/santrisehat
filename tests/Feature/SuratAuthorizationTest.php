<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\SantriGender;
use App\Enums\SantriStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\Surat;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuratAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $dokter;
    protected User $perawat;
    protected User $pengurus;
    protected User $kasir;
    protected User $apoteker;
    protected Santri $santri;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create([
            'nama_klinik' => 'POSKESTREN SANTRISEHAT UMMUL QURO',
            'alamat' => 'Jl. Pesantren No. 99 Pamekasan',
            'no_telepon' => '081234567890',
            'biaya_surat' => 10000.00,
        ]);

        $this->admin = User::create([
            'username' => 'admin_auth',
            'nama_lengkap' => 'Super Administrator',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $this->dokter = User::create([
            'username' => 'dokter_auth',
            'nama_lengkap' => 'dr. Zaidan Akbar',
            'password' => Hash::make('password123'),
            'role' => UserRole::Dokter,
            'status' => UserStatus::Aktif,
        ]);

        $this->perawat = User::create([
            'username' => 'perawat_auth',
            'nama_lengkap' => 'Perawat Siti Rahma',
            'password' => Hash::make('password123'),
            'role' => UserRole::Perawat,
            'status' => UserStatus::Aktif,
        ]);

        $this->pengurus = User::create([
            'username' => 'pengurus_auth',
            'nama_lengkap' => 'Ust. Farhan Keamanan',
            'password' => Hash::make('password123'),
            'role' => UserRole::Pengurus,
            'status' => UserStatus::Aktif,
        ]);

        $this->kasir = User::create([
            'username' => 'kasir_auth',
            'nama_lengkap' => 'Petugas Kasir Ahmad',
            'password' => Hash::make('password123'),
            'role' => UserRole::Fo,
            'status' => UserStatus::Aktif,
        ]);

        $this->apoteker = User::create([
            'username' => 'apoteker_auth',
            'nama_lengkap' => 'Apoteker Nurul',
            'password' => Hash::make('password123'),
            'role' => UserRole::Apoteker,
            'status' => UserStatus::Aktif,
        ]);

        $this->santri = Santri::create([
            'id_santri' => 'STR-AUTH-001',
            'nama' => 'Muhammad Bilal',
            'jenis_kelamin' => SantriGender::L,
            'status' => SantriStatus::Aktif,
            'asrama' => 'Asrama Al-Ikhlas',
            'kamar' => 'Kamar 10',
            'no_rm' => 'RM-90001',
        ]);
    }

    /**
     * Test 1: Surat Rujukan (RUJUK) boleh di-ACC oleh Dokter, Perawat, dan Superadmin.
     */
    public function test_rujuk_can_be_approved_by_dokter_perawat_and_superadmin(): void
    {
        // A. ACC oleh Dokter
        $suratRujuk1 = Surat::create([
            'no_surat' => 'SRJ-20261021-0001',
            'asal_data' => 'MANUAL',
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'RUJUK',
            'tujuan_rujukan' => 'RSUD Mohammad Noer Pamekasan',
            'diagnosis' => 'Suspek Apendisitis Akut',
            'tanggal_surat' => Carbon::now(),
            'dibuat_oleh' => $this->dokter->id_user,
            'status' => 'DRAFT',
            'created_by' => $this->dokter->id_user,
        ]);

        $respDokter = $this->actingAs($this->dokter)->post(route('surat.approve', $suratRujuk1->id_surat));
        $respDokter->assertRedirect();
        $suratRujuk1->refresh();
        $this->assertEquals('DISETUJUI', $suratRujuk1->status);
        $this->assertEquals($this->dokter->id_user, $suratRujuk1->disetujui_oleh);
        $this->assertNotNull($suratRujuk1->approved_at);
        $this->assertEquals('DOKTER', $suratRujuk1->signer_role);
        $this->assertEquals($this->dokter->nama_lengkap, $suratRujuk1->signer_name);

        // B. ACC oleh Perawat
        $suratRujuk2 = Surat::create([
            'no_surat' => 'SRJ-20261021-0002',
            'asal_data' => 'MANUAL',
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'RUJUK',
            'tujuan_rujukan' => 'RSUD Smart Pamekasan',
            'diagnosis' => 'Trauma Kapitis Ringan',
            'tanggal_surat' => Carbon::now(),
            'dibuat_oleh' => $this->perawat->id_user,
            'status' => 'DRAFT',
            'created_by' => $this->perawat->id_user,
        ]);

        $respPerawat = $this->actingAs($this->perawat)->post(route('surat.approve', $suratRujuk2->id_surat));
        $respPerawat->assertRedirect();
        $suratRujuk2->refresh();
        $this->assertEquals('DISETUJUI', $suratRujuk2->status);
        $this->assertEquals($this->perawat->id_user, $suratRujuk2->disetujui_oleh);
        $this->assertEquals('PERAWAT', $suratRujuk2->signer_role);

        // C. ACC oleh Superadmin
        $suratRujuk3 = Surat::create([
            'no_surat' => 'SRJ-20261021-0003',
            'asal_data' => 'MANUAL',
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'RUJUK',
            'tujuan_rujukan' => 'RSUD Smart Pamekasan',
            'diagnosis' => 'Observasi Gawat',
            'tanggal_surat' => Carbon::now(),
            'dibuat_oleh' => $this->admin->id_user,
            'status' => 'DRAFT',
            'created_by' => $this->admin->id_user,
        ]);

        $respAdmin = $this->actingAs($this->admin)->post(route('surat.approve', $suratRujuk3->id_surat));
        $respAdmin->assertRedirect();
        $suratRujuk3->refresh();
        $this->assertEquals('DISETUJUI', $suratRujuk3->status);
        $this->assertEquals('ADMIN', $suratRujuk3->signer_role);
    }

    /**
     * Test 2: Surat Rujukan (RUJUK) DITOLAK (403) jika di-ACC oleh Pengurus, Kasir, atau Apoteker.
     */
    public function test_rujuk_cannot_be_approved_by_pengurus_kasir_or_apoteker(): void
    {
        $suratRujuk = Surat::create([
            'no_surat' => 'SRJ-20261021-0010',
            'asal_data' => 'MANUAL',
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'RUJUK',
            'tujuan_rujukan' => 'RSUD Mohammad Noer Pamekasan',
            'diagnosis' => 'Fraktur Clavicula',
            'tanggal_surat' => Carbon::now(),
            'dibuat_oleh' => $this->dokter->id_user,
            'status' => 'DRAFT',
            'created_by' => $this->dokter->id_user,
        ]);

        // Pengurus mencoba ACC surat rujukan -> 403 Forbidden
        $respPengurus = $this->actingAs($this->pengurus)->post(route('surat.approve', $suratRujuk->id_surat));
        $respPengurus->assertStatus(403);
        $this->assertStringContainsString('Dokter atau Perawat', $respPengurus->getContent() ?: '');
        $this->assertEquals('DRAFT', $suratRujuk->fresh()->status);

        // Kasir / FO mencoba ACC surat rujukan -> 403 Forbidden
        $respKasir = $this->actingAs($this->kasir)->post(route('surat.approve', $suratRujuk->id_surat));
        $respKasir->assertStatus(403);

        // Apoteker mencoba ACC surat rujukan -> 403 Forbidden
        $respApoteker = $this->actingAs($this->apoteker)->post(route('surat.approve', $suratRujuk->id_surat));
        $respApoteker->assertStatus(403);
    }

    /**
     * Test 3: Surat Izin Pulang (IZIN_PULANG / PULANG) boleh di-ACC oleh Pengurus, Perawat, Dokter, dan Superadmin.
     */
    public function test_izin_pulang_can_be_approved_by_pengurus_perawat_dokter_and_superadmin(): void
    {
        // A. ACC oleh Pengurus Pondok
        $suratPulang1 = Surat::create([
            'no_surat' => 'SKP-20261021-0001',
            'asal_data' => 'MANUAL',
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'diagnosis' => 'Febris H-3 Observasi Rumah',
            'tanggal_mulai' => Carbon::now()->toDateString(),
            'tanggal_selesai' => Carbon::now()->addDays(3)->toDateString(),
            'lama_hari' => 3,
            'tanggal_surat' => Carbon::now(),
            'dibuat_oleh' => $this->pengurus->id_user,
            'status' => 'DRAFT',
            'created_by' => $this->pengurus->id_user,
        ]);

        $respPengurus = $this->actingAs($this->pengurus)->post(route('surat.approve', $suratPulang1->id_surat));
        $respPengurus->assertRedirect();
        $suratPulang1->refresh();
        $this->assertEquals('DISETUJUI', $suratPulang1->status);
        $this->assertEquals($this->pengurus->id_user, $suratPulang1->disetujui_oleh);
        $this->assertNotNull($suratPulang1->approved_at);
        $this->assertEquals('PENGURUS', $suratPulang1->signer_role);
        $this->assertEquals($this->pengurus->nama_lengkap, $suratPulang1->signer_name);

        // B. ACC oleh Perawat
        $suratPulang2 = Surat::create([
            'no_surat' => 'SKP-20261021-0002',
            'asal_data' => 'MANUAL',
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'diagnosis' => 'Varicella (Cacar Air)',
            'tanggal_surat' => Carbon::now(),
            'dibuat_oleh' => $this->perawat->id_user,
            'status' => 'DRAFT',
            'created_by' => $this->perawat->id_user,
        ]);
        $respPerawat = $this->actingAs($this->perawat)->post(route('surat.approve', $suratPulang2->id_surat));
        $respPerawat->assertRedirect();
        $this->assertEquals('DISETUJUI', $suratPulang2->fresh()->status);
        $this->assertEquals('PERAWAT', $suratPulang2->fresh()->signer_role);

        // C. ACC oleh Dokter
        $suratPulang3 = Surat::create([
            'no_surat' => 'SKP-20261021-0003',
            'asal_data' => 'MANUAL',
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'diagnosis' => 'Dengue Fever Masa Pemulihan',
            'tanggal_surat' => Carbon::now(),
            'dibuat_oleh' => $this->dokter->id_user,
            'status' => 'DRAFT',
            'created_by' => $this->dokter->id_user,
        ]);
        $respDokter = $this->actingAs($this->dokter)->post(route('surat.approve', $suratPulang3->id_surat));
        $respDokter->assertRedirect();
        $this->assertEquals('DISETUJUI', $suratPulang3->fresh()->status);
        $this->assertEquals('DOKTER', $suratPulang3->fresh()->signer_role);
    }

    /**
     * Test 4: Surat Izin Pulang DITOLAK (403) jika di-ACC oleh Kasir atau Apoteker.
     */
    public function test_izin_pulang_cannot_be_approved_by_kasir_or_apoteker(): void
    {
        $suratPulang = Surat::create([
            'no_surat' => 'SKP-20261021-0020',
            'asal_data' => 'MANUAL',
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'diagnosis' => 'Gastroenteritis Akut',
            'tanggal_surat' => Carbon::now(),
            'dibuat_oleh' => $this->dokter->id_user,
            'status' => 'DRAFT',
            'created_by' => $this->dokter->id_user,
        ]);

        $respKasir = $this->actingAs($this->kasir)->post(route('surat.approve', $suratPulang->id_surat));
        $respKasir->assertStatus(403);
        $this->assertEquals('DRAFT', $suratPulang->fresh()->status);

        $respApoteker = $this->actingAs($this->apoteker)->post(route('surat.approve', $suratPulang->id_surat));
        $respApoteker->assertStatus(403);
        $this->assertEquals('DRAFT', $suratPulang->fresh()->status);
    }

    /**
     * Test 5: Format Cetak Dokumen Menampilkan Nama Terang dan Peran Petugas Penandatangan.
     */
    public function test_print_view_displays_signer_name_and_role(): void
    {
        // 1. Surat di-ACC oleh Dokter
        $suratDokter = Surat::create([
            'no_surat' => 'SRJ-20261021-0099',
            'asal_data' => 'MANUAL',
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'RUJUK',
            'tujuan_rujukan' => 'RSUD Mohammad Noer',
            'diagnosis' => 'Pneumonia Komunitas',
            'tanggal_surat' => Carbon::now(),
            'status' => 'DRAFT',
            'created_by' => $this->dokter->id_user,
        ]);
        $this->actingAs($this->dokter)->post(route('surat.approve', $suratDokter->id_surat));

        $respCetakDokter = $this->actingAs($this->dokter)->get(route('surat.cetak', $suratDokter->id_surat));
        $respCetakDokter->assertOk();
        $respCetakDokter->assertSee($this->dokter->nama_lengkap);
        $respCetakDokter->assertSee('Dokter Pemeriksa');

        // 2. Surat di-ACC oleh Pengurus
        $suratPengurus = Surat::create([
            'no_surat' => 'SKP-20261021-0099',
            'asal_data' => 'MANUAL',
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'diagnosis' => 'Istirahat Sakit Ringan',
            'tanggal_surat' => Carbon::now(),
            'status' => 'DRAFT',
            'created_by' => $this->pengurus->id_user,
        ]);
        $this->actingAs($this->pengurus)->post(route('surat.approve', $suratPengurus->id_surat));

        $respCetakPengurus = $this->actingAs($this->pengurus)->get(route('surat.cetak', $suratPengurus->id_surat));
        $respCetakPengurus->assertOk();
        $respCetakPengurus->assertSee($this->pengurus->nama_lengkap);
        $respCetakPengurus->assertSee('Pengurus Pondok');
    }

    /**
     * Test 6: Proteksi UI Blade: Tombol ACC Muncul bagi yang Berhak, dan Muncul Badge Akses Terbatas bagi yang Tidak Berhak.
     */
    public function test_blade_views_display_correct_acc_controls_or_restricted_badge(): void
    {
        $suratRujuk = Surat::create([
            'no_surat' => 'SRJ-20261021-0888',
            'asal_data' => 'MANUAL',
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'RUJUK',
            'tujuan_rujukan' => 'RSUD Smart',
            'diagnosis' => 'Trauma Abdomen',
            'tanggal_surat' => Carbon::now(),
            'status' => 'DRAFT',
            'created_by' => $this->dokter->id_user,
        ]);

        // A. Pengurus melihat Surat Rujukan di Detail -> Tidak ada tombol ACC, tampil "Akses Terbatas"
        $respDetailPengurus = $this->actingAs($this->pengurus)->get(route('surat.show', $suratRujuk->id_surat));
        $respDetailPengurus->assertOk();
        $respDetailPengurus->assertSee('Akses Terbatas');
        $respDetailPengurus->assertDontSee('ACC Surat');

        // Halaman Index surat: Tidak menampilkan tombol ACC langsung (harus melalui tombol Detail)
        $respIndexPengurus = $this->actingAs($this->pengurus)->get(route('surat.index'));
        $respIndexPengurus->assertOk();
        $respIndexPengurus->assertDontSee('title="Setujui / ACC Surat"', false);

        // B. Dokter melihat Surat Rujukan di Detail -> Muncul tombol "ACC Surat"
        $respDetailDokter = $this->actingAs($this->dokter)->get(route('surat.show', $suratRujuk->id_surat));
        $respDetailDokter->assertOk();
        $respDetailDokter->assertSee('ACC Surat');

        // Dokter melihat di Index -> Tidak ada tombol ACC langsung (cukup melalui tombol Detail)
        $respIndexDokter = $this->actingAs($this->dokter)->get(route('surat.index'));
        $respIndexDokter->assertOk();
        $respIndexDokter->assertDontSee('title="Setujui / ACC Surat"', false);
    }
}
