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
        Schema::table('pengaturan', function (Blueprint $table): void {
            if (! Schema::hasColumn('pengaturan', 'dokter_pj')) {
                $table->string('dokter_pj', 150)->nullable()->after('pimpinan');
            }
            if (! Schema::hasColumn('pengaturan', 'sip_dokter')) {
                $table->string('sip_dokter', 100)->nullable()->after('dokter_pj');
            }
            if (! Schema::hasColumn('pengaturan', 'jam_layanan')) {
                $table->string('jam_layanan', 150)->nullable()->after('website');
            }
            if (! Schema::hasColumn('pengaturan', 'nomor_darurat')) {
                $table->string('nomor_darurat', 50)->nullable()->after('telepon');
            }
            if (! Schema::hasColumn('pengaturan', 'running_text_tv')) {
                $table->text('running_text_tv')->nullable()->after('role_permissions');
            }
            if (! Schema::hasColumn('pengaturan', 'video_url_tv')) {
                $table->string('video_url_tv', 255)->nullable()->after('running_text_tv');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengaturan', function (Blueprint $table): void {
            $cols = ['dokter_pj', 'sip_dokter', 'jam_layanan', 'nomor_darurat', 'running_text_tv', 'video_url_tv'];
            $drop = [];
            foreach ($cols as $col) {
                if (Schema::hasColumn('pengaturan', $col)) {
                    $drop[] = $col;
                }
            }
            if (! empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
