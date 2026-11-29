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
        Schema::create('santri', function (Blueprint $table): void {
            $table->string('id_santri', 30)->primary();
            $table->string('no_induk', 30)->nullable()->unique();
            $table->string('no_rm', 30)->nullable()->unique();
            $table->string('nama', 150);
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->text('alamat')->nullable();
            $table->string('provinsi', 100)->nullable();
            $table->string('kabupaten', 100)->nullable();
            $table->string('kecamatan', 100)->nullable();
            $table->string('kelurahan', 100)->nullable();
            $table->string('asrama', 100)->nullable();
            $table->string('kamar', 50)->nullable();
            $table->string('sekolah', 100)->nullable();
            $table->string('kelas', 50)->nullable();
            $table->string('nama_ayah', 150)->nullable();
            $table->string('nama_ibu', 150)->nullable();
            $table->string('no_hp_wali', 20)->nullable();
            $table->string('golongan_darah', 10)->nullable()->default('');
            $table->text('alergi')->nullable();
            $table->text('riwayat_penyakit')->nullable();
            $table->enum('status', ['AKTIF', 'ALUMNI', 'KELUAR'])->default('AKTIF');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('nama', 'idx_santri_nama');
            $table->index('no_rm', 'idx_santri_no_rm');
            $table->foreign('created_by', 'fk_santri_created')->references('id_user')->on('users')->nullOnDelete();
            $table->foreign('updated_by', 'fk_santri_updated')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('santri');
    }
};
