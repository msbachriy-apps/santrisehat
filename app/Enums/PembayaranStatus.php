<?php

declare(strict_types=1);

namespace App\Enums;

enum PembayaranStatus: string
{
    case BelumLunas = 'BELUM_LUNAS';
    case Lunas = 'LUNAS';

    /**
     * Human-readable label for payment status.
     */
    public function label(): string
    {
        return match ($this) {
            self::BelumLunas => 'Belum Lunas',
            self::Lunas => 'Lunas',
        };
    }
}
