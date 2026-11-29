<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pemeriksaan extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'pemeriksaan';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_pemeriksaan';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var list<string>
     */
    protected $guarded = ['id_pemeriksaan'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_pemeriksaan' => 'datetime',
            'subtotal_tindakan' => 'decimal:2',
            'suhu' => 'decimal:1',
            'nadi' => 'integer',
            'respirasi' => 'integer',
            'jumlah_tindakan' => 'integer',
            'qty_tindakan' => 'integer',
        ];
    }

    /**
     * Registration linked to this examination.
     *
     * @return BelongsTo<Pendaftaran, $this>
     */
    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    /**
     * Patient examined.
     *
     * @return BelongsTo<Santri, $this>
     */
    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class, 'id_santri', 'id_santri');
    }

    /**
     * Disease diagnosed.
     *
     * @return BelongsTo<MasterPenyakit, $this>
     */
    public function penyakit(): BelongsTo
    {
        return $this->belongsTo(MasterPenyakit::class, 'id_penyakit', 'id_penyakit');
    }

    /**
     * Medical procedure performed.
     *
     * @return BelongsTo<MasterTindakan, $this>
     */
    public function tindakan(): BelongsTo
    {
        return $this->belongsTo(MasterTindakan::class, 'id_tindakan', 'id_tindakan');
    }

    /**
     * Doctor or nurse who examined.
     *
     * @return BelongsTo<User, $this>
     */
    public function dokter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperiksa_oleh', 'id_user');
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
     * User who updated this record.
     *
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'id_user');
    }

    /**
     * Inpatient record created if admitted.
     *
     * @return HasOne<RawatInap, $this>
     */
    public function rawatInap(): HasOne
    {
        return $this->hasOne(RawatInap::class, 'id_pemeriksaan', 'id_pemeriksaan');
    }

    /**
     * Referral or return letters issued from this examination.
     *
     * @return HasMany<Surat, $this>
     */
    public function surats(): HasMany
    {
        return $this->hasMany(Surat::class, 'id_pemeriksaan', 'id_pemeriksaan');
    }

    /**
     * Payment records linked to this examination.
     *
     * @return HasMany<Pembayaran, $this>
     */
    public function pembayarans(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_pemeriksaan', 'id_pemeriksaan');
    }

    /**
     * Pharmacy dispensing records linked to this examination.
     *
     * @return HasMany<Apotek, $this>
     */
    public function apoteks(): HasMany
    {
        return $this->hasMany(Apotek::class, 'id_pemeriksaan', 'id_pemeriksaan');
    }
}
