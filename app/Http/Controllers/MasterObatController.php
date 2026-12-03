<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\AdjustStockRequest;
use App\Http\Requests\StoreObatRequest;
use App\Http\Requests\UpdateObatRequest;
use App\Models\MasterObat;
use App\Models\StokMasuk;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MasterObatController extends Controller
{
    /**
     * Display a listing of master obat with restock alerts and search.
     */
    public function index(Request $request): JsonResponse
    {
        $query = MasterObat::query();

        if ($request->filled('q')) {
            $search = (string) $request->input('q');
            $query->where('nama_obat', 'like', "%{$search}%");
        }

        if ($request->boolean('menipis') || $request->boolean('low_stock')) {
            $query->whereColumn('stok', '<=', 'stok_minimum');
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        $perPage = max(1, min(100, (int) $request->input('per_page', 20)));
        $paginator = $query->orderBy('nama_obat', 'asc')->paginate($perPage);

        $items = collect($paginator->items())->map(function (MasterObat $obat): array {
            $arr = $obat->toArray();
            $arr['is_low_stock'] = (int) $obat->stok <= (int) $obat->stok_minimum;

            return $arr;
        });

        $criticalCount = MasterObat::query()
            ->whereColumn('stok', '<=', 'stok_minimum')
            ->where('status', 'AKTIF')
            ->count();

        return response()->json([
            'status' => true,
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'total_menipis' => $criticalCount,
            ],
        ]);
    }

    /**
     * Store a newly created medicine.
     */
    public function store(StoreObatRequest $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();
        $validated['created_by'] = $user?->id_user;
        $validated['stok'] = (int) ($validated['stok'] ?? 0);
        $validated['stok_minimum'] = (int) ($validated['stok_minimum'] ?? 10);

        /** @var MasterObat $obat */
        $obat = MasterObat::query()->create($validated);

        if ($obat->stok > 0 && $user) {
            StokMasuk::query()->create([
                'id_obat' => $obat->id_obat,
                'tanggal_masuk' => Carbon::now('Asia/Jakarta'),
                'jumlah' => $obat->stok,
                'supplier' => 'STOK AWAL',
                'keterangan' => 'Inisialisasi stok master obat',
                'petugas' => $user->id_user,
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Data obat berhasil ditambahkan.',
            'data' => $obat,
        ], 201);
    }

    /**
     * Display the specified medicine.
     */
    public function show(int $id): JsonResponse
    {
        /** @var MasterObat $obat */
        $obat = MasterObat::query()->findOrFail($id);

        $data = $obat->toArray();
        $data['is_low_stock'] = (int) $obat->stok <= (int) $obat->stok_minimum;

        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    /**
     * Update the specified medicine.
     */
    public function update(UpdateObatRequest $request, int $id): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        /** @var MasterObat $obat */
        $obat = MasterObat::query()->findOrFail($id);

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();
        $validated['updated_by'] = $user?->id_user;

        $obat->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'Data obat berhasil diperbarui.',
            'data' => $obat->fresh(),
        ]);
    }

    /**
     * Remove the specified medicine (soft delete).
     */
    public function destroy(int $id): JsonResponse
    {
        /** @var MasterObat $obat */
        $obat = MasterObat::query()->findOrFail($id);
        $obat->delete();

        return response()->json([
            'status' => true,
            'message' => 'Data obat berhasil dihapus.',
        ]);
    }

    /**
     * Perform stock opname / stock adjustment with audit logging.
     */
    public function adjustStock(AdjustStockRequest $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return DB::transaction(function () use ($request, $id, $user): JsonResponse {
            /** @var MasterObat $obat */
            $obat = MasterObat::query()->lockForUpdate()->findOrFail($id);

            $tipe = strtoupper((string) $request->input('tipe'));
            $jumlah = (int) $request->input('jumlah');
            $keterangan = (string) ($request->input('keterangan') ?? 'Penyesuaian stok opname');

            $stokAwal = (int) $obat->stok;
            $stokAkhir = $stokAwal;

            if ($tipe === 'MASUK') {
                $stokAkhir = $stokAwal + $jumlah;
                $obat->update(['stok' => $stokAkhir, 'updated_by' => $user->id_user]);

                StokMasuk::query()->create([
                    'id_obat' => $obat->id_obat,
                    'tanggal_masuk' => Carbon::now('Asia/Jakarta'),
                    'jumlah' => $jumlah,
                    'supplier' => 'STOK OPNAME / ADJUSTMENT',
                    'keterangan' => $keterangan,
                    'petugas' => $user->id_user,
                ]);
            } elseif ($tipe === 'KELUAR') {
                if ($stokAwal < $jumlah) {
                    throw ValidationException::withMessages([
                        'jumlah' => "Stok tidak mencukupi untuk pengurangan (tersedia: {$stokAwal}).",
                    ]);
                }
                $stokAkhir = $stokAwal - $jumlah;
                $obat->update(['stok' => $stokAkhir, 'updated_by' => $user->id_user]);
            } elseif ($tipe === 'SET') {
                $stokAkhir = $jumlah;
                $diff = $stokAkhir - $stokAwal;
                $obat->update(['stok' => $stokAkhir, 'updated_by' => $user->id_user]);

                if ($diff > 0) {
                    StokMasuk::query()->create([
                        'id_obat' => $obat->id_obat,
                        'tanggal_masuk' => Carbon::now('Asia/Jakarta'),
                        'jumlah' => $diff,
                        'supplier' => 'STOK OPNAME / REKONSILIASI',
                        'keterangan' => $keterangan,
                        'petugas' => $user->id_user,
                    ]);
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'Penyesuaian stok obat berhasil disimpan.',
                'data' => [
                    'id_obat' => $obat->id_obat,
                    'nama_obat' => $obat->nama_obat,
                    'stok_awal' => $stokAwal,
                    'stok_akhir' => $stokAkhir,
                    'stok_minimum' => $obat->stok_minimum,
                    'is_low_stock' => $stokAkhir <= (int) $obat->stok_minimum,
                ],
            ]);
        });
    }

    /**
     * Download CSV template for Master Obat.
     */
    public function downloadTemplate(\App\Services\MasterImportService $importService): \Illuminate\Http\Response
    {
        return $importService->downloadTemplate('obat');
    }

    /**
     * Export current medicine stock as import-ready CSV (stock opname worksheet).
     */
    public function exportStok(\App\Services\MasterImportService $importService): \Illuminate\Http\Response
    {
        return $importService->exportObatStok();
    }

    /**
     * Import Master Obat from uploaded CSV/XLSX file with upsert based on kode_obat.
     */
    public function import(Request $request, \App\Services\MasterImportService $importService): \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'extensions:csv,txt,xlsx', 'max:5120'],
        ], [
            'file.required' => 'Pilih berkas CSV atau Excel untuk diimpor.',
            'file.extensions' => 'Berkas harus berformat .csv atau .xlsx (Excel). File .xls lama perlu disimpan ulang sebagai .xlsx.',
            'file.max' => 'Ukuran berkas maksimal 5MB.',
        ]);

        /** @var \Illuminate\Http\UploadedFile $file */
        $file = $request->file('file');
        $result = $importService->importObat($file, \Illuminate\Support\Facades\Auth::id());
        $msg = $importService->obatImportMessage($result);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => $msg,
                'data' => $result,
            ]);
        }

        return redirect()->route('obat.index')
            ->with('import_summary', $result)
            ->with('success', $msg);
    }

    /**
     * Rollback last executed batch of Master Obat import.
     */
    public function rollbackImport(Request $request, \App\Services\MasterImportService $importService): \Illuminate\Http\RedirectResponse
    {
        $token = (string) $request->input('rollback_token');
        try {
            $result = $importService->rollback($token, 'obat', \Illuminate\Support\Facades\Auth::id());
            return redirect()->route('obat.index')
                ->with('success', "Pembaruan data obat berhasil dibatalkan. {$result['deleted']} data baru dihapus dan {$result['reverted']} data dikembalikan ke kondisi semula.");
        } catch (\Throwable $e) {
            return redirect()->route('obat.index')
                ->with('error', 'Gagal membatalkan pembaruan obat: ' . $e->getMessage());
        }
    }

    /**
     * Approve and finalize the imported batch of master obat.
     */
    public function approveImport(Request $request): \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $token = (string) $request->input('rollback_token');
        if ($token !== '') {
            \Illuminate\Support\Facades\Cache::forget("import_rollback_{$token}");
        }

        if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Pembaruan data obat telah disetujui.',
            ]);
        }

        return redirect()->route('obat.index')
            ->with('success', 'Pembaruan data obat telah disetujui.');
    }
}
