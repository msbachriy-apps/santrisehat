<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PendaftaranStatus;
use App\Models\Apotek;
use App\Models\ApotekDetail;
use App\Models\MasterObat;
use App\Models\MasterTindakan;
use App\Models\Pembayaran;
use App\Models\PembayaranDetail;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\RawatInap;
use App\Models\RawatInapObservasi;
use App\Models\Santri;
use App\Models\Surat;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClinicalService
{
    public function __construct(
        protected ?BillingService $billingService = null
    ) {
        $this->billingService = $billingService ?? app(BillingService::class);
    }
    /**
     * Save doctor / nurse examination results and update registration workflow.
     *
     * @param  array{
     *     id_pendaftaran: int,
     *     keluhan: string,
     *     keluhan_utama?: string|null,
     *     tekanan_darah?: string|null,
     *     nadi?: int|null,
     *     respirasi?: int|null,
     *     suhu?: float|null,
     *     id_penyakit?: int|null,
     *     diagnosa?: string|null,
     *     diagnosa_lain?: string|null,
     *     id_tindakan?: int|null,
     *     tindakan_lain?: string|null,
     *     jumlah_tindakan?: int,
     *     catatan?: string|null,
     *     keputusan_akhir?: string,
     *     resep_items?: array<int, array{id_obat: int, qty: int, aturan_pakai?: string|null, keterangan?: string|null}>
     * }  $data
     *
     * @throws ValidationException
     */
    public function simpanPemeriksaan(array $data, User|int $examiner): Pemeriksaan
    {
        $examinerId = $examiner instanceof User ? (int) $examiner->id_user : (int) $examiner;

        return DB::transaction(function () use ($data, $examinerId): Pemeriksaan {
            $idPendaftaran = (int) $data['id_pendaftaran'];

            /** @var Pendaftaran|null $pendaftaran */
            $pendaftaran = Pendaftaran::query()
                ->where('id_pendaftaran', $idPendaftaran)
                ->lockForUpdate()
                ->first();

            if (! $pendaftaran) {
                throw ValidationException::withMessages([
                    'id_pendaftaran' => 'Data pendaftaran tidak ditemukan.',
                ]);
            }

            /** @var Santri $santri */
            $santri = Santri::query()
                ->where('id_santri', $pendaftaran->id_santri)
                ->lockForUpdate()
                ->firstOrFail();

            // Lazy evaluate No. RM jika belum memiliki No. RM
            $this->ensureNoRM($santri);

            // Generate No. Pemeriksaan (PRX-YYYYMMDD-XXXX)
            $dateStr = Carbon::now('Asia/Jakarta')->format('Ymd');
            $nextPemeriksaanId = ((int) (Pemeriksaan::query()->max('id_pemeriksaan') ?? 0)) + 1;
            $noPemeriksaan = sprintf('PRX-%s-%04d', $dateStr, $nextPemeriksaanId);

            // Hitung subtotal tindakan
            $idTindakan = ! empty($data['id_tindakan']) ? (int) $data['id_tindakan'] : null;
            $jumlahTindakan = max(1, (int) ($data['jumlah_tindakan'] ?? 1));
            $tindakanLain = trim($data['tindakan_lain'] ?? '');
            $subtotalTindakan = 0.00;
            $tindakan = null;
            $harga = 0.00;

            if ($idTindakan !== null) {
                /** @var MasterTindakan|null $tindakan */
                $tindakan = MasterTindakan::query()
                    ->where('id_tindakan', $idTindakan)
                    ->where('status', 'AKTIF')
                    ->first();

                if (! $tindakan) {
                    throw ValidationException::withMessages([
                        'id_tindakan' => 'Tindakan medis yang dipilih tidak ditemukan atau tidak aktif.',
                    ]);
                }

                $harga = (float) $tindakan->harga;
                $jenisInput = strtolower((string) ($tindakan->jenis_input ?? 'normal'));

                if ($jenisInput === 'jumlah') {
                    $subtotalTindakan = $harga * $jumlahTindakan;
                } elseif ($jenisInput === 'lainnya') {
                    $jumlahTindakan = 1;
                    $subtotalTindakan = 0.00;
                } else {
                    $jumlahTindakan = 1;
                    $subtotalTindakan = $harga;
                }
            }

            // Format resep_items
            $resepItems = $data['resep_items'] ?? [];
            $resepLines = [];
            $structuredItems = [];

            if (! empty($resepItems)) {
                $obatIds = array_column($resepItems, 'id_obat');
                $obatMap = MasterObat::query()
                    ->whereIn('id_obat', $obatIds)
                    ->get()
                    ->keyBy('id_obat');

                foreach ($resepItems as $item) {
                    $idObat = (int) $item['id_obat'];
                    $qty = (int) $item['qty'];
                    $aturanPakai = trim((string) ($item['aturan_pakai'] ?? ''));
                    $keterangan = trim((string) ($item['keterangan'] ?? ''));

                    /** @var MasterObat|null $obat */
                    $obat = $obatMap->get($idObat);
                    $namaObat = $obat ? $obat->nama_obat : "Obat #{$idObat}";
                    $satuan = $obat ? $obat->satuan : 'item';

                    $line = "- {$namaObat} ({$qty} {$satuan})";
                    if ($aturanPakai !== '') {
                        $line .= " : {$aturanPakai}";
                    }
                    if ($keterangan !== '') {
                        $line .= " ({$keterangan})";
                    }

                    $resepLines[] = $line;
                    $structuredItems[] = [
                        'id_obat' => $idObat,
                        'nama_obat' => $namaObat,
                        'qty' => $qty,
                        'aturan_pakai' => $aturanPakai,
                        'keterangan' => $keterangan,
                    ];
                }
            }

            $resepObatText = implode("\n", $resepLines);
            if ($resepObatText === '' && ! empty($data['resep_obat'])) {
                $resepObatText = trim((string) $data['resep_obat']);
            }
            $hasResep = ! empty($structuredItems) || $resepObatText !== '';
            $statusObat = $hasResep ? 'BELUM_DISERAHKAN' : 'TANPA_OBAT';
            $keputusanAkhir = strtoupper(trim((string) ($data['keputusan_akhir'] ?? 'RAWAT_JALAN')));

            /** @var Pemeriksaan $pemeriksaan */
            $pemeriksaan = Pemeriksaan::query()->create([
                'no_pemeriksaan' => $noPemeriksaan,
                'id_pendaftaran' => $idPendaftaran,
                'id_santri' => $santri->id_santri,
                'id_penyakit' => ! empty($data['id_penyakit']) ? (int) $data['id_penyakit'] : null,
                'id_tindakan' => $idTindakan,
                'tindakan_lain' => $tindakanLain !== '' ? $tindakanLain : null,
                'jumlah_tindakan' => $jumlahTindakan,
                'subtotal_tindakan' => $subtotalTindakan,
                'id_petugas' => $examinerId,
                'diperiksa_oleh' => $examinerId,
                'created_by' => $examinerId,
                'tanggal_pemeriksaan' => Carbon::now('Asia/Jakarta'),
                'keluhan' => $data['keluhan'],
                'keluhan_utama' => $data['keluhan_utama'] ?? $data['keluhan'],
                'tekanan_darah' => $data['tekanan_darah'] ?? null,
                'nadi' => $data['nadi'] ?? null,
                'respirasi' => $data['respirasi'] ?? null,
                'suhu' => $data['suhu'] ?? null,
                'diagnosa' => $data['diagnosa'] ?? null,
                'diagnosa_lain' => $data['diagnosa_lain'] ?? null,
                'catatan' => $data['catatan'] ?? null,
                'resep_obat' => $resepObatText !== '' ? $resepObatText : null,
                'catatan_resep' => ! empty($structuredItems) ? json_encode($structuredItems, JSON_UNESCAPED_UNICODE) : ($resepObatText !== '' ? $resepObatText : null),
                'status_obat' => $statusObat,
                'keputusan_akhir' => $keputusanAkhir,
                'keputusan' => $keputusanAkhir,
                'status' => 'SELESAI',
            ]);

            // Update status pendaftaran menjadi SELESAI_PEMERIKSAAN
            $pendaftaran->update([
                'status' => PendaftaranStatus::SelesaiPemeriksaan->value,
                'updated_by' => $examinerId,
            ]);

            // Update record pembayaran awal & sinkronkan rincian pada tabel pembayaran_detail
            /** @var Pembayaran|null $pembayaran */
            $pembayaran = Pembayaran::query()
                ->where('id_pendaftaran', $idPendaftaran)
                ->first();

            if (! $pembayaran) {
                $pembayaran = Pembayaran::query()->create([
                    'no_pembayaran' => sprintf('PAY-%s-%04d', $dateStr, ((int) (Pembayaran::query()->max('id_pembayaran') ?? 0)) + 1),
                    'id_pendaftaran' => $idPendaftaran,
                    'id_pemeriksaan' => $pemeriksaan->id_pemeriksaan,
                    'biaya_pendaftaran' => 0.00,
                    'biaya_tindakan' => $subtotalTindakan,
                    'biaya_rawat_inap' => 0.00,
                    'biaya_surat' => 0.00,
                    'biaya_lain' => 0.00,
                    'diskon' => 0.00,
                    'grand_total' => $subtotalTindakan,
                    'total_bayar' => 0.00,
                    'status' => 'BELUM_LUNAS',
                    'created_by' => $examinerId,
                ]);
            } else {
                $pembayaran->update([
                    'id_pemeriksaan' => $pemeriksaan->id_pemeriksaan,
                    'updated_by' => $examinerId,
                ]);
            }

            // Otomatis terbitkan draft surat ke modul Surat jika keputusan PULANG atau RUJUK
            if (in_array($keputusanAkhir, ['PULANG', 'RUJUK'], true)) {
                $jenisSurat = $keputusanAkhir === 'RUJUK' ? 'RUJUK' : 'PULANG';
                $prefix = $jenisSurat === 'RUJUK' ? 'SRJ' : 'SKP';
                $nextSuratId = ((int) (Surat::query()->max('id_surat') ?? 0)) + 1;
                $noSurat = sprintf('%s-%s-%04d', $prefix, $dateStr, $nextSuratId);

                $diagnosaTeks = $data['diagnosa'] ?? ($data['diagnosa_lain'] ?? ($pemeriksaan->penyakit?->nama_penyakit ?? 'Gangguan Kesehatan'));
                $tujuan = ! empty($data['tujuan']) ? (string) $data['tujuan'] : ($jenisSurat === 'RUJUK' ? (! empty($data['tujuan_rujukan']) ? (string) $data['tujuan_rujukan'] : 'RSUD / Faskes Rujukan Lanjutan') : 'Kediaman / Rumah Santri');

                $lamaHari = max(1, (int) ($data['lama_hari'] ?? 3));
                $tglMulai = Carbon::now('Asia/Jakarta');
                $tglSelesai = Carbon::now('Asia/Jakarta')->addDays($lamaHari);

                /** @var Surat $surat */
                $surat = Surat::query()->create([
                    'no_surat' => $noSurat,
                    'asal_data' => 'PEMERIKSAAN',
                    'id_pemeriksaan' => $pemeriksaan->id_pemeriksaan,
                    'id_santri' => $santri->id_santri,
                    'jenis_surat' => $jenisSurat,
                    'tujuan_rujukan' => $jenisSurat === 'RUJUK' ? $tujuan : null,
                    'tujuan' => $tujuan,
                    'diagnosis' => $diagnosaTeks,
                    'diagnosa' => $diagnosaTeks,
                    'isi_surat' => $data['catatan'] ?? ($jenisSurat === 'RUJUK' ? 'Rujukan medis untuk pemeriksaan dan penanganan spesialistik lanjutan.' : 'Istirahat dan pemulihan kesehatan di rumah bersama keluarga/wali santri.'),
                    'nama_penanggung_jawab' => $santri->nama_ayah ?? ($santri->nama_ibu ?? 'Wali Santri'),
                    'no_wa' => $santri->no_hp_wali,
                    'tanggal_mulai' => $tglMulai->toDateString(),
                    'tanggal_selesai' => $tglSelesai->toDateString(),
                    'lama_hari' => $lamaHari,
                    'tanggal_surat' => Carbon::now('Asia/Jakarta'),
                    'dibuat_oleh' => $examinerId,
                    'status' => 'DRAFT',
                    'created_by' => $examinerId,
                ]);

                if ($pembayaran) {
                    $pembayaran->update(['id_surat' => $surat->id_surat]);
                }
            }

            // Otomatis buat data di tabel rawat_inap atau masukkan antrean admisi jika keputusan RAWAT_INAP
            if ($keputusanAkhir === 'RAWAT_INAP') {
                $rawKamar = trim((string) ($data['kamar_rawat'] ?? ($data['kamar'] ?? '')));
                $rawBed = trim((string) ($data['bed_rawat'] ?? ($data['tempat_tidur'] ?? '')));

                // Skenario 1: Dokter memilih antrean admisi bangsal (alokasi bed oleh perawat bangsal)
                if (strtoupper($rawKamar) === 'ANTREAN' || strtoupper($rawBed) === 'ANTREAN' || ($rawKamar === '' && $rawBed === '')) {
                    $pendaftaran->update([
                        'status' => PendaftaranStatus::MenungguRawatInap->value,
                        'tujuan' => 'RAWAT_INAP',
                        'jenis_pelayanan' => 'RAWAT_INAP',
                        'updated_by' => $examinerId,
                    ]);
                } else {
                    // Skenario 2: Alokasi kamar dan bed langsung oleh dokter dari Master Kamar
                    $cleanKamar = trim((string) preg_replace('/^(kamar|ruang|bangsal)\s+/i', '', strtolower($rawKamar)));
                    $masterKamar = null;
                    try {
                        if (\Illuminate\Support\Facades\Schema::hasTable('master_kamar')) {
                            $masterKamar = \App\Models\MasterKamar::query()
                                ->where('nama_kamar', $rawKamar)
                                ->orWhere('nama_kamar', 'like', "%{$cleanKamar}%")
                                ->first();
                        }
                    } catch (\Throwable) {
                        // fallback
                    }

                    $kamar = ! empty($rawKamar) ? $rawKamar : ($masterKamar ? $masterKamar->nama_kamar : 'Kamar Shofa');
                    $tempatTidur = ! empty($rawBed) ? $rawBed : 'Bed 1';

                    // Cek ketersediaan tempat tidur untuk mencegah double-booking
                    $isOccupied = RawatInap::query()
                        ->where('kamar', $kamar)
                        ->where('tempat_tidur', $tempatTidur)
                        ->where('status', 'DIRAWAT')
                        ->exists();

                    if ($isOccupied) {
                        // Coba alihkan ke bed kosong lain di kamar yang sama jika tersedia
                        $nextEmptyBed = null;
                        if ($masterKamar) {
                            $labels = $masterKamar->getBedLabels();
                            $occupiedBeds = RawatInap::query()
                                ->where('kamar', $kamar)
                                ->where('status', 'DIRAWAT')
                                ->pluck('tempat_tidur')
                                ->map(fn($b) => strtolower(trim((string) $b)))
                                ->toArray();
                            foreach ($labels as $lbl) {
                                if (! in_array(strtolower(trim($lbl)), $occupiedBeds, true)) {
                                    $nextEmptyBed = $lbl;
                                    break;
                                }
                            }
                        }

                        if ($nextEmptyBed !== null) {
                            $tempatTidur = $nextEmptyBed;
                        } else {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                'bed_rawat' => "Tempat tidur {$tempatTidur} di {$kamar} sedang terisi pasien lain. Seluruh tempat tidur di kamar ini telah penuh.",
                            ]);
                        }
                    }

                    $nextRiId = ((int) (RawatInap::query()->max('id_rawat_inap') ?? 0)) + 1;
                    $noRawatInap = sprintf('RI-%s-%04d', $dateStr, $nextRiId);

                    /** @var RawatInap $rawatInap */
                    $rawatInap = RawatInap::query()->create([
                        'no_rawat_inap' => $noRawatInap,
                        'id_pendaftaran' => $idPendaftaran,
                        'id_pemeriksaan' => $pemeriksaan->id_pemeriksaan,
                        'id_santri' => $santri->id_santri,
                        'asal' => 'PEMERIKSAAN',
                        'tanggal_masuk' => Carbon::now('Asia/Jakarta'),
                        'keluhan_masuk' => $data['keluhan'],
                        'diagnosa_awal' => $data['diagnosa'] ?? ($data['diagnosa_lain'] ?? null),
                        'catatan_resep' => $resepObatText !== '' ? $resepObatText : null,
                        'id_tindakan' => $idTindakan,
                        'tindakan_lain' => $tindakanLain !== '' ? $tindakanLain : null,
                        'jumlah_tindakan' => $jumlahTindakan,
                        'subtotal_tindakan' => 0.00, // Sudah dibebankan pada pemeriksaan poli
                        'kamar' => $kamar,
                        'tempat_tidur' => $tempatTidur,
                        'status' => 'DIRAWAT',
                        'penanggung_jawab' => $examinerId,
                        'created_by' => $examinerId,
                    ]);

                    RawatInapObservasi::query()->create([
                        'id_rawat_inap' => $rawatInap->id_rawat_inap,
                        'tanggal_observasi' => Carbon::now('Asia/Jakarta'),
                        'tekanan_darah' => $data['tekanan_darah'] ?? null,
                        'nadi' => $data['nadi'] ?? null,
                        'respirasi' => $data['respirasi'] ?? null,
                        'suhu' => $data['suhu'] ?? null,
                        'kondisi_pasien' => 'Penerimaan masuk rawat inap dari pemeriksaan dokter.',
                        'tindakan' => $tindakan !== null ? $tindakan->nama_tindakan : 'Pemeriksaan awal admisi rawat inap',
                        'id_tindakan' => $idTindakan,
                        'jumlah_tindakan' => $jumlahTindakan,
                        'subtotal_tindakan' => 0.00,
                        'catatan' => $data['catatan'] ?? null,
                        'catatan_resep' => $resepObatText !== '' ? $resepObatText : null,
                        'diperiksa_oleh' => $examinerId,
                        'created_at' => Carbon::now('Asia/Jakarta'),
                    ]);

                    if ($pembayaran) {
                        $pembayaran->update(['id_rawat_inap' => $rawatInap->id_rawat_inap]);
                    }

                    $pendaftaran->update([
                        'status' => PendaftaranStatus::Dirawat->value,
                        'tujuan' => 'RAWAT_INAP',
                        'jenis_pelayanan' => 'RAWAT_INAP',
                        'updated_by' => $examinerId,
                    ]);
                }
            }

            // Otomatis buat record draft antrean di tabel apotek jika terdapat resep obat
            if ($hasResep) {
                $nextApotekId = ((int) (Apotek::query()->max('id_apotek') ?? 0)) + 1;
                $noApotek = sprintf('APT-%s-%04d', $dateStr, $nextApotekId);

                /** @var Apotek $apotek */
                $apotek = Apotek::query()->create([
                    'no_apotek' => $noApotek,
                    'id_pembayaran' => $pembayaran->id_pembayaran,
                    'id_pemeriksaan' => $pemeriksaan->id_pemeriksaan,
                    'id_santri' => $santri->id_santri,
                    'tanggal_penyerahan' => Carbon::now('Asia/Jakarta'),
                    'catatan_resep' => $resepObatText,
                    'status' => 'MENUNGGU',
                    'diserahkan_oleh' => $examinerId,
                    'created_by' => $examinerId,
                ]);

                foreach ($structuredItems as $sItem) {
                    ApotekDetail::query()->create([
                        'id_apotek' => $apotek->id_apotek,
                        'id_obat' => $sItem['id_obat'],
                        'qty' => $sItem['qty'],
                        'aturan_pakai' => $sItem['aturan_pakai'] ?? null,
                        'keterangan' => $sItem['keterangan'] ?? 'Resep pemeriksaan',
                        'created_at' => Carbon::now('Asia/Jakarta'),
                    ]);
                }
            }

            // Sinkronkan seluruh rincian komponen tagihan & pembayaran_detail secara otomatis
            if ($pembayaran) {
                $this->billingService->syncBillingDetails($pembayaran);
            }

            return $pemeriksaan->load(['santri', 'pendaftaran', 'penyakit', 'tindakan', 'dokter']);
        }, 5);
    }

    /**
     * Update/correct medical examination data and recalculate pharmacy/billing.
     *
     * @param  array<string, mixed>  $data
     */
    public function updatePemeriksaan(Pemeriksaan $pemeriksaan, array $data, int $examinerId): Pemeriksaan
    {
        // 1. Cek status pembayaran kasir
        /** @var Pembayaran|null $pembayaran */
        $pembayaran = Pembayaran::query()
            ->where('id_pemeriksaan', $pemeriksaan->id_pemeriksaan)
            ->orWhere('id_pendaftaran', $pemeriksaan->id_pendaftaran)
            ->first();

        if ($pembayaran && $pembayaran->status === 'LUNAS') {
            throw ValidationException::withMessages([
                'pemeriksaan' => 'Data pemeriksaan tidak dapat dikoreksi karena transaksi kasir telah berstatus LUNAS.',
            ]);
        }

        // 2. Cek status penyerahan obat di apotek
        /** @var Apotek|null $apotek */
        $apotek = Apotek::query()
            ->where('id_pemeriksaan', $pemeriksaan->id_pemeriksaan)
            ->first();

        if ($pemeriksaan->status_obat === 'SUDAH_DISERAHKAN' || ($apotek && $apotek->status === 'SUDAH_DISERAHKAN')) {
            throw ValidationException::withMessages([
                'pemeriksaan' => 'Data pemeriksaan tidak dapat dikoreksi karena obat telah diserahkan oleh Apoteker.',
            ]);
        }

        return DB::transaction(function () use ($pemeriksaan, $data, $examinerId, $pembayaran, $apotek): Pemeriksaan {
            // Hitung subtotal tindakan
            $idTindakan = ! empty($data['id_tindakan']) ? (int) $data['id_tindakan'] : null;
            $jumlahTindakan = max(1, (int) ($data['jumlah_tindakan'] ?? 1));
            $tindakanLain = trim($data['tindakan_lain'] ?? '');
            $subtotalTindakan = 0.00;

            if ($idTindakan !== null) {
                /** @var MasterTindakan|null $tindakan */
                $tindakan = MasterTindakan::query()
                    ->where('id_tindakan', $idTindakan)
                    ->where('status', 'AKTIF')
                    ->first();

                if ($tindakan) {
                    $harga = (float) $tindakan->harga;
                    $jenisInput = strtolower((string) ($tindakan->jenis_input ?? 'normal'));

                    if ($jenisInput === 'jumlah') {
                        $subtotalTindakan = $harga * $jumlahTindakan;
                    } elseif ($jenisInput === 'lainnya') {
                        $jumlahTindakan = 1;
                        $subtotalTindakan = 0.00;
                    } else {
                        $jumlahTindakan = 1;
                        $subtotalTindakan = $harga;
                    }
                }
            }

            // Format resep_items
            $resepItems = $data['resep_items'] ?? [];
            $resepLines = [];
            $structuredItems = [];

            if (! empty($resepItems)) {
                $obatIds = array_column($resepItems, 'id_obat');
                $obatMap = MasterObat::query()
                    ->whereIn('id_obat', $obatIds)
                    ->get()
                    ->keyBy('id_obat');

                foreach ($resepItems as $item) {
                    $idObat = (int) $item['id_obat'];
                    $qty = (int) ($item['qty'] ?? 1);
                    $aturanPakai = trim((string) ($item['aturan_pakai'] ?? ''));
                    $keterangan = trim((string) ($item['keterangan'] ?? ''));

                    /** @var MasterObat|null $obat */
                    $obat = $obatMap->get($idObat);
                    $namaObat = $obat ? $obat->nama_obat : "Obat #{$idObat}";
                    $satuan = $obat ? $obat->satuan : 'item';

                    $line = "- {$namaObat} ({$qty} {$satuan})";
                    if ($aturanPakai !== '') {
                        $line .= " : {$aturanPakai}";
                    }
                    if ($keterangan !== '') {
                        $line .= " ({$keterangan})";
                    }

                    $resepLines[] = $line;
                    $structuredItems[] = [
                        'id_obat' => $idObat,
                        'nama_obat' => $namaObat,
                        'qty' => $qty,
                        'aturan_pakai' => $aturanPakai,
                        'keterangan' => $keterangan,
                    ];
                }
            }

            $resepObatText = implode("\n", $resepLines);
            if ($resepObatText === '' && ! empty($data['resep_obat'])) {
                $resepObatText = trim((string) $data['resep_obat']);
            }
            $hasResep = ! empty($structuredItems) || $resepObatText !== '';
            $statusObat = $hasResep ? 'BELUM_DISERAHKAN' : 'TANPA_OBAT';

            $diagnosa = $data['diagnosa'] ?? null;
            $diagnosaLain = $data['diagnosa_lain'] ?? null;

            // Update pemeriksaan
            $pemeriksaan->update([
                'id_penyakit' => ! empty($data['id_penyakit']) ? (int) $data['id_penyakit'] : null,
                'id_tindakan' => $idTindakan,
                'tindakan_lain' => $tindakanLain !== '' ? $tindakanLain : null,
                'jumlah_tindakan' => $jumlahTindakan,
                'subtotal_tindakan' => $subtotalTindakan,
                'keluhan' => $data['keluhan'] ?? $pemeriksaan->keluhan,
                'keluhan_utama' => $data['keluhan_utama'] ?? ($data['keluhan'] ?? $pemeriksaan->keluhan_utama),
                'tekanan_darah' => $data['tekanan_darah'] ?? null,
                'nadi' => $data['nadi'] ?? null,
                'respirasi' => $data['respirasi'] ?? null,
                'suhu' => $data['suhu'] ?? null,
                'diagnosa' => $diagnosa,
                'diagnosa_lain' => $diagnosaLain,
                'catatan' => $data['catatan'] ?? null,
                'resep_obat' => $resepObatText !== '' ? $resepObatText : null,
                'catatan_resep' => ! empty($structuredItems) ? json_encode($structuredItems, JSON_UNESCAPED_UNICODE) : ($resepObatText !== '' ? $resepObatText : null),
                'status_obat' => $statusObat,
                'updated_by' => $examinerId,
            ]);

            // Sinkronkan antrean / detail resep apotek
            if ($apotek) {
                if ($hasResep) {
                    $apotek->update([
                        'catatan_resep' => $resepObatText,
                        'status' => 'MENUNGGU',
                        'updated_by' => $examinerId,
                    ]);
                    $apotek->details()->delete();
                    foreach ($structuredItems as $sItem) {
                        ApotekDetail::query()->create([
                            'id_apotek' => $apotek->id_apotek,
                            'id_obat' => $sItem['id_obat'],
                            'qty' => $sItem['qty'],
                            'aturan_pakai' => $sItem['aturan_pakai'] ?? null,
                            'keterangan' => $sItem['keterangan'] ?? 'Resep pemeriksaan koreksi',
                            'created_at' => Carbon::now('Asia/Jakarta'),
                        ]);
                    }
                } else {
                    $apotek->details()->delete();
                    $apotek->delete();
                }
            } elseif ($hasResep) {
                $dateStr = Carbon::now('Asia/Jakarta')->format('Ymd');
                $nextApotekId = ((int) (Apotek::query()->max('id_apotek') ?? 0)) + 1;
                $noApotek = sprintf('APT-%s-%04d', $dateStr, $nextApotekId);

                $newApotek = Apotek::query()->create([
                    'no_apotek' => $noApotek,
                    'id_pembayaran' => $pembayaran?->id_pembayaran,
                    'id_pemeriksaan' => $pemeriksaan->id_pemeriksaan,
                    'id_santri' => $pemeriksaan->id_santri,
                    'tanggal_penyerahan' => Carbon::now('Asia/Jakarta'),
                    'catatan_resep' => $resepObatText,
                    'status' => 'MENUNGGU',
                    'diserahkan_oleh' => $examinerId,
                    'created_by' => $examinerId,
                ]);

                foreach ($structuredItems as $sItem) {
                    ApotekDetail::query()->create([
                        'id_apotek' => $newApotek->id_apotek,
                        'id_obat' => $sItem['id_obat'],
                        'qty' => $sItem['qty'],
                        'aturan_pakai' => $sItem['aturan_pakai'] ?? null,
                        'keterangan' => $sItem['keterangan'] ?? 'Resep pemeriksaan koreksi',
                        'created_at' => Carbon::now('Asia/Jakarta'),
                    ]);
                }
            }

            // Update surat draft jika ada
            /** @var Surat|null $draftSurat */
            $draftSurat = Surat::query()
                ->where('id_pemeriksaan', $pemeriksaan->id_pemeriksaan)
                ->where('status', 'DRAFT')
                ->first();

            if ($draftSurat) {
                $diagnosaTeks = $diagnosa ?? ($diagnosaLain ?? ($pemeriksaan->penyakit?->nama_penyakit ?? 'Gangguan Kesehatan'));
                $draftSurat->update([
                    'diagnosa' => $diagnosaTeks,
                ]);
            }

            // Sinkronkan rincian tagihan kasir
            if ($pembayaran) {
                $pembayaran->update([
                    'biaya_tindakan' => $subtotalTindakan,
                    'updated_by' => $examinerId,
                ]);
                $this->billingService->syncBillingDetails($pembayaran);
            }

            return $pemeriksaan->fresh(['santri', 'pendaftaran', 'penyakit', 'tindakan', 'dokter', 'apoteks.details.obat']);
        }, 5);
    }


    /**
     * Ensures santri has a Medical Record Number (No. RM), lazily generating one if missing.
     */
    public function ensureNoRM(Santri $santri): string
    {
        if (! empty($santri->no_rm)) {
            return (string) $santri->no_rm;
        }

        $noRM = Santri::generateUniqueNoRm();
        $santri->update(['no_rm' => $noRM]);

        return $noRM;
    }

    /**
     * Get comprehensive electronic medical record (EMR) for a santri.
     *
     * @return array{
     *     santri: Santri,
     *     pemeriksaan_list: Collection<int, Pemeriksaan>,
     *     total_kunjungan: int
     * }
     */
    public function getRiwayatRekamMedis(string $idSantri): array
    {
        /** @var Santri $santri */
        $santri = Santri::query()
            ->where('id_santri', $idSantri)
            ->firstOrFail();

        /** @var Collection<int, Pemeriksaan> $pemeriksaanList */
        $pemeriksaanList = Pemeriksaan::query()
            ->where('id_santri', $idSantri)
            ->with(['penyakit', 'tindakan', 'dokter', 'pendaftaran'])
            ->orderBy('tanggal_pemeriksaan', 'desc')
            ->get();

        return [
            'santri' => $santri,
            'pemeriksaan_list' => $pemeriksaanList,
            'total_kunjungan' => $pemeriksaanList->count(),
        ];
    }
}
