<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\SantriGender;
use App\Enums\SantriStatus;
use App\Models\Santri;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SantriImportService
{
    /**
     * Header alias dictionary to match various spreadsheet column conventions.
     *
     * @var array<string, list<string>>
     */
    protected const HEADER_ALIASES = [
        'no_induk' => ['no_induk', 'nis', 'nisn', 'nomor_induk', 'no induk', 'no. induk', 'nomor induk'],
        'no_rm' => ['no_rm', 'norm', 'nomor_rm', 'nomor_rekam_medis', 'rekam_medis', 'no rm', 'no. rm'],
        'nama' => ['nama', 'nama_santri', 'nama_lengkap', 'nama santri', 'nama lengkap'],
        'jenis_kelamin' => ['jenis_kelamin', 'jk', 'gender', 'jenis kelamin', 'sex', 'jenis kelar'],
        'tempat_lahir' => ['tempat_lahir', 'tempat lahir', 'tmp_lahir', 'tempat', 'tempat la'],
        'tanggal_lahir' => ['tanggal_lahir', 'tgl_lahir', 'tanggal lahir', 'tgl lahir', 'tgl. lahir', 'tanggal la'],
        'asrama' => ['asrama', 'komplek', 'asrama/komplek', 'gedung'],
        'kamar' => ['kamar', 'kamar/kobong', 'ruang'],
        'sekolah' => ['sekolah', 'lembaga', 'unit', 'unit_pendidikan', 'madrasah'],
        'kelas' => ['kelas', 'tingkat', 'rombel'],
        'alamat' => ['alamat', 'alamat_jalan', 'jalan', 'dusun', 'rt/rw', 'alamat domisili'],
        'kelurahan' => ['kelurahan', 'desa', 'kelurahan/desa', 'desa/kelurahan', 'kel/desa', 'kel'],
        'kecamatan' => ['kecamatan', 'kec', 'kecamatai'],
        'kabupaten' => ['kabupaten', 'kota', 'kabupaten/kota', 'kab/kota', 'kab', 'kabupater'],
        'provinsi' => ['provinsi', 'prov'],
        'nama_ayah' => ['nama_ayah', 'ayah', 'nama bapak', 'bapak', 'nama aya', 'wali', 'wali_santri', 'nama_wali', 'wali santri'],
        'nama_ibu' => ['nama_ibu', 'ibu', 'nama ibu'],
        'no_hp_wali' => ['no_hp_wali', 'hp_wali', 'no_hp', 'telepon_wali', 'wa_wali', 'kontak_wali', 'nomor_telepon', 'no_telepon_wali'],
        'status' => ['status', 'status_santri', 'status santri', 'keadaan'],
    ];

    /**
     * Import santri records from uploaded spreadsheet (CSV / Excel format) via Smart Matching.
     *
     * @return array{total_dibaca: int, total_ditambahkan: int, total_diperbarui: int, total_dilewati: int, detail_gagal: list<array{baris: int, alasan: string}>, created: int, updated: int, total: int, skipped: int}
     *
     * @throws ValidationException
     */
    public function importFromFile(UploadedFile $file, bool $updateExisting = true, ?int $userId = null): array
    {
        $extension = strtolower((string) ($file->getClientOriginalExtension() ?: $file->extension()));

        if (! in_array($extension, ['csv', 'txt', 'xlsx', 'xls'], true)) {
            throw ValidationException::withMessages([
                'file' => 'Format berkas tidak didukung. Harap unggah berkas bertipe .csv, .xlsx, atau .xls.',
            ]);
        }

        $records = $this->extractRecords($file, $extension);

        if (empty($records)) {
            throw ValidationException::withMessages([
                'file' => 'Berkas kosong atau tidak memuat baris data santri yang valid.',
            ]);
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $totalDibaca = 0;
        $detailGagal = [];
        $detailUpdate = [];
        $createdIds = [];
        $updatedBackups = [];

        DB::transaction(function () use (
            $records,
            $updateExisting,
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
            foreach ($records as $index => $row) {
                $lineNum = $index + 2;

                // 1. Abaikan Baris Kosong Sejati (Empty Row Filtering)
                $trimmedRow = array_map(function ($val) {
                    return trim((string) ($val ?? ''));
                }, $row);

                if (empty(array_filter($trimmedRow, fn ($v) => $v !== ''))) {
                    continue;
                }

                $totalDibaca++;

                $nis = isset($trimmedRow['no_induk']) ? trim((string) $trimmedRow['no_induk']) : '';
                $noRm = isset($trimmedRow['no_rm']) ? trim((string) $trimmedRow['no_rm']) : '';
                $nama = isset($trimmedRow['nama']) ? trim((string) $trimmedRow['nama']) : '';

                // Validasi Wajib Baris CSV/Excel: Kolom NIS dan Nama wajib diisi
                if ($nis === '') {
                    $detailGagal[] = [
                        'baris' => $lineNum,
                        'alasan' => 'Kolom NIS wajib diisi.',
                    ];
                    $skipped++;
                    continue;
                }

                if ($nama === '') {
                    $detailGagal[] = [
                        'baris' => $lineNum,
                        'alasan' => 'Kolom nama santri tidak boleh kosong.',
                    ];
                    $skipped++;
                    continue;
                }

                $gender = $this->normalizeGender($row['jenis_kelamin'] ?? null);
                $tanggalLahir = $this->normalizeDate($row['tanggal_lahir'] ?? null);
                $asrama = isset($row['asrama']) ? trim((string) $row['asrama']) : '';

                // KUNCI IDENTIFIKASI UNIK MUTLAK:
                // Pencarian data yang sudah ada HANYA berdasarkan NIS (no_induk / id_santri) khusus tipe SANTRI
                /** @var Santri|null $existing */
                $existing = Santri::withTrashed()
                    ->where('tipe_pasien', Santri::TIPE_SANTRI)
                    ->where(function ($q) use ($nis): void {
                        $q->where('no_induk', $nis)
                            ->orWhere('id_santri', $nis);
                    })
                    ->first();

                if ($existing && $existing->trashed()) {
                    $existing->restore();
                }

                if ($existing) {
                    if ($updateExisting) {
                        $updateData = [];

                        if ($nama !== '' && $nama !== $existing->nama) {
                            $updateData['nama'] = $nama;
                        }
                        $existingJkVal = $existing->jenis_kelamin instanceof SantriGender 
                            ? $existing->jenis_kelamin->value 
                            : (string) $existing->jenis_kelamin;
                        if ($gender !== null && $gender !== $existingJkVal) {
                            $updateData['jenis_kelamin'] = $gender;
                        }
                        if ($nis !== '' && $nis !== (string) $existing->no_induk) {
                            $updateData['no_induk'] = $nis;
                        }
                        if (! empty($row['tempat_lahir'])) {
                            $val = trim((string) $row['tempat_lahir']);
                            if ($val !== (string) $existing->tempat_lahir) {
                                $updateData['tempat_lahir'] = $val;
                            }
                        }
                        if ($tanggalLahir !== null) {
                            $existingTgl = $existing->tanggal_lahir instanceof Carbon 
                                ? $existing->tanggal_lahir->format('Y-m-d') 
                                : ($existing->tanggal_lahir ? substr((string) $existing->tanggal_lahir, 0, 10) : null);
                            if ($tanggalLahir !== $existingTgl) {
                                $updateData['tanggal_lahir'] = $tanggalLahir;
                            }
                        }
                        if ($asrama !== '' && $asrama !== (string) $existing->asrama) {
                            $updateData['asrama'] = $asrama;
                        }
                        if (isset($row['kamar']) && trim((string) $row['kamar']) !== '') {
                            $val = trim((string) $row['kamar']);
                            if ($val !== (string) $existing->kamar) {
                                $updateData['kamar'] = $val;
                            }
                        }
                        if (isset($row['sekolah']) && trim((string) $row['sekolah']) !== '') {
                            $val = trim((string) $row['sekolah']);
                            if ($val !== (string) $existing->sekolah) {
                                $updateData['sekolah'] = $val;
                            }
                        }
                        if (isset($row['kelas']) && trim((string) $row['kelas']) !== '') {
                            $val = trim((string) $row['kelas']);
                            if ($val !== (string) $existing->kelas) {
                                $updateData['kelas'] = $val;
                            }
                        }
                        if (isset($row['alamat']) && trim((string) $row['alamat']) !== '') {
                            $val = trim((string) $row['alamat']);
                            if ($val !== (string) $existing->alamat) {
                                $updateData['alamat'] = $val;
                            }
                        }
                        if (isset($row['kelurahan']) && trim((string) $row['kelurahan']) !== '') {
                            $val = trim((string) $row['kelurahan']);
                            if ($val !== (string) $existing->kelurahan) {
                                $updateData['kelurahan'] = $val;
                            }
                        }
                        if (isset($row['kecamatan']) && trim((string) $row['kecamatan']) !== '') {
                            $val = trim((string) $row['kecamatan']);
                            if ($val !== (string) $existing->kecamatan) {
                                $updateData['kecamatan'] = $val;
                            }
                        }
                        if (isset($row['kabupaten']) && trim((string) $row['kabupaten']) !== '') {
                            $val = trim((string) $row['kabupaten']);
                            if ($val !== (string) $existing->kabupaten) {
                                $updateData['kabupaten'] = $val;
                            }
                        }
                        if (isset($row['provinsi']) && trim((string) $row['provinsi']) !== '') {
                            $val = trim((string) $row['provinsi']);
                            if ($val !== (string) $existing->provinsi) {
                                $updateData['provinsi'] = $val;
                            }
                        }
                        if (isset($row['nama_ayah']) && trim((string) $row['nama_ayah']) !== '') {
                            $val = trim((string) $row['nama_ayah']);
                            if ($val !== (string) $existing->nama_ayah) {
                                $updateData['nama_ayah'] = $val;
                            }
                        }
                        if (isset($row['nama_ibu']) && trim((string) $row['nama_ibu']) !== '') {
                            $val = trim((string) $row['nama_ibu']);
                            if ($val !== (string) $existing->nama_ibu) {
                                $updateData['nama_ibu'] = $val;
                            }
                        }
                        if (isset($row['no_hp_wali']) && trim((string) $row['no_hp_wali']) !== '') {
                            $val = trim((string) $row['no_hp_wali']);
                            if ($val !== (string) $existing->no_hp_wali) {
                                $updateData['no_hp_wali'] = $val;
                            }
                        }

                        if (isset($row['status']) && trim((string) $row['status']) !== '') {
                            $newStatus = $this->normalizeStatus($row['status']);
                            $existingStatus = $existing->status instanceof SantriStatus
                                ? $existing->status->value
                                : (string) $existing->status;
                            if ($newStatus !== $existingStatus) {
                                $updateData['status'] = $newStatus;
                            }
                        }

                        if (! empty($updateData)) {
                            // Kondisi 3: Update Data Berubah (Selective Update)
                            // Perbarui HANYA kolom-kolom yang mengalami perubahan nilai
                            $original = [];
                            foreach (array_keys($updateData) as $field) {
                                $original[$field] = $existing->getAttribute($field);
                            }
                            $updatedBackups[] = [
                                'id' => $existing->id_santri,
                                'original' => $original,
                            ];
                            $detailUpdate[] = [
                                'baris' => $lineNum,
                                'identitas' => $existing->nama . ($existing->no_induk ? " (NIS: {$existing->no_induk})" : " (RM: {$existing->no_rm})"),
                                'perubahan' => implode(', ', array_keys($updateData)),
                            ];

                            $updateData['updated_by'] = $userId;
                            $existing->update($updateData);
                            $updated++;
                        } else {
                            // Kondisi 2: Data Sama / Tanpa Perubahan
                            // Seluruh nilainya identik, lewati (skip) proses update untuk menghemat beban query database
                            $skipped++;
                        }
                    } else {
                        $skipped++;
                    }
                } else {
                    // Kondisi 1: Data Baru
                    // NIS belum terdaftar -> masukkan sebagai santri baru dengan No. RM otomatis
                    $newId = $nis;
                    $noInduk = $nis;
                    $newRm = ($noRm !== '' && ! Santri::query()->where('no_rm', $noRm)->exists())
                        ? $noRm
                        : Santri::generateUniqueNoRm();

                    $defaultStatus = ! empty($row['status']) 
                        ? $this->normalizeStatus($row['status']) 
                        : SantriStatus::Aktif->value;

                    $newSantri = Santri::query()->create([
                        'id_santri' => $newId,
                        'no_induk' => $noInduk,
                        'no_rm' => $newRm,
                        'nama' => $nama,
                        'jenis_kelamin' => $gender,
                        'tipe_pasien' => Santri::TIPE_SANTRI,
                        'tempat_lahir' => ! empty($row['tempat_lahir']) ? trim((string) $row['tempat_lahir']) : null,
                        'tanggal_lahir' => $tanggalLahir,
                        'asrama' => $asrama !== '' ? $asrama : null,
                        'kamar' => ! empty($row['kamar']) ? trim((string) $row['kamar']) : null,
                        'sekolah' => ! empty($row['sekolah']) ? trim((string) $row['sekolah']) : null,
                        'kelas' => ! empty($row['kelas']) ? trim((string) $row['kelas']) : null,
                        'alamat' => ! empty($row['alamat']) ? trim((string) $row['alamat']) : null,
                        'kelurahan' => ! empty($row['kelurahan']) ? trim((string) $row['kelurahan']) : null,
                        'kecamatan' => ! empty($row['kecamatan']) ? trim((string) $row['kecamatan']) : null,
                        'kabupaten' => ! empty($row['kabupaten']) ? trim((string) $row['kabupaten']) : null,
                        'provinsi' => ! empty($row['provinsi']) ? trim((string) $row['provinsi']) : null,
                        'nama_ayah' => ! empty($row['nama_ayah']) ? trim((string) $row['nama_ayah']) : null,
                        'nama_ibu' => ! empty($row['nama_ibu']) ? trim((string) $row['nama_ibu']) : null,
                        'no_hp_wali' => ! empty($row['no_hp_wali']) ? trim((string) $row['no_hp_wali']) : null,
                        'status' => $defaultStatus,
                        'created_by' => $userId,
                        'updated_by' => $userId,
                    ]);

                    $createdIds[] = $newSantri->id_santri;
                    $created++;
                }
            }
        });

        $rollbackToken = null;
        if ($created > 0 || $updated > 0) {
            \Illuminate\Support\Facades\Cache::forget('santri_list_asrama');
            \Illuminate\Support\Facades\Cache::forget('santri_list_kamar');
            $rollbackToken = \Illuminate\Support\Str::uuid()->toString();
            \Illuminate\Support\Facades\Cache::put("import_rollback_{$rollbackToken}", [
                'module' => 'santri',
                'created_ids' => $createdIds,
                'updated_backups' => $updatedBackups,
            ], now()->addHours(2));
        }

        $message = "Import selesai: {$created} santri baru ditambahkan, {$updated} data santri diperbarui, {$skipped} data dilewati (tidak ada perubahan).";

        return [
            'message' => $message,
            'total_dibaca' => $totalDibaca,
            'total_ditambahkan' => $created,
            'total_diperbarui' => $updated,
            'total_dilewati' => $skipped,
            'detail_update' => $detailUpdate,
            'detail_gagal' => $detailGagal,
            'rollback_token' => $rollbackToken,
            'rollback_route' => route('santri.import.rollback'),
            'approve_route' => route('santri.import.approve'),
            'created' => $created,
            'updated' => $updated,
            'total' => $created + $updated,
            'skipped' => $skipped,
        ];
    }

    /**
     * Download CSV template file as HTTP response.
     */
    public function downloadTemplate(bool $legacy = false): Response
    {
        $content = $legacy ? $this->generateLegacyTemplateContent() : $this->generateTemplateContent();
        $filename = $legacy ? 'template_import_santri.csv' : 'template_santri.csv';

        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ]);
    }

    /**
     * Generate legacy 17-column CSV template for backwards compatibility.
     */
    public function generateLegacyTemplateContent(): string
    {
        $headers = [
            'No',
            'NIS',
            'Nama',
            'Jenis Kelamin',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Asrama',
            'Kamar',
            'Sekolah',
            'Kelas',
            'Alamat',
            'Kelurahan',
            'Kecamatan',
            'Kabupaten',
            'Provinsi',
            'Nama Ayah',
            'Nama Ibu',
        ];

        $samples = [
            [
                '1',
                '2026101',
                'Ahmad Fauzi Shiddiq',
                'Putra',
                'Pamekasan',
                '2009-04-12',
                'Al-Falah',
                'Kamar 03',
                'MTs Darul Ulum',
                'VII-A',
                'Jl. Raya Pesantren No. 12',
                'Sidomulyo',
                'Batu',
                'Kota Batu',
                'Jawa Timur',
                'H. Mahmud Fauzi',
                'Hj. Siti Aminah',
            ],
        ];

        $output = "\xEF\xBB\xBF";
        $handle = fopen('php://memory', 'r+');
        if ($handle === false) {
            return $output;
        }

        fputcsv($handle, $headers);
        foreach ($samples as $sample) {
            fputcsv($handle, $sample);
        }

        rewind($handle);
        $output .= stream_get_contents($handle);
        fclose($handle);

        return (string) $output;
    }

    /**
     * Extract structured records from uploaded file.
     *
     * @return list<array<string, string|null>>
     */
    protected function extractRecords(UploadedFile $file, string $extension): array
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! file_exists($realPath)) {
            return [];
        }

        if (in_array($extension, ['csv', 'txt'], true)) {
            return $this->parseCsv($realPath);
        }

        // For Excel (.xlsx, .xls)
        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($realPath) === true) {
                $sharedStrings = [];
                $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
                if ($sharedXml !== false) {
                    $xmlObj = @simplexml_load_string($sharedXml);
                    if ($xmlObj && isset($xmlObj->si)) {
                        foreach ($xmlObj->si as $si) {
                            $sharedStrings[] = (string) ($si->t ?? $si->r->t ?? '');
                        }
                    }
                }

                $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
                $zip->close();

                if ($sheetXml !== false) {
                    return $this->parseSheetXml($sheetXml, $sharedStrings);
                }
            }
        }

        return $this->parseCsv($realPath);
    }

    /**
     * Parse raw worksheet XML from XLSX.
     *
     * @param  list<string>  $sharedStrings
     * @return list<array<string, string|null>>
     */
    protected function parseSheetXml(string $xmlContent, array $sharedStrings): array
    {
        $xml = @simplexml_load_string($xmlContent);
        if (! $xml || ! isset($xml->sheetData->row)) {
            return [];
        }

        $rawRows = [];
        foreach ($xml->sheetData->row as $row) {
            $cols = [];
            foreach ($row->c as $cell) {
                $type = (string) ($cell['t'] ?? '');
                $val = (string) ($cell->v ?? '');

                if ($type === 's' && isset($sharedStrings[(int) $val])) {
                    $val = $sharedStrings[(int) $val];
                }

                $cols[] = trim($val);
            }
            if (! empty(array_filter($cols))) {
                $rawRows[] = $cols;
            }
        }

        if (empty($rawRows)) {
            return [];
        }

        $headerRow = array_shift($rawRows);
        return $this->mapRowsWithHeader($headerRow, $rawRows);
    }

    /**
     * Parse CSV stream with automatic delimiter detection and UTF-8 BOM stripping.
     *
     * @return list<array<string, string|null>>
     */
    protected function parseCsv(string $path): array
    {
        $content = file_get_contents($path);
        if ($content === false || trim($content) === '') {
            return [];
        }

        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }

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

        $headerRow = fgetcsv($handle, 2048, $bestDelimiter);
        if ($headerRow === false || empty($headerRow)) {
            fclose($handle);
            return [];
        }

        // 3. Normalisasi Header (BOM, tanda kutip ganda, spasi berlebih, huruf kecil)
        $headerRow = array_map(function ($col) {
            $cleaned = trim((string) $col);
            $cleaned = preg_replace('/[\x00-\x1F\x7F\xEF\xBB\xBF]/', '', $cleaned);
            $cleaned = trim($cleaned, " \t\n\r\0\x0B\"'");
            return strtolower(trim((string) $cleaned));
        }, $headerRow);

        $rawRows = [];
        while (($row = fgetcsv($handle, 2048, $bestDelimiter)) !== false) {
            if ($row === false || $row === [null] || empty($row)) {
                continue;
            }

            // 1. Abaikan Baris Kosong Sejati (Empty Row Filtering)
            $trimmedRow = array_map(function ($val) {
                return trim((string) ($val ?? ''));
            }, $row);

            if (empty(array_filter($trimmedRow, fn ($val) => $val !== ''))) {
                continue;
            }

            $rawRows[] = $trimmedRow;
        }
        fclose($handle);

        return $this->mapRowsWithHeader($headerRow, $rawRows);
    }

    /**
     * Map raw table rows against recognized column headers.
     *
     * @param  list<string>  $headerRow
     * @param  list<list<string>>  $rawRows
     * @return list<array<string, string|null>>
     *
     * @throws ValidationException
     */
    protected function mapRowsWithHeader(array $headerRow, array $rawRows): array
    {
        $indexMap = [];
        foreach ($headerRow as $index => $headerName) {
            $cleanName = strtolower(trim(preg_replace('/[^a-zA-Z0-9_\/]/', ' ', (string) $headerName) ?? ''));
            $cleanName = str_replace([' ', '-'], '_', $cleanName);
            $cleanName = preg_replace('/_+/', '_', $cleanName);

            foreach (self::HEADER_ALIASES as $key => $aliases) {
                if (in_array($cleanName, $aliases, true) || in_array(str_replace('_', ' ', $cleanName), $aliases, true)) {
                    $indexMap[$index] = $key;
                    break;
                }
            }
        }

        $hasNama = in_array('nama', $indexMap, true);
        $hasNis = in_array('no_induk', $indexMap, true);

        if (! $hasNama || ! $hasNis) {
            throw ValidationException::withMessages([
                'file' => 'Berkas spreadsheet wajib memuat kolom NIS dan Nama Lengkap.',
            ]);
        }

        $mappedRecords = [];
        foreach ($rawRows as $row) {
            $record = [];
            foreach ($indexMap as $colIndex => $fieldName) {
                $record[$fieldName] = isset($row[$colIndex]) ? trim((string) $row[$colIndex]) : null;
            }

            // Abaikan baris kosong sejati
            $nonEmpty = array_filter($record, fn ($val) => $val !== null && trim((string) $val) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            $mappedRecords[] = $record;
        }

        return $mappedRecords;
    }

    /**
     * Normalize various status strings into SantriStatus enum value.
     */
    public function normalizeStatus(?string $value): string
    {
        if ($value === null || trim($value) === '') {
            return SantriStatus::Aktif->value;
        }

        $val = strtoupper(trim($value));

        if (str_contains($val, 'ALUMNI') || str_contains($val, 'LULUS')) {
            return SantriStatus::Alumni->value;
        }

        if (
            str_contains($val, 'KELUAR') ||
            str_contains($val, 'MUTASI') ||
            str_contains($val, 'PINDAH') ||
            str_contains($val, 'BERHENTI') ||
            str_contains($val, 'NON')
        ) {
            return SantriStatus::Keluar->value;
        }

        return SantriStatus::Aktif->value;
    }

    /**
     * Normalize various gender formats into SantriGender enum value ('L' or 'P').
     */
    public function normalizeGender(?string $value): string
    {
        if ($value === null || trim($value) === '') {
            return SantriGender::L->value;
        }

        $val = strtoupper(trim($value));

        if (
            $val === 'P' ||
            $val === 'PR' ||
            $val === 'F' ||
            $val === 'FEMALE' ||
            str_contains($val, 'PUTRI') ||
            str_contains($val, 'PEREMPUAN') ||
            str_contains($val, 'WANITA')
        ) {
            return SantriGender::P->value;
        }

        return SantriGender::L->value;
    }

    /**
     * Normalize various date formats (YYYY-MM-DD, DD/MM/YYYY, DD-MM-YYYY, Excel serial).
     */
    public function normalizeDate(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $val = trim($value);

        if (is_numeric($val) && (int) $val > 1000 && (int) $val < 65000) {
            try {
                return Carbon::create(1899, 12, 30)->addDays((int) $val)->toDateString();
            } catch (\Throwable) {
                return null;
            }
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) {
            return $val;
        }

        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $val, $matches)) {
            $day = str_pad($matches[1], 2, '0', STR_PAD_LEFT);
            $month = str_pad($matches[2], 2, '0', STR_PAD_LEFT);
            $year = $matches[3];

            return "{$year}-{$month}-{$day}";
        }

        try {
            return Carbon::parse($val)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Generate standard downloadable CSV template with UTF-8 BOM and pre-filled sample rows.
     */
    public function generateTemplateContent(): string
    {
        $headers = [
            'nis',
            'no_rm',
            'nama_lengkap',
            'jenis_kelamin',
            'tanggal_lahir',
            'asrama',
            'kamar',
            'kelas',
            'wali_santri',
            'no_hp_wali',
            'alamat',
        ];

        $samples = [
            [
                '2026101',
                '',
                'Ahmad Fauzi Shiddiq',
                'L',
                '2009-04-12',
                'Al-Falah',
                'Kamar 03',
                'VII-A',
                'H. Mahmud Fauzi',
                '081234567890',
                'Jl. Raya Pesantren No. 12',
            ],
            [
                '2026102',
                '',
                'Nur Aisyah Wardani',
                'P',
                '2010-08-25',
                'Khadijah',
                'Kamar 07',
                'VIII-B',
                'Ahmad Subandi',
                '081234567891',
                'Dusun Karang Anyar RT 02 RW 01',
            ],
            [
                '2026103',
                '',
                'Muhammad Zainul Ikhsan',
                'L',
                '2008-11-05',
                'Al-Ghazali',
                'Kamar 05',
                'X-MIPA 1',
                'K.H. Ikhsan Kamil',
                '081234567892',
                'Jl. KH. Wahid Hasyim No. 45',
            ],
        ];

        $output = "\xEF\xBB\xBF";
        $handle = fopen('php://memory', 'r+');
        if ($handle === false) {
            return $output;
        }

        fputcsv($handle, $headers);
        foreach ($samples as $sample) {
            fputcsv($handle, $sample);
        }

        rewind($handle);
        $output .= stream_get_contents($handle);
        fclose($handle);

        return (string) $output;
    }

    /**
     * Rollback previously executed import batch using cache token.
     *
     * @return array{deleted: int, reverted: int}
     */
    public function rollback(string $token, ?int $userId = null): array
    {
        if (trim($token) === '') {
            throw new \InvalidArgumentException('Token pembatalan tidak boleh kosong.');
        }

        $cacheKey = "import_rollback_{$token}";
        $data = \Illuminate\Support\Facades\Cache::get($cacheKey);
        if (! $data || ($data['module'] ?? '') !== 'santri') {
            throw new \RuntimeException('Sesi pembatalan impor tidak ditemukan atau sudah kedaluwarsa.');
        }

        $deletedCount = 0;
        $revertedCount = 0;

        \Illuminate\Support\Facades\DB::transaction(function () use ($data, $userId, &$deletedCount, &$revertedCount): void {
            foreach ($data['created_ids'] as $id) {
                $created = Santri::withTrashed()->find($id);
                if ($created) {
                    $created->forceDelete();
                    $deletedCount++;
                }
            }

            foreach ($data['updated_backups'] as $backup) {
                $santri = Santri::find($backup['id']);
                if ($santri) {
                    $attributes = $backup['original'];
                    if ($userId) {
                        $attributes['updated_by'] = $userId;
                    }
                    $santri->update($attributes);
                    $revertedCount++;
                }
            }
        });

        \Illuminate\Support\Facades\Cache::forget($cacheKey);
        \Illuminate\Support\Facades\Cache::forget('santri_list_asrama');
        \Illuminate\Support\Facades\Cache::forget('santri_list_kamar');

        \App\Models\LogAktivitas::catat(
            'MASTER_DATA',
            "Pembatalan impor data santri: {$deletedCount} data baru dihapus, {$revertedCount} data dikembalikan ke kondisi semula",
            'SANTRI'
        );

        return [
            'deleted' => $deletedCount,
            'reverted' => $revertedCount,
        ];
    }
}
