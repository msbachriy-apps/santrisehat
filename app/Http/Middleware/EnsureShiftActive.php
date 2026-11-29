<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureShiftActive
{
    /**
     * Handle an incoming request.
     *
     * Validates that the authenticated staff session has not crossed the shift cutoff
     * times (08:00:00 WIB and 17:15:00 WIB) since login.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $loginTime = $request->session()->get('login_time');

        if ($loginTime === null) {
            $request->session()->put('login_time', now()->setTimezone('Asia/Jakarta')->timestamp);

            return $next($request);
        }

        $now = now()->setTimezone('Asia/Jakarta');
        $login = Carbon::createFromTimestamp((int) $loginTime, 'Asia/Jakarta');

        $cutoffs = [
            $now->copy()->subDay()->setTime(8, 0, 0),
            $now->copy()->subDay()->setTime(17, 15, 0),
            $now->copy()->setTime(8, 0, 0),
            $now->copy()->setTime(17, 15, 0),
            $now->copy()->addDay()->setTime(8, 0, 0),
            $now->copy()->addDay()->setTime(17, 15, 0),
        ];

        foreach ($cutoffs as $cutoff) {
            if ($login->lt($cutoff) && $now->gte($cutoff)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Sesi Anda telah berakhir karena pergantian shift kerja.',
                        'shift_expired' => true,
                    ], 401);
                }

                return redirect()->route('login')->with(
                    'shift_expired',
                    'Sesi Anda telah berakhir karena pergantian shift kerja.'
                );
            }
        }

        return $next($request);
    }
}
