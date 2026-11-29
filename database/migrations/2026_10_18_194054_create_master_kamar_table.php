<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('master_kamar', function (Blueprint $table): void {
            $table->id('id_kamar');
            $table->string('nama_kamar', 100)->unique();
            $table->integer('kapasitas_bed')->default(3);
            $table->string('status', 30)->default('AKTIF');
            $table->string('kategori', 50)->default('Putra');
            $table->text('daftar_bed')->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Seed default rooms if table is newly created
        $now = now();
        DB::table('master_kamar')->insert([
            [
                'nama_kamar' => 'Kamar Shofa',
                'kapasitas_bed' => 3,
                'status' => 'AKTIF',
                'keterangan' => 'Bangsal Perawatan Utama',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nama_kamar' => 'Kamar Marwah',
                'kapasitas_bed' => 3,
                'status' => 'AKTIF',
                'keterangan' => 'Bangsal Perawatan Standar',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nama_kamar' => 'Kamar Arafah',
                'kapasitas_bed' => 2,
                'status' => 'AKTIF',
                'keterangan' => 'Bangsal Isolasi / Observasi Khusus',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_kamar');
    }
};

