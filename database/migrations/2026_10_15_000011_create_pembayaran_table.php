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
        Schema::create('pembayaran', function (Blueprint $table): void {
            $table->id('id_pembayaran');
            $table->string('no_pembayaran', 50)->nullable()->unique();
            $table->unsignedBigInteger('id_pendaftaran');
            $table->unsignedBigInteger('id_pemeriksaan')->nullable();
            $table->unsignedBigInteger('id_rawat_inap')->nullable();
            $table->unsignedBigInteger('id_surat')->nullable();
            $table->decimal('biaya_pendaftaran', 12, 2)->default(0.00);
            $table->decimal('biaya_tindakan', 12, 2)->default(0.00);
            $table->decimal('biaya_rawat_inap', 12, 2)->default(0.00);
            $table->decimal('biaya_surat', 12, 2)->default(0.00);
            $table->decimal('biaya_lain', 12, 2)->default(0.00);
            $table->decimal('diskon', 12, 2)->default(0.00);
            $table->decimal('grand_total', 12, 2)->default(0.00);
            $table->decimal('total_bayar', 12, 2)->default(0.00);
            $table->enum('metode_pembayaran', ['TUNAI', 'TRANSFER', 'QRIS'])->default('TUNAI');
            $table->string('status', 50)->default('BELUM_LUNAS');
            $table->dateTime('tanggal_bayar')->nullable();
            $table->unsignedBigInteger('kasir')->nullable();
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status', 'idx_pembayaran_status');
            $table->index('tanggal_bayar', 'idx_pembayaran_tanggal');

            $table->foreign('id_pendaftaran', 'fk_bayar_pendaftaran')->references('id_pendaftaran')->on('pendaftaran');
            $table->foreign('id_pemeriksaan', 'fk_bayar_pemeriksaan')->references('id_pemeriksaan')->on('pemeriksaan')->nullOnDelete();
            $table->foreign('id_rawat_inap', 'fk_bayar_rawatinap')->references('id_rawat_inap')->on('rawat_inap')->nullOnDelete();
            $table->foreign('id_surat', 'fk_bayar_surat')->references('id_surat')->on('surat')->nullOnDelete();
            $table->foreign('kasir', 'fk_bayar_kasir')->references('id_user')->on('users')->nullOnDelete();
            $table->foreign('created_by', 'fk_bayar_created')->references('id_user')->on('users')->nullOnDelete();
            $table->foreign('updated_by', 'fk_bayar_updated')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
