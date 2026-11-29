<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('stok_keluar') && ! Schema::hasColumn('stok_keluar', 'keterangan')) {
            Schema::table('stok_keluar', function (Blueprint $table): void {
                $table->string('keterangan', 255)->nullable()->after('jumlah');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('stok_keluar') && Schema::hasColumn('stok_keluar', 'keterangan')) {
            Schema::table('stok_keluar', function (Blueprint $table): void {
                $table->dropColumn('keterangan');
            });
        }
    }
};
