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
        Schema::create('master_tindakan', function (Blueprint $table): void {
            $table->id('id_tindakan');
            $table->string('kode_tindakan', 50)->nullable()->unique();
            $table->string('nama_tindakan', 150);
            $table->string('kategori', 100)->nullable();
            $table->decimal('harga', 12, 2)->default(0.00);
            $table->string('satuan', 50)->nullable();
            $table->string('jenis_input', 30)->default('normal');
            $table->text('keterangan')->nullable();
            $table->enum('status', ['AKTIF', 'NONAKTIF'])->default('AKTIF');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('nama_tindakan', 'idx_tindakan_nama');
            $table->foreign('created_by', 'fk_tindakan_created')->references('id_user')->on('users')->nullOnDelete();
            $table->foreign('updated_by', 'fk_tindakan_updated')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_tindakan');
    }
};
