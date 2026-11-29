<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StokKeluar extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'stok_keluar';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_stok_keluar';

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
    protected $guarded = ['id_stok_keluar'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_keluar' => 'datetime',
            'jumlah' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Associated pharmacy dispensing detail item.
     *
     * @return BelongsTo<ApotekDetail, $this>
     */
    public function apotekDetail(): BelongsTo
    {
        return $this->belongsTo(ApotekDetail::class, 'id_apotek_detail', 'id_detail');
    }

    /**
     * Medicine item dispensed.
     *
     * @return BelongsTo<MasterObat, $this>
     */
    public function obat(): BelongsTo
    {
        return $this->belongsTo(MasterObat::class, 'id_obat', 'id_obat');
    }

    /**
     * Officer who logged this outgoing stock.
     *
     * @return BelongsTo<User, $this>
     */
    public function petugasUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas', 'id_user');
    }
}
