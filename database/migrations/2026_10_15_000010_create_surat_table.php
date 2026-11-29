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
        Schema::create('surat', function (Blueprint $table): void {
            $table->id('id_surat');
            $table->string('no_surat', 50)->nullable()->unique();
            $table->enum('asal_data', ['PEMERIKSAAN', 'RAWAT_INAP', 'MANUAL']);
            $table->unsignedBigInteger('id_pemeriksaan')->nullable();
            $table->unsignedBigInteger('id_rawat_inap')->nullable();
            $table->string('id_santri', 30);
            $table->enum('jenis_surat', ['RUJUK', 'PULANG']);
            $table->string('tujuan_rujukan', 200)->nullable();
            $table->string('tujuan', 200)->nullable();
            $table->text('diagnosis')->nullable();
            $table->text('diagnosa')->nullable();
            $table->text('isi_surat')->nullable();
            $table->string('nama_penanggung_jawab', 150)->nullable();
            $table->string('no_wa', 30)->nullable();
            $table->text('keterangan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->integer('lama_hari')->default(1);
            $table->date('tanggal_disetujui')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->date('tanggal_cetak')->nullable();
            $table->unsignedBigInteger('disetujui_oleh')->nullable();
            $table->string('signer_role', 50)->nullable();
            $table->string('signer_name', 150)->nullable();
            $table->dateTime('tanggal_surat');
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->string('status', 50)->default('DRAFT');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('asal_data', 'idx_surat_asal');
            $table->index('jenis_surat', 'idx_surat_jenis');
            $table->index('tanggal_surat', 'idx_surat_tanggal');

            $table->foreign('id_pemeriksaan', 'fk_surat_pemeriksaan')->references('id_pemeriksaan')->on('pemeriksaan')->nullOnDelete();
            $table->foreign('id_rawat_inap', 'fk_surat_rawatinap')->references('id_rawat_inap')->on('rawat_inap')->nullOnDelete();
            $table->foreign('id_santri', 'fk_surat_santri')->references('id_santri')->on('santri');
            $table->foreign('dibuat_oleh', 'fk_surat_petugas')->references('id_user')->on('users')->nullOnDelete();
            $table->foreign('created_by', 'fk_surat_created')->references('id_user')->on('users');
            $table->foreign('updated_by', 'fk_surat_updated')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surat');
    }
};
