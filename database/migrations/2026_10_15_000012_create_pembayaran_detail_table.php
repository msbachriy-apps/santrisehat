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
        Schema::create('pembayaran_detail', function (Blueprint $table): void {
            $table->id('id_detail');
            $table->unsignedBigInteger('id_pembayaran');
            $table->unsignedBigInteger('id_tindakan')->nullable();
            $table->string('nama_biaya', 100);
            $table->integer('qty')->default(1);
            $table->decimal('harga', 12, 2);
            $table->decimal('subtotal', 12, 2);
            $table->text('keterangan')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index('id_pembayaran', 'idx_detail_pembayaran');

            $table->foreign('id_pembayaran', 'fk_detail_pembayaran')->references('id_pembayaran')->on('pembayaran')->cascadeOnDelete();
            $table->foreign('id_tindakan', 'fk_detail_tindakan')->references('id_tindakan')->on('master_tindakan')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembayaran_detail');
    }
};
