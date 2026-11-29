<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ApotekDetail extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'apotek_detail';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_detail';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that aren't mass assignable.
     *
     * @var list<string>
     */
    protected $guarded = ['id_detail'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function getJumlahAttribute(): int
    {
        return (int) ($this->attributes['qty'] ?? 1);
    }

    public function setJumlahAttribute(mixed $value): void
    {
        $this->attributes['qty'] = (int) $value;
    }

    /**
     * Parent apotek record.
     *
     * @return BelongsTo<Apotek, $this>
     */
    public function apotek(): BelongsTo
    {
        return $this->belongsTo(Apotek::class, 'id_apotek', 'id_apotek');
    }

    /**
     * Dispensed medicine.
     *
     * @return BelongsTo<MasterObat, $this>
     */
    public function obat(): BelongsTo
    {
        return $this->belongsTo(MasterObat::class, 'id_obat', 'id_obat');
    }

    /**
     * Stock outbound record corresponding to this dispensed detail.
     *
     * @return HasOne<StokKeluar, $this>
     */
    public function stokKeluar(): HasOne
    {
        return $this->hasOne(StokKeluar::class, 'id_apotek_detail', 'id_detail');
    }
}
