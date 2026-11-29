<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PembayaranStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransaksiKeuangan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'transaksi_keuangan';
    protected $primaryKey = 'id_transaksi';

    protected $fillable = [
        'kode_transaksi',
        'jenis',
        'sumber',
        'kategori',
        'nama_transaksi',
        'nominal',
        'tanggal_transaksi',
        'metode_pembayaran',
        'id_pembayaran',
        'penerima_penyetor',
        'keterangan',
        'bukti_transaksi',
        'id_user',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'tanggal_transaksi' => 'date',
    ];

    /**
     * Kategori Uang Masuk yang Tersedia.
     *
     * @var array<string, string>
     */
    public const KATEGORI_MASUK = [
        'PELAYANAN_PASIEN' => 'Pendapatan Kasir / Billing Pasien (Otomatis)',
        'DANA_OPERASIONAL' => 'Droping Kas / Dana Operasional Yayasan',
        'INFAQ_SEDEKAH' => 'Infaq / Donasi / Sedekah Kesehatan',
        'BANTUAN_YAYASAN' => 'Bantuan Khusus Yayasan / Pesantren',
        'KAS_AWAL' => 'Modal Awal Kas Poskestren',
        'PENDAPATAN_LAIN' => 'Pemasukan / Pendapatan Lain-lain',
    ];

    /**
     * Kategori Uang Keluar yang Tersedia.
     *
     * @var array<string, string>
     */
    public const KATEGORI_KELUAR = [
        'OPERASIONAL_KLINIK' => 'Operasional Rutin Poskestren',
        'PEMBELIAN_OBAT_ALKES' => 'Pembelian Obat / Alkes / BHP Medis',
        'KONSUMSI_PIKET' => 'Konsumsi Piket / Jaga Medis',
        'TRANSPORT_RUJUKAN' => 'Transportasi & BBM Rujukan Santri',
        'ATK_PERLENGKAPAN' => 'ATK, Kertas Resep & Cetak Struk',
        'MAINTENANCE_ALAT' => 'Perawatan & Kalibrasi Alat Medis',
        'REFUND_PASIEN' => 'Pengembalian / Refund Biaya Pelayanan',
        'BIAYA_LAIN' => 'Pengeluaran / Biaya Lain-lain',
    ];

    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class, 'id_pembayaran', 'id_pembayaran');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function scopeUangMasuk(Builder $query): Builder
    {
        return $query->where('jenis', 'MASUK');
    }

    public function scopeUangKeluar(Builder $query): Builder
    {
        return $query->where('jenis', 'KELUAR');
    }

    public function scopeOtomatis(Builder $query): Builder
    {
        return $query->where('sumber', 'OTOMATIS');
    }

    public function scopeManual(Builder $query): Builder
    {
        return $query->where('sumber', 'MANUAL');
    }

    public static function generateKodeTransaksi(string $jenis, ?Carbon $date = null): string
    {
        $d = $date ?? Carbon::now('Asia/Jakarta');
        $prefix = strtoupper($jenis) === 'MASUK' ? 'TRX-IN' : 'TRX-OUT';
        $dateStr = $d->format('Ymd');
        $base = "{$prefix}-{$dateStr}";

        $last = static::withTrashed()
            ->where('kode_transaksi', 'like', "{$base}-%")
            ->orderByDesc('id_transaksi')
            ->first();

        $num = 1;
        if ($last && preg_match('/-(\d{4})$/', (string) $last->kode_transaksi, $m)) {
            $num = (int) $m[1] + 1;
        }

        return sprintf('%s-%04d', $base, $num);
    }

    public function getKategoriLabelAttribute(): string
    {
        $all = array_merge(self::KATEGORI_MASUK, self::KATEGORI_KELUAR);

        return $all[$this->kategori] ?? $this->kategori;
    }

    /**
     * Automatically record income when a patient bill is settled (LUNAS).
     */
    public static function recordIncomeFromPembayaran(Pembayaran $pembayaran, ?int $userId = null): ?self
    {
        $nominal = (float) $pembayaran->grand_total;
        if ($nominal <= 0) {
            return null;
        }

        $existing = static::query()
            ->where('id_pembayaran', $pembayaran->id_pembayaran)
            ->where('jenis', 'MASUK')
            ->where('sumber', 'OTOMATIS')
            ->first();

        if ($existing) {
            return $existing;
        }

        $pembayaran->loadMissing(['pendaftaran.santri']);
        $namaSantri = $pembayaran->pendaftaran?->santri?->nama ?? 'Pasien Santri';
        $noBayar = $pembayaran->no_pembayaran ?: ('PAY-' . $pembayaran->id_pembayaran);
        $tglBayar = $pembayaran->tanggal_bayar
            ? Carbon::parse($pembayaran->tanggal_bayar)
            : Carbon::now('Asia/Jakarta');

        return static::query()->create([
            'kode_transaksi' => static::generateKodeTransaksi('MASUK', $tglBayar),
            'jenis' => 'MASUK',
            'sumber' => 'OTOMATIS',
            'kategori' => 'PELAYANAN_PASIEN',
            'nama_transaksi' => "Pembayaran Tagihan {$noBayar} - {$namaSantri}",
            'nominal' => $nominal,
            'tanggal_transaksi' => $tglBayar->toDateString(),
            'metode_pembayaran' => strtoupper((string) ($pembayaran->metode_pembayaran ?: 'TUNAI')),
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'penerima_penyetor' => $namaSantri,
            'keterangan' => 'Pendapatan otomatis dari pelunasan tagihan kasir pasien.',
            'id_user' => $userId ?? $pembayaran->kasir,
        ]);
    }

    /**
     * Automatically record cash outflow when a letter fee refund is processed.
     */
    public static function recordRefundFromPembayaran(Pembayaran $pembayaran, float $nominalRefund, string $alasan = '', ?int $userId = null): ?self
    {
        if ($nominalRefund <= 0) {
            return null;
        }

        $pembayaran->loadMissing(['pendaftaran.santri']);
        $namaSantri = $pembayaran->pendaftaran?->santri?->nama ?? 'Pasien Santri';
        $noBayar = $pembayaran->no_pembayaran ?: ('PAY-' . $pembayaran->id_pembayaran);
        $now = Carbon::now('Asia/Jakarta');

        return static::query()->create([
            'kode_transaksi' => static::generateKodeTransaksi('KELUAR', $now),
            'jenis' => 'KELUAR',
            'sumber' => 'OTOMATIS',
            'kategori' => 'REFUND_PASIEN',
            'nama_transaksi' => "Refund Biaya Surat {$noBayar} - {$namaSantri}",
            'nominal' => $nominalRefund,
            'tanggal_transaksi' => $now->toDateString(),
            'metode_pembayaran' => strtoupper((string) ($pembayaran->metode_pembayaran ?: 'TUNAI')),
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'penerima_penyetor' => $namaSantri,
            'keterangan' => $alasan !== '' ? "Refund otomatis kasir: {$alasan}" : 'Refund otomatis biaya surat pasien.',
            'id_user' => $userId ?? $pembayaran->kasir,
        ]);
    }

    /**
     * Backfill / sync historical LUNAS bills into transaksi_keuangan if not yet recorded.
     */
    public static function syncFromPembayaran(): int
    {
        $lunasBills = Pembayaran::query()
            ->where('status', PembayaranStatus::Lunas->value)
            ->where('grand_total', '>', 0)
            ->whereNotExists(function ($q): void {
                $q->selectRaw('1')
                    ->from('transaksi_keuangan')
                    ->whereColumn('transaksi_keuangan.id_pembayaran', 'pembayaran.id_pembayaran')
                    ->where('transaksi_keuangan.jenis', 'MASUK')
                    ->where('transaksi_keuangan.sumber', 'OTOMATIS')
                    ->whereNull('transaksi_keuangan.deleted_at');
            })
            ->with(['pendaftaran.santri'])
            ->get();

        $count = 0;
        foreach ($lunasBills as $bill) {
            if (static::recordIncomeFromPembayaran($bill)) {
                $count++;
            }
        }

        return $count;
    }
}
