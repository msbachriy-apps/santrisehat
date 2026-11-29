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
        Schema::create('apotek', function (Blueprint $table): void {
            $table->id('id_apotek');
            $table->string('no_apotek', 30)->unique();
            $table->unsignedBigInteger('id_pembayaran');
            $table->unsignedBigInteger('id_pemeriksaan')->nullable();
            $table->unsignedBigInteger('id_rawat_inap')->nullable();
            $table->string('id_santri', 30);
            $table->dateTime('tanggal_penyerahan');
            $table->text('catatan_resep')->nullable();
            $table->text('catatan_apoteker')->nullable();
            $table->enum('status', ['MENUNGGU', 'SELESAI'])->default('MENUNGGU');
            $table->unsignedBigInteger('diserahkan_oleh');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status', 'idx_apotek_status');
            $table->index('tanggal_penyerahan', 'idx_apotek_tanggal');

            $table->foreign('id_pembayaran', 'fk_apotek_pembayaran')->references('id_pembayaran')->on('pembayaran');
            $table->foreign('id_pemeriksaan', 'fk_apotek_pemeriksaan')->references('id_pemeriksaan')->on('pemeriksaan')->nullOnDelete();
            $table->foreign('id_rawat_inap', 'fk_apotek_rawatinap')->references('id_rawat_inap')->on('rawat_inap')->nullOnDelete();
            $table->foreign('id_santri', 'fk_apotek_santri')->references('id_santri')->on('santri');
            $table->foreign('diserahkan_oleh', 'fk_apotek_user')->references('id_user')->on('users');
            $table->foreign('created_by', 'fk_apotek_created')->references('id_user')->on('users');
            $table->foreign('updated_by', 'fk_apotek_updated')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('apotek');
    }
};
