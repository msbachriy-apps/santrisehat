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
        Schema::table('pengaturan', function (Blueprint $table): void {
            if (! Schema::hasColumn('pengaturan', 'nama_instansi')) {
                $table->string('nama_instansi', 200)->nullable()->after('id_pengaturan');
            }
            if (! Schema::hasColumn('pengaturan', 'kelurahan')) {
                $table->string('kelurahan', 100)->nullable()->after('alamat');
            }
            if (! Schema::hasColumn('pengaturan', 'kecamatan')) {
                $table->string('kecamatan', 100)->nullable()->after('kelurahan');
            }
            if (! Schema::hasColumn('pengaturan', 'kabupaten')) {
                $table->string('kabupaten', 100)->nullable()->after('kecamatan');
            }
            if (! Schema::hasColumn('pengaturan', 'provinsi')) {
                $table->string('provinsi', 100)->nullable()->after('kabupaten');
            }
            if (! Schema::hasColumn('pengaturan', 'biaya_rawat_inap')) {
                $table->decimal('biaya_rawat_inap', 12, 2)->default(0.00)->after('biaya_surat');
            }
            if (! Schema::hasColumn('pengaturan', 'tampilkan_logo_kop')) {
                $table->boolean('tampilkan_logo_kop')->default(true)->after('logo');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengaturan', function (Blueprint $table): void {
            $columnsToDrop = [];
            foreach (['nama_instansi', 'kelurahan', 'kecamatan', 'kabupaten', 'provinsi', 'biaya_rawat_inap', 'tampilkan_logo_kop'] as $column) {
                if (Schema::hasColumn('pengaturan', $column)) {
                    $columnsToDrop[] = $column;
                }
            }

            if (! empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
