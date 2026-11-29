<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['username' => 'admin'],
            [
                'nama_lengkap' => 'Administrator',
                'password' => Hash::make('admin123'),
                'role' => UserRole::Admin,
                'status' => UserStatus::Aktif,
            ]
        );

        User::firstOrCreate(
            ['username' => 'dokter'],
            [
                'nama_lengkap' => 'dr. Ahmad Fauzi, Sp.PD',
                'password' => Hash::make('password123'),
                'role' => UserRole::Dokter,
                'status' => UserStatus::Aktif,
            ]
        );

        User::firstOrCreate(
            ['username' => 'perawat'],
            [
                'nama_lengkap' => 'prwt. Junaidi Mokhtar, S.Kep., Ns',
                'password' => Hash::make('password123'),
                'role' => UserRole::Perawat,
                'status' => UserStatus::Aktif,
            ]
        );

        User::firstOrCreate(
            ['username' => 'apoteker'],
            [
                'nama_lengkap' => 'Apoteker Utama',
                'password' => Hash::make('password123'),
                'role' => UserRole::Apoteker,
                'status' => UserStatus::Aktif,
            ]
        );

        User::firstOrCreate(
            ['username' => 'fo'],
            [
                'nama_lengkap' => 'Petugas Front Office',
                'password' => Hash::make('password123'),
                'role' => UserRole::Fo,
                'status' => UserStatus::Aktif,
            ]
        );

        Pengaturan::firstOrCreate(
            ['id_pengaturan' => 1],
            [
                'nama_klinik' => 'POSKESTREN DARUL ULUM BANYUANYAR',
                'biaya_pendaftaran' => 3000.00,
                'biaya_surat' => 5000.00,
            ]
        );
    }
}
