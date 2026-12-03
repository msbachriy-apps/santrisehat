<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MasterStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\MasterObat;
use App\Models\StokKeluar;
use App\Models\StokMasuk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ObatStokImportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'username' => 'admin_stok',
            'nama_lengkap' => 'Admin Stok Obat',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'status' => UserStatus::Aktif,
        ]);
    }

    private function makeObat(string $kode, string $nama, int $stok): MasterObat
    {
        return MasterObat::create([
            'kode_obat' => $kode,
            'nama_obat' => $nama,
            'kategori' => 'Umum',
            'satuan' => 'Strip',
            'stok' => $stok,
            'harga_beli' => 1000,
            'harga_jual' => 1500,
            'stok_minimum' => 5,
            'status' => MasterStatus::Aktif,
        ]);
    }

    /**
     * Build a minimal valid .xlsx workbook (shared strings + numeric cells) in memory.
     *
     * @param  list<list<string|int>>  $rows
     */
    private function buildXlsx(array $rows): string
    {
        $shared = [];
        $sheetRows = '';
        foreach ($rows as $r => $row) {
            $rowNum = $r + 1;
            $cells = '';
            foreach (array_values($row) as $c => $value) {
                $ref = chr(65 + $c) . $rowNum;
                if ($value === '') {
                    continue;
                }
                if (is_int($value)) {
                    $cells .= "<c r=\"{$ref}\"><v>{$value}</v></c>";
                } else {
                    $idx = array_search($value, $shared, true);
                    if ($idx === false) {
                        $shared[] = $value;
                        $idx = count($shared) - 1;
                    }
                    $cells .= "<c r=\"{$ref}\" t=\"s\"><v>{$idx}</v></c>";
                }
            }
            $sheetRows .= "<row r=\"{$rowNum}\">{$cells}</row>";
        }

        $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $sst = '';
        foreach ($shared as $s) {
            $sst .= '<si><t>' . htmlspecialchars($s, ENT_XML1) . '</t></si>';
        }

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', "<?xml version=\"1.0\" encoding=\"UTF-8\"?><workbook xmlns=\"{$ns}\" xmlns:r=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships\"><sheets><sheet name=\"Stok\" sheetId=\"1\" r:id=\"rId1\"/></sheets></workbook>");
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/></Relationships>');
        $zip->addFromString('xl/sharedStrings.xml', "<?xml version=\"1.0\" encoding=\"UTF-8\"?><sst xmlns=\"{$ns}\" count=\"" . count($shared) . '" uniqueCount="' . count($shared) . "\">{$sst}</sst>");
        $zip->addFromString('xl/worksheets/sheet1.xml', "<?xml version=\"1.0\" encoding=\"UTF-8\"?><worksheet xmlns=\"{$ns}\"><sheetData>{$sheetRows}</sheetData></worksheet>");
        $zip->close();

        $binary = (string) file_get_contents($path);
        @unlink($path);

        return $binary;
    }

    public function test_template_contains_stock_update_columns(): void
    {
        $response = $this->actingAs($this->admin)->get(route('master-obat.template'));

        $response->assertStatus(200);
        $this->assertStringContainsString(
            'kode_obat,nama_obat,kategori,satuan,stok_awal,harga_beli,harga_jual,stok_minimum,stok_tambah,stok_fisik',
            (string) $response->getContent()
        );
    }

    public function test_stok_fisik_sets_stock_and_records_kartu_stok_mutations(): void
    {
        $naik = $this->makeObat('OBT-A', 'Obat Naik', 10);
        $turun = $this->makeObat('OBT-B', 'Obat Turun', 50);

        $csv = implode("\n", [
            'kode_obat,nama_obat,stok_fisik',
            'OBT-A,Obat Naik,25',
            'OBT-B,Obat Turun,42',
        ]);

        $response = $this->actingAs($this->admin)->post(route('master-obat.import'), [
            'file' => UploadedFile::fake()->createWithContent('opname.csv', $csv),
        ]);

        $response->assertRedirect(route('obat.index'));
        $response->assertSessionHas('success', 'Berhasil mengimpor 0 data baru dan memperbarui 2 data. Stok 2 obat disesuaikan dan tercatat di Kartu Stok.');

        $this->assertSame(25, (int) $naik->fresh()->stok);
        $this->assertSame(42, (int) $turun->fresh()->stok);

        $this->assertDatabaseHas('stok_masuk', ['id_obat' => $naik->id_obat, 'jumlah' => 15, 'supplier' => 'IMPORT STOK OPNAME']);
        $this->assertDatabaseHas('stok_keluar', ['id_obat' => $turun->id_obat, 'jumlah' => 8, 'id_apotek_detail' => null]);

        // Kartu stok menampilkan mutasi koreksi impor
        $kartu = $this->actingAs($this->admin)->getJson(route('obat.kartu-stok', $turun->id_obat));
        $kartu->assertOk();
        $this->assertSame(8, $kartu->json('total_keluar'));
    }

    public function test_stok_tambah_negative_beyond_available_and_conflicting_columns_are_skipped(): void
    {
        $obat = $this->makeObat('OBT-C', 'Obat Sedikit', 5);
        $obat2 = $this->makeObat('OBT-D', 'Obat Ganda', 20);

        $csv = implode("\n", [
            'kode_obat,nama_obat,harga_jual,stok_tambah,stok_fisik',
            'OBT-C,Obat Sedikit,9999,-10,',
            'OBT-D,Obat Ganda,,5,30',
            'OBT-E,Obat Huruf,,abc,',
        ]);

        $this->actingAs($this->admin)->post(route('master-obat.import'), [
            'file' => UploadedFile::fake()->createWithContent('invalid.csv', $csv),
        ])->assertRedirect(route('obat.index'));

        $summary = session('import_summary');
        $this->assertSame(3, $summary['total_dilewati']);
        $this->assertCount(3, $summary['detail_gagal']);

        // Baris yang ditolak tidak mengubah data apa pun (termasuk harga)
        $this->assertSame(5, (int) $obat->fresh()->stok);
        $this->assertEquals(1500, $obat->fresh()->harga_jual);
        $this->assertSame(20, (int) $obat2->fresh()->stok);
        $this->assertNull(MasterObat::where('kode_obat', 'OBT-E')->first());
        $this->assertSame(0, StokMasuk::count());
        $this->assertSame(0, StokKeluar::count());
    }

    public function test_can_import_stock_from_xlsx_file(): void
    {
        $obat = $this->makeObat('OBT-X', 'Paracetamol Excel', 12);

        $binary = $this->buildXlsx([
            ['kode_obat', 'nama_obat', 'satuan', 'stok_awal', 'harga_jual', 'stok_tambah'],
            ['OBT-X', 'Paracetamol Excel', 'Strip', '', 2000, 30],
            ['OBT-Y', 'Vitamin C Excel', 'Tablet', 40, 500, ''],
        ]);

        $response = $this->actingAs($this->admin)->post(route('master-obat.import'), [
            'file' => UploadedFile::fake()->createWithContent('stok.xlsx', $binary),
        ]);

        $response->assertRedirect(route('obat.index'));
        $response->assertSessionHasNoErrors();

        $this->assertSame(42, (int) $obat->fresh()->stok);
        $this->assertEquals(2000, $obat->fresh()->harga_jual);

        $baru = MasterObat::where('kode_obat', 'OBT-Y')->first();
        $this->assertNotNull($baru);
        $this->assertSame(40, (int) $baru->stok);
        $this->assertDatabaseHas('stok_masuk', ['id_obat' => $baru->id_obat, 'jumlah' => 40, 'supplier' => 'STOK AWAL']);
        $this->assertDatabaseHas('stok_masuk', ['id_obat' => $obat->id_obat, 'jumlah' => 30, 'supplier' => 'IMPORT RESTOCK']);
    }

    public function test_legacy_xls_and_unknown_formats_are_rejected(): void
    {
        $this->actingAs($this->admin)->post(route('master-obat.import'), [
            'file' => UploadedFile::fake()->createWithContent('lama.xls', 'binary'),
        ])->assertSessionHasErrors('file');

        $this->actingAs($this->admin)->post(route('master-obat.import'), [
            'file' => UploadedFile::fake()->createWithContent('rusak.xlsx', 'bukan zip'),
        ])->assertSessionHasErrors('file');
    }

    public function test_rollback_restores_stock_and_removes_kartu_stok_entries(): void
    {
        $obat = $this->makeObat('OBT-R', 'Obat Rollback', 30);

        $csv = implode("\n", [
            'kode_obat,nama_obat,stok_awal,stok_tambah,stok_fisik',
            'OBT-R,Obat Rollback,,,12',
            'OBT-NEW,Obat Baru Rollback,15,,',
        ]);

        $this->actingAs($this->admin)->post(route('master-obat.import'), [
            'file' => UploadedFile::fake()->createWithContent('rollback.csv', $csv),
        ]);

        $summary = session('import_summary');
        $this->assertSame(12, (int) $obat->fresh()->stok);
        $this->assertSame(1, StokKeluar::count());
        $this->assertSame(1, StokMasuk::count());

        $this->actingAs($this->admin)->post(route('master-obat.import.rollback'), [
            'rollback_token' => $summary['rollback_token'],
        ])->assertSessionHas('success');

        $this->assertSame(30, (int) $obat->fresh()->stok);
        $this->assertSame(0, StokKeluar::count());
        $this->assertSame(0, StokMasuk::count());
        $this->assertNull(MasterObat::withTrashed()->where('kode_obat', 'OBT-NEW')->first());
    }

    public function test_export_current_stock_is_import_ready(): void
    {
        $this->makeObat('OBT-EXP', 'Obat Ekspor', 77);

        $response = $this->actingAs($this->admin)->get(route('master-obat.export-stok'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $content = (string) $response->getContent();
        $this->assertStringContainsString('kode_obat,nama_obat,kategori,satuan,stok_sistem,harga_beli,harga_jual,stok_minimum,stok_tambah,stok_fisik', $content);
        $this->assertStringContainsString('OBT-EXP,"Obat Ekspor",Umum,Strip,77', $content);
    }
}
