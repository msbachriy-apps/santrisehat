<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StorePenyakitRequest;
use App\Http\Requests\UpdatePenyakitRequest;
use App\Models\MasterPenyakit;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MasterPenyakitController extends Controller
{
    /**
     * Display a listing of master penyakit.
     */
    public function index(Request $request): JsonResponse
    {
        $query = MasterPenyakit::query();

        if ($request->filled('q')) {
            $search = (string) $request->input('q');
            $query->where(function ($q) use ($search): void {
                $q->where('nama_penyakit', 'like', "%{$search}%")
                    ->orWhere('kode_icd', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        $perPage = max(1, min(100, (int) $request->input('per_page', 20)));
        $items = $query->orderBy('nama_penyakit', 'asc')->paginate($perPage);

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
     * Store a newly created penyakit.
     */
    public function store(StorePenyakitRequest $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();
        $validated['keterangan'] = $validated['keterangan'] ?? $validated['deskripsi'] ?? null;
        $validated['created_by'] = $user?->id_user;

        /** @var MasterPenyakit $penyakit */
        $penyakit = MasterPenyakit::query()->create($validated);

        return response()->json([
            'status' => true,
            'message' => 'Data penyakit berhasil ditambahkan.',
            'data' => $penyakit,
        ], 201);
    }

    /**
     * Display the specified penyakit.
     */
    public function show(int $id): JsonResponse
    {
        /** @var MasterPenyakit $penyakit */
        $penyakit = MasterPenyakit::query()->findOrFail($id);

        return response()->json([
            'status' => true,
            'data' => $penyakit,
        ]);
    }

    /**
     * Update the specified penyakit.
     */
    public function update(UpdatePenyakitRequest $request, int $id): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        /** @var MasterPenyakit $penyakit */
        $penyakit = MasterPenyakit::query()->findOrFail($id);

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();
        if (array_key_exists('keterangan', $validated) || array_key_exists('deskripsi', $validated)) {
            $validated['keterangan'] = $validated['keterangan'] ?? $validated['deskripsi'] ?? null;
        }
        $validated['updated_by'] = $user?->id_user;

        $penyakit->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'Data penyakit berhasil diperbarui.',
            'data' => $penyakit->fresh(),
        ]);
    }

    /**
     * Remove the specified penyakit (soft delete).
     */
    public function destroy(int $id): JsonResponse
    {
        /** @var MasterPenyakit $penyakit */
        $penyakit = MasterPenyakit::query()->findOrFail($id);
        $penyakit->delete();

        return response()->json([
            'status' => true,
            'message' => 'Data penyakit berhasil dihapus.',
        ]);
    }

    /**
     * Download CSV template for Master Penyakit (ICD-10).
     */
    public function downloadTemplate(\App\Services\MasterImportService $importService): \Illuminate\Http\Response
    {
        return $importService->downloadTemplate('penyakit');
    }

    /**
     * Import Master Penyakit from uploaded CSV file with upsert based on kode_icd.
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
        $result = $importService->importPenyakit($file, \Illuminate\Support\Facades\Auth::id());
        $msg = "Berhasil mengimpor {$result['total_ditambahkan']} data baru dan memperbarui {$result['total_diperbarui']} data.";

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => $msg,
                'data' => $result,
            ]);
        }

        return redirect()->route('penyakit.index')
            ->with('import_summary', $result)
            ->with('success', $msg);
    }

    /**
     * Rollback last executed batch of Master Penyakit import.
     */
    public function rollbackImport(\Illuminate\Http\Request $request, \App\Services\MasterImportService $importService): \Illuminate\Http\RedirectResponse
    {
        $token = (string) $request->input('rollback_token');
        try {
            $result = $importService->rollback($token, 'penyakit', \Illuminate\Support\Facades\Auth::id());
            return redirect()->route('penyakit.index')
                ->with('success', "Pembaruan data penyakit berhasil dibatalkan. {$result['deleted']} data baru dihapus dan {$result['reverted']} data dikembalikan ke kondisi semula.");
        } catch (\Throwable $e) {
            return redirect()->route('penyakit.index')
                ->with('error', 'Gagal membatalkan pembaruan penyakit: ' . $e->getMessage());
        }
    }

    /**
     * Approve and finalize the imported batch of master penyakit.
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
                'message' => 'Pembaruan data penyakit telah disetujui.',
            ]);
        }

        return redirect()->route('penyakit.index')
            ->with('success', 'Pembaruan data penyakit telah disetujui.');
    }
}
