<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Apotek extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'apotek';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_apotek';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var list<string>
     */
    protected $guarded = ['id_apotek'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_penyerahan' => 'datetime',
        ];
    }

    /**
     * Associated payment that cleared this dispensing.
     *
     * @return BelongsTo<Pembayaran, $this>
     */
    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class, 'id_pembayaran', 'id_pembayaran');
    }

    /**
     * Associated registration via examination, payment, or inpatient stay.
     */
    public function getPendaftaranAttribute(): ?Pendaftaran
    {
        return $this->pemeriksaan?->pendaftaran 
            ?? $this->pembayaran?->pendaftaran 
            ?? $this->rawatInap?->pendaftaran;
    }

    /**
     * Outpatient examination this prescription came from.
     *
     * @return BelongsTo<Pemeriksaan, $this>
     */
    public function pemeriksaan(): BelongsTo
    {
        return $this->belongsTo(Pemeriksaan::class, 'id_pemeriksaan', 'id_pemeriksaan');
    }

    /**
     * Inpatient stay this prescription came from.
     *
     * @return BelongsTo<RawatInap, $this>
     */
    public function rawatInap(): BelongsTo
    {
        return $this->belongsTo(RawatInap::class, 'id_rawat_inap', 'id_rawat_inap');
    }

    /**
     * Patient receiving medicine.
     *
     * @return BelongsTo<Santri, $this>
     */
    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class, 'id_santri', 'id_santri');
    }

    /**
     * Pharmacist who dispensed the prescription.
     *
     * @return BelongsTo<User, $this>
     */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diserahkan_oleh', 'id_user');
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
     * Dispensed medicine items.
     *
     * @return HasMany<ApotekDetail, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(ApotekDetail::class, 'id_apotek', 'id_apotek');
    }
}
