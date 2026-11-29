<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Carbon\Carbon;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id_user
 * @property string $nama_lengkap
 * @property string $username
 * @property string $password
 * @property UserRole $role
 * @property UserStatus $status
 * @property string|null $sip
 * @property string|null $spesialisasi
 * @property string|null $no_hp
 * @property string|null $jenis_kelamin
 * @property string|null $alamat
 * @property string|null $tanda_tangan
 * @property string|null $jadwal_praktik
 * @property Carbon|null $last_login
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'users';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_user';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama_lengkap',
        'username',
        'password',
        'role',
        'status',
        'sip',
        'spesialisasi',
        'no_hp',
        'jenis_kelamin',
        'alamat',
        'tanda_tangan',
        'jadwal_praktik',
        'last_login',
        'created_by',
        'updated_by',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'status' => UserStatus::class,
            'last_login' => 'datetime',
        ];
    }

    /**
     * Get user name alias for standard auth()->user()->name.
     */
    public function getNameAttribute(): string
    {
        return $this->nama_lengkap ?: $this->username;
    }

    /**
     * Determine if this user is medical personnel (Dokter or Perawat).
     */
    public function isMedis(): bool
    {
        $roleStr = is_object($this->role) ? $this->role->value : (string) $this->role;

        return in_array($roleStr, ['DOKTER', 'PERAWAT'], true);
    }

    /**
     * Determine if this user has Dokter role.
     */
    public function isDokter(): bool
    {
        $roleStr = is_object($this->role) ? $this->role->value : (string) $this->role;

        return $roleStr === 'DOKTER';
    }

    /**
     * Determine if this user has Perawat role.
     */
    public function isPerawat(): bool
    {
        $roleStr = is_object($this->role) ? $this->role->value : (string) $this->role;

        return $roleStr === 'PERAWAT';
    }

    /**
     * Get public URL for digital signature image if stored.
     */
    public function getTandaTanganUrlAttribute(): ?string
    {
        if ($this->tanda_tangan && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->tanda_tangan)) {
            return \Illuminate\Support\Facades\Storage::url($this->tanda_tangan);
        }

        return null;
    }

    /**
     * User who created this record.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_by', 'id_user');
    }

    /**
     * User who last updated this record.
     *
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(self::class, 'updated_by', 'id_user');
    }

    /**
     * Pendaftaran created by this user.
     *
     * @return HasMany<Pendaftaran, $this>
     */
    public function pendaftarans(): HasMany
    {
        return $this->hasMany(Pendaftaran::class, 'created_by', 'id_user');
    }

    /**
     * Pemeriksaan conducted by this doctor/nurse.
     *
     * @return HasMany<Pemeriksaan, $this>
     */
    public function pemeriksaans(): HasMany
    {
        return $this->hasMany(Pemeriksaan::class, 'diperiksa_oleh', 'id_user');
    }

    /**
     * Inpatient admissions managed by this user.
     *
     * @return HasMany<RawatInap, $this>
     */
    public function rawatInaps(): HasMany
    {
        return $this->hasMany(RawatInap::class, 'penanggung_jawab', 'id_user');
    }

    /**
     * Surat records created by this user.
     *
     * @return HasMany<Surat, $this>
     */
    public function surats(): HasMany
    {
        return $this->hasMany(Surat::class, 'created_by', 'id_user');
    }

    /**
     * Payments processed by this user as cashier.
     *
     * @return HasMany<Pembayaran, $this>
     */
    public function pembayarans(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'kasir', 'id_user');
    }

    /**
     * Pharmacy records dispensed by this user.
     *
     * @return HasMany<Apotek, $this>
     */
    public function apoteks(): HasMany
    {
        return $this->hasMany(Apotek::class, 'diserahkan_oleh', 'id_user');
    }

    /**
     * Dapatkan user dokter atau perawat yang sedang aktif login pada saat itu.
     * Memeriksa sesi database aktif terbaru atau auth session dokter/perawat.
     * Jika tidak ada yang login, mengembalikan null.
     */
    public static function getPetugasMedisAktifLogin(): ?self
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('sessions')) {
                $lifetimeMinutes = (int) config('session.lifetime', 120);
                $cutoff = time() - ($lifetimeMinutes * 60);

                /** @var self|null $user */
                $user = self::query()
                    ->join('sessions', 'sessions.user_id', '=', 'users.id_user')
                    ->whereIn('users.role', ['DOKTER', 'PERAWAT'])
                    ->where('users.status', 'AKTIF')
                    ->where('sessions.last_activity', '>=', $cutoff)
                    ->orderByDesc('sessions.last_activity')
                    ->select('users.*')
                    ->first();

                if ($user) {
                    return $user;
                }
            }
        } catch (\Throwable) {
        }

        // Cek sesi autentikasi saat ini jika ada
        if (auth()->check()) {
            $currentUser = auth()->user();
            if ($currentUser instanceof self && in_array($currentUser->role, ['DOKTER', 'PERAWAT'], true)) {
                return $currentUser;
            }
        }

        return null;
    }
}
