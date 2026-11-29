<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class LogAktivitas extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'log_aktivitas';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_log';

    /**
     * Indicates if the model should be timestamped.
     * Table only has created_at (append-only immutable audit trail).
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_user',
        'username',
        'nama_lengkap',
        'role',
        'aktivitas',
        'modul',
        'deskripsi',
        'ip_address',
        'user_agent',
        'data_tambahan',
        'created_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'data_tambahan' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Relationship to User who triggered the action.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    /**
     * Log an activity record safely.
     *
     * @param string $aktivitas Tipe aksi (LOGIN, LOGOUT, PENDAFTARAN, PEMERIKSAAN, APOTEK, KASIR, RAWAT_INAP, SURAT, PENGATURAN, MASTER_DATA, RESET_DATA)
     * @param string $deskripsi Keterangan detail aktivitas
     * @param string|null $modul Nama modul sistem
     * @param array<string, mixed>|null $dataTambahan Data payload atau metadata tambahan
     * @param User|null $user Instance user (jika null, otomatis ambil dari auth user aktif)
     */
    public static function catat(
        string $aktivitas,
        string $deskripsi,
        ?string $modul = null,
        ?array $dataTambahan = null,
        ?User $user = null
    ): ?self {
        try {
            $currentUser = $user ?? Auth::user();

            $userRole = null;
            if ($currentUser) {
                $userRole = is_object($currentUser->role)
                    ? $currentUser->role->value
                    : (string) ($currentUser->role ?? '');
            }

            return static::query()->create([
                'id_user' => $currentUser?->id_user,
                'username' => $currentUser?->username,
                'nama_lengkap' => $currentUser?->nama_lengkap,
                'role' => $userRole,
                'aktivitas' => strtoupper(trim($aktivitas)),
                'modul' => $modul ? strtoupper(trim($modul)) : null,
                'deskripsi' => $deskripsi,
                'ip_address' => Request::ip() ?? '127.0.0.1',
                'user_agent' => Request::userAgent(),
                'data_tambahan' => $dataTambahan,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Audit log failure should never crash the main clinical workflow
            report($e);
            return null;
        }
    }

    /**
     * Get badge color and styling based on module / activity.
     *
     * @return array{badge: string, icon: string}
     */
    public function getVisualInfoAttribute(): array
    {
        $act = strtoupper($this->aktivitas ?? '');
        $mod = strtoupper($this->modul ?? '');

        if ($act === 'LOGIN') {
            return [
                'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'icon' => 'box-arrow-in-right',
            ];
        }

        if ($act === 'LOGOUT') {
            return [
                'badge' => 'bg-slate-100 text-slate-700 border-slate-300',
                'icon' => 'box-arrow-left',
            ];
        }

        if ($act === 'RESET_DATA') {
            return [
                'badge' => 'bg-rose-100 text-rose-800 border-rose-300',
                'icon' => 'exclamation-octagon-fill',
            ];
        }

        return match ($mod) {
            'AUTH' => [
                'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'icon' => 'shield-lock',
            ],
            'PENDAFTARAN' => [
                'badge' => 'bg-blue-100 text-blue-800 border-blue-200',
                'icon' => 'person-plus-fill',
            ],
            'PEMERIKSAAN' => [
                'badge' => 'bg-teal-100 text-teal-800 border-teal-200',
                'icon' => 'stethoscope',
            ],
            'RAWAT_INAP' => [
                'badge' => 'bg-purple-100 text-purple-800 border-purple-200',
                'icon' => 'hospital-fill',
            ],
            'APOTEK' => [
                'badge' => 'bg-amber-100 text-amber-800 border-amber-200',
                'icon' => 'capsule',
            ],
            'KASIR' => [
                'badge' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                'icon' => 'cash-stack',
            ],
            'SURAT' => [
                'badge' => 'bg-cyan-100 text-cyan-800 border-cyan-200',
                'icon' => 'file-earmark-medical',
            ],
            'PENGATURAN' => [
                'badge' => 'bg-orange-100 text-orange-800 border-orange-200',
                'icon' => 'gear-fill',
            ],
            'USERS', 'PROFIL' => [
                'badge' => 'bg-sky-100 text-sky-800 border-sky-200',
                'icon' => 'person-gear',
            ],
            'MASTER' => [
                'badge' => 'bg-slate-100 text-slate-800 border-slate-200',
                'icon' => 'database-fill',
            ],
            default => [
                'badge' => 'bg-slate-100 text-slate-700 border-slate-200',
                'icon' => 'clock-history',
            ],
        };
    }
}
