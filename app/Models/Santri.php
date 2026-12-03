<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SantriGender;
use App\Enums\SantriStatus;
use Carbon\Carbon;
use Database\Factories\SantriFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $id_santri
 * @property string|null $no_induk
 * @property string|null $no_rm
 * @property string $nama
 * @property SantriGender $jenis_kelamin
 * @property-read string $jenis_kelamin_value
 * @property-read bool $is_laki_laki
 * @property-read bool $is_perempuan
 * @property-read string $jenis_kelamin_teks
 * @property-read string $jenis_kelamin_label
 * @property string|null $tempat_lahir
 * @property Carbon|null $tanggal_lahir
 * @property string|null $asrama
 * @property string|null $kamar
 * @property string|null $sekolah
 * @property string|null $kelas
 * @property string|null $golongan_darah
 * @property string|null $alergi
 * @property string|null $riwayat_penyakit
 * @property string|null $alamat
 * @property string|null $kelurahan
 * @property string|null $kecamatan
 * @property string|null $kabupaten
 * @property SantriStatus $status
 * @property string $tipe_pasien
 * @property-read string $nis_label
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class Santri extends Model
{
    /** @use HasFactory<SantriFactory> */
    use HasFactory, SoftDeletes;

    public const TIPE_SANTRI = 'SANTRI';

    public const TIPE_UMUM = 'UMUM';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'santri';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_santri';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * The data type of the primary key.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var list<string>
     */
    protected $guarded = ['deleted_at'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'jenis_kelamin' => SantriGender::class,
            'status' => SantriStatus::class,
        ];
    }

    /**
     * The "booted" method of the model.
     * Enforce id_santri = NIS (no_induk) seamlessly if NIS is provided,
     * or generate unique code automatically if NIS is blank.
     * Also guarantees automatic unique No. RM generation.
     */
    protected static function booted(): void
    {
        static::creating(function (Santri $santri): void {
            if (! empty($santri->no_induk)) {
                $santri->no_induk = trim((string) $santri->no_induk);
                if (empty($santri->id_santri)) {
                    $santri->id_santri = $santri->no_induk;
                }
            } else {
                $santri->no_induk = null;
                if (empty($santri->id_santri)) {
                    $santri->id_santri = static::generateUniqueId();
                }
            }

            if (empty($santri->no_rm)) {
                $santri->no_rm = static::generateUniqueNoRm();
            }

            $tipe = strtoupper(trim((string) ($santri->tipe_pasien ?? self::TIPE_SANTRI)));
            $santri->tipe_pasien = in_array($tipe, [self::TIPE_SANTRI, self::TIPE_UMUM], true) ? $tipe : self::TIPE_SANTRI;
        });

        static::updating(function (Santri $santri): void {
            if (empty($santri->no_induk)) {
                $santri->no_induk = null;
            } else {
                $santri->no_induk = trim((string) $santri->no_induk);
            }

            if (empty($santri->no_rm)) {
                $santri->no_rm = static::generateUniqueNoRm();
            }

            if ($santri->isDirty('no_induk') && ! empty($santri->no_induk)) {
                $oldId = (string) $santri->getOriginal('id_santri');
                $newId = trim((string) $santri->no_induk);
                if ($oldId !== '' && $oldId !== $newId) {
                    \Illuminate\Support\Facades\DB::table('pendaftaran')->where('id_santri', $oldId)->update(['id_santri' => $newId]);
                    \Illuminate\Support\Facades\DB::table('pemeriksaan')->where('id_santri', $oldId)->update(['id_santri' => $newId]);
                    \Illuminate\Support\Facades\DB::table('rawat_inap')->where('id_santri', $oldId)->update(['id_santri' => $newId]);
                    \Illuminate\Support\Facades\DB::table('surat')->where('id_santri', $oldId)->update(['id_santri' => $newId]);
                    \Illuminate\Support\Facades\DB::table('apotek')->where('id_santri', $oldId)->update(['id_santri' => $newId]);
                    $santri->id_santri = $newId;
                }
            }
        });
    }

    /**
     * Generate unique primary key ID for santri when NIS is not provided.
     * Uses format SIS-YYYYMMDD-XXXX (guaranteed unique).
     */
    public static function generateUniqueId(): string
    {
        $today = Carbon::now('Asia/Jakarta')->format('Ymd');
        $prefix = "SIS-{$today}-";

        $lastRecord = static::withTrashed()
            ->where('id_santri', 'like', "{$prefix}%")
            ->orderBy('id_santri', 'desc')
            ->value('id_santri');

        $nextSeq = 1;
        if ($lastRecord && preg_match('/-(\d{4})$/', (string) $lastRecord, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = sprintf('%s%04d', $prefix, $nextSeq);
            $nextSeq++;
        } while (static::withTrashed()->where('id_santri', $candidate)->exists());

        return $candidate;
    }

    /**
     * Generate unique Medical Record Number (No. RM) automatically.
     * Uses format RM-XXXXX (guaranteed unique).
     */
    public static function generateUniqueNoRm(): string
    {
        $driver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
        $orderClause = match ($driver) {
            'sqlite' => 'CAST(substr(no_rm, 4) AS INTEGER) DESC',
            'pgsql' => 'CAST(substring(no_rm from 4) AS INTEGER) DESC',
            default => 'CAST(SUBSTRING(no_rm, 4) AS UNSIGNED) DESC',
        };

        /** @var Santri|null $lastSantriWithRm */
        $lastSantriWithRm = static::withTrashed()
            ->whereNotNull('no_rm')
            ->where('no_rm', '!=', '')
            ->orderByRaw($orderClause)
            ->first();

        $lastNum = 0;
        if ($lastSantriWithRm && ! empty($lastSantriWithRm->no_rm)) {
            $digits = preg_replace('/[^0-9]/', '', (string) $lastSantriWithRm->no_rm);
            if ($digits !== null && $digits !== '') {
                $lastNum = (int) $digits;
            }
        }

        do {
            $lastNum++;
            $candidate = sprintf('RM-%05d', $lastNum);
        } while (static::withTrashed()->where('no_rm', $candidate)->exists());

        return $candidate;
    }

    /**
     * Format Alamat Asal Lengkap = dsn, desa, kcmtn, kab/kota.
     */
    public function getAlamatLengkapAttribute(): string
    {
        $parts = array_filter([
            $this->alamat,
            $this->kelurahan,
            $this->kecamatan,
            $this->kabupaten,
        ], fn ($val) => $val !== null && trim((string) $val) !== '');

        return ! empty($parts) ? implode(', ', $parts) : '-';
    }

    /**
     * Alias for Alamat Asal Lengkap.
     */
    public function getAlamatAsalLengkapAttribute(): string
    {
        return $this->alamat_lengkap;
    }

    /**
     * Accessor for nama_lengkap (maps to nama).
     */
    public function getNamaLengkapAttribute(): string
    {
        return (string) ($this->attributes['nama'] ?? $this->nama ?? '');
    }

    public function setNamaLengkapAttribute(?string $value): void
    {
        $this->attributes['nama'] = $value !== null ? trim((string) $value) : '';
    }

    /**
     * Accessor & Mutator for nis (maps to no_induk).
     */
    public function getNisAttribute(): ?string
    {
        return $this->attributes['no_induk'] ?? $this->no_induk ?? null;
    }

    public function setNisAttribute(?string $value): void
    {
        $this->attributes['no_induk'] = ! empty($value) ? trim((string) $value) : null;
    }

    /**
     * Accessor for id (maps to id_santri).
     */
    public function getIdAttribute(): string
    {
        return (string) ($this->attributes['id_santri'] ?? $this->id_santri ?? '');
    }

    /**
     * Accessor for alamat_formatted: converts address to Title Case without ALL-CAPS noise.
     */
    public function getAlamatFormattedAttribute(): string
    {
        $raw = $this->alamat_lengkap;
        if ($raw === '-' || empty(trim((string) $raw))) {
            return '-';
        }

        return mb_convert_case(trim((string) $raw), MB_CASE_TITLE, 'UTF-8');
    }

    /**
     * Normalized string value of jenis_kelamin ('L' or 'P').
     */
    public function getJenisKelaminValueAttribute(): string
    {
        $val = $this->jenis_kelamin;
        if ($val instanceof SantriGender) {
            return $val->value;
        }

        return (string) ($val ?? 'L');
    }

    /**
     * Check if santri is male.
     */
    public function getIsLakiLakiAttribute(): bool
    {
        return $this->jenis_kelamin_value === 'L';
    }

    /**
     * Check if santri is female.
     */
    public function getIsPerempuanAttribute(): bool
    {
        return $this->jenis_kelamin_value === 'P';
    }

    /**
     * Full gender text in Indonesian ('Laki-laki' or 'Perempuan').
     */
    public function getJenisKelaminTeksAttribute(): string
    {
        return $this->is_laki_laki ? 'Laki-laki' : 'Perempuan';
    }

    /**
     * Formal label with putra/putri notation ('Putra (L)' or 'Putri (P)').
     */
    public function getJenisKelaminLabelAttribute(): string
    {
        return $this->is_laki_laki ? 'Putra (L)' : 'Putri (P)';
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
     * Registrations for this santri.
     *
     * @return HasMany<Pendaftaran, $this>
     */
    public function pendaftarans(): HasMany
    {
        return $this->hasMany(Pendaftaran::class, 'id_santri', 'id_santri');
    }

    /**
     * Medical examinations for this santri.
     *
     * @return HasMany<Pemeriksaan, $this>
     */
    public function pemeriksaans(): HasMany
    {
        return $this->hasMany(Pemeriksaan::class, 'id_santri', 'id_santri');
    }

    /**
     * Inpatient stays for this santri.
     *
     * @return HasMany<RawatInap, $this>
     */
    public function rawatInaps(): HasMany
    {
        return $this->hasMany(RawatInap::class, 'id_santri', 'id_santri');
    }

    /**
     * Letters issued for this santri.
     *
     * @return HasMany<Surat, $this>
     */
    public function surats(): HasMany
    {
        return $this->hasMany(Surat::class, 'id_santri', 'id_santri');
    }

    /**
     * Pharmacy prescriptions for this santri.
     *
     * @return HasMany<Apotek, $this>
     */
    public function apoteks(): HasMany
    {
        return $this->hasMany(Apotek::class, 'id_santri', 'id_santri');
    }

    /**
     * Scope query strictly to regular Santri records.
     */
    public function scopeSantri($query)
    {
        return $query->where('tipe_pasien', self::TIPE_SANTRI);
    }

    /**
     * Scope query strictly to general/public (UMUM) patients.
     */
    public function scopeUmum($query)
    {
        return $query->where('tipe_pasien', self::TIPE_UMUM);
    }

    public function isUmum(): bool
    {
        return strtoupper((string) ($this->tipe_pasien ?? self::TIPE_SANTRI)) === self::TIPE_UMUM;
    }

    public function isSantri(): bool
    {
        return ! $this->isUmum();
    }

    public function getNisLabelAttribute(): string
    {
        if (! empty($this->no_induk)) {
            return (string) $this->no_induk;
        }

        if ($this->isUmum()) {
            return 'Pasien Umum';
        }

        return 'Belum ada NIS';
    }

    /**
     * Get distinct list of Asrama.
     *
     * @return array<int, string>
     */
    public static function getDistinctAsrama(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('santri_distinct_asrama', 300, function (): array {
            return self::query()
                ->where('tipe_pasien', self::TIPE_SANTRI)
                ->whereNotNull('asrama')
                ->where('asrama', '!=', '')
                ->distinct()
                ->orderBy('asrama')
                ->pluck('asrama')
                ->filter(fn ($v) => is_string($v) && trim($v) !== '')
                ->values()
                ->all();
        });
    }

    /**
     * Get distinct list of Kamar.
     *
     * @return array<int, string>
     */
    public static function getDistinctKamar(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('santri_distinct_kamar', 300, function (): array {
            $fromMaster = \App\Models\MasterKamar::query()
                ->orderBy('nama_kamar')
                ->pluck('nama_kamar')
                ->filter(fn ($v) => is_string($v) && trim($v) !== '')
                ->values()
                ->all();

            $fromSantri = self::query()
                ->where('tipe_pasien', self::TIPE_SANTRI)
                ->whereNotNull('kamar')
                ->where('kamar', '!=', '')
                ->distinct()
                ->orderBy('kamar')
                ->pluck('kamar')
                ->filter(fn ($v) => is_string($v) && trim($v) !== '')
                ->values()
                ->all();

            $merged = array_unique(array_merge($fromMaster, $fromSantri));
            sort($merged);

            return array_values($merged);
        });
    }

    /**
     * Get distinct list of Sekolah / Unit.
     *
     * @return array<int, string>
     */
    public static function getDistinctSekolah(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('santri_distinct_sekolah', 300, function (): array {
            $list = self::query()
                ->whereNotNull('sekolah')
                ->where('sekolah', '!=', '')
                ->distinct()
                ->orderBy('sekolah')
                ->pluck('sekolah')
                ->filter(fn ($v) => is_string($v) && trim($v) !== '')
                ->values()
                ->all();

            if (empty($list)) {
                $list = ['SMAI', 'SMK', 'SMAT', 'SMP', 'MA', 'MTs', 'MI', 'STAI DUBA'];
            }

            return $list;
        });
    }

    /**
     * Get distinct list of Kelas.
     *
     * @return array<int, string>
     */
    public static function getDistinctKelas(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('santri_distinct_kelas', 300, function (): array {
            return self::query()
                ->whereNotNull('kelas')
                ->where('kelas', '!=', '')
                ->distinct()
                ->orderBy('kelas')
                ->pluck('kelas')
                ->filter(fn ($v) => is_string($v) && trim($v) !== '')
                ->values()
                ->all();
        });
    }
}
