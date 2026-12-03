<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PembayaranStatus;
use App\Enums\PendaftaranStatus;
use App\Models\Apotek;
use App\Models\ApotekDetail;
use App\Models\Pembayaran;
use App\Models\PembayaranDetail;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\RawatInap;
use App\Models\Surat;
use App\Models\TransaksiKeuangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingService
{
    /**
     * Standard inpatient room rate per day in Poskestren.
     */
    public const DEFAULT_TARIF_KAMAR_PER_HARI = 20000.00;

    /**
     * Standard registration fee in Poskestren.
     */
    public const DEFAULT_BIAYA_PENDAFTARAN = 3000.00;

    /**
     * Standard medical certificate / referral letter fee.
     */
    public const DEFAULT_BIAYA_SURAT = 5000.00;

    /**
     * Calculate comprehensive bill aggregation for a patient registration.
     *
     * @return array{
     *     id_pendaftaran: int,
     *     id_pembayaran: int|null,
     *     no_pembayaran: string|null,
     *     biaya_pendaftaran: float,
     *     biaya_tindakan: float,
     *     biaya_rawat_inap: float,
     *     biaya_surat: float,
     *     biaya_obat: float,
     *     biaya_lain: float,
     *     diskon: float,
     *     grand_total_sebelum_diskon: float,
     *     grand_total: float,
     *     durasi_inap_hari: int,
     *     status: string,
     *     items: list<array{kategori: string, nama: string, qty: int, harga: float, subtotal: float, id_tindakan?: int|null}>
     * }
     *
     * @throws ValidationException
     */
    public function hitungTotalTagihan(int|string $idPendaftaran): array
    {
        $id = (int) $idPendaftaran;

        /** @var Pendaftaran|null $pendaftaran */
        $pendaftaran = Pendaftaran::query()
            ->where('id_pendaftaran', $id)
            ->with([
                'pembayarans.details',
                'pemeriksaan.tindakan',
                'rawatInaps.tindakan',
                'rawatInaps.observasis.tindakan',
            ])
            ->first();

        if (! $pendaftaran) {
            throw ValidationException::withMessages([
                'id_pendaftaran' => 'Data pendaftaran tidak ditemukan.',
            ]);
        }

        /** @var Pembayaran|null $pembayaran */
        $pembayaran = $pendaftaran->pembayarans()->first();

        // 1. Biaya Pendaftaran
        $biayaPendaftaranConfig = (float) (Pengaturan::query()->value('biaya_pendaftaran') ?? self::DEFAULT_BIAYA_PENDAFTARAN);
        $isSuratOnly = ($pendaftaran->jenis_pelayanan === 'SURAT')
            || ($pembayaran && ! empty($pembayaran->id_surat) && empty($pemeriksaan) && $pendaftaran->rawatInaps->isEmpty());

        if ($isSuratOnly && $pembayaran && (float) $pembayaran->biaya_pendaftaran == 0) {
            $biayaPendaftaran = 0.00;
        } elseif ($isSuratOnly) {
            $biayaPendaftaran = 0.00;
        } elseif ($pembayaran && (float) $pembayaran->biaya_pendaftaran > 0) {
            $biayaPendaftaran = (float) $pembayaran->biaya_pendaftaran;
        } else {
            $biayaPendaftaran = $biayaPendaftaranConfig;
        }

        /** @var list<array{kategori: string, nama: string, qty: int, harga: float, subtotal: float, id_tindakan?: int|null}> $items */
        $items = [];
        if ($biayaPendaftaran > 0) {
            $items[] = [
                'kategori' => 'REGISTRASI',
                'nama' => 'Biaya Registrasi Pendaftaran',
                'qty' => 1,
                'harga' => $biayaPendaftaran,
                'subtotal' => $biayaPendaftaran,
            ];
        }

        // 2. Tindakan Medis (Pemeriksaan + Admisi Rawat Inap + Observasi Harian)
        $totalTindakan = 0.00;
        $rawatInap = $pendaftaran->rawatInaps->first();

        // A. Dari Pemeriksaan Dokter / Rawat Jalan
        $pemeriksaan = $pendaftaran->pemeriksaan;
        if ($pemeriksaan) {
            $subPoli = (float) $pemeriksaan->subtotal_tindakan;
            if ($subPoli > 0) {
                $totalTindakan += $subPoli;
                $tindakanNama = $pemeriksaan->tindakan !== null ? $pemeriksaan->tindakan->nama_tindakan : ($pemeriksaan->tindakan_lain ?: 'Tindakan Rawat Jalan');
                $isQtyBased = $pemeriksaan->tindakan !== null && strtolower((string) ($pemeriksaan->tindakan->jenis_input ?? 'normal')) === 'jumlah';
                $qty = $isQtyBased ? max(1, (int) $pemeriksaan->jumlah_tindakan) : 1;
                $hargaSatuan = $pemeriksaan->tindakan !== null ? (float) $pemeriksaan->tindakan->harga : ($subPoli / $qty);

                $items[] = [
                    'kategori' => 'TINDAKAN_POLI',
                    'nama' => $tindakanNama,
                    'qty' => $qty,
                    'harga' => $hargaSatuan,
                    'subtotal' => $subPoli,
                    'id_tindakan' => $pemeriksaan->id_tindakan,
                ];
            }
        } elseif (! $rawatInap && $pembayaran && (float) $pembayaran->biaya_tindakan > 0) {
            $subPoli = (float) $pembayaran->biaya_tindakan;
            $totalTindakan += $subPoli;

            $existingDetail = $pembayaran->details->firstWhere('keterangan', 'TINDAKAN') 
                ?? $pembayaran->details->firstWhere('keterangan', 'TINDAKAN_POLI');
            $nama = $existingDetail ? $existingDetail->nama_biaya : 'Tindakan Medis & Klinis';
            $qty = $existingDetail ? max(1, (int) $existingDetail->qty) : 1;
            $harga = $existingDetail ? (float) $existingDetail->harga : $subPoli;

            $items[] = [
                'kategori' => 'TINDAKAN_POLI',
                'nama' => $nama,
                'qty' => $qty,
                'harga' => $harga,
                'subtotal' => $subPoli,
                'id_tindakan' => $existingDetail?->id_tindakan,
            ];
        }

        // B. Dari Admisi Rawat Inap Awal & Observasi Visit Harian
        $durasiInapHari = 0;
        $biayaKamar = 0.00;

        if ($rawatInap) {
            $subInapAwal = (float) $rawatInap->subtotal_tindakan;
            if ($subInapAwal > 0) {
                $totalTindakan += $subInapAwal;
                $tindakanInapNama = $rawatInap->tindakan !== null ? $rawatInap->tindakan->nama_tindakan : ($rawatInap->tindakan_lain ?: 'Tindakan Awal Masuk Rawat Inap');
                $isQtyBasedInap = $rawatInap->tindakan !== null && strtolower((string) ($rawatInap->tindakan->jenis_input ?? 'normal')) === 'jumlah';
                $qty = $isQtyBasedInap ? max(1, (int) $rawatInap->jumlah_tindakan) : 1;
                $hargaSatuan = $rawatInap->tindakan !== null ? (float) $rawatInap->tindakan->harga : ($subInapAwal / $qty);

                $items[] = [
                    'kategori' => 'TINDAKAN_RAWAT_INAP',
                    'nama' => $tindakanInapNama,
                    'qty' => $qty,
                    'harga' => $hargaSatuan,
                    'subtotal' => $subInapAwal,
                    'id_tindakan' => $rawatInap->id_tindakan,
                ];
            }

            // Observasi Visit Harian
            foreach ($rawatInap->observasis as $obs) {
                $subObs = (float) $obs->subtotal_tindakan;
                if ($subObs > 0) {
                    $totalTindakan += $subObs;
                    $tglObs = $obs->tanggal_observasi ? Carbon::parse($obs->tanggal_observasi)->format('d/m/Y') : '-';
                    $namaObs = $obs->masterTindakan !== null ? $obs->masterTindakan->nama_tindakan : ($obs->tindakan_lain ?: ($obs->catatan ?: "Observasi Visit Medis ({$tglObs})"));
                    $isQtyBasedObs = $obs->masterTindakan !== null && strtolower((string) ($obs->masterTindakan->jenis_input ?? 'normal')) === 'jumlah';
                    $qty = $isQtyBasedObs ? max(1, (int) $obs->jumlah_tindakan) : 1;
                    $hargaSatuan = $obs->masterTindakan !== null ? (float) $obs->masterTindakan->harga : ($subObs / $qty);

                    $items[] = [
                        'kategori' => 'OBSERVASI_RAWAT_INAP',
                        'nama' => "{$namaObs} [{$tglObs}]",
                        'qty' => $qty,
                        'harga' => $hargaSatuan,
                        'subtotal' => $subObs,
                        'id_tindakan' => $obs->id_tindakan,
                    ];
                }
            }

            // Kalkulasi Biaya Kamar (Per 24 jam perawatan, minimal 1 hari)
            $tglMasuk = $rawatInap->tanggal_masuk ? Carbon::parse($rawatInap->tanggal_masuk) : Carbon::now('Asia/Jakarta');
            $tglKeluar = $rawatInap->tanggal_keluar ? Carbon::parse($rawatInap->tanggal_keluar) : Carbon::now('Asia/Jakarta');
            $totalJam = max(1, (int) $tglMasuk->diffInHours($tglKeluar));
            $durasiInapHari = max(1, (int) ceil($totalJam / 24));

            $tarifKamarRaw = Pengaturan::query()->value('biaya_rawat_inap');
            $tarifKamarConfig = $tarifKamarRaw !== null
                ? max(0.00, (float) $tarifKamarRaw)
                : self::DEFAULT_TARIF_KAMAR_PER_HARI;

            $biayaKamar = $durasiInapHari * $tarifKamarConfig;
            $items[] = [
                'kategori' => 'KAMAR_INAP',
                'nama' => "Kamar {$rawatInap->kamar} - Bed {$rawatInap->tempat_tidur} ({$durasiInapHari} Hari @ Rp ".number_format($tarifKamarConfig, 0, ',', '.').')',
                'qty' => $durasiInapHari,
                'harga' => $tarifKamarConfig,
                'subtotal' => $biayaKamar,
            ];
        }

        // 3. Biaya Persuratan (Rujukan / Izin Pulang)
        $biayaSuratConfig = (float) (Pengaturan::query()->value('biaya_surat') ?? self::DEFAULT_BIAYA_SURAT);
        $jumlahSurat = 0;
        if ($pembayaran && ! empty($pembayaran->id_surat)) {
            $suratRef = $pembayaran->surat ?? Surat::find($pembayaran->id_surat);
            if ($suratRef && $suratRef->status !== 'BATAL') {
                $jumlahSurat = 1;
            }
        }
        
        if ($jumlahSurat === 0) {
            if ($pemeriksaan) {
                $jumlahSurat = $pemeriksaan->surats()->where('status', '!=', 'BATAL')->count();
            } elseif ($rawatInap) {
                $jumlahSurat = $rawatInap->surats()->where('status', '!=', 'BATAL')->count();
            } else {
                $jumlahSurat = Surat::query()
                    ->where('id_santri', $pendaftaran->id_santri)
                    ->where('status', '!=', 'BATAL')
                    ->whereDate('tanggal_surat', $pendaftaran->tanggal_daftar)
                    ->count();
            }
        }

        $biayaSurat = 0.00;
        if ($jumlahSurat > 0) {
            $biayaSurat = $jumlahSurat * $biayaSuratConfig;
            $items[] = [
                'kategori' => 'SURAT',
                'nama' => "Biaya Penerbitan Surat Resmi ({$jumlahSurat} Dokumen)",
                'qty' => $jumlahSurat,
                'harga' => $biayaSuratConfig,
                'subtotal' => $biayaSurat,
            ];
        }

        // 4. Biaya Obat & Farmasi (Poli Rawat Jalan + Bangsal Rawat Inap + Alkes)
        $rawatInapIds = $pendaftaran->rawatInaps->pluck('id_rawat_inap')->filter()->unique()->values()->all();
        if ($rawatInap && ! in_array($rawatInap->id_rawat_inap, $rawatInapIds, true)) {
            $rawatInapIds[] = $rawatInap->id_rawat_inap;
        }

        $idPemeriksaan = $pemeriksaan?->id_pemeriksaan;
        $idPembayaran = $pembayaran?->id_pembayaran;
        $hasAnyTarget = ! empty($rawatInapIds) || ! empty($idPemeriksaan) || ! empty($idPembayaran);

        $apotekDetails = collect();
        if ($hasAnyTarget) {
            $apotekDetails = ApotekDetail::query()
                ->whereHas('apotek', function ($q) use ($rawatInapIds, $idPemeriksaan, $idPembayaran): void {
                    $q->whereIn('status', ['SELESAI', 'DISERAHKAN'])
                        ->where(function ($subQ) use ($rawatInapIds, $idPemeriksaan, $idPembayaran): void {
                            $hasClause = false;
                            if (! empty($rawatInapIds)) {
                                $subQ->whereIn('id_rawat_inap', $rawatInapIds);
                                $hasClause = true;
                            }
                            if (! empty($idPemeriksaan)) {
                                if ($hasClause) {
                                    $subQ->orWhere('id_pemeriksaan', $idPemeriksaan);
                                } else {
                                    $subQ->where('id_pemeriksaan', $idPemeriksaan);
                                    $hasClause = true;
                                }
                            }
                            if (! empty($idPembayaran)) {
                                if ($hasClause) {
                                    $subQ->orWhere('id_pembayaran', $idPembayaran);
                                    $hasClause = true;
                                } else {
                                    $subQ->where('id_pembayaran', $idPembayaran);
                                    $hasClause = true;
                                }
                            }
                        });
                })
                ->with(['obat', 'apotek'])
                ->get();
        }

        $rawatInapActive = (! empty($rawatInapIds) || $rawatInap !== null);

        $totalObatItemized = 0.00;
        if ($apotekDetails->isNotEmpty()) {
            foreach ($apotekDetails as $ad) {
                $obat = $ad->obat;
                $qty = max(1, (int) $ad->qty);
                $isBangsal = $ad->apotek && (! empty($ad->apotek->id_rawat_inap) || str_contains(strtolower((string) $ad->keterangan), 'visit') || str_contains(strtolower((string) $ad->keterangan), 'bangsal'));
                $kategoriObat = $isBangsal ? 'OBAT_BANGSAL' : 'OBAT_FARMASI';
                $namaObat = $obat ? $obat->nama_obat : 'Obat / Alkes Farmasi';
                $labelNama = $isBangsal ? "[Bangsal] {$namaObat}" : "{$namaObat}";

                // Harga obat/alkes ditentukan oleh pihak apotek di master_obat (harga_jual > 0 = berbayar, 0/null = gratis)
                $hargaSatuan = ($obat && (float) $obat->harga_jual > 0) ? (float) $obat->harga_jual : 0.00;
                $subtotalAd = $qty * $hargaSatuan;
                $totalObatItemized += $subtotalAd;

                $items[] = [
                    'kategori' => $kategoriObat,
                    'nama' => $labelNama,
                    'qty' => $qty,
                    'harga' => $hargaSatuan,
                    'subtotal' => $subtotalAd,
                ];
            }
        }

        $biayaObatLain = $pembayaran ? (float) $pembayaran->biaya_lain : 0.00;

        if ($biayaObatLain > 0) {
            $biayaObat = $biayaObatLain;
        } elseif ($totalObatItemized > 0) {
            $biayaObat = $totalObatItemized;
        } else {
            $biayaObat = 0.00;
        }

        if ($totalObatItemized == 0 && $biayaObatLain > 0) {
            $items[] = [
                'kategori' => 'OBAT',
                'nama' => 'Biaya Obat & Farmasi Dispensing',
                'qty' => 1,
                'harga' => $biayaObatLain,
                'subtotal' => $biayaObatLain,
            ];
        }

        // 5. Diskon
        $diskon = $pembayaran ? (float) $pembayaran->diskon : 0.00;

        $totalSebelumDiskon = $biayaPendaftaran + $totalTindakan + $biayaKamar + $biayaSurat + $biayaObat;
        $grandTotal = max(0.00, $totalSebelumDiskon - $diskon);

        $statusPembayaran = $pembayaran ? (string) $pembayaran->status : PembayaranStatus::BelumLunas->value;

        return [
            'id_pendaftaran' => $id,
            'id_pembayaran' => $pembayaran?->id_pembayaran,
            'no_pembayaran' => $pembayaran?->no_pembayaran,
            'biaya_pendaftaran' => $biayaPendaftaran,
            'biaya_tindakan' => $totalTindakan,
            'biaya_rawat_inap' => $biayaKamar,
            'biaya_surat' => $biayaSurat,
            'biaya_obat' => $biayaObat,
            'biaya_lain' => $biayaObat,
            'diskon' => $diskon,
            'grand_total_sebelum_diskon' => $totalSebelumDiskon,
            'grand_total' => $grandTotal,
            'durasi_inap_hari' => $durasiInapHari,
            'status' => $statusPembayaran,
            'items' => $items,
        ];
    }

    /**
     * Synchronize and populate PembayaranDetail with the exact calculated items,
     * maintaining full consistency with database triggers and itemized summaries.
     */
    public function syncBillingDetails(Pembayaran $pembayaran): void
    {
        if (in_array((string) $pembayaran->status, ['REFUND', 'BATAL'], true)) {
            return;
        }

        $tagihan = $this->hitungTotalTagihan((int) $pembayaran->id_pendaftaran);
        $now = Carbon::now('Asia/Jakarta');

        // Re-populate details cleanly without duplicates first
        PembayaranDetail::query()->where('id_pembayaran', $pembayaran->id_pembayaran)->delete();

        foreach ($tagihan['items'] as $item) {
            PembayaranDetail::query()->create([
                'id_pembayaran' => $pembayaran->id_pembayaran,
                'id_tindakan' => $item['id_tindakan'] ?? null,
                'nama_biaya' => $item['nama'],
                'qty' => $item['qty'],
                'harga' => $item['harga'],
                'subtotal' => $item['subtotal'],
                'keterangan' => $item['kategori'],
                'created_at' => $now,
            ]);
        }

        // Update record pembayaran second to ensure grand_total matches app calculation
        $pembayaran->update([
            'biaya_pendaftaran' => $tagihan['biaya_pendaftaran'],
            'biaya_tindakan' => $tagihan['biaya_tindakan'],
            'biaya_rawat_inap' => $tagihan['biaya_rawat_inap'],
            'biaya_surat' => $tagihan['biaya_surat'],
            'biaya_lain' => $tagihan['biaya_obat'],
            'diskon' => $tagihan['diskon'],
            'grand_total' => $tagihan['grand_total'],
            'total_bayar' => $pembayaran->status === PembayaranStatus::Lunas->value ? $pembayaran->total_bayar : $tagihan['grand_total'],
        ]);
    }

    /**
     * Process ACID payment settlement with pessimistic locking and sequential invoice generation.
     *
     * @param  array{
     *     id_pembayaran: int,
     *     nominal_bayar: float|int,
     *     metode_pembayaran: string,
     *     diskon?: float|null,
     *     catatan?: string|null
     * }  $data
     * @return array{
     *     pembayaran: Pembayaran,
     *     no_invoice: string,
     *     grand_total: float,
     *     total_bayar: float,
     *     kembalian: float,
     *     items: list<array{kategori: string, nama: string, qty: int, harga: float, subtotal: float, id_tindakan?: int|null}>
     * }
     *
     * @throws ValidationException
     */
    public function prosesPembayaran(array $data, User|int $cashier): array
    {
        $cashierId = $cashier instanceof User ? (int) $cashier->id_user : (int) $cashier;
        $idPembayaran = (int) $data['id_pembayaran'];

        return DB::transaction(function () use ($idPembayaran, $data, $cashierId): array {
            /** @var Pembayaran|null $pembayaran */
            $pembayaran = Pembayaran::query()
                ->where('id_pembayaran', $idPembayaran)
                ->lockForUpdate()
                ->first();

            if (! $pembayaran) {
                throw ValidationException::withMessages([
                    'id_pembayaran' => 'Data tagihan pembayaran tidak ditemukan.',
                ]);
            }

            if ($pembayaran->status === PembayaranStatus::Lunas->value) {
                throw ValidationException::withMessages([
                    'id_pembayaran' => 'Tagihan pembayaran ini sudah lunas sebelumnya.',
                ]);
            }

            // Kalkulasi agregat tagihan terkini
            $tagihan = $this->hitungTotalTagihan((int) $pembayaran->id_pendaftaran);

            // Validasi mode diskon presisi: Persen (%) atau Nominal (Rp)
            $subtotal = (float) $tagihan['grand_total_sebelum_diskon'];
            $modeDiskon = strtolower(trim((string) ($data['mode_diskon'] ?? ($data['tipe_diskon'] ?? 'nominal'))));
            $diskonPersen = isset($data['diskon_persen']) ? (float) $data['diskon_persen'] : 0.00;
            $diskonNominal = isset($data['diskon_nominal'])
                ? (float) $data['diskon_nominal']
                : (isset($data['diskon']) ? (float) $data['diskon'] : (float) $pembayaran->diskon);

            if ($modeDiskon === 'persen' || ($diskonPersen > 0 && empty($data['diskon_nominal']) && empty($data['diskon']))) {
                $clampedPersen = min(100.00, max(0.00, $diskonPersen));
                $potongan = round($subtotal * ($clampedPersen / 100.00), 2);
            } else {
                $potongan = min(max(0.00, $diskonNominal), $subtotal);
            }

            $totalBayar = max(0.00, $subtotal - $potongan);
            $grandTotal = $totalBayar;

            // Validasi uang bayar vs total bayar
            $nominalBayar = (float) ($data['nominal_bayar'] ?? ($data['nominal_diterima'] ?? ($data['total_bayar'] ?? 0)));
            if ($nominalBayar < $totalBayar) {
                throw ValidationException::withMessages([
                    'nominal_bayar' => 'Uang yang diterima kurang',
                ]);
            }

            $kembalian = max(0.00, $nominalBayar - $totalBayar);

            // Generate nomor kwitansi/invoice sekuensial unik (INV-YYYYMMDD-XXXX)
            $dateStr = Carbon::now('Asia/Jakarta')->format('Ymd');
            $noInvoice = sprintf('INV-%s-%04d', $dateStr, $pembayaran->id_pembayaran);

            $metode = strtoupper(trim($data['metode_pembayaran']));
            if (! in_array($metode, ['TUNAI', 'TRANSFER', 'QRIS'], true)) {
                $metode = 'TUNAI';
            }

            $now = Carbon::now('Asia/Jakarta');

            // Sinkronisasi rincian PembayaranDetail terlebih dahulu
            PembayaranDetail::query()->where('id_pembayaran', $pembayaran->id_pembayaran)->delete();

            foreach ($tagihan['items'] as $item) {
                PembayaranDetail::query()->create([
                    'id_pembayaran' => $pembayaran->id_pembayaran,
                    'id_tindakan' => $item['id_tindakan'] ?? null,
                    'nama_biaya' => $item['nama'],
                    'qty' => $item['qty'],
                    'harga' => $item['harga'],
                    'subtotal' => $item['subtotal'],
                    'keterangan' => $item['kategori'],
                    'created_at' => $now,
                ]);
            }

            // Update record pembayaran terakhir agar diskon, grand_total, dan total_bayar mutlak sesuai kalkulasi
            $pembayaran->update([
                'no_pembayaran' => $noInvoice,
                'biaya_pendaftaran' => $tagihan['biaya_pendaftaran'],
                'biaya_tindakan' => $tagihan['biaya_tindakan'],
                'biaya_rawat_inap' => $tagihan['biaya_rawat_inap'],
                'biaya_surat' => $tagihan['biaya_surat'],
                'biaya_lain' => $tagihan['biaya_obat'],
                'diskon' => $potongan,
                'grand_total' => $grandTotal,
                'total_bayar' => $nominalBayar,
                'metode_pembayaran' => $metode,
                'status' => PembayaranStatus::Lunas->value,
                'tanggal_bayar' => $now,
                'kasir' => $cashierId,
                'catatan' => $data['catatan'] ?? $pembayaran->catatan,
                'updated_by' => $cashierId,
            ]);

            // Update alur workflow status pendaftaran
            /** @var Pendaftaran|null $pendaftaran */
            $pendaftaran = Pendaftaran::query()
                ->where('id_pendaftaran', $pembayaran->id_pendaftaran)
                ->first();

            if ($pendaftaran) {
                $pemeriksaan = $pendaftaran->pemeriksaan;
                $hasResepUnfulfilled = $pemeriksaan && ! empty($pemeriksaan->catatan_resep) && $pemeriksaan->status_obat === 'BELUM_DISERAHKAN';

                $nextStatus = $hasResepUnfulfilled
                    ? PendaftaranStatus::MenungguObat->value
                    : PendaftaranStatus::Selesai->value;

                $pendaftaran->update([
                    'status' => $nextStatus,
                    'updated_by' => $cashierId,
                ]);
            }

            // Jika pembayaran mencakup draf surat, otomatis perbarui status menjadi DISETUJUI saat dibayar
            if ($pembayaran->id_surat && $pembayaran->surat) {
                if ($pembayaran->surat->status === 'DRAFT') {
                    $pembayaran->surat->update([
                        'status' => 'DISETUJUI',
                        'disetujui_oleh' => $cashierId,
                        'tanggal_disetujui' => $now,
                        'approved_at' => $now,
                        'updated_by' => $cashierId,
                    ]);
                }
            }

            // Catat otomatis pendapatan ke buku kas keuangan
            TransaksiKeuangan::recordIncomeFromPembayaran($pembayaran->fresh(['pendaftaran.santri']) ?? $pembayaran, $cashierId);

            return [
                'pembayaran' => $pembayaran->fresh(['pendaftaran.santri', 'details', 'kasirUser']) ?? $pembayaran,
                'no_invoice' => $noInvoice,
                'grand_total' => $grandTotal,
                'total_bayar' => $nominalBayar,
                'kembalian' => $kembalian,
                'items' => $tagihan['items'],
            ];
        }, 5);
    }

    /**
     * Check clinical completion stages to determine if the cashier bill is ready to pay.
     *
     * @return array{
     *     is_ready_to_pay: bool,
     *     alasan: string|null,
     *     pesan_detail: list<string>,
     *     badges: list<array{tahap: string, label: string, status: string, is_ready: bool, message: string}>
     * }
     */
    public function cekKelayakanBayar(Pembayaran $pembayaran): array
    {
        $pendaftaran = $pembayaran->pendaftaran;
        if (! $pendaftaran && $pembayaran->id_pendaftaran) {
            $pendaftaran = Pendaftaran::with(['pemeriksaan', 'rawatInaps', 'surats'])->find($pembayaran->id_pendaftaran);
        }

        $isReady = true;
        $pesanDetail = [];
        $badges = [];

        // 1. Status Poli / Tindakan Dokter: Pasien rawat jalan wajib berstatus SELESAI
        $pemeriksaan = $pembayaran->pemeriksaan ?? $pendaftaran?->pemeriksaan;
        $poliReady = true;
        $poliMsg = 'Pemeriksaan poliklinik selesai';

        if ($pemeriksaan) {
            if ($pemeriksaan->status !== 'SELESAI') {
                $poliReady = false;
                $poliMsg = 'Pemeriksaan dokter di Poli belum selesai (status: ' . $pemeriksaan->status . ')';
                $isReady = false;
                $pesanDetail[] = $poliMsg;
            }
        } elseif ($pendaftaran && in_array((string) $pendaftaran->status, [
            'MENUNGGU',
            'DIPERIKSA',
            'MENUNGGU_PEMERIKSAAN',
            PendaftaranStatus::MenungguPemeriksaan->value,
        ], true)) {
            $poliReady = false;
            $poliMsg = 'Pemeriksaan dokter di Poli belum selesai (masih dalam antrean atau sedang diperiksa)';
            $isReady = false;
            $pesanDetail[] = $poliMsg;
        }

        if ($pemeriksaan || (! $pendaftaran) || ($pendaftaran && $pendaftaran->jenis_pelayanan !== 'SURAT')) {
            $badges[] = [
                'tahap' => 'POLI',
                'label' => 'Pemeriksaan Dokter',
                'status' => $poliReady ? 'SELESAI' : 'MENUNGGU',
                'is_ready' => $poliReady,
                'message' => $poliMsg,
            ];
        }

        // 2. Status Rawat Inap: Pasien rawat inap wajib sudah CHECKOUT / SELESAI (tempat tidur sudah dilepas)
        $rawatInap = $pembayaran->rawatInap ?? $pendaftaran?->rawatInaps?->first();
        $inapReady = true;
        $inapMsg = 'Perawatan rawat inap bangsal selesai';

        if ($rawatInap) {
            if (in_array(strtoupper((string) $rawatInap->status), ['DIRAWAT', 'MENUNGGU', 'AKTIF'], true)) {
                $inapReady = false;
                $inapMsg = 'Pasien rawat inap belum dicheckout atau tempat tidur belum dilepas';
                $isReady = false;
                $pesanDetail[] = $inapMsg;
            }
        } elseif ($pendaftaran && $pendaftaran->jenis_pelayanan === 'RAWAT_INAP' && in_array((string) $pendaftaran->status, [
            PendaftaranStatus::Dirawat->value,
            'DIRAWAT',
            PendaftaranStatus::MenungguRawatInap->value,
            'MENUNGGU_RAWAT_INAP',
        ], true)) {
            $inapReady = false;
            $inapMsg = 'Pasien rawat inap belum dicheckout dari bangsal';
            $isReady = false;
            $pesanDetail[] = $inapMsg;
        }

        if ($rawatInap || ($pendaftaran && $pendaftaran->jenis_pelayanan === 'RAWAT_INAP')) {
            $badges[] = [
                'tahap' => 'RAWAT_INAP',
                'label' => 'Rawat Inap Bangsal',
                'status' => $inapReady ? 'SELESAI' : 'DIRAWAT',
                'is_ready' => $inapReady,
                'message' => $inapMsg,
            ];
        }

        // 3. Status Apotek: Jika ada resep, status resep wajib sudah DISERAHKAN / SELESAI
        $apotekReady = true;
        $apotekMsg = 'Obat dan farmasi telah diserahkan';

        $pendingApotekQuery = Apotek::query()
            ->where(function ($q) use ($pembayaran, $pendaftaran, $pemeriksaan, $rawatInap): void {
                $hasCondition = false;
                if ($pembayaran && ! empty($pembayaran->id_pembayaran)) {
                    $q->where('id_pembayaran', $pembayaran->id_pembayaran);
                    $hasCondition = true;
                }
                if ($rawatInap && ! empty($rawatInap->id_rawat_inap)) {
                    if ($hasCondition) {
                        $q->orWhere('id_rawat_inap', $rawatInap->id_rawat_inap);
                    } else {
                        $q->where('id_rawat_inap', $rawatInap->id_rawat_inap);
                        $hasCondition = true;
                    }
                }
                if ($pemeriksaan && ! empty($pemeriksaan->id_pemeriksaan)) {
                    if ($hasCondition) {
                        $q->orWhere('id_pemeriksaan', $pemeriksaan->id_pemeriksaan);
                    } else {
                        $q->where('id_pemeriksaan', $pemeriksaan->id_pemeriksaan);
                        $hasCondition = true;
                    }
                } elseif ($pendaftaran && ! empty($pendaftaran->id_pendaftaran)) {
                    if ($hasCondition) {
                        $q->orWhereHas('pemeriksaan', fn ($pq) => $pq->where('id_pendaftaran', $pendaftaran->id_pendaftaran));
                    } else {
                        $q->whereHas('pemeriksaan', fn ($pq) => $pq->where('id_pendaftaran', $pendaftaran->id_pendaftaran));
                        $hasCondition = true;
                    }
                }
            });

        $hasAnyApotek = (clone $pendingApotekQuery)->exists();
        $hasPendingApotek = (clone $pendingApotekQuery)
            ->whereNotIn('status', ['SELESAI', 'DISERAHKAN', 'BATAL'])
            ->exists();

        $hasUnfulfilledPrescription = false;
        if ($pemeriksaan) {
            $resepText = trim((string) ($pemeriksaan->resep_obat ?? ''));
            $catatanResep = trim((string) ($pemeriksaan->catatan_resep ?? ''));
            $hasPrescription = ($resepText !== '' && $resepText !== '-') || ($catatanResep !== '' && $catatanResep !== '[]');

            if (in_array($pemeriksaan->status_obat, ['BELUM_DISERAHKAN', 'MENUNGGU', 'DIPROSES'], true)) {
                $hasUnfulfilledPrescription = true;
            } elseif ($hasPrescription && ! $hasAnyApotek && ! in_array($pemeriksaan->status_obat, ['SELESAI', 'TANPA_OBAT'], true)) {
                $hasUnfulfilledPrescription = true;
            }
        }

        if ($pendaftaran && in_array((string) $pendaftaran->status, ['MENUNGGU_OBAT', PendaftaranStatus::MenungguObat->value], true)) {
            $hasUnfulfilledPrescription = true;
        }

        if ($hasPendingApotek || $hasUnfulfilledPrescription) {
            $apotekReady = false;
            $apotekMsg = 'Resep obat di Apotek belum diserahkan (status masih menunggu atau diproses)';
            $isReady = false;
            $pesanDetail[] = $apotekMsg;
        }

        $badges[] = [
            'tahap' => 'APOTEK',
            'label' => 'Farmasi / Apotek',
            'status' => $apotekReady ? 'SELESAI' : 'MENUNGGU',
            'is_ready' => $apotekReady,
            'message' => $apotekMsg,
        ];

        // 4. Status Surat Medis: Jika ada rujukan/izin pulang, wajib DISETUJUI atau BATAL
        $suratReady = true;
        $suratMsg = 'Dokumen persuratan medis telah disetujui';

        $surats = collect();
        if ($pembayaran->id_surat && $pembayaran->surat) {
            $surats->push($pembayaran->surat);
        } elseif ($pendaftaran) {
            $tglDaftar = $pendaftaran->tanggal_daftar ? Carbon::parse($pendaftaran->tanggal_daftar)->toDateString() : null;
            $suratQuery = Surat::query()
                ->where('id_santri', $pendaftaran->id_santri)
                ->where(function ($q) use ($pemeriksaan, $rawatInap, $tglDaftar): void {
                    $has = false;
                    if ($pemeriksaan) {
                        $q->where('id_pemeriksaan', $pemeriksaan->id_pemeriksaan);
                        $has = true;
                    }
                    if ($rawatInap) {
                        if ($has) {
                            $q->orWhere('id_rawat_inap', $rawatInap->id_rawat_inap);
                        } else {
                            $q->where('id_rawat_inap', $rawatInap->id_rawat_inap);
                            $has = true;
                        }
                    }
                    if ($tglDaftar) {
                        if ($has) {
                            $q->orWhereDate('tanggal_surat', '>=', $tglDaftar);
                        } else {
                            $q->whereDate('tanggal_surat', '>=', $tglDaftar);
                            $has = true;
                        }
                    } elseif (! $has) {
                        $q->whereDate('tanggal_surat', Carbon::today('Asia/Jakarta'));
                    }
                });
            $surats = $suratQuery->get();
        }

        foreach ($surats as $surat) {
            $jenisSurat = strtoupper(trim((string) $surat->jenis_surat));
            $isRelevantSurat = in_array($jenisSurat, ['RUJUK', 'RUJUKAN', 'PULANG', 'IZIN_PULANG', 'IZIN PULANG'], true)
                || ! empty($surat->id_pemeriksaan) || ! empty($surat->id_rawat_inap);

            if ($isRelevantSurat) {
                $suratStatus = strtoupper(trim((string) $surat->status));
                if (! in_array($suratStatus, ['DISETUJUI', 'SELESAI', 'DICETAK', 'BATAL'], true)) {
                    $suratReady = false;
                    $suratMsg = 'Draf surat medis (' . ($surat->no_surat ?: $jenisSurat) . ') belum disetujui atau dibatalkan';
                    $isReady = false;
                    $pesanDetail[] = $suratMsg;
                    break;
                }
            }
        }

        if ($surats->isNotEmpty()) {
            $badges[] = [
                'tahap' => 'SURAT',
                'label' => 'Surat Medis',
                'status' => $suratReady ? 'DISETUJUI' : 'DRAFT',
                'is_ready' => $suratReady,
                'message' => $suratMsg,
            ];
        }

        $alasanUtama = null;
        if (! $isReady) {
            $alasanUtama = ! empty($pesanDetail)
                ? 'Menunggu penyelesaian: ' . implode('. ', $pesanDetail)
                : 'Menunggu penyelesaian tahapan layanan klinis.';
        }

        return [
            'is_ready_to_pay' => $isReady,
            'alasan' => $alasanUtama,
            'pesan_detail' => $pesanDetail,
            'badges' => $badges,
        ];
    }

    /**
     * Process refund for medical letter fee (biaya surat).
     * Automatically cancels the linked letter(s), adjusts payment totals, and updates invoice details.
     *
     * @param  array{
     *     id_pembayaran: int,
     *     nominal_refund?: float|int|null,
     *     alasan?: string|null
     * }  $data
     * @return array{
     *     pembayaran: Pembayaran,
     *     nominal_refund: float,
     *     surats_dibatalkan: list<string>,
     *     biaya_surat_akhir: float,
     *     grand_total_akhir: float,
     *     alasan: string
     * }
     *
     * @throws ValidationException
     */
    public function refundSurat(array $data, User|int $actor): array
    {
        $actorId = $actor instanceof User ? (int) $actor->id_user : (int) $actor;
        $actorUser = $actor instanceof User ? $actor : User::find($actorId);
        $actorName = $actorUser?->nama_lengkap ?? $actorUser?->name ?? 'Kasir';
        $idPembayaran = (int) $data['id_pembayaran'];

        return DB::transaction(function () use ($idPembayaran, $data, $actorId, $actorName): array {
            /** @var Pembayaran|null $pembayaran */
            $pembayaran = Pembayaran::query()
                ->where('id_pembayaran', $idPembayaran)
                ->lockForUpdate()
                ->first();

            if (! $pembayaran) {
                throw ValidationException::withMessages([
                    'id_pembayaran' => 'Data tagihan pembayaran tidak ditemukan.',
                ]);
            }

            if (in_array(strtoupper((string) $pembayaran->status), ['REFUND', 'BATAL'], true)
                || str_contains((string) $pembayaran->catatan, 'REFUND OTOMATIS')) {
                throw ValidationException::withMessages([
                    'nominal_refund' => 'Tagihan ini sudah berstatus REFUND / BATAL dan tidak dapat direfund ulang.',
                ]);
            }

            $currentBiayaSurat = (float) $pembayaran->biaya_surat;
            $suratDetails = PembayaranDetail::query()
                ->where('id_pembayaran', $pembayaran->id_pembayaran)
                ->where(function ($q): void {
                    $q->where('keterangan', 'SURAT')
                        ->orWhere('nama_biaya', 'like', '%Surat%');
                })
                ->get();

            $totalDetailSurat = (float) $suratDetails->sum('subtotal');
            $maxRefund = max($currentBiayaSurat, $totalDetailSurat);

            if ($maxRefund <= 0) {
                throw ValidationException::withMessages([
                    'nominal_refund' => 'Tidak ada biaya surat yang dapat direfund pada tagihan ini (Biaya surat saat ini: Rp 0).',
                ]);
            }

            // Determine refund nominal ("by harga")
            $nominalRefund = isset($data['nominal_refund']) && is_numeric($data['nominal_refund'])
                ? (float) $data['nominal_refund']
                : $maxRefund;

            if ($nominalRefund <= 0) {
                throw ValidationException::withMessages([
                    'nominal_refund' => 'Nominal refund harus lebih besar dari Rp 0.',
                ]);
            }

            if ($nominalRefund > $maxRefund) {
                throw ValidationException::withMessages([
                    'nominal_refund' => 'Nominal refund tidak boleh melebihi biaya surat yang dibebankan (Maksimal: Rp ' . number_format($maxRefund, 0, ',', '.') . ').',
                ]);
            }

            $alasan = trim((string) ($data['alasan'] ?? ''));
            if ($alasan === '') {
                $alasan = 'Santri tidak jadi pulang / permohonan surat dibatalkan';
            }

            // Find all active related surat records to cancel automatically
            $suratsToCancel = collect();
            if ($pembayaran->id_surat) {
                $s = Surat::find($pembayaran->id_surat);
                if ($s && $s->status !== 'BATAL') {
                    $suratsToCancel->push($s);
                }
            }
            if ($pembayaran->id_pemeriksaan) {
                $pSurats = Surat::query()
                    ->where('id_pemeriksaan', $pembayaran->id_pemeriksaan)
                    ->where('status', '!=', 'BATAL')
                    ->get();
                $suratsToCancel = $suratsToCancel->merge($pSurats);
            }
            if ($pembayaran->id_rawat_inap) {
                $rSurats = Surat::query()
                    ->where('id_rawat_inap', $pembayaran->id_rawat_inap)
                    ->where('status', '!=', 'BATAL')
                    ->get();
                $suratsToCancel = $suratsToCancel->merge($rSurats);
            }
            if ($pembayaran->id_pendaftaran) {
                $pendaftaran = Pendaftaran::find($pembayaran->id_pendaftaran);
                if ($pendaftaran) {
                    $regSurats = Surat::query()
                        ->where('id_santri', $pendaftaran->id_santri)
                        ->where('status', '!=', 'BATAL')
                        ->whereDate('tanggal_surat', $pendaftaran->tanggal_daftar)
                        ->get();
                    $suratsToCancel = $suratsToCancel->merge($regSurats);
                }
            }
            $suratsToCancel = $suratsToCancel->unique('id_surat')->values();

            $cancelledNoSurats = [];
            $now = Carbon::now('Asia/Jakarta');
            foreach ($suratsToCancel as $surat) {
                $catatanBatal = sprintf(
                    '[DIBATALKAN KASIR: Refund Rp %s - %s oleh %s pd %s]',
                    number_format($nominalRefund, 0, ',', '.'),
                    $alasan,
                    $actorName,
                    $now->format('d/m/Y H:i')
                );
                $surat->update([
                    'status' => 'BATAL',
                    'isi_surat' => trim(($surat->isi_surat ? $surat->isi_surat . "\n" : '') . $catatanBatal),
                    'updated_by' => $actorId,
                ]);
                $cancelledNoSurats[] = $surat->no_surat ?? ('SURAT-#' . $surat->id_surat);
            }

            // Update itemized details in pembayaran_detail
            $remainingRefundToDeduct = $nominalRefund;
            foreach ($suratDetails as $detail) {
                if ($remainingRefundToDeduct <= 0) {
                    break;
                }
                $detailSubtotal = (float) $detail->subtotal;
                $deduction = min($remainingRefundToDeduct, $detailSubtotal);
                $newSubtotal = max(0.00, $detailSubtotal - $deduction);
                $remainingRefundToDeduct -= $deduction;

                $cleanName = preg_replace('/\s*\[REFUND:[^\]]*\]/i', '', (string) $detail->nama_biaya);
                $noteSuffix = $newSubtotal <= 0
                    ? ' [REFUND: Rp ' . number_format($deduction, 0, ',', '.') . ' - DIBATALKAN]'
                    : ' [REFUND: Rp ' . number_format($deduction, 0, ',', '.') . ']';

                $detail->update([
                    'subtotal' => $newSubtotal,
                    'harga' => $newSubtotal <= 0 ? 0 : $detail->harga,
                    'qty' => $newSubtotal <= 0 ? 0 : $detail->qty,
                    'nama_biaya' => trim($cleanName) . $noteSuffix,
                ]);
            }

            // Calculate updated totals for Pembayaran
            $newBiayaSurat = max(0.00, (float) $pembayaran->biaya_surat - $nominalRefund);
            $newGrandTotal = max(0.00, (float) $pembayaran->grand_total - $nominalRefund);
            $newTotalBayar = max(0.00, (float) $pembayaran->total_bayar - $nominalRefund);

            $refundLogNote = sprintf(
                "\n[REFUND SURAT Rp %s: %s oleh %s pd %s]",
                number_format($nominalRefund, 0, ',', '.'),
                $alasan . (! empty($cancelledNoSurats) ? ' (Surat ' . implode(', ', $cancelledNoSurats) . ' Batal)' : ''),
                $actorName,
                $now->format('d/m/Y H:i')
            );

            $pembayaran->update([
                'biaya_surat' => $newBiayaSurat,
                'grand_total' => $newGrandTotal,
                'total_bayar' => $pembayaran->status === PembayaranStatus::Lunas->value ? $newTotalBayar : $pembayaran->total_bayar,
                'catatan' => trim(($pembayaran->catatan ?? '') . $refundLogNote),
                'updated_by' => $actorId,
            ]);

            $pembayaran->refresh();

            // Catat otomatis pengeluaran refund ke buku kas keuangan jika sebelumnya sudah lunas
            if ($pembayaran->status === PembayaranStatus::Lunas->value) {
                TransaksiKeuangan::recordRefundFromPembayaran($pembayaran, $nominalRefund, $alasan, $actorId);
            }

            \App\Models\LogAktivitas::catat(
                'KASIR',
                'Melakukan refund biaya surat tagihan (' . ($pembayaran->no_pembayaran ?? ('PAY-' . $pembayaran->id_pembayaran)) . ') senilai Rp ' . number_format($nominalRefund, 0, ',', '.') . '. Dokumen surat otomatis dibatalkan.',
                'KASIR',
                [
                    'id_pembayaran' => $pembayaran->id_pembayaran,
                    'nominal_refund' => $nominalRefund,
                    'alasan' => $alasan,
                    'surat_dibatalkan' => $cancelledNoSurats,
                ]
            );

            return [
                'pembayaran' => $pembayaran->fresh(['pendaftaran.santri', 'details', 'kasirUser']) ?? $pembayaran,
                'nominal_refund' => $nominalRefund,
                'surats_dibatalkan' => $cancelledNoSurats,
                'biaya_surat_akhir' => $newBiayaSurat,
                'grand_total_akhir' => (float) $pembayaran->grand_total,
                'alasan' => $alasan,
            ];
        }, 5);
    }
}
