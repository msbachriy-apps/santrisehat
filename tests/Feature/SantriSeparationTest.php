<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\SantriGender;
use App\Enums\SantriStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SantriSeparationTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::query()->create([
            'username' => 'admin_sep',
            'nama_lengkap' => 'Admin Pemisahan',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);
    }

    public function test_kiosk_register_baru_separates_santri_baru_and_umum_by_tipe_pasien(): void
    {
        $resSantri = $this->postJson('/kiosk/daftar-baru', [
            'jenis_pasien' => 'SANTRI_BARU',
            'nama_lengkap' => 'Santri Tanpa NIS',
            'jenis_kelamin' => 'L',
            'asrama' => 'Al-Falah',
            'keluhan_awal' => 'Demam ringan',
        ]);

        $resSantri->assertStatus(200)->assertJsonPath('status', true);

        $santriBaru = Santri::query()->where('nama', 'SANTRI TANPA NIS')->first();
        $this->assertNotNull($santriBaru);
        $this->assertSame(Santri::TIPE_SANTRI, $santriBaru->tipe_pasien);
        $this->assertNull($santriBaru->no_induk);

        $resUmum = $this->postJson('/kiosk/daftar-baru', [
            'jenis_pasien' => 'UMUM',
            'nama_lengkap' => 'Tamu Asatidz',
            'jenis_kelamin' => 'L',
            'kategori_pasien' => 'ASATIDZ',
            'unit_tugas' => 'Madrasah Aliyah',
            'keluhan_awal' => 'Pusing',
        ]);

        $resUmum->assertStatus(200)->assertJsonPath('status', true);

        $pasienUmum = Santri::query()->where('nama', 'TAMU ASATIDZ')->first();
        $this->assertNotNull($pasienUmum);
        $this->assertSame(Santri::TIPE_UMUM, $pasienUmum->tipe_pasien);
    }

    public function test_santri_index_tabs_separate_santri_and_umum_and_controls(): void
    {
        $admin = $this->createAdmin();

        Santri::query()->create([
            'id_santri' => 'NIS-1001',
            'no_induk' => 'NIS-1001',
            'no_rm' => 'RM-1001',
            'nama' => 'Ahmad Santri Tetap',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'Al-Ikhlas',
            'status' => SantriStatus::Aktif,
            'tipe_pasien' => Santri::TIPE_SANTRI,
        ]);

        $umum = Santri::query()->create([
            'id_santri' => 'UMUM-2001',
            'no_induk' => null,
            'no_rm' => 'RM-2001',
            'nama' => 'Bapak Tamu Umum',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'UMUM',
            'status' => SantriStatus::Aktif,
            'tipe_pasien' => Santri::TIPE_UMUM,
        ]);

        $resSantriTab = $this->actingAs($admin)->get('/santri');
        $resSantriTab->assertStatus(200)
            ->assertViewHas('activeTab', Santri::TIPE_SANTRI)
            ->assertViewHas('totalSantri', 1)
            ->assertViewHas('totalUmum', 1)
            ->assertSee('Ahmad Santri Tetap')
            ->assertDontSee('Bapak Tamu Umum')
            ->assertSee('Import Data')
            ->assertSee('Tambah Santri Baru');

        $resUmumTab = $this->actingAs($admin)->get('/santri?tipe=UMUM');
        $resUmumTab->assertStatus(200)
            ->assertViewHas('activeTab', Santri::TIPE_UMUM)
            ->assertSee('Bapak Tamu Umum')
            ->assertDontSee('Ahmad Santri Tetap')
            ->assertDontSee('Tambah Santri Baru')
            ->assertDontSee('Import Excel / CSV')
            ->assertDontSee(route('santri.edit', $umum->id_santri));
    }

    public function test_umum_patient_cannot_be_edited_or_updated_in_master_santri(): void
    {
        $admin = $this->createAdmin();

        $umum = Santri::query()->create([
            'id_santri' => 'UMUM-3001',
            'no_induk' => null,
            'no_rm' => 'RM-3001',
            'nama' => 'Ustadz Arif',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'UMUM',
            'status' => SantriStatus::Aktif,
            'tipe_pasien' => Santri::TIPE_UMUM,
        ]);

        $this->actingAs($admin)
            ->get("/santri/{$umum->id_santri}/edit")
            ->assertRedirect(route('santri.index', ['tipe' => Santri::TIPE_UMUM]))
            ->assertSessionHas('warning');

        $this->actingAs($admin)
            ->putJson("/santri/{$umum->id_santri}", [
                'nama' => 'Ubah Nama',
                'jenis_kelamin' => 'L',
                'status' => 'AKTIF',
            ])
            ->assertStatus(403)
            ->assertJsonPath('status', false);

        $this->assertSame('Ustadz Arif', $umum->fresh()->nama);
    }

    public function test_import_santri_does_not_overwrite_umum_records(): void
    {
        $admin = $this->createAdmin();

        $umum = Santri::query()->create([
            'id_santri' => '2026999',
            'no_induk' => null,
            'no_rm' => 'RM-9999',
            'nama' => 'Pasien Umum Terlindung',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'UMUM',
            'status' => SantriStatus::Aktif,
            'tipe_pasien' => Santri::TIPE_UMUM,
        ]);

        $csv = "nis,nama,jenis_kelamin,asrama\n2026888,Santri Import Baru,L,Al-Falah\n";
        $file = UploadedFile::fake()->createWithContent('santri.csv', $csv);

        $service = app(\App\Services\SantriImportService::class);
        $result = $service->importFromFile($file, true, $admin->id_user);

        $this->assertSame(1, $result['created']);
        $imported = Santri::query()->where('no_induk', '2026888')->first();
        $this->assertNotNull($imported);
        $this->assertSame(Santri::TIPE_SANTRI, $imported->tipe_pasien);

        $this->assertSame('Pasien Umum Terlindung', $umum->fresh()->nama);
        $this->assertSame(Santri::TIPE_UMUM, $umum->fresh()->tipe_pasien);
    }

    public function test_nis_label_displays_human_readable_text_instead_of_generated_sis_id(): void
    {
        $admin = $this->createAdmin();

        $santriWithNis = Santri::query()->create([
            'id_santri' => '355627',
            'no_induk' => '355627',
            'no_rm' => 'RM-7001',
            'nama' => 'Santri Punya NIS',
            'jenis_kelamin' => SantriGender::L,
            'status' => SantriStatus::Aktif,
            'tipe_pasien' => Santri::TIPE_SANTRI,
        ]);

        $santriNoNis = Santri::query()->create([
            'id_santri' => 'SIS-20261204-0003',
            'no_induk' => null,
            'no_rm' => 'RM-7002',
            'nama' => 'Santri Tanpa NIS',
            'jenis_kelamin' => SantriGender::L,
            'status' => SantriStatus::Aktif,
            'tipe_pasien' => Santri::TIPE_SANTRI,
        ]);

        $umum = Santri::query()->create([
            'id_santri' => 'SIS-20261204-0004',
            'no_induk' => null,
            'no_rm' => 'RM-7003',
            'nama' => 'Tamu Umum Tanpa NIS',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'UMUM',
            'status' => SantriStatus::Aktif,
            'tipe_pasien' => Santri::TIPE_UMUM,
        ]);

        $this->assertSame('355627', $santriWithNis->nis_label);
        $this->assertSame('Belum ada NIS', $santriNoNis->nis_label);
        $this->assertSame('Pasien Umum', $umum->nis_label);

        $this->actingAs($admin)
            ->get(route('santri.show', $santriNoNis->id_santri))
            ->assertOk()
            ->assertSee('Belum ada NIS')
            ->assertDontSee('NIS: SIS-20261204-0003');

        $this->actingAs($admin)
            ->get(route('santri.show', $umum->id_santri))
            ->assertOk()
            ->assertSee('Pasien Umum')
            ->assertDontSee('NIS: SIS-20261204-0004');

        $this->actingAs($admin)
            ->getJson(route('santri.search', ['q' => 'RM-7003']))
            ->assertOk()
            ->assertJsonPath('0.nis_label', 'Pasien Umum');
    }
}
