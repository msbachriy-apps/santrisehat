<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PembayaranStatus;
use App\Enums\PendaftaranStatus;
use App\Models\Apotek;
use App\Models\Kamar;
use App\Models\LogAktivitas;
use App\Models\MasterKamar;
use App\Models\MasterObat;
use App\Models\MasterPenyakit;
use App\Models\MasterTindakan;
use App\Models\Pembayaran;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\RawatInap;
use App\Models\Santri;
use App\Models\StokMasuk;
use App\Models\Surat;
use App\Models\User;
use App\Services\BillingService;
use App\Services\InpatientService;
use App\Services\PharmacyService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function __construct(
        protected ?InpatientService $inpatientService = null,
        protected ?PharmacyService $pharmacyService = null,
        protected ?BillingService $billingService = null
    ) {
        $this->inpatientService = $inpatientService ?? app(InpatientService::class);
        $this->pharmacyService = $pharmacyService ?? app(PharmacyService::class);
        $this->billingService = $billingService ?? app(BillingService::class);
    }

    /**
     * Display the main clinical and administrative dashboard.
     */
    public function index(Request $request): View|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $today = Carbon::today('Asia/Jakarta')->toDateString();

        // 1. Determine User Role and Multi-Role Grouping
        $roleRaw = auth()->user()?->role instanceof \BackedEnum 
            ? auth()->user()->role->value 
            : (string) (auth()->user()?->role ?? ($user?->role?->value ?? ($user?->role ?? 'admin')));
        $role = strtolower(trim($roleRaw));

        // 2. Real-time Core Metrics (Shared Baseline)
        $totalPendaftaranHariIni = Pendaftaran::query()
            ->whereDate('tanggal_daftar', $today)
            ->count();

        $antreanPemeriksaanHariIni = Pendaftaran::query()
            ->whereDate('tanggal_daftar', $today)
            ->whereIn('status', [
                'MENUNGGU_PEMERIKSAAN',
                'MENUNGGU',
                PendaftaranStatus::MenungguPemeriksaan->value,
            ])
            ->count();

        $rawatInapAktif = RawatInap::query()
            ->where('status', 'DIRAWAT')
            ->count();

        $kasirMenunggu = Pembayaran::query()
            ->where('status', PembayaranStatus::BelumLunas->value)
            ->count();

        $obatKritisCount = MasterObat::query()
            ->whereColumn('stok', '<=', 'stok_minimum')
            ->where('status', 'AKTIF')
            ->count();

        $totalSantri = Santri::query()->count();

        // Initialize Role-Specific Activity Collections
        $antreanPoliList = collect();
        $pasienInapList = collect();
        $antreanResepList = collect();
        $antreanKasirSiapBayar = collect();
        $antreanPendaftaranList = collect();
        $santriPerluLengkap = collect();
        $santriBaruList = collect();
        $kamarList = collect();
        $logAktivitasTerbaru = collect();
        $suratTerbaru = collect();
        $obatKritisList = collect();
        $totalTindakan = 0;
        $totalPenyakit = 0;
        $totalLaporanKunjungan = 0;
        $sekolahSummaryList = collect();
        $asramaSummaryList = collect();
        $totalUangMasuk = 0.0;
        $transaksiLunas = 0;
        $siapBayar = 0;

        // 3. Multi-Role 6 Cards Mapping & Activity Data Gathering
        $cards = [];
        $viewPartial = 'dashboard.partials.activity_admin';

        switch ($role) {
            case 'admindata':
            case 'admin_data':
            case 'master_data':
            case 'admin_master':
                $roleGroup = 'admindata';

                $totalSantri = Santri::query()->where('status', 'AKTIF')->count();
                $tanpaRM = Santri::query()->where(function ($q): void {
                    $q->whereNull('no_rm')->orWhere('no_rm', '');
                })->count();
                $totalTindakan = MasterTindakan::query()->where('status', 'AKTIF')->count();
                $totalPenyakit = MasterPenyakit::query()->where('status', 'AKTIF')->count();
                $totalKamar = MasterKamar::query()->count();
                $totalLaporanKunjungan = Pendaftaran::query()->count();

                $cards = [
                    [
                        'label' => 'SANTRI AKTIF',
                        'value' => number_format($totalSantri),
                        'subtext' => 'Santri Terdaftar',
                        'color_text' => 'text-blue-600',
                        'bg_icon' => 'bg-blue-50 border border-blue-200/70',
                        'color_icon' => 'text-blue-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>',
                    ],
                    [
                        'label' => 'BELUM ADA RM',
                        'value' => number_format($tanpaRM),
                        'subtext' => 'Perlu Generate RM',
                        'color_text' => 'text-amber-600',
                        'bg_icon' => 'bg-amber-50 border border-amber-200/70',
                        'color_icon' => 'text-amber-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
                    ],
                    [
                        'label' => 'MASTER TINDAKAN',
                        'value' => number_format($totalTindakan),
                        'subtext' => 'Tarif Prosedur Medis',
                        'color_text' => 'text-emerald-600',
                        'bg_icon' => 'bg-emerald-50 border border-emerald-200/70',
                        'color_icon' => 'text-emerald-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
                    ],
                    [
                        'label' => 'MASTER PENYAKIT',
                        'value' => number_format($totalPenyakit),
                        'subtext' => 'Diagnosa ICD-10',
                        'color_text' => 'text-indigo-600',
                        'bg_icon' => 'bg-indigo-50 border border-indigo-200/70',
                        'color_icon' => 'text-indigo-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
                    ],
                    [
                        'label' => 'KAMAR ASRAMA',
                        'value' => number_format($totalKamar),
                        'subtext' => 'Distribusi Bangsal',
                        'color_text' => 'text-purple-600',
                        'bg_icon' => 'bg-purple-50 border border-purple-200/70',
                        'color_icon' => 'text-purple-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>',
                    ],
                    [
                        'label' => 'REKAP LAPORAN',
                        'value' => number_format($totalLaporanKunjungan),
                        'subtext' => 'Total Riwayat Pelayanan',
                        'color_text' => 'text-slate-600',
                        'bg_icon' => 'bg-slate-100 border border-slate-200/70',
                        'color_icon' => 'text-slate-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>',
                    ],
                ];

                $santriPerluLengkap = Santri::query()
                    ->where(function ($q): void {
                        $q->whereNull('no_rm')
                            ->orWhere('no_rm', '')
                            ->orWhereNull('kamar')
                            ->orWhere('kamar', '')
                            ->orWhereNull('no_induk')
                            ->orWhere('no_induk', '');
                    })
                    ->orderByDesc('created_at')
                    ->limit(10)
                    ->get();

                $santriBaruList = Santri::query()
                    ->orderByDesc('created_at')
                    ->limit(10)
                    ->get();

                $kamarList = MasterKamar::query()
                    ->orderBy('nama_kamar', 'asc')
                    ->limit(10)
                    ->get();

                $sekolahSummaryList = DB::table('santri')
                    ->where('status', 'AKTIF')
                    ->whereNull('deleted_at')
                    ->selectRaw('COALESCE(NULLIF(TRIM(sekolah), ""), "Belum Ditentukan") as nama_sekolah, COUNT(*) as jumlah_santri')
                    ->groupBy(DB::raw('COALESCE(NULLIF(TRIM(sekolah), ""), "Belum Ditentukan")'))
                    ->orderByDesc('jumlah_santri')
                    ->get();

                $asramaSummaryList = DB::table('santri')
                    ->where('status', 'AKTIF')
                    ->whereNull('deleted_at')
                    ->selectRaw('COALESCE(NULLIF(TRIM(asrama), ""), "Belum Ditentukan") as nama_asrama, COUNT(*) as jumlah_santri')
                    ->groupBy(DB::raw('COALESCE(NULLIF(TRIM(asrama), ""), "Belum Ditentukan")'))
                    ->orderByDesc('jumlah_santri')
                    ->get();

                $viewPartial = 'dashboard.partials.activity_admindata';
                break;

            case 'pendaftaran':
            case 'fo':
            case 'front_office':
                $roleGroup = 'pendaftaran';

                // 1. Metrik Pendaftaran Pasien Masuk
                $daftarHariIni = Pendaftaran::query()
                    ->whereDate('tanggal_daftar', $today)
                    ->count();

                $antreanPoli = Pendaftaran::query()
                    ->whereDate('tanggal_daftar', $today)
                    ->whereIn('status', [
                        'MENUNGGU',
                        'MENUNGGU_PEMERIKSAAN',
                        PendaftaranStatus::MenungguPemeriksaan->value,
                    ])
                    ->count();

                $diperiksa = Pendaftaran::query()
                    ->whereDate('tanggal_daftar', $today)
                    ->where('status', 'DIPERIKSA')
                    ->count();

                // 2. Metrik Kasir & Pembayaran untuk Front Office
                $unpaidBills = Pembayaran::query()
                    ->where('status', PembayaranStatus::BelumLunas->value)
                    ->with(['pendaftaran.santri', 'pemeriksaan.apoteks', 'rawatInap', 'details'])
                    ->orderBy('id_pembayaran', 'asc')
                    ->get();

                $siapBayarList = collect();
                $menungguKlinisCount = 0;

                foreach ($unpaidBills as $bill) {
                    $kelayakan = $this->billingService->cekKelayakanBayar($bill);
                    if ($kelayakan['is_ready_to_pay']) {
                        $siapBayarList->push($bill);
                    } else {
                        $menungguKlinisCount++;
                    }
                }

                $siapBayar = $siapBayarList->count();
                $menungguKlinis = $menungguKlinisCount;
                $totalBelumLunas = $unpaidBills->count();
                $antreanKasirSiapBayar = $siapBayarList->take(10);

                $transaksiLunas = Pembayaran::query()
                    ->where('status', PembayaranStatus::Lunas->value)
                    ->where(function ($q) use ($today): void {
                        $q->whereDate('tanggal_bayar', $today)
                            ->orWhereDate('updated_at', $today);
                    })
                    ->count();

                $totalUangMasuk = (float) (Pembayaran::query()
                    ->where('status', PembayaranStatus::Lunas->value)
                    ->where(function ($q) use ($today): void {
                        $q->whereDate('tanggal_bayar', $today)
                            ->orWhereDate('updated_at', $today);
                    })
                    ->sum('grand_total') ?? 0);

                // 3. Susunan 6 Kartu Cepat Front Office (3 Pendaftaran + 3 Pembayaran)
                $cards = [
                    [
                        'label' => 'DAFTAR HARI INI',
                        'value' => number_format($daftarHariIni),
                        'subtext' => 'Registrasi Pasien',
                        'color_text' => 'text-blue-600',
                        'bg_icon' => 'bg-blue-50 border border-blue-200/70',
                        'color_icon' => 'text-blue-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>',
                    ],
                    [
                        'label' => 'ANTREAN MENUNGGU',
                        'value' => number_format($antreanPoli),
                        'subtext' => 'Di Ruang Tunggu',
                        'color_text' => 'text-amber-600',
                        'bg_icon' => 'bg-amber-50 border border-amber-200/70',
                        'color_icon' => 'text-amber-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
                    ],
                    [
                        'label' => 'SEDANG DIPERIKSA',
                        'value' => number_format($diperiksa),
                        'subtext' => 'Di Ruang Periksa',
                        'color_text' => 'text-purple-600',
                        'bg_icon' => 'bg-purple-50 border border-purple-200/70',
                        'color_icon' => 'text-purple-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>',
                    ],
                    [
                        'label' => 'SIAP DIBAYAR',
                        'value' => number_format($siapBayar),
                        'subtext' => 'Siap Dilunasi Kasir',
                        'color_text' => 'text-emerald-600',
                        'bg_icon' => 'bg-emerald-50 border border-emerald-200/70',
                        'color_icon' => 'text-emerald-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
                    ],
                    [
                        'label' => 'TRANSAKSI LUNAS',
                        'value' => number_format($transaksiLunas),
                        'subtext' => 'Pembayaran Tuntas',
                        'color_text' => 'text-teal-600',
                        'bg_icon' => 'bg-teal-50 border border-teal-200/70',
                        'color_icon' => 'text-teal-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>',
                    ],
                    [
                        'label' => 'PENDAPATAN HARI INI',
                        'value' => 'Rp ' . number_format($totalUangMasuk),
                        'subtext' => 'Total Kas Masuk',
                        'color_text' => 'text-indigo-600',
                        'bg_icon' => 'bg-indigo-50 border border-indigo-200/70',
                        'color_icon' => 'text-indigo-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>',
                    ],
                ];

                $antreanPendaftaranList = Pendaftaran::query()
                    ->with(['santri'])
                    ->whereDate('tanggal_daftar', $today)
                    ->orderByDesc('id_pendaftaran')
                    ->limit(10)
                    ->get();

                $viewPartial = 'dashboard.partials.activity_pendaftaran';
                break;

            case 'dokter':
            case 'perawat':
            case 'medis':
                $roleGroup = 'medis';

                $antreanPoli = Pendaftaran::query()
                    ->where(function ($q) use ($today): void {
                        $q->whereDate('tanggal_daftar', $today)
                            ->orWhereDate('created_at', $today);
                    })
                    ->whereIn('status', [
                        'MENUNGGU',
                        'MENUNGGU_PEMERIKSAAN',
                        PendaftaranStatus::MenungguPemeriksaan->value,
                    ])
                    ->where('jenis_pelayanan', '!=', 'RAWAT_INAP')
                    ->count();

                $sedangDiperiksa = Pendaftaran::query()
                    ->where(function ($q) use ($today): void {
                        $q->whereDate('tanggal_daftar', $today)
                            ->orWhereDate('created_at', $today);
                    })
                    ->where('status', 'DIPERIKSA')
                    ->where('jenis_pelayanan', '!=', 'RAWAT_INAP')
                    ->count();

                $pasienInap = $rawatInapAktif;

                $monitoringKamar = $this->inpatientService->getMonitoringKamar();
                $bedTersedia = (int) ($monitoringKamar['summary']['tersedia'] ?? 0);

                $perluObservasi = RawatInap::query()
                    ->where('status', 'DIRAWAT')
                    ->whereDoesntHave('observasis', function ($q) use ($today): void {
                        $q->whereDate('tanggal_observasi', $today);
                    })
                    ->count();

                $selesaiHariIni = Pemeriksaan::query()
                    ->whereDate('tanggal_pemeriksaan', $today)
                    ->count();

                $cards = [
                    [
                        'label' => 'ANTREAN POLI',
                        'value' => number_format($antreanPoli),
                        'subtext' => 'Menunggu Periksa',
                        'color_text' => 'text-blue-600',
                        'bg_icon' => 'bg-blue-50 border border-blue-200/70',
                        'color_icon' => 'text-blue-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>',
                    ],
                    [
                        'label' => 'SEDANG DIPERIKSA',
                        'value' => number_format($sedangDiperiksa),
                        'subtext' => 'Pemeriksaan Aktif',
                        'color_text' => 'text-amber-600',
                        'bg_icon' => 'bg-amber-50 border border-amber-200/70',
                        'color_icon' => 'text-amber-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>',
                    ],
                    [
                        'label' => 'PASIEN DIRAWAT',
                        'value' => number_format($pasienInap),
                        'subtext' => 'Bed Terisi',
                        'color_text' => 'text-indigo-600',
                        'bg_icon' => 'bg-indigo-50 border border-indigo-200/70',
                        'color_icon' => 'text-indigo-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>',
                    ],
                    [
                        'label' => 'BED TERSEDIA',
                        'value' => number_format($bedTersedia),
                        'subtext' => 'Kapasitas Kosong',
                        'color_text' => 'text-emerald-600',
                        'bg_icon' => 'bg-emerald-50 border border-emerald-200/70',
                        'color_icon' => 'text-emerald-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
                    ],
                    [
                        'label' => 'PERLU OBSERVASI',
                        'value' => number_format($perluObservasi),
                        'subtext' => 'Jadwal Cek TTV',
                        'color_text' => 'text-rose-600',
                        'bg_icon' => 'bg-rose-50 border border-rose-200/70',
                        'color_icon' => 'text-rose-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>',
                    ],
                    [
                        'label' => 'SELESAI HARI INI',
                        'value' => number_format($selesaiHariIni),
                        'subtext' => 'Layanan Tuntas',
                        'color_text' => 'text-slate-600',
                        'bg_icon' => 'bg-slate-100 border border-slate-200/70',
                        'color_icon' => 'text-slate-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>',
                    ],
                ];

                // Aktivitas Medis: Antrean Poli & Pasien Bangsal Aktif
                $antreanPoliList = Pendaftaran::query()
                    ->with(['santri'])
                    ->where(function ($q) use ($today): void {
                        $q->whereDate('tanggal_daftar', $today)
                            ->orWhereDate('created_at', $today)
                            ->orWhereIn('status', [
                                'MENUNGGU',
                                'DIPERIKSA',
                                'MENUNGGU_PEMERIKSAAN',
                                PendaftaranStatus::MenungguPemeriksaan->value,
                            ]);
                    })
                    ->whereIn('status', [
                        'MENUNGGU',
                        'DIPERIKSA',
                        'MENUNGGU_PEMERIKSAAN',
                        PendaftaranStatus::MenungguPemeriksaan->value,
                    ])
                    ->where('jenis_pelayanan', '!=', 'RAWAT_INAP')
                    ->orderByRaw("CASE WHEN status = 'DIPERIKSA' THEN 0 ELSE 1 END")
                    ->orderBy('id_pendaftaran', 'asc')
                    ->limit(10)
                    ->get();

                $pasienInapList = RawatInap::query()
                    ->where('status', 'DIRAWAT')
                    ->with(['santri', 'observasis' => fn ($q) => $q->orderBy('tanggal_observasi', 'desc')])
                    ->orderBy('tanggal_masuk', 'asc')
                    ->limit(10)
                    ->get();

                $viewPartial = 'dashboard.partials.activity_medis';
                break;

            case 'apoteker':
            case 'farmasi':
                $roleGroup = 'apoteker';

                $antreanResepFull = $this->pharmacyService->getAntreanResep();
                $resepAntre = $antreanResepFull->count();
                $antreanResepList = $antreanResepFull->take(10);

                $resepSelesai = Apotek::query()
                    ->where('status', 'SELESAI')
                    ->where(function ($q) use ($today): void {
                        $q->whereDate('tanggal_penyerahan', $today)
                            ->orWhereDate('updated_at', $today);
                    })
                    ->count();

                $resepMasuk = $resepAntre + $resepSelesai;
                if ($resepMasuk === 0) {
                    $resepMasuk = Apotek::query()->whereDate('created_at', $today)->count()
                        + Pemeriksaan::query()->whereDate('tanggal_pemeriksaan', $today)->whereNotNull('resep_obat')->where('resep_obat', '!=', '')->count();
                }

                $resepInap = Apotek::query()
                    ->whereNotNull('id_rawat_inap')
                    ->where(function ($q) use ($today): void {
                        $q->whereDate('created_at', $today)
                            ->orWhereIn('status', ['MENUNGGU', 'DIPROSES']);
                    })
                    ->count();
                if ($resepInap === 0) {
                    $resepInap = RawatInap::query()->where('status', 'DIRAWAT')->whereHas('apoteks')->count();
                }

                $stokKritis = $obatKritisCount;

                $sixtyDaysLater = Carbon::today('Asia/Jakarta')->addDays(60)->toDateString();
                $obatExpiring = StokMasuk::query()
                    ->whereNotNull('tanggal_expired')
                    ->whereDate('tanggal_expired', '>=', $today)
                    ->whereDate('tanggal_expired', '<=', $sixtyDaysLater)
                    ->distinct('id_obat')
                    ->count('id_obat');

                $obatKritisList = MasterObat::query()
                    ->whereColumn('stok', '<=', 'stok_minimum')
                    ->where('status', 'AKTIF')
                    ->orderBy('stok', 'asc')
                    ->limit(10)
                    ->get();

                $cards = [
                    [
                        'label' => 'RESEP MASUK',
                        'value' => number_format($resepMasuk),
                        'subtext' => 'Total Hari Ini',
                        'color_text' => 'text-blue-600',
                        'bg_icon' => 'bg-blue-50 border border-blue-200/70',
                        'color_icon' => 'text-blue-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
                    ],
                    [
                        'label' => 'MENUNGGU RACIK',
                        'value' => number_format($resepAntre),
                        'subtext' => 'Perlu Disiapkan',
                        'color_text' => 'text-amber-600',
                        'bg_icon' => 'bg-amber-50 border border-amber-200/70',
                        'color_icon' => 'text-amber-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
                    ],
                    [
                        'label' => 'SELESAI DISERAHKAN',
                        'value' => number_format($resepSelesai),
                        'subtext' => 'Obat Diterima Santri',
                        'color_text' => 'text-emerald-600',
                        'bg_icon' => 'bg-emerald-50 border border-emerald-200/70',
                        'color_icon' => 'text-emerald-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>',
                    ],
                    [
                        'label' => 'RESEP RAWAT INAP',
                        'value' => number_format($resepInap),
                        'subtext' => 'Permintaan Bangsal',
                        'color_text' => 'text-indigo-600',
                        'bg_icon' => 'bg-indigo-50 border border-indigo-200/70',
                        'color_icon' => 'text-indigo-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>',
                    ],
                    [
                        'label' => 'STOK KRITIS',
                        'value' => number_format($stokKritis),
                        'subtext' => 'Di Bawah Batas Minimum',
                        'color_text' => 'text-rose-600',
                        'bg_icon' => 'bg-rose-50 border border-rose-200/70',
                        'color_icon' => 'text-rose-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>',
                    ],
                    [
                        'label' => 'HAMPIR KEDALUWARSA',
                        'value' => number_format($obatExpiring),
                        'subtext' => 'Masa Simpan Menipis',
                        'color_text' => 'text-slate-600',
                        'bg_icon' => 'bg-slate-100 border border-slate-200/70',
                        'color_icon' => 'text-slate-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>',
                    ],
                ];

                $viewPartial = 'dashboard.partials.activity_apoteker';
                break;

            case 'kasir':
            case 'keuangan':
            case 'bendahara':
                $roleGroup = 'kasir';

                $unpaidBills = Pembayaran::query()
                    ->where('status', PembayaranStatus::BelumLunas->value)
                    ->with(['pendaftaran.santri', 'pemeriksaan.apoteks', 'rawatInap', 'details'])
                    ->orderBy('id_pembayaran', 'asc')
                    ->get();

                $siapBayarList = collect();
                $menungguKlinisCount = 0;

                foreach ($unpaidBills as $bill) {
                    $kelayakan = $this->billingService->cekKelayakanBayar($bill);
                    if ($kelayakan['is_ready_to_pay']) {
                        $siapBayarList->push($bill);
                    } else {
                        $menungguKlinisCount++;
                    }
                }

                $siapBayar = $siapBayarList->count();
                $menungguKlinis = $menungguKlinisCount;
                $totalBelumLunas = $unpaidBills->count();
                $antreanKasirSiapBayar = $siapBayarList->take(10);

                $transaksiLunas = Pembayaran::query()
                    ->where('status', PembayaranStatus::Lunas->value)
                    ->where(function ($q) use ($today): void {
                        $q->whereDate('tanggal_bayar', $today)
                            ->orWhereDate('updated_at', $today);
                    })
                    ->count();

                $totalUangMasuk = (float) (Pembayaran::query()
                    ->where('status', PembayaranStatus::Lunas->value)
                    ->where(function ($q) use ($today): void {
                        $q->whereDate('tanggal_bayar', $today)
                            ->orWhereDate('updated_at', $today);
                    })
                    ->sum('grand_total') ?? 0);

                $totalDiskon = (float) (Pembayaran::query()
                    ->where('status', PembayaranStatus::Lunas->value)
                    ->where(function ($q) use ($today): void {
                        $q->whereDate('tanggal_bayar', $today)
                            ->orWhereDate('updated_at', $today);
                    })
                    ->sum('diskon') ?? 0);
                if ($totalDiskon <= 0) {
                    $totalDiskon = (float) (Pembayaran::query()->where('diskon', '>', 0)->sum('diskon') ?? 0);
                }

                $cards = [
                    [
                        'label' => 'SIAP DIBAYAR',
                        'value' => number_format($siapBayar),
                        'subtext' => 'Layanan Sudah Tuntas',
                        'color_text' => 'text-blue-600',
                        'bg_icon' => 'bg-blue-50 border border-blue-200/70',
                        'color_icon' => 'text-blue-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
                    ],
                    [
                        'label' => 'MENUNGGU KLINIS',
                        'value' => number_format($menungguKlinis),
                        'subtext' => 'Menunggu Poli / Apotek',
                        'color_text' => 'text-amber-600',
                        'bg_icon' => 'bg-amber-50 border border-amber-200/70',
                        'color_icon' => 'text-amber-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
                    ],
                    [
                        'label' => 'TRANSAKSI LUNAS',
                        'value' => number_format($transaksiLunas),
                        'subtext' => 'Transaksi Selesai',
                        'color_text' => 'text-emerald-600',
                        'bg_icon' => 'bg-emerald-50 border border-emerald-200/70',
                        'color_icon' => 'text-emerald-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>',
                    ],
                    [
                        'label' => 'PENDAPATAN HARI INI',
                        'value' => 'Rp ' . number_format($totalUangMasuk),
                        'subtext' => 'Total Kas Masuk',
                        'color_text' => 'text-indigo-600',
                        'bg_icon' => 'bg-indigo-50 border border-indigo-200/70',
                        'color_icon' => 'text-indigo-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>',
                    ],
                    [
                        'label' => 'TAGIHAN TERTUNDA',
                        'value' => number_format($totalBelumLunas),
                        'subtext' => 'Belum Diselesaikan',
                        'color_text' => 'text-rose-600',
                        'bg_icon' => 'bg-rose-50 border border-rose-200/70',
                        'color_icon' => 'text-rose-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>',
                    ],
                    [
                        'label' => 'DISKON TERSALUR',
                        'value' => 'Rp ' . number_format($totalDiskon),
                        'subtext' => 'Subsidi Santri',
                        'color_text' => 'text-slate-600',
                        'bg_icon' => 'bg-slate-100 border border-slate-200/70',
                        'color_icon' => 'text-slate-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>',
                    ],
                ];

                $viewPartial = 'dashboard.partials.activity_kasir';
                break;

            case 'admin':
            case 'superadmin':
            case 'pengurus':
            default:
                $roleGroup = 'admin';

                $daftarHariIni = $totalPendaftaranHariIni;
                $antreanDokter = $antreanPemeriksaanHariIni;
                $antreanKasir = $kasirMenunggu;
                $stokKritis = $obatKritisCount;

                $cards = [
                    [
                        'label' => 'DAFTAR HARI INI',
                        'value' => number_format($daftarHariIni),
                        'subtext' => 'Registrasi Pasien',
                        'color_text' => 'text-blue-600',
                        'bg_icon' => 'bg-blue-50 border border-blue-200/70',
                        'color_icon' => 'text-blue-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>',
                    ],
                    [
                        'label' => 'ANTREAN DOKTER',
                        'value' => number_format($antreanDokter),
                        'subtext' => 'Menunggu Periksa',
                        'color_text' => 'text-amber-600',
                        'bg_icon' => 'bg-amber-50 border border-amber-200/70',
                        'color_icon' => 'text-amber-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
                    ],
                    [
                        'label' => 'RAWAT INAP',
                        'value' => number_format($rawatInapAktif),
                        'subtext' => 'Pasien Dirawat',
                        'color_text' => 'text-emerald-600',
                        'bg_icon' => 'bg-emerald-50 border border-emerald-200/70',
                        'color_icon' => 'text-emerald-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>',
                    ],
                    [
                        'label' => 'ANTREAN KASIR',
                        'value' => number_format($antreanKasir),
                        'subtext' => 'Belum Lunas',
                        'color_text' => 'text-indigo-600',
                        'bg_icon' => 'bg-indigo-50 border border-indigo-200/70',
                        'color_icon' => 'text-indigo-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>',
                    ],
                    [
                        'label' => 'STOK KRITIS',
                        'value' => number_format($stokKritis),
                        'subtext' => 'Obat Batas Minimum',
                        'color_text' => 'text-rose-600',
                        'bg_icon' => 'bg-rose-50 border border-rose-200/70',
                        'color_icon' => 'text-rose-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>',
                    ],
                    [
                        'label' => 'DATABASE SANTRI',
                        'value' => number_format($totalSantri),
                        'subtext' => 'Santri Terdaftar',
                        'color_text' => 'text-slate-600',
                        'bg_icon' => 'bg-slate-100 border border-slate-200/70',
                        'color_icon' => 'text-slate-600',
                        'svg_icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>',
                    ],
                ];

                // Aktivitas Admin: Log Audit & Surat Poskestren
                $logAktivitasTerbaru = LogAktivitas::query()
                    ->with(['user'])
                    ->orderBy('id_log', 'desc')
                    ->limit(6)
                    ->get();

                $suratTerbaru = Surat::query()
                    ->with(['santri'])
                    ->orderBy('id_surat', 'desc')
                    ->limit(5)
                    ->get();

                $viewPartial = 'dashboard.partials.activity_admin';
                break;
        }

        // 2. Recent Patient Queue Activity Today
        $pendaftaranTerbaru = Pendaftaran::query()
            ->with(['santri'])
            ->whereDate('tanggal_daftar', $today)
            ->orderByDesc('id_pendaftaran')
            ->limit(6)
            ->get();

        // 3. Trend Analytics Data (Minggu Ini, Bulan Ini, Tahun Ini, Custom)
        $periode = (string) $request->query('periode', 'minggu_ini');
        $validPeriodes = ['minggu_ini', 'bulan_ini', 'tahun_ini', 'custom', 'mingguan', 'bulanan'];
        if (! in_array($periode, $validPeriodes, true)) {
            $periode = 'minggu_ini';
        }

        $now = Carbon::today('Asia/Jakarta');

        if ($periode === 'minggu_ini') {
            $startDate = (clone $now)->startOfWeek(Carbon::MONDAY)->toDateString();
            $endDate = (clone $now)->endOfWeek(Carbon::SUNDAY)->toDateString();
        } elseif ($periode === 'mingguan') {
            $startDate = (clone $now)->subDays(6)->toDateString();
            $endDate = $now->toDateString();
        } elseif ($periode === 'bulan_ini') {
            $startDate = (clone $now)->startOfMonth()->toDateString();
            $endDate = (clone $now)->endOfMonth()->toDateString();
        } elseif ($periode === 'bulanan') {
            $startDate = (clone $now)->subDays(29)->toDateString();
            $endDate = $now->toDateString();
        } elseif ($periode === 'tahun_ini') {
            $startDate = (clone $now)->startOfYear()->toDateString();
            $endDate = (clone $now)->endOfYear()->toDateString();
        } else { // custom
            $rawStart = $request->query('tanggal_awal');
            $rawEnd = $request->query('tanggal_akhir');

            try {
                $startObj = $rawStart ? Carbon::parse($rawStart, 'Asia/Jakarta') : (clone $now)->subDays(13);
                $endObj = $rawEnd ? Carbon::parse($rawEnd, 'Asia/Jakarta') : (clone $now);
                if ($startObj->gt($endObj)) {
                    [$startObj, $endObj] = [$endObj, $startObj];
                }
                $startDate = $startObj->toDateString();
                $endDate = $endObj->toDateString();
            } catch (\Throwable) {
                $startDate = (clone $now)->subDays(13)->toDateString();
                $endDate = $now->toDateString();
            }
        }

        // 1. Daily visits aggregation from pendaftaran
        $kunjunganHarian = Pendaftaran::query()
            ->whereDate('tanggal_daftar', '>=', $startDate)
            ->whereDate('tanggal_daftar', '<=', $endDate)
            ->selectRaw("
                DATE(tanggal_daftar) as tgl_daftar,
                COUNT(*) as total,
                SUM(CASE WHEN jenis_pelayanan = 'RAWAT_JALAN' THEN 1 ELSE 0 END) as rawat_jalan,
                SUM(CASE WHEN jenis_pelayanan = 'RAWAT_INAP' THEN 1 ELSE 0 END) as rawat_inap
            ")
            ->groupBy(DB::raw('DATE(tanggal_daftar)'))
            ->get()
            ->keyBy(fn ($item) => Carbon::parse((string) $item->tgl_daftar)->toDateString());

        // 2. Daily examination dispositions
        $pemeriksaanDaily = DB::table('pemeriksaan as p')
            ->leftJoin('pendaftaran as pd', 'pd.id_pendaftaran', '=', 'p.id_pendaftaran')
            ->whereDate('p.tanggal_pemeriksaan', '>=', $startDate)
            ->whereDate('p.tanggal_pemeriksaan', '<=', $endDate)
            ->whereNull('p.deleted_at')
            ->selectRaw("
                DATE(p.tanggal_pemeriksaan) as tgl,
                SUM(CASE WHEN UPPER(p.keputusan_akhir) = 'RUJUK' THEN 1 ELSE 0 END) as rujuk,
                SUM(CASE WHEN UPPER(p.keputusan_akhir) = 'PULANG' THEN 1 ELSE 0 END) as pulang,
                SUM(CASE WHEN UPPER(p.keputusan_akhir) IN ('RAWAT_JALAN', 'SELESAI') THEN 1 ELSE 0 END) as rawat_jalan_murni,
                SUM(CASE WHEN UPPER(p.keputusan_akhir) = 'RAWAT_INAP' AND (pd.jenis_pelayanan IS NULL OR pd.jenis_pelayanan != 'RAWAT_INAP') THEN 1 ELSE 0 END) as alih_inap
            ")
            ->groupBy(DB::raw('DATE(p.tanggal_pemeriksaan)'))
            ->get()
            ->keyBy(fn ($item) => Carbon::parse((string) $item->tgl)->toDateString());

        // 3. Daily inpatient checkout dispositions
        $rawatInapDaily = DB::table('rawat_inap')
            ->whereDate('tanggal_keluar', '>=', $startDate)
            ->whereDate('tanggal_keluar', '<=', $endDate)
            ->where('status', 'SELESAI')
            ->whereNull('deleted_at')
            ->selectRaw("
                DATE(tanggal_keluar) as tgl,
                SUM(CASE WHEN UPPER(hasil_akhir) = 'RUJUK' THEN 1 ELSE 0 END) as rujuk,
                SUM(CASE WHEN UPPER(hasil_akhir) = 'PULANG' THEN 1 ELSE 0 END) as pulang,
                SUM(CASE WHEN UPPER(hasil_akhir) = 'SEMBUH' THEN 1 ELSE 0 END) as rawat_jalan_murni
            ")
            ->groupBy(DB::raw('DATE(tanggal_keluar)'))
            ->get()
            ->keyBy(fn ($item) => Carbon::parse((string) $item->tgl)->toDateString());

        $labels = [];
        $fullDates = [];
        $dataTotal = [];
        $dataRawatJalanMurni = [];
        $dataAlihRawatInap = [];
        $dataIzinPulang = [];
        $dataRujukan = [];

        if ($periode === 'tahun_ini') {
            $namaBulan = [
                1 => 'Januari',
                2 => 'Februari',
                3 => 'Maret',
                4 => 'April',
                5 => 'Mei',
                6 => 'Juni',
                7 => 'Juli',
                8 => 'Agustus',
                9 => 'September',
                10 => 'Oktober',
                11 => 'November',
                12 => 'Desember',
            ];

            $currentYear = (int) $now->year;

            for ($m = 1; $m <= 12; $m++) {
                $monthCarbon = Carbon::create($currentYear, $m, 1, 0, 0, 0, 'Asia/Jakarta');
                $daysInMonth = $monthCarbon->daysInMonth;

                $tot = 0;
                $rjMurni = 0;
                $alihInap = 0;
                $izinPulang = 0;
                $rujuk = 0;

                for ($day = 1; $day <= $daysInMonth; $day++) {
                    $dateKey = sprintf('%04d-%02d-%02d', $currentYear, $m, $day);

                    $rec = $kunjunganHarian->get($dateKey);
                    if ($rec) {
                        $tot += (int) $rec->total;
                        $alihInap += (int) $rec->rawat_inap;
                    }

                    $pem = $pemeriksaanDaily->get($dateKey);
                    $riOut = $rawatInapDaily->get($dateKey);

                    $rujuk += ($pem ? (int) $pem->rujuk : 0) + ($riOut ? (int) $riOut->rujuk : 0);
                    $izinPulang += ($pem ? (int) $pem->pulang : 0) + ($riOut ? (int) $riOut->pulang : 0);
                    $rjMurni += ($pem ? (int) $pem->rawat_jalan_murni : 0) + ($riOut ? (int) $riOut->rawat_jalan_murni : 0);
                    $alihInap += ($pem ? (int) ($pem->alih_inap ?? 0) : 0);
                }

                $labels[] = $namaBulan[$m];
                $fullDates[] = $namaBulan[$m] . ' ' . $currentYear;

                $dataTotal[] = $tot;
                $dataRawatJalanMurni[] = $rjMurni;
                $dataAlihRawatInap[] = $alihInap;
                $dataIzinPulang[] = $izinPulang;
                $dataRujukan[] = $rujuk;
            }
        } else {
            $cursor = Carbon::parse($startDate, 'Asia/Jakarta');
            $endCursor = Carbon::parse($endDate, 'Asia/Jakarta');
            $diffDays = $cursor->diffInDays($endCursor);
            $isLongRange = $diffDays > 14;

            while ($cursor->lte($endCursor)) {
                $dateKey = $cursor->toDateString();
                $labels[] = $isLongRange ? $cursor->format('d/m') : $cursor->translatedFormat('d M');
                $fullDates[] = $cursor->translatedFormat('l, d F Y');

                $rec = $kunjunganHarian->get($dateKey);
                $tot = $rec ? (int) $rec->total : 0;
                $alihInap = $rec ? (int) $rec->rawat_inap : 0;

                $pem = $pemeriksaanDaily->get($dateKey);
                $riOut = $rawatInapDaily->get($dateKey);

                $rujuk = ($pem ? (int) $pem->rujuk : 0) + ($riOut ? (int) $riOut->rujuk : 0);
                $izinPulang = ($pem ? (int) $pem->pulang : 0) + ($riOut ? (int) $riOut->pulang : 0);
                $rjMurni = ($pem ? (int) $pem->rawat_jalan_murni : 0) + ($riOut ? (int) $riOut->rawat_jalan_murni : 0);
                $alihInap += ($pem ? (int) ($pem->alih_inap ?? 0) : 0);

                $dataTotal[] = $tot;
                $dataRawatJalanMurni[] = $rjMurni;
                $dataAlihRawatInap[] = $alihInap;
                $dataIzinPulang[] = $izinPulang;
                $dataRujukan[] = $rujuk;

                $cursor->addDay();
            }
        }

        $totalKunjunganTrend = array_sum($dataTotal);
        $totalRawatJalanMurniTrend = array_sum($dataRawatJalanMurni);
        $totalAlihRawatInapTrend = array_sum($dataAlihRawatInap);
        $totalIzinPulangTrend = array_sum($dataIzinPulang);
        $totalRujukanTrend = array_sum($dataRujukan);

        $pctRJMurni = $totalKunjunganTrend > 0 ? round(($totalRawatJalanMurniTrend / $totalKunjunganTrend) * 100, 1) : 0;
        $pctInap = $totalKunjunganTrend > 0 ? round(($totalAlihRawatInapTrend / $totalKunjunganTrend) * 100, 1) : 0;
        $pctIzinPulang = $totalKunjunganTrend > 0 ? round(($totalIzinPulangTrend / $totalKunjunganTrend) * 100, 1) : 0;
        $pctRujukan = $totalKunjunganTrend > 0 ? round(($totalRujukanTrend / $totalKunjunganTrend) * 100, 1) : 0;

        if ($periode === 'tahun_ini') {
            $countDays = 365;
            $avgKunjungan = round($totalKunjunganTrend / 12, 1);
            $keteranganPeriode = 'Sepanjang 12 Bulan ' . $now->year;
        } else {
            $countDays = max(1, count($labels));
            $avgKunjungan = round($totalKunjunganTrend / $countDays, 1);
            $keteranganPeriode = "Dalam {$countDays} hari terpilih";
        }

        $maxVal = count($dataTotal) > 0 ? max($dataTotal) : 0;
        $maxIdx = count($dataTotal) > 0 ? array_search($maxVal, $dataTotal, true) : null;
        $peakDate = ($maxIdx !== null && $maxVal > 0) ? $fullDates[$maxIdx] : 'Belum Ada';

        $topAsrama = DB::table('pendaftaran')
            ->join('santri', 'santri.id_santri', '=', 'pendaftaran.id_santri')
            ->whereDate('pendaftaran.tanggal_daftar', '>=', $startDate)
            ->whereDate('pendaftaran.tanggal_daftar', '<=', $endDate)
            ->whereNull('pendaftaran.deleted_at')
            ->selectRaw('COALESCE(santri.asrama, "Lainnya") as asrama, COUNT(*) as jumlah')
            ->groupBy('santri.asrama')
            ->orderByDesc('jumlah')
            ->limit(4)
            ->get();

        // 5. Top / Trend Diagnosa Penyakit (Untuk Pie Chart)
        $topDiagnosaRaw = DB::table('pemeriksaan as p')
            ->leftJoin('master_penyakit as mp', 'mp.id_penyakit', '=', 'p.id_penyakit')
            ->whereDate('p.tanggal_pemeriksaan', '>=', $startDate)
            ->whereDate('p.tanggal_pemeriksaan', '<=', $endDate)
            ->whereNull('p.deleted_at')
            ->where(function ($q): void {
                $q->whereNotNull('p.id_penyakit')
                    ->orWhereNotNull('p.diagnosa');
            })
            ->selectRaw('COALESCE(mp.nama_penyakit, p.diagnosa) as nama, COALESCE(mp.kode_icd, "-") as kode, COUNT(*) as total')
            ->groupBy(DB::raw('COALESCE(mp.nama_penyakit, p.diagnosa)'), 'mp.kode_icd')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        if ($topDiagnosaRaw->isEmpty()) {
            $topDiagnosaRaw = DB::table('pemeriksaan as p')
                ->leftJoin('master_penyakit as mp', 'mp.id_penyakit', '=', 'p.id_penyakit')
                ->whereNull('p.deleted_at')
                ->where(function ($q): void {
                    $q->whereNotNull('p.id_penyakit')
                        ->orWhereNotNull('p.diagnosa');
                })
                ->selectRaw('COALESCE(mp.nama_penyakit, p.diagnosa) as nama, COALESCE(mp.kode_icd, "-") as kode, COUNT(*) as total')
                ->groupBy(DB::raw('COALESCE(mp.nama_penyakit, p.diagnosa)'), 'mp.kode_icd')
                ->orderByDesc('total')
                ->limit(5)
                ->get();
        }

        $totalKasusDiagnosa = (int) $topDiagnosaRaw->sum('total');
        $topDiagnosa = $topDiagnosaRaw->map(function ($item) use ($totalKasusDiagnosa): array {
            $total = (int) $item->total;
            $pct = $totalKasusDiagnosa > 0 ? round(($total / $totalKasusDiagnosa) * 100, 1) : 0.0;

            return [
                'nama' => (string) $item->nama,
                'kode' => (string) $item->kode,
                'total' => $total,
                'persentase' => $pct,
            ];
        })->values()->all();

        // 5. Role-Specific Distribution Chart Configuration & Data
        $chartConfig = [
            'title' => 'Trend Diagnosa Penyakit (Top ICD-10)',
            'subtitle' => 'Distribusi kasus medis dan morbiditas santri terbanyak di Poskestren',
            'action_url' => route('laporan.top-penyakit'),
            'action_label' => 'Laporan ICD-10 Lengkap',
            'unit' => 'kasus',
            'empty_title' => 'Belum Ada Kasus Diagnosa',
            'empty_desc' => 'Diagnosa dokter saat pemeriksaan medis santri akan otomatis terpetakan di sini.',
            'items' => $topDiagnosa,
            'total' => $totalKasusDiagnosa,
        ];

        $secondaryChartConfig = null;
        $topTindakanMedis = [];

        switch ($roleGroup) {
            case 'apoteker':
                $topObatRaw = DB::table('apotek_detail as ad')
                    ->join('apotek as a', 'a.id_apotek', '=', 'ad.id_apotek')
                    ->join('master_obat as mo', 'mo.id_obat', '=', 'ad.id_obat')
                    ->whereDate('a.created_at', '>=', $startDate)
                    ->whereDate('a.created_at', '<=', $endDate)
                    ->whereNull('mo.deleted_at')
                    ->selectRaw('mo.nama_obat as nama, mo.satuan as kode, SUM(ad.qty) as total')
                    ->groupBy('mo.nama_obat', 'mo.satuan')
                    ->orderByDesc('total')
                    ->limit(5)
                    ->get();

                if ($topObatRaw->isEmpty()) {
                    $topObatRaw = DB::table('apotek_detail as ad')
                        ->join('master_obat as mo', 'mo.id_obat', '=', 'ad.id_obat')
                        ->whereNull('mo.deleted_at')
                        ->selectRaw('mo.nama_obat as nama, mo.satuan as kode, SUM(ad.qty) as total')
                        ->groupBy('mo.nama_obat', 'mo.satuan')
                        ->orderByDesc('total')
                        ->limit(5)
                        ->get();
                }

                if ($topObatRaw->isEmpty()) {
                    $topObatRaw = DB::table('master_obat')
                        ->where('status', 'AKTIF')
                        ->whereNull('deleted_at')
                        ->selectRaw('nama_obat as nama, satuan as kode, stok as total')
                        ->orderByDesc('stok')
                        ->limit(5)
                        ->get();
                }

                $totObat = (int) $topObatRaw->sum('total');
                $obatItems = $topObatRaw->map(function ($item) use ($totObat): array {
                    $val = (int) $item->total;
                    $pct = $totObat > 0 ? round(($val / $totObat) * 100, 1) : 0.0;
                    return [
                        'nama' => (string) $item->nama,
                        'kode' => (string) ($item->kode ? 'Satuan: ' . $item->kode : 'Farmasi'),
                        'total' => $val,
                        'persentase' => $pct,
                    ];
                })->values()->all();

                $chartConfig = [
                    'title' => 'Trend Penggunaan Obat (Fast-Moving)',
                    'subtitle' => 'Distribusi 5 obat paling banyak diresepkan dan dikeluarkan untuk santri',
                    'action_url' => route('obat.index'),
                    'action_label' => 'Kelola Master Obat',
                    'unit' => 'item',
                    'empty_title' => 'Belum Ada Transaksi Obat',
                    'empty_desc' => 'Data obat yang diserahkan dari apotek akan otomatis terpetakan di sini.',
                    'items' => $obatItems,
                    'total' => $totObat,
                ];
                break;

            case 'kasir':
                $metodeBayarRaw = DB::table('pembayaran')
                    ->where('status', PembayaranStatus::Lunas->value)
                    ->whereDate('tanggal_bayar', '>=', $startDate)
                    ->whereDate('tanggal_bayar', '<=', $endDate)
                    ->whereNull('deleted_at')
                    ->selectRaw('metode_pembayaran as nama, COUNT(*) as total, SUM(grand_total) as nominal')
                    ->groupBy('metode_pembayaran')
                    ->orderByDesc('total')
                    ->get();

                if ($metodeBayarRaw->isEmpty()) {
                    $metodeBayarRaw = DB::table('pembayaran')
                        ->where('status', PembayaranStatus::Lunas->value)
                        ->whereNull('deleted_at')
                        ->selectRaw('metode_pembayaran as nama, COUNT(*) as total, SUM(grand_total) as nominal')
                        ->groupBy('metode_pembayaran')
                        ->orderByDesc('total')
                        ->get();
                }

                $totBayar = (int) $metodeBayarRaw->sum('total');
                $bayarItems = $metodeBayarRaw->map(function ($item) use ($totBayar): array {
                    $val = (int) $item->total;
                    $pct = $totBayar > 0 ? round(($val / $totBayar) * 100, 1) : 0.0;
                    $nom = number_format((float) ($item->nominal ?? 0), 0, ',', '.');
                    return [
                        'nama' => 'Metode ' . strtoupper((string) $item->nama),
                        'kode' => 'Total: Rp ' . $nom,
                        'total' => $val,
                        'persentase' => $pct,
                    ];
                })->values()->all();

                $chartConfig = [
                    'title' => 'Distribusi Metode Pembayaran Kasir',
                    'subtitle' => 'Komposisi transaksi santri berdasarkan metode pembayaran (Tunai, Transfer, QRIS)',
                    'action_url' => route('pembayaran.index'),
                    'action_label' => 'Buku Kas & Transaksi',
                    'unit' => 'transaksi',
                    'empty_title' => 'Belum Ada Transaksi Lunas',
                    'empty_desc' => 'Transaksi kasir yang tuntas dibayar akan otomatis terpetakan di sini.',
                    'items' => $bayarItems,
                    'total' => $totBayar,
                ];
                break;

            case 'pendaftaran':
                $colGroup = Schema::hasColumn('pendaftaran', 'jenis_pelayanan') ? 'jenis_pelayanan' : 'tujuan';
                $kunjunganRaw = DB::table('pendaftaran')
                    ->whereDate('tanggal_daftar', '>=', $startDate)
                    ->whereDate('tanggal_daftar', '<=', $endDate)
                    ->whereNull('deleted_at')
                    ->selectRaw("{$colGroup} as nama, COUNT(*) as total")
                    ->groupBy($colGroup)
                    ->orderByDesc('total')
                    ->get();

                if ($kunjunganRaw->isEmpty()) {
                    $kunjunganRaw = DB::table('pendaftaran')
                        ->whereNull('deleted_at')
                        ->selectRaw("{$colGroup} as nama, COUNT(*) as total")
                        ->groupBy($colGroup)
                        ->orderByDesc('total')
                        ->get();
                }

                if ($kunjunganRaw->isEmpty()) {
                    $kunjunganRaw = collect([
                        (object) ['nama' => 'RAWAT_JALAN', 'total' => 0],
                        (object) ['nama' => 'RAWAT_INAP', 'total' => 0],
                    ]);
                }

                $totKunjungan = (int) $kunjunganRaw->sum('total');
                $kunjunganItems = $kunjunganRaw->map(function ($item) use ($totKunjungan): array {
                    $val = (int) $item->total;
                    $pct = $totKunjungan > 0 ? round(($val / $totKunjungan) * 100, 1) : 0.0;
                    return [
                        'nama' => 'Layanan ' . ucwords(strtolower(str_replace('_', ' ', (string) ($item->nama ?? '-')))),
                        'kode' => 'Kategori Pelayanan',
                        'total' => $val,
                        'persentase' => $pct,
                    ];
                })->values()->all();

                $chartConfig = [
                    'title' => 'Distribusi Jenis Pelayanan Pasien',
                    'subtitle' => 'Komposisi pendaftaran loket berdasarkan jenis pelayanan (Rawat Jalan vs Rawat Inap)',
                    'action_url' => route('pendaftaran.index'),
                    'action_label' => 'Semua Pendaftaran',
                    'unit' => 'pasien',
                    'empty_title' => 'Belum Ada Registrasi Pasien',
                    'empty_desc' => 'Data antrean pendaftaran loket santri akan otomatis terpetakan di sini.',
                    'items' => $kunjunganItems,
                    'total' => $totKunjungan,
                ];
                break;

            case 'admindata':
                // Demografi santri per lembaga dan per asrama sudah ditampilkan lengkap di activity_admindata
                $chartConfig = null;
                break;

            case 'medis':
            case 'admin':
            default:
                // Data Pendamping Klinis untuk Dokter & Perawat (Medis):
                // 1. Distribusi Keputusan Medis / Disposisi Pasien (Pie Chart Kedua)
                $disposisiRaw = DB::table('pemeriksaan as p')
                    ->whereDate('p.tanggal_pemeriksaan', '>=', $startDate)
                    ->whereDate('p.tanggal_pemeriksaan', '<=', $endDate)
                    ->whereNull('p.deleted_at')
                    ->selectRaw('
                        CASE 
                            WHEN UPPER(p.keputusan_akhir) = "RUJUK" THEN "Rujukan RS / Faskes Luar"
                            WHEN UPPER(p.keputusan_akhir) = "PULANG" THEN "Izin Pulang ke Rumah"
                            WHEN UPPER(p.keputusan_akhir) = "RAWAT_INAP" THEN "Alih Rawat Inap (Mondok)"
                            ELSE "Rawat Jalan (Asrama)"
                        END as nama,
                        COUNT(*) as total
                    ')
                    ->groupBy(DB::raw('
                        CASE 
                            WHEN UPPER(p.keputusan_akhir) = "RUJUK" THEN "Rujukan RS / Faskes Luar"
                            WHEN UPPER(p.keputusan_akhir) = "PULANG" THEN "Izin Pulang ke Rumah"
                            WHEN UPPER(p.keputusan_akhir) = "RAWAT_INAP" THEN "Alih Rawat Inap (Mondok)"
                            ELSE "Rawat Jalan (Asrama)"
                        END
                    '))
                    ->get();

                if ($disposisiRaw->isEmpty()) {
                    $disposisiRaw = DB::table('pemeriksaan as p')
                        ->whereNull('p.deleted_at')
                        ->selectRaw('
                            CASE 
                                WHEN UPPER(p.keputusan_akhir) = "RUJUK" THEN "Rujukan RS / Faskes Luar"
                                WHEN UPPER(p.keputusan_akhir) = "PULANG" THEN "Izin Pulang ke Rumah"
                                WHEN UPPER(p.keputusan_akhir) = "RAWAT_INAP" THEN "Alih Rawat Inap (Mondok)"
                                ELSE "Rawat Jalan (Asrama)"
                            END as nama,
                            COUNT(*) as total
                        ')
                        ->groupBy(DB::raw('
                            CASE 
                                WHEN UPPER(p.keputusan_akhir) = "RUJUK" THEN "Rujukan RS / Faskes Luar"
                                WHEN UPPER(p.keputusan_akhir) = "PULANG" THEN "Izin Pulang ke Rumah"
                                WHEN UPPER(p.keputusan_akhir) = "RAWAT_INAP" THEN "Alih Rawat Inap (Mondok)"
                                ELSE "Rawat Jalan (Asrama)"
                            END
                        '))
                        ->get();
                }

                $totDisposisi = (int) $disposisiRaw->sum('total');
                $disposisiItems = $disposisiRaw->map(function ($item) use ($totDisposisi): array {
                    $val = (int) $item->total;
                    $pct = $totDisposisi > 0 ? round(($val / $totDisposisi) * 100, 1) : 0.0;
                    return [
                        'nama' => (string) $item->nama,
                        'kode' => 'Outcome Klinis',
                        'total' => $val,
                        'persentase' => $pct,
                    ];
                })->values()->all();

                // 2. Top Prosedur / Tindakan Medis Terbanyak
                $topTindakanMedisRaw = DB::table('pemeriksaan as p')
                    ->join('master_tindakan as mt', 'mt.id_tindakan', '=', 'p.id_tindakan')
                    ->whereDate('p.tanggal_pemeriksaan', '>=', $startDate)
                    ->whereDate('p.tanggal_pemeriksaan', '<=', $endDate)
                    ->whereNull('p.deleted_at')
                    ->whereNull('mt.deleted_at')
                    ->selectRaw('mt.nama_tindakan as nama, COALESCE(mt.kategori, "Tindakan") as kategori, COUNT(*) as total')
                    ->groupBy('mt.nama_tindakan', 'mt.kategori')
                    ->orderByDesc('total')
                    ->limit(5)
                    ->get();

                if ($topTindakanMedisRaw->isEmpty()) {
                    $topTindakanMedisRaw = DB::table('pemeriksaan as p')
                        ->join('master_tindakan as mt', 'mt.id_tindakan', '=', 'p.id_tindakan')
                        ->whereNull('p.deleted_at')
                        ->whereNull('mt.deleted_at')
                        ->selectRaw('mt.nama_tindakan as nama, COALESCE(mt.kategori, "Tindakan") as kategori, COUNT(*) as total')
                        ->groupBy('mt.nama_tindakan', 'mt.kategori')
                        ->orderByDesc('total')
                        ->limit(5)
                        ->get();
                }

                if ($topTindakanMedisRaw->isEmpty()) {
                    $topTindakanMedisRaw = DB::table('master_tindakan')
                        ->where('status', 'AKTIF')
                        ->whereNull('deleted_at')
                        ->selectRaw('nama_tindakan as nama, COALESCE(kategori, "Tindakan") as kategori, 0 as total')
                        ->limit(5)
                        ->get();
                }

                $totTindakanMedis = (int) $topTindakanMedisRaw->sum('total');
                $topTindakanMedis = $topTindakanMedisRaw->map(function ($item) use ($totTindakanMedis): array {
                    $val = (int) $item->total;
                    $pct = $totTindakanMedis > 0 ? round(($val / $totTindakanMedis) * 100, 1) : 0.0;
                    return [
                        'nama' => (string) $item->nama,
                        'kategori' => (string) $item->kategori,
                        'total' => $val,
                        'persentase' => $pct,
                    ];
                })->values()->all();

                $secondaryChartConfig = [
                    'title' => 'Distribusi Disposisi & Tindakan Medis',
                    'subtitle' => 'Hasil keputusan klinis pemeriksaan medis & tindakan yang diberikan',
                    'action_url' => route('rekam-medis.index'),
                    'action_label' => 'Rekam Medis',
                    'unit' => 'pasien',
                    'empty_title' => 'Belum Ada Disposisi Klinis',
                    'empty_desc' => 'Keputusan akhir pemeriksaan santri akan otomatis terpetakan di sini.',
                    'items' => $disposisiItems,
                    'total' => $totDisposisi,
                    'topTindakan' => $topTindakanMedis,
                ];
                break;
        }

        $trendData = [
            'periode' => $periode,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'startDateFormatted' => ($periode === 'tahun_ini') ? 'Januari ' . $now->year : Carbon::parse($startDate)->translatedFormat('d M Y'),
            'endDateFormatted' => ($periode === 'tahun_ini') ? 'Desember ' . $now->year : Carbon::parse($endDate)->translatedFormat('d M Y'),
            'labels' => $labels,
            'fullDates' => $fullDates,

            // 5 Standard Trend Lines
            'dataTotal' => $dataTotal,
            'dataRawatJalanMurni' => $dataRawatJalanMurni,
            'dataAlihRawatInap' => $dataAlihRawatInap,
            'dataIzinPulang' => $dataIzinPulang,
            'dataRujukan' => $dataRujukan,

            // Backward compatibility aliases
            'dataRawatJalan' => $dataRawatJalanMurni,
            'dataRawatInap' => $dataAlihRawatInap,
            'dataPulangAsrama' => $dataRawatJalanMurni,
            'dataPulang' => $dataIzinPulang,
            'dataPulangRujuk' => $dataRujukan,

            'summary' => [
                'total_kunjungan' => $totalKunjunganTrend,
                'total_rawat_jalan_murni' => $totalRawatJalanMurniTrend,
                'total_alih_rawat_inap' => $totalAlihRawatInapTrend,
                'total_izin_pulang' => $totalIzinPulangTrend,
                'total_rujukan' => $totalRujukanTrend,

                // Backward compatibility aliases
                'total_rawat_jalan' => $totalRawatJalanMurniTrend,
                'total_rawat_inap' => $totalAlihRawatInapTrend,
                'total_pulang_asrama' => $totalRawatJalanMurniTrend,
                'total_pulang' => $totalIzinPulangTrend,
                'total_pulang_rujuk' => $totalRujukanTrend,

                'persen_rawat_jalan_murni' => $pctRJMurni,
                'persen_alih_rawat_inap' => $pctInap,
                'persen_izin_pulang' => $pctIzinPulang,
                'persen_rujukan' => $pctRujukan,

                // Backward compatibility aliases
                'persen_rj' => $pctRJMurni,
                'persen_ri' => $pctInap,
                'persen_pulang_asrama' => $pctRJMurni,
                'persen_pulang' => $pctIzinPulang,
                'persen_pulang_rujuk' => $pctRujukan,

                'rata_rata_harian' => $avgKunjungan,
                'puncak_kunjungan' => $maxVal,
                'hari_puncak' => $peakDate,
                'jumlah_hari' => $countDays,
                'keterangan_periode' => $keteranganPeriode,
            ],
            'topAsrama' => $topAsrama,
            'topDiagnosa' => $chartConfig['items'] ?? [],
            'totalKasusDiagnosa' => $chartConfig['total'] ?? 0,
            'chartConfig' => $chartConfig,
            'secondaryChartConfig' => $secondaryChartConfig,
            'topTindakanMedis' => $topTindakanMedis,
            'asramaSummaryList' => $asramaSummaryList,
        ];

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $trendData,
            ]);
        }

        return view('dashboard.index', [
            'user' => $user,
            'roleGroup' => $roleGroup,
            'viewPartial' => $viewPartial,
            'cards' => $cards,
            'antreanPoliList' => $antreanPoliList,
            'pasienInapList' => $pasienInapList,
            'antreanResepList' => $antreanResepList,
            'antreanKasirSiapBayar' => $antreanKasirSiapBayar,
            'antreanPendaftaranList' => $antreanPendaftaranList,
            'santriPerluLengkap' => $santriPerluLengkap,
            'santriBaruList' => $santriBaruList,
            'kamarList' => $kamarList,
            'logAktivitasTerbaru' => $logAktivitasTerbaru,
            'suratTerbaru' => $suratTerbaru,
            'todayDate' => Carbon::now('Asia/Jakarta')->translatedFormat('l, d F Y'),
            'totalPendaftaranHariIni' => $totalPendaftaranHariIni,
            'antreanPemeriksaanHariIni' => $antreanPemeriksaanHariIni,
            'rawatInapAktif' => $rawatInapAktif,
            'kasirMenunggu' => $kasirMenunggu,
            'obatKritisCount' => $obatKritisCount,
            'totalSantri' => $totalSantri,
            'daftarHariIni' => $totalPendaftaranHariIni,
            'antreanDokter' => $antreanPemeriksaanHariIni,
            'antreanKasir' => $kasirMenunggu,
            'stokKritis' => $obatKritisCount,
            'pendaftaranTerbaru' => $pendaftaranTerbaru,
            'obatKritisList' => $obatKritisList,
            'trendData' => $trendData,
            'topDiagnosa' => $topDiagnosa,
            'totalKasusDiagnosa' => $totalKasusDiagnosa,
            'chartConfig' => $chartConfig,
            'totalUangMasuk' => $totalUangMasuk,
            'transaksiLunas' => $transaksiLunas,
            'siapBayar' => $siapBayar,
            'roleChartItems' => $chartConfig['items'] ?? [],
            'secondaryChartConfig' => $secondaryChartConfig,
            'topTindakanMedis' => $topTindakanMedis,
            'totalTindakan' => $totalTindakan,
            'totalPenyakit' => $totalPenyakit,
            'totalLaporanKunjungan' => $totalLaporanKunjungan,
            'sekolahSummaryList' => $sekolahSummaryList,
            'asramaSummaryList' => $asramaSummaryList,
        ]);
    }
}
