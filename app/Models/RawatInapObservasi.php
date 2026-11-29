<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RawatInapObservasi extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rawat_inap_observasi';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_observasi';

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
    protected $guarded = ['id_observasi'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_observasi' => 'datetime',
            'created_at' => 'datetime',
            'suhu' => 'decimal:1',
            'subtotal_tindakan' => 'decimal:2',
            'nadi' => 'integer',
            'respirasi' => 'integer',
            'jumlah_tindakan' => 'integer',
        ];
    }

    /**
     * Parent inpatient record.
     *
     * @return BelongsTo<RawatInap, $this>
     */
    public function rawatInap(): BelongsTo
    {
        return $this->belongsTo(RawatInap::class, 'id_rawat_inap', 'id_rawat_inap');
    }

    /**
     * Medical procedure performed during this observation.
     *
     * @return BelongsTo<MasterTindakan, $this>
     */
    public function tindakan(): BelongsTo
    {
        return $this->belongsTo(MasterTindakan::class, 'id_tindakan', 'id_tindakan');
    }

    /**
     * Master medical procedure associated with this observation.
     *
     * @return BelongsTo<MasterTindakan, $this>
     */
    public function masterTindakan(): BelongsTo
    {
        return $this->belongsTo(MasterTindakan::class, 'id_tindakan', 'id_tindakan');
    }

    /**
     * Nurse or doctor who performed the observation.
     *
     * @return BelongsTo<User, $this>
     */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperiksa_oleh', 'id_user');
    }
}
