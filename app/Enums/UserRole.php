<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'ADMIN';
    case AdminMaster = 'ADMIN_MASTER';
    case Dokter = 'DOKTER';
    case Perawat = 'PERAWAT';
    case Fo = 'FO';
    case Apoteker = 'APOTEKER';
    case Pengurus = 'PENGURUS';
    case Kasir = 'KASIR';
    case Pendaftaran = 'PENDAFTARAN';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'ADMINISTRATOR (Super Admin - Akses Penuh)',
            self::AdminMaster => 'ADMIN MASTER (Santri, Penyakit, Tindakan & Laporan)',
            self::Dokter => 'DOKTER (Poli Medis)',
            self::Perawat => 'PERAWAT (Poli & Rawat Inap)',
            self::Fo => 'FRONT OFFICE (Pendaftaran Pasien)',
            self::Pendaftaran => 'LOKET PENDAFTARAN (Registrasi Pasien)',
            self::Kasir => 'KASIR (Pembayaran & Keuangan)',
            self::Apoteker => 'APOTEKER (Farmasi & Stok Obat)',
            self::Pengurus => 'PENGURUS (Laporan & Arsip Rekam Medis)',
        };
    }
}
