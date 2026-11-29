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

class SantriImportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $adminMaster;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'username' => 'admin_test',
            'nama_lengkap' => 'Administrator Poskestren',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);

        $this->adminMaster = User::create([
            'username' => 'admin_master_test',
            'nama_lengkap' => 'Admin Master Data Santri',
            'password' => Hash::make('password123'),
            'role' => UserRole::AdminMaster,
            'status' => UserStatus::Aktif,
        ]);
    }

    public function test_user_can_download_import_template(): void
    {
        $response = $this->actingAs($this->admin)->get(route('santri.template-import'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Disposition', 'attachment; filename="template_import_santri.csv"');

        $content = $response->getContent();
        $this->assertStringContainsString('No', $content);
        $this->assertStringContainsString('NIS', $content);
        $this->assertStringContainsString('Nama', $content);
        $this->assertStringContainsString('Jenis Kelamin', $content);
        $this->assertStringContainsString('Tempat Lahir', $content);
        $this->assertStringContainsString('Tanggal Lahir', $content);
        $this->assertStringContainsString('Kelurahan', $content);
        $this->assertStringContainsString('Kecamatan', $content);
        $this->assertStringContainsString('Kabupaten', $content);
        $this->assertStringContainsString('Provinsi', $content);
        $this->assertStringContainsString('Nama Ayah', $content);
        $this->assertStringContainsString('Nama Ibu', $content);
    }

    public function test_can_import_using_exact_spreadsheet_template_headers_with_no_column(): void
    {
        $csvContent = "No,NIS,Nama,Jenis Kelamin,Tempat Lahir,Tanggal Lahir,Asrama,Kamar,Sekolah,Kelas,Alamat,Kelurahan,Kecamatan,Kabupaten,Provinsi,Nama Ayah,Nama Ibu\n" .
                      "1,2026901,Faris Al-Attas,Putra,Pamekasan,2009-05-15,Al-Falah,Kamar 01,MTs Darul Ulum,VII-A,Jl. Raya No. 1,Desa A,Kecamatan B,Kabupaten Pamekasan,Jawa Timur,Ayah Faris,Ibu Faris\n" .
                      "2,2026902,Siti Aminah Zahra,Putri,Surabaya,2010-02-20,Khadijah,Kamar 02,SMP Islam,VII-B,Jl. Melati No. 5,Desa C,Kecamatan D,Kota Surabaya,Jawa Timur,Ayah Siti,Ibu Siti";

        $file = UploadedFile::fake()->createWithContent('santri_template_resmi.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('santri.import'), [
            'file' => $file,
            'update_existing' => '1',
        ]);

        $response->assertRedirect(route('santri.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('santri', [
            'no_induk' => '2026901',
            'nama' => 'Faris Al-Attas',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Pamekasan',
            'asrama' => 'Al-Falah',
            'kamar' => 'Kamar 01',
            'sekolah' => 'MTs Darul Ulum',
            'kelas' => 'VII-A',
            'alamat' => 'Jl. Raya No. 1',
            'kelurahan' => 'Desa A',
            'kecamatan' => 'Kecamatan B',
            'kabupaten' => 'Kabupaten Pamekasan',
            'provinsi' => 'Jawa Timur',
            'nama_ayah' => 'Ayah Faris',
            'nama_ibu' => 'Ibu Faris',
            'status' => 'AKTIF',
        ]);

        $this->assertDatabaseHas('santri', [
            'no_induk' => '2026902',
            'nama' => 'Siti Aminah Zahra',
            'jenis_kelamin' => 'P',
        ]);
    }

    public function test_can_import_new_santri_via_csv_and_auto_generates_id_and_no_rm(): void
    {
        $csvContent = "no_induk,nama,jenis_kelamin,tempat_lahir,tanggal_lahir,asrama,kamar,sekolah,kelas,alamat,kelurahan,kecamatan,kabupaten,provinsi,nama_ayah,nama_ibu\n" .
                      "2026101,Ahmad Fauzi Shiddiq,Putra,Pamekasan,2009-04-12,Al-Falah,Kamar 03,MTs Darul Ulum,VII-A,Jl. Raya Pesantren No. 12,Sidomulyo,Batu,Kota Batu,Jawa Timur,H. Mahmud Fauzi,Hj. Siti Aminah\n" .
                      "2026102,Siti Nurhaliza,Putri,Malang,2010-09-21,Khadijah,Kamar 01,SMP Islam,VII-B,Dusun Krajan RT 01 RW 02,Sisir,Batu,Kota Batu,Jawa Timur,Drs. H. Mulyadi,Hj. Ruqoyyah";

        $file = UploadedFile::fake()->createWithContent('santri_baru.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('santri.import'), [
            'file' => $file,
            'update_existing' => '1',
        ]);

        $response->assertRedirect(route('santri.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('santri', [
            'no_induk' => '2026101',
            'nama' => 'Ahmad Fauzi Shiddiq',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Pamekasan',
            'asrama' => 'Al-Falah',
            'kamar' => 'Kamar 03',
            'sekolah' => 'MTs Darul Ulum',
            'kelas' => 'VII-A',
            'alamat' => 'Jl. Raya Pesantren No. 12',
            'kelurahan' => 'Sidomulyo',
            'kecamatan' => 'Batu',
            'kabupaten' => 'Kota Batu',
            'provinsi' => 'Jawa Timur',
            'nama_ayah' => 'H. Mahmud Fauzi',
            'nama_ibu' => 'Hj. Siti Aminah',
            'status' => 'AKTIF',
        ]);

        $this->assertDatabaseHas('santri', [
            'no_induk' => '2026102',
            'nama' => 'Siti Nurhaliza',
            'jenis_kelamin' => 'P',
            'tempat_lahir' => 'Malang',
            'kelurahan' => 'Sisir',
            'status' => 'AKTIF',
        ]);

        $santri1 = Santri::where('no_induk', '2026101')->firstOrFail();
        $this->assertEquals('2009-04-12', $santri1->tanggal_lahir?->format('Y-m-d'));
        $this->assertEquals('2026101', $santri1->id_santri);
        $this->assertStringStartsWith('RM-', $santri1->no_rm);

        $santri2 = Santri::where('no_induk', '2026102')->firstOrFail();
        $this->assertEquals('2010-09-21', $santri2->tanggal_lahir?->format('Y-m-d'));
        $this->assertEquals('2026102', $santri2->id_santri);
        $this->assertStringStartsWith('RM-', $santri2->no_rm);
        $this->assertNotEquals($santri1->no_rm, $santri2->no_rm);
    }

    public function test_upsert_updates_existing_santri_without_overwriting_no_rm_or_id_santri(): void
    {
        // Pre-existing Santri with custom RM and ID
        $existing = Santri::create([
            'id_santri' => '2025999',
            'no_induk' => '2025999',
            'no_rm' => 'RM-00999',
            'nama' => 'Santri Lama Banget',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'Asrama Lawas',
            'kamar' => 'Kamar 99',
            'alamat' => 'Alamat Asli Lama',
            'kelurahan' => 'Desa Lama',
            'status' => SantriStatus::Aktif,
        ]);

        $csvContent = "no_induk,nama,jenis_kelamin,tempat_lahir,tanggal_lahir,asrama,kamar,sekolah,kelas,alamat,kelurahan,kecamatan,kabupaten,provinsi,nama_ayah,nama_ibu\n" .
                      "2025999,Santri Telah Diperbarui,Putra,Surabaya,2008-01-15,Asrama Baru,Kamar 05,SMA Unggulan,XI IPA,Jl. Pesantren Baru No. 1,Desa Anyar,Pujon,Kabupaten Malang,Jawa Timur,Ayah Baru,Ibu Baru";

        $file = UploadedFile::fake()->createWithContent('update_santri.csv', $csvContent);

        $response = $this->actingAs($this->adminMaster)->post(route('santri.import'), [
            'file' => $file,
            'update_existing' => '1',
        ]);

        $response->assertRedirect(route('santri.index'));
        $response->assertSessionHas('success', 'Import selesai: 0 santri baru ditambahkan, 1 data santri diperbarui, 0 data dilewati (tidak ada perubahan).');

        $existing->refresh();

        // Critical assertions: PK and Medical Record number MUST remain unaltered!
        $this->assertEquals('2025999', $existing->id_santri);
        $this->assertEquals('RM-00999', $existing->no_rm);

        // Updated attributes
        $this->assertEquals('Santri Telah Diperbarui', $existing->nama);
        $this->assertEquals('Asrama Baru', $existing->asrama);
        $this->assertEquals('Kamar 05', $existing->kamar);
        $this->assertEquals('SMA Unggulan', $existing->sekolah);
        $this->assertEquals('XI IPA', $existing->kelas);
        $this->assertEquals('Jl. Pesantren Baru No. 1', $existing->alamat);
        $this->assertEquals('Desa Anyar', $existing->kelurahan);
        $this->assertEquals('Pujon', $existing->kecamatan);
        $this->assertEquals('Kabupaten Malang', $existing->kabupaten);
        $this->assertEquals('Jawa Timur', $existing->provinsi);
        $this->assertEquals('Ayah Baru', $existing->nama_ayah);
        $this->assertEquals('Ibu Baru', $existing->nama_ibu);
    }

    public function test_import_skips_existing_santri_when_update_existing_is_unchecked(): void
    {
        $existing = Santri::create([
            'id_santri' => '2025888',
            'no_induk' => '2025888',
            'no_rm' => 'RM-00888',
            'nama' => 'Nama Santri Jangan Diubah',
            'jenis_kelamin' => SantriGender::L,
            'status' => SantriStatus::Aktif,
        ]);

        $csvContent = "no_induk,nama,jenis_kelamin\n" .
                      "2025888,Nama Yang Mencoba Menimpa,Putra";

        $file = UploadedFile::fake()->createWithContent('skip_existing.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('santri.import'), [
            'file' => $file,
            'update_existing' => '0',
        ]);

        $response->assertRedirect(route('santri.index'));
        $existing->refresh();

        $this->assertEquals('Nama Santri Jangan Diubah', $existing->nama);
    }

    public function test_import_rejects_invalid_file_extension(): void
    {
        $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $response = $this->actingAs($this->admin)->post(route('santri.import'), [
            'file' => $file,
        ]);

        $response->assertSessionHasErrors('file');
    }

    public function test_import_rejects_file_missing_mandatory_headers(): void
    {
        $csvContent = "kamar,asrama,sekolah\n" .
                      "Kamar 01,Al-Falah,MTs";

        $file = UploadedFile::fake()->createWithContent('bad_headers.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('santri.import'), [
            'file' => $file,
        ]);

        $response->assertSessionHasErrors('file');
    }

    public function test_gender_and_date_variations_are_correctly_normalized(): void
    {
        $csvContent = "no_induk,nama,jenis_kelamin,tanggal_lahir\n" .
                      "2026201,Santri Laki Satu,Laki-laki,25/12/2008\n" .
                      "2026202,Santri Perempuan Satu,Perempuan,2007-03-10\n" .
                      "2026203,Santri Putri Dua,Putri,14-08-2009\n" .
                      "2026204,Santri Putra Tiga,Putra,2006-11-20";

        $file = UploadedFile::fake()->createWithContent('variations.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('santri.import'), [
            'file' => $file,
        ]);

        $response->assertRedirect(route('santri.index'));

        $this->assertDatabaseHas('santri', ['no_induk' => '2026201', 'jenis_kelamin' => 'L']);
        $this->assertDatabaseHas('santri', ['no_induk' => '2026202', 'jenis_kelamin' => 'P']);
        $this->assertDatabaseHas('santri', ['no_induk' => '2026203', 'jenis_kelamin' => 'P']);
        $this->assertDatabaseHas('santri', ['no_induk' => '2026204', 'jenis_kelamin' => 'L']);

        $s1 = Santri::where('no_induk', '2026201')->firstOrFail();
        $this->assertEquals('2008-12-25', $s1->tanggal_lahir?->format('Y-m-d'));

        $s2 = Santri::where('no_induk', '2026202')->firstOrFail();
        $this->assertEquals('2007-03-10', $s2->tanggal_lahir?->format('Y-m-d'));

        $s3 = Santri::where('no_induk', '2026203')->firstOrFail();
        $this->assertEquals('2009-08-14', $s3->tanggal_lahir?->format('Y-m-d'));

        $s4 = Santri::where('no_induk', '2026204')->firstOrFail();
        $this->assertEquals('2006-11-20', $s4->tanggal_lahir?->format('Y-m-d'));
    }

    public function test_index_table_displays_summarized_address_format(): void
    {
        Santri::create([
            'id_santri' => '2026111',
            'no_induk' => '2026111',
            'no_rm' => 'RM-01111',
            'nama' => 'Santri Tampilan Alamat',
            'jenis_kelamin' => SantriGender::L,
            'alamat' => 'Jl. Imam Bonjol Gang 3 No. 4',
            'kelurahan' => 'Sidomulyo',
            'kecamatan' => 'Batu',
            'kabupaten' => 'Kota Batu',
            'provinsi' => 'Jawa Timur',
            'status' => SantriStatus::Aktif,
        ]);

        $response = $this->actingAs($this->admin)->get(route('santri.index'));

        $response->assertStatus(200);
        $response->assertSee('Sidomulyo, Batu, Kota Batu');
        $response->assertSee('Jl. Imam Bonjol Gang 3 No. 4');
        $response->assertSee('Import Excel / CSV');
        $response->assertSee('Format Template');
    }

    public function test_import_skips_row_when_nis_is_empty(): void
    {
        $csvContent = "nis,nama,jenis_kelamin,asrama\n" .
                      ",Santri Baru Tanpa NIS,Putra,Al-Falah\n" .
                      "2026301,Santri Valid,Putra,Al-Falah";

        $file = UploadedFile::fake()->createWithContent('santri_tanpa_nis.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('santri.import'), [
            'file' => $file,
        ]);

        $response->assertRedirect(route('santri.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('santri', [
            'nama' => 'Santri Baru Tanpa NIS',
        ]);
        $this->assertDatabaseHas('santri', [
            'no_induk' => '2026301',
            'nama' => 'Santri Valid',
        ]);
    }

    public function test_import_identical_names_with_different_nis_creates_two_separate_records(): void
    {
        // 2 students with identical name "Ahmad Fauzi", but different NIS
        $csvContent = "nis,nama,jenis_kelamin,tanggal_lahir,asrama\n" .
                      "2026001,Ahmad Fauzi,Putra,2009-04-12,Al-Falah\n" .
                      "2026002,Ahmad Fauzi,Putra,2009-04-12,Khadijah";

        $file = UploadedFile::fake()->createWithContent('nama_kembar.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('santri.import'), [
            'file' => $file,
            'update_existing' => '1',
        ]);

        $response->assertRedirect(route('santri.index'));
        $response->assertSessionHas('success', 'Import selesai: 2 santri baru ditambahkan, 0 data santri diperbarui, 0 data dilewati (tidak ada perubahan).');

        // Verify BOTH exist as distinct records in the database
        $this->assertEquals(2, Santri::where('nama', 'Ahmad Fauzi')->count());

        $santri1 = Santri::where('no_induk', '2026001')->firstOrFail();
        $this->assertEquals('Ahmad Fauzi', $santri1->nama);
        $this->assertEquals('Al-Falah', $santri1->asrama);

        $santri2 = Santri::where('no_induk', '2026002')->firstOrFail();
        $this->assertEquals('Ahmad Fauzi', $santri2->nama);
        $this->assertEquals('Khadijah', $santri2->asrama);

        // Medical Record numbers must be unique
        $this->assertNotEquals($santri1->no_rm, $santri2->no_rm);
    }

    public function test_import_preserves_leading_zeros_in_nis(): void
    {
        $csvContent = "nis,nama,jenis_kelamin\n" .
                      "012345,Santri Kode Nol Depan,Putra";

        $file = UploadedFile::fake()->createWithContent('nis_nol.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('santri.import'), [
            'file' => $file,
        ]);

        $response->assertRedirect(route('santri.index'));

        $this->assertDatabaseHas('santri', [
            'no_induk' => '012345',
            'id_santri' => '012345',
            'nama' => 'Santri Kode Nol Depan',
        ]);

        $santri = Santri::where('no_induk', '012345')->firstOrFail();
        $this->assertSame('012345', $santri->no_induk);
        $this->assertSame('012345', $santri->id_santri);
    }

    public function test_smart_import_and_selective_update_with_conditions_1_2_3(): void
    {
        // Setup Existing Santri 1: Will have changes (Kondisi 3: Selective Update)
        Santri::create([
            'id_santri' => '2026501',
            'no_induk' => '2026501',
            'no_rm' => 'RM-00501',
            'nama' => 'Santri Berubah Kelas',
            'jenis_kelamin' => SantriGender::L,
            'kelas' => 'VII-A',
            'asrama' => 'Al-Falah',
            'kamar' => 'Kamar 01',
            'alamat' => 'Alamat Asli',
            'status' => SantriStatus::Aktif,
        ]);

        // Setup Existing Santri 2: Identical data (Kondisi 2: Skip without DB update)
        Santri::create([
            'id_santri' => '2026502',
            'no_induk' => '2026502',
            'no_rm' => 'RM-00502',
            'nama' => 'Santri Identik Tetap',
            'jenis_kelamin' => SantriGender::P,
            'kelas' => 'VIII-B',
            'asrama' => 'Khadijah',
            'kamar' => 'Kamar 02',
            'alamat' => 'Alamat Tetap',
            'status' => SantriStatus::Aktif,
        ]);

        // CSV containing:
        // Row 1 (2026501): Naik kelas ke VIII-A, pindah kamar ke Kamar 05 (Kondisi 3)
        // Row 2 (2026502): Identik sama persis (Kondisi 2)
        // Row 3 (2026503): Belum ada di database -> Santri Baru (Kondisi 1)
        $csvContent = implode("\n", [
            'nis,nama,jenis_kelamin,kelas,asrama,kamar,alamat,status',
            '2026501,Santri Berubah Kelas,L,VIII-A,Al-Falah,Kamar 05,Alamat Asli,AKTIF',
            '2026502,Santri Identik Tetap,P,VIII-B,Khadijah,Kamar 02,Alamat Tetap,AKTIF',
            '2026503,Santri Baru Masuk,L,VII-A,Al-Hikmah,Kamar 01,Jl. Pesantren Baru,',
        ]);

        $file = UploadedFile::fake()->createWithContent('smart_conditions.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('santri.import'), [
            'file' => $file,
            'update_existing' => '1',
        ]);

        $response->assertRedirect(route('santri.index'));

        // Assert notification summary message format
        $expectedMsg = 'Import selesai: 1 santri baru ditambahkan, 1 data santri diperbarui, 1 data dilewati (tidak ada perubahan).';
        $response->assertSessionHas('success', $expectedMsg);

        $summary = session('import_summary');
        $this->assertEquals(3, $summary['total_dibaca']);
        $this->assertEquals(1, $summary['total_ditambahkan']);
        $this->assertEquals(1, $summary['total_diperbarui']);
        $this->assertEquals(1, $summary['total_dilewati']);

        // Verify Kondisi 3 (Selective Update): Only changed fields updated, RM & ID preserved
        $s1 = Santri::where('no_induk', '2026501')->firstOrFail();
        $this->assertEquals('VIII-A', $s1->kelas); // changed
        $this->assertEquals('Kamar 05', $s1->kamar); // changed
        $this->assertEquals('Al-Falah', $s1->asrama); // unchanged
        $this->assertEquals('RM-00501', $s1->no_rm); // preserved!
        $this->assertEquals('2026501', $s1->id_santri); // preserved!

        // Verify Kondisi 2 (Identical Skip): RM & ID preserved, unchanged
        $s2 = Santri::where('no_induk', '2026502')->firstOrFail();
        $this->assertEquals('RM-00502', $s2->no_rm);
        $this->assertEquals('Santri Identik Tetap', $s2->nama);

        // Verify Kondisi 1 (Data Baru): Generated RM, default status AKTIF
        $s3 = Santri::where('no_induk', '2026503')->firstOrFail();
        $this->assertEquals('Santri Baru Masuk', $s3->nama);
        $this->assertNotEmpty($s3->no_rm);
        $this->assertStringStartsWith('RM-', $s3->no_rm);
        $this->assertEquals(SantriStatus::Aktif, $s3->status);
    }
}
