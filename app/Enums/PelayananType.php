<?php

declare(strict_types=1);

namespace App\Enums;

enum PelayananType: string
{
    case RawatJalan = 'RAWAT_JALAN';
    case RawatInap = 'RAWAT_INAP';

    /**
     * Human-readable label for the service type.
     */
    public function label(): string
    {
        return match ($this) {
            self::RawatJalan => 'Rawat Jalan',
            self::RawatInap => 'Rawat Inap',
        };
    }

    /**
     * Daily queue number prefix letter (A for Outpatient, B for Inpatient).
     */
    public function queuePrefix(): string
    {
        return match ($this) {
            self::RawatJalan => 'A',
            self::RawatInap => 'B',
        };
    }

    /**
     * Destination clinical station.
     */
    public function defaultDestination(): string
    {
        return match ($this) {
            self::RawatJalan => 'PEMERIKSAAN',
            self::RawatInap => 'RAWAT_INAP',
        };
    }

    /**
     * Initial registration workflow status.
     */
    public function initialStatus(): string
    {
        return match ($this) {
            self::RawatJalan => 'MENUNGGU_PEMERIKSAAN',
            self::RawatInap => 'MENUNGGU_RAWAT_INAP',
        };
    }
}
