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
        Schema::table('santri', function (Blueprint $table): void {
            $table->index('status', 'idx_santri_status');
            $table->index('asrama', 'idx_santri_asrama');
            $table->index('jenis_kelamin', 'idx_santri_jenis_kelamin');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('santri', function (Blueprint $table): void {
            $table->dropIndex('idx_santri_status');
            $table->dropIndex('idx_santri_asrama');
            $table->dropIndex('idx_santri_jenis_kelamin');
        });
    }
};
