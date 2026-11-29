<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreTindakanRequest;
use App\Http\Requests\UpdateTindakanRequest;
use App\Models\MasterTindakan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MasterTindakanController extends Controller
{
    /**
     * Display a listing of master tindakan.
     */
    public function index(Request $request): JsonResponse
    {
        $query = MasterTindakan::query();

        if ($request->filled('q')) {
            $search = (string) $request->input('q');
            $query->where('nama_tindakan', 'like', "%{$search}%");
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        $perPage = max(1, min(100, (int) $request->input('per_page', 20)));
        $items = $query->orderBy('nama_tindakan', 'asc')->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $items->items(),
            'meta' => [
                'current_page' => $items->currentPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
                'last_page' => $items->lastPage(),
            ],
        ]);
    }

    /**
     * Store a newly created master tindakan.
     */
    public function store(StoreTindakanRequest $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();
        $validated['created_by'] = $user?->id_user;

        /** @var MasterTindakan $tindakan */
        $tindakan = MasterTindakan::query()->create($validated);

        return response()->json([
            'status' => true,
            'message' => 'Data tindakan medis berhasil ditambahkan.',
            'data' => $tindakan,
        ], 201);
    }

    /**
     * Display the specified tindakan.
     */
    public function show(int $id): JsonResponse
    {
        /** @var MasterTindakan $tindakan */
        $tindakan = MasterTindakan::query()->findOrFail($id);

        return response()->json([
            'status' => true,
            'data' => $tindakan,
        ]);
    }

    /**
     * Update the specified tindakan.
     */
    public function update(UpdateTindakanRequest $request, int $id): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        /** @var MasterTindakan $tindakan */
        $tindakan = MasterTindakan::query()->findOrFail($id);

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();
        $validated['updated_by'] = $user?->id_user;

        $tindakan->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'Data tindakan medis berhasil diperbarui.',
            'data' => $tindakan->fresh(),
        ]);
    }

    /**
     * Remove the specified tindakan (soft delete).
     */
    public function destroy(int $id): JsonResponse
    {
        /** @var MasterTindakan $tindakan */
        $tindakan = MasterTindakan::query()->findOrFail($id);
        $tindakan->delete();

        return response()->json([
            'status' => true,
            'message' => 'Data tindakan medis berhasil dihapus.',
        ]);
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
    public function import(\Illuminate\Http\Request $request, \App\Services\MasterImportService $importService): \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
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
        $result = $importService->importTindakan($file, \Illuminate\Support\Facades\Auth::id());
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

    /**
     * Rollback last executed batch of Master Tindakan import.
     */
    public function rollbackImport(\Illuminate\Http\Request $request, \App\Services\MasterImportService $importService): \Illuminate\Http\RedirectResponse
    {
        $token = (string) $request->input('rollback_token');
        try {
            $result = $importService->rollback($token, 'tindakan', \Illuminate\Support\Facades\Auth::id());
            return redirect()->route('tindakan.index')
                ->with('success', "Pembaruan data tindakan berhasil dibatalkan. {$result['deleted']} data baru dihapus dan {$result['reverted']} data dikembalikan ke kondisi semula.");
        } catch (\Throwable $e) {
            return redirect()->route('tindakan.index')
                ->with('error', 'Gagal membatalkan pembaruan tindakan: ' . $e->getMessage());
        }
    }

    /**
     * Approve and finalize the imported batch of master tindakan.
     */
    public function approveImport(\Illuminate\Http\Request $request): \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $token = (string) $request->input('rollback_token');
        if ($token !== '') {
            \Illuminate\Support\Facades\Cache::forget("import_rollback_{$token}");
        }

        if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Pembaruan data tindakan telah disetujui.',
            ]);
        }

        return redirect()->route('tindakan.index')
            ->with('success', 'Pembaruan data tindakan telah disetujui.');
    }
}
