<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\SantriStatus;
use App\Http\Requests\SantriRequest;
use App\Models\Pengaturan;
use App\Models\Santri;
use App\Services\SantriImportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class SantriController extends Controller
{
    public function __construct(
        protected SantriImportService $importService
    ) {}

    /**
     * Display a listing of santri with search, filtering, and summary statistics.
     */
    public function index(Request $request): View|JsonResponse|\Illuminate\Contracts\View\View
    {
        $activeTab = strtoupper((string) $request->input('tipe', Santri::TIPE_SANTRI)) === Santri::TIPE_UMUM
            ? Santri::TIPE_UMUM
            : Santri::TIPE_SANTRI;

        $query = Santri::query()->where('tipe_pasien', $activeTab);

        if ($request->filled('keyword') || $request->filled('q')) {
            $keyword = trim((string) ($request->input('keyword') ?? $request->input('q')));
            $query->where(function ($q) use ($keyword): void {
                $q->where('nama', 'like', "%{$keyword}%")
                    ->orWhere('id_santri', 'like', "%{$keyword}%")
                    ->orWhere('no_rm', 'like', "%{$keyword}%")
                    ->orWhere('no_induk', 'like', "%{$keyword}%")
                    ->orWhere('asrama', 'like', "%{$keyword}%")
                    ->orWhere('alamat', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('jenis_kelamin') || $request->filled('jk')) {
            $jk = (string) ($request->input('jenis_kelamin') ?? $request->input('jk'));
            $query->where('jenis_kelamin', strtoupper($jk));
        }

        if ($request->filled('asrama')) {
            $query->where('asrama', (string) $request->input('asrama'));
        }

        if ($request->filled('kamar')) {
            $query->where('kamar', (string) $request->input('kamar'));
        }

        if ($request->filled('sekolah')) {
            $query->where('sekolah', (string) $request->input('sekolah'));
        }

        // Return JSON if requested by API (not AJAX table search)
        if ($request->expectsJson() && ! $request->has('page') && ! $request->ajax()) {
            $santriList = $query->orderBy('nama', 'asc')->limit(100)->get();

            return response()->json([
                'status' => true,
                'data' => $santriList,
            ]);
        }

        $perPage = max(10, min(100, (int) $request->input('per_page', 15)));
        $santri = $query->orderBy('nama', 'asc')->paginate($perPage)->withQueryString();

        // High-performance partial response for AJAX live search and pagination
        if ($request->ajax()) {
            return view('santri.partials.table', [
                'santri' => $santri,
                'activeTab' => $activeTab,
            ]);
        }

        // Summary Statistics (calculated only on full page load, separated by tipe_pasien)
        $totalSantri = Santri::query()->santri()->count();
        $totalAktif = Santri::query()->santri()->where('status', SantriStatus::Aktif->value)->count();
        $totalAlumni = Santri::query()->santri()->where('status', SantriStatus::Alumni->value)->count();
        $totalKeluar = Santri::query()->santri()->where('status', SantriStatus::Keluar->value)->count();
        $totalUmum = Santri::query()->umum()->count();

        // Distinct Asrama & Kamar for Filter Dropdowns (cached for performance, santri only)
        $listAsrama = Cache::remember('santri_list_asrama', 300, function (): array {
            return Santri::query()
                ->santri()
                ->whereNotNull('asrama')
                ->where('asrama', '!=', '')
                ->distinct()
                ->orderBy('asrama')
                ->pluck('asrama')
                ->filter(fn ($v) => is_string($v) && trim($v) !== '')
                ->values()
                ->all();
        });

        if ($listAsrama instanceof \Illuminate\Support\Collection) {
            $listAsrama = $listAsrama->all();
        } elseif (! is_array($listAsrama)) {
            $listAsrama = [];
        }
        $listAsrama = array_values(array_filter($listAsrama, fn ($v) => is_string($v) && trim($v) !== ''));

        $listKamar = Cache::remember('santri_list_kamar', 300, function (): array {
            return Santri::query()
                ->santri()
                ->whereNotNull('kamar')
                ->where('kamar', '!=', '')
                ->distinct()
                ->orderBy('kamar')
                ->pluck('kamar')
                ->filter(fn ($v) => is_string($v) && trim($v) !== '')
                ->values()
                ->all();
        });

        if ($listKamar instanceof \Illuminate\Support\Collection) {
            $listKamar = $listKamar->all();
        } elseif (! is_array($listKamar)) {
            $listKamar = [];
        }
        $listKamar = array_values(array_filter($listKamar, fn ($v) => is_string($v) && trim($v) !== ''));

        return view('santri.index', [
            'santri'      => $santri,
            'activeTab'   => $activeTab,
            'totalSantri' => $totalSantri,
            'totalAktif'  => $totalAktif,
            'totalAlumni' => $totalAlumni,
            'totalKeluar' => $totalKeluar,
            'totalUmum'   => $totalUmum,
            'listAsrama'  => $listAsrama,
            'listKamar'   => $listKamar,
            'asramaList'  => $listAsrama,
            'kamarList'   => $listKamar,
            'sekolahList' => Santri::getDistinctSekolah(),
            'kelasList'   => Santri::getDistinctKelas(),
            'previewId'   => Santri::generateUniqueId(),
            'previewNoRm' => Santri::generateUniqueNoRm(),
            'filters'     => $request->all(),
        ]);
    }

    /**
     * Show form for creating a new santri.
     */
    public function create(): View
    {
        $previewId = Santri::generateUniqueId();
        $previewNoRm = Santri::generateUniqueNoRm();

        return view('santri.create', [
            'previewId'   => $previewId,
            'previewNoRm' => $previewNoRm,
            'asramaList'  => Santri::getDistinctAsrama(),
            'kamarList'   => Santri::getDistinctKamar(),
            'sekolahList' => Santri::getDistinctSekolah(),
            'kelasList'   => Santri::getDistinctKelas(),
        ]);
    }

    /**
     * Store a newly created santri in storage.
     */
    public function store(SantriRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();

        if (! empty($data['no_induk'])) {
            $data['no_induk'] = trim((string) $data['no_induk']);
            $data['id_santri'] = $data['no_induk'];
        } else {
            $data['no_induk'] = null;
            if (empty($data['id_santri'])) {
                $data['id_santri'] = Santri::generateUniqueId();
            }
        }

        if (empty($data['no_rm'])) {
            $data['no_rm'] = Santri::generateUniqueNoRm();
        }

        if (! empty($data['nama_wali']) && empty($data['nama_ayah'])) {
            $data['nama_ayah'] = $data['nama_wali'];
        }
        unset($data['nama_wali']);

        $data['tipe_pasien'] = Santri::TIPE_SANTRI;
        $data['created_by'] = Auth::id();

        /** @var Santri $santri */
        $santri = Santri::query()->create($data);

        Cache::forget('santri_list_asrama');
        Cache::forget('santri_list_kamar');
        Cache::forget('santri_distinct_asrama');
        Cache::forget('santri_distinct_kamar');

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Data santri berhasil ditambahkan.',
                'data' => $santri,
            ], 201);
        }

        return redirect()->route('santri.index')->with('success', 'Data santri ' . $santri->nama . ' berhasil ditambahkan.');
    }

    /**
     * Display the specified santri.
     */
    public function show(string $id, Request $request): View|JsonResponse
    {
        /** @var Santri $santri */
        $santri = Santri::query()->with(['creator', 'updater', 'pendaftarans' => function ($q): void {
            $q->orderBy('tanggal_daftar', 'desc')->limit(10);
        }])->findOrFail($id);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'data' => $santri,
            ]);
        }

        return view('santri.show', [
            'santri' => $santri,
        ]);
    }

    /**
     * Show form for editing the specified santri.
     */
    public function edit(string $id): View|RedirectResponse
    {
        /** @var Santri $santri */
        $santri = Santri::query()->findOrFail($id);

        if ($santri->isUmum()) {
            return redirect()
                ->route('santri.index', ['tipe' => Santri::TIPE_UMUM])
                ->with('warning', 'Data Pasien Umum tidak dapat diubah melalui Master Data Santri.');
        }

        return view('santri.edit', [
            'santri'      => $santri,
            'asramaList'  => Santri::getDistinctAsrama(),
            'kamarList'   => Santri::getDistinctKamar(),
            'sekolahList' => Santri::getDistinctSekolah(),
            'kelasList'   => Santri::getDistinctKelas(),
        ]);
    }

    /**
     * Update the specified santri in storage.
     */
    public function update(SantriRequest $request, string $id): RedirectResponse|JsonResponse
    {
        /** @var Santri $santri */
        $santri = Santri::query()->findOrFail($id);

        if ($santri->isUmum()) {
            $msg = 'Data Pasien Umum tidak dapat diubah melalui Master Data Santri.';
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => $msg,
                ], 403);
            }

            return redirect()
                ->route('santri.index', ['tipe' => Santri::TIPE_UMUM])
                ->with('warning', $msg);
        }

        $data = $request->validated();
        $data['updated_by'] = Auth::id();

        // Hindari perubahan primary key dan tipe_pasien
        unset($data['id_santri'], $data['tipe_pasien']);

        $santri->update($data);

        Cache::forget('santri_list_asrama');
        Cache::forget('santri_list_kamar');
        Cache::forget('santri_distinct_asrama');
        Cache::forget('santri_distinct_kamar');

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Data santri berhasil diperbarui.',
                'data' => $santri->fresh(),
            ]);
        }

        return redirect()->route('santri.index')->with('success', 'Data santri ' . $santri->nama . ' berhasil diperbarui.');
    }

    /**
     * Remove the specified santri (soft delete).
     */
    public function destroy(Request $request, string $id): RedirectResponse|JsonResponse
    {
        /** @var Santri $santri */
        $santri = Santri::query()->findOrFail($id);
        $isUmum = $santri->isUmum();
        $nama = $santri->nama;
        $santri->delete();

        Cache::forget('santri_list_asrama');
        Cache::forget('santri_list_kamar');
        Cache::forget('santri_distinct_asrama');
        Cache::forget('santri_distinct_kamar');

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Data santri ' . $nama . ' berhasil dihapus (soft delete).',
            ]);
        }

        return redirect()
            ->route('santri.index', $isUmum ? ['tipe' => Santri::TIPE_UMUM] : [])
            ->with('success', 'Data ' . ($isUmum ? 'pasien umum ' : 'santri ') . $nama . ' berhasil dihapus.');
    }

    /**
     * Fast search endpoint for AJAX / Select2 in other modules.
     */
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) ($request->input('q') ?? $request->input('keyword') ?? ''));

        if ($q === '') {
            return response()->json([]);
        }

        $santris = Santri::query()
            ->where(function ($query) use ($q): void {
                $query->where('nama', 'like', "%{$q}%")
                    ->orWhere('no_rm', 'like', "%{$q}%")
                    ->orWhere('no_induk', 'like', "%{$q}%")
                    ->orWhere('id_santri', 'like', "%{$q}%");
            })
            ->orderByRaw("CASE WHEN status = 'AKTIF' THEN 0 ELSE 1 END")
            ->orderBy('nama', 'asc')
            ->limit(20)
            ->get();

        $results = $santris->map(function (Santri $s): array {
            return [
                'id' => $s->id_santri,
                'id_santri' => $s->id_santri,
                'no_rm' => $s->no_rm ?? '-',
                'no_induk' => $s->no_induk,
                'nis_label' => $s->nis_label,
                'tipe_pasien' => $s->tipe_pasien,
                'nama' => $s->nama,
                'text' => ($s->no_rm ? "[{$s->no_rm}] " : '') . $s->nama . ($s->asrama ? " - Asrama {$s->asrama}" : ''),
                'jenis_kelamin' => is_object($s->jenis_kelamin) ? $s->jenis_kelamin->value : (string) $s->jenis_kelamin,
                'asrama' => $s->asrama ?? '-',
                'kamar' => $s->kamar ?? '-',
                'kelas' => $s->kelas ?? '-',
                'sekolah' => $s->sekolah ?? '-',
                'status' => is_object($s->status) ? $s->status->value : (string) $s->status,
                'alamat' => $s->alamat ?? '',
                'kelurahan' => $s->kelurahan ?? '',
                'kecamatan' => $s->kecamatan ?? '',
                'kabupaten' => $s->kabupaten ?? '',
                'alamat_lengkap' => $s->alamat_lengkap,
                'alergi' => $s->alergi ?? '',
                'riwayat_penyakit' => $s->riwayat_penyakit ?? '',
                'url_show' => route('santri.show', $s->id_santri),
                'url_rekam_medis' => route('rekam-medis.show', $s->id_santri),
                'url_pendaftaran' => route('pendaftaran.create', ['id_santri' => $s->id_santri]),
                'url_surat' => route('surat.create', ['id_santri' => $s->id_santri]),
            ];
        });

        return response()->json($results);
    }

    /**
     * Download CSV format template for batch importing santri records.
     */
    public function downloadTemplate(Request $request): Response
    {
        $isLegacy = $request->routeIs('santri.template-import') || $request->is('*template-import*');
        return $this->importService->downloadTemplate($isLegacy);
    }

    /**
     * Handle batch importing and upserting santri records from spreadsheet.
     */
    public function import(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:5120'],
            'update_existing' => ['nullable'],
        ], [
            'file.required' => 'Pilih berkas spreadsheet untuk diimpor.',
            'file.mimes' => 'Format berkas harus .csv, .xlsx, atau .xls.',
            'file.max' => 'Ukuran berkas maksimal 5MB.',
        ]);

        /** @var \Illuminate\Http\UploadedFile $file */
        $file = $request->file('file');
        $updateExisting = $request->boolean('update_existing', true);

        $result = $this->importService->importFromFile($file, $updateExisting, Auth::id());

        \App\Models\LogAktivitas::catat(
            'MASTER_DATA',
            "Impor massal data santri: {$result['total_ditambahkan']} ditambahkan, {$result['total_diperbarui']} diperbarui",
            'SANTRI'
        );

        $msg = $result['message'] ?? "Import selesai: {$result['total_ditambahkan']} santri baru ditambahkan, {$result['total_diperbarui']} data santri diperbarui, {$result['total_dilewati']} data dilewati (tidak ada perubahan).";

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => $msg,
                'data' => $result,
            ]);
        }

        return redirect()->route('santri.index')
            ->with('import_summary', $result)
            ->with('success', $msg);
    }

    /**
     * Rollback last executed batch of santri import.
     */
    public function rollbackImport(Request $request): RedirectResponse
    {
        $token = (string) $request->input('rollback_token');
        try {
            $result = $this->importService->rollback($token, Auth::id());
            return redirect()->route('santri.index')
                ->with('success', "Pembaruan data berhasil dibatalkan. {$result['deleted']} data baru dihapus dan {$result['reverted']} data dikembalikan ke kondisi semula.");
        } catch (\Throwable $e) {
            return redirect()->route('santri.index')
                ->with('error', 'Gagal membatalkan pembaruan: ' . $e->getMessage());
        }
    }

    /**
     * Approve and finalize the imported batch, invalidating rollback cache.
     */
    public function approveImport(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $token = (string) $request->input('rollback_token');
        if ($token !== '') {
            \Illuminate\Support\Facades\Cache::forget("import_rollback_{$token}");
        }

        if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Pembaruan data impor santri telah disetujui.',
            ]);
        }

        return redirect()->route('santri.index')
            ->with('success', 'Pembaruan data impor santri telah disetujui.');
    }

    /**
     * Cetak Kartu Santri tunggal (Format CR80 dengan QR Code NIS).
     */
     public function cetakKartu(string $id): View
     {
         /** @var Santri $santri */
         $santri = Santri::query()->where('id_santri', $id)
             ->orWhere('no_induk', $id)
             ->firstOrFail();
 
         $pengaturan = null;
         try {
             $pengaturan = Pengaturan::query()->first();
         } catch (\Throwable) {
         }
 
         return view('santri.cetak_kartu', [
             'santri' => $santri,
             'santris' => collect([$santri]),
             'total_kartu' => 1,
             'pengaturan' => $pengaturan,
         ]);
     }
 
     /**
      * Cetak Kartu Santri massal (dengan filter status, asrama, kamar, keyword, atau selected ids).
      */
     public function cetakKartuMassal(Request $request): View
     {
         $query = Santri::query();
 
         if ($request->filled('ids')) {
             $ids = is_array($request->input('ids')) 
                 ? $request->input('ids') 
                 : explode(',', (string) $request->input('ids'));
             $ids = array_filter(array_map('trim', $ids));
             if (!empty($ids)) {
                 $query->whereIn('id_santri', $ids);
             }
         } else {
             if ($request->filled('status')) {
                 $query->where('status', (string) $request->input('status'));
             } else {
                 $query->where('status', SantriStatus::Aktif->value);
             }
 
             if ($request->filled('asrama')) {
                 $query->where('asrama', (string) $request->input('asrama'));
             }
 
             if ($request->filled('kamar')) {
                 $query->where('kamar', (string) $request->input('kamar'));
             }
 
             if ($request->filled('keyword') || $request->filled('q')) {
                 $kw = (string) ($request->input('keyword') ?? $request->input('q'));
                 $query->where(function ($q) use ($kw): void {
                     $q->where('nama', 'like', "%{$kw}%")
                         ->orWhere('no_induk', 'like', "%{$kw}%")
                         ->orWhere('no_rm', 'like', "%{$kw}%");
                 });
             }
         }
 
         $santris = $query->orderBy('nama', 'asc')->get();
         
         $pengaturan = null;
         try {
             $pengaturan = Pengaturan::query()->first();
         } catch (\Throwable) {
         }
 
         return view('santri.cetak_kartu', [
             'santri' => null,
             'santris' => $santris,
             'total_kartu' => $santris->count(),
             'pengaturan' => $pengaturan,
         ]);
     }

    /**
     * Helper to generate unique SIS-YYYYMMDD-XXXX primary key.
     */
    protected function generateNextIdSantri(): string
    {
        return Santri::generateUniqueId();
    }
}
