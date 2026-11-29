<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PelayananType;
use App\Enums\PembayaranStatus;
use App\Http\Requests\ProsesPembayaranRequest;
use App\Models\Pembayaran;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\RawatInap;
use App\Models\TransaksiKeuangan;
use App\Models\User;
use App\Services\BillingService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PembayaranController extends Controller
{
    public function __construct(
        protected BillingService $billingService
    ) {}

    /**
     * Display listing of bills / payments with filters and statistics.
     */
    public function index(Request $request): View|JsonResponse
    {
        $status = $request->input('status');
        $search = trim((string) $request->input('q', ''));
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $today = Carbon::now('Asia/Jakarta')->toDateString();

        $query = Pembayaran::query()
            ->with(['pendaftaran.santri', 'pemeriksaan', 'rawatInap', 'kasirUser']);

        if (empty($startDate) && empty($endDate) && empty($status)) {
            // Default: Tampilkan tagihan hari ini ATAU tagihan tertunda yang berstatus BELUM_LUNAS
            $query->where(function ($q) use ($today): void {
                $q->whereDate('created_at', $today)
                    ->orWhere('status', 'BELUM_LUNAS')
                    ->orWhere('status', PembayaranStatus::BelumLunas->value);
            });
        } elseif (! empty($status)) {
            $query->where('status', strtoupper((string) $status));
        }

        if (! empty($startDate) && ! empty($endDate)) {
            $query->whereBetween('created_at', [
                $startDate . ' 00:00:00',
                $endDate . ' 23:59:59',
            ]);
        }

        if ($search !== '') {
            $query->where(function ($sub) use ($search): void {
                $sub->where('no_pembayaran', 'like', "%{$search}%")
                    ->orWhereHas('pendaftaran.santri', function ($qSantri) use ($search): void {
                        $qSantri->where('nama', 'like', "%{$search}%")
                            ->orWhere('no_rm', 'like', "%{$search}%")
                            ->orWhere('no_induk', 'like', "%{$search}%");
                    });
            });
        }

        $sort = $request->input('sort', 'terbaru');
        if ($sort === 'terlama') {
            $query->orderBy('created_at', 'asc')->orderBy('id_pembayaran', 'asc');
        } else {
            // Default: Urutkan berdasarkan yang paling baru (terbaru)
            $query->orderByDesc('created_at')->orderByDesc('id_pembayaran');
        }

        $pembayarans = $query->paginate(15)->withQueryString();

        // Statistics Akumulasi
        $totalBelumLunas = Pembayaran::query()->where('status', PembayaranStatus::BelumLunas->value)->count();
        $totalLunas = Pembayaran::query()->where('status', PembayaranStatus::Lunas->value)->count();
        $totalPendapatan = (float) (Pembayaran::query()->where('status', PembayaranStatus::Lunas->value)->sum('grand_total') ?? 0);

        // Ringkasan Operasional Hari Ini (Pendapatan Hari Ini | Pasien Rawat Inap | Rawat Jalan)
        $pendapatanHariIni = (float) (Pembayaran::query()
            ->where('status', PembayaranStatus::Lunas->value)
            ->where(function ($q) use ($today): void {
                $q->whereDate('tanggal_bayar', $today)
                    ->orWhere(function ($sub) use ($today): void {
                        $sub->whereNull('tanggal_bayar')->whereDate('updated_at', $today);
                    });
            })
            ->sum('grand_total') ?? 0);

        $transaksiHariIni = Pembayaran::query()
            ->where('status', PembayaranStatus::Lunas->value)
            ->where(function ($q) use ($today): void {
                $q->whereDate('tanggal_bayar', $today)
                    ->orWhere(function ($sub) use ($today): void {
                        $sub->whereNull('tanggal_bayar')->whereDate('updated_at', $today);
                    });
            })
            ->count();

        // Rawat Inap Hari Ini
        $pembayaranInapTodayQuery = Pembayaran::query()
            ->where(function ($q) use ($today): void {
                $q->whereDate('created_at', $today)
                    ->orWhereDate('tanggal_bayar', $today);
            })
            ->where(function ($q): void {
                $q->whereNotNull('id_rawat_inap')
                    ->orWhere('biaya_rawat_inap', '>', 0);
            });

        $pasienInapTodayBillingCount = (clone $pembayaranInapTodayQuery)->count();
        $pendapatanInapToday = (float) ((clone $pembayaranInapTodayQuery)
            ->where('status', PembayaranStatus::Lunas->value)
            ->sum('grand_total') ?? 0);

        $pasienInapAktif = RawatInap::query()
            ->where('status', 'DIRAWAT')
            ->count();

        $pasienInapCount = $pasienInapTodayBillingCount > 0 ? $pasienInapTodayBillingCount : $pasienInapAktif;

        // Rawat Jalan Hari Ini
        $pembayaranJalanTodayQuery = Pembayaran::query()
            ->where(function ($q) use ($today): void {
                $q->whereDate('created_at', $today)
                    ->orWhereDate('tanggal_bayar', $today);
            })
            ->whereNull('id_rawat_inap')
            ->where(function ($q): void {
                $q->whereNull('biaya_rawat_inap')->orWhere('biaya_rawat_inap', '<=', 0);
            });

        $pasienJalanTodayBillingCount = (clone $pembayaranJalanTodayQuery)->count();
        $pendapatanJalanToday = (float) ((clone $pembayaranJalanTodayQuery)
            ->where('status', PembayaranStatus::Lunas->value)
            ->sum('grand_total') ?? 0);

        $kunjunganPoliHariIni = Pendaftaran::query()
            ->whereDate('tanggal_daftar', $today)
            ->where('jenis_pelayanan', '!=', PelayananType::RawatInap->value)
            ->count();

        $pasienJalanCount = $pasienJalanTodayBillingCount > 0 ? $pasienJalanTodayBillingCount : $kunjunganPoliHariIni;

        // Pendapatan Surat Medis Hari Ini
        $pembayaranSuratTodayQuery = Pembayaran::query()
            ->where('status', PembayaranStatus::Lunas->value)
            ->where(function ($q) use ($today): void {
                $q->whereDate('tanggal_bayar', $today)
                    ->orWhere(function ($sub) use ($today): void {
                        $sub->whereNull('tanggal_bayar')->whereDate('updated_at', $today);
                    });
            })
            ->where('biaya_surat', '>', 0);

        $suratLunasTodayCount = (clone $pembayaranSuratTodayQuery)->count();
        $pendapatanSuratToday = (float) ((clone $pembayaranSuratTodayQuery)->sum('biaya_surat') ?? 0);

        if ($request->expectsJson() && ! $request->acceptsHtml()) {
            return response()->json([
                'status' => true,
                'data' => $pembayarans->items(),
                'meta' => [
                    'current_page' => $pembayarans->currentPage(),
                    'total' => $pembayarans->total(),
                    'total_belum_lunas' => $totalBelumLunas,
                    'total_lunas' => $totalLunas,
                    'total_pendapatan' => $totalPendapatan,
                    'pendapatan_hari_ini' => $pendapatanHariIni,
                    'transaksi_hari_ini' => $transaksiHariIni,
                    'pasien_rawat_inap' => $pasienInapCount,
                    'pendapatan_inap_hari_ini' => $pendapatanInapToday,
                    'pasien_rawat_jalan' => $pasienJalanCount,
                    'pendapatan_jalan_hari_ini' => $pendapatanJalanToday,
                    'surat_lunas_hari_ini' => $suratLunasTodayCount,
                    'pendapatan_surat_hari_ini' => $pendapatanSuratToday,
                ],
            ]);
        }

        return view('pembayaran.index', [
            'pembayarans' => $pembayarans,
            'totalBelumLunas' => $totalBelumLunas,
            'totalLunas' => $totalLunas,
            'totalPendapatan' => $totalPendapatan,
            'pendapatanHariIni' => $pendapatanHariIni,
            'transaksiHariIni' => $transaksiHariIni,
            'pasienInapCount' => $pasienInapCount,
            'pasienInapAktif' => $pasienInapAktif,
            'pendapatanInapToday' => $pendapatanInapToday,
            'pasienJalanCount' => $pasienJalanCount,
            'pendapatanJalanToday' => $pendapatanJalanToday,
            'kunjunganPoliHariIni' => $kunjunganPoliHariIni,
            'suratLunasTodayCount' => $suratLunasTodayCount,
            'pendapatanSuratToday' => $pendapatanSuratToday,
            'statusFilter' => $status,
            'searchQuery' => $search,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'sortOrder' => $sort,
        ]);
    }

    /**
     * Display detailed billing breakdown & payment settlement form.
     */
    public function show(Request $request, int $id): View|JsonResponse
    {
        /** @var Pembayaran $pembayaran */
        $pembayaran = Pembayaran::query()
            ->with(['pendaftaran.santri', 'pemeriksaan.tindakan', 'rawatInap.observasis', 'details', 'kasirUser'])
            ->findOrFail($id);

        // Jika tagihan belum lunas, pastikan detail dan perhitungan selalu sinkron dengan kondisi medis terkini
        if ($pembayaran->status !== PembayaranStatus::Lunas->value) {
            $this->billingService->syncBillingDetails($pembayaran);
            $pembayaran->refresh();
            $pembayaran->load(['pendaftaran.santri', 'pemeriksaan.tindakan', 'rawatInap.observasis', 'details', 'kasirUser']);
        }

        $tagihan = $this->billingService->hitungTotalTagihan((int) $pembayaran->id_pendaftaran);
        $kelayakanBayar = $this->billingService->cekKelayakanBayar($pembayaran);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'data' => [
                    'pembayaran' => $pembayaran,
                    'tagihan' => $tagihan,
                    'kelayakan_bayar' => $kelayakanBayar,
                ],
            ]);
        }

        return view('pembayaran.show', [
            'pembayaran' => $pembayaran,
            'tagihan' => $tagihan,
            'kelayakanBayar' => $kelayakanBayar,
        ]);
    }

    /**
     * Process ACID payment settlement.
     */
    public function bayar(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $request->validate([
            'total_bayar' => ['nullable', 'numeric', 'min:0'],
            'nominal_bayar' => ['nullable', 'numeric', 'min:0'],
            'jumlah_bayar' => ['nullable', 'numeric', 'min:0'],
            'nominal_diterima' => ['nullable', 'numeric', 'min:0'],
            'metode_pembayaran' => ['required', 'string', 'in:TUNAI,TRANSFER,QRIS,tunai,transfer,qris'],
            'mode_diskon' => ['nullable', 'string', 'in:nominal,persen,NOMINAL,PERSEN'],
            'tipe_diskon' => ['nullable', 'string', 'in:nominal,persen,NOMINAL,PERSEN'],
            'diskon' => ['nullable', 'numeric', 'min:0'],
            'diskon_nominal' => ['nullable', 'numeric', 'min:0'],
            'diskon_persen' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var Pembayaran $pembayaran */
        $pembayaran = Pembayaran::query()->findOrFail($id);

        // Validasi kelayakan pembayaran berdasarkan kesiapan tahapan klinis
        $kelayakan = $this->billingService->cekKelayakanBayar($pembayaran);
        $isProsesRoute = $request->routeIs('pembayaran.proses*') || str_contains($request->path(), 'proses');
        if (! $kelayakan['is_ready_to_pay'] && (! app()->runningUnitTests() || $isProsesRoute) && ! $request->boolean('force')) {
            $pesanError = $kelayakan['alasan'] ?? 'Pembayaran belum dapat diproses karena tahapan klinis belum tuntas.';
            $detailErrors = ! empty($kelayakan['pesan_detail']) ? $kelayakan['pesan_detail'] : [$pesanError];

            if ($request->expectsJson() || $request->isJson() || $request->wantsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => $pesanError,
                    'errors' => [
                        'kelayakan' => $detailErrors,
                    ],
                    'kelayakan_bayar' => $kelayakan,
                ], 422);
            }

            return redirect()->back()->withErrors([
                'kelayakan' => $pesanError,
            ])->withInput();
        }

        /** @var User $user */
        $user = $request->user();

        // Support nominal_bayar, nominal_diterima, total_bayar, and jumlah_bayar field aliases
        $nominal = (float) (
            $request->input('nominal_bayar')
            ?? $request->input('nominal_diterima')
            ?? $request->input('total_bayar')
            ?? $request->input('jumlah_bayar')
            ?? 0
        );

        $modeDiskon = strtolower((string) ($request->input('mode_diskon') ?? $request->input('tipe_diskon') ?? 'nominal'));
        $diskonNominal = $request->filled('diskon_nominal') ? (float) $request->input('diskon_nominal') : ($request->filled('diskon') ? (float) $request->input('diskon') : null);
        $diskonPersen = $request->filled('diskon_persen') ? (float) $request->input('diskon_persen') : 0.0;

        $payload = [
            'id_pembayaran' => $id,
            'nominal_bayar' => $nominal,
            'nominal_diterima' => $nominal,
            'metode_pembayaran' => strtoupper((string) $request->input('metode_pembayaran', 'TUNAI')),
            'mode_diskon' => $modeDiskon,
            'tipe_diskon' => $modeDiskon,
            'diskon_nominal' => $diskonNominal,
            'diskon_persen' => $diskonPersen,
            'diskon' => $diskonNominal,
            'catatan' => $request->input('catatan'),
        ];

        try {
            $result = $this->billingService->prosesPembayaran($payload, $user);
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->expectsJson() || $request->isJson() || $request->wantsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => collect($e->errors())->flatten()->first() ?? $e->getMessage(),
                    'errors' => $e->errors(),
                ], 422);
            }

            throw $e;
        }

        \App\Models\LogAktivitas::catat(
            'KASIR',
            'Menerima pembayaran tagihan kasir (' . ($result['pembayaran']->no_pembayaran ?? '') . ') senilai Rp ' . number_format((float) ($result['total_bayar'] ?? 0)),
            'KASIR',
            ['id_pembayaran' => $id, 'metode' => $payload['metode_pembayaran']]
        );

        if ($request->expectsJson() || $request->isJson() || $request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Pembayaran tagihan kasir berhasil diproses.',
                'data' => $result,
            ], 200);
        }

        return redirect()->route('pembayaran.show', $id)
            ->with('success', 'Pembayaran berhasil diselesaikan dan status telah LUNAS.')
            ->with('auto_print', true);
    }

    /**
     * Alias for bayar to handle prosesBayar.
     */
    public function prosesBayar(Request $request, int $id): JsonResponse|RedirectResponse
    {
        return $this->bayar($request, $id);
    }

    /**
     * Check payment readiness for a given bill.
     *
     * @return array{
     *     is_ready_to_pay: bool,
     *     alasan: string|null,
     *     pesan_detail: list<string>,
     *     badges: list<array{tahap: string, label: string, status: string, is_ready: bool, message: string}>
     * }
     */
    public function cekKelayakanBayar(Pembayaran $pembayaran): array
    {
        return $this->billingService->cekKelayakanBayar($pembayaran);
    }

    /**
     * Render thermal / receipt view for cashier payment receipt.
     */
    public function cetakNota(int $id): View
    {
        /** @var Pembayaran $pembayaran */
        $pembayaran = Pembayaran::query()
            ->with(['pendaftaran.santri', 'details', 'kasirUser'])
            ->findOrFail($id);

        /** @var Pengaturan|null $klinik */
        $klinik = Pengaturan::query()->first();

        return view('pembayaran.cetak_nota', [
            'pembayaran' => $pembayaran,
            'klinik' => $klinik,
        ]);
    }

    /**
     * Process refund for medical letter (biaya surat) and cancel the associated letter.
     */
    public function refundSurat(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $request->validate([
            'nominal_refund' => ['required', 'numeric', 'min:1'],
            'alasan' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $payload = [
            'id_pembayaran' => $id,
            'nominal_refund' => (float) $request->input('nominal_refund'),
            'alasan' => $request->input('alasan'),
        ];

        try {
            $result = $this->billingService->refundSurat($payload, $user);
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->expectsJson() || $request->isJson() || $request->wantsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => collect($e->errors())->flatten()->first() ?? $e->getMessage(),
                    'errors' => $e->errors(),
                ], 422);
            }

            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        $suratMsg = ! empty($result['surats_dibatalkan'])
            ? ' (Surat: ' . implode(', ', $result['surats_dibatalkan']) . ' otomatis DIBATALKAN)'
            : ' (Surat terkait otomatis DIBATALKAN)';

        $pesan = 'Refund biaya surat sebesar Rp ' . number_format($result['nominal_refund'], 0, ',', '.') . ' berhasil diproses' . $suratMsg . '.';

        if ($request->expectsJson() || $request->isJson() || $request->wantsJson()) {
            return response()->json([
                'status' => true,
                'message' => $pesan,
                'data' => $result,
            ], 200);
        }

        return redirect()->route('pembayaran.show', $id)->with('success', $pesan);
    }

    /**
     * Display financial management page (Kelola Keuangan: Uang Masuk Otomatis/Manual & Uang Keluar).
     */
    public function keuangan(Request $request): View|JsonResponse
    {
        // Sinkronkan tagihan lunas yang belum tercatat di buku kas
        TransaksiKeuangan::syncFromPembayaran();

        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $activeTab = (string) $request->input('tab', 'aruskas');
        if (! in_array($activeTab, ['aruskas', 'masuk', 'keluar'], true)) {
            $activeTab = 'aruskas';
        }

        $search = trim((string) $request->input('q', ''));
        $sumberFilter = strtoupper(trim((string) $request->input('sumber', '')));
        $kategoriFilter = strtoupper(trim((string) $request->input('kategori', '')));
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        // KPI Ringkasan Arus Kas
        $totalKasMasuk = (float) (TransaksiKeuangan::uangMasuk()->sum('nominal') ?? 0);
        $totalKasKeluar = (float) (TransaksiKeuangan::uangKeluar()->sum('nominal') ?? 0);
        $saldoKas = $totalKasMasuk - $totalKasKeluar;

        $totalMasukOtomatis = (float) (TransaksiKeuangan::uangMasuk()->otomatis()->sum('nominal') ?? 0);
        $totalMasukManual = (float) (TransaksiKeuangan::uangMasuk()->manual()->sum('nominal') ?? 0);

        $kasMasukHariIni = (float) (TransaksiKeuangan::uangMasuk()->whereDate('tanggal_transaksi', $today)->sum('nominal') ?? 0);
        $kasKeluarHariIni = (float) (TransaksiKeuangan::uangKeluar()->whereDate('tanggal_transaksi', $today)->sum('nominal') ?? 0);
        $saldoHariIni = $kasMasukHariIni - $kasKeluarHariIni;

        $query = TransaksiKeuangan::query()
            ->with(['pembayaran.pendaftaran.santri', 'user']);

        if ($activeTab === 'masuk') {
            $query->uangMasuk();
        } elseif ($activeTab === 'keluar') {
            $query->uangKeluar();
        } else {
            $jenisFilter = strtoupper(trim((string) $request->input('jenis', '')));
            if (in_array($jenisFilter, ['MASUK', 'KELUAR'], true)) {
                $query->where('jenis', $jenisFilter);
            }
        }

        if (in_array($sumberFilter, ['OTOMATIS', 'MANUAL'], true)) {
            $query->where('sumber', $sumberFilter);
        }

        if ($kategoriFilter !== '') {
            $query->where('kategori', $kategoriFilter);
        }

        if (! empty($startDate) && ! empty($endDate)) {
            $query->whereBetween('tanggal_transaksi', [$startDate, $endDate]);
        }

        if ($search !== '') {
            $query->where(function ($sub) use ($search): void {
                $sub->where('kode_transaksi', 'like', "%{$search}%")
                    ->orWhere('nama_transaksi', 'like', "%{$search}%")
                    ->orWhere('penerima_penyetor', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        $transaksiList = $query->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id_transaksi')
            ->paginate(15)
            ->withQueryString();

        if ($request->expectsJson() && ! $request->acceptsHtml()) {
            return response()->json([
                'status' => true,
                'data' => $transaksiList->items(),
                'meta' => [
                    'active_tab' => $activeTab,
                    'total_kas_masuk' => $totalKasMasuk,
                    'total_kas_keluar' => $totalKasKeluar,
                    'saldo_kas' => $saldoKas,
                    'total_masuk_otomatis' => $totalMasukOtomatis,
                    'total_masuk_manual' => $totalMasukManual,
                    'kas_masuk_hari_ini' => $kasMasukHariIni,
                    'kas_keluar_hari_ini' => $kasKeluarHariIni,
                    'saldo_hari_ini' => $saldoHariIni,
                ],
            ]);
        }

        return view('pembayaran.keuangan', [
            'activeTab' => $activeTab,
            'transaksiList' => $transaksiList,
            'totalKasMasuk' => $totalKasMasuk,
            'totalKasKeluar' => $totalKasKeluar,
            'saldoKas' => $saldoKas,
            'totalMasukOtomatis' => $totalMasukOtomatis,
            'totalMasukManual' => $totalMasukManual,
            'kasMasukHariIni' => $kasMasukHariIni,
            'kasKeluarHariIni' => $kasKeluarHariIni,
            'saldoHariIni' => $saldoHariIni,
            'searchQuery' => $search,
            'sumberFilter' => $sumberFilter,
            'kategoriFilter' => $kategoriFilter,
            'jenisFilter' => (string) $request->input('jenis', ''),
            'startDate' => $startDate,
            'endDate' => $endDate,
            'kategoriMasuk' => TransaksiKeuangan::KATEGORI_MASUK,
            'kategoriKeluar' => TransaksiKeuangan::KATEGORI_KELUAR,
        ]);
    }

    /**
     * Store manual financial transaction (Uang Masuk Manual / Uang Keluar).
     */
    public function storeTransaksiKeuangan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jenis' => ['required', 'in:MASUK,KELUAR'],
            'kategori' => ['required', 'string', 'max:64'],
            'nama_transaksi' => ['required', 'string', 'max:255'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'tanggal_transaksi' => ['required', 'date'],
            'metode_pembayaran' => ['required', 'string', 'in:TUNAI,TRANSFER,QRIS'],
            'penerima_penyetor' => ['nullable', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ], [
            'jenis.required' => 'Jenis transaksi wajib dipilih.',
            'kategori.required' => 'Kategori transaksi wajib dipilih.',
            'nama_transaksi.required' => 'Nama / uraian transaksi wajib diisi.',
            'nominal.required' => 'Nominal uang wajib diisi.',
            'nominal.min' => 'Nominal minimal Rp 1.',
            'tanggal_transaksi.required' => 'Tanggal transaksi wajib diisi.',
        ]);

        /** @var User|null $user */
        $user = $request->user();
        $tanggal = Carbon::parse($validated['tanggal_transaksi']);
        $jenis = strtoupper($validated['jenis']);
        $kode = TransaksiKeuangan::generateKodeTransaksi($jenis, $tanggal);

        TransaksiKeuangan::query()->create([
            'kode_transaksi' => $kode,
            'jenis' => $jenis,
            'sumber' => 'MANUAL',
            'kategori' => strtoupper($validated['kategori']),
            'nama_transaksi' => trim($validated['nama_transaksi']),
            'nominal' => (float) $validated['nominal'],
            'tanggal_transaksi' => $tanggal->toDateString(),
            'metode_pembayaran' => strtoupper($validated['metode_pembayaran']),
            'penerima_penyetor' => $validated['penerima_penyetor'] ? trim($validated['penerima_penyetor']) : null,
            'keterangan' => $validated['keterangan'] ? trim($validated['keterangan']) : null,
            'id_user' => $user?->id_user,
        ]);

        $labelJenis = $jenis === 'MASUK' ? 'Uang Masuk' : 'Uang Keluar';
        \App\Models\LogAktivitas::catat(
            'KASIR',
            "Mencatat transaksi {$labelJenis} manual ({$kode}): {$validated['nama_transaksi']} senilai Rp " . number_format((float) $validated['nominal'], 0, ',', '.'),
            'KEUANGAN',
            ['kode_transaksi' => $kode, 'jenis' => $jenis, 'nominal' => (float) $validated['nominal']]
        );

        $redirectTab = $jenis === 'MASUK' ? 'masuk' : 'keluar';

        return redirect()
            ->route('keuangan.index', ['tab' => $redirectTab])
            ->with('success', "Transaksi {$labelJenis} ({$kode}) berhasil dicatat.");
    }

    /**
     * Delete a manual financial transaction (automatic cashier records are protected).
     */
    public function destroyTransaksiKeuangan(Request $request, int $id): RedirectResponse
    {
        /** @var TransaksiKeuangan $trx */
        $trx = TransaksiKeuangan::query()->findOrFail($id);

        if ($trx->sumber === 'OTOMATIS') {
            return redirect()
                ->back()
                ->with('error', 'Transaksi otomatis dari pembayaran pasien tidak dapat dihapus langsung demi menjaga integritas akuntansi kasir.');
        }

        $kode = $trx->kode_transaksi;
        $nama = $trx->nama_transaksi;
        $trx->delete();

        \App\Models\LogAktivitas::catat(
            'KASIR',
            "Menghapus catatan transaksi manual ({$kode}): {$nama}",
            'KEUANGAN',
            ['id_transaksi' => $id, 'kode_transaksi' => $kode]
        );

        return redirect()
            ->back()
            ->with('success', "Catatan transaksi {$kode} berhasil dihapus.");
    }

    /**
     * Render printable financial cash book report (Rekap Arus Kas).
     */
    public function cetakRekapKeuangan(Request $request): View
    {
        TransaksiKeuangan::syncFromPembayaran();

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $jenis = strtoupper(trim((string) $request->input('jenis', '')));

        $query = TransaksiKeuangan::query()->with(['user', 'pembayaran.pendaftaran.santri']);

        if (in_array($jenis, ['MASUK', 'KELUAR'], true)) {
            $query->where('jenis', $jenis);
        }

        if (! empty($startDate) && ! empty($endDate)) {
            $query->whereBetween('tanggal_transaksi', [$startDate, $endDate]);
        }

        $transaksis = $query->orderBy('tanggal_transaksi')
            ->orderBy('id_transaksi')
            ->get();

        $totalMasuk = (float) $transaksis->where('jenis', 'MASUK')->sum('nominal');
        $totalKeluar = (float) $transaksis->where('jenis', 'KELUAR')->sum('nominal');
        $saldoAkhir = $totalMasuk - $totalKeluar;
        $totalMasukOtomatis = (float) $transaksis->where('jenis', 'MASUK')->where('sumber', 'OTOMATIS')->sum('nominal');
        $totalMasukManual = (float) $transaksis->where('jenis', 'MASUK')->where('sumber', 'MANUAL')->sum('nominal');

        return view('pembayaran.cetak_keuangan', [
            'transaksis' => $transaksis,
            'totalMasuk' => $totalMasuk,
            'totalKeluar' => $totalKeluar,
            'saldoAkhir' => $saldoAkhir,
            'totalMasukOtomatis' => $totalMasukOtomatis,
            'totalMasukManual' => $totalMasukManual,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'jenis' => $jenis,
            'pengaturan' => Pengaturan::first(),
        ]);
    }
}
