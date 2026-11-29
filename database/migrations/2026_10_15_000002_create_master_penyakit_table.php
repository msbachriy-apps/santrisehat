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
        Schema::create('master_penyakit', function (Blueprint $table): void {
            $table->id('id_penyakit');
            $table->string('kode_icd', 20)->nullable();
            $table->string('nama_penyakit', 150);
            $table->string('kategori', 100)->nullable();
            $table->text('keterangan')->nullable();
            $table->enum('status', ['AKTIF', 'NONAKTIF'])->default('AKTIF');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('nama_penyakit', 'idx_penyakit_nama');
            $table->foreign('created_by', 'fk_penyakit_created')->references('id_user')->on('users')->nullOnDelete();
            $table->foreign('updated_by', 'fk_penyakit_updated')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_penyakit');
    }
};
