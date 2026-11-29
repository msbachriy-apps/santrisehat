<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\MasterStatus;
use App\Http\Requests\PenyakitRequest;
use App\Models\MasterPenyakit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PenyakitController extends Controller
{
    /**
     * Display a listing of diseases / ICD-10 diagnoses with search and statistics.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = MasterPenyakit::query();

        if ($request->filled('keyword') || $request->filled('q')) {
            $keyword = (string) ($request->input('keyword') ?? $request->input('q'));
            $query->where(function ($q) use ($keyword): void {
                $q->where('nama_penyakit', 'like', "%{$keyword}%")
                    ->orWhere('kode_icd', 'like', "%{$keyword}%")
                    ->orWhere('keterangan', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('icd')) {
            $icdFilter = strtolower((string) $request->input('icd'));
            if ($icdFilter === 'ada') {
                $query->whereNotNull('kode_icd')->where('kode_icd', '!=', '');
            } elseif ($icdFilter === 'tidak') {
                $query->where(function ($q): void {
                    $q->whereNull('kode_icd')->orWhere('kode_icd', '=', '');
                });
            }
        }

        if ($request->expectsJson() && ! $request->has('page')) {
            return response()->json([
                'status' => true,
                'data' => $query->orderBy('nama_penyakit', 'asc')->get(),
            ]);
        }

        $perPage = max(10, min(100, (int) $request->input('per_page', 15)));
        $penyakit = $query->orderBy('nama_penyakit', 'asc')->paginate($perPage)->withQueryString();

        // Summary Statistics
        $totalPenyakit = MasterPenyakit::query()->count();
        $totalAktif = MasterPenyakit::query()->where('status', MasterStatus::Aktif->value)->count();
        $totalNonaktif = MasterPenyakit::query()->where('status', MasterStatus::Nonaktif->value)->count();
        $totalIcd = MasterPenyakit::query()->whereNotNull('kode_icd')->where('kode_icd', '!=', '')->count();

        return view('penyakit.index', [
            'penyakit' => $penyakit,
            'totalPenyakit' => $totalPenyakit,
            'totalAktif' => $totalAktif,
            'totalNonaktif' => $totalNonaktif,
            'totalIcd' => $totalIcd,
            'filters' => $request->all(),
        ]);
    }

    /**
     * Show form for creating a new disease / ICD diagnosis.
     */
    public function create(): View
    {
        return view('penyakit.create');
    }

    /**
     * Store a newly created disease in storage.
     */
    public function store(PenyakitRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $data['created_by'] = Auth::id();
        $data['status'] = $data['status'] ?? MasterStatus::Aktif->value;

        /** @var MasterPenyakit $penyakit */
        $penyakit = MasterPenyakit::query()->create($data);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Data diagnosa/penyakit berhasil ditambahkan.',
                'data' => $penyakit,
            ], 201);
        }

        return redirect()->route('penyakit.index')->with('success', 'Diagnosa ' . $penyakit->nama_penyakit . ' berhasil ditambahkan.');
    }

    /**
     * Display the specified disease.
     */
    public function show(int $id, Request $request): View|JsonResponse
    {
        /** @var MasterPenyakit $penyakit */
        $penyakit = MasterPenyakit::query()->with(['creator', 'updater'])->findOrFail($id);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'data' => $penyakit,
            ]);
        }

        return view('penyakit.show', [
            'penyakit' => $penyakit,
        ]);
    }

    /**
     * Show form for editing the specified disease.
     */
    public function edit(int $id): View
    {
        /** @var MasterPenyakit $penyakit */
        $penyakit = MasterPenyakit::query()->findOrFail($id);

        return view('penyakit.edit', [
            'penyakit' => $penyakit,
        ]);
    }

    /**
     * Update the specified disease in storage.
     */
    public function update(PenyakitRequest $request, int $id): RedirectResponse|JsonResponse
    {
        /** @var MasterPenyakit $penyakit */
        $penyakit = MasterPenyakit::query()->findOrFail($id);

        $data = $request->validated();
        $data['updated_by'] = Auth::id();
        unset($data['id_penyakit']);

        $penyakit->update($data);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Data diagnosa/penyakit berhasil diperbarui.',
                'data' => $penyakit->fresh(),
            ]);
        }

        return redirect()->route('penyakit.index')->with('success', 'Diagnosa ' . $penyakit->nama_penyakit . ' berhasil diperbarui.');
    }

    /**
     * Remove the specified disease (soft delete).
     */
    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        /** @var MasterPenyakit $penyakit */
        $penyakit = MasterPenyakit::query()->findOrFail($id);
        $nama = $penyakit->nama_penyakit;
        $penyakit->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Data penyakit ' . $nama . ' berhasil dihapus (soft delete).',
            ]);
        }

        return redirect()->route('penyakit.index')->with('success', 'Data penyakit ' . $nama . ' berhasil dihapus.');
    }

    /**
     * Fast search endpoint for AJAX / Select2 in clinical examination & inpatient forms.
     */
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) ($request->input('q') ?? $request->input('keyword') ?? ''));

        $query = MasterPenyakit::query()->where('status', MasterStatus::Aktif->value);

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('nama_penyakit', 'like', "%{$q}%")
                    ->orWhere('kode_icd', 'like', "%{$q}%");
            });
        }

        $items = $query->orderBy('nama_penyakit', 'asc')
            ->limit(25)
            ->get();

        $results = $items->map(function (MasterPenyakit $item): array {
            return [
                'id' => $item->id_penyakit,
                'id_penyakit' => $item->id_penyakit,
                'nama_penyakit' => $item->nama_penyakit,
                'kode_icd' => $item->kode_icd ?? '-',
                'keterangan' => $item->keterangan ?? '',
                'text' => ($item->kode_icd ? "[{$item->kode_icd}] " : '') . $item->nama_penyakit,
            ];
        });

        return response()->json($results);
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
        $result = $importService->importPenyakit($file, Auth::id());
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
}
