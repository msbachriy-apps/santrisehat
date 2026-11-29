<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MasterStatus;
use App\Models\LogAktivitas;
use App\Models\MasterObat;
use App\Models\MasterPenyakit;
use App\Models\MasterTindakan;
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
                fputcsv($handle, ['kode_obat', 'nama_obat', 'kategori', 'satuan', 'stok_awal', 'harga_beli', 'harga_jual', 'stok_minimum']);
                fputcsv($handle, ['OBT-001', 'Paracetamol 500mg', 'Tablet', 'Strip', '100', '5000', '7000', '10']);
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
     * Parse uploaded CSV file into associative array rows.
     *
     * @return list<array<string, string>>
     * @throws ValidationException
     */
    protected function parseCsv(UploadedFile $file): array
    {
        $extension = strtolower((string) ($file->getClientOriginalExtension() ?: $file->extension()));
        if (! in_array($extension, ['csv', 'txt'], true)) {
            throw ValidationException::withMessages([
                'file' => 'Berkas harus berupa file berekstensi .csv atau .txt',
            ]);
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! file_exists($realPath)) {
            throw ValidationException::withMessages([
                'file' => 'Berkas gagal dibaca oleh server.',
            ]);
        }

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

        $header = null;
        $rows = [];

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

        fclose($handle);

        if (empty($rows)) {
            throw ValidationException::withMessages([
                'file' => 'Berkas tidak memuat baris data valid setelah baris header.',
            ]);
        }

        return $rows;
    }

    /**
     * Import Master Obat from CSV with Smart Matching (kode_obat OR nama_obat) and physical stock preservation.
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

                // Smart Matching: Match by kode_obat OR nama_obat
                /** @var MasterObat|null $existing */
                $existing = null;
                if ($kode !== '') {
                    $existing = MasterObat::query()->where('kode_obat', $kode)->first();
                }
                if (! $existing && $nama !== '') {
                    $existing = MasterObat::query()->whereRaw('LOWER(TRIM(nama_obat)) = ?', [strtolower($nama)])->first();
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

                    // Pertahankan stok fisik: tambahkan ke stok lama HANYA jika kolom stok_tambah tersedia dan bernilai angka
                    if (isset($row['stok_tambah']) && trim((string) $row['stok_tambah']) !== '' && is_numeric($row['stok_tambah'])) {
                        $tambah = (int) $row['stok_tambah'];
                        if ($tambah !== 0) {
                            $updateData['stok'] = (int) $existing->stok + $tambah;
                        }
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
                        $detailUpdate[] = [
                            'baris' => $lineNum,
                            'identitas' => $existing->nama_obat . ($existing->kode_obat ? " ({$existing->kode_obat})" : ''),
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
                }
            }
        });

        LogAktivitas::catat(
            'MASTER_DATA',
            "Impor data Master Obat via CSV: {$created} baru, {$updated} diperbarui.",
            'OBAT'
        );

        $rollbackToken = null;
        if ($created > 0 || $updated > 0) {
            $rollbackToken = \Illuminate\Support\Str::uuid()->toString();
            \Illuminate\Support\Facades\Cache::put("import_rollback_{$rollbackToken}", [
                'module' => 'obat',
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
