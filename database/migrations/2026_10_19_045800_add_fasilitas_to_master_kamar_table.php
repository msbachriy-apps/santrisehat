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
        if (Schema::hasTable('master_kamar') && ! Schema::hasColumn('master_kamar', 'fasilitas')) {
            Schema::table('master_kamar', function (Blueprint $table): void {
                $table->string('fasilitas', 500)->nullable()->after('kapasitas_bed');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('master_kamar') && Schema::hasColumn('master_kamar', 'fasilitas')) {
            Schema::table('master_kamar', function (Blueprint $table): void {
                $table->dropColumn('fasilitas');
            });
        }
    }
};
