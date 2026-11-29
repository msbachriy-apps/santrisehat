<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KasirController extends PembayaranController
{
    /**
     * Get list of pending unpaid bills - supports both JSON API and Blade view.
     */
    public function antrean(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $today = \Carbon\Carbon::now('Asia/Jakarta')->toDateString();
            $antrean = Pembayaran::query()
                ->with(['pendaftaran.santri', 'pemeriksaan', 'rawatInap'])
                ->where('status', 'BELUM_LUNAS')
                ->orderByRaw("CASE WHEN DATE(created_at) < ? THEN 0 ELSE 1 END", [$today])
                ->orderBy('created_at', 'asc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $antrean,
            ]);
        }

        return $this->index($request);
    }
}
