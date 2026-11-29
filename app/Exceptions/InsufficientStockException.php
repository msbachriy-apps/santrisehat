<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

class InsufficientStockException extends Exception
{
    public function __construct(
        public readonly string $namaObat,
        public readonly int $availableStock,
        public readonly int $requestedQty
    ) {
        parent::__construct(
            sprintf(
                "Stok obat '%s' tidak mencukupi. Tersedia: %d, Diminta: %d.",
                $namaObat,
                $availableStock,
                $requestedQty
            ),
            422
        );
    }
}
