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
        Schema::table('master_obat', function (Blueprint $table): void {
            if (! Schema::hasColumn('master_obat', 'kode_obat')) {
                $table->string('kode_obat', 50)->nullable()->unique()->after('id_obat');
            }
            if (! Schema::hasColumn('master_obat', 'kategori')) {
                $table->string('kategori', 100)->nullable()->after('nama_obat');
            }
            if (! Schema::hasColumn('master_obat', 'harga_beli')) {
                $table->decimal('harga_beli', 12, 2)->default(0.00)->after('satuan');
            }
            if (! Schema::hasColumn('master_obat', 'harga_jual')) {
                $table->decimal('harga_jual', 12, 2)->default(0.00)->after('harga_beli');
            }
        });

        Schema::table('master_penyakit', function (Blueprint $table): void {
            if (! Schema::hasColumn('master_penyakit', 'kategori')) {
                $table->string('kategori', 100)->nullable()->after('nama_penyakit');
            }
        });

        Schema::table('master_tindakan', function (Blueprint $table): void {
            if (! Schema::hasColumn('master_tindakan', 'kode_tindakan')) {
                $table->string('kode_tindakan', 50)->nullable()->unique()->after('id_tindakan');
            }
            if (! Schema::hasColumn('master_tindakan', 'kategori')) {
                $table->string('kategori', 100)->nullable()->after('nama_tindakan');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('master_obat', function (Blueprint $table): void {
            $table->dropColumn(['kode_obat', 'kategori', 'harga_beli', 'harga_jual']);
        });

        Schema::table('master_penyakit', function (Blueprint $table): void {
            $table->dropColumn(['kategori']);
        });

        Schema::table('master_tindakan', function (Blueprint $table): void {
            $table->dropColumn(['kode_tindakan', 'kategori']);
        });
    }
};
