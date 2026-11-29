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
        Schema::create('pemeriksaan', function (Blueprint $table): void {
            $table->id('id_pemeriksaan');
            $table->string('no_pemeriksaan', 50)->nullable()->unique();
            $table->unsignedBigInteger('id_pendaftaran');
            $table->string('id_santri', 30);
            $table->unsignedBigInteger('id_penyakit')->nullable();
            $table->unsignedBigInteger('id_tindakan')->nullable();
            $table->string('tindakan_lain', 255)->nullable();
            $table->integer('jumlah_tindakan')->default(1);
            $table->decimal('subtotal_tindakan', 12, 2)->default(0.00);
            $table->unsignedBigInteger('id_petugas')->nullable();
            $table->text('keluhan')->nullable();
            $table->integer('qty_tindakan')->default(1);
            $table->text('keterangan_tindakan')->nullable();
            $table->text('keluhan_utama')->nullable();
            $table->string('tekanan_darah', 20)->nullable();
            $table->integer('nadi')->nullable();
            $table->integer('respirasi')->nullable();
            $table->decimal('suhu', 4, 1)->nullable();
            $table->text('diagnosa')->nullable();
            $table->text('diagnosa_lain')->nullable();
            $table->text('catatan')->nullable();
            $table->text('resep_obat')->nullable();
            $table->text('catatan_resep')->nullable();
            $table->string('status_obat', 50)->default('BELUM_DISERAHKAN');
            $table->string('keputusan_akhir', 50)->default('RAWAT_JALAN');
            $table->string('keputusan', 50)->nullable();
            $table->string('status', 50)->default('PROSES');
            $table->unsignedBigInteger('diperiksa_oleh');
            $table->dateTime('tanggal_pemeriksaan');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('tanggal_pemeriksaan', 'idx_pemeriksaan_tanggal');
            $table->index('keputusan', 'idx_pemeriksaan_keputusan');
            $table->index('status', 'idx_pemeriksaan_status');
            $table->index('id_tindakan', 'idx_pemeriksaan_tindakan');

            $table->foreign('id_pendaftaran', 'fk_periksa_pendaftaran')->references('id_pendaftaran')->on('pendaftaran');
            $table->foreign('id_santri', 'fk_periksa_santri')->references('id_santri')->on('santri');
            $table->foreign('id_penyakit', 'fk_periksa_penyakit')->references('id_penyakit')->on('master_penyakit')->nullOnDelete();
            $table->foreign('id_tindakan', 'fk_periksa_tindakan')->references('id_tindakan')->on('master_tindakan')->nullOnDelete();
            $table->foreign('diperiksa_oleh', 'fk_periksa_dokter')->references('id_user')->on('users');
            $table->foreign('created_by', 'fk_periksa_created')->references('id_user')->on('users');
            $table->foreign('updated_by', 'fk_periksa_updated')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pemeriksaan');
    }
};
