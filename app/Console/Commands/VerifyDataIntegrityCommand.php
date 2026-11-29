<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\PembayaranStatus;
use App\Models\Apotek;
use App\Models\ApotekDetail;
use App\Models\MasterObat;
use App\Models\Pembayaran;
use App\Models\PembayaranDetail;
use App\Models\Pemeriksaan;
use App\Models\Pendaftaran;
use App\Models\RawatInap;
use App\Models\Santri;
use App\Models\StokKeluar;
use App\Models\StokMasuk;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class VerifyDataIntegrityCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'santrisehat:verify-data-integrity';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verifikasi integritas relasional, konsistensi saldo kasir, dan rekonsiliasi stok obat';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('===========================================================');
        $this->info('  SANTRISEHAT POSKESTREN - DATABASE INTEGRITY VERIFICATION');
        $this->info('===========================================================');
        $this->newLine();

        $hasError = false;

        // 1. Relational Integrity Checks (Orphan records)
        $this->info('1. Pengecekan Relational Integrity (Orphan Records)...');

        $orphanPemeriksaanPendaftaran = Pemeriksaan::query()
            ->whereNotIn('id_pendaftaran', Pendaftaran::query()->select('id_pendaftaran'))
            ->count();

        $orphanPemeriksaanSantri = Pemeriksaan::query()
            ->whereNotIn('id_santri', Santri::query()->select('id_santri'))
            ->count();

        $orphanApotekDetailHeader = ApotekDetail::query()
            ->whereNotIn('id_apotek', Apotek::query()->select('id_apotek'))
            ->count();

        $orphanApotekDetailObat = ApotekDetail::query()
            ->whereNotIn('id_obat', MasterObat::query()->select('id_obat'))
            ->count();

        $orphanPembayaranDetailHeader = PembayaranDetail::query()
            ->whereNotIn('id_pembayaran', Pembayaran::query()->select('id_pembayaran'))
            ->count();

        $orphanRawatInapPendaftaran = RawatInap::query()
            ->whereNotIn('id_pendaftaran', Pendaftaran::query()->select('id_pendaftaran'))
            ->count();

        $orphanRawatInapSantri = RawatInap::query()
            ->whereNotIn('id_santri', Santri::query()->select('id_santri'))
            ->count();

        $totalOrphan = $orphanPemeriksaanPendaftaran + $orphanPemeriksaanSantri
            + $orphanApotekDetailHeader + $orphanApotekDetailObat
            + $orphanPembayaranDetailHeader
            + $orphanRawatInapPendaftaran + $orphanRawatInapSantri;

        $relationalTable = [
            ['Pemeriksaan -> Pendaftaran', $orphanPemeriksaanPendaftaran, $orphanPemeriksaanPendaftaran === 0 ? 'PASS' : 'FAIL'],
            ['Pemeriksaan -> Santri', $orphanPemeriksaanSantri, $orphanPemeriksaanSantri === 0 ? 'PASS' : 'FAIL'],
            ['Apotek Detail -> Apotek Header', $orphanApotekDetailHeader, $orphanApotekDetailHeader === 0 ? 'PASS' : 'FAIL'],
            ['Apotek Detail -> Master Obat', $orphanApotekDetailObat, $orphanApotekDetailObat === 0 ? 'PASS' : 'FAIL'],
            ['Pembayaran Detail -> Pembayaran Header', $orphanPembayaranDetailHeader, $orphanPembayaranDetailHeader === 0 ? 'PASS' : 'FAIL'],
            ['Rawat Inap -> Pendaftaran', $orphanRawatInapPendaftaran, $orphanRawatInapPendaftaran === 0 ? 'PASS' : 'FAIL'],
            ['Rawat Inap -> Santri', $orphanRawatInapSantri, $orphanRawatInapSantri === 0 ? 'PASS' : 'FAIL'],
        ];

        $this->table(['Relasi Entitas', 'Jumlah Orphan', 'Status'], $relationalTable);

        if ($totalOrphan > 0) {
            $hasError = true;
            $this->error("Ditemukan {$totalOrphan} orphan records pada relasi database.");
        } else {
            $this->info('Relational integrity: 100% Valid (Tidak ada orphan records).');
        }
        $this->newLine();

        // 2. Financial and Cashier Consistency
        $this->info('2. Verifikasi Konsistensi Saldo Kasir & Invoice Pembayaran...');

        $mismatchedInvoices = DB::table('pembayaran as p')
            ->join('pembayaran_detail as pd', 'p.id_pembayaran', '=', 'pd.id_pembayaran')
            ->select(
                'p.id_pembayaran',
                'p.no_pembayaran',
                'p.grand_total',
                DB::raw('SUM(pd.subtotal) as total_details')
            )
            ->where('p.status', PembayaranStatus::Lunas->value)
            ->whereNull('p.deleted_at')
            ->groupBy('p.id_pembayaran', 'p.no_pembayaran', 'p.grand_total')
            ->havingRaw('ABS(p.grand_total - SUM(pd.subtotal)) > 0.01')
            ->get();

        $mismatchedBreakdown = DB::table('pembayaran')
            ->where('status', PembayaranStatus::Lunas->value)
            ->whereNull('deleted_at')
            ->whereRaw('ABS(grand_total - (biaya_pendaftaran + biaya_tindakan + biaya_rawat_inap + biaya_surat + biaya_lain - diskon)) > 0.01')
            ->get();

        $financialCount = $mismatchedInvoices->count() + $mismatchedBreakdown->count();

        $financialTable = [
            ['Invoice Grand Total vs Itemized Subtotal', $mismatchedInvoices->count(), $mismatchedInvoices->isEmpty() ? 'PASS' : 'FAIL'],
            ['Invoice Grand Total vs Component Breakdown', $mismatchedBreakdown->count(), $mismatchedBreakdown->isEmpty() ? 'PASS' : 'FAIL'],
        ];
        $this->table(['Pemeriksaan Keuangan Kasir', 'Selisih Anomali', 'Status'], $financialTable);

        if ($financialCount > 0) {
            $hasError = true;
            $this->error("Ditemukan {$financialCount} anomali saldo kasir.");
        } else {
            $this->info('Konsistensi kasir: 100% Valid (Semua faktur lunas konsisten).');
        }
        $this->newLine();

        // 3. Stock Movement & Inventory Reconciliation
        $this->info('3. Verifikasi Rekonsiliasi Kartu Stok Obat...');

        $medicinesWithMovements = MasterObat::query()
            ->where(function ($q): void {
                $q->whereHas('stokMasuks')
                    ->orWhereHas('stokKeluars');
            })
            ->get();

        $mismatchedStockCount = 0;
        foreach ($medicinesWithMovements as $obat) {
            $totalIn = (int) StokMasuk::query()->where('id_obat', $obat->id_obat)->sum('jumlah');
            $totalOut = (int) StokKeluar::query()->where('id_obat', $obat->id_obat)->sum('jumlah');

            // If full audit trail exists (in - out)
            $expectedStock = $totalIn - $totalOut;
            if ($totalIn > 0 && $expectedStock !== (int) $obat->stok) {
                $mismatchedStockCount++;
            }
        }

        $stockTable = [
            ['Obat dengan Log Mutasi Aktif', $medicinesWithMovements->count(), 'INFO'],
            ['Selisih Mutasi vs Stok Fisik Aktual', $mismatchedStockCount, $mismatchedStockCount === 0 ? 'PASS' : 'FAIL'],
        ];
        $this->table(['Parameter Inventaris Obat', 'Jumlah', 'Status'], $stockTable);

        if ($mismatchedStockCount > 0) {
            $hasError = true;
            $this->error("Ditemukan {$mismatchedStockCount} item obat dengan mutasi tidak seimbang.");
        } else {
            $this->info('Rekonsiliasi stok obat: 100% Valid.');
        }
        $this->newLine();

        if ($hasError) {
            $this->error('HASIL: VERIFIKASI INTEGRITAS GAGAL! Periksa detail anomali di atas.');

            return Command::FAILURE;
        }

        $this->info('===========================================================');
        $this->info('  SEMUA UJI INTEGRITAS DATA BERHASIL DENGAN STATUS: PASS!  ');
        $this->info('===========================================================');

        return Command::SUCCESS;
    }
}
