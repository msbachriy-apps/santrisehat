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
        Schema::create('rawat_inap', function (Blueprint $table): void {
            $table->id('id_rawat_inap');
            $table->string('no_rawat_inap', 30)->unique();
            $table->unsignedBigInteger('id_pendaftaran');
            $table->unsignedBigInteger('id_pemeriksaan')->nullable();
            $table->string('id_santri', 30);
            $table->enum('asal', ['PENDAFTARAN', 'PEMERIKSAAN']);
            $table->dateTime('tanggal_masuk');
            $table->text('keluhan_masuk')->nullable();
            $table->text('diagnosa_awal')->nullable();
            $table->text('catatan_resep')->nullable();
            $table->unsignedBigInteger('id_tindakan')->nullable();
            $table->string('tindakan_lain', 255)->nullable();
            $table->integer('jumlah_tindakan')->default(1);
            $table->decimal('subtotal_tindakan', 12, 2)->default(0.00);
            $table->string('kamar', 50)->nullable();
            $table->string('tempat_tidur', 30)->nullable();
            $table->enum('status', ['DIRAWAT', 'SELESAI'])->default('DIRAWAT');
            $table->enum('hasil_akhir', ['SEMBUH', 'RUJUK', 'PULANG'])->nullable();
            $table->dateTime('tanggal_keluar')->nullable();
            $table->text('catatan_keluar')->nullable();
            $table->unsignedBigInteger('penanggung_jawab');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status', 'idx_rawatinap_status');
            $table->index('asal', 'idx_rawatinap_asal');
            $table->index('tanggal_masuk', 'idx_rawatinap_tanggal');
            $table->index('hasil_akhir', 'idx_rawatinap_hasil');

            $table->foreign('id_pendaftaran', 'fk_rawatinap_pendaftaran')->references('id_pendaftaran')->on('pendaftaran');
            $table->foreign('id_pemeriksaan', 'fk_rawatinap_pemeriksaan')->references('id_pemeriksaan')->on('pemeriksaan')->nullOnDelete();
            $table->foreign('id_santri', 'fk_rawatinap_santri')->references('id_santri')->on('santri');
            $table->foreign('id_tindakan', 'fk_rawatinap_tindakan')->references('id_tindakan')->on('master_tindakan')->nullOnDelete();
            $table->foreign('penanggung_jawab', 'fk_rawatinap_user')->references('id_user')->on('users');
            $table->foreign('created_by', 'fk_rawatinap_created')->references('id_user')->on('users');
            $table->foreign('updated_by', 'fk_rawatinap_updated')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rawat_inap');
    }
};
