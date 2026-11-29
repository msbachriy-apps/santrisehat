<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
            DB::statement("ALTER TABLE apotek MODIFY COLUMN status ENUM('MENUNGGU', 'SELESAI', 'BATAL') NOT NULL DEFAULT 'MENUNGGU'");
        } else {
            Schema::table('apotek', function (Blueprint $table): void {
                $table->string('status', 30)->default('MENUNGGU')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE apotek MODIFY COLUMN status ENUM('MENUNGGU', 'SELESAI') NOT NULL DEFAULT 'MENUNGGU'");
        }
    }
};
