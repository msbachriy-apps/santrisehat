<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\MasterObat;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function __construct(
        protected ReportService $reportService
    ) {}

    /**
     * Resolve date range from request (supports quick preset or custom dates).
     *
     * @return array{0: string, 1: string, 2: string}
     */
    protected function resolveDateRange(Request $request): array
    {
        $preset = (string) $request->input('preset', '');
        $now = Carbon::now('Asia/Jakarta');

        if ($preset === 'today') {
            return [$now->toDateString(), $now->toDateString(), 'today'];
        }
        if ($preset === '7days') {
            return [$now->copy()->subDays(6)->toDateString(), $now->toDateString(), '7days'];
        }
        if ($preset === 'this_month') {
            return [$now->copy()->startOfMonth()->toDateString(), $now->toDateString(), 'this_month'];
        }
        if ($preset === 'last_month') {
            $lastMonth = $now->copy()->subMonth();
            return [$lastMonth->startOfMonth()->toDateString(), $lastMonth->endOfMonth()->toDateString(), 'last_month'];
        }
        if ($preset === 'this_year') {
            return [$now->copy()->startOfYear()->toDateString(), $now->toDateString(), 'this_year'];
        }

        $startDate = (string) $request->input('start_date', $now->copy()->startOfMonth()->toDateString());
        $endDate = (string) $request->input('end_date', $now->toDateString());
        $currentPreset = ($request->filled('start_date') || $request->filled('end_date')) ? 'custom' : 'this_month';

        return [$startDate, $endDate, $currentPreset];
    }

    /**
     * Overview / Hub of all reporting modules (Pusat Laporan & Analitik).
     */
    public function index(Request $request): View|JsonResponse
    {
        [$startDate, $endDate, $activePreset] = $this->resolveDateRange($request);

        $asrama = $request->filled('asrama') ? trim((string) $request->input('asrama')) : null;
        $jenisPelayanan = $request->filled('jenis_pelayanan') ? trim((string) $request->input('jenis_pelayanan')) : null;
        $gender = $request->filled('gender') ? trim((string) $request->input('gender')) : null;
        $statusPembayaran = $request->filled('status_pembayaran') ? trim((string) $request->input('status_pembayaran')) : null;

        $kunjungan = $this->reportService->getLaporanKunjungan($startDate, $endDate, $jenisPelayanan, $asrama, $gender);
        $keuangan = $this->reportService->getLaporanKeuanganKasir($startDate, $endDate, $statusPembayaran);
        $morbiditas = $this->reportService->getTopPenyakit($startDate, $endDate, 10, $asrama, $gender);
        $mutasi = $this->reportService->getLaporanMutasiObat($startDate, $endDate);
        $rawatInapStats = $this->reportService->getLaporanRawatInap($startDate, $endDate);
        $obatAlerts = $this->reportService->getObatKritisDanFastMoving($startDate, $endDate, 5);
        $surveilansAsrama = $this->reportService->getSurveilansAsrama($startDate, $endDate, 8);
        $surveilansAsramaDetail = $this->reportService->getSurveilansAsramaDetail($startDate, $endDate, 10);
        $rekapDisposisi = $this->reportService->getRekapDisposisiKeputusan($startDate, $endDate);
        $rekomendasiMasyarakat = $this->reportService->getRekomendasiKesehatanMasyarakat($startDate, $endDate);
        $rekapSurat = $this->reportService->getRekapSuratMedis($startDate, $endDate);
        $arusKas = $this->reportService->getRingkasanArusKas($startDate, $endDate);
        $asramaList = \App\Models\Santri::getDistinctAsrama();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'data' => [
                    'kunjungan' => $kunjungan,
                    'keuangan' => $keuangan,
                    'morbiditas' => $morbiditas,
                    'mutasi_obat' => $mutasi,
                    'rawat_inap_stats' => $rawatInapStats,
                    'obat_alerts' => $obatAlerts,
                    'surveilans_asrama' => $surveilansAsrama,
                    'surveilans_asrama_detail' => $surveilansAsramaDetail,
                    'rekap_disposisi' => $rekapDisposisi,
                    'rekomendasi_masyarakat' => $rekomendasiMasyarakat,
                    'rekap_surat' => $rekapSurat,
                    'arus_kas' => $arusKas,
                ],
            ]);
        }

        return view('laporan.index', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'activePreset' => $activePreset,
            'selectedAsrama' => $asrama,
            'selectedPelayanan' => $jenisPelayanan,
            'selectedGender' => $gender,
            'selectedStatusPembayaran' => $statusPembayaran,
            'asramaList' => $asramaList,
            'kunjungan' => $kunjungan,
            'keuangan' => $keuangan,
            'morbiditas' => $morbiditas,
            'mutasi' => $mutasi,
            'rawatInapStats' => $rawatInapStats,
            'obatAlerts' => $obatAlerts,
            'surveilansAsrama' => $surveilansAsrama,
            'surveilansAsramaDetail' => $surveilansAsramaDetail,
            'rekapDisposisi' => $rekapDisposisi,
            'rekomendasiMasyarakat' => $rekomendasiMasyarakat,
            'rekapSurat' => $rekapSurat,
            'arusKas' => $arusKas,
        ]);
    }

    /**
     * Sub-Report 1: Patient Visits & Registration.
     */
    public function kunjungan(Request $request): View|JsonResponse
    {
        [$startDate, $endDate] = $this->resolveDateRange($request);
        $jenisPelayanan = $request->filled('jenis_pelayanan') ? (string) $request->input('jenis_pelayanan') : null;

        $data = $this->reportService->getLaporanKunjungan($startDate, $endDate, $jenisPelayanan);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'data' => $data,
            ]);
        }

        return view('laporan.kunjungan', [
            'data' => $data,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'jenisPelayanan' => $jenisPelayanan,
        ]);
    }

    /**
     * Sub-Report 2: Morbidity / Top 10 Diseases.
     */
    public function topPenyakit(Request $request): View|JsonResponse
    {
        [$startDate, $endDate] = $this->resolveDateRange($request);
        $limit = max(1, min(50, (int) $request->input('limit', 10)));

        $data = $this->reportService->getTopPenyakit($startDate, $endDate, $limit);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'data' => $data,
            ]);
        }

        return view('laporan.top_penyakit', [
            'data' => $data,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'limit' => $limit,
        ]);
    }

    /**
     * Sub-Report 3: Cashier Financial Revenue using v_laporan_pembayaran.
     */
    public function keuanganKasir(Request $request): View|JsonResponse
    {
        [$startDate, $endDate] = $this->resolveDateRange($request);
        $status = $request->filled('status') ? (string) $request->input('status') : null;

        $data = $this->reportService->getLaporanKeuanganKasir($startDate, $endDate, $status);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'data' => $data,
            ]);
        }

        return view('laporan.keuangan', [
            'data' => $data,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'statusFilter' => $status,
        ]);
    }

    /**
     * Sub-Report 4: Medicine Usage & Stock Mutation.
     */
    public function mutasiObat(Request $request): View|JsonResponse
    {
        [$startDate, $endDate] = $this->resolveDateRange($request);

        $data = $this->reportService->getLaporanMutasiObat($startDate, $endDate);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'data' => $data,
            ]);
        }

        return view('laporan.mutasi_obat', [
            'data' => $data,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }

    /**
     * Backward-compatible alias for medicine usage report.
     */
    public function pengeluaranObat(Request $request): View|JsonResponse
    {
        return $this->mutasiObat($request);
    }

    /**
     * Stream export visits report as CSV.
     */
    public function exportKunjunganCsv(Request $request): StreamedResponse
    {
        [$startDate, $endDate] = $this->resolveDateRange($request);
        $jenisPelayanan = $request->filled('jenis_pelayanan') ? (string) $request->input('jenis_pelayanan') : null;

        $report = $this->reportService->getLaporanKunjungan($startDate, $endDate, $jenisPelayanan);

        $filename = "laporan_kunjungan_{$startDate}_{$endDate}.csv";

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['Tanggal', 'Jumlah Kunjungan', 'Rawat Jalan', 'Rawat Inap']);
            foreach ($report['harian'] as $row) {
                fputcsv($handle, [
                    $row->tanggal_daftar,
                    $row->jumlah,
                    $row->rawat_jalan,
                    $row->rawat_inap,
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Stream export morbidity (top diseases) report as CSV.
     */
    public function exportMorbiditasCsv(Request $request): StreamedResponse
    {
        [$startDate, $endDate] = $this->resolveDateRange($request);
        $limit = max(1, min(100, (int) $request->input('limit', 10)));

        $report = $this->reportService->getTopPenyakit($startDate, $endDate, $limit);

        $filename = "laporan_morbiditas_top_{$limit}_{$startDate}_{$endDate}.csv";

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['Peringkat', 'Kode ICD-10', 'Nama Penyakit', 'Jumlah Kasus', 'Persentase (%)']);
            $rank = 1;
            foreach ($report['penyakit'] as $row) {
                fputcsv($handle, [
                    $rank++,
                    $row->kode_icd ?? '-',
                    $row->nama_penyakit,
                    $row->total_kasus,
                    $row->persentase . '%',
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Stream export medicine usage / mutation report as CSV.
     */
    public function exportObatCsv(Request $request): StreamedResponse
    {
        [$startDate, $endDate] = $this->resolveDateRange($request);

        $report = $this->reportService->getLaporanMutasiObat($startDate, $endDate);

        $filename = "laporan_mutasi_obat_{$startDate}_{$endDate}.csv";

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['ID Obat', 'Nama Obat', 'Satuan', 'Total Masuk', 'Total Keluar', 'Sisa Stok']);
            foreach ($report['obat'] as $row) {
                fputcsv($handle, [
                    $row->id_obat,
                    $row->nama_obat,
                    $row->satuan,
                    $row->total_masuk,
                    $row->total_keluar,
                    $row->sisa_stok,
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Stream export cashier financial report as CSV.
     */
    public function exportKeuanganCsv(Request $request): StreamedResponse
    {
        [$startDate, $endDate] = $this->resolveDateRange($request);
        $status = $request->filled('status') ? (string) $request->input('status') : null;

        $report = $this->reportService->getLaporanKeuanganKasir($startDate, $endDate, $status);

        $filename = "laporan_keuangan_kasir_{$startDate}_{$endDate}.csv";

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['No Pembayaran', 'Nama Santri / Pasien', 'Tanggal Bayar', 'Grand Total (Rp)', 'Status', 'Kasir']);
            foreach ($report['transaksi'] as $row) {
                fputcsv($handle, [
                    $row->no_pembayaran,
                    $row->nama,
                    $row->tanggal_bayar ?? '-',
                    number_format((float) $row->grand_total, 2, '.', ''),
                    $row->status,
                    $row->kasir ?? '-',
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Render printable version of summary reports (window.print).
     */
    public function cetak(Request $request): View
    {
        [$startDate, $endDate] = $this->resolveDateRange($request);
        $jenis = (string) $request->input('jenis', 'ringkasan');

        $asrama = $request->filled('asrama') ? trim((string) $request->input('asrama')) : null;
        $jenisPelayanan = $request->filled('jenis_pelayanan') ? trim((string) $request->input('jenis_pelayanan')) : null;
        $gender = $request->filled('gender') ? trim((string) $request->input('gender')) : null;
        $statusPembayaran = $request->filled('status_pembayaran') ? trim((string) $request->input('status_pembayaran')) : null;

        $kunjungan = $this->reportService->getLaporanKunjungan($startDate, $endDate, $jenisPelayanan, $asrama, $gender);
        $keuangan = $this->reportService->getLaporanKeuanganKasir($startDate, $endDate, $statusPembayaran);
        $morbiditas = $this->reportService->getTopPenyakit($startDate, $endDate, 10, $asrama, $gender);
        $mutasi = $this->reportService->getLaporanMutasiObat($startDate, $endDate);
        $rawatInapStats = $this->reportService->getLaporanRawatInap($startDate, $endDate);
        $obatAlerts = $this->reportService->getObatKritisDanFastMoving($startDate, $endDate, 5);
        $surveilansAsrama = $this->reportService->getSurveilansAsrama($startDate, $endDate, 10);
        $surveilansAsramaDetail = $this->reportService->getSurveilansAsramaDetail($startDate, $endDate, 10);
        $rekapDisposisi = $this->reportService->getRekapDisposisiKeputusan($startDate, $endDate);
        $rekomendasiMasyarakat = $this->reportService->getRekomendasiKesehatanMasyarakat($startDate, $endDate);
        $rekapSurat = $this->reportService->getRekapSuratMedis($startDate, $endDate);
        $arusKas = $this->reportService->getRingkasanArusKas($startDate, $endDate);
        $pengaturanKlinik = \App\Models\Pengaturan::first();

        return view('laporan.cetak', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'jenis' => $jenis,
            'selectedAsrama' => $asrama,
            'selectedPelayanan' => $jenisPelayanan,
            'selectedGender' => $gender,
            'selectedStatusPembayaran' => $statusPembayaran,
            'kunjungan' => $kunjungan,
            'keuangan' => $keuangan,
            'morbiditas' => $morbiditas,
            'mutasi' => $mutasi,
            'rawatInapStats' => $rawatInapStats,
            'obatAlerts' => $obatAlerts,
            'surveilansAsrama' => $surveilansAsrama,
            'surveilansAsramaDetail' => $surveilansAsramaDetail,
            'rekapDisposisi' => $rekapDisposisi,
            'rekomendasiMasyarakat' => $rekomendasiMasyarakat,
            'rekapSurat' => $rekapSurat,
            'arusKas' => $arusKas,
            'pengaturanKlinik' => $pengaturanKlinik,
        ]);
    }
}

