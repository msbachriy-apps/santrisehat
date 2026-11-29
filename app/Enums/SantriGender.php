<?php

declare(strict_types=1);

namespace App\Enums;

enum SantriGender: string
{
    case L = 'L';
    case P = 'P';

    public function label(): string
    {
        return $this === self::L ? 'Laki-laki' : 'Perempuan';
    }

    public function badgeText(): string
    {
        return $this === self::L ? 'Putra (L)' : 'Putri (P)';
    }

    public function isLakiLaki(): bool
    {
        return $this === self::L;
    }

    public function isPerempuan(): bool
    {
        return $this === self::P;
    }
}

