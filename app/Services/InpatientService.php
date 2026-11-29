<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PendaftaranStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\Apotek;
use App\Models\ApotekDetail;
use App\Models\MasterObat;
use App\Models\MasterTindakan;
use App\Models\Pembayaran;
use App\Models\PembayaranDetail;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\RawatInap;
use App\Models\RawatInapObservasi;
use App\Models\StokKeluar;
use App\Models\Surat;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InpatientService
{
    /**
     * Pre-configured bed layout in Poskestren Darul Ulum Banyuanyar.
     *
     * @var array<string, list<string>>
     */
    public const DEFAULT_BED_LAYOUT = [
        'Kamar Shofa' => ['Bed 1', 'Bed 2', 'Bed 3'],
        'Kamar Marwah' => ['Bed 1', 'Bed 2', 'Bed 3'],
        'Kamar Arafah' => ['Bed 1', 'Bed 2'],
    ];

    public function __construct(
        protected ClinicalService $clinicalService,
        protected BillingService $billingService
    ) {}

    /**
     * Get real-time bed monitoring and active admitted patients.
     *
     * @return array{
     *     active_patients: Collection<int, RawatInap>,
     *     bed_layout: array<string, list<array{kamar: string, tempat_tidur: string, status: string, pasien: RawatInap|null}>>,
     *     summary: array{total_kamar_aktif: int, total_bed: int, terisi: int, tersedia: int}
     * }
     */
    public function getMonitoringKamar(): array
    {
        /** @var Collection<int, RawatInap> $activePatients */
        $activePatients = RawatInap::query()
            ->where('status', 'DIRAWAT')
            ->with(['santri', 'pendaftaran', 'tindakan', 'penanggungJawab', 'observasis.petugas'])
            ->orderBy('tanggal_masuk', 'asc')
            ->get();

        // Normalizer functions for resilient matching between rooms & beds
        $normalizeRoom = static function (?string $name): string {
            $clean = strtolower(trim((string) $name));
            return trim((string) preg_replace('/^(kamar|ruang|bangsal)\s+/i', '', $clean));
        };

        $normalizeBed = static function (?string $b): string {
            $clean = strtolower(trim((string) $b));
            if (preg_match('/(\d+)$/', $clean, $m)) {
                return (string) (int) $m[1];
            }
            return trim((string) preg_replace('/^(bed|tt|tempat\s+tidur)\s+/i', '', $clean));
        };

        $occupiedMap = [];
        $normOccupiedMap = [];
        foreach ($activePatients as $ri) {
            $key = "{$ri->kamar}|{$ri->tempat_tidur}";
            $occupiedMap[$key] = $ri;

            $normKey = $normalizeRoom($ri->kamar) . '|' . $normalizeBed($ri->tempat_tidur);
            $normOccupiedMap[$normKey] = $ri;
        }

        // Dynamically load rooms from MasterKamar if table exists
        $roomsConfig = [];
        $roomsObjMap = [];
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('master_kamar')) {
                $dbRooms = \App\Models\MasterKamar::query()
                    ->orderBy('id_kamar', 'asc')
                    ->get();

                foreach ($dbRooms as $km) {
                    $roomsConfig[$km->nama_kamar] = $km->getBedLabels();
                    $roomsObjMap[$km->nama_kamar] = $km;
                }
            }
        } catch (\Throwable) {
            // fallback if table uninitialized
        }

        if (empty($roomsConfig)) {
            $roomsConfig = self::DEFAULT_BED_LAYOUT;
        }

        // Ensure active patients in custom/historical rooms are not lost from the visual layout
        foreach ($activePatients as $ri) {
            $matchedRoom = null;
            $riNorm = $normalizeRoom($ri->kamar);
            foreach (array_keys($roomsConfig) as $cfgKamar) {
                if ($cfgKamar === $ri->kamar || $normalizeRoom($cfgKamar) === $riNorm) {
                    $matchedRoom = $cfgKamar;
                    break;
                }
            }
            if ($matchedRoom === null && ! empty($ri->kamar)) {
                $roomsConfig[$ri->kamar] = [$ri->tempat_tidur];
            }
        }

        $totalBed = 0;
        $terisi = 0;
        $tersedia = 0;
        $perbaikan = 0;
        $bedLayout = [];

        foreach ($roomsConfig as $kamar => $beds) {
            $bedLayout[$kamar] = [];
            $kamarModel = $roomsObjMap[$kamar] ?? null;
            if (! $kamarModel) {
                $kamarNorm = $normalizeRoom($kamar);
                foreach ($roomsObjMap as $rName => $rObj) {
                    if ($normalizeRoom($rName) === $kamarNorm) {
                        $kamarModel = $rObj;
                        break;
                    }
                }
            }

            $isRoomNonaktif = $kamarModel && in_array(strtoupper((string) $kamarModel->status), ['NONAKTIF', 'PERBAIKAN'], true);

            foreach ($beds as $bed) {
                $totalBed++;
                $key = "{$kamar}|{$bed}";
                $normKey = $normalizeRoom($kamar) . '|' . $normalizeBed($bed);

                $patient = $occupiedMap[$key] ?? ($normOccupiedMap[$normKey] ?? null);
                $isOccupied = $patient !== null;

                if ($isOccupied) {
                    $terisi++;
                    $bedStatus = 'TERISI';
                } elseif ($isRoomNonaktif) {
                    $perbaikan++;
                    $bedStatus = 'PERBAIKAN';
                } else {
                    $tersedia++;
                    $bedStatus = 'TERSEDIA';
                }

                $bedLayout[$kamar][] = [
                    'id_kamar' => $kamarModel?->id_kamar,
                    'kamar' => $kamar,
                    'tempat_tidur' => $bed,
                    'status' => $bedStatus,
                    'kategori' => $kamarModel?->kategori ?? 'Putra',
                    'pasien' => $patient,
                ];
            }
        }

        return [
            'active_patients' => $activePatients,
            'bed_layout' => $bedLayout,
            'summary' => [
                'total_kamar_aktif' => count(array_filter(array_keys($roomsConfig), fn(string $k) => !isset($roomsObjMap[$k]) || !in_array(strtoupper((string) $roomsObjMap[$k]->status), ['NONAKTIF', 'PERBAIKAN'], true))),
                'total_bed' => $totalBed,
                'terisi' => $terisi,
                'tersedia' => $tersedia,
                'perbaikan' => $perbaikan,
            ],
        ];
    }

    /**
     * Admit a patient into inpatient care with pessimistic locking against double-booking.
     *
     * @param  array{
     *     id_pendaftaran: int,
     *     kamar: string,
     *     tempat_tidur: string,
     *     keluhan_masuk?: string|null,
     *     diagnosa_awal?: string|null,
     *     id_tindakan?: int|null,
     *     jumlah_tindakan?: int|null,
     *     tindakan_lain?: string|null,
     *     catatan_resep?: string|null
     * }  $data
     *
     * @throws ValidationException
     */
    public function admisiSantri(array $data, User|int $examiner): RawatInap
    {
        $examinerId = $examiner instanceof User ? (int) $examiner->id_user : (int) $examiner;

        return DB::transaction(function () use ($data, $examinerId): RawatInap {
            $idPendaftaran = (int) $data['id_pendaftaran'];
            $kamar = trim($data['kamar']);
            $tempatTidur = trim($data['tempat_tidur']);

            /** @var Pendaftaran|null $pendaftaran */
            $pendaftaran = Pendaftaran::query()
                ->where('id_pendaftaran', $idPendaftaran)
                ->lockForUpdate()
                ->first();

            if (! $pendaftaran) {
                throw ValidationException::withMessages([
                    'id_pendaftaran' => 'Data pendaftaran santri tidak ditemukan.',
                ]);
            }

            // 1. Validasi ketersediaan bed via pessimistic locking
            $isOccupied = RawatInap::query()
                ->where('kamar', $kamar)
                ->where('tempat_tidur', $tempatTidur)
                ->where('status', 'DIRAWAT')
                ->lockForUpdate()
                ->exists();

            if ($isOccupied) {
                throw ValidationException::withMessages([
                    'tempat_tidur' => "Tempat tidur {$tempatTidur} di {$kamar} sedang terisi pasien lain.",
                ]);
            }

            // 2. Validasi santri belum sedang dirawat aktif di bed manapun
            $isSantriDirawat = RawatInap::query()
                ->where('id_santri', $pendaftaran->id_santri)
                ->where('status', 'DIRAWAT')
                ->lockForUpdate()
                ->exists();

            if ($isSantriDirawat) {
                throw ValidationException::withMessages([
                    'id_santri' => 'Santri ini sudah terdaftar sedang dirawat inap aktif.',
                ]);
            }

            // 2b. Validasi batas harian: maksimal 1 kali rawat inap per hari
            $sudahRawatHariIni = RawatInap::query()
                ->where('id_santri', $pendaftaran->id_santri)
                ->whereDate('tanggal_masuk', Carbon::now('Asia/Jakarta')->toDateString())
                ->lockForUpdate()
                ->exists();

            if ($sudahRawatHariIni) {
                throw ValidationException::withMessages([
                    'id_santri' => 'Santri ini sudah memiliki riwayat rawat inap hari ini. Batas maksimal 1 kali rawat inap per hari.',
                ]);
            }

            // 3. Generate No. Rawat Inap unik (RI-YYYYMMDD-XXXX)
            $dateStr = Carbon::now('Asia/Jakarta')->format('Ymd');
            $nextRiId = ((int) (RawatInap::query()->max('id_rawat_inap') ?? 0)) + 1;
            $noRawatInap = sprintf('RI-%s-%04d', $dateStr, $nextRiId);

            // 4. Hitung tindakan admisi awal jika ada
            $idTindakan = ! empty($data['id_tindakan']) ? (int) $data['id_tindakan'] : null;
            $jumlahTindakan = max(1, (int) ($data['jumlah_tindakan'] ?? 1));
            $tindakanLain = trim((string) ($data['tindakan_lain'] ?? ''));
            $subtotalTindakan = 0.00;

            if ($idTindakan !== null) {
                /** @var MasterTindakan|null $tindakan */
                $tindakan = MasterTindakan::query()
                    ->where('id_tindakan', $idTindakan)
                    ->where('status', 'AKTIF')
                    ->first();

                if (! $tindakan) {
                    throw ValidationException::withMessages([
                        'id_tindakan' => 'Tindakan medis admisi rawat inap tidak ditemukan atau tidak aktif.',
                    ]);
                }

                $subtotalTindakan = (float) $tindakan->harga * $jumlahTindakan;
            }

            $pemeriksaan = $pendaftaran->pemeriksaan;
            $asal = $pemeriksaan ? 'PEMERIKSAAN' : 'PENDAFTARAN';
            $firstExaminerId = (int) ($pemeriksaan?->diperiksa_oleh ?: $examinerId);

            /** @var RawatInap $rawatInap */
            $rawatInap = RawatInap::query()->create([
                'no_rawat_inap' => $noRawatInap,
                'id_pendaftaran' => $idPendaftaran,
                'id_pemeriksaan' => $pemeriksaan?->id_pemeriksaan,
                'id_santri' => $pendaftaran->id_santri,
                'asal' => $asal,
                'tanggal_masuk' => Carbon::now('Asia/Jakarta'),
                'keluhan_masuk' => $data['keluhan_masuk'] ?? ($pemeriksaan ? $pemeriksaan->keluhan : $pendaftaran->keluhan_awal),
                'diagnosa_awal' => $data['diagnosa_awal'] ?? ($pemeriksaan ? $pemeriksaan->diagnosa : null),
                'catatan_resep' => $data['catatan_resep'] ?? ($pemeriksaan ? $pemeriksaan->catatan_resep : null),
                'id_tindakan' => $idTindakan,
                'tindakan_lain' => $tindakanLain !== '' ? $tindakanLain : null,
                'jumlah_tindakan' => $jumlahTindakan,
                'subtotal_tindakan' => $subtotalTindakan,
                'kamar' => $kamar,
                'tempat_tidur' => $tempatTidur,
                'status' => 'DIRAWAT',
                'penanggung_jawab' => $firstExaminerId,
                'created_by' => $examinerId,
            ]);

            // Update status pendaftaran menjadi DIRAWAT
            $pendaftaran->update([
                'status' => PendaftaranStatus::Dirawat->value,
                'updated_by' => $examinerId,
            ]);

            // Hubungkan id_rawat_inap ke record pembayaran
            /** @var Pembayaran|null $pembayaran */
            $pembayaran = $pendaftaran->pembayarans()->first();
            if ($pembayaran) {
                $pembayaran->update([
                    'id_rawat_inap' => $rawatInap->id_rawat_inap,
                    'updated_by' => $examinerId,
                ]);
            }

            // Jika berasal dari pemeriksaan dokter, otomatis catat hasil pemeriksaan sebagai observasi pertama
            $now = Carbon::now('Asia/Jakarta');
            if ($pemeriksaan) {
                RawatInapObservasi::query()->create([
                    'id_rawat_inap' => $rawatInap->id_rawat_inap,
                    'tanggal_observasi' => $now,
                    'tekanan_darah' => $pemeriksaan->tekanan_darah,
                    'nadi' => $pemeriksaan->nadi,
                    'respirasi' => $pemeriksaan->respirasi,
                    'suhu' => $pemeriksaan->suhu,
                    'kondisi_pasien' => 'Penerimaan masuk rawat inap dari pemeriksaan dokter.',
                    'tindakan' => $pemeriksaan->tindakan?->nama_tindakan ?? ($pemeriksaan->tindakan_lain ?: 'Pemeriksaan awal admisi rawat inap'),
                    'id_tindakan' => $pemeriksaan->id_tindakan,
                    'jumlah_tindakan' => max(1, (int) ($pemeriksaan->jumlah_tindakan ?? 1)),
                    'subtotal_tindakan' => 0.00,
                    'catatan' => $pemeriksaan->catatan_dokter ?? null,
                    'catatan_resep' => $pemeriksaan->resep_obat ?? null,
                    'diperiksa_oleh' => $firstExaminerId,
                    'created_at' => $now,
                ]);
            }

            // Jika admisi menyertakan catatan resep/permintaan obat baru (bukan duplikat dari pemeriksaan), buat antrean Apotek MENUNGGU
            $admisiResepText = trim((string) ($data['catatan_resep'] ?? ''));
            $admisiResepItems = $data['resep_items'] ?? [];
            if ($admisiResepText !== '' || ! empty($admisiResepItems)) {
                if (! $pembayaran) {
                    $pembayaran = Pembayaran::query()->create([
                        'no_pembayaran' => sprintf('PAY-%s-%04d', $now->format('Ymd'), ((int) (Pembayaran::query()->max('id_pembayaran') ?? 0)) + 1),
                        'id_pendaftaran' => $rawatInap->id_pendaftaran,
                        'id_rawat_inap' => $rawatInap->id_rawat_inap,
                        'id_pemeriksaan' => $rawatInap->id_pemeriksaan,
                        'status' => 'BELUM_LUNAS',
                        'created_by' => $examinerId,
                    ]);
                }

                $nextApotekId = ((int) (Apotek::query()->max('id_apotek') ?? 0)) + 1;
                $apotek = Apotek::query()->create([
                    'no_apotek' => sprintf('APT-%s-%04d', $now->format('Ymd'), $nextApotekId),
                    'id_pembayaran' => $pembayaran->id_pembayaran,
                    'id_pemeriksaan' => $rawatInap->id_pemeriksaan,
                    'id_rawat_inap' => $rawatInap->id_rawat_inap,
                    'id_santri' => $rawatInap->id_santri,
                    'tanggal_penyerahan' => $now,
                    'catatan_resep' => $admisiResepText !== '' ? $admisiResepText : 'Order Obat/Alkes Admisi Rawat Inap',
                    'status' => 'MENUNGGU',
                    'diserahkan_oleh' => $examinerId,
                    'created_by' => $examinerId,
                ]);

                foreach ($admisiResepItems as $item) {
                    if (! empty($item['id_obat'])) {
                        ApotekDetail::query()->create([
                            'id_apotek' => $apotek->id_apotek,
                            'id_obat' => (int) $item['id_obat'],
                            'qty' => max(1, (int) ($item['qty'] ?? 1)),
                            'aturan_pakai' => $item['aturan_pakai'] ?? null,
                            'keterangan' => $item['keterangan'] ?? 'Order admisi rawat inap',
                            'created_at' => $now,
                        ]);
                    }
                }
            }

            return $rawatInap->load(['santri', 'pendaftaran', 'tindakan', 'penanggungJawab']);
        }, 5);
    }

    /**
     * Record daily clinical visit / SOAP note during patient hospitalization.
     *
     * @param  array{
     *     kondisi_pasien: string,
     *     tekanan_darah?: string|null,
     *     nadi?: int|null,
     *     respirasi?: int|null,
     *     suhu?: float|null,
     *     id_tindakan?: int|null,
     *     jumlah_tindakan?: int|null,
     *     tindakan_lain?: string|null,
     *     tindakan?: string|null,
     *     catatan?: string|null,
     *     catatan_resep?: string|null
     * }  $data
     *
     * @throws ValidationException
     */
    public function catatVisitHarian(int $idRawatInap, array $data, User|int $examiner): RawatInapObservasi
    {
        $examinerId = $examiner instanceof User ? (int) $examiner->id_user : (int) $examiner;

        return DB::transaction(function () use ($idRawatInap, $data, $examinerId): RawatInapObservasi {
            /** @var RawatInap|null $rawatInap */
            $rawatInap = RawatInap::query()
                ->where('id_rawat_inap', $idRawatInap)
                ->lockForUpdate()
                ->first();

            if (! $rawatInap || $rawatInap->status !== 'DIRAWAT') {
                throw ValidationException::withMessages([
                    'id_rawat_inap' => 'Data rawat inap tidak ditemukan atau pasien sudah selesai dirawat.',
                ]);
            }

            // Hitung tindakan observasi jika ada
            $idTindakan = ! empty($data['id_tindakan']) ? (int) $data['id_tindakan'] : null;
            $jumlahTindakan = max(1, (int) ($data['jumlah_tindakan'] ?? 1));
            $tindakanLain = trim((string) ($data['tindakan_lain'] ?? ''));
            $subtotalTindakan = 0.00;

            if ($idTindakan !== null) {
                /** @var MasterTindakan|null $tindakan */
                $tindakan = MasterTindakan::query()
                    ->where('id_tindakan', $idTindakan)
                    ->where('status', 'AKTIF')
                    ->first();

                if (! $tindakan) {
                    throw ValidationException::withMessages([
                        'id_tindakan' => 'Tindakan medis observasi rawat inap tidak ditemukan atau tidak aktif.',
                    ]);
                }

                $subtotalTindakan = (float) $tindakan->harga * $jumlahTindakan;
            }

            $now = Carbon::now('Asia/Jakarta');

            /** @var RawatInapObservasi $observasi */
            $observasi = RawatInapObservasi::query()->create([
                'id_rawat_inap' => $rawatInap->id_rawat_inap,
                'tanggal_observasi' => $now,
                'tekanan_darah' => $data['tekanan_darah'] ?? null,
                'nadi' => $data['nadi'] ?? null,
                'respirasi' => $data['respirasi'] ?? null,
                'suhu' => $data['suhu'] ?? null,
                'kondisi_pasien' => $data['kondisi_pasien'],
                'tindakan' => $data['tindakan'] ?? null,
                'id_tindakan' => $idTindakan,
                'tindakan_lain' => $tindakanLain !== '' ? $tindakanLain : null,
                'jumlah_tindakan' => $jumlahTindakan,
                'subtotal_tindakan' => $subtotalTindakan,
                'catatan' => $data['catatan'] ?? null,
                'catatan_resep' => $data['catatan_resep'] ?? null,
                'diperiksa_oleh' => $examinerId,
                'created_at' => $now,
            ]);

            /** @var Pembayaran|null $pembayaran */
            $pembayaran = Pembayaran::query()->where('id_pendaftaran', $rawatInap->id_pendaftaran)->first();
            if (! $pembayaran) {
                $pembayaran = Pembayaran::query()->create([
                    'no_pembayaran' => sprintf('PAY-%s-%04d', $now->format('Ymd'), ((int) (Pembayaran::query()->max('id_pembayaran') ?? 0)) + 1),
                    'id_pendaftaran' => $rawatInap->id_pendaftaran,
                    'id_rawat_inap' => $rawatInap->id_rawat_inap,
                    'id_pemeriksaan' => $rawatInap->id_pemeriksaan,
                    'status' => 'BELUM_LUNAS',
                    'created_by' => $examinerId,
                ]);
            }

            // Integrasi Resep / Terapi Infus Harian ke Apotek & Kartu Stok
            $resepItems = $data['resep_items'] ?? [];
            $catatanResep = trim((string) ($data['catatan_resep'] ?? ''));
            $dispenseLangsung = ! empty($data['dispense_langsung']);

            // Format ringkasan tekstual dari item obat/cairan yang dipilih
            $resepLines = [];
            if (! empty($resepItems)) {
                $obatIds = array_column($resepItems, 'id_obat');
                $obatMap = MasterObat::query()->whereIn('id_obat', $obatIds)->get()->keyBy('id_obat');
                foreach ($resepItems as $it) {
                    $idOb = (int) ($it['id_obat'] ?? 0);
                    $ob = $obatMap->get($idOb);
                    $nm = $ob ? $ob->nama_obat : "Obat #{$idOb}";
                    $sat = $ob ? $ob->satuan : 'item';
                    $line = "- {$nm} ({$it['qty']} {$sat})";
                    if (! empty($it['aturan_pakai'])) {
                        $line .= " : {$it['aturan_pakai']}";
                    }
                    $resepLines[] = $line;
                }
            }
            $generatedTeks = implode("\n", $resepLines);
            $finalCatatan = $catatanResep !== ''
                ? ($generatedTeks !== '' ? $generatedTeks . "\nCatatan: " . $catatanResep : $catatanResep)
                : ($generatedTeks !== '' ? $generatedTeks : 'Order Obat/Alkes Bangsal: Terapi Visit Rawat Inap');

            if (! empty($resepItems) || $catatanResep !== '') {
                // Perbarui catatan resep di record observasi dengan rincian item
                $observasi->update(['catatan_resep' => $finalCatatan]);

                $dateStr = $now->format('Ymd');
                $nextApotekId = ((int) (Apotek::query()->max('id_apotek') ?? 0)) + 1;
                $noApotek = sprintf('APT-%s-%04d', $dateStr, $nextApotekId);
                $statusApotek = $dispenseLangsung ? 'SELESAI' : 'MENUNGGU';

                /** @var Apotek $apotek */
                $apotek = Apotek::query()->create([
                    'no_apotek' => $noApotek,
                    'id_pembayaran' => $pembayaran->id_pembayaran,
                    'id_pemeriksaan' => $rawatInap->id_pemeriksaan,
                    'id_rawat_inap' => $rawatInap->id_rawat_inap,
                    'id_santri' => $rawatInap->id_santri,
                    'tanggal_penyerahan' => $now,
                    'catatan_resep' => $finalCatatan,
                    'status' => $statusApotek,
                    'diserahkan_oleh' => $examinerId,
                    'created_by' => $examinerId,
                ]);

                $santriNama = $rawatInap->santri?->nama ?? 'Santri';
                $santriNoRm = $rawatInap->santri?->no_rm ?? '-';
                $keteranganMutasi = "Pemakaian Bangsal - Pasien: {$santriNama} (RM: {$santriNoRm})";

                if (! empty($resepItems)) {
                    foreach ($resepItems as $item) {
                        $idObat = (int) $item['id_obat'];
                        $qty = max(1, (int) ($item['qty'] ?? 1));

                        /** @var MasterObat|null $obat */
                        $obat = MasterObat::query()
                            ->where('id_obat', $idObat)
                            ->lockForUpdate()
                            ->first();

                        if ($obat) {
                            if ($dispenseLangsung) {
                                if ($obat->stok < $qty) {
                                    throw new InsufficientStockException($obat->nama_obat, $obat->stok, $qty);
                                }
                                $obat->decrement('stok', $qty);
                            }

                            $detail = ApotekDetail::query()->create([
                                'id_apotek' => $apotek->id_apotek,
                                'id_obat' => $idObat,
                                'qty' => $qty,
                                'aturan_pakai' => $item['aturan_pakai'] ?? null,
                                'keterangan' => $item['keterangan'] ?? 'Terapi visit rawat inap',
                                'created_at' => $now,
                            ]);

                            if ($dispenseLangsung) {
                                StokKeluar::query()->create([
                                    'id_apotek_detail' => $detail->id_detail,
                                    'id_obat' => $idObat,
                                    'tanggal_keluar' => $now,
                                    'jumlah' => $qty,
                                    'keterangan' => $keteranganMutasi,
                                    'petugas' => $examinerId,
                                    'created_at' => $now,
                                ]);
                            }
                        }
                    }
                }
            }

            // Sinkronkan rincian biaya tindakan visit ke kasir
            if ($pembayaran) {
                $this->billingService->syncBillingDetails($pembayaran);
            }

            return $observasi->load(['tindakan', 'petugas']);
        }, 5);
    }

    /**
     * Discharge / Checkout patient from inpatient care, recalculate room fee, and release bed.
     *
     * @param  array{
     *     hasil_akhir: string,
     *     catatan_keluar?: string|null,
     *     catatan_resep?: string|null
     * }  $data
     * @return array{
     *     rawat_inap: RawatInap,
     *     durasi_hari: int,
     *     biaya_kamar: float,
     *     pembayaran: Pembayaran|null,
     *     surat: Surat|null
     * }
     *
     * @throws ValidationException
     */
    public function checkoutSantri(int $idRawatInap, array $data, User|int $examiner): array
    {
        $examinerId = $examiner instanceof User ? (int) $examiner->id_user : (int) $examiner;

        return DB::transaction(function () use ($idRawatInap, $data, $examinerId): array {
            /** @var RawatInap|null $rawatInap */
            $rawatInap = RawatInap::query()
                ->where('id_rawat_inap', $idRawatInap)
                ->lockForUpdate()
                ->first();

            if (! $rawatInap || $rawatInap->status !== 'DIRAWAT') {
                throw ValidationException::withMessages([
                    'id_rawat_inap' => 'Data rawat inap tidak ditemukan atau sudah selesai dicheckout.',
                ]);
            }

            $pendingApotekCount = Apotek::query()
                ->where('id_rawat_inap', $rawatInap->id_rawat_inap)
                ->whereNotIn('status', ['SELESAI', 'DISERAHKAN', 'BATAL'])
                ->count();

            if ($pendingApotekCount > 0) {
                throw ValidationException::withMessages([
                    'checkout' => "Pasien belum dapat di-checkout karena masih terdapat {$pendingApotekCount} permintaan obat/alkes ke Apotek yang menunggu ACC. Silakan tunggu Apotek melakukan ACC & Serahkan, atau batalkan permintaan dari halaman Rawat Inap jika tidak jadi digunakan.",
                ]);
            }

            $rawHasil = strtoupper(trim((string) ($data['hasil_akhir'] ?? ($data['status_akhir'] ?? ($data['kondisi_pulang'] ?? 'SEMBUH')))));
            if (in_array($rawHasil, ['PULANG', 'IZIN_PULANG', 'IZIN PULANG'], true)) {
                $hasilAkhir = 'PULANG';
            } elseif ($rawHasil === 'RUJUK') {
                $hasilAkhir = 'RUJUK';
            } else {
                $hasilAkhir = 'SEMBUH';
            }

            $now = Carbon::now('Asia/Jakarta');
            $dateStr = $now->format('Ymd');
            $tglMasuk = $rawatInap->tanggal_masuk ? Carbon::parse($rawatInap->tanggal_masuk) : $now;
            $totalJam = max(1, (int) $tglMasuk->diffInHours($now));
            $durasiHari = max(1, (int) ceil($totalJam / 24));
            $tarifKamarRaw = Pengaturan::query()->value('biaya_rawat_inap');
            $tarifHarian = ($tarifKamarRaw !== null && (float) $tarifKamarRaw > 0)
                ? (float) $tarifKamarRaw
                : BillingService::DEFAULT_TARIF_KAMAR_PER_HARI;
            $biayaKamar = $durasiHari * $tarifHarian;

            // 1. Update status rawat inap -> SELESAI (Bed otomatis bebas kembali / Kosong)
            $rawatInap->update([
                'status' => 'SELESAI',
                'hasil_akhir' => $hasilAkhir,
                'tanggal_keluar' => $now,
                'catatan_keluar' => $data['catatan_keluar'] ?? null,
                'updated_by' => $examinerId,
            ]);

            // 2. Update status pendaftaran
            /** @var Pendaftaran|null $pendaftaran */
            $pendaftaran = Pendaftaran::query()
                ->where('id_pendaftaran', $rawatInap->id_pendaftaran)
                ->first();

            if ($pendaftaran) {
                $statusPendaftaran = ($hasilAkhir === 'RUJUK')
                    ? PendaftaranStatus::MenungguSurat->value
                    : PendaftaranStatus::MenungguPembayaran->value;

                $pendaftaran->update([
                    'status' => $statusPendaftaran,
                    'updated_by' => $examinerId,
                ]);

                // Lazy ensure No. RM
                $santri = $pendaftaran->santri;
                if ($santri) {
                    $this->clinicalService->ensureNoRM($santri);
                }
            }

            // 3. Persuratan Medis:
            // Sembuh: DILARANG membuat entri/draf di tabel surat medis.
            // Izin Pulang: Otomatis buat draf di modul Surat Izin Pulang.
            // Rujuk: Otomatis buat draf di modul Surat Rujukan RS.
            /** @var Surat|null $surat */
            $surat = null;

            if ($hasilAkhir === 'RUJUK' || $hasilAkhir === 'PULANG') {
                $jenisSurat = $hasilAkhir === 'RUJUK' ? 'RUJUK' : 'PULANG';
                $prefix = $jenisSurat === 'RUJUK' ? 'SRJ' : 'SKP';
                $dateStr = $now->format('Ymd');
                $nextSuratId = ((int) (Surat::query()->max('id_surat') ?? 0)) + 1;
                $noSurat = sprintf('%s-%s-%04d', $prefix, $dateStr, $nextSuratId);

                $santriObj = $rawatInap->santri ?? ($pendaftaran ? $pendaftaran->santri : null);
                $diagnosaTeks = $rawatInap->diagnosa_awal ?: ($rawatInap->keluhan_masuk ?: 'Perawatan Inap Santri');
                $tujuan = $jenisSurat === 'RUJUK' ? 'RSUD / Rumah Sakit Rujukan Lanjutan' : 'Kediaman / Rumah Santri';
                $catatanKeluar = $data['catatan_keluar'] ?? null;
                $isiSurat = $catatanKeluar ?: ($jenisSurat === 'RUJUK'
                    ? "Rujukan medis pasien rawat inap ke faskes lanjutan setelah dirawat di Bangsal {$rawatInap->kamar} ({$durasiHari} hari)."
                    : "Pasien telah selesai dirawat inap selama {$durasiHari} hari di Bangsal {$rawatInap->kamar}. Direkomendasikan istirahat dan pemulihan kesehatan di rumah bersama keluarga.");

                $surat = Surat::query()->create([
                    'no_surat' => $noSurat,
                    'asal_data' => 'RAWAT_INAP',
                    'id_pemeriksaan' => $rawatInap->id_pemeriksaan,
                    'id_rawat_inap' => $rawatInap->id_rawat_inap,
                    'id_santri' => $rawatInap->id_santri,
                    'jenis_surat' => $jenisSurat,
                    'tujuan_rujukan' => $jenisSurat === 'RUJUK' ? $tujuan : null,
                    'tujuan' => $tujuan,
                    'diagnosis' => $diagnosaTeks,
                    'diagnosa' => $diagnosaTeks,
                    'isi_surat' => $isiSurat,
                    'nama_penanggung_jawab' => $santriObj?->nama_ayah ?? ($santriObj?->nama_ibu ?? 'Wali Santri'),
                    'no_wa' => $santriObj?->no_hp_wali,
                    'tanggal_mulai' => $tglMasuk->toDateString(),
                    'tanggal_selesai' => $now->toDateString(),
                    'lama_hari' => $durasiHari,
                    'tanggal_surat' => $now,
                    'dibuat_oleh' => $examinerId,
                    'status' => 'DRAFT',
                    'created_by' => $examinerId,
                ]);
            }

            // 4. Hubungkan ke Pembayaran & sinkronkan seluruh biaya kamar, tindakan visit, pendaftaran, surat ke Kasir
            /** @var Pembayaran|null $pembayaran */
            $pembayaran = Pembayaran::query()
                ->where('id_pendaftaran', $rawatInap->id_pendaftaran)
                ->first();

            if ($pembayaran) {
                $pembayaran->update([
                    'id_rawat_inap' => $rawatInap->id_rawat_inap,
                    'id_surat' => $surat ? $surat->id_surat : null,
                    'biaya_rawat_inap' => $biayaKamar,
                    'updated_by' => $examinerId,
                ]);

                // Sinkronkan seluruh komponen tagihan & pembayaran_detail secara otomatis & itemized
                $this->billingService->syncBillingDetails($pembayaran);
            }

            // 5. Arahan Obat Pulang ke Apotek jika ada peresepan obat pulang
            $resepPulang = trim((string) ($data['catatan_resep'] ?? ($rawatInap->catatan_resep ?? '')));
            $resepItemsPulang = $data['resep_items'] ?? [];

            if ($resepPulang !== '' || ! empty($resepItemsPulang)) {
                $nextApotekId = ((int) (Apotek::query()->max('id_apotek') ?? 0)) + 1;
                $noApotek = sprintf('APT-%s-%04d', $dateStr, $nextApotekId);
                $dispenseLangsungPulang = ! empty($data['dispense_langsung']);

                $apotekPulang = Apotek::query()->create([
                    'no_apotek' => $noApotek,
                    'id_pembayaran' => $pembayaran->id_pembayaran,
                    'id_pemeriksaan' => $rawatInap->id_pemeriksaan,
                    'id_rawat_inap' => $rawatInap->id_rawat_inap,
                    'id_santri' => $rawatInap->id_santri,
                    'tanggal_penyerahan' => $now,
                    'catatan_resep' => 'Obat Pulang Rawat Inap: ' . ($resepPulang ?: 'Paket obat pemulihan pulang'),
                    'status' => $dispenseLangsungPulang ? 'SELESAI' : 'MENUNGGU',
                    'diserahkan_oleh' => $examinerId,
                    'created_by' => $examinerId,
                ]);

                if (! empty($resepItemsPulang)) {
                    foreach ($resepItemsPulang as $item) {
                        $idObat = (int) $item['id_obat'];
                        $qty = max(1, (int) ($item['qty'] ?? 1));

                        /** @var MasterObat|null $obat */
                        $obat = MasterObat::query()
                            ->where('id_obat', $idObat)
                            ->lockForUpdate()
                            ->first();

                        if ($obat) {
                            if ($dispenseLangsungPulang) {
                                if ($obat->stok < $qty) {
                                    throw new InsufficientStockException($obat->nama_obat, $obat->stok, $qty);
                                }
                                $obat->decrement('stok', $qty);
                            }

                            $detail = ApotekDetail::query()->create([
                                'id_apotek' => $apotekPulang->id_apotek,
                                'id_obat' => $idObat,
                                'qty' => $qty,
                                'aturan_pakai' => $item['aturan_pakai'] ?? null,
                                'keterangan' => $item['keterangan'] ?? 'Obat pulang rawat inap',
                                'created_at' => $now,
                            ]);

                            if ($dispenseLangsungPulang) {
                                StokKeluar::query()->create([
                                    'id_apotek_detail' => $detail->id_detail,
                                    'id_obat' => $idObat,
                                    'tanggal_keluar' => $now,
                                    'jumlah' => $qty,
                                    'keterangan' => 'Pengeluaran obat pulang rawat inap',
                                    'petugas' => $examinerId,
                                    'created_at' => $now,
                                ]);
                            }
                        }
                    }
                }
            }

            return [
                'rawat_inap' => $rawatInap->fresh(['santri', 'pendaftaran', 'observasis']) ?? $rawatInap,
                'durasi_hari' => $durasiHari,
                'biaya_kamar' => $biayaKamar,
                'pembayaran' => $pembayaran?->fresh(),
                'surat' => $surat?->fresh(),
            ];
        }, 5);
    }

    /**
     * Cancel a pending inpatient pharmacy request from the inpatient ward before it is approved by pharmacy.
     */
    public function batalPermintaanApotek(int $idRawatInap, int $idApotek, User|int $user): Apotek
    {
        $userId = $user instanceof User ? (int) $user->id_user : (int) $user;

        return DB::transaction(function () use ($idRawatInap, $idApotek, $userId): Apotek {
            /** @var RawatInap|null $rawatInap */
            $rawatInap = RawatInap::query()
                ->where('id_rawat_inap', $idRawatInap)
                ->lockForUpdate()
                ->first();

            if (! $rawatInap || $rawatInap->status !== 'DIRAWAT') {
                throw ValidationException::withMessages([
                    'id_rawat_inap' => 'Permintaan hanya dapat dibatalkan selama pasien masih dalam status DIRAWAT.',
                ]);
            }

            /** @var Apotek|null $apotek */
            $apotek = Apotek::query()
                ->where('id_apotek', $idApotek)
                ->where('id_rawat_inap', $idRawatInap)
                ->lockForUpdate()
                ->first();

            if (! $apotek) {
                throw ValidationException::withMessages([
                    'id_apotek' => 'Permintaan obat rawat inap tidak ditemukan.',
                ]);
            }

            if (in_array($apotek->status, ['SELESAI', 'DISERAHKAN'], true)) {
                throw ValidationException::withMessages([
                    'id_apotek' => 'Permintaan yang sudah di-ACC & diserahkan oleh Apotek tidak dapat dibatalkan.',
                ]);
            }

            if ($apotek->status === 'BATAL') {
                throw ValidationException::withMessages([
                    'id_apotek' => 'Permintaan obat ini sudah dibatalkan sebelumnya.',
                ]);
            }

            $existingNote = trim((string) ($apotek->catatan_apoteker ?? ''));
            $cancelNote = 'Dibatalkan oleh Rawat Inap sebelum di-ACC Apotek.';

            $apotek->update([
                'status' => 'BATAL',
                'catatan_apoteker' => $existingNote !== '' ? "{$existingNote}\n{$cancelNote}" : $cancelNote,
                'updated_by' => $userId,
            ]);

            return $apotek->fresh() ?? $apotek;
        }, 5);
    }
}
