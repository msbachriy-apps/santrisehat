<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PembayaranStatus;
use App\Models\MasterObat;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Get aggregate report of patient visits.
     *
     * @return array{
     *     start_date: string,
     *     end_date: string,
     *     jenis_pelayanan: string|null,
     *     summary: array{
     *         total_kunjungan: int,
     *         total_rawat_jalan: int,
     *         total_rawat_inap: int,
     *         total_selesai: int,
     *         total_batal: int
     *     },
     *     harian: Collection<int, object{tanggal_daftar: string, jumlah: int|string, rawat_jalan: int|string, rawat_inap: int|string}>,
     *     per_asrama: Collection<int, object{asrama: string, jumlah: int|string}>
     * }
     */
    public function getLaporanKunjungan(
        string $startDate,
        string $endDate,
        ?string $jenisPelayanan = null,
        ?string $asrama = null,
        ?string $gender = null
    ): array {
        $query = DB::table('pendaftaran')
            ->join('santri', 'santri.id_santri', '=', 'pendaftaran.id_santri')
            ->whereDate('pendaftaran.tanggal_daftar', '>=', $startDate)
            ->whereDate('pendaftaran.tanggal_daftar', '<=', $endDate)
            ->whereNull('pendaftaran.deleted_at');

        if (! empty($jenisPelayanan)) {
            $query->where('pendaftaran.jenis_pelayanan', $jenisPelayanan);
        }

        if (! empty($asrama)) {
            $query->where('santri.asrama', $asrama);
        }

        if (! empty($gender)) {
            $query->where('santri.jenis_kelamin', $gender);
        }

        /** @var object{
         *     total_kunjungan: int|string|null,
         *     total_rawat_jalan: int|string|null,
         *     total_rawat_inap: int|string|null,
         *     total_selesai: int|string|null,
         *     total_batal: int|string|null,
         *     total_putra: int|string|null,
         *     total_putri: int|string|null
         * }|null $summaryRow */
        $summaryRow = (clone $query)
            ->selectRaw("
                COUNT(*) as total_kunjungan,
                SUM(CASE WHEN pendaftaran.jenis_pelayanan = 'RAWAT_JALAN' THEN 1 ELSE 0 END) as total_rawat_jalan,
                SUM(CASE WHEN pendaftaran.jenis_pelayanan = 'RAWAT_INAP' THEN 1 ELSE 0 END) as total_rawat_inap,
                SUM(CASE WHEN pendaftaran.status = 'SELESAI' THEN 1 ELSE 0 END) as total_selesai,
                SUM(CASE WHEN pendaftaran.status = 'BATAL' THEN 1 ELSE 0 END) as total_batal,
                SUM(CASE WHEN santri.jenis_kelamin = 'L' THEN 1 ELSE 0 END) as total_putra,
                SUM(CASE WHEN santri.jenis_kelamin = 'P' THEN 1 ELSE 0 END) as total_putri
            ")
            ->first();

        /** @var Collection<int, object{tanggal_daftar: string, jumlah: int|string, rawat_jalan: int|string, rawat_inap: int|string}> $harian */
        $harian = (clone $query)
            ->selectRaw("
                pendaftaran.tanggal_daftar,
                COUNT(*) as jumlah,
                SUM(CASE WHEN pendaftaran.jenis_pelayanan = 'RAWAT_JALAN' THEN 1 ELSE 0 END) as rawat_jalan,
                SUM(CASE WHEN pendaftaran.jenis_pelayanan = 'RAWAT_INAP' THEN 1 ELSE 0 END) as rawat_inap
            ")
            ->groupBy('pendaftaran.tanggal_daftar')
            ->orderBy('pendaftaran.tanggal_daftar', 'asc')
            ->get();

        /** @var Collection<int, object{asrama: string, jumlah: int|string}> $perAsrama */
        $perAsrama = (clone $query)
            ->selectRaw('COALESCE(NULLIF(TRIM(santri.asrama), ""), "Tidak Diketahui") as asrama, COUNT(*) as jumlah')
            ->groupBy(DB::raw('COALESCE(NULLIF(TRIM(santri.asrama), ""), "Tidak Diketahui")'))
            ->orderByDesc('jumlah')
            ->get();

        $totalKunjungan = 0;
        $totalRawatJalan = 0;
        $totalRawatInap = 0;
        $totalSelesai = 0;
        $totalBatal = 0;
        $totalPutra = 0;
        $totalPutri = 0;

        if ($summaryRow !== null) {
            $totalKunjungan = (int) $summaryRow->total_kunjungan;
            $totalRawatJalan = (int) $summaryRow->total_rawat_jalan;
            $totalRawatInap = (int) $summaryRow->total_rawat_inap;
            $totalSelesai = (int) $summaryRow->total_selesai;
            $totalBatal = (int) $summaryRow->total_batal;
            $totalPutra = (int) ($summaryRow->total_putra ?? 0);
            $totalPutri = (int) ($summaryRow->total_putri ?? 0);
        }

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'jenis_pelayanan' => $jenisPelayanan,
            'asrama' => $asrama,
            'gender' => $gender,
            'summary' => [
                'total_kunjungan' => $totalKunjungan,
                'total_rawat_jalan' => $totalRawatJalan,
                'total_rawat_inap' => $totalRawatInap,
                'total_selesai' => $totalSelesai,
                'total_batal' => $totalBatal,
                'total_putra' => $totalPutra,
                'total_putri' => $totalPutri,
            ],
            'harian' => $harian,
            'per_asrama' => $perAsrama,
        ];
    }

    /**
     * Get top diseases (10 penyakit terbanyak) with frequency and percentage,
     * optionally filtered by asrama and patient gender.
     *
     * @return array{
     *     start_date: string,
     *     end_date: string,
     *     total_kasus_terdiagnosis: int,
     *     penyakit: Collection<int, object{id_penyakit: int, kode_icd: string|null, nama_penyakit: string, total_kasus: int, persentase: float}>
     * }
     */
    public function getTopPenyakit(
        string $startDate,
        string $endDate,
        int $limit = 10,
        ?string $asrama = null,
        ?string $gender = null
    ): array {
        $baseQuery = DB::table('pemeriksaan')
            ->join('master_penyakit', 'master_penyakit.id_penyakit', '=', 'pemeriksaan.id_penyakit')
            ->join('pendaftaran', 'pendaftaran.id_pendaftaran', '=', 'pemeriksaan.id_pendaftaran')
            ->join('santri', 'santri.id_santri', '=', 'pendaftaran.id_santri')
            ->whereBetween('pemeriksaan.tanggal_pemeriksaan', [$startDate.' 00:00:00', $endDate.' 23:59:59'])
            ->whereNull('pemeriksaan.deleted_at')
            ->whereNull('pendaftaran.deleted_at');

        if (! empty($asrama)) {
            $baseQuery->where('santri.asrama', $asrama);
        }

        if (! empty($gender)) {
            $baseQuery->where('santri.jenis_kelamin', $gender);
        }

        $totalPemeriksaan = (clone $baseQuery)->count('pemeriksaan.id_pemeriksaan');

        /** @var Collection<int, object{id_penyakit: int, kode_icd: string|null, nama_penyakit: string, total_kasus: int|string}> $items */
        $items = (clone $baseQuery)
            ->select(
                'master_penyakit.id_penyakit',
                'master_penyakit.kode_icd',
                'master_penyakit.nama_penyakit',
                DB::raw('COUNT(pemeriksaan.id_pemeriksaan) as total_kasus')
            )
            ->groupBy('master_penyakit.id_penyakit', 'master_penyakit.kode_icd', 'master_penyakit.nama_penyakit')
            ->orderByDesc('total_kasus')
            ->limit($limit)
            ->get();

        /** @var Collection<int, object{id_penyakit: int, kode_icd: string|null, nama_penyakit: string, total_kasus: int, persentase: float}> $processed */
        $processed = $items->map(function (object $item) use ($totalPemeriksaan): object {
            $totalKasus = (int) $item->total_kasus;
            $persentase = $totalPemeriksaan > 0
                ? round(($totalKasus / $totalPemeriksaan) * 100, 2)
                : 0.0;

            return (object) [
                'id_penyakit' => (int) $item->id_penyakit,
                'kode_icd' => $item->kode_icd,
                'nama_penyakit' => (string) $item->nama_penyakit,
                'total_kasus' => $totalKasus,
                'persentase' => $persentase,
            ];
        });

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_kasus_terdiagnosis' => $totalPemeriksaan,
            'penyakit' => $processed,
        ];
    }

    /**
     * Get medicine usage and dispensing report.
     *
     * @return array{
     *     start_date: string,
     *     end_date: string,
     *     total_butir_terpakai: int,
     *     obat: Collection<int, object{id_obat: int, nama_obat: string, satuan: string, sisa_stok: int, total_terpakai: int|string, total_pasien: int|string}>
     * }
     */
    public function getLaporanPengeluaranObat(string $startDate, string $endDate): array
    {
        /** @var Collection<int, object{id_obat: int, nama_obat: string, satuan: string, sisa_stok: int, total_terpakai: int|string, total_pasien: int|string}> $items */
        $items = DB::table('apotek_detail')
            ->join('apotek', 'apotek.id_apotek', '=', 'apotek_detail.id_apotek')
            ->join('master_obat', 'master_obat.id_obat', '=', 'apotek_detail.id_obat')
            ->whereBetween('apotek.tanggal_penyerahan', [$startDate.' 00:00:00', $endDate.' 23:59:59'])
            ->whereNull('apotek.deleted_at')
            ->select(
                'master_obat.id_obat',
                'master_obat.nama_obat',
                'master_obat.satuan',
                'master_obat.stok as sisa_stok',
                DB::raw('SUM(apotek_detail.qty) as total_terpakai'),
                DB::raw('COUNT(DISTINCT apotek.id_santri) as total_pasien')
            )
            ->groupBy('master_obat.id_obat', 'master_obat.nama_obat', 'master_obat.satuan', 'master_obat.stok')
            ->orderByDesc('total_terpakai')
            ->get();

        $totalButir = (int) $items->sum('total_terpakai');

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_butir_terpakai' => $totalButir,
            'obat' => $items,
        ];
    }

    /**
     * Get cashier financial revenue report.
     *
     * @return array{
     *     start_date: string,
     *     end_date: string,
     *     summary: array{
     *         total_transaksi: int,
     *         total_pendapatan: float,
     *         total_pendaftaran: float,
     *         total_tindakan: float,
     *         total_rawat_inap: float,
     *         total_surat: float,
     *         total_diskon: float
     *     },
     *     metode_pembayaran: Collection<int, object{metode_pembayaran: string, total_transaksi: int|string, subtotal: float|string}>,
     *     harian: Collection<int, object{tanggal: string, total_transaksi: int|string, pendapatan_harian: float|string}>
     * }
     */
    /**
     * Get cashier financial revenue report using v_laporan_pembayaran with status filter.
     *
     * @return array{
     *     start_date: string,
     *     end_date: string,
     *     status_filter: string|null,
     *     summary: array{
     *         total_transaksi: int,
     *         total_pendapatan: float,
     *         total_pendaftaran: float,
     *         total_tindakan: float,
     *         total_rawat_inap: float,
     *         total_surat: float,
     *         total_diskon: float,
     *         total_belum_lunas: float
     *     },
     *     metode_pembayaran: Collection<int, object{metode_pembayaran: string, total_transaksi: int|string, subtotal: float|string}>,
     *     harian: Collection<int, object{tanggal: string, total_transaksi: int|string, pendapatan_harian: float|string}>,
     *     transaksi: Collection<int, object>
     * }
     */
    public function getLaporanKeuanganKasir(string $startDate, string $endDate, ?string $status = null): array
    {
        $statusNorm = ! empty($status) && strtoupper($status) !== 'SEMUA' ? strtoupper($status) : null;

        // Query view v_laporan_pembayaran for transactions list
        try {
            $viewQuery = DB::table('v_laporan_pembayaran');
            if ($statusNorm !== null) {
                $viewQuery->where('status', $statusNorm);
            }
            $viewQuery->where(function ($q) use ($startDate, $endDate): void {
                $q->whereBetween('tanggal_bayar', [$startDate.' 00:00:00', $endDate.' 23:59:59'])
                    ->orWhere(function ($q2) use ($startDate, $endDate): void {
                        $q2->whereNull('tanggal_bayar')
                            ->whereExists(function ($sub) use ($startDate, $endDate): void {
                                $sub->select(DB::raw(1))
                                    ->from('pembayaran')
                                    ->whereColumn('pembayaran.id_pembayaran', 'v_laporan_pembayaran.id_pembayaran')
                                    ->whereBetween('pembayaran.created_at', [$startDate.' 00:00:00', $endDate.' 23:59:59']);
                            });
                    });
            });
            /** @var Collection<int, object> $transaksi */
            $transaksi = $viewQuery->orderByDesc('id_pembayaran')->get();
        } catch (\Throwable) {
            $fallbackQuery = DB::table('pembayaran as pb')
                ->join('pendaftaran as pd', 'pd.id_pendaftaran', '=', 'pb.id_pendaftaran')
                ->join('santri as s', 's.id_santri', '=', 'pd.id_santri')
                ->leftJoin('users as u', 'u.id_user', '=', 'pb.kasir')
                ->whereNull('pb.deleted_at')
                ->select([
                    'pb.id_pembayaran',
                    'pb.no_pembayaran',
                    's.nama',
                    'pb.tanggal_bayar',
                    'pb.grand_total',
                    'pb.status',
                    'u.nama_lengkap as kasir',
                ]);

            if ($statusNorm !== null) {
                $fallbackQuery->where('pb.status', $statusNorm);
            }
            $fallbackQuery->whereBetween('pb.created_at', [$startDate.' 00:00:00', $endDate.' 23:59:59']);
            /** @var Collection<int, object> $transaksi */
            $transaksi = $fallbackQuery->orderByDesc('pb.id_pembayaran')->get();
        }

        // Aggregate summary metrics
        $summaryQuery = DB::table('pembayaran')
            ->whereNull('deleted_at');

        if ($statusNorm !== null) {
            $summaryQuery->where('status', $statusNorm);
        }

        $summaryRow = (clone $summaryQuery)
            ->where(function ($q) use ($startDate, $endDate): void {
                $q->whereBetween('tanggal_bayar', [$startDate.' 00:00:00', $endDate.' 23:59:59'])
                    ->orWhere(function ($q2) use ($startDate, $endDate): void {
                        $q2->whereNull('tanggal_bayar')
                            ->whereBetween('created_at', [$startDate.' 00:00:00', $endDate.' 23:59:59']);
                    });
            })
            ->selectRaw('
                COUNT(*) as total_transaksi,
                SUM(CASE WHEN status = "LUNAS" THEN grand_total ELSE 0 END) as total_pendapatan,
                SUM(CASE WHEN status = "BELUM_LUNAS" THEN grand_total ELSE 0 END) as total_belum_lunas,
                SUM(biaya_pendaftaran) as total_pendaftaran,
                SUM(biaya_tindakan) as total_tindakan,
                SUM(biaya_rawat_inap) as total_rawat_inap,
                SUM(biaya_surat) as total_surat,
                SUM(diskon) as total_diskon
            ')
            ->first();

        /** @var Collection<int, object{metode_pembayaran: string, total_transaksi: int|string, subtotal: float|string}> $metode */
        $metode = DB::table('pembayaran')
            ->where('status', PembayaranStatus::Lunas->value)
            ->whereBetween('tanggal_bayar', [$startDate.' 00:00:00', $endDate.' 23:59:59'])
            ->whereNull('deleted_at')
            ->select(
                'metode_pembayaran',
                DB::raw('COUNT(*) as total_transaksi'),
                DB::raw('SUM(grand_total) as subtotal')
            )
            ->groupBy('metode_pembayaran')
            ->get();

        /** @var Collection<int, object{tanggal: string, total_transaksi: int|string, pendapatan_harian: float|string}> $harian */
        $harian = DB::table('pembayaran')
            ->where('status', PembayaranStatus::Lunas->value)
            ->whereBetween('tanggal_bayar', [$startDate.' 00:00:00', $endDate.' 23:59:59'])
            ->whereNull('deleted_at')
            ->select(
                DB::raw('DATE(tanggal_bayar) as tanggal'),
                DB::raw('COUNT(*) as total_transaksi'),
                DB::raw('SUM(grand_total) as pendapatan_harian')
            )
            ->groupBy(DB::raw('DATE(tanggal_bayar)'))
            ->orderBy('tanggal', 'asc')
            ->get();

        $totalTransaksi = 0;
        $totalPendapatan = 0.0;
        $totalBelumLunas = 0.0;
        $totalPendaftaran = 0.0;
        $totalTindakan = 0.0;
        $totalRawatInap = 0.0;
        $totalSurat = 0.0;
        $totalDiskon = 0.0;

        if ($summaryRow !== null) {
            $totalTransaksi = (int) $summaryRow->total_transaksi;
            $totalPendapatan = (float) $summaryRow->total_pendapatan;
            $totalBelumLunas = (float) ($summaryRow->total_belum_lunas ?? 0);
            $totalPendaftaran = (float) $summaryRow->total_pendaftaran;
            $totalTindakan = (float) $summaryRow->total_tindakan;
            $totalRawatInap = (float) $summaryRow->total_rawat_inap;
            $totalSurat = (float) $summaryRow->total_surat;
            $totalDiskon = (float) $summaryRow->total_diskon;
        }

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status_filter' => $statusNorm,
            'summary' => [
                'total_transaksi' => $totalTransaksi,
                'total_pendapatan' => $totalPendapatan,
                'total_belum_lunas' => $totalBelumLunas,
                'total_pendaftaran' => $totalPendaftaran,
                'total_tindakan' => $totalTindakan,
                'total_rawat_inap' => $totalRawatInap,
                'total_surat' => $totalSurat,
                'total_diskon' => $totalDiskon,
            ],
            'metode_pembayaran' => $metode,
            'harian' => $harian,
            'transaksi' => $transaksi,
        ];
    }

    /**
     * Get medicine stock mutation report (rekap penerimaan stok vs pengeluaran apotek).
     *
     * @return array{
     *     start_date: string,
     *     end_date: string,
     *     total_masuk: int,
     *     total_keluar: int,
     *     obat: Collection<int, object{id_obat: int, nama_obat: string, satuan: string, sisa_stok: int, total_masuk: int, total_keluar: int, is_bergerak: bool}>
     * }
     */
    public function getLaporanMutasiObat(string $startDate, string $endDate): array
    {
        $obats = MasterObat::query()
            ->where('status', 'AKTIF')
            ->orderBy('nama_obat')
            ->get();

        $masukMap = DB::table('stok_masuk')
            ->whereBetween('tanggal_masuk', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->select('id_obat', DB::raw('SUM(jumlah) as total_masuk'))
            ->groupBy('id_obat')
            ->pluck('total_masuk', 'id_obat');

        $keluarMap = DB::table('stok_keluar')
            ->whereBetween('tanggal_keluar', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->select('id_obat', DB::raw('SUM(jumlah) as total_keluar'))
            ->groupBy('id_obat')
            ->pluck('total_keluar', 'id_obat');

        $items = $obats->map(function (MasterObat $obat) use ($masukMap, $keluarMap): object {
            $masuk = (int) ($masukMap[$obat->id_obat] ?? 0);
            $keluar = (int) ($keluarMap[$obat->id_obat] ?? 0);

            return (object) [
                'id_obat' => $obat->id_obat,
                'nama_obat' => $obat->nama_obat,
                'satuan' => $obat->satuan,
                'sisa_stok' => $obat->stok,
                'total_masuk' => $masuk,
                'total_keluar' => $keluar,
                'is_bergerak' => ($masuk > 0 || $keluar > 0),
            ];
        });

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_masuk' => (int) $masukMap->sum(),
            'total_keluar' => (int) $keluarMap->sum(),
            'obat' => $items,
        ];
    }

    /**
     * Get inpatient (rawat inap) operational monitoring metrics.
     *
     * @return array{
     *     total_admisi: int,
     *     sedang_dirawat: int,
     *     sembuh: int,
     *     rujuk: int,
     *     pulang: int,
     *     total_kamar: int
     * }
     */
    public function getLaporanRawatInap(string $startDate, string $endDate): array
    {
        $query = DB::table('rawat_inap')
            ->whereNull('deleted_at')
            ->whereBetween('tanggal_masuk', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);

        $totalAdmisi = (clone $query)->count();
        $sedangDirawat = DB::table('rawat_inap')
            ->whereNull('deleted_at')
            ->where('status', 'DIRAWAT')
            ->count();
        $sembuh = (clone $query)->where('hasil_akhir', 'SEMBUH')->count();
        $rujuk = (clone $query)->where('hasil_akhir', 'RUJUK')->count();
        $pulang = (clone $query)->where('hasil_akhir', 'PULANG')->count();

        $totalKamar = DB::table('master_kamar')->count();

        return [
            'total_admisi' => $totalAdmisi,
            'sedang_dirawat' => $sedangDirawat,
            'sembuh' => $sembuh,
            'rujuk' => $rujuk,
            'pulang' => $pulang,
            'total_kamar' => $totalKamar,
        ];
    }

    /**
     * Get list of critically low stock medicines and top dispensed (fast-moving) medicines.
     *
     * @return array{
     *     kritis: Collection<int, MasterObat>,
     *     fast_moving: Collection<int, object{id_obat: int, nama_obat: string, satuan: string, stok: int, total_keluar: int|string}>
     * }
     */
    public function getObatKritisDanFastMoving(string $startDate, string $endDate, int $limit = 5): array
    {
        $kritis = MasterObat::query()
            ->where('status', 'AKTIF')
            ->where(function ($q): void {
                $q->whereColumn('stok', '<=', 'stok_minimum')
                    ->orWhere('stok', '<=', 10);
            })
            ->orderBy('stok', 'asc')
            ->limit(10)
            ->get(['id_obat', 'kode_obat', 'nama_obat', 'satuan', 'stok', 'stok_minimum', 'lokasi_rak']);

        $fastMoving = DB::table('apotek_detail')
            ->join('apotek', 'apotek.id_apotek', '=', 'apotek_detail.id_apotek')
            ->join('master_obat', 'master_obat.id_obat', '=', 'apotek_detail.id_obat')
            ->whereBetween('apotek.tanggal_penyerahan', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->whereNull('apotek.deleted_at')
            ->select(
                'master_obat.id_obat',
                'master_obat.nama_obat',
                'master_obat.satuan',
                'master_obat.stok',
                DB::raw('SUM(apotek_detail.qty) as total_keluar')
            )
            ->groupBy('master_obat.id_obat', 'master_obat.nama_obat', 'master_obat.satuan', 'master_obat.stok')
            ->orderByDesc('total_keluar')
            ->limit($limit)
            ->get();

        return [
            'kritis' => $kritis,
            'fast_moving' => $fastMoving,
        ];
    }

    /**
     * Get asrama health surveillance metrics (cluster outbreak detection).
     *
     * @return Collection<int, object{asrama: string, total_kasus: int|string}>
     */
    public function getSurveilansAsrama(string $startDate, string $endDate, int $limit = 8): Collection
    {
        return DB::table('pendaftaran')
            ->join('santri', 'santri.id_santri', '=', 'pendaftaran.id_santri')
            ->whereDate('pendaftaran.tanggal_daftar', '>=', $startDate)
            ->whereDate('pendaftaran.tanggal_daftar', '<=', $endDate)
            ->whereNull('pendaftaran.deleted_at')
            ->selectRaw('COALESCE(NULLIF(TRIM(santri.asrama), ""), "Lainnya / Umum") as asrama, COUNT(*) as total_kasus')
            ->groupBy(DB::raw('COALESCE(NULLIF(TRIM(santri.asrama), ""), "Lainnya / Umum")'))
            ->orderByDesc('total_kasus')
            ->limit($limit)
            ->get();
    }

    /**
     * Get detailed asrama surveillance with room clusters, dominant diagnosis, and risk level.
     *
     * @return array{
     *     total_pasien_periode: int,
     *     asrama_terbanyak: \Illuminate\Support\Collection<int, object>
     * }
     */
    public function getSurveilansAsramaDetail(string $startDate, string $endDate, int $limit = 10): array
    {
        $totalPasien = DB::table('pendaftaran')
            ->whereDate('tanggal_daftar', '>=', $startDate)
            ->whereDate('tanggal_daftar', '<=', $endDate)
            ->whereNull('deleted_at')
            ->count();

        $asramaRows = DB::table('pendaftaran')
            ->join('santri', 'santri.id_santri', '=', 'pendaftaran.id_santri')
            ->whereDate('pendaftaran.tanggal_daftar', '>=', $startDate)
            ->whereDate('pendaftaran.tanggal_daftar', '<=', $endDate)
            ->whereNull('pendaftaran.deleted_at')
            ->selectRaw('COALESCE(NULLIF(TRIM(santri.asrama), ""), "Lainnya / Umum") as asrama, COUNT(*) as total_kasus')
            ->groupBy(DB::raw('COALESCE(NULLIF(TRIM(santri.asrama), ""), "Lainnya / Umum")'))
            ->orderByDesc('total_kasus')
            ->limit($limit)
            ->get();

        $enhanced = $asramaRows->map(function ($row) use ($startDate, $endDate, $totalPasien): object {
            $asramaName = $row->asrama;
            $totalKasus = (int) $row->total_kasus;
            $persentase = $totalPasien > 0 ? round(($totalKasus / $totalPasien) * 100, 1) : 0.0;

            // Cari kamar dengan kasus terbanyak di asrama ini
            $kamarTop = DB::table('pendaftaran')
                ->join('santri', 'santri.id_santri', '=', 'pendaftaran.id_santri')
                ->whereDate('pendaftaran.tanggal_daftar', '>=', $startDate)
                ->whereDate('pendaftaran.tanggal_daftar', '<=', $endDate)
                ->whereNull('pendaftaran.deleted_at')
                ->where(function ($q) use ($asramaName): void {
                    if ($asramaName === 'Lainnya / Umum') {
                        $q->whereNull('santri.asrama')->orWhere('santri.asrama', '');
                    } else {
                        $q->where('santri.asrama', $asramaName);
                    }
                })
                ->whereNotNull('santri.kamar')
                ->where('santri.kamar', '!=', '')
                ->selectRaw('santri.kamar, COUNT(*) as jml')
                ->groupBy('santri.kamar')
                ->orderByDesc('jml')
                ->first();

            // Cari diagnosa terbanyak dari santri asrama ini
            $penyakitTop = DB::table('pemeriksaan')
                ->join('pendaftaran', 'pendaftaran.id_pendaftaran', '=', 'pemeriksaan.id_pendaftaran')
                ->join('santri', 'santri.id_santri', '=', 'pendaftaran.id_santri')
                ->leftJoin('master_penyakit', 'master_penyakit.id_penyakit', '=', 'pemeriksaan.id_penyakit')
                ->whereDate('pemeriksaan.tanggal_pemeriksaan', '>=', $startDate)
                ->whereDate('pemeriksaan.tanggal_pemeriksaan', '<=', $endDate)
                ->whereNull('pemeriksaan.deleted_at')
                ->where(function ($q) use ($asramaName): void {
                    if ($asramaName === 'Lainnya / Umum') {
                        $q->whereNull('santri.asrama')->orWhere('santri.asrama', '');
                    } else {
                        $q->where('santri.asrama', $asramaName);
                    }
                })
                ->selectRaw('COALESCE(master_penyakit.nama_penyakit, pemeriksaan.diagnosa, "Belum Terdiagnosa") as nama_penyakit, COUNT(*) as jml')
                ->groupBy(DB::raw('COALESCE(master_penyakit.nama_penyakit, pemeriksaan.diagnosa, "Belum Terdiagnosa")'))
                ->orderByDesc('jml')
                ->first();

            $tingkatRisiko = 'RENDAH';
            if ($persentase >= 25 || $totalKasus >= 10) {
                $tingkatRisiko = 'TINGGI';
            } elseif ($persentase >= 12 || $totalKasus >= 5) {
                $tingkatRisiko = 'SEDANG';
            }

            return (object) [
                'asrama' => $asramaName,
                'total_kasus' => $totalKasus,
                'persentase' => $persentase,
                'kamar_terbanyak' => $kamarTop ? ($kamarTop->kamar . ' (' . $kamarTop->jml . ' pasien)') : 'Merata',
                'penyakit_dominan' => $penyakitTop ? ($penyakitTop->nama_penyakit . ' (' . $penyakitTop->jml . ' kasus)') : 'Pemeriksaan Umum',
                'tingkat_risiko' => $tingkatRisiko,
            ];
        });

        return [
            'total_pasien_periode' => $totalPasien,
            'asrama_terbanyak' => $enhanced,
        ];
    }

    /**
     * Get summary of clinical decisions (disposition) from Outpatient (Pemeriksaan) and Inpatient (Rawat Inap).
     *
     * @return array{
     *     pemeriksaan: array{
     *         total: int,
     *         rawat_jalan: int,
     *         istirahat_asrama: int,
     *         rawat_inap: int,
     *         rujuk: int
     *     },
     *     rawat_inap: array{
     *         total_admisi: int,
     *         sembuh: int,
     *         pulang: int,
     *         rujuk: int,
     *         sedang_dirawat: int
     *     },
     *     rekap_global: array{
     *         total_pasien: int,
     *         total_sembuh_jalan: int,
     *         total_istirahat: int,
     *         total_opname: int,
     *         total_rujuk_rs: int
     *     }
     * }
     */
    public function getRekapDisposisiKeputusan(string $startDate, string $endDate): array
    {
        // 1. Data dari Poli Pemeriksaan
        $periksaQuery = DB::table('pemeriksaan')
            ->whereDate('tanggal_pemeriksaan', '>=', $startDate)
            ->whereDate('tanggal_pemeriksaan', '<=', $endDate)
            ->whereNull('deleted_at');

        $totalPeriksa = (clone $periksaQuery)->count();
        $rawatJalan = (clone $periksaQuery)->where('keputusan_akhir', 'RAWAT_JALAN')->count();
        $istirahatAsrama = (clone $periksaQuery)->where('keputusan_akhir', 'PULANG')->count();
        $rawatInapAdmisi = (clone $periksaQuery)->where('keputusan_akhir', 'RAWAT_INAP')->count();
        $rujukPeriksa = (clone $periksaQuery)->where('keputusan_akhir', 'RUJUK')->count();

        // 2. Data dari Rawat Inap
        $riQuery = DB::table('rawat_inap')
            ->whereDate('tanggal_masuk', '>=', $startDate)
            ->whereDate('tanggal_masuk', '<=', $endDate)
            ->whereNull('deleted_at');

        $totalAdmisi = (clone $riQuery)->count();
        $sembuhRI = (clone $riQuery)->where('hasil_akhir', 'SEMBUH')->count();
        $pulangRI = (clone $riQuery)->where('hasil_akhir', 'PULANG')->count();
        $rujukRI = (clone $riQuery)->where('hasil_akhir', 'RUJUK')->count();
        $sedangDirawat = DB::table('rawat_inap')
            ->whereNull('deleted_at')
            ->where('status', 'DIRAWAT')
            ->count();

        // 3. Ringkasan Disposisi Global Pasien
        $totalPasienUnik = DB::table('pendaftaran')
            ->whereDate('tanggal_daftar', '>=', $startDate)
            ->whereDate('tanggal_daftar', '<=', $endDate)
            ->whereNull('deleted_at')
            ->count();

        return [
            'pemeriksaan' => [
                'total' => $totalPeriksa,
                'rawat_jalan' => $rawatJalan,
                'istirahat_asrama' => $istirahatAsrama,
                'rawat_inap' => $rawatInapAdmisi,
                'rujuk' => $rujukPeriksa,
            ],
            'rawat_inap' => [
                'total_admisi' => $totalAdmisi,
                'sembuh' => $sembuhRI,
                'pulang' => $pulangRI,
                'rujuk' => $rujukRI,
                'sedang_dirawat' => $sedangDirawat,
            ],
            'rekap_global' => [
                'total_pasien' => $totalPasienUnik > 0 ? $totalPasienUnik : ($totalPeriksa + $totalAdmisi),
                'total_sembuh_jalan' => $rawatJalan + $sembuhRI,
                'total_istirahat' => $istirahatAsrama + $pulangRI,
                'total_opname' => $rawatInapAdmisi + $totalAdmisi,
                'total_rujuk_rs' => $rujukPeriksa + $rujukRI,
            ],
        ];
    }

    /**
     * Generate Public Health & Hygiene Recommendations for Pesantren management
     * based on active disease clusters and affected dormitories.
     *
     * @return array<int, array{
     *     kategori: string,
     *     urgensi: 'KRITIS'|'TINGGI'|'SEDANG'|'PREVENTIF',
     *     warna: string,
     *     icon: string,
     *     diagnosa: string,
     *     jumlah_kasus: int,
     *     asrama_terdampak: string,
     *     rekomendasi: array<int, string>,
     *     pihak_terkait: string
     * }>
     */
    public function getRekomendasiKesehatanMasyarakat(string $startDate, string $endDate): array
    {
        // Ambil diagnosa yang terjadi pada periode ini
        $diagnosaRows = DB::table('pemeriksaan')
            ->join('pendaftaran', 'pendaftaran.id_pendaftaran', '=', 'pemeriksaan.id_pendaftaran')
            ->join('santri', 'santri.id_santri', '=', 'pendaftaran.id_santri')
            ->leftJoin('master_penyakit', 'master_penyakit.id_penyakit', '=', 'pemeriksaan.id_penyakit')
            ->whereDate('pemeriksaan.tanggal_pemeriksaan', '>=', $startDate)
            ->whereDate('pemeriksaan.tanggal_pemeriksaan', '<=', $endDate)
            ->whereNull('pemeriksaan.deleted_at')
            ->select(
                DB::raw('COALESCE(master_penyakit.nama_penyakit, pemeriksaan.diagnosa, "Umum") as nama_penyakit'),
                DB::raw('COALESCE(master_penyakit.kode_icd, "-") as kode_icd'),
                'santri.asrama',
                'santri.kamar'
            )
            ->get();

        $rekomendasiList = [];

        // 1. Cek Kasus DBD / Demam Berdarah / Nyamuk
        $dbdCases = $diagnosaRows->filter(function ($item): bool {
            $text = strtolower($item->nama_penyakit . ' ' . $item->kode_icd);
            return str_contains($text, 'dbd') || str_contains($text, 'dengue') || str_contains($text, 'dhf') || str_contains($text, 'a90') || str_contains($text, 'a91') || str_contains($text, 'malaria');
        });
        if ($dbdCases->count() > 0) {
            $asramaCluster = $dbdCases->pluck('asrama')->filter()->countBy()->sortDesc()->keys()->first() ?? 'Seluruh Asrama';
            $rekomendasiList[] = [
                'kategori' => 'Pencegahan Vektor Nyamuk (Demam Berdarah / DBD / Malaria)',
                'urgensi' => 'KRITIS',
                'warna' => 'rose',
                'icon' => 'bi-radioactive',
                'diagnosa' => 'Demam Berdarah Dengue / Malaria',
                'jumlah_kasus' => $dbdCases->count(),
                'asrama_terdampak' => (string) $asramaCluster,
                'rekomendasi' => [
                    'Lakukan Fogging (pengasapan insektisida) massal di area asrama terdampak dan radius 100 meter sekitarnya.',
                    'Gerakan serentak PSN 3M Plus: Menguras bak mandi santri, menutup rapat tempat penampungan air, dan mendaur ulang barang bekas.',
                    'Taburkan bubuk Abate / Larvasida pada bak penampungan air wudhu, bak kamar mandi asrama, dan kolam.',
                    'Inspeksi talang air atap asrama, pot tanaman, dan selokan yang berpotensi menjadi sarang jentik nyamuk.',
                ],
                'pihak_terkait' => 'Bagian Kebersihan & Lingkungan Pesantren, Pengurus Asrama ' . $asramaCluster . ', Petugas Poskestren',
            ];
        }

        // 2. Cek Kasus Scabies / Kudis / Infeksi Kulit Menular
        $scabiesCases = $diagnosaRows->filter(function ($item): bool {
            $text = strtolower($item->nama_penyakit . ' ' . $item->kode_icd);
            return str_contains($text, 'scabies') || str_contains($text, 'skabies') || str_contains($text, 'kudis') || str_contains($text, 'b86') || str_contains($text, 'tinea') || str_contains($text, 'jamur kulit') || str_contains($text, 'dermatitis');
        });
        if ($scabiesCases->count() > 0) {
            $asramaCluster = $scabiesCases->pluck('asrama')->filter()->countBy()->sortDesc()->keys()->first() ?? 'Asrama Terpapar';
            $rekomendasiList[] = [
                'kategori' => 'Sanitasi Kamar & Pencegahan Penyakit Kulit (Scabies / Kudis)',
                'urgensi' => 'TINGGI',
                'warna' => 'amber',
                'icon' => 'bi-shield-exclamation',
                'diagnosa' => 'Scabies / Infeksi Jamur Kulit Santri',
                'jumlah_kasus' => $scabiesCases->count(),
                'asrama_terdampak' => (string) $asramaCluster,
                'rekomendasi' => [
                    'Instruksikan gerakan serentak "Jemur Kasur Santri Massal" di bawah terik matahari minimal 2x seminggu.',
                    'Cuci seluruh sprei, sarung bantal, selimut, dan pakaian santri sekamar dengan air panas (minimal 60°C).',
                    'Larangan keras saling bertukar pakaian, handuk, sarung, maupun tempat tidur antar santri.',
                    'Lakukan pengobatan massal serentak bagi seluruh teman sekamar yang bergejala gatal malam hari.',
                ],
                'pihak_terkait' => 'Lurah Asrama, Pengurus Kamar ' . $asramaCluster . ', Satgas Sanitasi Santri',
            ];
        }

        // 3. Cek Kasus Diare / Gastroenteritis / Typoid (Infeksi Pencernaan)
        $diareCases = $diagnosaRows->filter(function ($item): bool {
            $text = strtolower($item->nama_penyakit . ' ' . $item->kode_icd);
            return str_contains($text, 'diare') || str_contains($text, 'gastroenteritis') || str_contains($text, 'a09') || str_contains($text, 'typhoid') || str_contains($text, 'tipes') || str_contains($text, 'a01') || str_contains($text, 'muntaber');
        });
        if ($diareCases->count() > 0) {
            $asramaCluster = $diareCases->pluck('asrama')->filter()->countBy()->sortDesc()->keys()->first() ?? 'Lingkungan Pondok';
            $rekomendasiList[] = [
                'kategori' => 'Higienitas Dapur, Depot Air Minum & Sanitasi Makanan (Diare / Typoid)',
                'urgensi' => 'TINGGI',
                'warna' => 'orange',
                'icon' => 'bi-cup-straw',
                'diagnosa' => 'Gastroenteritis / Diare Akut / Demam Typoid',
                'jumlah_kasus' => $diareCases->count(),
                'asrama_terdampak' => (string) $asramaCluster,
                'rekomendasi' => [
                    'Inspeksi mendadak kelayakan sanitasi depot air minum isi ulang & filter air minum santri.',
                    'Periksa kebersihan dapur umum pesantren dan kantin pondok (proses pengolahan makanan matang & tertutup).',
                    'Wajibkan sosialisasi Cuci Tangan Pakai Sabun (CTPS) dengan air mengalir sebelum santri makan.',
                    'Pastikan santri yang bergejala rehidrasi cukup dengan larutan oralit / air elektrolit di poskestren.',
                ],
                'pihak_terkait' => 'Koordinator Dapur Santri, Pengelola Kantin Pondok, Bagian Sarpras Air Minum',
            ];
        }

        // 4. Cek Kasus ISPA / Batuk / Flu / Faringitis (Pernapasan)
        $ispaCases = $diagnosaRows->filter(function ($item): bool {
            $text = strtolower($item->nama_penyakit . ' ' . $item->kode_icd);
            return str_contains($text, 'ispa') || str_contains($text, 'influenza') || str_contains($text, 'flu') || str_contains($text, 'faringitis') || str_contains($text, 'batuk') || str_contains($text, 'j00') || str_contains($text, 'j06');
        });
        if ($ispaCases->count() > 0) {
            $asramaCluster = $ispaCases->pluck('asrama')->filter()->countBy()->sortDesc()->keys()->first() ?? 'Seluruh Kamar';
            $rekomendasiList[] = [
                'kategori' => 'Kesehatan Udara & Etiket Batuk (ISPA / Influenza / Batuk Pilek)',
                'urgensi' => 'SEDANG',
                'warna' => 'blue',
                'icon' => 'bi-wind',
                'diagnosa' => 'Infeksi Saluran Pernapasan Akut (ISPA)',
                'jumlah_kasus' => $ispaCases->count(),
                'asrama_terdampak' => (string) $asramaCluster,
                'rekomendasi' => [
                    'Buka seluruh jendela kamar dan ventilasi asrama setiap pagi hari agar sirkulasi udara lancar.',
                    'Bagikan masker medis kepada santri yang bergejala batuk/pilek dan edukasikan etiket batuk bersih.',
                    'Anjurkan istirahat cukup dan konsumsi vitamin C / multivitamin serta air hangat bagi santri.',
                ],
                'pihak_terkait' => 'Pengurus Asrama, Tim UKS / Kader Kesehatan Santri',
            ];
        }

        // 5. Cek Kasus Sakit Mata / Konjungtivitis
        $mataCases = $diagnosaRows->filter(function ($item): bool {
            $text = strtolower($item->nama_penyakit . ' ' . $item->kode_icd);
            return str_contains($text, 'konjungtivitis') || str_contains($text, 'mata merah') || str_contains($text, 'h10');
        });
        if ($mataCases->count() > 0) {
            $asramaCluster = $mataCases->pluck('asrama')->filter()->countBy()->sortDesc()->keys()->first() ?? 'Kamar Terkait';
            $rekomendasiList[] = [
                'kategori' => 'Pencegahan Penularan Sakit Mata (Konjungtivitis)',
                'urgensi' => 'SEDANG',
                'warna' => 'indigo',
                'icon' => 'bi-eye',
                'diagnosa' => 'Konjungtivitis / Sakit Mata Menular',
                'jumlah_kasus' => $mataCases->count(),
                'asrama_terdampak' => (string) $asramaCluster,
                'rekomendasi' => [
                    'Isolasi sementara santri sakit mata dari kegiatan bersama di masjid / kelas agar tidak menular.',
                    'Sterilkan gagang pintu kamar mandi dan asrama dengan desinfektan.',
                    'Dilarang menggunakan obat tetes mata atau kain lap wajah secara bergantian.',
                ],
                'pihak_terkait' => 'Ustadz Pengajar, Wali Asrama',
            ];
        }

        // Rekomendasi Umum / Preventif jika tidak ada wabah khusus
        if (empty($rekomendasiList)) {
            $rekomendasiList[] = [
                'kategori' => 'Pemeliharaan Kesehatan & Pola Hidup Bersih Sehat (PHBS)',
                'urgensi' => 'PREVENTIF',
                'warna' => 'emerald',
                'icon' => 'bi-shield-check',
                'diagnosa' => 'Kondisi Umum Relatif Stabil (Tidak Terdeteksi Outbreak Klaster Masif)',
                'jumlah_kasus' => $diagnosaRows->count(),
                'asrama_terdampak' => 'Seluruh Komplek Pesantren',
                'rekomendasi' => [
                    'Pertahankan kebersihan rutin kamar asrama dan sanitasi bak mandi setiap Jumat bersih.',
                    'Pastikan santri istirahat teratur dan mengonsumsi makanan gizi seimbang dari dapur pondok.',
                    'Lakukan skrining berkala bagi santri baru atau yang baru kembali dari masa liburan/perpulangan.',
                ],
                'pihak_terkait' => 'Seluruh Pembina Santri, Satgas PHBS Pesantren, Poskestren',
            ];
        }

        return $rekomendasiList;
    }

    /**
     * Rekapitulasi penerbitan surat medis dalam rentang tanggal.
     *
     * @return array{
     *     total: int,
     *     sakit: int,
     *     pulang: int,
     *     rujuk: int,
     *     disetujui: int,
     *     draft: int,
     *     batal: int
     * }
     */
    public function getRekapSuratMedis(string $startDate, string $endDate): array
    {
        $base = \App\Models\Surat::query()
            ->whereDate('tanggal_surat', '>=', $startDate)
            ->whereDate('tanggal_surat', '<=', $endDate);

        return [
            'total' => (clone $base)->where('status', '!=', 'BATAL')->count(),
            'sakit' => (clone $base)->where('status', '!=', 'BATAL')->where('jenis_surat', 'SAKIT')->count(),
            'pulang' => (clone $base)->where('status', '!=', 'BATAL')->where('jenis_surat', 'PULANG')->count(),
            'rujuk' => (clone $base)->where('status', '!=', 'BATAL')->whereIn('jenis_surat', ['RUJUK', 'RUJUKAN'])->count(),
            'disetujui' => (clone $base)->whereIn('status', ['DISETUJUI', 'DICETAK', 'SELESAI'])->count(),
            'draft' => (clone $base)->where('status', 'DRAFT')->count(),
            'batal' => (clone $base)->where('status', 'BATAL')->count(),
        ];
    }

    /**
     * Ringkasan buku arus kas (uang masuk, uang keluar operasional, dan saldo bersih).
     *
     * @return array{
     *     total_masuk: float,
     *     total_masuk_otomatis: float,
     *     total_masuk_manual: float,
     *     total_keluar: float,
     *     saldo_bersih: float,
     *     jumlah_transaksi: int
     * }
     */
    public function getRingkasanArusKas(string $startDate, string $endDate): array
    {
        $base = \App\Models\TransaksiKeuangan::query()
            ->whereDate('tanggal_transaksi', '>=', $startDate)
            ->whereDate('tanggal_transaksi', '<=', $endDate);

        $totalMasukOtomatis = (float) (clone $base)->where('jenis', 'MASUK')->where('sumber', 'OTOMATIS')->sum('nominal');
        $totalMasukManual = (float) (clone $base)->where('jenis', 'MASUK')->where('sumber', 'MANUAL')->sum('nominal');
        $totalMasuk = $totalMasukOtomatis + $totalMasukManual;
        $totalKeluar = (float) (clone $base)->where('jenis', 'KELUAR')->sum('nominal');

        return [
            'total_masuk' => $totalMasuk,
            'total_masuk_otomatis' => $totalMasukOtomatis,
            'total_masuk_manual' => $totalMasukManual,
            'total_keluar' => $totalKeluar,
            'saldo_bersih' => $totalMasuk - $totalKeluar,
            'jumlah_transaksi' => (clone $base)->count(),
        ];
    }
}

