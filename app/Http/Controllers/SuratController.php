<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreSuratRequest;
use App\Models\Pengaturan;
use App\Models\Santri;
use App\Models\Surat;
use App\Models\User;
use App\Services\SuratService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SuratController extends Controller
{
    public function __construct(
        protected SuratService $suratService
    ) {}

    /**
     * Display a listing of medical letters with filters and stats.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = Surat::query()->with(['santri', 'pembuat', 'penyetuju']);

        $jenisSurat = $request->input('jenis_surat');
        $status = $request->input('status');
        $search = trim((string) $request->input('q', ''));
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        if (! empty($jenisSurat)) {
            $query->where('jenis_surat', strtoupper((string) $jenisSurat));
        }

        if (! empty($status)) {
            $query->where('status', (string) $status);
        }

        if ($search !== '') {
            $query->where(function ($sub) use ($search): void {
                $sub->where('no_surat', 'like', "%{$search}%")
                    ->orWhere('diagnosis', 'like', "%{$search}%")
                    ->orWhere('tujuan_rujukan', 'like', "%{$search}%")
                    ->orWhere('nama_penanggung_jawab', 'like', "%{$search}%")
                    ->orWhereHas('santri', function ($q) use ($search): void {
                        $q->where('nama', 'like', "%{$search}%")
                            ->orWhere('no_rm', 'like', "%{$search}%")
                            ->orWhere('no_induk', 'like', "%{$search}%")
                            ->orWhere('asrama', 'like', "%{$search}%")
                            ->orWhere('kamar', 'like', "%{$search}%");
                    });
            });
        }

        if (! empty($startDate) && ! empty($endDate)) {
            $query->whereBetween('tanggal_surat', [
                $startDate . ' 00:00:00',
                $endDate . ' 23:59:59',
            ]);
        }

        $suratList = $query->orderByDesc('id_surat')->paginate(15)->withQueryString();

        // Statistics
        $totalPulang = Surat::query()->where('jenis_surat', 'PULANG')->count();
        $totalRujuk = Surat::query()->where('jenis_surat', 'RUJUK')->count();
        $totalDraft = Surat::query()->where('status', 'DRAFT')->count();
        $totalDisetujui = Surat::query()->whereIn('status', ['DISETUJUI', 'DICETAK'])->count();

        if ($request->expectsJson() && ! $request->acceptsHtml()) {
            return response()->json([
                'status' => true,
                'data' => $suratList->items(),
                'meta' => [
                    'current_page' => $suratList->currentPage(),
                    'total' => $suratList->total(),
                    'total_pulang' => $totalPulang,
                    'total_rujuk' => $totalRujuk,
                    'total_draft' => $totalDraft,
                    'total_disetujui' => $totalDisetujui,
                ],
            ]);
        }

        return view('surat.index', [
            'suratList' => $suratList,
            'totalPulang' => $totalPulang,
            'totalRujuk' => $totalRujuk,
            'totalDraft' => $totalDraft,
            'totalDisetujui' => $totalDisetujui,
            'jenisSuratFilter' => $jenisSurat,
            'statusFilter' => $status,
            'searchQuery' => $search,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }

    /**
     * Show form to issue a new medical letter.
     */
    public function create(Request $request): View
    {
        $santriId = $request->input('santri_id');
        $selectedSantri = ! empty($santriId) ? Santri::where('id_santri', $santriId)->first() : null;
        $santriList = Santri::query()->orderBy('nama')->limit(100)->get();

        return view('surat.create', [
            'selectedSantri' => $selectedSantri,
            'santriList' => $santriList,
            'jenisSuratDefault' => $request->input('jenis', 'PULANG'),
        ]);
    }

    /**
     * Issue a new medical letter (sick leave or hospital referral).
     */
    public function store(StoreSuratRequest $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var array{
         *     id_santri: string,
         *     jenis_surat: string,
         *     asal_data?: string|null,
         *     id_pemeriksaan?: int|null,
         *     id_rawat_inap?: int|null,
         *     tujuan_rujukan?: string|null,
         *     tujuan?: string|null,
         *     diagnosis?: string|null,
         *     isi_surat?: string|null,
         *     nama_penanggung_jawab?: string|null,
         *     no_wa?: string|null,
         *     tanggal_mulai?: string|null,
         *     tanggal_selesai?: string|null,
         *     lama_hari?: int|null
         * } $validated */
        $validated = $request->validated();

        $surat = $this->suratService->buatSurat($validated, $user);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Surat berhasil diterbitkan.',
                'data' => $surat,
            ], 201);
        }

        return redirect()->route('surat.show', $surat->id_surat)
            ->with('success', "Surat {$surat->jenis_surat} ({$surat->no_surat}) berhasil dibuat.");
    }

    /**
     * Display the specified medical letter.
     */
    public function show(Request $request, int $id): View|JsonResponse
    {
        /** @var Surat $surat */
        $surat = Surat::query()
            ->with(['santri', 'pemeriksaan', 'rawatInap', 'pembuat', 'penyetuju'])
            ->findOrFail($id);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'data' => $surat,
            ]);
        }

        return view('surat.show', [
            'surat' => $surat,
        ]);
    }

    /**
     * Show form for editing draft medical letter.
     */
    public function edit(int $id): View|RedirectResponse
    {
        /** @var Surat $surat */
        $surat = Surat::query()->with('santri')->findOrFail($id);

        if ($surat->status !== 'DRAFT') {
            return redirect()->route('surat.show', $id)
                ->with('error', 'Hanya surat dengan status DRAFT yang dapat diedit.');
        }

        return view('surat.edit', [
            'surat' => $surat,
            'santri' => $surat->santri,
        ]);
    }

    /**
     * Update draft medical letter.
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'jenis_surat' => ['required', 'string', 'in:PULANG,RUJUK'],
            'tujuan_rujukan' => ['nullable', 'string', 'max:200'],
            'tujuan' => ['nullable', 'string', 'max:200'],
            'diagnosis' => ['nullable', 'string'],
            'diagnosa' => ['nullable', 'string'],
            'isi_surat' => ['nullable', 'string'],
            'nama_penanggung_jawab' => ['nullable', 'string', 'max:150'],
            'no_wa' => ['nullable', 'string', 'max:30'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'required_if:jenis_surat,PULANG', 'date', 'after_or_equal:tanggal_mulai'],
            'lama_hari' => ['nullable', 'integer', 'min:1'],
        ], [
            'tanggal_selesai.required_if' => 'Tanggal selesai wajib dipilih untuk surat izin pulang.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $surat = $this->suratService->updateSurat($id, $validated, $user);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Data surat medis berhasil diperbarui.',
                'data' => $surat,
            ]);
        }

        return redirect()->route('surat.show', $id)
            ->with('success', 'Data surat medis berhasil diperbarui.');
    }

    /**
     * Approve official medical letter.
     */
    public function approve(Request $request, int $id): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var Surat $suratModel */
        $suratModel = Surat::query()->findOrFail($id);

        $roleRaw = is_object($user->role) ? $user->role->value : (string) $user->role;
        $role = strtolower(trim($roleRaw));
        $isSuperAdmin = in_array($role, ['admin', 'superadmin', 'super_admin'], true);

        $isRujuk = in_array(strtoupper((string) $suratModel->jenis_surat), ['RUJUK', 'RUJUKAN'], true);
        $isPulang = in_array(strtoupper((string) $suratModel->jenis_surat), ['PULANG', 'IZIN_PULANG'], true);

        if ($isRujuk && ! in_array($role, ['dokter', 'perawat'], true) && ! $isSuperAdmin) {
            abort(403, 'Surat Rujukan hanya dapat disetujui oleh Dokter atau Perawat.');
        }

        if ($isPulang && ! in_array($role, ['pengurus', 'perawat', 'dokter'], true) && ! $isSuperAdmin) {
            abort(403, 'Surat Izin Pulang hanya dapat disetujui oleh Pengurus, Perawat, atau Dokter.');
        }

        $surat = $this->suratService->approveSurat($id, $user);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Surat berhasil disetujui / di-ACC.',
                'data' => $surat,
            ]);
        }

        return redirect()->route('surat.show', $id)
            ->with('success', "Surat {$surat->no_surat} telah resmi disetujui.");
    }

    /**
     * Render official print-ready template for medical letter with clinic letterhead.
     */
    public function cetak(Request $request, int $id): View|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $payload = $this->suratService->cetakSurat($id, $user);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Payload cetak surat siap dicetak.',
                'data' => $payload,
            ]);
        }

        return view('surat.cetak', [
            'surat' => $payload['surat'],
            'klinik' => $payload['klinik'],
            'kopSurat' => $payload['kop_surat'],
        ]);
    }

    /**
     * Cancel the specified medical letter.
     */
    public function batal(Request $request, int $id): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $surat = $this->suratService->batalSurat($id, $user);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => "Surat {$surat->no_surat} berhasil dibatalkan.",
                'data' => $surat,
            ]);
        }

        return redirect()->route('surat.index')
            ->with('success', "Surat {$surat->no_surat} berhasil dibatalkan.");
    }

    /**
     * Cancel/delete the specified medical letter.
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        return $this->batal($request, $id);
    }
}
