<?php

declare(strict_types=1);

namespace App\Enums;

enum SantriStatus: string
{
    case Aktif = 'AKTIF';
    case Alumni = 'ALUMNI';
    case Keluar = 'KELUAR';
}
