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
        Schema::create('pendaftaran', function (Blueprint $table): void {
            $table->id('id_pendaftaran');
            $table->string('no_pendaftaran', 30)->unique();
            $table->string('id_santri', 30);
            $table->enum('tujuan', ['PEMERIKSAAN', 'RAWAT_INAP'])->default('PEMERIKSAAN');
            $table->string('nomor_antrean', 30)->nullable();
            $table->date('tanggal_daftar');
            $table->time('jam_daftar');
            $table->string('jenis_pelayanan', 50)->default('RAWAT_JALAN');
            $table->text('keluhan_awal')->nullable();
            $table->string('status', 50)->default('MENUNGGU_PEMERIKSAAN');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('tanggal_daftar', 'idx_pendaftaran_tanggal');
            $table->index('status', 'idx_pendaftaran_status');
            $table->index('nomor_antrean', 'idx_pendaftaran_antrean');

            $table->foreign('id_santri', 'fk_pendaftaran_santri')->references('id_santri')->on('santri');
            $table->foreign('created_by', 'fk_pendaftaran_created')->references('id_user')->on('users')->nullOnDelete();
            $table->foreign('updated_by', 'fk_pendaftaran_updated')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pendaftaran');
    }
};
