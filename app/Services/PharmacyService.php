<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MasterStatus;
use App\Enums\PendaftaranStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\Apotek;
use App\Models\ApotekDetail;
use App\Models\MasterObat;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\RawatInap;
use App\Models\StokKeluar;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PharmacyService
{
    /**
     * Dispense medicine prescription with atomic stock decrement and transaction logging.
     *
     * @param  array<int, array{id_obat: int, qty: int, aturan_pakai?: string|null, keterangan?: string|null}>  $items
     *
     * @throws InsufficientStockException|ValidationException
     */
    public function dispenseObat(
        int $idPendaftaran,
        User|int $pharmacist,
        array $items = [],
        ?string $catatanApoteker = null,
        ?int $idApotek = null
    ): Apotek {
        $pharmacistId = $pharmacist instanceof User ? (int) $pharmacist->id_user : (int) $pharmacist;

        return DB::transaction(function () use ($idPendaftaran, $pharmacistId, $items, $catatanApoteker, $idApotek): Apotek {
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

            /** @var Pemeriksaan|null $pemeriksaan */
            $pemeriksaan = Pemeriksaan::query()
                ->where('id_pendaftaran', $idPendaftaran)
                ->lockForUpdate()
                ->first();

            // Jika item tidak dioper langsung dari request, coba ekstrak dari catatan_resep pemeriksaan
            $dispenseItems = $items;
            if (empty($dispenseItems) && $pemeriksaan && ! empty($pemeriksaan->catatan_resep)) {
                $decoded = json_decode((string) $pemeriksaan->catatan_resep, true);
                if (is_array($decoded)) {
                    /** @var array<int, array{id_obat: int, qty: int, aturan_pakai?: string|null, keterangan?: string|null}> $decoded */
                    $dispenseItems = $decoded;
                }
            }

            if (empty($dispenseItems)) {
                throw ValidationException::withMessages([
                    'items' => 'Tidak ada item resep obat yang tersedia untuk diserahkan.',
                ]);
            }

            // Ambil record pembayaran terkait
            $pembayaran = $pendaftaran->pembayarans()->first();
            if (! $pembayaran) {
                throw ValidationException::withMessages([
                    'id_pendaftaran' => 'Record pembayaran tidak ditemukan untuk pendaftaran ini.',
                ]);
            }

            $now = Carbon::now('Asia/Jakarta');

            /** @var Apotek|null $existingApotek */
            $existingApotek = null;
            if ($idApotek) {
                $existingApotek = Apotek::query()
                    ->where('id_apotek', $idApotek)
                    ->where('status', 'MENUNGGU')
                    ->first();
            }

            if (! $existingApotek && $pemeriksaan) {
                $existingApotek = Apotek::query()
                    ->where('id_pemeriksaan', $pemeriksaan->id_pemeriksaan)
                    ->where('status', 'MENUNGGU')
                    ->first();
            }

            if (! $existingApotek) {
                $rawatInap = $pendaftaran->rawatInaps()->latest('id_rawat_inap')->first();
                if ($rawatInap) {
                    $existingApotek = Apotek::query()
                        ->where('id_rawat_inap', $rawatInap->id_rawat_inap)
                        ->where('status', 'MENUNGGU')
                        ->latest('id_apotek')
                        ->first();
                }
            }

            if (! $existingApotek && $pembayaran) {
                $existingApotek = Apotek::query()
                    ->where('id_pembayaran', $pembayaran->id_pembayaran)
                    ->where('status', 'MENUNGGU')
                    ->latest('id_apotek')
                    ->first();
            }

            if ($existingApotek) {
                $apotek = $existingApotek;
                $apotek->update([
                    'status' => 'SELESAI',
                    'tanggal_penyerahan' => $now,
                    'diserahkan_oleh' => $pharmacistId,
                    'catatan_apoteker' => $catatanApoteker ?? $apotek->catatan_apoteker,
                    'updated_by' => $pharmacistId,
                ]);
                ApotekDetail::query()->where('id_apotek', $apotek->id_apotek)->delete();
            } else {
                // Generate No. Apotek (APT-YYYYMMDD-XXXX)
                $dateStr = Carbon::now('Asia/Jakarta')->format('Ymd');
                $nextApotekId = ((int) (Apotek::query()->max('id_apotek') ?? 0)) + 1;
                $noApotek = sprintf('APT-%s-%04d', $dateStr, $nextApotekId);
                $latestRawatInap = $pendaftaran->rawatInaps()->latest('id_rawat_inap')->first();

                /** @var Apotek $apotek */
                $apotek = Apotek::query()->create([
                    'no_apotek' => $noApotek,
                    'id_pembayaran' => $pembayaran->id_pembayaran,
                    'id_pemeriksaan' => $pemeriksaan?->id_pemeriksaan,
                    'id_rawat_inap' => $latestRawatInap?->id_rawat_inap,
                    'id_santri' => $pendaftaran->id_santri,
                    'tanggal_penyerahan' => $now,
                    'catatan_resep' => $pemeriksaan?->resep_obat ?? ($latestRawatInap?->catatan_resep),
                    'catatan_apoteker' => $catatanApoteker,
                    'status' => 'SELESAI',
                    'diserahkan_oleh' => $pharmacistId,
                    'created_by' => $pharmacistId,
                ]);
            }

            // Atomic Stock Decrement & Logging
            foreach ($dispenseItems as $item) {
                $idObat = (int) $item['id_obat'];
                $qty = (int) $item['qty'];

                if ($qty <= 0) {
                    throw ValidationException::withMessages([
                        'items' => 'Jumlah obat yang ditebus minimal 1 item.',
                    ]);
                }

                /** @var MasterObat|null $obat */
                $obat = MasterObat::query()
                    ->where('id_obat', $idObat)
                    ->lockForUpdate()
                    ->first();

                if (! $obat || $obat->status !== MasterStatus::Aktif) {
                    throw ValidationException::withMessages([
                        'items' => "Obat #{$idObat} tidak ditemukan atau tidak berstatus aktif.",
                    ]);
                }

                if ($obat->stok < $qty) {
                    throw new InsufficientStockException($obat->nama_obat, $obat->stok, $qty);
                }

                // Decrement stock secara atomic
                $obat->decrement('stok', $qty);

                // Buat item apotek detail
                /** @var ApotekDetail $detail */
                $detail = ApotekDetail::query()->create([
                    'id_apotek' => $apotek->id_apotek,
                    'id_obat' => $idObat,
                    'qty' => $qty,
                    'aturan_pakai' => $item['aturan_pakai'] ?? null,
                    'keterangan' => $item['keterangan'] ?? 'Penyerahan resep apotek',
                    'created_at' => $now,
                ]);

                // Catat log kartu stok keluar
                StokKeluar::query()->create([
                    'id_apotek_detail' => $detail->id_detail,
                    'id_obat' => $idObat,
                    'tanggal_keluar' => $now,
                    'jumlah' => $qty,
                    'petugas' => $pharmacistId,
                    'created_at' => $now,
                ]);
            }

            // Update status pemeriksaan & pendaftaran
            if ($pemeriksaan) {
                $pemeriksaan->update(['status_obat' => 'SUDAH_DISERAHKAN']);
            }

            // Jangan selesaikan pendaftaran jika pasien berstatus DIRAWAT / rawat inap aktif
            $isHospitalized = RawatInap::query()
                ->where('id_pendaftaran', $pendaftaran->id_pendaftaran)
                ->where('status', 'DIRAWAT')
                ->exists();

            if (! $isHospitalized && $pendaftaran->status !== PendaftaranStatus::Dirawat->value) {
                $pendaftaran->update(['status' => PendaftaranStatus::Selesai->value]);
            }

            // Sinkronkan rincian biaya obat ke modul kasir / billing
            if ($pembayaran) {
                app(\App\Services\BillingService::class)->syncBillingDetails($pembayaran);
            }

            return $apotek->load(['details.obat', 'details.stokKeluar', 'santri', 'petugas']);
        }, 5);
    }

    /**
     * Get pending pharmacy queue waiting for medicine dispensing.
     *
     * @return Collection<int, Pendaftaran>
     */
    public function getAntreanResep(): Collection
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        return Pendaftaran::query()
            ->whereNotIn('status', [
                PendaftaranStatus::Batal->value,
                'BATAL',
                'BATAL_KEDALUWARSA',
            ])
            ->where(function ($q): void {
                // A. Ada record di tabel apotek yang berstatus MENUNGGU / DIPROSES untuk pendaftaran ini (dari rawat inap, poli, atau pembayaran)
                $q->whereExists(function ($ex): void {
                    $ex->select(DB::raw(1))
                        ->from('apotek')
                        ->whereIn('apotek.status', ['MENUNGGU', 'DIPROSES'])
                        ->whereNull('apotek.deleted_at')
                        ->where(function ($w): void {
                            $w->whereExists(function ($wRawat): void {
                                $wRawat->select(DB::raw(1))
                                    ->from('rawat_inap')
                                    ->whereColumn('rawat_inap.id_rawat_inap', 'apotek.id_rawat_inap')
                                    ->whereColumn('rawat_inap.id_pendaftaran', 'pendaftaran.id_pendaftaran');
                            })
                            ->orWhereExists(function ($wPem): void {
                                $wPem->select(DB::raw(1))
                                    ->from('pemeriksaan')
                                    ->whereColumn('pemeriksaan.id_pemeriksaan', 'apotek.id_pemeriksaan')
                                    ->whereColumn('pemeriksaan.id_pendaftaran', 'pendaftaran.id_pendaftaran');
                            })
                            ->orWhereExists(function ($wBayar): void {
                                $wBayar->select(DB::raw(1))
                                    ->from('pembayaran')
                                    ->whereColumn('pembayaran.id_pembayaran', 'apotek.id_pembayaran')
                                    ->whereColumn('pembayaran.id_pendaftaran', 'pendaftaran.id_pendaftaran');
                            });
                        });
                })
                // B. Atau pemeriksaan poli yang memiliki resep obat belum diserahkan (dan belum ada record apotek SELESAI)
                ->orWhere(function ($poliSub): void {
                    $poliSub->whereHas('pemeriksaan', function ($p): void {
                        $p->whereIn('pemeriksaan.status_obat', ['BELUM_DISERAHKAN', 'MENUNGGU', 'DIPROSES'])
                          ->where(function ($rw): void {
                              $rw->whereNotNull('pemeriksaan.resep_obat')
                                 ->where('pemeriksaan.resep_obat', '!=', '');
                          });
                    })->whereDoesntHave('pemeriksaan.apoteks', function ($a): void {
                        $a->where('apotek.status', 'SELESAI');
                    });
                })
                // C. Atau status pendaftaran eksplisit menunggu obat
                ->orWhereIn('status', ['MENUNGGU_OBAT', PendaftaranStatus::MenungguObat->value]);
            })
            ->with([
                'santri',
                'pemeriksaan.penyakit',
                'pembayarans',
                'rawatInaps.observasis',
                'rawatInaps.apoteks.details.obat',
                'pemeriksaan.apoteks.details.obat',
            ])
            ->orderBy('tanggal_daftar', 'desc')
            ->orderBy('jam_daftar', 'desc')
            ->orderBy('id_pendaftaran', 'desc')
            ->get()
            ->sortByDesc(function (Pendaftaran $pnd): int {
                $latestApotekTs = collect()
                    ->merge($pnd->rawatInaps->flatMap(fn ($ri) => $ri->apoteks->whereIn('status', ['MENUNGGU', 'DIPROSES'])))
                    ->merge($pnd->pemeriksaan?->apoteks?->whereIn('status', ['MENUNGGU', 'DIPROSES']) ?? [])
                    ->max('created_at');

                if ($latestApotekTs) {
                    return Carbon::parse($latestApotekTs)->getTimestamp();
                }

                if ($pnd->pemeriksaan?->created_at) {
                    return Carbon::parse($pnd->pemeriksaan->created_at)->getTimestamp();
                }

                return $pnd->updated_at
                    ? Carbon::parse($pnd->updated_at)->getTimestamp()
                    : ($pnd->created_at ? Carbon::parse($pnd->created_at)->getTimestamp() : 0);
            })
            ->values();
    }
}
