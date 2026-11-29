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
        Schema::create('master_obat', function (Blueprint $table): void {
            $table->id('id_obat');
            $table->string('kode_obat', 50)->nullable()->unique();
            $table->string('nama_obat', 150);
            $table->string('kategori', 100)->nullable();
            $table->string('satuan', 30);
            $table->decimal('harga_beli', 12, 2)->default(0.00);
            $table->decimal('harga_jual', 12, 2)->default(0.00);
            $table->integer('stok')->default(0);
            $table->integer('stok_minimum')->default(0);
            $table->string('lokasi_rak', 100)->nullable();
            $table->text('keterangan')->nullable();
            $table->enum('status', ['AKTIF', 'NONAKTIF'])->default('AKTIF');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('nama_obat', 'idx_obat_nama');
            $table->foreign('created_by', 'fk_obat_created')->references('id_user')->on('users')->nullOnDelete();
            $table->foreign('updated_by', 'fk_obat_updated')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_obat');
    }
};
