<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_keuangan', function (Blueprint $table): void {
            $table->id('id_transaksi');
            $table->string('kode_transaksi', 32)->unique();
            $table->enum('jenis', ['MASUK', 'KELUAR'])->index();
            $table->enum('sumber', ['OTOMATIS', 'MANUAL'])->default('MANUAL')->index();
            $table->string('kategori', 64)->index();
            $table->string('nama_transaksi', 255);
            $table->decimal('nominal', 15, 2);
            $table->date('tanggal_transaksi')->index();
            $table->string('metode_pembayaran', 32)->default('TUNAI');
            $table->unsignedBigInteger('id_pembayaran')->nullable()->index();
            $table->string('penerima_penyetor', 150)->nullable();
            $table->text('keterangan')->nullable();
            $table->string('bukti_transaksi', 255)->nullable();
            $table->unsignedBigInteger('id_user')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_pembayaran')
                ->references('id_pembayaran')
                ->on('pembayaran')
                ->nullOnDelete();

            $table->foreign('id_user')
                ->references('id_user')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_keuangan');
    }
};
