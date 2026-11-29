<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('ADMIN', 'ADMIN_MASTER', 'DOKTER', 'PERAWAT', 'FO', 'APOTEKER', 'PENGURUS', 'KASIR', 'PENDAFTARAN') NOT NULL DEFAULT 'FO'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('ADMIN', 'ADMIN_MASTER', 'DOKTER', 'PERAWAT', 'FO', 'APOTEKER', 'PENGURUS') NOT NULL DEFAULT 'FO'");
        }
    }
};
