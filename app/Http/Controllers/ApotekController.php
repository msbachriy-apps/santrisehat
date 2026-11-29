<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Http\Requests\DispenseObatRequest;
use App\Models\Apotek;
use App\Models\MasterObat;
use App\Models\Pendaftaran;
use App\Models\User;
use App\Services\PharmacyService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ApotekController extends Controller
{
    public function __construct(
        protected PharmacyService $pharmacyService
    ) {}

    /**
     * Display prescription queue and dispensing history with filters and stock stats.
     */
    public function index(Request $request): View|JsonResponse
    {
        $tab = $request->input('tab', 'antrean');
        $search = trim((string) $request->input('q', ''));
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        // 1. Antrean resep masuk menunggu penyerahan obat
        $antreanResep = $this->pharmacyService->getAntreanResep();

        if ($search !== '') {
            $antreanResep = $antreanResep->filter(function ($p) use ($search) {
                return str_contains(strtolower($p->santri->nama ?? ''), strtolower($search))
                    || str_contains(strtolower($p->santri->no_rm ?? ''), strtolower($search))
                    || str_contains(strtolower($p->no_pendaftaran ?? ''), strtolower($search));
            });
        }

        // 2. Riwayat penyerahan obat:
        //    - Jika rawat inap: masuk riwayat jika sudah ACC/diserahkan DAN pasien sudah keluar bangsal
        //    - Jika selain rawat inap: masuk riwayat ketika sudah di-ACC/diserahkan
        $historyQuery = Apotek::query()
            ->with(['santri', 'pemeriksaan', 'rawatInap', 'petugas', 'details.obat'])
            ->where(function ($q): void {
                $q->where(function ($riQ): void {
                    $riQ->whereNotNull('id_rawat_inap')
                        ->whereIn('status', ['SELESAI', 'DISERAHKAN'])
                        ->whereHas('rawatInap', function ($r): void {
                            $r->where('status', '!=', 'DIRAWAT');
                        });
                })->orWhere(function ($nonRiQ): void {
                    $nonRiQ->whereNull('id_rawat_inap')
                        ->whereIn('status', ['SELESAI', 'DISERAHKAN']);
                });
            })
            ->orderBy('id_apotek', 'desc');

        if ($search !== '') {
            $historyQuery->where(function ($sub) use ($search): void {
                $sub->where('no_apotek', 'like', "%{$search}%")
                    ->orWhereHas('santri', function ($q) use ($search): void {
                        $q->where('nama', 'like', "%{$search}%")
                            ->orWhere('no_rm', 'like', "%{$search}%");
                    });
            });
        }

        $history = $historyQuery->paginate(15)->withQueryString();

        // Statistik
        $totalAntrean = $antreanResep->count();
        $totalDiserahkanHariIni = Apotek::query()->whereDate('tanggal_penyerahan', $today)->count();
        $totalObatKritis = MasterObat::query()->where('status', 'AKTIF')->whereColumn('stok', '<=', 'stok_minimum')->count();

        if ($request->expectsJson() && ! $request->acceptsHtml()) {
            return response()->json([
                'status' => true,
                'data' => $antreanResep->values(),
                'total' => $totalAntrean,
                'history' => $history->items(),
                'stats' => [
                    'antrean' => $totalAntrean,
                    'selesai_hari_ini' => $totalDiserahkanHariIni,
                    'stok_kritis' => $totalObatKritis,
                ],
            ]);
        }

        return view('apotek.index', [
            'antreanResep' => $antreanResep,
            'history' => $history,
            'totalAntrean' => $totalAntrean,
            'totalDiserahkanHariIni' => $totalDiserahkanHariIni,
            'totalObatKritis' => $totalObatKritis,
            'activeTab' => $tab,
            'searchQuery' => $search,
        ]);
    }

    /**
     * Show prescription detail & review screen for dispensing.
     */
    public function show(Request $request, int $id): View|JsonResponse
    {
        /** @var Apotek|null $apotek */
        $apotek = null;
        /** @var Pendaftaran|null $pendaftaran */
        $pendaftaran = null;

        // 1. Cek apakah ada record apotek dengan primary key $id
        $candidateApotek = Apotek::query()
            ->with(['details.obat', 'details.stokKeluar', 'santri', 'petugas', 'pemeriksaan.penyakit', 'pembayaran', 'rawatInap'])
            ->find($id);

        if ($candidateApotek && $candidateApotek->status === 'MENUNGGU') {
            // Target adalah transaksi apotek spesifik yang sedang menunggu ACC/penyerahan obat
            $apotek = $candidateApotek;
            $pendaftaran = $apotek->pendaftaran;
        } elseif ($candidateApotek && ! Pendaftaran::query()->where('id_pendaftaran', $id)->exists()) {
            // Target adalah riwayat transaksi apotek yang sudah selesai (dibuka dari history)
            $apotek = $candidateApotek;
            $pendaftaran = $apotek->pendaftaran;
        } else {
            // $id adalah id_pendaftaran, atau ada tabrakan ID dengan transaksi apotek lama yang sudah selesai
            $pendaftaran = Pendaftaran::with([
                'santri',
                'pemeriksaan.penyakit',
                'pembayarans',
                'rawatInaps.observasis',
                'rawatInaps.apoteks.details.obat',
            ])->find($id);

            if ($pendaftaran) {
                $rawatInap = $pendaftaran->rawatInaps->firstWhere('status', 'DIRAWAT') 
                    ?? $pendaftaran->rawatInaps->sortByDesc('id_rawat_inap')->first();

                // Cari record apotek yang masih MENUNGGU untuk rawat inap / pendaftaran ini
                $pendingApotek = Apotek::query()
                    ->where(function ($q) use ($pendaftaran, $rawatInap): void {
                        if ($rawatInap) {
                            $q->where('id_rawat_inap', $rawatInap->id_rawat_inap);
                        }
                        if ($pendaftaran->pemeriksaan) {
                            $q->orWhere('id_pemeriksaan', $pendaftaran->pemeriksaan->id_pemeriksaan);
                        }
                        $q->orWhereIn('id_pembayaran', $pendaftaran->pembayarans->pluck('id_pembayaran'));
                    })
                    ->where('status', 'MENUNGGU')
                    ->latest('id_apotek')
                    ->first();

                if ($pendingApotek) {
                    $apotek = $pendingApotek->load(['details.obat', 'santri', 'petugas', 'pemeriksaan.penyakit', 'pembayaran', 'rawatInap']);
                } elseif ($candidateApotek) {
                    $apotek = $candidateApotek;
                }
            } else {
                $apotek = $candidateApotek;
                $pendaftaran = $apotek?->pendaftaran;
            }
        }

        if (! $apotek && ! $pendaftaran) {
            abort(404, 'Data antrean resep apotek atau pendaftaran tidak ditemukan.');
        }

        $rawatInap = $apotek?->rawatInap 
            ?? $pendaftaran?->rawatInaps?->firstWhere('status', 'DIRAWAT') 
            ?? $pendaftaran?->rawatInaps?->sortByDesc('id_rawat_inap')->first();
        $pemeriksaan = $apotek?->pemeriksaan ?? $pendaftaran?->pemeriksaan;
        $santri = $apotek?->santri ?? $pendaftaran?->santri;

        $items = [];
        if ($apotek && $apotek->details->count() > 0) {
            $items = $apotek->details->map(function ($det) {
                return [
                    'id_obat' => $det->id_obat,
                    'qty' => $det->qty,
                    'aturan_pakai' => $det->aturan_pakai,
                    'keterangan' => $det->keterangan,
                ];
            })->toArray();
        } elseif ($pemeriksaan && ! empty($pemeriksaan->catatan_resep)) {
            $decoded = json_decode((string) $pemeriksaan->catatan_resep, true);
            if (is_array($decoded)) {
                $items = $decoded;
            }
        }

        $requestedIds = collect($items)->pluck('id_obat')->filter()->unique()->values()->all();
        $masterObats = MasterObat::query()
            ->where('status', 'AKTIF')
            ->when(! empty($requestedIds), fn ($q) => $q->orWhereIn('id_obat', $requestedIds))
            ->orderBy('nama_obat')
            ->get();

        // Kumpulkan semua order Apotek yang masih MENUNGGU / DIPROSES untuk pasien ini (mis. observasi 1, observasi 2, dst.)
        $pendingOrders = collect();
        if ($rawatInap || $pemeriksaan || $pendaftaran) {
            $pendingOrders = Apotek::query()
                ->with(['details.obat'])
                ->whereIn('status', ['MENUNGGU', 'DIPROSES'])
                ->where(function ($q) use ($rawatInap, $pemeriksaan, $pendaftaran): void {
                    $hasClause = false;
                    if ($rawatInap) {
                        $q->where('id_rawat_inap', $rawatInap->id_rawat_inap);
                        $hasClause = true;
                    }
                    if ($pemeriksaan) {
                        $hasClause
                            ? $q->orWhere('id_pemeriksaan', $pemeriksaan->id_pemeriksaan)
                            : $q->where('id_pemeriksaan', $pemeriksaan->id_pemeriksaan);
                        $hasClause = true;
                    }
                    if ($pendaftaran && $pendaftaran->pembayarans->isNotEmpty()) {
                        $payIds = $pendaftaran->pembayarans->pluck('id_pembayaran');
                        $hasClause
                            ? $q->orWhereIn('id_pembayaran', $payIds)
                            : $q->whereIn('id_pembayaran', $payIds);
                    }
                })
                ->orderBy('id_apotek')
                ->get();
        }

        if ($request->expectsJson() && ! $request->acceptsHtml()) {
            return response()->json([
                'status' => true,
                'data' => [
                    'apotek' => $apotek,
                    'pendaftaran' => $pendaftaran,
                    'rawat_inap' => $rawatInap,
                    'items' => $items,
                ],
            ]);
        }

        return view('apotek.show', [
            'apotek' => $apotek,
            'pendaftaran' => $pendaftaran ?? $apotek?->pendaftaran,
            'pemeriksaan' => $pemeriksaan,
            'rawatInap' => $rawatInap,
            'santri' => $santri,
            'items' => $items,
            'masterObats' => $masterObats,
            'pendingOrders' => $pendingOrders,
        ]);
    }

    /**
     * Process medicine dispensing and atomic stock decrement.
     */
    public function dispense(DispenseObatRequest $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $idPendaftaran = (int) $request->validated('id_pendaftaran');
        /** @var array<int, array{id_obat: int, qty: int, aturan_pakai?: string|null, keterangan?: string|null}> $items */
        $items = $request->validated('items') ?? [];
        $catatanApoteker = $request->validated('catatan_apoteker');
        $idApotek = $request->input('id_apotek') 
            ?: ($request->route('id') && Apotek::where('id_apotek', $request->route('id'))->exists() ? (int) $request->route('id') : null);

        try {
            $apotek = $this->pharmacyService->dispenseObat(
                idPendaftaran: $idPendaftaran,
                pharmacist: $user,
                items: $items,
                catatanApoteker: is_string($catatanApoteker) ? $catatanApoteker : null,
                idApotek: $idApotek ? (int) $idApotek : null
            );

            $isRawatInap = (bool) $apotek->id_rawat_inap;
            $logAction = $isRawatInap ? 'ACC & Serahkan obat bangsal' : 'Menyerahkan obat farmasi';

            \App\Models\LogAktivitas::catat(
                'APOTEK',
                "{$logAction} untuk pasien santri " . ($apotek->santri->nama ?? '') . ' (' . ($apotek->no_apotek ?? '') . ')',
                'APOTEK',
                ['id_apotek' => $apotek->id_apotek, 'no_apotek' => $apotek->no_apotek]
            );

            if ($request->expectsJson() && ! $request->acceptsHtml()) {
                return response()->json([
                    'status' => true,
                    'message' => $isRawatInap 
                        ? 'Permintaan obat bangsal berhasil di-ACC dan stok obat telah dikurangi.' 
                        : 'Obat berhasil diserahkan dan stok farmasi telah diperbarui.',
                    'data' => $apotek,
                ], 200);
            }

            $successMsg = $isRawatInap
                ? "Permintaan obat/cairan rawat inap santri {$apotek->santri->nama} berhasil di-ACC & diserahkan ({$apotek->no_apotek}). Stok apotek telah dikurangi."
                : "Obat untuk santri {$apotek->santri->nama} berhasil diserahkan ({$apotek->no_apotek}) dan stok obat telah dikurangi.";

            return redirect()->route('apotek.index')->with('success', $successMsg);
        } catch (InsufficientStockException $e) {
            if ($request->expectsJson() && ! $request->acceptsHtml()) {
                return response()->json([
                    'status' => false,
                    'message' => $e->getMessage(),
                    'error_code' => 'INSUFFICIENT_STOCK',
                    'nama_obat' => $e->namaObat,
                    'available_stock' => $e->availableStock,
                    'requested_qty' => $e->requestedQty,
                ], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        } catch (ValidationException $e) {
            $firstMessage = collect($e->errors())->flatten()->first() ?? 'Validasi dispensing apotek gagal.';

            if ($request->expectsJson() && ! $request->acceptsHtml()) {
                return response()->json([
                    'status' => false,
                    'message' => $firstMessage,
                    'errors' => $e->errors(),
                ], 422);
            }

            return back()->withInput()->with('error', $firstMessage);
        }
    }

    /**
     * Update dispensed prescription metadata (aturan pakai & catatan apoteker) from history view (edit only, no delete/ACC).
     */
    public function updateRiwayat(Request $request, int $id): RedirectResponse
    {
        /** @var Apotek $apotek */
        $apotek = Apotek::query()->with('details')->findOrFail($id);

        $validated = $request->validate([
            'catatan_apoteker' => ['nullable', 'string', 'max:1000'],
            'details' => ['nullable', 'array'],
            'details.*.aturan_pakai' => ['nullable', 'string', 'max:255'],
        ]);

        if (! empty($validated['details']) && is_array($validated['details'])) {
            foreach ($validated['details'] as $detailId => $detailInput) {
                $detail = $apotek->details->firstWhere('id_detail', (int) $detailId);
                if ($detail) {
                    $detail->update([
                        'aturan_pakai' => isset($detailInput['aturan_pakai']) ? trim((string) $detailInput['aturan_pakai']) : null,
                    ]);
                }
            }
        }

        $apotek->update([
            'catatan_apoteker' => isset($validated['catatan_apoteker']) ? trim((string) $validated['catatan_apoteker']) : null,
            'updated_by' => $request->user()?->id_user,
        ]);

        \App\Models\LogAktivitas::catat(
            'APOTEK',
            "Memperbarui catatan/aturan pakai riwayat penyerahan obat ({$apotek->no_apotek})",
            'APOTEK',
            ['id_apotek' => $apotek->id_apotek, 'no_apotek' => $apotek->no_apotek]
        );

        return redirect()
            ->route('apotek.show', $apotek->id_apotek)
            ->with('success', "Perubahan riwayat penyerahan obat ({$apotek->no_apotek}) berhasil disimpan.");
    }

    /**
     * Backward compatibility endpoint for queue - returns JSON for API, otherwise renders index view.
     */
    public function antrean(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax() || ($request->expectsJson() && ! $request->acceptsHtml())) {
            $antrean = $this->pharmacyService->getAntreanResep();

            return response()->json([
                'status' => true,
                'data' => $antrean,
                'total' => $antrean->count(),
            ]);
        }

        return $this->index($request);
    }

    /**
     * Print prescription etiquette / medication instructions.
     */
    public function cetakEtiket(Request $request, int $id): View
    {
        /** @var Apotek|null $apotek */
        $apotek = Apotek::query()
            ->with(['details.obat', 'santri', 'petugas', 'pemeriksaan.penyakit'])
            ->find($id);

        if (! $apotek) {
            $pendaftaran = Pendaftaran::with(['santri', 'pemeriksaan.penyakit'])->findOrFail($id);
            $pemeriksaan = $pendaftaran->pemeriksaan;
            $santri = $pendaftaran->santri;
            $items = [];
            if ($pemeriksaan && ! empty($pemeriksaan->catatan_resep)) {
                $decoded = json_decode((string) $pemeriksaan->catatan_resep, true);
                if (is_array($decoded)) {
                    $items = $decoded;
                }
            }
        } else {
            $pemeriksaan = $apotek->pemeriksaan;
            $santri = $apotek->santri;
            $items = $apotek->details;
            $pendaftaran = $pemeriksaan?->pendaftaran;

            if ($items->isEmpty() && $pemeriksaan) {
                $rawResep = $pemeriksaan->resep_obat ?: $pemeriksaan->catatan_resep;
                if (! empty($rawResep)) {
                    $decoded = is_string($rawResep) ? json_decode($rawResep, true) : $rawResep;
                    if (is_array($decoded)) {
                        $items = collect($decoded)->map(function ($it) {
                            $obt = isset($it['id_obat']) ? MasterObat::find($it['id_obat']) : null;

                            return (object) [
                                'obat' => $obt ?? (object) ['nama_obat' => $it['nama_obat'] ?? 'Obat Resep', 'satuan' => $it['satuan'] ?? 'item'],
                                'qty' => $it['qty'] ?? 1,
                                'aturan_pakai' => $it['aturan_pakai'] ?? ($it['dosis'] ?? '-'),
                            ];
                        });
                    }
                }
            }
        }

        $pengaturan = \App\Models\Pengaturan::first();

        return view('apotek.cetak_etiket', [
            'apotek' => $apotek,
            'pendaftaran' => $pendaftaran,
            'pemeriksaan' => $pemeriksaan,
            'santri' => $santri,
            'items' => $items,
            'pengaturan' => $pengaturan,
        ]);
    }
}
