<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\MasterStatus;
use App\Http\Requests\TindakanRequest;
use App\Models\MasterTindakan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TindakanController extends Controller
{
    /**
     * Display a listing of medical actions & fee catalog.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = MasterTindakan::query();

        if ($request->filled('keyword') || $request->filled('q')) {
            $keyword = (string) ($request->input('keyword') ?? $request->input('q'));
            $query->where(function ($q) use ($keyword): void {
                $q->where('nama_tindakan', 'like', "%{$keyword}%")
                    ->orWhere('satuan', 'like', "%{$keyword}%")
                    ->orWhere('keterangan', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('jenis_input') || $request->filled('jenis')) {
            $jenis = (string) ($request->input('jenis_input') ?? $request->input('jenis'));
            $query->where('jenis_input', strtolower($jenis));
        }

        if ($request->filled('tarif')) {
            $tarifFilter = strtolower((string) $request->input('tarif'));
            if ($tarifFilter === 'gratis') {
                $query->where('harga', '<=', 0);
            } elseif ($tarifFilter === 'berbayar') {
                $query->where('harga', '>', 0);
            }
        }

        if ($request->expectsJson() && ! $request->has('page')) {
            return response()->json([
                'status' => true,
                'data' => $query->orderBy('nama_tindakan', 'asc')->get(),
            ]);
        }

        $perPage = max(10, min(100, (int) $request->input('per_page', 15)));
        $tindakan = $query->orderBy('nama_tindakan', 'asc')->paginate($perPage)->withQueryString();

        // Summary Statistics
        $totalTindakan = MasterTindakan::query()->count();
        $totalAktif = MasterTindakan::query()->where('status', MasterStatus::Aktif->value)->count();
        $totalNonaktif = MasterTindakan::query()->where('status', MasterStatus::Nonaktif->value)->count();
        $totalBerbayar = MasterTindakan::query()->where('harga', '>', 0)->count();

        return view('tindakan.index', [
            'tindakan' => $tindakan,
            'totalTindakan' => $totalTindakan,
            'totalAktif' => $totalAktif,
            'totalNonaktif' => $totalNonaktif,
            'totalBerbayar' => $totalBerbayar,
            'filters' => $request->all(),
        ]);
    }

    /**
     * Show form for creating a new action / procedure.
     */
    public function create(): View
    {
        return view('tindakan.create');
    }

    /**
     * Store a newly created procedure in storage.
     */
    public function store(TindakanRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $data['created_by'] = Auth::id();
        $data['harga'] = (float) ($data['harga'] ?? 0.00);
        $data['status'] = $data['status'] ?? MasterStatus::Aktif->value;

        /** @var MasterTindakan $tindakan */
        $tindakan = MasterTindakan::query()->create($data);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Data tindakan medis berhasil ditambahkan.',
                'data' => $tindakan,
            ], 201);
        }

        return redirect()->route('tindakan.index')->with('success', 'Tindakan ' . $tindakan->nama_tindakan . ' berhasil ditambahkan.');
    }

    /**
     * Display the specified procedure.
     */
    public function show(int $id, Request $request): View|JsonResponse
    {
        /** @var MasterTindakan $tindakan */
        $tindakan = MasterTindakan::query()->with(['creator', 'updater'])->findOrFail($id);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'data' => $tindakan,
            ]);
        }

        return view('tindakan.show', [
            'tindakan' => $tindakan,
        ]);
    }

    /**
     * Show form for editing the specified procedure.
     */
    public function edit(int $id): View
    {
        /** @var MasterTindakan $tindakan */
        $tindakan = MasterTindakan::query()->findOrFail($id);

        return view('tindakan.edit', [
            'tindakan' => $tindakan,
        ]);
    }

    /**
     * Update the specified procedure in storage.
     */
    public function update(TindakanRequest $request, int $id): RedirectResponse|JsonResponse
    {
        /** @var MasterTindakan $tindakan */
        $tindakan = MasterTindakan::query()->findOrFail($id);

        $data = $request->validated();
        $data['updated_by'] = Auth::id();
        $data['harga'] = (float) ($data['harga'] ?? 0.00);
        unset($data['id_tindakan']);

        $tindakan->update($data);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Data tindakan medis berhasil diperbarui.',
                'data' => $tindakan->fresh(),
            ]);
        }

        return redirect()->route('tindakan.index')->with('success', 'Tindakan ' . $tindakan->nama_tindakan . ' berhasil diperbarui.');
    }

    /**
     * Remove the specified procedure (soft delete).
     */
    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        /** @var MasterTindakan $tindakan */
        $tindakan = MasterTindakan::query()->findOrFail($id);
        $nama = $tindakan->nama_tindakan;
        $tindakan->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Data tindakan ' . $nama . ' berhasil dihapus (soft delete).',
            ]);
        }

        return redirect()->route('tindakan.index')->with('success', 'Data tindakan ' . $nama . ' berhasil dihapus.');
    }

    /**
     * Fast search endpoint for AJAX / Select2 in examination and cashier billing.
     */
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) ($request->input('q') ?? $request->input('keyword') ?? ''));

        $query = MasterTindakan::query()->where('status', MasterStatus::Aktif->value);

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('nama_tindakan', 'like', "%{$q}%")
                    ->orWhere('satuan', 'like', "%{$q}%");
            });
        }

        $items = $query->orderBy('nama_tindakan', 'asc')
            ->limit(25)
            ->get();

        $results = $items->map(function (MasterTindakan $item): array {
            $formattedPrice = 'Rp ' . number_format((float) $item->harga, 0, ',', '.');

            return [
                'id' => $item->id_tindakan,
                'id_tindakan' => $item->id_tindakan,
                'nama_tindakan' => $item->nama_tindakan,
                'harga' => (float) $item->harga,
                'harga_formatted' => $formattedPrice,
                'satuan' => $item->satuan ?? 'Tindakan',
                'jenis_input' => $item->jenis_input ?? 'normal',
                'text' => "{$item->nama_tindakan} ({$formattedPrice})",
            ];
        });

        return response()->json($results);
    }

    /**
     * Download CSV template for Master Tindakan.
     */
    public function downloadTemplate(\App\Services\MasterImportService $importService): \Illuminate\Http\Response
    {
        return $importService->downloadTemplate('tindakan');
    }

    /**
     * Import Master Tindakan from uploaded CSV file with upsert based on kode_tindakan.
     */
    public function import(Request $request, \App\Services\MasterImportService $importService): RedirectResponse|JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], [
            'file.required' => 'Pilih berkas CSV untuk diimpor.',
            'file.mimes' => 'Berkas harus berupa file CSV (.csv).',
            'file.max' => 'Ukuran berkas maksimal 5MB.',
        ]);

        /** @var \Illuminate\Http\UploadedFile $file */
        $file = $request->file('file');
        $result = $importService->importTindakan($file, Auth::id());
        $msg = "Berhasil mengimpor {$result['total_ditambahkan']} data baru dan memperbarui {$result['total_diperbarui']} data.";

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => $msg,
                'data' => $result,
            ]);
        }

        return redirect()->route('tindakan.index')
            ->with('import_summary', $result)
            ->with('success', $msg);
    }
}
