<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MasterStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\MasterObat;
use App\Models\MasterPenyakit;
use App\Models\MasterTindakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterImportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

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
    }

    public function test_user_can_download_master_obat_template(): void
    {
        $response = $this->actingAs($this->admin)->get(route('master-obat.template'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $response->assertHeader('Content-Disposition', 'attachment; filename="template_obat.csv"');

        $content = $response->getContent();
        $this->assertStringContainsString('kode_obat,nama_obat,kategori,satuan,stok_awal,harga_beli,harga_jual,stok_minimum', $content);
        $this->assertStringContainsString('OBT-001', $content);
        $this->assertStringContainsString('Paracetamol 500mg', $content);
    }

    public function test_user_can_download_master_penyakit_template(): void
    {
        $response = $this->actingAs($this->admin)->get(route('master-penyakit.template'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $response->assertHeader('Content-Disposition', 'attachment; filename="template_penyakit.csv"');

        $content = $response->getContent();
        $this->assertStringContainsString('kode_icd,nama_penyakit,kategori,deskripsi', $content);
        $this->assertStringContainsString('J00', $content);
        $this->assertStringContainsString('Nasofaringitis akut (Common Cold)', $content);
    }

    public function test_user_can_download_master_tindakan_template(): void
    {
        $response = $this->actingAs($this->admin)->get(route('master-tindakan.template'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $response->assertHeader('Content-Disposition', 'attachment; filename="template_tindakan.csv"');

        $content = $response->getContent();
        $this->assertStringContainsString('kode_tindakan,nama_tindakan,kategori,tarif', $content);
        $this->assertStringContainsString('TDK-001', $content);
        $this->assertStringContainsString('Pembersihan & Rawat Luka', $content);
    }

    public function test_user_can_import_and_upsert_master_obat(): void
    {
        MasterObat::create([
            'kode_obat' => 'OBT-001',
            'nama_obat' => 'Paracetamol Lama',
            'satuan' => 'Tablet',
            'stok' => 20,
            'stok_minimum' => 5,
        ]);

        $csvData = implode("\n", [
            'kode_obat,nama_obat,kategori,satuan,stok_awal,harga_beli,harga_jual,stok_minimum',
            'OBT-001,Paracetamol 500mg Baru,Analgesik,Strip,50,5000,7000,10',
            'OBT-002,Amoxicillin 500mg,Antibiotik,Kapsul,100,8000,10000,15',
        ]);

        $file = UploadedFile::fake()->createWithContent('test_obat.csv', $csvData);

        $response = $this->actingAs($this->admin)->post(route('master-obat.import'), [
            'file' => $file,
        ]);

        $response->assertRedirect(route('obat.index'));
        $response->assertSessionHas('success', 'Berhasil mengimpor 1 data baru dan memperbarui 1 data.');

        $this->assertDatabaseHas('master_obat', [
            'kode_obat' => 'OBT-001',
            'nama_obat' => 'Paracetamol 500mg Baru',
            'kategori' => 'Analgesik',
            'satuan' => 'Strip',
            'stok_minimum' => 10,
        ]);

        $this->assertDatabaseHas('master_obat', [
            'kode_obat' => 'OBT-002',
            'nama_obat' => 'Amoxicillin 500mg',
            'kategori' => 'Antibiotik',
            'stok' => 100,
        ]);
    }

    public function test_user_can_import_and_upsert_master_penyakit(): void
    {
        MasterPenyakit::create([
            'kode_icd' => 'J00',
            'nama_penyakit' => 'Common Cold Lama',
            'keterangan' => 'Deskripsi lama',
        ]);

        $csvData = implode("\n", [
            'kode_icd,nama_penyakit,kategori,deskripsi',
            'J00,Nasofaringitis akut (Common Cold),ISPA,Infeksi saluran pernapasan atas akut',
            'A09,Diare dan gastroenteritis,Pencernaan,Infeksi saluran pencernaan akut',
        ]);

        $file = UploadedFile::fake()->createWithContent('test_penyakit.csv', $csvData);

        $response = $this->actingAs($this->admin)->post(route('master-penyakit.import'), [
            'file' => $file,
        ]);

        $response->assertRedirect(route('penyakit.index'));
        $response->assertSessionHas('success', 'Berhasil mengimpor 1 data baru dan memperbarui 1 data.');

        $this->assertDatabaseHas('master_penyakit', [
            'kode_icd' => 'J00',
            'nama_penyakit' => 'Nasofaringitis akut (Common Cold)',
            'kategori' => 'ISPA',
            'keterangan' => 'Infeksi saluran pernapasan atas akut',
        ]);

        $this->assertDatabaseHas('master_penyakit', [
            'kode_icd' => 'A09',
            'nama_penyakit' => 'Diare dan gastroenteritis',
            'kategori' => 'Pencernaan',
        ]);
    }

    public function test_user_can_import_and_upsert_master_tindakan(): void
    {
        MasterTindakan::create([
            'kode_tindakan' => 'TDK-001',
            'nama_tindakan' => 'Perawatan Luka Lama',
            'harga' => 10000,
        ]);

        $csvData = implode("\n", [
            'kode_tindakan,nama_tindakan,kategori,tarif',
            'TDK-001,Pembersihan & Rawat Luka,Bedah Minor,15000',
            'TDK-002,Injeksi Vitamin,Tindakan Medis,25000',
        ]);

        $file = UploadedFile::fake()->createWithContent('test_tindakan.csv', $csvData);

        $response = $this->actingAs($this->admin)->post(route('master-tindakan.import'), [
            'file' => $file,
        ]);

        $response->assertRedirect(route('tindakan.index'));
        $response->assertSessionHas('success', 'Berhasil mengimpor 1 data baru dan memperbarui 1 data.');

        $this->assertDatabaseHas('master_tindakan', [
            'kode_tindakan' => 'TDK-001',
            'nama_tindakan' => 'Pembersihan & Rawat Luka',
            'kategori' => 'Bedah Minor',
            'harga' => 15000,
        ]);

        $this->assertDatabaseHas('master_tindakan', [
            'kode_tindakan' => 'TDK-002',
            'nama_tindakan' => 'Injeksi Vitamin',
            'harga' => 25000,
        ]);
    }

    public function test_import_validates_required_file_and_extension(): void
    {
        $response = $this->actingAs($this->admin)->post(route('master-obat.import'), []);
        $response->assertSessionHasErrors('file');

        $invalidFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $responseInvalid = $this->actingAs($this->admin)->post(route('master-obat.import'), [
            'file' => $invalidFile,
        ]);
        $responseInvalid->assertSessionHasErrors('file');
    }
}
