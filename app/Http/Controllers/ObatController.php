<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\MasterStatus;
use App\Http\Requests\ObatRequest;
use App\Models\MasterObat;
use App\Models\StokMasuk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ObatController extends Controller
{
    /**
     * Display a listing of medicine inventory with search, status filters, and low-stock alerts.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = MasterObat::query();

        if ($request->filled('keyword') || $request->filled('q')) {
            $keyword = (string) ($request->input('keyword') ?? $request->input('q'));
            $query->where(function ($q) use ($keyword): void {
                $q->where('nama_obat', 'like', "%{$keyword}%")
                    ->orWhere('satuan', 'like', "%{$keyword}%")
                    ->orWhere('lokasi_rak', 'like', "%{$keyword}%")
                    ->orWhere('keterangan', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('stok')) {
            $stokFilter = strtolower((string) $request->input('stok'));
            if ($stokFilter === 'kritis') {
                $query->whereColumn('stok', '<=', 'stok_minimum');
            } elseif ($stokFilter === 'habis') {
                $query->where('stok', '<=', 0);
            } elseif ($stokFilter === 'aman') {
                $query->whereColumn('stok', '>', 'stok_minimum');
            }
        }

        if ($request->expectsJson() && ! $request->has('page')) {
            return response()->json([
                'status' => true,
                'data' => $query->orderBy('nama_obat', 'asc')->get(),
            ]);
        }

        $perPage = max(10, min(100, (int) $request->input('per_page', 15)));
        $obat = $query->orderBy('nama_obat', 'asc')->paginate($perPage)->withQueryString();

        // Summary Statistics
        $totalObat = MasterObat::query()->count();
        $totalAktif = MasterObat::query()->where('status', MasterStatus::Aktif->value)->count();
        $totalNonaktif = MasterObat::query()->where('status', MasterStatus::Nonaktif->value)->count();
        $totalKritis = MasterObat::query()->whereColumn('stok', '<=', 'stok_minimum')->count();

        return view('obat.index', [
            'obat' => $obat,
            'totalObat' => $totalObat,
            'totalAktif' => $totalAktif,
            'totalNonaktif' => $totalNonaktif,
            'totalKritis' => $totalKritis,
            'filters' => $request->all(),
        ]);
    }

    /**
     * Show form for creating a new medicine.
     */
    public function create(): View
    {
        return view('obat.create');
    }

    /**
     * Store a newly created medicine in storage.
     */
    public function store(ObatRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $data['created_by'] = Auth::id();
        $data['stok'] = (int) ($data['stok'] ?? 0);
        $data['stok_minimum'] = (int) ($data['stok_minimum'] ?? 10);
        $data['harga_jual'] = (float) ($data['harga_jual'] ?? 0);
        $data['status'] = $data['status'] ?? MasterStatus::Aktif->value;

        /** @var MasterObat $obat */
        $obat = MasterObat::query()->create($data);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Data obat berhasil ditambahkan.',
                'data' => $obat,
            ], 201);
        }

        return redirect()->route('obat.index')->with('success', 'Obat ' . $obat->nama_obat . ' berhasil ditambahkan ke inventaris.');
    }

    /**
     * Display the specified medicine.
     */
    public function show(int $id, Request $request): View|JsonResponse
    {
        /** @var MasterObat $obat */
        $obat = MasterObat::query()->with(['creator', 'updater', 'stokMasuks' => function ($q): void {
            $q->orderBy('tanggal_masuk', 'desc')->limit(10);
        }])->findOrFail($id);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'data' => $obat,
            ]);
        }

        return view('obat.show', [
            'obat' => $obat,
        ]);
    }

    /**
     * Show form for editing the specified medicine.
     */
    public function edit(int $id): View
    {
        /** @var MasterObat $obat */
        $obat = MasterObat::query()->findOrFail($id);

        return view('obat.edit', [
            'obat' => $obat,
        ]);
    }

    /**
     * Update the specified medicine in storage.
     */
    public function update(ObatRequest $request, int $id): RedirectResponse|JsonResponse
    {
        /** @var MasterObat $obat */
        $obat = MasterObat::query()->findOrFail($id);

        $data = $request->validated();
        $data['harga_jual'] = (float) ($data['harga_jual'] ?? 0);
        $data['updated_by'] = Auth::id();
        unset($data['id_obat']);

        $obat->update($data);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Data obat berhasil diperbarui.',
                'data' => $obat->fresh(),
            ]);
        }

        return redirect()->route('obat.index')->with('success', 'Data obat ' . $obat->nama_obat . ' berhasil diperbarui.');
    }

    /**
     * Remove the specified medicine (soft delete).
     */
    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        /** @var MasterObat $obat */
        $obat = MasterObat::query()->findOrFail($id);
        $nama = $obat->nama_obat;
        $obat->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Data obat ' . $nama . ' berhasil dihapus (soft delete).',
            ]);
        }

        return redirect()->route('obat.index')->with('success', 'Data obat ' . $nama . ' berhasil dihapus.');
    }

    /**
     * Fast search endpoint for AJAX / Select2 in prescription and dispensing modules.
     */
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) ($request->input('q') ?? $request->input('keyword') ?? ''));

        $query = MasterObat::query()->where('status', MasterStatus::Aktif->value);

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('nama_obat', 'like', "%{$q}%")
                    ->orWhere('satuan', 'like', "%{$q}%")
                    ->orWhere('lokasi_rak', 'like', "%{$q}%");
            });
        }

        $items = $query->orderBy('nama_obat', 'asc')->limit(25)->get();

        $results = $items->map(function (MasterObat $item): array {
            $isLowStock = $item->stok <= $item->stok_minimum;

            return [
                'id' => $item->id_obat,
                'id_obat' => $item->id_obat,
                'nama_obat' => $item->nama_obat,
                'satuan' => $item->satuan,
                'stok' => $item->stok,
                'stok_minimum' => $item->stok_minimum,
                'lokasi_rak' => $item->lokasi_rak ?? '-',
                'is_low_stock' => $isLowStock,
                'text' => "{$item->nama_obat} ({$item->satuan}) - Stok: {$item->stok}" . ($isLowStock ? ' [MENIPIS]' : ''),
            ];
        });

        return response()->json($results);
    }

    /**
     * Inbound stock receipt entry (penerimaan stok masuk resmi).
     */
    public function stokMasuk(\App\Http\Requests\StokMasukRequest $request, ?int $id = null): JsonResponse|RedirectResponse
    {
        $idObat = $id ? (int) $id : (int) $request->validated('id_obat');
        /** @var MasterObat $obat */
        $obat = MasterObat::query()->findOrFail($idObat);

        $validated = $request->validated();
        $jumlah = (int) $validated['jumlah'];
        $petugasId = Auth::id() ?? 1;

        $stokMasuk = DB::transaction(function () use ($obat, $validated, $jumlah, $petugasId): \App\Models\StokMasuk {
            /** @var \App\Models\StokMasuk $sm */
            $sm = \App\Models\StokMasuk::query()->create([
                'id_obat' => $obat->id_obat,
                'tanggal_masuk' => $validated['tanggal_masuk'],
                'jumlah' => $jumlah,
                'no_batch' => $validated['no_batch'] ?? null,
                'tanggal_expired' => $validated['tanggal_expired'] ?? null,
                'supplier' => $validated['supplier'] ?? null,
                'keterangan' => $validated['keterangan'] ?? 'Penerimaan stok masuk',
                'petugas' => $petugasId,
                'created_at' => now('Asia/Jakarta'),
            ]);

            $obat->increment('stok', $jumlah);

            return $sm;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => "Stok obat {$obat->nama_obat} berhasil ditambahkan sebanyak {$jumlah} {$obat->satuan}.",
                'data' => $stokMasuk,
                'stok_sekarang' => $obat->fresh()->stok,
            ], 201);
        }

        return back()->with('success', "Penerimaan stok masuk untuk {$obat->nama_obat} sebanyak {$jumlah} {$obat->satuan} berhasil dicatat.");
    }

    /**
     * Display stock card / mutation history (Kartu Stok) for a medicine.
     */
    public function kartuStok(Request $request, int $id): View|JsonResponse
    {
        /** @var MasterObat $obat */
        $obat = MasterObat::query()->findOrFail($id);

        $startDate = (string) $request->input('start_date', '');
        $endDate = (string) $request->input('end_date', '');

        $qMasuk = \App\Models\StokMasuk::query()
            ->where('id_obat', $id)
            ->with(['petugasUser']);
        if ($startDate !== '' && $endDate !== '') {
            $qMasuk->whereBetween('tanggal_masuk', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        }
        $inbounds = $qMasuk->get()->map(function ($sm) {
            return [
                'tanggal' => $sm->tanggal_masuk,
                'created_at' => $sm->created_at ?? $sm->tanggal_masuk,
                'jenis' => 'MASUK',
                'masuk' => (int) $sm->jumlah,
                'keluar' => 0,
                'no_batch' => $sm->no_batch,
                'tanggal_expired' => $sm->tanggal_expired,
                'supplier' => $sm->supplier,
                'keterangan' => $sm->keterangan ?: 'Penerimaan Stok Masuk',
                'petugas' => $sm->petugasUser->nama_lengkap ?? 'Petugas Logistik',
            ];
        });

        $qKeluar = \App\Models\StokKeluar::query()
            ->where('id_obat', $id)
            ->with(['petugasUser', 'apotekDetail.apotek.santri']);
        if ($startDate !== '' && $endDate !== '') {
            $qKeluar->whereBetween('tanggal_keluar', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        }
        $outbounds = $qKeluar->get()->map(function ($sk) {
            $santri = $sk->apotekDetail?->apotek?->santri?->nama ?? '-';
            $noApotek = $sk->apotekDetail?->apotek?->no_apotek ?? '-';
            return [
                'tanggal' => $sk->tanggal_keluar,
                'created_at' => $sk->created_at ?? $sk->tanggal_keluar,
                'jenis' => 'KELUAR',
                'masuk' => 0,
                'keluar' => (int) $sk->jumlah,
                'no_batch' => null,
                'tanggal_expired' => null,
                'supplier' => null,
                'keterangan' => $sk->keterangan ?: "Resep #{$noApotek} ({$santri})",
                'petugas' => $sk->petugasUser->nama_lengkap ?? 'Apoteker',
            ];
        });

        $merged = $inbounds->concat($outbounds)->sortBy(function ($item) {
            return $item['tanggal'] ? $item['tanggal']->timestamp : 0;
        })->values();

        $runningBalance = 0;
        $ledger = [];
        foreach ($merged as $item) {
            $runningBalance += ($item['masuk'] - $item['keluar']);
            $item['saldo'] = $runningBalance;
            $ledger[] = $item;
        }

        // Tampilkan urutan terbaru di atas untuk tabel
        $mutasiList = collect($ledger)->reverse()->values();

        $totalMasuk = (int) $inbounds->sum('masuk');
        $totalKeluar = (int) $outbounds->sum('keluar');

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'obat' => $obat,
                'total_masuk' => $totalMasuk,
                'total_keluar' => $totalKeluar,
                'stok_saat_ini' => $obat->stok,
                'mutasi' => $mutasiList,
            ]);
        }

        return view('obat.kartu_stok', [
            'obat' => $obat,
            'mutasi' => $mutasiList,
            'totalMasuk' => $totalMasuk,
            'totalKeluar' => $totalKeluar,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }

    /**
     * Adjust medicine stock manually (inbound / correction).
     */
    public function adjustStock(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $request->validate([
            'jumlah' => ['required', 'integer'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var MasterObat $obat */
        $obat = MasterObat::query()->findOrFail($id);
        $jumlah = (int) $request->input('jumlah');
        $keterangan = (string) ($request->input('keterangan') ?? 'Penyesuaian stok manual');

        DB::transaction(function () use ($obat, $jumlah, $keterangan): void {
            $obat->increment('stok', $jumlah);

            if ($jumlah > 0) {
                StokMasuk::query()->create([
                    'id_obat' => $obat->id_obat,
                    'tanggal_masuk' => now('Asia/Jakarta'),
                    'jumlah' => $jumlah,
                    'keterangan' => $keterangan,
                    'petugas' => Auth::id() ?? 1,
                ]);
            }
        });

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Stok obat berhasil disesuaikan.',
                'stok_terkini' => $obat->fresh()->stok,
            ]);
        }

        return back()->with('success', 'Stok obat berhasil disesuaikan.');
    }

    /**
     * Download CSV template for Master Obat.
     */
    public function downloadTemplate(\App\Services\MasterImportService $importService): \Illuminate\Http\Response
    {
        return $importService->downloadTemplate('obat');
    }

    /**
     * Import Master Obat from uploaded CSV file with upsert based on kode_obat.
     */
    public function import(Request $request, \App\Services\MasterImportService $importService): RedirectResponse|JsonResponse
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
        $result = $importService->importObat($file, Auth::id());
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
}
