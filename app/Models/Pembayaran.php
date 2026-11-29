<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pembayaran extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'pembayaran';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_pembayaran';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var list<string>
     */
    protected $guarded = ['id_pembayaran'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'biaya_pendaftaran' => 'decimal:2',
            'biaya_tindakan' => 'decimal:2',
            'biaya_rawat_inap' => 'decimal:2',
            'biaya_surat' => 'decimal:2',
            'biaya_lain' => 'decimal:2',
            'diskon' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'total_bayar' => 'decimal:2',
            'tanggal_bayar' => 'datetime',
        ];
    }

    /**
     * Associated registration.
     *
     * @return BelongsTo<Pendaftaran, $this>
     */
    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    /**
     * Get the patient (santri) associated with this bill via registration.
     */
    public function getSantriAttribute(): ?Santri
    {
        return $this->pendaftaran?->santri;
    }

    /**
     * Associated examination.
     *
     * @return BelongsTo<Pemeriksaan, $this>
     */
    public function pemeriksaan(): BelongsTo
    {
        return $this->belongsTo(Pemeriksaan::class, 'id_pemeriksaan', 'id_pemeriksaan');
    }

    /**
     * Associated inpatient admission.
     *
     * @return BelongsTo<RawatInap, $this>
     */
    public function rawatInap(): BelongsTo
    {
        return $this->belongsTo(RawatInap::class, 'id_rawat_inap', 'id_rawat_inap');
    }

    /**
     * Associated letter.
     *
     * @return BelongsTo<Surat, $this>
     */
    public function surat(): BelongsTo
    {
        return $this->belongsTo(Surat::class, 'id_surat', 'id_surat');
    }

    /**
     * Cashier user who processed payment.
     *
     * @return BelongsTo<User, $this>
     */
    public function kasirUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasir', 'id_user');
    }

    /**
     * User who created this payment record.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id_user');
    }

    /**
     * User who updated this payment record.
     *
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'id_user');
    }

    /**
     * Itemized billing details.
     *
     * @return HasMany<PembayaranDetail, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(PembayaranDetail::class, 'id_pembayaran', 'id_pembayaran');
    }

    /**
     * Pharmacy record released after payment.
     *
     * @return HasOne<Apotek, $this>
     */
    public function apotek(): HasOne
    {
        return $this->hasOne(Apotek::class, 'id_pembayaran', 'id_pembayaran');
    }

    /**
     * Financial ledger transactions linked to this bill.
     *
     * @return HasMany<TransaksiKeuangan, $this>
     */
    public function transaksiKeuangan(): HasMany
    {
        return $this->hasMany(TransaksiKeuangan::class, 'id_pembayaran', 'id_pembayaran');
    }

    /**
     * Check payment eligibility based on clinical and administrative completeness.
     *
     * @return array{
     *     is_ready_to_pay: bool,
     *     alasan: string|null,
     *     pesan_detail: list<string>,
     *     badges: list<array{tahap: string, label: string, status: string, is_ready: bool, message: string}>
     * }
     */
    public function cekKelayakanBayar(): array
    {
        return app(\App\Services\BillingService::class)->cekKelayakanBayar($this);
    }
}
