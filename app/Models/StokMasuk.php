<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StokMasuk extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'stok_masuk';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_stok_masuk';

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
    protected $guarded = ['id_stok_masuk'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'datetime',
            'tanggal_expired' => 'date',
            'jumlah' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Medicine being restocked.
     *
     * @return BelongsTo<MasterObat, $this>
     */
    public function obat(): BelongsTo
    {
        return $this->belongsTo(MasterObat::class, 'id_obat', 'id_obat');
    }

    /**
     * Officer who logged this incoming stock.
     *
     * @return BelongsTo<User, $this>
     */
    public function petugasUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas', 'id_user');
    }
}
