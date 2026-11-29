<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MasterStatus;
use App\Enums\SantriGender;
use App\Enums\SantriStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\MasterObat;
use App\Models\MasterPenyakit;
use App\Models\MasterTindakan;
use App\Models\Santri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SmartImportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'username' => 'admin_smart_import',
            'nama_lengkap' => 'Administrator Poskestren',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);
    }

    public function test_user_can_download_all_csv_templates(): void
    {
        // 1. Santri Template
        $resSantri = $this->actingAs($this->admin)->get(route('santri.template'));
        $resSantri->assertStatus(200);
        $resSantri->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('nis,no_rm,nama_lengkap,jenis_kelamin,tanggal_lahir,asrama,kamar,kelas,wali_santri,no_hp_wali,alamat', $resSantri->getContent());
        $this->assertStringContainsString('Ahmad Fauzi Shiddiq', $resSantri->getContent());

        // 2. Master Obat Template
        $resObat = $this->actingAs($this->admin)->get(route('master-obat.template'));
        $resObat->assertStatus(200);
        $this->assertStringContainsString('kode_obat,nama_obat,kategori,satuan,stok_awal,harga_beli,harga_jual,stok_minimum', $resObat->getContent());
        $this->assertStringContainsString('Paracetamol 500mg', $resObat->getContent());

        // 3. Master Penyakit Template
        $resPenyakit = $this->actingAs($this->admin)->get(route('master-penyakit.template'));
        $resPenyakit->assertStatus(200);
        $this->assertStringContainsString('kode_icd,nama_penyakit,kategori,deskripsi', $resPenyakit->getContent());
        $this->assertStringContainsString('Nasofaringitis akut (Common Cold)', $resPenyakit->getContent());

        // 4. Master Tindakan Template
        $resTindakan = $this->actingAs($this->admin)->get(route('master-tindakan.template'));
        $resTindakan->assertStatus(200);
        $this->assertStringContainsString('kode_tindakan,nama_tindakan,kategori,tarif', $resTindakan->getContent());
        $this->assertStringContainsString('Pembersihan & Rawat Luka', $resTindakan->getContent());
    }

    public function test_smart_import_santri_updates_matching_nis_and_inserts_new_with_generated_rm(): void
    {
        Santri::create([
            'id_santri' => '2026101',
            'no_induk' => '2026101',
            'no_rm' => 'RM-00001',
            'nama' => 'Ahmad Fauzi Shiddiq',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'Asrama Lama',
            'status' => SantriStatus::Aktif,
        ]);

        $csvContent = implode("\n", [
            'nis,no_rm,nama_lengkap,jenis_kelamin,tanggal_lahir,asrama,kamar,kelas,wali_santri,no_hp_wali,alamat',
            '2026101,,Ahmad Fauzi Shiddiq,L,2009-04-12,Al-Falah,Kamar 03,VII-A,H. Mahmud Fauzi,081234567890,Jl. Pesantren No. 12',
            '2026102,,Budi Santoso,L,2010-05-15,Al-Hikmah,Kamar 01,VIII-B,Santoso,081987654321,Jl. Melati No. 5',
        ]);

        $file = UploadedFile::fake()->createWithContent('santri_smart.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('santri.import'), [
            'file' => $file,
        ]);

        $response->assertRedirect(route('santri.index'));
        $response->assertSessionHas('import_summary');
        $response->assertSessionHas('success');

        $summary = session('import_summary');
        $this->assertEquals(2, $summary['total_dibaca']);
        $this->assertEquals(1, $summary['total_ditambahkan']);
        $this->assertEquals(1, $summary['total_diperbarui']);
        $this->assertEquals(0, $summary['total_dilewati']);

        // Check updated existing santri
        $updatedSantri = Santri::where('no_induk', '2026101')->first();
        $this->assertNotNull($updatedSantri);
        $this->assertEquals('Al-Falah', $updatedSantri->asrama);
        $this->assertEquals('Kamar 03', $updatedSantri->kamar);
        $this->assertEquals('H. Mahmud Fauzi', $updatedSantri->nama_ayah);
        // Ensure old medical record number was NOT overwritten
        $this->assertEquals('RM-00001', $updatedSantri->no_rm);

        // Check newly inserted santri
        $newSantri = Santri::where('no_induk', '2026102')->first();
        $this->assertNotNull($newSantri);
        $this->assertEquals('Budi Santoso', $newSantri->nama);
        $this->assertNotNull($newSantri->no_rm);
        $this->assertStringStartsWith('RM-', $newSantri->no_rm);
        $this->assertNotEquals('RM-00001', $newSantri->no_rm);

        // Total santri should be exactly 2
        $this->assertEquals(2, Santri::count());
    }

    public function test_smart_import_santri_skips_when_nis_is_empty(): void
    {
        Santri::create([
            'id_santri' => 'SIS-EXISTING-1',
            'no_induk' => '2026991',
            'no_rm' => 'RM-00050',
            'nama' => 'Nur Aisyah Wardani',
            'jenis_kelamin' => SantriGender::P,
            'asrama' => 'Khadijah',
            'kamar' => 'Kamar Lama',
            'status' => SantriStatus::Aktif,
        ]);

        $csvContent = implode("\n", [
            'nis,no_rm,nama_lengkap,jenis_kelamin,tanggal_lahir,asrama,kamar,kelas,wali_santri,no_hp_wali,alamat',
            ',,Nur Aisyah Wardani,P,,Khadijah,Kamar 09,IX-A,Ahmad Subandi,081234567891,Dusun Anyar',
        ]);

        $file = UploadedFile::fake()->createWithContent('santri_match_name.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('santri.import'), [
            'file' => $file,
        ]);

        $response->assertRedirect(route('santri.index'));
        $summary = session('import_summary');
        $this->assertEquals(0, $summary['total_diperbarui']);
        $this->assertEquals(0, $summary['total_ditambahkan']);
        $this->assertEquals(1, $summary['total_dilewati']);

        $santri = Santri::where('nama', 'Nur Aisyah Wardani')->first();
        $this->assertEquals('Kamar Lama', $santri->kamar);
        $this->assertEquals('RM-00050', $santri->no_rm);
        $this->assertEquals(1, Santri::count());
    }

    public function test_smart_import_obat_updates_price_without_overwriting_physical_stock(): void
    {
        MasterObat::create([
            'kode_obat' => 'OBT-001',
            'nama_obat' => 'Paracetamol 500mg',
            'kategori' => 'Analgesik',
            'satuan' => 'Strip',
            'stok' => 75,
            'harga_beli' => 3000,
            'harga_jual' => 4500,
            'stok_minimum' => 5,
            'status' => MasterStatus::Aktif,
        ]);

        $csvContent = implode("\n", [
            'kode_obat,nama_obat,kategori,satuan,stok_awal,harga_beli,harga_jual,stok_minimum',
            'OBT-001,Paracetamol 500mg,Tablet,Strip,100,5500,8000,10',
            'OBT-002,Amoxicillin 500mg,Antibiotik,Kapsul,50,4000,6000,10',
        ]);

        $file = UploadedFile::fake()->createWithContent('obat_smart.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('master-obat.import'), [
            'file' => $file,
        ]);

        $response->assertRedirect(route('obat.index'));
        $response->assertSessionHas('import_summary');

        $summary = session('import_summary');
        $this->assertEquals(2, $summary['total_dibaca']);
        $this->assertEquals(1, $summary['total_ditambahkan']);
        $this->assertEquals(1, $summary['total_diperbarui']);

        $obat1 = MasterObat::where('kode_obat', 'OBT-001')->first();
        $this->assertNotNull($obat1);
        // Critical: physical stock 75 must be preserved (not overwritten by stok_awal 100)
        $this->assertEquals(75, $obat1->stok);
        $this->assertEquals(5500, $obat1->harga_beli);
        $this->assertEquals(8000, $obat1->harga_jual);
        $this->assertEquals(10, $obat1->stok_minimum);

        $obat2 = MasterObat::where('kode_obat', 'OBT-002')->first();
        $this->assertNotNull($obat2);
        $this->assertEquals(50, $obat2->stok);
        $this->assertEquals(4000, $obat2->harga_beli);
        $this->assertEquals(6000, $obat2->harga_jual);
    }

    public function test_smart_import_obat_increments_stock_when_stok_tambah_is_provided(): void
    {
        MasterObat::create([
            'kode_obat' => 'OBT-010',
            'nama_obat' => 'Antasida Doen',
            'satuan' => 'Tablet',
            'stok' => 20,
            'harga_beli' => 2000,
            'harga_jual' => 3500,
        ]);

        $csvContent = implode("\n", [
            'kode_obat,nama_obat,kategori,satuan,stok_awal,harga_beli,harga_jual,stok_minimum,stok_tambah',
            'OBT-010,Antasida Doen,Gastro,Tablet,0,2500,4000,10,35',
        ]);

        $file = UploadedFile::fake()->createWithContent('obat_tambah.csv', $csvContent);

        $this->actingAs($this->admin)->post(route('master-obat.import'), [
            'file' => $file,
        ]);

        $obat = MasterObat::where('kode_obat', 'OBT-010')->first();
        $this->assertEquals(55, $obat->stok); // 20 + 35
        $this->assertEquals(2500, $obat->harga_beli);
    }

    public function test_smart_import_penyakit_and_tindakan_upsert(): void
    {
        // 1. Penyakit Upsert
        MasterPenyakit::create([
            'kode_icd' => 'J00',
            'nama_penyakit' => 'Common Cold Lama',
            'kategori' => 'ISPA',
            'keterangan' => 'Deskripsi lama',
        ]);

        $csvPenyakit = implode("\n", [
            'kode_icd,nama_penyakit,kategori,deskripsi',
            'J00,Nasofaringitis akut,ISPA,Infeksi saluran pernapasan',
            'A09,Diare akut,Pencernaan,Gastroenteritis',
        ]);

        $filePenyakit = UploadedFile::fake()->createWithContent('penyakit.csv', $csvPenyakit);
        $resPenyakit = $this->actingAs($this->admin)->post(route('master-penyakit.import'), [
            'file' => $filePenyakit,
        ]);

        $resPenyakit->assertRedirect(route('penyakit.index'));
        $summaryP = session('import_summary');
        $this->assertEquals(2, $summaryP['total_dibaca']);
        $this->assertEquals(1, $summaryP['total_ditambahkan']);
        $this->assertEquals(1, $summaryP['total_diperbarui']);

        $penyakitUpdated = MasterPenyakit::where('kode_icd', 'J00')->first();
        $this->assertEquals('Nasofaringitis akut', $penyakitUpdated->nama_penyakit);

        // 2. Tindakan Upsert
        MasterTindakan::create([
            'kode_tindakan' => 'TDK-001',
            'nama_tindakan' => 'Rawat Luka Lama',
            'kategori' => 'Bedah',
            'harga' => 10000,
        ]);

        $csvTindakan = implode("\n", [
            'kode_tindakan,nama_tindakan,kategori,tarif',
            'TDK-001,Pembersihan & Rawat Luka,Bedah Minor,20000',
            'TDK-002,Injeksi Vitamin,Umum,15000',
        ]);

        $fileTindakan = UploadedFile::fake()->createWithContent('tindakan.csv', $csvTindakan);
        $resTindakan = $this->actingAs($this->admin)->post(route('master-tindakan.import'), [
            'file' => $fileTindakan,
        ]);

        $resTindakan->assertRedirect(route('tindakan.index'));
        $summaryT = session('import_summary');
        $this->assertEquals(2, $summaryT['total_dibaca']);
        $this->assertEquals(1, $summaryT['total_ditambahkan']);
        $this->assertEquals(1, $summaryT['total_diperbarui']);

        $tindakanUpdated = MasterTindakan::where('kode_tindakan', 'TDK-001')->first();
        $this->assertEquals(20000, $tindakanUpdated->harga);
    }

    public function test_smart_import_tracks_invalid_rows_in_flash_summary(): void
    {
        $csvContent = implode("\n", [
            'nis,no_rm,nama_lengkap,jenis_kelamin,tanggal_lahir,asrama,kamar,kelas,wali_santri,no_hp_wali,alamat',
            '2026199,,Ahmad Sahal,L,2009-01-01,Al-Falah,Kamar 01,VII-A,Bapak,081234,Alamat',
            '2026200,,,,,,,,,', // Empty name -> should be skipped and logged in detail_gagal
        ]);

        $file = UploadedFile::fake()->createWithContent('santri_invalid.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('santri.import'), [
            'file' => $file,
        ]);

        $response->assertRedirect(route('santri.index'));
        $summary = session('import_summary');
        $this->assertEquals(2, $summary['total_dibaca']);
        $this->assertEquals(1, $summary['total_ditambahkan']);
        $this->assertEquals(1, $summary['total_dilewati']);
        $this->assertNotEmpty($summary['detail_gagal']);
        $this->assertEquals(3, $summary['detail_gagal'][0]['baris']);
    }

    public function test_smart_matching_hierarchy_and_duplicate_nis_prevention(): void
    {
        // 1. Santri A: Has NIS 2026777
        $santriA = Santri::create([
            'id_santri' => '2026777',
            'no_induk' => '2026777',
            'no_rm' => 'RM-00100',
            'nama' => 'Hafiz Al-Amin',
            'jenis_kelamin' => SantriGender::L,
            'tanggal_lahir' => '2009-08-17',
            'asrama' => 'Abu Bakar',
            'status' => SantriStatus::Aktif,
        ]);

        // 2. Santri B: Has NIS 2026888
        $santriB = Santri::create([
            'id_santri' => '2026888',
            'no_induk' => '2026888',
            'no_rm' => 'RM-00200',
            'nama' => 'Bilal Bin Rabah',
            'jenis_kelamin' => SantriGender::L,
            'tanggal_lahir' => '2008-01-01',
            'asrama' => 'Umar',
            'status' => SantriStatus::Aktif,
        ]);

        // 3. Santri C: Existing santri
        $santriC = Santri::create([
            'id_santri' => '2026333',
            'no_induk' => '2026333',
            'no_rm' => 'RM-00300',
            'nama' => 'Dewi Sartika',
            'jenis_kelamin' => SantriGender::P,
            'tanggal_lahir' => '2010-05-20',
            'asrama' => 'Khadijah',
            'status' => SantriStatus::Aktif,
        ]);

        $csvContent = implode("\n", [
            'nis,no_rm,nama_lengkap,jenis_kelamin,tanggal_lahir,asrama,kamar,kelas,wali_santri,no_hp_wali,alamat',
            // Row 1: Matches Santri A by NIS 2026777 -> updates class & address
            '2026777,,Hafiz Al-Amin,L,2009-08-17,Abu Bakar,Kamar 01,VIII-A,Wali Hafiz,081234567,Alamat Baru',
            // Row 2: Matches Santri B by NIS 2026888 -> updates asrama to Umar Baru
            '2026888,,Bilal Bin Rabah,L,2008-01-01,Umar Baru,Kamar 05,IX-A,Wali Bilal,081234569,Alamat Bilal',
            // Row 3: Empty NIS -> skipped
            ',RM-00200,Santri Tanpa NIS,L,2008-01-01,Umar Baru,Kamar 05,IX-A,Wali Bilal,081234569,Alamat Bilal',
            // Row 4: Completely new santri -> inserts with generated RM and NIS 2026999
            '2026999,,Santri Baru Asli,L,2011-03-03,Ali,Kamar 01,VII-A,Wali Baru,081234560,Alamat Baru',
        ]);

        $file = UploadedFile::fake()->createWithContent('smart_matching_test.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('santri.import'), [
            'file' => $file,
        ]);

        $response->assertRedirect(route('santri.index'));
        $summary = session('import_summary');

        $this->assertEquals(4, $summary['total_dibaca']);
        $this->assertEquals(1, $summary['total_ditambahkan']);
        $this->assertEquals(2, $summary['total_diperbarui']);
        $this->assertEquals(1, $summary['total_dilewati']);

        // Verify Santri A kept NIS and kept RM-00100
        $santriA = Santri::where('no_induk', '2026777')->firstOrFail();
        $this->assertEquals('2026777', $santriA->no_induk);
        $this->assertEquals('RM-00100', $santriA->no_rm);
        $this->assertEquals('VIII-A', $santriA->kelas);

        // Verify Santri B kept RM-00200 and NIS 2026888, updated asrama to Umar Baru
        $santriB->refresh();
        $this->assertEquals('2026888', $santriB->no_induk);
        $this->assertEquals('RM-00200', $santriB->no_rm);
        $this->assertEquals('Umar Baru', $santriB->asrama);

        // Verify new santri was created
        $newSantri = Santri::where('nama', 'Santri Baru Asli')->first();
        $this->assertNotNull($newSantri);
        $this->assertEquals('2026999', $newSantri->no_induk);
        $this->assertStringStartsWith('RM-', $newSantri->no_rm);
    }

    public function test_import_skips_identical_records_when_no_update_data(): void
    {
        // 1. Santri identical test
        Santri::create([
            'id_santri' => 'SIS-IDENTIK-1',
            'no_induk' => '2026333',
            'no_rm' => 'RM-00333',
            'nama' => 'Santri Tanpa Perubahan',
            'jenis_kelamin' => SantriGender::L,
            'tanggal_lahir' => '2009-06-15',
            'asrama' => 'Al-Falah',
            'kamar' => 'Kamar 01',
            'kelas' => 'VII-A',
            'alamat' => 'Jl. Pesantren No. 1',
            'status' => SantriStatus::Aktif,
        ]);

        $csvSantri = implode("\n", [
            'nis,no_rm,nama_lengkap,jenis_kelamin,tanggal_lahir,asrama,kamar,kelas,wali_santri,no_hp_wali,alamat',
            '2026333,RM-00333,Santri Tanpa Perubahan,L,2009-06-15,Al-Falah,Kamar 01,VII-A,,,Jl. Pesantren No. 1',
        ]);

        $fileSantri = UploadedFile::fake()->createWithContent('santri_identik.csv', $csvSantri);
        $resSantri = $this->actingAs($this->admin)->post(route('santri.import'), ['file' => $fileSantri]);
        $resSantri->assertRedirect(route('santri.index'));

        $summarySantri = session('import_summary');
        $this->assertEquals(1, $summarySantri['total_dibaca']);
        $this->assertEquals(0, $summarySantri['total_ditambahkan']);
        $this->assertEquals(0, $summarySantri['total_diperbarui']);
        $this->assertEquals(1, $summarySantri['total_dilewati']);

        // 2. Master Obat identical test
        MasterObat::create([
            'kode_obat' => 'OBT-999',
            'nama_obat' => 'Paracetamol Tetap',
            'kategori' => 'Analgesik',
            'satuan' => 'Strip',
            'stok' => 50,
            'harga_beli' => 5000,
            'harga_jual' => 7000,
            'stok_minimum' => 10,
            'status' => MasterStatus::Aktif,
        ]);

        $csvObat = implode("\n", [
            'kode_obat,nama_obat,kategori,satuan,stok_awal,harga_beli,harga_jual,stok_minimum',
            'OBT-999,Paracetamol Tetap,Analgesik,Strip,50,5000,7000,10',
        ]);

        $fileObat = UploadedFile::fake()->createWithContent('obat_identik.csv', $csvObat);
        $resObat = $this->actingAs($this->admin)->post(route('master-obat.import'), ['file' => $fileObat]);
        $resObat->assertRedirect(route('obat.index'));

        $summaryObat = session('import_summary');
        $this->assertEquals(1, $summaryObat['total_dibaca']);
        $this->assertEquals(0, $summaryObat['total_ditambahkan']);
        $this->assertEquals(1, $summaryObat['total_diperbarui']);
        $this->assertEquals(0, $summaryObat['total_dilewati']);

        // 3. Master Penyakit identical test
        MasterPenyakit::create([
            'kode_icd' => 'K01',
            'nama_penyakit' => 'Penyakit Gigi',
            'kategori' => 'Gigi',
            'keterangan' => 'Karies gigi',
            'status' => MasterStatus::Aktif,
        ]);

        $csvPenyakit = implode("\n", [
            'kode_icd,nama_penyakit,kategori,deskripsi',
            'K01,Penyakit Gigi,Gigi,Karies gigi',
        ]);

        $filePenyakit = UploadedFile::fake()->createWithContent('penyakit_identik.csv', $csvPenyakit);
        $resPenyakit = $this->actingAs($this->admin)->post(route('master-penyakit.import'), ['file' => $filePenyakit]);
        $resPenyakit->assertRedirect(route('penyakit.index'));

        $summaryPenyakit = session('import_summary');
        $this->assertEquals(1, $summaryPenyakit['total_dibaca']);
        $this->assertEquals(0, $summaryPenyakit['total_ditambahkan']);
        $this->assertEquals(1, $summaryPenyakit['total_diperbarui']);
        $this->assertEquals(0, $summaryPenyakit['total_dilewati']);

        // 4. Master Tindakan identical test
        MasterTindakan::create([
            'kode_tindakan' => 'TDK-888',
            'nama_tindakan' => 'Tindakan Tetap',
            'kategori' => 'Umum',
            'harga' => 15000,
            'status' => MasterStatus::Aktif,
        ]);

        $csvTindakan = implode("\n", [
            'kode_tindakan,nama_tindakan,kategori,tarif',
            'TDK-888,Tindakan Tetap,Umum,15000',
        ]);

        $fileTindakan = UploadedFile::fake()->createWithContent('tindakan_identik.csv', $csvTindakan);
        $resTindakan = $this->actingAs($this->admin)->post(route('master-tindakan.import'), ['file' => $fileTindakan]);
        $resTindakan->assertRedirect(route('tindakan.index'));

        $summaryTindakan = session('import_summary');
        $this->assertEquals(1, $summaryTindakan['total_dibaca']);
        $this->assertEquals(0, $summaryTindakan['total_ditambahkan']);
        $this->assertEquals(1, $summaryTindakan['total_diperbarui']);
        $this->assertEquals(0, $summaryTindakan['total_dilewati']);
    }

    public function test_consecutive_import_csv_with_semicolon_and_empty_rows(): void
    {
        // CSV with UTF-8 BOM, semicolon delimiter, flexible header nama_lengkap, and blank/empty rows
        $csvContent = "\xEF\xBB\xBF" . implode("\r\n", [
            'NAMA_LENGKAP;NIS;JENIS_KELAMIN;ASRAMA;KELAS',
            'Ahmad Firdaus;2026991;L;Asrama Al-Ikhlas;10A',
            '   ;   ;   ;   ;   ', // Blank row with spaces
            'Budi Santoso;2026992;L;Asrama Al-Hikmah;10B',
            '', // Pure empty line
            ';;;;', // Semicolons only
            '   ', // Whitespaces only
        ]);

        $fileRun1 = UploadedFile::fake()->createWithContent('santri_consecutive.csv', $csvContent);

        // Pengujian 1: Menghasilkan X Data Ditambahkan (2), 0 Diperbarui, 0 Dilewati
        $res1 = $this->actingAs($this->admin)->post(route('santri.import'), ['file' => $fileRun1]);
        $res1->assertRedirect(route('santri.index'));

        $summary1 = session('import_summary');
        $this->assertEquals(2, $summary1['total_dibaca']);
        $this->assertEquals(2, $summary1['total_ditambahkan']);
        $this->assertEquals(0, $summary1['total_diperbarui']);
        $this->assertEquals(0, $summary1['total_dilewati']);

        // Pengujian 2 (file identik tanpa perubahan): Menghasilkan 0 Ditambahkan, X Data Diperbarui (2), 0 Dilewati
        $fileRun2 = UploadedFile::fake()->createWithContent('santri_consecutive.csv', $csvContent);
        $res2 = $this->actingAs($this->admin)->post(route('santri.import'), ['file' => $fileRun2]);
        $res2->assertRedirect(route('santri.index'));

        $summary2 = session('import_summary');
        $this->assertEquals(2, $summary2['total_dibaca']);
        $this->assertEquals(0, $summary2['total_ditambahkan']);
        $this->assertEquals(0, $summary2['total_diperbarui']);
        $this->assertEquals(2, $summary2['total_dilewati']);

        // Pengujian 1 & 2 untuk Master Obat dengan delimiter titik koma dan baris kosong
        $csvObat = "\xEF\xBB\xBF" . implode("\r\n", [
            'kode_obat;nama_obat;kategori;satuan;stok_awal;harga_beli;harga_jual;stok_minimum',
            'OBT-SEM-1;Amoxicillin 500mg;Antibiotik;Strip;100;12000;15000;10',
            ';;;;;;;',
            'OBT-SEM-2;Antasida Doen;Antasida;Tablet;200;3000;4500;20',
            '',
            '  ;  ;  ;  ;  ;  ;  ;  ',
        ]);

        $fileObat1 = UploadedFile::fake()->createWithContent('obat_consecutive.csv', $csvObat);
        $resObat1 = $this->actingAs($this->admin)->post(route('master-obat.import'), ['file' => $fileObat1]);
        $resObat1->assertRedirect(route('obat.index'));

        $summaryObat1 = session('import_summary');
        $this->assertEquals(2, $summaryObat1['total_dibaca']);
        $this->assertEquals(2, $summaryObat1['total_ditambahkan']);
        $this->assertEquals(0, $summaryObat1['total_diperbarui']);
        $this->assertEquals(0, $summaryObat1['total_dilewati']);

        // Run 2 Identik
        $fileObat2 = UploadedFile::fake()->createWithContent('obat_consecutive.csv', $csvObat);
        $resObat2 = $this->actingAs($this->admin)->post(route('master-obat.import'), ['file' => $fileObat2]);
        $resObat2->assertRedirect(route('obat.index'));

        $summaryObat2 = session('import_summary');
        $this->assertEquals(2, $summaryObat2['total_dibaca']);
        $this->assertEquals(0, $summaryObat2['total_ditambahkan']);
        $this->assertEquals(2, $summaryObat2['total_diperbarui']);
        $this->assertEquals(0, $summaryObat2['total_dilewati']);
    }

    public function test_can_rollback_import_and_restore_original_data(): void
    {
        // 1. Rollback Santri Import
        $existingSantri = Santri::create([
            'id_santri' => 'SIS-ROLLBACK-1',
            'no_induk' => '2026401',
            'no_rm' => 'RM-00401',
            'nama' => 'Santri Asli Lama',
            'jenis_kelamin' => SantriGender::L,
            'asrama' => 'Asrama Lama',
            'kamar' => 'Kamar 01',
            'status' => SantriStatus::Aktif,
        ]);

        $csvSantri = implode("\n", [
            'nis,no_rm,nama_lengkap,jenis_kelamin,tanggal_lahir,asrama,kamar,kelas,wali_santri,no_hp_wali,alamat',
            '2026401,RM-00401,Santri Asli Lama,L,,Asrama Diperbarui,Kamar 99,,,,', // Updates existing
            '2026402,,Santri Baru Untuk Dihapus,P,,Khadijah,Kamar 01,,,,', // Creates new
        ]);

        $fileSantri = UploadedFile::fake()->createWithContent('santri_rollback.csv', $csvSantri);
        $resSantri = $this->actingAs($this->admin)->post(route('santri.import'), ['file' => $fileSantri]);
        $resSantri->assertRedirect(route('santri.index'));

        $summarySantri = session('import_summary');
        $this->assertEquals(1, $summarySantri['total_ditambahkan']);
        $this->assertEquals(1, $summarySantri['total_diperbarui']);
        $this->assertNotEmpty($summarySantri['rollback_token']);
        $this->assertNotEmpty($summarySantri['detail_update']);

        // Verify state before rollback
        $existingSantri->refresh();
        $this->assertEquals('Asrama Diperbarui', $existingSantri->asrama);
        $newSantri = Santri::where('nama', 'Santri Baru Untuk Dihapus')->first();
        $this->assertNotNull($newSantri);

        // Execute rollback
        $resRollbackSantri = $this->actingAs($this->admin)->post(route('santri.import.rollback'), [
            'rollback_token' => $summarySantri['rollback_token'],
        ]);
        $resRollbackSantri->assertRedirect(route('santri.index'));
        $resRollbackSantri->assertSessionHas('success');

        // Verify state after rollback: updated is restored, new is deleted
        $existingSantri->refresh();
        $this->assertEquals('Asrama Lama', $existingSantri->asrama);
        $this->assertEquals('Kamar 01', $existingSantri->kamar);
        $this->assertNull(Santri::where('nama', 'Santri Baru Untuk Dihapus')->first());

        // 2. Rollback Master Obat Import
        $existingObat = MasterObat::create([
            'kode_obat' => 'OBT-ROLL-1',
            'nama_obat' => 'Amoxicillin Asli',
            'kategori' => 'Antibiotik',
            'satuan' => 'Strip',
            'stok' => 40,
            'harga_beli' => 3000,
            'harga_jual' => 5000,
            'stok_minimum' => 5,
            'status' => MasterStatus::Aktif,
        ]);

        $csvObat = implode("\n", [
            'kode_obat,nama_obat,kategori,satuan,stok_awal,harga_beli,harga_jual,stok_minimum',
            'OBT-ROLL-1,Amoxicillin Asli,Antibiotik,Strip,40,4500,7500,10', // updates price
            'OBT-ROLL-2,Obat Baru Hapus,Vitamin,Botol,10,2000,3000,5', // creates new
        ]);

        $fileObat = UploadedFile::fake()->createWithContent('obat_rollback.csv', $csvObat);
        $resObat = $this->actingAs($this->admin)->post(route('master-obat.import'), ['file' => $fileObat]);
        $resObat->assertRedirect(route('obat.index'));

        $summaryObat = session('import_summary');
        $this->assertEquals(1, $summaryObat['total_ditambahkan']);
        $this->assertEquals(1, $summaryObat['total_diperbarui']);
        $this->assertNotEmpty($summaryObat['rollback_token']);
        $this->assertNotEmpty($summaryObat['detail_update']);

        // Execute rollback for obat
        $resRollbackObat = $this->actingAs($this->admin)->post(route('master-obat.import.rollback'), [
            'rollback_token' => $summaryObat['rollback_token'],
        ]);
        $resRollbackObat->assertRedirect(route('obat.index'));
        $resRollbackObat->assertSessionHas('success');

        // Verify state after rollback
        $existingObat->refresh();
        $this->assertEquals(3000, $existingObat->harga_beli);
        $this->assertEquals(5000, $existingObat->harga_jual);
        $this->assertNull(MasterObat::where('kode_obat', 'OBT-ROLL-2')->first());
    }

    /**
     * Test approving import: renders Setujui Update button and invalidates rollback cache token.
     */
    public function test_can_approve_import_and_see_setujui_update_button(): void
    {
        $csvSantri = "nis;nama;jenis_kelamin;kelas;asrama;kamar;alamat;status\n352999;Santri Approve Test;L;10-A;Sunan Ampel;Kamar 1;Pamekasan;AKTIF\n";
        $fileSantri = UploadedFile::fake()->createWithContent('santri_approve.csv', $csvSantri);

        $response = $this->actingAs($this->admin)->post(route('santri.import'), ['file' => $fileSantri]);
        $response->assertRedirect(route('santri.index'));
        $response->assertSessionHas('import_summary');

        $summary = session('import_summary');
        $token = $summary['rollback_token'];
        $this->assertNotEmpty($token);
        $this->assertTrue(Cache::has("import_rollback_{$token}"));

        // Follow redirect to index page, verify 'Setujui Update' button is visible
        $indexResponse = $this->actingAs($this->admin)->get(route('santri.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Setujui Update');
        $indexResponse->assertSee('Batalkan Update Data');

        // Execute approve import
        $approveResponse = $this->actingAs($this->admin)->post(route('santri.import.approve'), [
            'rollback_token' => $token,
        ]);
        $approveResponse->assertRedirect(route('santri.index'));
        $approveResponse->assertSessionHas('success', 'Pembaruan data impor santri telah disetujui.');

        // Verify cache token is forgotten
        $this->assertFalse(Cache::has("import_rollback_{$token}"));
    }
}

