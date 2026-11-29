<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class Pengaturan extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'pengaturan';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_pengaturan';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var list<string>
     */
    protected $guarded = ['id_pengaturan'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'biaya_pendaftaran' => 'decimal:2',
            'biaya_surat' => 'decimal:2',
            'biaya_rawat_inap' => 'decimal:2',
            'tampilkan_logo_kop' => 'boolean',
            'role_permissions' => 'array',
        ];
    }

    /**
     * Get list of roles that can be configured for module access.
     * Admin and Admin Master always have full access unconditionally.
     *
     * @return array<string, string>
     */
    public static function getConfigurableRoles(): array
    {
        return [
            'ADMIN_MASTER' => 'Admin Master (Data Santri)',
            'DOKTER' => 'Dokter',
            'PERAWAT' => 'Perawat',
            'FO' => 'Front Office / Pendaftaran',
            'APOTEKER' => 'Apoteker / Farmasi',
            'PENGURUS' => 'Pengurus Poskestren',
        ];
    }

    /**
     * Get full list of modules/features available for permission configuration.
     *
     * @return array<string, array{label: string, category: string, description: string, icon: string}>
     */
    public static function getModuleList(): array
    {
        return [
            'pendaftaran' => [
                'label' => 'Pendaftaran Pasien',
                'category' => 'Pelayanan',
                'description' => 'Registrasi pasien baru, antrean berobat, cetak nomor antrean',
                'icon' => 'user-plus',
            ],
            'pemeriksaan' => [
                'label' => 'Pemeriksaan Klinis (Poli)',
                'category' => 'Pelayanan',
                'description' => 'Rekam anamnesis, tanda vital, diagnosa & resep dokter',
                'icon' => 'clipboard-pulse',
            ],
            'rawat_inap' => [
                'label' => 'Rawat Inap & Observasi',
                'category' => 'Pelayanan',
                'description' => 'Admisi kamar mondok, visit dokter & lembar observasi santri',
                'icon' => 'hospital',
            ],
            'rekam_medis' => [
                'label' => 'Rekam Medis (EMR)',
                'category' => 'Pelayanan',
                'description' => 'Histori riwayat berobat santri & pencetakan resume medis',
                'icon' => 'folder2-open',
            ],
            'apotek' => [
                'label' => 'Farmasi & Apotek',
                'category' => 'Farmasi',
                'description' => 'Antrean resep, peracikan obat, dispensing & penyerahan obat',
                'icon' => 'capsule',
            ],
            'kasir' => [
                'label' => 'Kasir & Pembayaran',
                'category' => 'Keuangan',
                'description' => 'Pembayaran tagihan pendaftaran, obat, tindakan & kuitansi',
                'icon' => 'cash-stack',
            ],
            'surat' => [
                'label' => 'Surat Sakit & Rujukan',
                'category' => 'Administrasi',
                'description' => 'Penerbitan surat izin pulang, istirahat sakit & rujukan faskes',
                'icon' => 'file-earmark-medical',
            ],
            'master_santri' => [
                'label' => 'Master Data Santri',
                'category' => 'Master Data',
                'description' => 'Database biodata santri, asrama, kamar, kelas & kontak wali',
                'icon' => 'people',
            ],
            'master_obat' => [
                'label' => 'Master Obat & Alkes',
                'category' => 'Master Data',
                'description' => 'Katalog obat farmasi, stok opname, stok masuk & kartu stok',
                'icon' => 'box-seam',
            ],
            'master_penyakit' => [
                'label' => 'Master Penyakit ICD-10',
                'category' => 'Master Data',
                'description' => 'Database diagnosa penyakit & pengelompokan kode ICD-10',
                'icon' => 'virus',
            ],
            'master_tindakan' => [
                'label' => 'Master Tindakan Medis',
                'category' => 'Master Data',
                'description' => 'Katalog prosedur medis & tarif biaya tindakan',
                'icon' => 'activity',
            ],
            'laporan' => [
                'label' => 'Laporan & Statistik',
                'category' => 'Laporan',
                'description' => 'Rekapitulasi kunjungan, morbiditas, mutasi obat & kasir',
                'icon' => 'bar-chart-line',
            ],
            'users' => [
                'label' => 'Manajemen Pengguna',
                'category' => 'Sistem',
                'description' => 'Kelola akun staf, reset password, dan status pengguna',
                'icon' => 'person-badge',
            ],
            'pengaturan' => [
                'label' => 'Pengaturan Sistem',
                'category' => 'Sistem',
                'description' => 'Profil klinik poskestren, tarif default, logo & hak akses',
                'icon' => 'sliders',
            ],
        ];
    }

    /**
     * Default role permissions mapping.
     * Admin and Admin Master always have full access to all modules.
     *
     * @return array<string, list<string>>
     */
    public static function defaultRolePermissions(): array
    {
        return [
            'pendaftaran' => ['FO', 'PENDAFTARAN', 'PERAWAT'],
            'pemeriksaan' => ['DOKTER', 'PERAWAT'],
            'rawat_inap' => ['DOKTER', 'PERAWAT'],
            'rekam_medis' => ['DOKTER', 'PERAWAT', 'PENGURUS'],
            'apotek' => ['APOTEKER'],
            'kasir' => ['FO', 'KASIR', 'PENGURUS'],
            'surat' => ['DOKTER', 'PERAWAT', 'PENGURUS'],
            'master_santri' => ['ADMIN_MASTER', 'FO', 'PENDAFTARAN', 'PERAWAT'],
            'master_obat' => ['APOTEKER'],
            'master_penyakit' => ['ADMIN_MASTER', 'DOKTER', 'PERAWAT'],
            'master_tindakan' => ['ADMIN_MASTER', 'DOKTER', 'PERAWAT'],
            'laporan' => ['ADMIN_MASTER', 'PENGURUS'],
            'users' => [],
            'pengaturan' => [],
        ];
    }

    /**
     * Get current effective role permissions matrix.
     *
     * @return array<string, list<string>>
     */
    public static function getRolePermissions(): array
    {
        try {
            /** @var self|null $setting */
            $setting = static::query()->find(1);
            if ($setting && is_array($setting->role_permissions) && ! empty($setting->role_permissions)) {
                $defaults = static::defaultRolePermissions();
                $merged = $setting->role_permissions;
                foreach ($defaults as $mod => $defaultRoles) {
                    if (! isset($merged[$mod])) {
                        $merged[$mod] = $defaultRoles;
                    }
                }
                return $merged;
            }
        } catch (\Throwable) {
            // Fallback during migrations or fresh setup
        }

        return static::defaultRolePermissions();
    }

    /**
     * Check if a given role is allowed to access a specific module.
     */
    public static function canRoleAccess(string|UserRole|null $role, string $module): bool
    {
        if ($role === null) {
            return false;
        }

        $roleValue = is_object($role) ? $role->value : (string) $role;
        $normalizedRole = strtoupper(trim($roleValue));

        // Normalisasi alias modul farmasi/resep ke apotek
        if (in_array($module, ['farmasi', 'resep'], true)) {
            $module = 'apotek';
        }

        // Super Administrator (ADMIN) unconditionally has full access
        if (in_array($normalizedRole, ['ADMIN'], true)) {
            return true;
        }

        // Admin Master / Admin Database has direct full access to master data and laporan
        if (in_array($normalizedRole, ['ADMIN_MASTER', 'ADMINDATA', 'ADMIN_DATA', 'MASTER_DATA'], true)
            && in_array($module, ['master_santri', 'master_penyakit', 'master_tindakan', 'laporan'], true)) {
            return true;
        }

        // Restriksi Ketat RBAC: Dokter tidak boleh memiliki akses ke modul kasir / tagihan pembayaran
        if ($normalizedRole === 'DOKTER' && $module === 'kasir') {
            return false;
        }

        $matrix = static::getRolePermissions();
        $allowedRoles = $matrix[$module] ?? (static::defaultRolePermissions()[$module] ?? []);

        return in_array($normalizedRole, $allowedRoles, true);
    }

    /**
     * Resolve the module key for an incoming request based on path or route name.
     */
    public static function resolveModuleFromRoute(Request $request): ?string
    {
        // 1. Shared AJAX search endpoints (accessible if user can access related modules)
        if ($request->is('obat/search') || $request->routeIs('obat.search')) {
            $userRole = $request->user()?->role;
            if (static::canRoleAccess($userRole, 'pemeriksaan') || static::canRoleAccess($userRole, 'apotek') || static::canRoleAccess($userRole, 'master_obat')) {
                return null;
            }
            return 'master_obat';
        }

        if ($request->is('penyakit/search') || $request->routeIs('penyakit.search')) {
            $userRole = $request->user()?->role;
            if (static::canRoleAccess($userRole, 'pemeriksaan') || static::canRoleAccess($userRole, 'master_penyakit')) {
                return null;
            }
            return 'master_penyakit';
        }

        if ($request->is('tindakan/search') || $request->routeIs('tindakan.search')) {
            $userRole = $request->user()?->role;
            if (static::canRoleAccess($userRole, 'pemeriksaan') || static::canRoleAccess($userRole, 'master_tindakan')) {
                return null;
            }
            return 'master_tindakan';
        }

        if ($request->is('pendaftaran/search-santri') || $request->is('santri/search')) {
            $userRole = $request->user()?->role;
            if (static::canRoleAccess($userRole, 'pendaftaran') || static::canRoleAccess($userRole, 'master_santri')) {
                return null;
            }
            return 'pendaftaran';
        }

        // Shared endpoint: Pemanggilan antrean suara (dapat dipanggil oleh FO, Perawat, Dokter, Apoteker, Kasir, Pengurus)
        if ($request->is('pendaftaran/*/panggil') || $request->routeIs('pendaftaran.panggil')) {
            $userRole = $request->user()?->role;
            if (static::canRoleAccess($userRole, 'pendaftaran')
                || static::canRoleAccess($userRole, 'pemeriksaan')
                || static::canRoleAccess($userRole, 'apotek')
                || static::canRoleAccess($userRole, 'kasir')
                || static::canRoleAccess($userRole, 'rawat_inap')) {
                return null;
            }
            return 'pendaftaran';
        }

        // 2. Standard modules by path prefix
        if ($request->is('pendaftaran*')) return 'pendaftaran';
        if ($request->is('pemeriksaan*')) return 'pemeriksaan';
        if ($request->is('rawat-inap*')) return 'rawat_inap';
        if ($request->is('rekam-medis*')) return 'rekam_medis';
        if ($request->is('apotek*') || $request->is('resep*') || $request->is('farmasi*')) return 'apotek';
        if ($request->is('kasir*') || $request->is('pembayaran*') || $request->is('keuangan*')) return 'kasir';
        if ($request->is('surat*')) return 'surat';
        if ($request->is('santri*') || $request->is('master/santri*')) return 'master_santri';
        if ($request->is('obat*') || $request->is('master/obat*') || $request->is('master-obat*')) return 'master_obat';
        if ($request->is('penyakit*') || $request->is('master/penyakit*') || $request->is('master-penyakit*')) return 'master_penyakit';
        if ($request->is('tindakan*') || $request->is('master/tindakan*') || $request->is('master-tindakan*')) return 'master_tindakan';
        if ($request->is('laporan*')) return 'laporan';
        if ($request->is('users*')) return 'users';
        if ($request->is('pengaturan*')) return 'pengaturan';

        return null;
    }
}
