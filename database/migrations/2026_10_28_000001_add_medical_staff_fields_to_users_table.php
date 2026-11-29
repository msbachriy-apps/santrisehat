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
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'sip')) {
                $table->string('sip', 100)->nullable()->after('role')->comment('Nomor SIP / STR Dokter atau Perawat');
            }
            if (! Schema::hasColumn('users', 'spesialisasi')) {
                $table->string('spesialisasi', 100)->nullable()->after('sip')->comment('Spesialisasi atau Bidang Keahlian Medis');
            }
            if (! Schema::hasColumn('users', 'no_hp')) {
                $table->string('no_hp', 25)->nullable()->after('spesialisasi')->comment('Nomor Telepon / WhatsApp');
            }
            if (! Schema::hasColumn('users', 'jenis_kelamin')) {
                $table->enum('jenis_kelamin', ['L', 'P'])->nullable()->after('no_hp')->comment('Jenis Kelamin Tenaga Medis');
            }
            if (! Schema::hasColumn('users', 'alamat')) {
                $table->text('alamat')->nullable()->after('jenis_kelamin')->comment('Alamat Tempat Tinggal');
            }
            if (! Schema::hasColumn('users', 'tanda_tangan')) {
                $table->string('tanda_tangan', 255)->nullable()->after('alamat')->comment('Path file foto / paraf tanda tangan digital');
            }
            if (! Schema::hasColumn('users', 'jadwal_praktik')) {
                $table->string('jadwal_praktik', 255)->nullable()->after('tanda_tangan')->comment('Jadwal Pelayanan / Praktik Jaga');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $cols = ['jadwal_praktik', 'tanda_tangan', 'alamat', 'jenis_kelamin', 'no_hp', 'spesialisasi', 'sip'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
