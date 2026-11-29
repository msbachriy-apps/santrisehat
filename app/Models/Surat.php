<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Surat extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'surat';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_surat';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var list<string>
     */
    protected $guarded = ['id_surat'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'tanggal_disetujui' => 'date',
            'approved_at' => 'datetime',
            'tanggal_cetak' => 'date',
            'tanggal_surat' => 'datetime',
            'lama_hari' => 'integer',
        ];
    }

    /**
     * Determine whether the given user has role authorization to approve this letter.
     */
    public function canBeApprovedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        $userRoleRaw = $user->role instanceof \App\Enums\UserRole ? $user->role->value : (string) $user->role;
        $role = strtolower(trim($userRoleRaw));

        $isSuperAdmin = in_array($role, ['admin', 'superadmin', 'super_admin'], true);
        if ($isSuperAdmin) {
            return true;
        }

        $isRujuk = in_array(strtoupper((string) $this->jenis_surat), ['RUJUK', 'RUJUKAN'], true);
        $isPulang = in_array(strtoupper((string) $this->jenis_surat), ['PULANG', 'IZIN_PULANG'], true);

        if ($isRujuk) {
            return in_array($role, ['dokter', 'perawat'], true);
        }

        if ($isPulang) {
            return in_array($role, ['pengurus', 'perawat', 'dokter'], true);
        }

        return false;
    }

    /**
     * Human-readable label for the official signer role.
     */
    public function getSignerRoleLabelAttribute(): string
    {
        $roleRaw = strtoupper(trim((string) (
            $this->signer_role 
            ?: ($this->penyetuju?->role instanceof \App\Enums\UserRole 
                ? $this->penyetuju->role->value 
                : ($this->penyetuju?->role 
                    ?? ($this->pembuat?->role instanceof \App\Enums\UserRole 
                        ? $this->pembuat->role->value 
                        : ($this->pembuat?->role ?? ''))))
        )));

        return match ($roleRaw) {
            'DOKTER' => 'Dokter Pemeriksa',
            'PERAWAT' => 'Perawat Medis',
            'PENGURUS' => 'Pengurus Pondok',
            'ADMIN', 'SUPERADMIN', 'SUPER_ADMIN' => 'Administrator Medis',
            default => 'Petugas Berwenang',
        };
    }

    /**
     * Outpatient examination this letter originates from.
     *
     * @return BelongsTo<Pemeriksaan, $this>
     */
    public function pemeriksaan(): BelongsTo
    {
        return $this->belongsTo(Pemeriksaan::class, 'id_pemeriksaan', 'id_pemeriksaan');
    }

    /**
     * Inpatient admission this letter originates from.
     *
     * @return BelongsTo<RawatInap, $this>
     */
    public function rawatInap(): BelongsTo
    {
        return $this->belongsTo(RawatInap::class, 'id_rawat_inap', 'id_rawat_inap');
    }

    /**
     * Patient this letter is issued for.
     *
     * @return BelongsTo<Santri, $this>
     */
    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class, 'id_santri', 'id_santri');
    }

    /**
     * Officer who approved the letter.
     *
     * @return BelongsTo<User, $this>
     */
    public function disetujuiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh', 'id_user');
    }

    /**
     * Alias for disetujuiOleh.
     *
     * @return BelongsTo<User, $this>
     */
    public function penyetuju(): BelongsTo
    {
        return $this->disetujuiOleh();
    }

    /**
     * Officer who drafted the letter.
     *
     * @return BelongsTo<User, $this>
     */
    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh', 'id_user');
    }

    /**
     * Alias for dibuatOleh.
     *
     * @return BelongsTo<User, $this>
     */
    public function pembuat(): BelongsTo
    {
        return $this->dibuatOleh();
    }

    /**
     * User who created this record.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id_user');
    }

    /**
     * User who last updated this record.
     *
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'id_user');
    }

    /**
     * Billing records linked to this letter.
     *
     * @return HasMany<Pembayaran, $this>
     */
    public function pembayarans(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_surat', 'id_surat');
    }
}
