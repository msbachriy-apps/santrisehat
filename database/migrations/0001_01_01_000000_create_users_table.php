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
        Schema::create('users', function (Blueprint $table): void {
            $table->id('id_user');
            $table->string('nama_lengkap', 150);
            $table->string('username', 50)->unique();
            $table->string('password', 255);
            $table->enum('role', [
                'ADMIN',
                'ADMIN_MASTER',
                'DOKTER',
                'PERAWAT',
                'FO',
                'APOTEKER',
                'PENGURUS',
                'KASIR',
                'PENDAFTARAN',
            ])->default('FO');
            $table->enum('status', ['AKTIF', 'NONAKTIF'])->default('AKTIF');
            $table->dateTime('last_login')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();

            $table->index('username', 'idx_users_username');
            $table->index('role', 'idx_users_role');
            $table->foreign('created_by', 'fk_users_created_by')->references('id_user')->on('users')->nullOnDelete();
            $table->foreign('updated_by', 'fk_users_updated_by')->references('id_user')->on('users')->nullOnDelete();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
