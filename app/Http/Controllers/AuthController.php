<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Show the application login form.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an authentication attempt with Hybrid MD5 to Bcrypt upgrade.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $username = trim($credentials['username']);
        $password = $credentials['password'];
        $remember = $request->boolean('remember');

        // 1. Cari user berdasarkan username
        $user = User::where('username', $username)->first();

        if (! $user) {
            return back()->withErrors([
                'username' => 'Username atau kata sandi yang Anda masukkan salah.',
            ])->onlyInput('username');
        }

        // 2. Validasi status keaktifan akun
        $userStatus = is_object($user->status) ? $user->status->value : (string) $user->status;
        if (strtoupper($userStatus) !== UserStatus::Aktif->value && strtoupper($userStatus) !== 'AKTIF') {
            return back()->withErrors([
                'username' => 'Akun Anda berstatus NONAKTIF. Silakan hubungi Administrator.',
            ])->onlyInput('username');
        }

        $passwordValid = false;

        // 3. Pengecekan Transisi Hybrid: MD5 legacy hash (panjang 32 karakter)
        if (strlen($user->password) === 32 && hash_equals($user->password, md5($password))) {
            // Otomatis upgrade password ke standar Bcrypt Laravel
            $user->password = Hash::make($password);
            $passwordValid = true;
        } elseif (Hash::check($password, $user->password)) {
            // Verifikasi standar modern Bcrypt / Argon2id
            $passwordValid = true;
        }

        // 4. Eksekusi login jika password valid
        if ($passwordValid) {
            // Update last_login dan simpan perubahan password (jika di-upgrade)
            $user->last_login = now();
            $user->save();

            Auth::login($user, $remember);

            $request->session()->regenerate();
            $request->session()->put('login_time', now()->setTimezone('Asia/Jakarta')->timestamp);

            \App\Models\LogAktivitas::catat(
                'LOGIN',
                'Pengguna berhasil login ke dalam sistem (' . $user->nama_lengkap . ')',
                'AUTH',
                ['username' => $user->username, 'role' => $user->role->value ?? (string) $user->role],
                $user
            );

            return redirect()->intended(route('dashboard'))
                ->with('login_welcome', [
                    'nama' => $user->nama_lengkap,
                    'role' => $user->role->label() ?? ($user->role->value ?? $user->role),
                ]);
        }

        \App\Models\LogAktivitas::catat(
            'LOGIN_GAGAL',
            'Percobaan login gagal untuk username: ' . $username,
            'AUTH',
            ['username' => $username, 'ip' => $request->ip()]
        );

        // 5. Gagal verifikasi kata sandi
        return back()->withErrors([
            'username' => 'Username atau kata sandi yang Anda masukkan salah.',
        ])->onlyInput('username');
    }

    /**
     * Log the user out of the application safely.
     */
    public function logout(Request $request): RedirectResponse
    {
        $currentUser = Auth::user();

        if ($currentUser) {
            \App\Models\LogAktivitas::catat(
                'LOGOUT',
                'Pengguna keluar dari sistem (logout): ' . $currentUser->nama_lengkap,
                'AUTH',
                ['username' => $currentUser->username],
                $currentUser
            );
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda telah berhasil keluar dari sistem SantriSehat.')
            ->with('just_logged_out', true);
    }
}
