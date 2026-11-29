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

class SuratTest extends TestCase
{
    use RefreshDatabase;

    protected User $dokter;
    protected User $perawat;
    protected User $admin;
    protected User $apoteker;
    protected Santri $santri;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::create([
            'nama_klinik' => 'POSKESTREN DARUL ULUM',
            'alamat' => 'Potoan Daya, Palengaan, Pamekasan',
        ]);

        $this->dokter = User::create([
            'username' => 'dr_surat',
            'nama_lengkap' => 'dr. Surat Medis',
            'password' => Hash::make('password123'),
            'role' => UserRole::Dokter,
            'status' => UserStatus::Aktif,
        ]);

        $this->perawat = User::create([
            'username' => 'perawat_surat',
            'nama_lengkap' => 'Perawat Surat',
            'password' => Hash::make('password123'),
            'role' => UserRole::Perawat,
            'status' => UserStatus::Aktif,
        ]);

        $this->admin = User::create([
            'username' => 'admin_surat',
            'nama_lengkap' => 'Admin Surat',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $this->apoteker = User::create([
            'username' => 'apoteker_surat',
            'nama_lengkap' => 'Apoteker Surat',
            'password' => Hash::make('password123'),
            'role' => UserRole::Apoteker,
            'status' => UserStatus::Aktif,
        ]);

        $this->santri = Santri::create([
            'id_santri' => 'SAN-005',
            'nama' => 'Zainal Abidin',
            'no_induk' => 'NIS-2024-005',
            'no_rm' => 'RM-0005',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'Asrama Al-Khawarizmi',
            'kamar' => '07',
            'status' => SantriStatus::Aktif,
        ]);
    }

    public function test_dokter_can_access_surat_index(): void
    {
        $response = $this->actingAs($this->dokter)->get(route('surat.index'));

        $response->assertStatus(200);
        $response->assertSee('Persuratan Medis Santri');
    }

    public function test_apoteker_is_forbidden_from_surat_module(): void
    {
        $response = $this->actingAs($this->apoteker)->get(route('surat.index'));
        $response->assertStatus(403);
    }

    public function test_dokter_can_create_surat_izin_pulang(): void
    {
        $payload = [
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'diagnosis' => 'Varicella (Cacar Air)',
            'tanggal_mulai' => '2026-10-18',
            'tanggal_selesai' => '2026-10-25',
            'lama_hari' => 8,
            'nama_penanggung_jawab' => 'H. Hasan Basri (Ayah Kandung)',
            'no_wa' => '081234567890',
            'isi_surat' => 'Santri diisolasi di rumah dan istirahat total.',
        ];

        $response = $this->actingAs($this->dokter)->post(route('surat.store'), $payload);

        $response->assertRedirect();

        $this->assertDatabaseHas('surat', [
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'diagnosis' => 'Varicella (Cacar Air)',
            'lama_hari' => 8,
            'nama_penanggung_jawab' => 'H. Hasan Basri (Ayah Kandung)',
        ]);
    }

    public function test_dokter_can_create_surat_rujukan(): void
    {
        $payload = [
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'RUJUK',
            'diagnosis' => 'Appendisitis Akut',
            'tujuan_rujukan' => 'RSUD SMART Kab. Pamekasan',
            'nama_penanggung_jawab' => 'Pengurus Asrama',
            'no_wa' => '087654321000',
            'isi_surat' => 'Mohon pemeriksaan dan evaluasi bedah cito.',
        ];

        $response = $this->actingAs($this->dokter)->post(route('surat.store'), $payload);

        $response->assertRedirect();

        $this->assertDatabaseHas('surat', [
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'RUJUK',
            'diagnosis' => 'Appendisitis Akut',
            'tujuan_rujukan' => 'RSUD SMART Kab. Pamekasan',
        ]);
    }

    public function test_dokter_can_approve_surat(): void
    {
        $surat = Surat::create([
            'no_surat' => '440/01/PULANG/BPMS/X/2026',
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'asal_data' => 'MANUAL',
            'diagnosis' => 'Demam Tifoid',
            'lama_hari' => 5,
            'status' => 'DRAFT',
            'dibuat_oleh' => $this->perawat->id_user,
            'created_by' => $this->perawat->id_user,
            'tanggal_surat' => '2026-10-18',
        ]);

        $response = $this->actingAs($this->dokter)->post(route('surat.approve', $surat->id_surat));

        $response->assertRedirect();

        $surat->refresh();
        $this->assertEquals('DISETUJUI', $surat->status);
        $this->assertEquals($this->dokter->id_user, $surat->disetujui_oleh);
        $this->assertNotNull($surat->tanggal_disetujui);
    }

    public function test_can_render_official_surat_print_template(): void
    {
        $surat = Surat::create([
            'no_surat' => '440/02/PULANG/BPMS/X/2026',
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'asal_data' => 'MANUAL',
            'diagnosis' => 'Morbili',
            'lama_hari' => 4,
            'status' => 'DISETUJUI',
            'dibuat_oleh' => $this->dokter->id_user,
            'disetujui_oleh' => $this->dokter->id_user,
            'created_by' => $this->dokter->id_user,
            'tanggal_surat' => '2026-10-18',
        ]);

        $response = $this->actingAs($this->dokter)->get(route('surat.cetak', $surat->id_surat));

        $response->assertStatus(200);
        $response->assertSee('SURAT REKOMENDASI IZIN PULANG');
        $response->assertSee('POSKESTREN DARUL ULUM');
        $response->assertSee('Zainal Abidin');
        $response->assertSee('Morbili');
    }

    public function test_dokter_can_cancel_surat(): void
    {
        $surat = Surat::create([
            'no_surat' => '440/03/PULANG/BPMS/X/2026',
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'asal_data' => 'MANUAL',
            'diagnosis' => 'Cephalgia',
            'lama_hari' => 2,
            'status' => 'DISETUJUI',
            'dibuat_oleh' => $this->dokter->id_user,
            'created_by' => $this->dokter->id_user,
            'tanggal_surat' => '2026-10-18',
        ]);

        $response = $this->actingAs($this->dokter)->post(route('surat.batal', $surat->id_surat));

        $response->assertRedirect(route('surat.index'));
        $response->assertSessionHas('success');

        $surat->refresh();
        $this->assertEquals('BATAL', $surat->status);
        $this->assertEquals($this->dokter->id_user, $surat->updated_by);
    }

    public function test_surat_index_displays_three_actions(): void
    {
        Surat::create([
            'no_surat' => '440/04/PULANG/BPMS/X/2026',
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'asal_data' => 'MANUAL',
            'diagnosis' => 'Dispepsia',
            'lama_hari' => 3,
            'status' => 'DISETUJUI',
            'dibuat_oleh' => $this->dokter->id_user,
            'created_by' => $this->dokter->id_user,
            'tanggal_surat' => '2026-10-18',
        ]);

        $response = $this->actingAs($this->dokter)->get(route('surat.index'));

        $response->assertStatus(200);
        $response->assertSee('Detail');
        $response->assertSee('Cetak');
        $response->assertSee('Batalkan');
    }

    public function test_dokter_can_search_santri_via_live_search(): void
    {
        $response = $this->actingAs($this->dokter)->getJson(route('santri.search', ['q' => 'Zainal']));

        $response->assertStatus(200);
        $response->assertJsonFragment([
            'id_santri' => $this->santri->id_santri,
            'nama' => 'Zainal Abidin',
        ]);
    }

    public function test_perawat_can_search_santri_via_live_search(): void
    {
        $response = $this->actingAs($this->perawat)->getJson(route('santri.search', ['q' => 'RM-0005']));

        $response->assertStatus(200);
        $response->assertJsonFragment([
            'id_santri' => $this->santri->id_santri,
            'nama' => 'Zainal Abidin',
        ]);
    }

    public function test_buat_surat_baru_tanpa_pendaftaran_otomatis_masuk_ke_kasir_dan_dapat_dibayar(): void
    {
        // 1. Dokter membuat surat izin pulang langsung dari menu Surat tanpa alur pendaftaran antrean
        $payload = [
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'diagnosis' => 'Demam dan Butuh Istirahat',
            'tanggal_mulai' => '2026-10-21',
            'tanggal_selesai' => '2026-10-24',
            'lama_hari' => 4,
            'nama_penanggung_jawab' => 'Wali Santri',
            'no_wa' => '081234567890',
            'isi_surat' => 'Santri dipulangkan untuk beristirahat.',
        ];

        $respStore = $this->actingAs($this->dokter)->post(route('surat.store'), $payload);
        $respStore->assertRedirect();

        /** @var Surat $surat */
        $surat = Surat::query()->where('id_santri', $this->santri->id_santri)->latest('id_surat')->firstOrFail();

        // 2. Pastikan tagihan otomatis terbuat dan terhubung ke surat dengan status BELUM_LUNAS
        $this->assertDatabaseHas('pembayaran', [
            'id_surat' => $surat->id_surat,
            'status' => 'BELUM_LUNAS',
            'biaya_surat' => 5000.00,
            'grand_total' => 5000.00,
        ]);

        /** @var \App\Models\Pembayaran $pembayaran */
        $pembayaran = \App\Models\Pembayaran::query()->where('id_surat', $surat->id_surat)->firstOrFail();

        // 3. Login sebagai staf Kasir (FO / Kasir) dan verifikasi data muncul di menu pembayaran
        $kasirUser = User::create([
            'username' => 'kasir_test',
            'nama_lengkap' => 'Kasir Utama',
            'password' => Hash::make('password123'),
            'role' => UserRole::Fo,
            'status' => UserStatus::Aktif,
        ]);

        $respKasirIndex = $this->actingAs($kasirUser)->get(route('pembayaran.index'));
        $respKasirIndex->assertStatus(200);
        $respKasirIndex->assertSee($pembayaran->no_pembayaran);
        $respKasirIndex->assertSee('Zainal Abidin');

        // Dokter menyetujui surat medis (ACC)
        $this->actingAs($this->dokter)->post(route('surat.approve', $surat->id_surat))->assertRedirect();

        // 4. Kasir memproses pembayaran tagihan surat tersebut
        $respBayar = $this->actingAs($kasirUser)->postJson(route('pembayaran.bayar', $pembayaran->id_pembayaran), [
            'nominal_bayar' => 5000.00,
            'metode_pembayaran' => 'TUNAI',
        ]);

        $respBayar->assertStatus(200);
        $respBayar->assertJsonPath('status', true);

        // 5. Verifikasi tagihan lunas dan surat otomatis siap / disetujui untuk dicetak
        $this->assertDatabaseHas('pembayaran', [
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'status' => 'LUNAS',
            'total_bayar' => 5000.00,
        ]);

        $surat->refresh();
        $this->assertContains($surat->status, ['DISETUJUI', 'DICETAK']);
    }

    public function test_surat_pulang_accepts_past_date_for_tanggal_mulai(): void
    {
        $pastStart = Carbon::today()->subDays(3)->toDateString();
        $pastEnd = Carbon::today()->addDays(2)->toDateString();

        $payload = [
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'diagnosis' => 'Pemulihan Cedera Fisik',
            'tanggal_mulai' => $pastStart,
            'tanggal_selesai' => $pastEnd,
            'nama_penanggung_jawab' => 'Wali Santri',
        ];

        $response = $this->actingAs($this->dokter)->post(route('surat.store'), $payload);
        $response->assertRedirect();

        /** @var Surat $surat */
        $surat = Surat::query()->where('id_santri', $this->santri->id_santri)->latest('id_surat')->firstOrFail();
        $this->assertEquals($pastStart, $surat->tanggal_mulai?->toDateString());
        $this->assertEquals($pastEnd, $surat->tanggal_selesai?->toDateString());
        $this->assertEquals(6, $surat->lama_hari); // 3 days ago until 2 days from now = 6 days inclusive
    }

    public function test_surat_pulang_auto_calculates_tanggal_selesai_from_durasi(): void
    {
        $startDate = Carbon::today()->toDateString();
        $expectedEndDate = Carbon::today()->addDays(2)->toDateString(); // 3 days total

        $payload = [
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'diagnosis' => 'Observasi Gejala Demam',
            'tanggal_mulai' => $startDate,
            'lama_hari' => 3,
            // tanggal_selesai sengaja tidak dikirim untuk memvalidasi auto-calculation
            'nama_penanggung_jawab' => 'Wali Santri',
        ];

        $response = $this->actingAs($this->dokter)->post(route('surat.store'), $payload);
        $response->assertRedirect();

        /** @var Surat $surat */
        $surat = Surat::query()->where('id_santri', $this->santri->id_santri)->latest('id_surat')->firstOrFail();
        $this->assertEquals($startDate, $surat->tanggal_mulai?->toDateString());
        $this->assertEquals($expectedEndDate, $surat->tanggal_selesai?->toDateString());
        $this->assertEquals(3, $surat->lama_hari);
    }

    public function test_surat_pulang_validates_required_tanggal_selesai_when_empty(): void
    {
        $payload = [
            'id_santri' => $this->santri->id_santri,
            'jenis_surat' => 'PULANG',
            'diagnosis' => 'Observasi Gejala Demam',
            'tanggal_mulai' => Carbon::today()->toDateString(),
            'tanggal_selesai' => null,
            'lama_hari' => null,
        ];

        $response = $this->actingAs($this->dokter)->post(route('surat.store'), $payload);
        $response->assertSessionHasErrors(['tanggal_selesai']);
    }
}

