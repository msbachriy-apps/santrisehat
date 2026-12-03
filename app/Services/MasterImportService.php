<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MasterStatus;
use App\Models\LogAktivitas;
use App\Models\MasterObat;
use App\Models\MasterPenyakit;
use App\Models\MasterTindakan;
use App\Models\StokKeluar;
use App\Models\StokMasuk;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MasterImportService
{
    /**
     * Generate standard downloadable CSV template with UTF-8 BOM and sample row.
     */
    public function generateTemplateContent(string $type): string
    {
        $handle = fopen('php://memory', 'r+');
        if ($handle === false) {
            return '';
        }

        // Write UTF-8 BOM for Microsoft Excel compatibility
        fputs($handle, "\xEF\xBB\xBF");

        switch (strtolower($type)) {
            case 'santri':
                fputcsv($handle, ['nis', 'no_rm', 'nama_lengkap', 'jenis_kelamin', 'tanggal_lahir', 'asrama', 'kamar', 'kelas', 'wali_santri', 'no_hp_wali', 'alamat']);
                fputcsv($handle, ['2026101', '', 'Ahmad Fauzi Shiddiq', 'L', '2009-04-12', 'Al-Falah', 'Kamar 03', 'VII-A', 'H. Mahmud Fauzi', '081234567890', 'Jl. Raya Pesantren No. 12']);
                break;

            case 'obat':
                fputcsv($handle, ['kode_obat', 'nama_obat', 'kategori', 'satuan', 'stok_awal', 'harga_beli', 'harga_jual', 'stok_minimum', 'stok_tambah', 'stok_fisik']);
                fputcsv($handle, ['OBT-001', 'Paracetamol 500mg', 'Tablet', 'Strip', '100', '5000', '7000', '10', '', '']);
                break;

            case 'penyakit':
                fputcsv($handle, ['kode_icd', 'nama_penyakit', 'kategori', 'deskripsi']);
                fputcsv($handle, ['J00', 'Nasofaringitis akut (Common Cold)', 'ISPA', 'Infeksi saluran pernapasan atas akut']);
                break;

            case 'tindakan':
                fputcsv($handle, ['kode_tindakan', 'nama_tindakan', 'kategori', 'tarif']);
                fputcsv($handle, ['TDK-001', 'Pembersihan & Rawat Luka', 'Bedah Minor', '15000']);
                break;

            default:
                throw new \InvalidArgumentException("Tipe master template tidak dikenali: {$type}");
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return $content !== false ? $content : '';
    }

    /**
     * Download CSV template file as HTTP response.
     */
    public function downloadTemplate(string $type): Response
    {
        $content = $this->generateTemplateContent($type);
        $filename = match (strtolower($type)) {
            'santri' => 'template_santri.csv',
            'obat' => 'template_obat.csv',
            'penyakit' => 'template_penyakit.csv',
            'tindakan' => 'template_tindakan.csv',
            default => 'template_master.csv',
        };

        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ]);
    }

    /**
     * Export current medicine stock as an import-ready CSV (for stock opname / restock).
     * Kolom stok_sistem hanya sebagai acuan dan diabaikan saat impor.
     */
    public function exportObatStok(): Response
    {
        $handle = fopen('php://memory', 'r+');
        if ($handle === false) {
            abort(500, 'Gagal menyiapkan berkas ekspor.');
        }

        fputs($handle, "\xEF\xBB\xBF");
        fputcsv($handle, ['kode_obat', 'nama_obat', 'kategori', 'satuan', 'stok_sistem', 'harga_beli', 'harga_jual', 'stok_minimum', 'stok_tambah', 'stok_fisik']);

        MasterObat::query()
            ->orderBy('nama_obat')
            ->select(['kode_obat', 'nama_obat', 'kategori', 'satuan', 'stok', 'harga_beli', 'harga_jual', 'stok_minimum'])
            ->chunk(500, function ($items) use ($handle): void {
                foreach ($items as $obat) {
                    fputcsv($handle, [
                        (string) $obat->kode_obat,
                        (string) $obat->nama_obat,
                        (string) $obat->kategori,
                        (string) $obat->satuan,
                        (string) (int) $obat->stok,
                        (string) (float) $obat->harga_beli,
                        (string) (float) $obat->harga_jual,
                        (string) (int) $obat->stok_minimum,
                        '',
                        '',
                    ]);
                }
            });

        rewind($handle);
        $content = (string) stream_get_contents($handle);
        fclose($handle);

        $filename = 'data_stok_obat_' . Carbon::now('Asia/Jakarta')->format('Ymd_His') . '.csv';

        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ]);
    }

    /**
     * Build the flash message for a Master Obat import result.
     *
     * @param  array<string, mixed>  $result
     */
    public function obatImportMessage(array $result): string
    {
        $msg = "Berhasil mengimpor {$result['total_ditambahkan']} data baru dan memperbarui {$result['total_diperbarui']} data.";
        $stok = (int) ($result['total_stok_disesuaikan'] ?? 0);
        if ($stok > 0) {
            $msg .= " Stok {$stok} obat disesuaikan dan tercatat di Kartu Stok.";
        }

        return $msg;
    }

    /**
     * Parse uploaded CSV file into associative array rows.
     *
     * @return list<array<string, string>>
     * @throws ValidationException
     */
    protected function parseCsv(UploadedFile $file): array
    {
        $extension = strtolower((string) ($file->getClientOriginalExtension() ?: $file->extension()));
        if ($extension === 'xls') {
            throw ValidationException::withMessages([
                'file' => 'Format Excel lama (.xls) belum didukung. Simpan ulang berkas sebagai .xlsx atau .csv.',
            ]);
        }
        if (! in_array($extension, ['csv', 'txt', 'xlsx'], true)) {
            throw ValidationException::withMessages([
                'file' => 'Berkas harus berupa file berekstensi .csv, .txt, atau .xlsx',
            ]);
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! file_exists($realPath)) {
            throw ValidationException::withMessages([
                'file' => 'Berkas gagal dibaca oleh server.',
            ]);
        }

        $rawRows = $extension === 'xlsx'
            ? $this->readXlsxRows($realPath)
            : $this->readCsvRows($realPath);

        $header = null;
        $rows = [];

        foreach ($rawRows as $row) {
            if (empty($row)) {
                continue;
            }

            // 1. Abaikan Baris Kosong Sejati (Empty Row Filtering)
            $trimmedRow = array_map(function ($val) {
                return trim((string) ($val ?? ''));
            }, $row);

            if (empty(array_filter($trimmedRow, fn ($val) => $val !== ''))) {
                continue;
            }

            if ($header === null) {
                $header = array_map(function ($col) {
                    $cleaned = trim((string) $col);
                    $cleaned = preg_replace('/[\x00-\x1F\x7F\xEF\xBB\xBF]/', '', $cleaned);
                    $cleaned = trim($cleaned, " \t\n\r\0\x0B\"'");
                    $cleaned = strtolower(trim((string) $cleaned));
                    $cleaned = str_replace([' ', '-'], '_', $cleaned);
                    return preg_replace('/_+/', '_', $cleaned);
                }, $row);
                continue;
            }

            $record = [];
            foreach ($header as $index => $colName) {
                if ($colName !== '') {
                    $record[$colName] = isset($row[$index]) ? trim((string) $row[$index]) : '';
                }
            }

            // Normalisasi fleksibel alias kolom nama (nama_lengkap atau nama)
            if (! isset($record['nama_obat']) && isset($record['nama'])) {
                $record['nama_obat'] = $record['nama'];
            } elseif (! isset($record['nama_obat']) && isset($record['nama_lengkap'])) {
                $record['nama_obat'] = $record['nama_lengkap'];
            }
            if (! isset($record['nama_penyakit']) && isset($record['nama'])) {
                $record['nama_penyakit'] = $record['nama'];
            } elseif (! isset($record['nama_penyakit']) && isset($record['nama_lengkap'])) {
                $record['nama_penyakit'] = $record['nama_lengkap'];
            }
            if (! isset($record['nama_tindakan']) && isset($record['nama'])) {
                $record['nama_tindakan'] = $record['nama'];
            } elseif (! isset($record['nama_tindakan']) && isset($record['nama_lengkap'])) {
                $record['nama_tindakan'] = $record['nama_lengkap'];
            }

            $rows[] = $record;
        }

        if (empty($rows)) {
            throw ValidationException::withMessages([
                'file' => 'Berkas tidak memuat baris data valid setelah baris header.',
            ]);
        }

        return $rows;
    }

    /**
     * Read raw CSV rows (auto-detect delimiter, strip BOM).
     *
     * @return list<list<string|null>>
     * @throws ValidationException
     */
    protected function readCsvRows(string $realPath): array
    {
        $content = file_get_contents($realPath);
        if ($content === false || trim($content) === '') {
            throw ValidationException::withMessages([
                'file' => 'Berkas CSV kosong atau tidak memiliki data.',
            ]);
        }

        // Strip UTF-8 BOM if present
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }

        // Determine delimiter by inspecting first line
        $firstLine = strtok($content, "\r\n") ?: '';
        $delimiters = [',', ';', "\t", '|'];
        $bestDelimiter = ',';
        $maxCount = 0;

        foreach ($delimiters as $delim) {
            $count = substr_count($firstLine, $delim);
            if ($count > $maxCount) {
                $maxCount = $count;
                $bestDelimiter = $delim;
            }
        }

        $handle = fopen('php://memory', 'r+');
        if ($handle === false) {
            return [];
        }

        fwrite($handle, $content);
        rewind($handle);

        $rows = [];
        while (($row = fgetcsv($handle, 2048, $bestDelimiter, '"', '\\')) !== false) {
            if ($row === [null]) {
                continue;
            }
            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    /**
     * Read raw rows from the first worksheet of an Excel .xlsx workbook
     * using native ZipArchive + DOM (no third-party dependency).
     *
     * @return list<list<string>>
     * @throws ValidationException
     */
    protected function readXlsxRows(string $realPath): array
    {
        if (! class_exists(\ZipArchive::class)) {
            throw ValidationException::withMessages([
                'file' => 'Server belum mendukung pembacaan file Excel. Simpan berkas sebagai .csv lalu unggah ulang.',
            ]);
        }

        $zip = new \ZipArchive();
        if ($zip->open($realPath) !== true) {
            throw ValidationException::withMessages([
                'file' => 'Berkas Excel tidak dapat dibaca. Pastikan berkas berformat .xlsx yang valid.',
            ]);
        }

        try {
            $sheetPath = $this->resolveFirstSheetPath($zip);
            $sheetStat = $zip->statName($sheetPath);
            if ($sheetStat === false) {
                throw ValidationException::withMessages([
                    'file' => 'Lembar kerja (sheet) pada berkas Excel tidak ditemukan.',
                ]);
            }
            // Guard against decompression bombs (max 50 MB worksheet XML)
            if ((int) $sheetStat['size'] > 50 * 1024 * 1024) {
                throw ValidationException::withMessages([
                    'file' => 'Isi berkas Excel terlalu besar untuk diproses.',
                ]);
            }

            $sharedStrings = [];
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            if (is_string($sharedXml) && $sharedXml !== '') {
                $ssDoc = $this->loadXml($sharedXml);
                foreach ($ssDoc->getElementsByTagNameNS('*', 'si') as $si) {
                    $sharedStrings[] = $this->xlsxNodeText($si);
                }
            }

            $sheetXml = $zip->getFromName($sheetPath);
        } finally {
            $zip->close();
        }

        if (! is_string($sheetXml) || trim($sheetXml) === '') {
            throw ValidationException::withMessages([
                'file' => 'Berkas Excel kosong atau tidak memiliki data.',
            ]);
        }

        $sheetDoc = $this->loadXml($sheetXml);
        $rows = [];

        foreach ($sheetDoc->getElementsByTagNameNS('*', 'row') as $rowNode) {
            $cells = [];
            $position = 0;

            foreach ($rowNode->childNodes as $cell) {
                if (! $cell instanceof \DOMElement || $cell->localName !== 'c') {
                    continue;
                }

                $ref = $cell->getAttribute('r');
                $colIndex = $ref !== '' ? $this->xlsxColumnIndex($ref) : $position;
                $position = $colIndex + 1;

                $type = $cell->getAttribute('t');
                $valueNode = null;
                foreach ($cell->childNodes as $child) {
                    if ($child instanceof \DOMElement && $child->localName === 'v') {
                        $valueNode = $child;
                        break;
                    }
                }
                $raw = $valueNode ? (string) $valueNode->textContent : '';

                $value = match ($type) {
                    's' => $sharedStrings[(int) $raw] ?? '',
                    'inlineStr' => $this->xlsxNodeText($cell),
                    'b' => $raw === '1' ? 'TRUE' : 'FALSE',
                    default => $raw,
                };

                // Excel stores whole numbers as floats (e.g. "100" or "1.0E2"); normalize to integer strings
                if (($type === '' || $type === 'n') && $value !== '' && is_numeric($value)) {
                    $num = (float) $value;
                    if (abs($num) < 1e15 && floor($num) === $num) {
                        $value = (string) (int) $num;
                    }
                }

                $cells[$colIndex] = $value;
            }

            if (empty($cells)) {
                continue;
            }

            $line = array_fill(0, max(array_keys($cells)) + 1, '');
            foreach ($cells as $idx => $val) {
                $line[$idx] = $val;
            }
            $rows[] = $line;
        }

        return $rows;
    }

    /**
     * Resolve the archive path of the first worksheet in an .xlsx workbook.
     */
    protected function resolveFirstSheetPath(\ZipArchive $zip): string
    {
        $default = 'xl/worksheets/sheet1.xml';

        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if (! is_string($workbookXml) || ! is_string($relsXml)) {
            return $default;
        }

        $workbook = $this->loadXml($workbookXml);
        $firstSheet = $workbook->getElementsByTagNameNS('*', 'sheet')->item(0);
        if (! $firstSheet instanceof \DOMElement) {
            return $default;
        }

        $relId = $firstSheet->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
        if ($relId === '') {
            return $default;
        }

        $rels = $this->loadXml($relsXml);
        foreach ($rels->getElementsByTagNameNS('*', 'Relationship') as $rel) {
            if ($rel instanceof \DOMElement && $rel->getAttribute('Id') === $relId) {
                $target = str_replace('\\', '/', $rel->getAttribute('Target'));
                if (str_starts_with($target, '/')) {
                    return ltrim($target, '/');
                }

                return 'xl/' . ltrim($target, './');
            }
        }

        return $default;
    }

    /**
     * Safely parse an XML string (network access disabled).
     *
     * @throws ValidationException
     */
    protected function loadXml(string $xml): \DOMDocument
    {
        $doc = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $doc->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            throw ValidationException::withMessages([
                'file' => 'Struktur berkas Excel rusak atau tidak valid.',
            ]);
        }

        return $doc;
    }

    /**
     * Concatenate text runs (<t>) of a shared/inline string node, skipping phonetic hints.
     */
    protected function xlsxNodeText(\DOMElement $node): string
    {
        $text = '';
        foreach ($node->getElementsByTagNameNS('*', 't') as $t) {
            $parent = $t->parentNode;
            if ($parent instanceof \DOMElement && $parent->localName === 'rPh') {
                continue;
            }
            $text .= $t->textContent;
        }

        return $text;
    }

    /**
     * Convert an A1-style cell reference to a zero-based column index.
     */
    protected function xlsxColumnIndex(string $cellRef): int
    {
        $letters = strtoupper((string) preg_replace('/[^A-Za-z]/', '', $cellRef));
        $index = 0;
        $length = strlen($letters);
        for ($i = 0; $i < $length; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }

        return max(0, $index - 1);
    }

    /**
     * Parse an integer stock cell. Returns null when empty, false when the value is not a whole number.
     */
    protected function parseStokCell(mixed $value): int|false|null
    {
        $clean = str_replace([' ', "\u{00A0}"], '', trim((string) ($value ?? '')));
        if ($clean === '') {
            return null;
        }

        return preg_match('/^[+-]?\d+$/', $clean) === 1 ? (int) $clean : false;
    }

    /**
     * Import Master Obat from CSV/XLSX with Smart Matching (kode_obat OR nama_obat) and physical stock preservation.
     *
     * Kolom stok yang didukung:
     * - stok_awal   : stok awal, hanya dipakai saat obat baru dibuat.
     * - stok_tambah : penambahan (positif) atau pengurangan (negatif) stok obat yang sudah ada.
     * - stok_fisik  : hasil stok opname, stok disetel ke angka ini.
     * Setiap perubahan stok dicatat ke Kartu Stok (stok_masuk / stok_keluar).
     *
     * @return array{total_dibaca: int, total_ditambahkan: int, total_diperbarui: int, total_dilewati: int, detail_gagal: list<array{baris: int, alasan: string}>, created: int, updated: int, total: int, skipped: int}
     * @throws ValidationException
     */
    public function importObat(UploadedFile $file, ?int $userId = null): array
    {
        $rows = $this->parseCsv($file);

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $totalDibaca = 0;
        $detailGagal = [];
        $detailUpdate = [];
        $createdIds = [];
        $updatedBackups = [];
        $stokMasukIds = [];
        $stokKeluarIds = [];
        $stokDisesuaikan = 0;

        DB::transaction(function () use (
            $rows,
            $userId,
            &$created,
            &$updated,
            &$skipped,
            &$totalDibaca,
            &$detailGagal,
            &$detailUpdate,
            &$createdIds,
            &$updatedBackups,
            &$stokMasukIds,
            &$stokKeluarIds,
            &$stokDisesuaikan
        ): void {
            $now = Carbon::now('Asia/Jakarta');

            foreach ($rows as $rowIndex => $row) {
                $lineNum = $rowIndex + 2;

                // 1. Abaikan Baris Kosong Sejati (Empty Row Filtering)
                $trimmedRow = array_map(function ($val) {
                    return trim((string) ($val ?? ''));
                }, $row);

                if (empty(array_filter($trimmedRow, fn ($v) => $v !== ''))) {
                    continue;
                }

                $totalDibaca++;

                $kode = trim($trimmedRow['kode_obat'] ?? $trimmedRow['kode'] ?? '');
                $nama = trim($trimmedRow['nama_obat'] ?? $trimmedRow['nama'] ?? $trimmedRow['nama_lengkap'] ?? '');

                if ($kode === '' && $nama === '') {
                    continue;
                }

                if ($nama === '') {
                    $detailGagal[] = [
                        'baris' => $lineNum,
                        'alasan' => 'Kolom nama_obat tidak boleh kosong.',
                    ];
                    $skipped++;
                    continue;
                }

                $kategori = ! empty($row['kategori']) ? trim($row['kategori']) : null;
                $satuan = ! empty($row['satuan']) ? trim($row['satuan']) : 'Pcs';
                $stokAwal = isset($row['stok_awal']) && $row['stok_awal'] !== '' ? (int) $row['stok_awal'] : 0;
                $hargaBeli = isset($row['harga_beli']) && $row['harga_beli'] !== '' ? (float) str_replace(',', '.', $row['harga_beli']) : 0.00;
                $hargaJual = isset($row['harga_jual']) && $row['harga_jual'] !== '' ? (float) str_replace(',', '.', $row['harga_jual']) : 0.00;
                $stokMin = isset($row['stok_minimum']) && $row['stok_minimum'] !== '' ? (int) $row['stok_minimum'] : 10;

                // Validasi kolom stok (stok_tambah / stok_fisik / stok_awal)
                $stokTambah = $this->parseStokCell($row['stok_tambah'] ?? null);
                $stokFisik = $this->parseStokCell($row['stok_fisik'] ?? $row['stok_opname'] ?? null);
                $stokAwalParsed = $this->parseStokCell($row['stok_awal'] ?? null);

                $stokError = null;
                if ($stokTambah === false) {
                    $stokError = 'Kolom stok_tambah harus berupa bilangan bulat.';
                } elseif ($stokFisik === false) {
                    $stokError = 'Kolom stok_fisik harus berupa bilangan bulat.';
                } elseif ($stokAwalParsed === false || (is_int($stokAwalParsed) && $stokAwalParsed < 0)) {
                    $stokError = 'Kolom stok_awal harus berupa bilangan bulat tidak negatif.';
                } elseif (is_int($stokFisik) && $stokFisik < 0) {
                    $stokError = 'Kolom stok_fisik tidak boleh bernilai negatif.';
                } elseif (is_int($stokTambah) && is_int($stokFisik)) {
                    $stokError = 'Isi salah satu saja: stok_tambah (restock) atau stok_fisik (stok opname).';
                }

                if ($stokError !== null) {
                    $detailGagal[] = ['baris' => $lineNum, 'alasan' => $stokError];
                    $skipped++;
                    continue;
                }

                // Smart Matching: Match by kode_obat OR nama_obat
                /** @var MasterObat|null $existing */
                $existing = null;
                if ($kode !== '') {
                    $existing = MasterObat::query()->where('kode_obat', $kode)->lockForUpdate()->first();
                }
                if (! $existing && $nama !== '') {
                    $existing = MasterObat::query()->whereRaw('LOWER(TRIM(nama_obat)) = ?', [strtolower($nama)])->lockForUpdate()->first();
                }

                if ($existing) {
                    $updateData = [];

                    if ($nama !== '' && $nama !== $existing->nama_obat) {
                        $updateData['nama_obat'] = $nama;
                    }
                    if (! empty($kategori) && $kategori !== (string) $existing->kategori) {
                        $updateData['kategori'] = $kategori;
                    }
                    if (! empty($satuan) && $satuan !== (string) $existing->satuan) {
                        $updateData['satuan'] = $satuan;
                    }
                    if ($hargaBeli > 0 && abs((float) $existing->harga_beli - $hargaBeli) > 0.0001) {
                        $updateData['harga_beli'] = $hargaBeli;
                    }
                    if ($hargaJual > 0 && abs((float) $existing->harga_jual - $hargaJual) > 0.0001) {
                        $updateData['harga_jual'] = $hargaJual;
                    }
                    if ($stokMin > 0 && (int) $existing->stok_minimum !== $stokMin) {
                        $updateData['stok_minimum'] = $stokMin;
                    }
                    if ($kode !== '' && empty($existing->kode_obat)) {
                        $updateData['kode_obat'] = $kode;
                    }

                    // Pertahankan stok fisik: stok lama HANYA berubah bila kolom stok_tambah atau stok_fisik diisi
                    $stokLama = (int) $existing->stok;
                    $stokBaru = $stokLama;
                    $modeStok = null;
                    if (is_int($stokFisik)) {
                        $stokBaru = $stokFisik;
                        $modeStok = 'OPNAME';
                    } elseif (is_int($stokTambah) && $stokTambah !== 0) {
                        $stokBaru = $stokLama + $stokTambah;
                        $modeStok = 'TAMBAH';
                    }

                    if ($stokBaru < 0) {
                        $detailGagal[] = [
                            'baris' => $lineNum,
                            'alasan' => "Pengurangan stok melebihi stok tersedia ({$stokLama} {$existing->satuan}).",
                        ];
                        $skipped++;
                        continue;
                    }

                    $selisihStok = $stokBaru - $stokLama;
                    if ($selisihStok !== 0) {
                        $updateData['stok'] = $stokBaru;
                    }

                    if (! empty($updateData)) {
                        $original = [];
                        foreach (array_keys($updateData) as $field) {
                            $original[$field] = $existing->getAttribute($field);
                        }
                        $updatedBackups[] = [
                            'id' => $existing->id_obat,
                            'original' => $original,
                        ];
                        $perubahan = array_map(
                            fn (string $field): string => $field === 'stok' ? "stok ({$stokLama} ke {$stokBaru})" : $field,
                            array_keys($updateData)
                        );
                        $detailUpdate[] = [
                            'baris' => $lineNum,
                            'identitas' => $existing->nama_obat . ($existing->kode_obat ? " ({$existing->kode_obat})" : ''),
                            'perubahan' => implode(', ', $perubahan),
                        ];

                        $updateData['updated_by'] = $userId;
                        $existing->update($updateData);
                        $updated++;

                        // Catat mutasi ke Kartu Stok agar saldo dapat ditelusuri
                        if ($selisihStok !== 0) {
                            $stokDisesuaikan++;
                            if ($userId) {
                                $keterangan = $modeStok === 'OPNAME'
                                    ? "Stok opname via impor (stok sistem {$stokLama}, stok fisik {$stokBaru})"
                                    : 'Penyesuaian stok via impor data obat';

                                if ($selisihStok > 0) {
                                    $stokMasukIds[] = StokMasuk::query()->create([
                                        'id_obat' => $existing->id_obat,
                                        'tanggal_masuk' => $now,
                                        'jumlah' => $selisihStok,
                                        'supplier' => $modeStok === 'OPNAME' ? 'IMPORT STOK OPNAME' : 'IMPORT RESTOCK',
                                        'keterangan' => $keterangan,
                                        'petugas' => $userId,
                                    ])->id_stok_masuk;
                                } else {
                                    $stokKeluarIds[] = StokKeluar::query()->create([
                                        'id_obat' => $existing->id_obat,
                                        'tanggal_keluar' => $now,
                                        'jumlah' => abs($selisihStok),
                                        'keterangan' => $keterangan,
                                        'petugas' => $userId,
                                    ])->id_stok_keluar;
                                }
                            }
                        }
                    } else {
                        if ($userId) {
                            $existing->update(['updated_by' => $userId]);
                        } else {
                            $existing->touch();
                        }
                        $detailUpdate[] = [
                            'baris' => $lineNum,
                            'identitas' => $existing->nama_obat . ($existing->kode_obat ? " ({$existing->kode_obat})" : ''),
                            'perubahan' => 'Sinkronisasi data (nilai identik)',
                        ];
                        $updated++;
                    }
                } else {
                    if ($kode === '') {
                        $nextSeq = MasterObat::query()->count() + 1;
                        do {
                            $candidate = sprintf('OBT-%03d', $nextSeq);
                            $nextSeq++;
                        } while (MasterObat::query()->where('kode_obat', $candidate)->exists());
                        $kode = $candidate;
                    }

                    // Obat baru: gunakan stok_awal, atau stok_fisik / stok_tambah bila stok_awal kosong
                    $stokAwal = $stokAwalParsed ?? $stokFisik ?? (is_int($stokTambah) ? max(0, $stokTambah) : 0);

                    $newObat = MasterObat::query()->create([
                        'kode_obat' => $kode,
                        'nama_obat' => $nama,
                        'kategori' => $kategori,
                        'satuan' => $satuan,
                        'stok' => $stokAwal,
                        'harga_beli' => $hargaBeli,
                        'harga_jual' => $hargaJual,
                        'stok_minimum' => $stokMin,
                        'status' => MasterStatus::Aktif->value,
                        'created_by' => $userId,
                        'updated_by' => $userId,
                    ]);

                    $createdIds[] = $newObat->id_obat;
                    $created++;

                    if ($stokAwal > 0 && $userId) {
                        $stokMasukIds[] = StokMasuk::query()->create([
                            'id_obat' => $newObat->id_obat,
                            'tanggal_masuk' => $now,
                            'jumlah' => $stokAwal,
                            'supplier' => 'STOK AWAL',
                            'keterangan' => 'Inisialisasi stok awal via impor data obat',
                            'petugas' => $userId,
                        ])->id_stok_masuk;
                    }
                }
            }
        });

        LogAktivitas::catat(
            'MASTER_DATA',
            "Impor data Master Obat: {$created} baru, {$updated} diperbarui, {$stokDisesuaikan} stok disesuaikan.",
            'OBAT'
        );

        $rollbackToken = null;
        if ($created > 0 || $updated > 0) {
            $rollbackToken = \Illuminate\Support\Str::uuid()->toString();
            \Illuminate\Support\Facades\Cache::put("import_rollback_{$rollbackToken}", [
                'module' => 'obat',
                'created_ids' => $createdIds,
                'updated_backups' => $updatedBackups,
                'stok_masuk_ids' => $stokMasukIds,
                'stok_keluar_ids' => $stokKeluarIds,
            ], now()->addHours(2));
        }

        return [
            'total_dibaca' => $totalDibaca,
            'total_ditambahkan' => $created,
            'total_diperbarui' => $updated,
            'total_stok_disesuaikan' => $stokDisesuaikan,
            'total_dilewati' => $skipped,
            'detail_update' => $detailUpdate,
            'detail_gagal' => $detailGagal,
            'rollback_token' => $rollbackToken,
            'rollback_route' => route('master-obat.import.rollback'),
            'approve_route' => route('master-obat.import.approve'),
            'created' => $created,
            'updated' => $updated,
            'total' => $created + $updated,
            'skipped' => $skipped,
        ];
    }

    /**
     * Import Master Penyakit (ICD-10) from CSV with Upsert based on unique 'kode_icd'.
     *
     * @return array{total_dibaca: int, total_ditambahkan: int, total_diperbarui: int, total_dilewati: int, detail_gagal: list<array{baris: int, alasan: string}>, created: int, updated: int, total: int, skipped: int}
     * @throws ValidationException
     */
    public function importPenyakit(UploadedFile $file, ?int $userId = null): array
    {
        $rows = $this->parseCsv($file);

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $totalDibaca = 0;
        $detailGagal = [];
        $detailUpdate = [];
        $createdIds = [];
        $updatedBackups = [];

        DB::transaction(function () use (
            $rows,
            $userId,
            &$created,
            &$updated,
            &$skipped,
            &$totalDibaca,
            &$detailGagal,
            &$detailUpdate,
            &$createdIds,
            &$updatedBackups
        ): void {
            foreach ($rows as $rowIndex => $row) {
                $lineNum = $rowIndex + 2;

                // 1. Abaikan Baris Kosong Sejati (Empty Row Filtering)
                $trimmedRow = array_map(function ($val) {
                    return trim((string) ($val ?? ''));
                }, $row);

                if (empty(array_filter($trimmedRow, fn ($v) => $v !== ''))) {
                    continue;
                }

                $totalDibaca++;

                $kode = trim($trimmedRow['kode_icd'] ?? $trimmedRow['kode'] ?? '');
                $nama = trim($trimmedRow['nama_penyakit'] ?? $trimmedRow['nama'] ?? $trimmedRow['nama_lengkap'] ?? $trimmedRow['diagnosa'] ?? '');

                if ($kode === '' && $nama === '') {
                    continue;
                }

                if ($kode === '') {
                    $detailGagal[] = [
                        'baris' => $lineNum,
                        'alasan' => "Kolom 'kode_icd' tidak boleh kosong.",
                    ];
                    $skipped++;
                    continue;
                }

                if ($nama === '') {
                    $detailGagal[] = [
                        'baris' => $lineNum,
                        'alasan' => "Kolom 'nama_penyakit' tidak boleh kosong untuk kode {$kode}.",
                    ];
                    $skipped++;
                    continue;
                }

                $kategori = ! empty($row['kategori']) ? trim($row['kategori']) : null;
                $deskripsi = ! empty($row['deskripsi']) ? trim($row['deskripsi']) : (! empty($row['keterangan']) ? trim($row['keterangan']) : null);

                /** @var MasterPenyakit|null $existing */
                $existing = MasterPenyakit::query()->where('kode_icd', $kode)->first();

                if ($existing) {
                    $updateData = [];

                    if ($nama !== '' && $nama !== $existing->nama_penyakit) {
                        $updateData['nama_penyakit'] = $nama;
                    }
                    if (! empty($kategori) && $kategori !== (string) $existing->kategori) {
                        $updateData['kategori'] = $kategori;
                    }
                    if (! empty($deskripsi) && $deskripsi !== (string) $existing->keterangan) {
                        $updateData['keterangan'] = $deskripsi;
                    }

                    if (! empty($updateData)) {
                        $original = [];
                        foreach (array_keys($updateData) as $field) {
                            $original[$field] = $existing->getAttribute($field);
                        }
                        $updatedBackups[] = [
                            'id' => $existing->id_penyakit,
                            'original' => $original,
                        ];
                        $detailUpdate[] = [
                            'baris' => $lineNum,
                            'identitas' => $existing->nama_penyakit . " ({$existing->kode_icd})",
                            'perubahan' => implode(', ', array_keys($updateData)),
                        ];

                        $updateData['updated_by'] = $userId;
                        $existing->update($updateData);
                        $updated++;
                    } else {
                        if ($userId) {
                            $existing->update(['updated_by' => $userId]);
                        } else {
                            $existing->touch();
                        }
                        $detailUpdate[] = [
                            'baris' => $lineNum,
                            'identitas' => "{$existing->kode_icd} - {$existing->nama_penyakit}",
                            'perubahan' => 'Sinkronisasi data (nilai identik)',
                        ];
                        $updated++;
                    }
                } else {
                    $newPenyakit = MasterPenyakit::query()->create([
                        'kode_icd' => $kode,
                        'nama_penyakit' => $nama,
                        'kategori' => $kategori,
                        'keterangan' => $deskripsi,
                        'status' => MasterStatus::Aktif->value,
                        'created_by' => $userId,
                        'updated_by' => $userId,
                    ]);

                    $createdIds[] = $newPenyakit->id_penyakit;
                    $created++;
                }
            }
        });

        LogAktivitas::catat(
            'MASTER_DATA',
            "Impor data Master Penyakit via CSV: {$created} baru, {$updated} diperbarui.",
            'PENYAKIT'
        );

        $rollbackToken = null;
        if ($created > 0 || $updated > 0) {
            $rollbackToken = \Illuminate\Support\Str::uuid()->toString();
            \Illuminate\Support\Facades\Cache::put("import_rollback_{$rollbackToken}", [
                'module' => 'penyakit',
                'created_ids' => $createdIds,
                'updated_backups' => $updatedBackups,
            ], now()->addHours(2));
        }

        return [
            'total_dibaca' => $totalDibaca,
            'total_ditambahkan' => $created,
            'total_diperbarui' => $updated,
            'total_dilewati' => $skipped,
            'detail_update' => $detailUpdate,
            'detail_gagal' => $detailGagal,
            'rollback_token' => $rollbackToken,
            'rollback_route' => route('master-penyakit.import.rollback'),
            'approve_route' => route('master-penyakit.import.approve'),
            'created' => $created,
            'updated' => $updated,
            'total' => $created + $updated,
            'skipped' => $skipped,
        ];
    }

    /**
     * Import Master Tindakan from CSV with Upsert based on unique 'kode_tindakan'.
     *
     * @return array{total_dibaca: int, total_ditambahkan: int, total_diperbarui: int, total_dilewati: int, detail_gagal: list<array{baris: int, alasan: string}>, created: int, updated: int, total: int, skipped: int}
     * @throws ValidationException
     */
    public function importTindakan(UploadedFile $file, ?int $userId = null): array
    {
        $rows = $this->parseCsv($file);

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $totalDibaca = 0;
        $detailGagal = [];
        $detailUpdate = [];
        $createdIds = [];
        $updatedBackups = [];

        DB::transaction(function () use (
            $rows,
            $userId,
            &$created,
            &$updated,
            &$skipped,
            &$totalDibaca,
            &$detailGagal,
            &$detailUpdate,
            &$createdIds,
            &$updatedBackups
        ): void {
            foreach ($rows as $rowIndex => $row) {
                $lineNum = $rowIndex + 2;

                // 1. Abaikan Baris Kosong Sejati (Empty Row Filtering)
                $trimmedRow = array_map(function ($val) {
                    return trim((string) ($val ?? ''));
                }, $row);

                if (empty(array_filter($trimmedRow, fn ($v) => $v !== ''))) {
                    continue;
                }

                $totalDibaca++;

                $kode = trim($trimmedRow['kode_tindakan'] ?? $trimmedRow['kode'] ?? '');
                $nama = trim($trimmedRow['nama_tindakan'] ?? $trimmedRow['nama'] ?? $trimmedRow['nama_lengkap'] ?? '');

                if ($kode === '' && $nama === '') {
                    continue;
                }

                if ($kode === '') {
                    $detailGagal[] = [
                        'baris' => $lineNum,
                        'alasan' => "Kolom 'kode_tindakan' tidak boleh kosong.",
                    ];
                    $skipped++;
                    continue;
                }

                if ($nama === '') {
                    $detailGagal[] = [
                        'baris' => $lineNum,
                        'alasan' => "Kolom 'nama_tindakan' tidak boleh kosong untuk kode {$kode}.",
                    ];
                    $skipped++;
                    continue;
                }

                $kategori = ! empty($row['kategori']) ? trim($row['kategori']) : null;
                $tarif = isset($row['tarif']) && $row['tarif'] !== '' ? (float) str_replace(',', '.', $row['tarif']) : 0.00;

                /** @var MasterTindakan|null $existing */
                $existing = MasterTindakan::query()->where('kode_tindakan', $kode)->first();

                if ($existing) {
                    $updateData = [];

                    if ($nama !== '' && $nama !== $existing->nama_tindakan) {
                        $updateData['nama_tindakan'] = $nama;
                    }
                    if (! empty($kategori) && $kategori !== (string) $existing->kategori) {
                        $updateData['kategori'] = $kategori;
                    }
                    if ($tarif > 0 && abs((float) $existing->harga - $tarif) > 0.0001) {
                        $updateData['harga'] = $tarif;
                    }

                    if (! empty($updateData)) {
                        $original = [];
                        foreach (array_keys($updateData) as $field) {
                            $original[$field] = $existing->getAttribute($field);
                        }
                        $updatedBackups[] = [
                            'id' => $existing->id_tindakan,
                            'original' => $original,
                        ];
                        $detailUpdate[] = [
                            'baris' => $lineNum,
                            'identitas' => $existing->nama_tindakan . " ({$existing->kode_tindakan})",
                            'perubahan' => implode(', ', array_keys($updateData)),
                        ];

                        $updateData['updated_by'] = $userId;
                        $existing->update($updateData);
                        $updated++;
                    } else {
                        if ($userId) {
                            $existing->update(['updated_by' => $userId]);
                        } else {
                            $existing->touch();
                        }
                        $detailUpdate[] = [
                            'baris' => $lineNum,
                            'identitas' => $existing->nama_tindakan . " ({$existing->kode_tindakan})",
                            'perubahan' => 'Sinkronisasi data (nilai identik)',
                        ];
                        $updated++;
                    }
                } else {
                    $newTindakan = MasterTindakan::query()->create([
                        'kode_tindakan' => $kode,
                        'nama_tindakan' => $nama,
                        'kategori' => $kategori,
                        'harga' => $tarif,
                        'satuan' => 'Tindakan',
                        'status' => MasterStatus::Aktif->value,
                        'created_by' => $userId,
                        'updated_by' => $userId,
                    ]);

                    $createdIds[] = $newTindakan->id_tindakan;
                    $created++;
                }
            }
        });

        LogAktivitas::catat(
            'MASTER_DATA',
            "Impor data Master Tindakan via CSV: {$created} baru, {$updated} diperbarui.",
            'TINDAKAN'
        );

        $rollbackToken = null;
        if ($created > 0 || $updated > 0) {
            $rollbackToken = \Illuminate\Support\Str::uuid()->toString();
            \Illuminate\Support\Facades\Cache::put("import_rollback_{$rollbackToken}", [
                'module' => 'tindakan',
                'created_ids' => $createdIds,
                'updated_backups' => $updatedBackups,
            ], now()->addHours(2));
        }

        return [
            'total_dibaca' => $totalDibaca,
            'total_ditambahkan' => $created,
            'total_diperbarui' => $updated,
            'total_dilewati' => $skipped,
            'detail_update' => $detailUpdate,
            'detail_gagal' => $detailGagal,
            'rollback_token' => $rollbackToken,
            'rollback_route' => route('master-tindakan.import.rollback'),
            'approve_route' => route('master-tindakan.import.approve'),
            'created' => $created,
            'updated' => $updated,
            'total' => $created + $updated,
            'skipped' => $skipped,
        ];
    }

    /**
     * Rollback previously executed import batch using cache token.
     *
     * @return array{deleted: int, reverted: int}
     */
    public function rollback(string $token, string $expectedModule, ?int $userId = null): array
    {
        if (trim($token) === '') {
            throw new \InvalidArgumentException('Token pembatalan tidak boleh kosong.');
        }

        $cacheKey = "import_rollback_{$token}";
        $data = \Illuminate\Support\Facades\Cache::get($cacheKey);
        if (! $data || ($data['module'] ?? '') !== $expectedModule) {
            throw new \RuntimeException('Sesi pembatalan impor tidak ditemukan atau sudah kedaluwarsa.');
        }

        $modelClass = match ($expectedModule) {
            'obat' => MasterObat::class,
            'penyakit' => MasterPenyakit::class,
            'tindakan' => MasterTindakan::class,
            default => throw new \InvalidArgumentException("Modul {$expectedModule} tidak dikenali."),
        };

        $deletedCount = 0;
        $revertedCount = 0;

        DB::transaction(function () use ($data, $modelClass, $userId, &$deletedCount, &$revertedCount): void {
            // Hapus mutasi Kartu Stok yang tercipta dari impor sebelum mengembalikan data obat
            if (! empty($data['stok_masuk_ids'])) {
                StokMasuk::query()->whereIn('id_stok_masuk', $data['stok_masuk_ids'])->delete();
            }
            if (! empty($data['stok_keluar_ids'])) {
                StokKeluar::query()->whereIn('id_stok_keluar', $data['stok_keluar_ids'])->delete();
            }

            foreach ($data['created_ids'] as $id) {
                $created = $modelClass::withTrashed()->find($id);
                if ($created) {
                    $created->forceDelete();
                    $deletedCount++;
                }
            }

            foreach ($data['updated_backups'] as $backup) {
                $record = $modelClass::find($backup['id']);
                if ($record) {
                    $attributes = $backup['original'];
                    if ($userId) {
                        $attributes['updated_by'] = $userId;
                    }
                    $record->update($attributes);
                    $revertedCount++;
                }
            }
        });

        \Illuminate\Support\Facades\Cache::forget($cacheKey);

        LogAktivitas::catat(
            'MASTER_DATA',
            "Pembatalan impor data {$expectedModule}: {$deletedCount} data baru dihapus, {$revertedCount} data dikembalikan",
            strtoupper($expectedModule)
        );

        return [
            'deleted' => $deletedCount,
            'reverted' => $revertedCount,
        ];
    }
}
