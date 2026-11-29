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
        Schema::create('apotek_detail', function (Blueprint $table): void {
            $table->id('id_detail');
            $table->unsignedBigInteger('id_apotek');
            $table->unsignedBigInteger('id_obat');
            $table->integer('qty')->default(1);
            $table->string('aturan_pakai', 100)->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index('id_apotek', 'idx_apotekdetail_apotek');
            $table->index('id_obat', 'idx_apotekdetail_obat');

            $table->foreign('id_apotek', 'fk_apotekdetail_apotek')->references('id_apotek')->on('apotek')->cascadeOnDelete();
            $table->foreign('id_obat', 'fk_apotekdetail_obat')->references('id_obat')->on('master_obat');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('apotek_detail');
    }
};
