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
        if (Schema::hasTable('surat')) {
            Schema::table('surat', function (Blueprint $table): void {
                if (! Schema::hasColumn('surat', 'approved_at')) {
                    $table->dateTime('approved_at')->nullable()->after('tanggal_disetujui');
                }
                if (! Schema::hasColumn('surat', 'signer_role')) {
                    $table->string('signer_role', 50)->nullable()->after('disetujui_oleh');
                }
                if (! Schema::hasColumn('surat', 'signer_name')) {
                    $table->string('signer_name', 150)->nullable()->after('signer_role');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('surat')) {
            Schema::table('surat', function (Blueprint $table): void {
                $columns = [];
                if (Schema::hasColumn('surat', 'approved_at')) {
                    $columns[] = 'approved_at';
                }
                if (Schema::hasColumn('surat', 'signer_role')) {
                    $columns[] = 'signer_role';
                }
                if (Schema::hasColumn('surat', 'signer_name')) {
                    $columns[] = 'signer_name';
                }
                if (! empty($columns)) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
