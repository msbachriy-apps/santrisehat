<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\Pengaturan;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request by verifying user roles.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        }

        $userRoleValue = is_object($user->role) ? $user->role->value : (string) $user->role;
        $userRoleNormalized = strtoupper(trim($userRoleValue));

        // 1. Super Administrator (ADMIN) selalu memiliki akses penuh ke seluruh modul
        if (in_array($userRoleNormalized, [UserRole::Admin->value, 'ADMIN'], true)) {
            return $next($request);
        }

        // Restriksi Mutlak RBAC: Role DOKTER tidak boleh memiliki akses ke kasir / pembayaran / keuangan
        if ($userRoleNormalized === 'DOKTER' && ($request->is('kasir*') || $request->is('pembayaran*') || $request->is('keuangan*'))) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Akses ditolak. Dokter tidak memiliki akses ke modul kasir dan tagihan pembayaran.',
                ], 403);
            }

            abort(403, 'Akses ditolak. Dokter tidak memiliki akses ke modul kasir dan tagihan pembayaran.');
        }

        // 2. Evaluasi Hak Akses Dinamis berbasis Pengaturan Modul yang dikonfigurasi Super Admin
        $moduleKey = Pengaturan::resolveModuleFromRoute($request);
        if ($moduleKey !== null) {
            if (Pengaturan::canRoleAccess($userRoleNormalized, $moduleKey)) {
                return $next($request);
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Akses ditolak. Peran Anda (' . $userRoleNormalized . ') tidak memiliki izin untuk modul ini.',
                ], 403);
            }

            abort(403, 'Akses ditolak. Peran Anda (' . $userRoleNormalized . ') tidak memiliki izin untuk mengakses modul ' . $moduleKey . '.');
        }

        // 3. Fallback ke peran statis jika tidak terpetakan ke modul tertentu
        $allowedRoles = [];
        foreach ($roles as $role) {
            $exploded = explode(',', $role);
            foreach ($exploded as $r) {
                $trimmed = strtoupper(trim($r));
                if ($trimmed !== '') {
                    $allowedRoles[] = $trimmed;
                }
            }
        }

        if (! empty($allowedRoles) && ! in_array($userRoleNormalized, $allowedRoles, true)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Akses ditolak. Anda tidak memiliki izin untuk mengakses fitur ini.',
                ], 403);
            }

            abort(403, 'Akses ditolak. Peran Anda (' . $userRoleNormalized . ') tidak memiliki izin untuk mengakses fitur ini.');
        }

        return $next($request);
    }
}
