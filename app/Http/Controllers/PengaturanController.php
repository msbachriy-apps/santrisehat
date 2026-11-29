<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\PengaturanRequest;
use App\Models\LogAktivitas;
use App\Models\Pengaturan;
use App\Models\User;
use App\Services\PengaturanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function __construct(
        protected PengaturanService $pengaturanService
    ) {}

    /**
     * Display clinic profile and application settings.
     */
    public function index(Request $request): View|JsonResponse
    {
        $setting = $this->pengaturanService->getSettings();
        $stats = $this->pengaturanService->getSystemStats();

        $modules = Pengaturan::getModuleList();
        $configurableRoles = Pengaturan::getConfigurableRoles();
        $rolePermissions = Pengaturan::getRolePermissions();

        // Query Log Pemantauan Aktivitas Pengguna
        $logQuery = LogAktivitas::query()->latest('id_log');

        if ($request->filled('modul')) {
            $modFilter = strtoupper(trim((string) $request->input('modul')));
            if ($modFilter !== 'ALL' && $modFilter !== '') {
                $logQuery->where('modul', $modFilter);
            }
        }

        if ($request->filled('aktivitas')) {
            $actFilter = strtoupper(trim((string) $request->input('aktivitas')));
            if ($actFilter !== 'ALL' && $actFilter !== '') {
                $logQuery->where('aktivitas', $actFilter);
            }
        }

        if ($request->filled('q')) {
            $keyword = '%' . trim((string) $request->input('q')) . '%';
            $logQuery->where(function ($sub) use ($keyword): void {
                $sub->where('deskripsi', 'like', $keyword)
                    ->orWhere('username', 'like', $keyword)
                    ->orWhere('nama_lengkap', 'like', $keyword)
                    ->orWhere('ip_address', 'like', $keyword);
            });
        }

        $logs = $logQuery->paginate(20)->withQueryString();

        if ($request->expectsJson() && ! $request->acceptsHtml()) {
            return response()->json([
                'status' => true,
                'data' => $setting,
                'stats' => $stats,
                'modules' => $modules,
                'configurable_roles' => $configurableRoles,
                'role_permissions' => $rolePermissions,
                'logs' => $logs,
            ]);
        }

        return view('pengaturan.index', [
            'setting' => $setting,
            'stats' => $stats,
            'modules' => $modules,
            'configurableRoles' => $configurableRoles,
            'rolePermissions' => $rolePermissions,
            'logs' => $logs,
        ]);
    }

    /**
     * Update clinic profile, default rates, and uploaded logo/favicon branding.
     */
    public function update(PengaturanRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->safe()->only([
            'nama_instansi',
            'nama_klinik',
            'pimpinan',
            'dokter_pj',
            'sip_dokter',
            'jam_layanan',
            'nomor_darurat',
            'running_text_tv',
            'video_url_tv',
            'alamat',
            'kelurahan',
            'kecamatan',
            'kabupaten',
            'provinsi',
            'telepon',
            'email',
            'website',
            'biaya_pendaftaran',
            'biaya_surat',
            'biaya_rawat_inap',
            'tampilkan_logo_kop',
        ]);

        $setting = $this->pengaturanService->updateSettings(
            $data,
            $request->file('logo'),
            $request->file('favicon')
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Profil dan pengaturan sistem berhasil diperbarui.',
                'data' => $setting,
            ]);
        }

        $targetTab = $request->input('tab');
        $redirectUrl = $targetTab ? route('pengaturan.index', ['tab' => $targetTab]) : route('pengaturan.index');
        return redirect($redirectUrl)
            ->with('success', 'Pengaturan poskestren dan branding sistem berhasil diperbarui.');
    }

    /**
     * Reset operational/service transactional data while preserving master data and system settings.
     */
    public function resetData(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'admin_password' => ['required', 'string'],
        ], [
            'admin_password.required' => 'Password Administrator wajib diisi untuk konfirmasi reset data.',
        ]);

        /** @var User|null $currentUser */
        $currentUser = $request->user();

        if (! $currentUser || ! Hash::check($request->string('admin_password')->value(), $currentUser->password)) {
            if ($request->expectsJson() && ! $request->acceptsHtml()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Password Admin yang Anda masukkan tidak sesuai. Verifikasi reset data dibatalkan.',
                ], 422);
            }

            return back()->withErrors([
                'admin_password' => 'Password Admin yang Anda masukkan tidak sesuai. Verifikasi reset data dibatalkan.',
            ])->with('error', 'Verifikasi keamanan gagal: Password Administrator tidak sesuai.');
        }

        $this->pengaturanService->resetOperationalData();

        $successMessage = 'Seluruh data transaksi pelayanan (Pendaftaran, Pemeriksaan, Rawat Inap, Surat, Kasir, dan Apotek) berhasil dibersihkan. Master data santri, obat, penyakit, tindakan, akun pengguna, dan pengaturan klinik tetap aman.';

        if ($request->expectsJson() && ! $request->acceptsHtml()) {
            return response()->json([
                'status' => true,
                'message' => $successMessage,
            ]);
        }

        return redirect()->route('pengaturan.index')
            ->with('success', $successMessage);
    }

    /**
     * Reset master data santri along with their associated clinical/transactional records,
     * while strictly preserving master obat, master penyakit, master tindakan, users, and system settings.
     */
    public function resetSantri(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'admin_password' => ['required', 'string'],
        ], [
            'admin_password.required' => 'Password Administrator wajib diisi untuk konfirmasi reset master data santri.',
        ]);

        /** @var User|null $currentUser */
        $currentUser = $request->user();

        if (! $currentUser || ! Hash::check($request->string('admin_password')->value(), $currentUser->password)) {
            if ($request->expectsJson() && ! $request->acceptsHtml()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Password Admin yang Anda masukkan tidak sesuai. Verifikasi reset data santri dibatalkan.',
                ], 422);
            }

            return back()->withErrors([
                'admin_password_santri' => 'Password Admin yang Anda masukkan tidak sesuai. Verifikasi reset data santri dibatalkan.',
            ])->with('error', 'Verifikasi keamanan gagal: Password Administrator tidak sesuai.');
        }

        $santriCount = $this->pengaturanService->resetSantriData();

        $successMessage = "Seluruh master data santri ({$santriCount} santri) berhasil dikosongkan. Data rekam medis lama dinonaktifkan dan master obat, penyakit, tindakan, staf pengguna, serta konfigurasi klinik tetap aman.";

        if ($request->expectsJson() && ! $request->acceptsHtml()) {
            return response()->json([
                'status' => true,
                'message' => $successMessage,
            ]);
        }

        return redirect()->route('pengaturan.index')
            ->with('success', $successMessage);
    }

    /**
     * Update role permission access matrix.
     */
    public function updateRoles(Request $request): RedirectResponse|JsonResponse
    {
        /** @var Pengaturan $setting */
        $setting = $this->pengaturanService->getSettings();

        if ($request->boolean('reset_defaults')) {
            $defaultMatrix = Pengaturan::defaultRolePermissions();
            $setting->update(['role_permissions' => $defaultMatrix]);

            LogAktivitas::catat(
                'PENGATURAN',
                'Mengembalikan matriks hak akses peran ke pengaturan default sistem',
                'PENGATURAN'
            );

            $message = 'Matriks hak akses peran berhasil dikembalikan ke standar bawaan sistem.';

            if ($request->expectsJson() && ! $request->acceptsHtml()) {
                return response()->json([
                    'status' => true,
                    'message' => $message,
                    'data' => $defaultMatrix,
                ]);
            }

            return redirect()->route('pengaturan.index', ['tab' => 'roles'])
                ->with('success', $message);
        }

        $submittedPermissions = $request->input('role_permissions', []);
        $modules = array_keys(Pengaturan::getModuleList());
        $configurableRoles = array_keys(Pengaturan::getConfigurableRoles());

        $sanitizedMatrix = [];
        foreach ($modules as $moduleKey) {
            $rolesForModule = $submittedPermissions[$moduleKey] ?? [];
            if (! is_array($rolesForModule)) {
                $rolesForModule = [];
            }

            $validRoles = [];
            foreach ($rolesForModule as $role) {
                $roleUpper = strtoupper(trim((string) $role));
                if (in_array($roleUpper, $configurableRoles, true)) {
                    $validRoles[] = $roleUpper;
                }
            }

            $sanitizedMatrix[$moduleKey] = array_values(array_unique($validRoles));
        }

        $setting->update(['role_permissions' => $sanitizedMatrix]);

        LogAktivitas::catat(
            'PENGATURAN',
            'Memperbarui matriks konfigurasi hak akses modul per peran pengguna',
            'PENGATURAN'
        );

        $message = 'Matriks konfigurasi hak akses modul per peran berhasil disimpan & diperbarui.';

        if ($request->expectsJson() && ! $request->acceptsHtml()) {
            return response()->json([
                'status' => true,
                'message' => $message,
                'data' => $sanitizedMatrix,
            ]);
        }

        return redirect()->route('pengaturan.index', ['tab' => 'roles'])
            ->with('success', $message);
    }

    /**
     * Clear / prune activity logs with admin verification.
     */
    public function clearLogs(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'admin_password' => ['required', 'string'],
            'filter_days' => ['nullable', 'integer', 'min:0'],
        ], [
            'admin_password.required' => 'Password Administrator wajib dimasukkan untuk mengonfirmasi pembersihan log.',
        ]);

        /** @var User $admin */
        $admin = $request->user();

        if (! Hash::check($request->string('admin_password')->value(), $admin->password)) {
            if ($request->expectsJson() && ! $request->acceptsHtml()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Password Admin yang Anda masukkan tidak sesuai.',
                ], 422);
            }

            return redirect()->route('pengaturan.index', ['tab' => 'logs'])
                ->with('error', 'Verifikasi keamanan gagal: Password Administrator tidak sesuai.');
        }

        $days = $request->filled('filter_days') ? (int) $request->input('filter_days') : 0;

        if ($days > 0) {
            $threshold = now()->subDays($days);
            $deletedCount = LogAktivitas::where('created_at', '<', $threshold)->delete();
            $msg = "Berhasil membersihkan {$deletedCount} catatan log aktivitas yang berusia lebih dari {$days} hari.";
        } else {
            $deletedCount = LogAktivitas::query()->delete();
            $msg = "Seluruh catatan riwayat log pemantauan aktivitas ({$deletedCount} rekod) berhasil dibersihkan.";
        }

        LogAktivitas::catat('PENGATURAN', 'Membersihkan arsip log aktivitas sistem: ' . $msg, 'PENGATURAN');

        if ($request->expectsJson() && ! $request->acceptsHtml()) {
            return response()->json([
                'status' => true,
                'message' => $msg,
            ]);
        }

        return redirect()->route('pengaturan.index', ['tab' => 'logs'])
            ->with('success', $msg);
    }
}
