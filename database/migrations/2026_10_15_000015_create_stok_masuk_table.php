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
        Schema::create('stok_masuk', function (Blueprint $table): void {
            $table->id('id_stok_masuk');
            $table->unsignedBigInteger('id_obat');
            $table->dateTime('tanggal_masuk');
            $table->integer('jumlah');
            $table->string('no_batch', 50)->nullable();
            $table->date('tanggal_expired')->nullable();
            $table->string('supplier', 100)->nullable();
            $table->text('keterangan')->nullable();
            $table->unsignedBigInteger('petugas');
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index('id_obat', 'idx_stokmasuk_obat');

            $table->foreign('id_obat', 'fk_stokmasuk_obat')->references('id_obat')->on('master_obat');
            $table->foreign('petugas', 'fk_stokmasuk_petugas')->references('id_user')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stok_masuk');
    }
};
