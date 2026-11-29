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
        Schema::create('stok_keluar', function (Blueprint $table): void {
            $table->id('id_stok_keluar');
            $table->unsignedBigInteger('id_apotek_detail')->nullable();
            $table->unsignedBigInteger('id_obat');
            $table->dateTime('tanggal_keluar');
            $table->integer('jumlah');
            $table->string('keterangan', 255)->nullable();
            $table->unsignedBigInteger('petugas');
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index('id_obat', 'idx_stokkeluar_obat');

            $table->foreign('id_apotek_detail', 'fk_stokkeluar_detail')->references('id_detail')->on('apotek_detail')->nullOnDelete();
            $table->foreign('id_obat', 'fk_stokkeluar_obat')->references('id_obat')->on('master_obat');
            $table->foreign('petugas', 'fk_stokkeluar_petugas')->references('id_user')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stok_keluar');
    }
};
