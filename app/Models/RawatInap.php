<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RawatInap extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rawat_inap';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_rawat_inap';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var list<string>
     */
    protected $guarded = ['id_rawat_inap'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'datetime',
            'tanggal_keluar' => 'datetime',
            'subtotal_tindakan' => 'decimal:2',
            'jumlah_tindakan' => 'integer',
        ];
    }

    /**
     * Aksesor durasi rawat berjalan atau durasi rawat total.
     */
    public function getDurasiRawatAttribute(): string
    {
        return self::formatDurasiRawat(
            $this->tanggal_masuk,
            $this->tanggal_keluar,
            $this->status === 'SELESAI'
        );
    }

    /**
     * Format durasi rawat dari waktu masuk hingga sekarang (atau waktu keluar).
     */
    public static function formatDurasiRawat(mixed $tanggalMasuk, mixed $tanggalKeluar = null, bool $isSelesai = false): string
    {
        if (! $tanggalMasuk) {
            return '-';
        }

        $masuk = $tanggalMasuk instanceof \Carbon\CarbonInterface
            ? $tanggalMasuk->copy()
            : \Carbon\Carbon::parse($tanggalMasuk);

        $akhir = ($isSelesai && $tanggalKeluar)
            ? ($tanggalKeluar instanceof \Carbon\CarbonInterface ? $tanggalKeluar->copy() : \Carbon\Carbon::parse($tanggalKeluar))
            : now();

        // Antisipasi bila waktu masuk sedikit lebih baru karena toleransi detik/desinkronisasi jam server
        if ($masuk->greaterThan($akhir)) {
            return 'Kurang dari 1 jam berjalan';
        }

        $totalJam = (int) $masuk->diffInHours($akhir);

        // Jika kurang dari 24 jam: "6 jam berjalan"
        if ($totalJam < 24) {
            if ($totalJam < 1) {
                $totalMenit = (int) $masuk->diffInMinutes($akhir);

                return $totalMenit > 0 ? "{$totalMenit} menit berjalan" : 'Kurang dari 1 jam berjalan';
            }

            return "{$totalJam} jam berjalan";
        }

        // Jika 24 jam atau lebih: "Hari ke-X (X hari X jam)"
        $hari = (int) floor($totalJam / 24);
        $sisaJam = $totalJam % 24;
        $hariKe = $hari + 1;

        if ($sisaJam > 0) {
            return "Hari ke-{$hariKe} ({$hari} hari {$sisaJam} jam)";
        }

        return "Hari ke-{$hariKe} ({$hari} hari)";
    }

    public function getWaktuMasukAttribute(): mixed
    {
        return $this->tanggal_masuk;
    }

    public function setWaktuMasukAttribute(mixed $value): void
    {
        $this->attributes['tanggal_masuk'] = $value;
    }

    public function getWaktuKeluarAttribute(): mixed
    {
        return $this->tanggal_keluar;
    }

    public function setWaktuKeluarAttribute(mixed $value): void
    {
        $this->attributes['tanggal_keluar'] = $value;
    }

    public function getStatusAkhirAttribute(): mixed
    {
        return $this->hasil_akhir;
    }

    public function setStatusAkhirAttribute(mixed $value): void
    {
        $this->attributes['hasil_akhir'] = $value;
    }

    public function getKondisiPulangAttribute(): mixed
    {
        return $this->hasil_akhir;
    }

    public function setKondisiPulangAttribute(mixed $value): void
    {
        $this->attributes['hasil_akhir'] = $value;
    }

    public function getSantriIdAttribute(): mixed
    {
        return $this->id_santri;
    }

    public function setSantriIdAttribute(mixed $value): void
    {
        $this->attributes['id_santri'] = $value;
    }

    /**
     * Registration originating this inpatient stay.
     *
     * @return BelongsTo<Pendaftaran, $this>
     */
    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'id_pendaftaran', 'id_pendaftaran');
    }

    /**
     * Prior examination if referred from outpatient.
     *
     * @return BelongsTo<Pemeriksaan, $this>
     */
    public function pemeriksaan(): BelongsTo
    {
        return $this->belongsTo(Pemeriksaan::class, 'id_pemeriksaan', 'id_pemeriksaan');
    }

    /**
     * Patient admitted.
     *
     * @return BelongsTo<Santri, $this>
     */
    public function santri(): BelongsTo
    {
        return $this->belongsTo(Santri::class, 'id_santri', 'id_santri');
    }

    /**
     * Procedure performed during admission.
     *
     * @return BelongsTo<MasterTindakan, $this>
     */
    public function tindakan(): BelongsTo
    {
        return $this->belongsTo(MasterTindakan::class, 'id_tindakan', 'id_tindakan');
    }

    /**
     * Nurse or doctor in charge.
     *
     * @return BelongsTo<User, $this>
     */
    public function penanggungJawab(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penanggung_jawab', 'id_user');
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
     * Shift observations for this stay.
     *
     * @return HasMany<RawatInapObservasi, $this>
     */
    public function observasis(): HasMany
    {
        return $this->hasMany(RawatInapObservasi::class, 'id_rawat_inap', 'id_rawat_inap');
    }

    /**
     * Letters issued for this inpatient stay.
     *
     * @return HasMany<Surat, $this>
     */
    public function surats(): HasMany
    {
        return $this->hasMany(Surat::class, 'id_rawat_inap', 'id_rawat_inap');
    }

    /**
     * Payment invoices for this stay.
     *
     * @return HasMany<Pembayaran, $this>
     */
    public function pembayarans(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_rawat_inap', 'id_rawat_inap');
    }

    /**
     * Pharmacy records for this stay.
     *
     * @return HasMany<Apotek, $this>
     */
    public function apoteks(): HasMany
    {
        return $this->hasMany(Apotek::class, 'id_rawat_inap', 'id_rawat_inap');
    }
}
