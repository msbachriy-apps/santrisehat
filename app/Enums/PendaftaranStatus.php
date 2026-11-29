<?php

declare(strict_types=1);

namespace App\Enums;

enum PendaftaranStatus: string
{
    case MenungguPemeriksaan = 'MENUNGGU_PEMERIKSAAN';
    case SelesaiPemeriksaan = 'SELESAI_PEMERIKSAAN';
    case MenungguRawatInap = 'MENUNGGU_RAWAT_INAP';
    case Dirawat = 'DIRAWAT';
    case DirujukInap = 'DIRUJUK_INAP';
    case MenungguPembayaran = 'MENUNGGU_PEMBAYARAN';
    case MenungguObat = 'MENUNGGU_OBAT';
    case MenungguSurat = 'MENUNGGU_SURAT';
    case Selesai = 'SELESAI';
    case Batal = 'BATAL';
    case BatalKedaluwarsa = 'BATAL_KEDALUWARSA';

    /**
     * Human-readable label for patient registration status.
     */
    public function label(): string
    {
        return match ($this) {
            self::MenungguPemeriksaan => 'Menunggu Pemeriksaan',
            self::SelesaiPemeriksaan => 'Selesai Pemeriksaan',
            self::MenungguRawatInap => 'Menunggu Rawat Inap',
            self::Dirawat => 'Sedang Dirawat',
            self::DirujukInap => 'Dialihkan ke Rawat Inap',
            self::MenungguPembayaran => 'Menunggu Pembayaran',
            self::MenungguObat => 'Menunggu Obat',
            self::MenungguSurat => 'Menunggu Surat',
            self::Selesai => 'Selesai',
            self::Batal => 'Batal',
            self::BatalKedaluwarsa => 'Batal (Kedaluwarsa)',
        };
    }
}
