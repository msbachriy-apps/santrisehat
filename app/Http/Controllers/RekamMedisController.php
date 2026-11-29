<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Pemeriksaan;
use App\Models\Pengaturan;
use App\Models\RawatInap;
use App\Models\Santri;
use App\Models\Surat;
use App\Services\ClinicalService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RekamMedisController extends Controller
{
    public function __construct(
        protected ClinicalService $clinicalService
    ) {}

    /**
     * Display medical record index & search center.
     */
    public function index(Request $request): View|JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        $asrama = trim((string) $request->input('asrama', ''));

        $query = Santri::query()
            ->whereNotNull('no_rm')
            ->where('no_rm', '!=', '')
            ->withCount(['pemeriksaans', 'rawatInaps', 'surats'])
            ->with(['pemeriksaans' => function ($qp): void {
                $qp->latest('tanggal_pemeriksaan')->limit(1)->with('penyakit');
            }]);

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('nama', 'like', "%{$q}%")
                    ->orWhere('no_rm', 'like', "%{$q}%")
                    ->orWhere('no_induk', 'like', "%{$q}%")
                    ->orWhere('id_santri', 'like', "%{$q}%");
            });
        }

        if ($asrama !== '') {
            $query->where('asrama', $asrama);
        }

        $santris = $query->orderBy('nama', 'asc')->paginate(15)->withQueryString();

        // Statistics
        $totalSantriRM = Santri::query()->whereNotNull('no_rm')->where('no_rm', '!=', '')->count();
        $totalPemeriksaan = Pemeriksaan::query()->count();
        $thisMonth = Carbon::now('Asia/Jakarta');
        $kunjunganBulanIni = Pemeriksaan::query()
            ->whereYear('tanggal_pemeriksaan', $thisMonth->year)
            ->whereMonth('tanggal_pemeriksaan', $thisMonth->month)
            ->count();
        $totalRawatInap = RawatInap::query()->count();

        // Distinct Asrama list for filtering
        $asramaList = Santri::query()
            ->whereNotNull('asrama')
            ->where('asrama', '!=', '')
            ->distinct()
            ->pluck('asrama');

        if ($request->expectsJson() && ! $request->acceptsHtml()) {
            return response()->json([
                'status' => true,
                'data' => $santris->items(),
                'meta' => [
                    'current_page' => $santris->currentPage(),
                    'total' => $santris->total(),
                    'total_santri_rm' => $totalSantriRM,
                    'total_pemeriksaan' => $totalPemeriksaan,
                    'kunjungan_bulan_ini' => $kunjunganBulanIni,
                    'total_rawat_inap' => $totalRawatInap,
                ],
            ]);
        }

        return view('rekam_medis.index', [
            'santris' => $santris,
            'searchQuery' => $q,
            'asramaFilter' => $asrama,
            'asramaList' => $asramaList,
            'totalSantriRM' => $totalSantriRM,
            'totalPemeriksaan' => $totalPemeriksaan,
            'kunjunganBulanIni' => $kunjunganBulanIni,
            'totalRawatInap' => $totalRawatInap,
        ]);
    }

    /**
     * Display comprehensive medical timeline for a specific santri.
     */
    public function showSantri(Request $request, string $id): View|JsonResponse
    {
        /** @var Santri $santri */
        $santri = Santri::query()
            ->where('id_santri', $id)
            ->orWhere('no_rm', $id)
            ->firstOrFail();

        // Riwayat pemeriksaan
        $pemeriksaans = Pemeriksaan::query()
            ->where('id_santri', $santri->id_santri)
            ->with(['penyakit', 'tindakan', 'dokter', 'pendaftaran'])
            ->orderBy('tanggal_pemeriksaan', 'desc')
            ->get();

        // Riwayat rawat inap
        $rawatInaps = RawatInap::query()
            ->where('id_santri', $santri->id_santri)
            ->with(['tindakan', 'penanggungJawab', 'observasis'])
            ->orderBy('tanggal_masuk', 'desc')
            ->get();

        // Riwayat surat
        $surats = Surat::query()
            ->where('id_santri', $santri->id_santri)
            ->with(['pembuat', 'penyetuju'])
            ->orderBy('tanggal_surat', 'desc')
            ->get();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'data' => [
                    'santri' => $santri,
                    'pemeriksaan_list' => $pemeriksaans,
                    'rawat_inap_list' => $rawatInaps,
                    'surat_list' => $surats,
                    'total_kunjungan' => $pemeriksaans->count(),
                ],
            ]);
        }

        return view('rekam_medis.timeline', [
            'santri' => $santri,
            'pemeriksaans' => $pemeriksaans,
            'rawatInaps' => $rawatInaps,
            'surats' => $surats,
            'totalKunjungan' => $pemeriksaans->count(),
        ]);
    }

    /**
     * Print official medical summary resume for a santri.
     */
    public function cetakResume(string $id): View
    {
        /** @var Santri $santri */
        $santri = Santri::query()
            ->where('id_santri', $id)
            ->orWhere('no_rm', $id)
            ->firstOrFail();

        $pemeriksaans = Pemeriksaan::query()
            ->where('id_santri', $santri->id_santri)
            ->with(['penyakit', 'tindakan', 'dokter'])
            ->orderBy('tanggal_pemeriksaan', 'desc')
            ->get();

        $rawatInaps = RawatInap::query()
            ->where('id_santri', $santri->id_santri)
            ->with(['penanggungJawab'])
            ->orderBy('tanggal_masuk', 'desc')
            ->get();

        /** @var Pengaturan|null $klinik */
        $klinik = Pengaturan::query()->first();

        return view('rekam_medis.cetak_resume', [
            'santri' => $santri,
            'pemeriksaans' => $pemeriksaans,
            'rawatInaps' => $rawatInaps,
            'klinik' => $klinik,
        ]);
    }
}
