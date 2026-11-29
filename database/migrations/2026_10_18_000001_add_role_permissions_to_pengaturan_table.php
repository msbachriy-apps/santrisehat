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
            if (! Schema::hasColumn('pengaturan', 'role_permissions')) {
                $table->json('role_permissions')->nullable()->after('favicon');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengaturan', function (Blueprint $table): void {
            if (Schema::hasColumn('pengaturan', 'role_permissions')) {
                $table->dropColumn('role_permissions');
            }
        });
    }
};
