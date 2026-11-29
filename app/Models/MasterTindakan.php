<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MasterStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MasterTindakan extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'master_tindakan';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_tindakan';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var list<string>
     */
    protected $guarded = ['id_tindakan'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'status' => MasterStatus::class,
        ];
    }

    /**
     * Alias tarif attribute to harga for compatibility.
     */
    public function getTarifAttribute(): mixed
    {
        return $this->attributes['harga'] ?? 0;
    }

    public function setTarifAttribute(mixed $value): void
    {
        $this->attributes['harga'] = $value;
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
     * Pemeriksaan records with this action.
     *
     * @return HasMany<Pemeriksaan, $this>
     */
    public function pemeriksaans(): HasMany
    {
        return $this->hasMany(Pemeriksaan::class, 'id_tindakan', 'id_tindakan');
    }

    /**
     * Rawat Inap records with this action.
     *
     * @return HasMany<RawatInap, $this>
     */
    public function rawatInaps(): HasMany
    {
        return $this->hasMany(RawatInap::class, 'id_tindakan', 'id_tindakan');
    }

    /**
     * Billing details with this action.
     *
     * @return HasMany<PembayaranDetail, $this>
     */
    public function pembayaranDetails(): HasMany
    {
        return $this->hasMany(PembayaranDetail::class, 'id_tindakan', 'id_tindakan');
    }
}
