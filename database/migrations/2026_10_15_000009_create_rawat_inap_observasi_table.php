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
        Schema::create('rawat_inap_observasi', function (Blueprint $table): void {
            $table->id('id_observasi');
            $table->unsignedBigInteger('id_rawat_inap');
            $table->dateTime('tanggal_observasi');
            $table->string('tekanan_darah', 20)->nullable();
            $table->integer('nadi')->nullable();
            $table->integer('respirasi')->nullable();
            $table->decimal('suhu', 4, 1)->nullable();
            $table->text('kondisi_pasien')->nullable();
            $table->text('tindakan')->nullable();
            $table->unsignedBigInteger('id_tindakan')->nullable();
            $table->string('tindakan_lain', 255)->nullable();
            $table->integer('jumlah_tindakan')->default(1);
            $table->decimal('subtotal_tindakan', 12, 2)->default(0.00);
            $table->text('catatan')->nullable();
            $table->text('catatan_resep')->nullable();
            $table->unsignedBigInteger('diperiksa_oleh');
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index('id_rawat_inap', 'idx_observasi_rawatinap');
            $table->index('tanggal_observasi', 'idx_observasi_tanggal');

            $table->foreign('id_rawat_inap', 'fk_observasi_rawatinap')->references('id_rawat_inap')->on('rawat_inap')->cascadeOnDelete();
            $table->foreign('id_tindakan', 'fk_observasi_tindakan')->references('id_tindakan')->on('master_tindakan')->nullOnDelete();
            $table->foreign('diperiksa_oleh', 'fk_observasi_petugas')->references('id_user')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rawat_inap_observasi');
    }
};
