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
        if (! Schema::hasColumn('santri', 'tipe_pasien')) {
            Schema::table('santri', function (Blueprint $table): void {
                $table->string('tipe_pasien', 20)->default('SANTRI')->after('status');
                $table->index('tipe_pasien', 'idx_santri_tipe_pasien');
            });

            DB::table('santri')
                ->where(function ($q): void {
                    $q->whereNull('no_induk')
                        ->orWhereRaw("TRIM(no_induk) = ''");
                })
                ->whereRaw("UPPER(TRIM(COALESCE(asrama, ''))) IN ('UMUM', 'ASATIDZ', 'GURU', 'PENGURUS', 'KARYAWAN', 'TAMU', 'ASATIDZ / UMUM', 'ASATIDZ/UMUM')")
                ->update(['tipe_pasien' => 'UMUM']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('santri', 'tipe_pasien')) {
            Schema::table('santri', function (Blueprint $table): void {
                $table->dropIndex('idx_santri_tipe_pasien');
                $table->dropColumn('tipe_pasien');
            });
        }
    }
};
