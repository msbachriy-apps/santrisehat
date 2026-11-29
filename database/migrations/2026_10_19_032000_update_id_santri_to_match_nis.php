<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Synchronize all id_santri primary keys and foreign keys to be equal to NIS (no_induk).
     */
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        } elseif ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF;');
        }

        try {
            $santris = DB::table('santri')
                ->whereNotNull('no_induk')
                ->where('no_induk', '!=', '')
                ->get(['id_santri', 'no_induk']);

            foreach ($santris as $s) {
                $oldId = (string) $s->id_santri;
                $newId = trim((string) $s->no_induk);

                if ($oldId !== '' && $newId !== '' && $oldId !== $newId) {
                    if (Schema::hasTable('pendaftaran')) {
                        DB::table('pendaftaran')->where('id_santri', $oldId)->update(['id_santri' => $newId]);
                    }
                    if (Schema::hasTable('pemeriksaan')) {
                        DB::table('pemeriksaan')->where('id_santri', $oldId)->update(['id_santri' => $newId]);
                    }
                    if (Schema::hasTable('rawat_inap')) {
                        DB::table('rawat_inap')->where('id_santri', $oldId)->update(['id_santri' => $newId]);
                    }
                    if (Schema::hasTable('surat')) {
                        DB::table('surat')->where('id_santri', $oldId)->update(['id_santri' => $newId]);
                    }
                    if (Schema::hasTable('apotek')) {
                        DB::table('apotek')->where('id_santri', $oldId)->update(['id_santri' => $newId]);
                    }

                    DB::table('santri')->where('id_santri', $oldId)->update(['id_santri' => $newId]);
                }
            }
        } finally {
            if ($driver === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            } elseif ($driver === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = ON;');
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op rollback as keeping id_santri = NIS is desired
    }
};
