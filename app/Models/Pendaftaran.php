<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PendaftaranStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pendaftaran extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'pendaftaran';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_pendaftaran';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var list<string>
     */
    protected $guarded = ['id_pendaftaran'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_daftar' => 'date',
        ];
    }

    /**
     * Accessor for id (maps to id_pendaftaran).
     */
    public function getIdAttribute(): int|string
    {
        return $this->attributes['id_pendaftaran'] ?? $this->id_pendaftaran ?? 0;
    }

    /**
     * Accessor & Mutator for keluhan (maps to keluhan_awal).
     */
    public function getKeluhanAttribute(): ?string
    {
        return $this->attributes['keluhan_awal'] ?? $this->keluhan_awal ?? null;
    }

    public function setKeluhanAttribute(?string $value): void
    {
        $this->attributes['keluhan_awal'] = $value;
    }

    /**
     * Virtual attribute for jenis_kunjungan.
     */
    public function getJenisKunjunganAttribute(): string
    {
        return (string) ($this->attributes['jenis_kunjungan'] ?? 'BARU');
    }

    public function setJenisKunjunganAttribute(?string $value): void
    {
        // Virtual attribute (non-persisted column in DB)
    }

    /**
     * The santri being registered.
     *
     * @return BelongsTo<Santri, $this>
     */
    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class, 'id_santri', 'id_santri');
    }

    /**
     * User who created this registration.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id_user');
    }

    /**
     * User who last updated this registration.
     *
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'id_user');
    }

    /**
     * Examination resulting from this registration.
     *
     * @return HasOne<Pemeriksaan, $this>
     */
    public function pemeriksaan(): HasOne
    {
        return $this->hasOne(Pemeriksaan::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    /**
     * Inpatient admissions associated with this registration.
     *
     * @return HasMany<RawatInap, $this>
     */
    public function rawatInaps(): HasMany
    {
        return $this->hasMany(RawatInap::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    /**
     * Payment invoices associated with this registration.
     *
     * @return HasMany<Pembayaran, $this>
     */
    public function pembayarans(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    /**
     * Pharmacy dispensing records linked through examination.
     *
     * @return HasManyThrough<Apotek, Pemeriksaan, $this>
     */
    public function apoteks(): HasManyThrough
    {
        return $this->hasManyThrough(
            Apotek::class,
            Pemeriksaan::class,
            'id_pendaftaran',
            'id_pemeriksaan',
            'id_pendaftaran',
            'id_pemeriksaan'
        );
    }

    /**
     * Otomatis membatalkan antrean pendaftaran Rawat Jalan yang belum tuntas
     * dan telah melebihi batas waktu kedaluwarsa 24 jam.
     * Pendaftaran Rawat Inap (atau yang masuk rawat inap) tidak memiliki batas kedaluwarsa.
     */
    public static function bersihkanAntreanKedaluwarsa(int $hours = 24): int
    {
        $cutoff = Carbon::now('Asia/Jakarta')->subHours($hours);
        $cutoff24 = Carbon::now('Asia/Jakarta')->subHours(max(24, $hours));

        // 1. Antrean Rawat Jalan MENUNGGU tanpa pemeriksaan > $hours jam (default 24 jam)
        $count1 = static::query()
            ->where('jenis_pelayanan', '!=', 'RAWAT_INAP')
            ->whereDoesntHave('rawatInaps')
            ->whereIn('status', [
                'MENUNGGU',
                'MENUNGGU_PEMERIKSAAN',
                'DIPANGGIL',
                PendaftaranStatus::MenungguPemeriksaan->value,
            ])
            ->where(function ($q) use ($cutoff): void {
                $q->where('created_at', '<', $cutoff)
                    ->orWhere(function ($sub) use ($cutoff): void {
                        $sub->whereNull('created_at')
                            ->whereRaw("CONCAT(tanggal_daftar, ' ', jam_daftar) < ?", [$cutoff->format('Y-m-d H:i:s')]);
                    });
            })
            ->whereDoesntHave('pemeriksaan')
            ->update([
                'status' => 'BATAL_KEDALUWARSA',
                'updated_at' => Carbon::now('Asia/Jakarta'),
            ]);

        // 2. Antrean Rawat Jalan belum selesai yang menggantung lebih dari 24 jam
        $count2 = static::query()
            ->where('jenis_pelayanan', '!=', 'RAWAT_INAP')
            ->whereDoesntHave('rawatInaps')
            ->whereIn('status', [
                'MENUNGGU',
                'DIPERIKSA',
                'SEDANG_DIPERIKSA',
                'MENUNGGU_PEMERIKSAAN',
                'DIPANGGIL',
                PendaftaranStatus::MenungguPemeriksaan->value,
            ])
            ->where(function ($q) use ($cutoff24): void {
                $q->where('created_at', '<', $cutoff24)
                    ->orWhere(function ($sub) use ($cutoff24): void {
                        $sub->whereNull('created_at')
                            ->whereRaw("CONCAT(tanggal_daftar, ' ', jam_daftar) < ?", [$cutoff24->format('Y-m-d H:i:s')]);
                    });
            })
            ->whereDoesntHave('pemeriksaan', function ($p): void {
                $p->whereIn('status_obat', ['SUDAH_DISERAHKAN', 'SELESAI', 'TANPA_OBAT'])
                    ->orWhere('status', 'SELESAI')
                    ->orWhere('keputusan_akhir', 'RAWAT_INAP');
            })
            ->whereDoesntHave('pembayarans', function ($pb): void {
                $pb->where('status', 'LUNAS');
            })
            ->update([
                'status' => 'BATAL_KEDALUWARSA',
                'updated_at' => Carbon::now('Asia/Jakarta'),
            ]);

        return $count1 + $count2;
    }
}
