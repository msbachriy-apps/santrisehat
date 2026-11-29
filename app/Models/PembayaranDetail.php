<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembayaranDetail extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'pembayaran_detail';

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
            'harga' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'qty' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function getDeskripsiAttribute(): string
    {
        return $this->attributes['nama_biaya'] ?? '';
    }

    public function setDeskripsiAttribute(mixed $value): void
    {
        $this->attributes['nama_biaya'] = (string) $value;
    }

    public function getHargaSatuanAttribute(): mixed
    {
        return $this->attributes['harga'] ?? 0;
    }

    public function setHargaSatuanAttribute(mixed $value): void
    {
        $this->attributes['harga'] = $value;
    }

    public function getJenisItemAttribute(): string
    {
        return $this->attributes['keterangan'] ?? 'BIAYA';
    }

    public function setJenisItemAttribute(mixed $value): void
    {
        $this->attributes['keterangan'] = (string) $value;
    }

    /**
     * Parent payment record.
     *
     * @return BelongsTo<Pembayaran, $this>
     */
    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class, 'id_pembayaran', 'id_pembayaran');
    }

    /**
     * Associated medical procedure if billing item represents one.
     *
     * @return BelongsTo<MasterTindakan, $this>
     */
    public function tindakan(): BelongsTo
    {
        return $this->belongsTo(MasterTindakan::class, 'id_tindakan', 'id_tindakan');
    }
}
