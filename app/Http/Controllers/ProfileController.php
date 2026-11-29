<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display current logged-in user profile.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $roleVal = strtoupper(trim(is_object($user->role) ? $user->role->value : (string) $user->role));

        $accessibleModules = collect(\App\Models\Pengaturan::getModuleList())
            ->filter(fn (array $meta, string $key): bool => \App\Models\Pengaturan::canRoleAccess($roleVal, $key))
            ->map(fn (array $meta, string $key): array => ['key' => $key, 'label' => $meta['label']])
            ->values()
            ->all();

        return view('profil.index', [
            'user' => $user,
            'accessibleModules' => $accessibleModules,
        ]);
    }

    /**
     * Update current user's personal & professional information.
     */
    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $currentUserId = (int) Auth::id();

        $validated = $request->validate([
            'nama_lengkap' => ['sometimes', 'required', 'string', 'max:150'],
            'username' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($currentUserId, 'id_user')->whereNull('deleted_at'),
            ],
            'sip' => ['nullable', 'string', 'max:100'],
            'spesialisasi' => ['nullable', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'jenis_kelamin' => ['nullable', 'string', 'in:L,P'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'jadwal_praktik' => ['nullable', 'string', 'max:255'],
            'tanda_tangan' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'hapus_tanda_tangan' => ['nullable', 'boolean'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, garis bawah (_), dan tanda hubung (-).',
            'username.unique' => 'Username sudah digunakan oleh akun lain.',
            'tanda_tangan.image' => 'File tanda tangan harus berupa gambar (PNG, JPG, JPEG, atau WEBP).',
            'tanda_tangan.max' => 'Ukuran file tanda tangan maksimal 2 MB.',
        ]);

        $updateData = [
            'updated_by' => $user->id_user,
        ];

        $roleVal = strtoupper(trim(is_object($user->role) ? $user->role->value : (string) $user->role));
        $canHaveClinicalFields = in_array($roleVal, ['DOKTER', 'PERAWAT', 'APOTEKER'], true);

        if (isset($validated['nama_lengkap'])) {
            $updateData['nama_lengkap'] = $validated['nama_lengkap'];
        }
        if (isset($validated['username'])) {
            $updateData['username'] = $validated['username'];
        }
        if ($canHaveClinicalFields && array_key_exists('sip', $validated)) {
            $updateData['sip'] = $validated['sip'];
        }
        if ($canHaveClinicalFields && array_key_exists('spesialisasi', $validated)) {
            $updateData['spesialisasi'] = $validated['spesialisasi'];
        }
        if (array_key_exists('no_hp', $validated)) {
            $updateData['no_hp'] = $validated['no_hp'];
        }
        if (array_key_exists('jenis_kelamin', $validated)) {
            $updateData['jenis_kelamin'] = $validated['jenis_kelamin'];
        }
        if (array_key_exists('alamat', $validated)) {
            $updateData['alamat'] = $validated['alamat'];
        }
        if ($canHaveClinicalFields && array_key_exists('jadwal_praktik', $validated)) {
            $updateData['jadwal_praktik'] = $validated['jadwal_praktik'];
        }

        // Kelola file tanda tangan / paraf digital
        if ($request->boolean('hapus_tanda_tangan')) {
            if ($user->tanda_tangan && Storage::disk('public')->exists($user->tanda_tangan)) {
                Storage::disk('public')->delete($user->tanda_tangan);
            }
            $updateData['tanda_tangan'] = null;
        } elseif ($request->hasFile('tanda_tangan')) {
            if ($user->tanda_tangan && Storage::disk('public')->exists($user->tanda_tangan)) {
                Storage::disk('public')->delete($user->tanda_tangan);
            }
            $path = $request->file('tanda_tangan')->store('tanda_tangan', 'public');
            $updateData['tanda_tangan'] = $path;
        }

        $user->update($updateData);

        \App\Models\LogAktivitas::catat(
            'PROFIL',
            'Pengguna memperbarui informasi profil akun: ' . $user->nama_lengkap,
            'PROFIL',
            ['id_user' => $user->id_user],
            $user
        );

        return redirect()->route('profil.index')
            ->with('success', 'Informasi profil dan data pelengkap Anda berhasil diperbarui.');
    }

    /**
     * Update current user's account password with verification.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.required' => 'Password saat ini (lama) wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal harus 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors([
                'current_password' => 'Password saat ini (lama) yang Anda masukkan salah.',
            ])->withInput();
        }

        $user->update([
            'password' => Hash::make($validated['password']),
            'updated_by' => $user->id_user,
        ]);

        \App\Models\LogAktivitas::catat(
            'PROFIL',
            'Pengguna berhasil mengubah kata sandi akun: ' . $user->username,
            'PROFIL',
            ['id_user' => $user->id_user],
            $user
        );

        return redirect()->route('profil.index')
            ->with('success', 'Kata sandi akun Anda berhasil diubah.');
    }
}
