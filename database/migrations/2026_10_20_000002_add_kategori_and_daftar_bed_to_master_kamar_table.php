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
        if (Schema::hasTable('master_kamar')) {
            Schema::table('master_kamar', function (Blueprint $table): void {
                if (! Schema::hasColumn('master_kamar', 'kategori')) {
                    $table->string('kategori', 50)->default('Putra')->after('kapasitas_bed');
                }
                if (! Schema::hasColumn('master_kamar', 'daftar_bed')) {
                    $table->text('daftar_bed')->nullable()->after('kapasitas_bed');
                }
            });

            if (DB::getDriverName() === 'mysql') {
                try {
                    DB::statement("ALTER TABLE master_kamar MODIFY COLUMN status VARCHAR(30) NOT NULL DEFAULT 'AKTIF'");
                } catch (\Throwable) {
                    // Ignore if already modified or restricted
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('master_kamar')) {
            Schema::table('master_kamar', function (Blueprint $table): void {
                if (Schema::hasColumn('master_kamar', 'daftar_bed')) {
                    $table->dropColumn('daftar_bed');
                }
                if (Schema::hasColumn('master_kamar', 'kategori')) {
                    $table->dropColumn('kategori');
                }
            });
        }
    }
};
