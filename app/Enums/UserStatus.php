<?php

declare(strict_types=1);

namespace App\Enums;

enum UserStatus: string
{
    case Aktif = 'AKTIF';
    case Nonaktif = 'NONAKTIF';
}
