<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MasterStatus;
use Carbon\Carbon;
use Database\Factories\MasterObatFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id_obat
 * @property string $nama_obat
 * @property string $satuan
 * @property int $stok
 * @property int $stok_minimum
 * @property string|null $lokasi_rak
 * @property string|null $keterangan
 * @property MasterStatus $status
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class MasterObat extends Model
{
    /** @use HasFactory<MasterObatFactory> */
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'master_obat';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_obat';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var list<string>
     */
    protected $guarded = ['id_obat'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stok' => 'integer',
            'stok_minimum' => 'integer',
            'harga_jual' => 'decimal:2',
            'status' => MasterStatus::class,
        ];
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
     * Pharmacy dispensing details containing this medicine.
     *
     * @return HasMany<ApotekDetail, $this>
     */
    public function apotekDetails(): HasMany
    {
        return $this->hasMany(ApotekDetail::class, 'id_obat', 'id_obat');
    }

    /**
     * Stock inbound logs.
     *
     * @return HasMany<StokMasuk, $this>
     */
    public function stokMasuks(): HasMany
    {
        return $this->hasMany(StokMasuk::class, 'id_obat', 'id_obat');
    }

    /**
     * Stock outbound logs.
     *
     * @return HasMany<StokKeluar, $this>
     */
    public function stokKeluars(): HasMany
    {
        return $this->hasMany(StokKeluar::class, 'id_obat', 'id_obat');
    }
}
