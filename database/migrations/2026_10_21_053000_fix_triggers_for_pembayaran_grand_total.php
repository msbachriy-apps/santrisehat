<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_total_insert');
            DB::unprepared('
                CREATE TRIGGER trg_total_insert
                AFTER INSERT ON pembayaran_detail
                FOR EACH ROW
                BEGIN
                    UPDATE pembayaran
                    SET grand_total = GREATEST(0, (
                        SELECT COALESCE(SUM(subtotal), 0)
                        FROM pembayaran_detail
                        WHERE id_pembayaran = NEW.id_pembayaran
                    ) - COALESCE(diskon, 0))
                    WHERE id_pembayaran = NEW.id_pembayaran;
                END
            ');

            DB::unprepared('DROP TRIGGER IF EXISTS trg_total_update');
            DB::unprepared('
                CREATE TRIGGER trg_total_update
                AFTER UPDATE ON pembayaran_detail
                FOR EACH ROW
                BEGIN
                    UPDATE pembayaran
                    SET grand_total = GREATEST(0, (
                        SELECT COALESCE(SUM(subtotal), 0)
                        FROM pembayaran_detail
                        WHERE id_pembayaran = NEW.id_pembayaran
                    ) - COALESCE(diskon, 0))
                    WHERE id_pembayaran = NEW.id_pembayaran;
                END
            ');

            DB::unprepared('DROP TRIGGER IF EXISTS trg_total_delete');
            DB::unprepared('
                CREATE TRIGGER trg_total_delete
                AFTER DELETE ON pembayaran_detail
                FOR EACH ROW
                BEGIN
                    UPDATE pembayaran
                    SET grand_total = GREATEST(0, (
                        SELECT COALESCE(SUM(subtotal), 0)
                        FROM pembayaran_detail
                        WHERE id_pembayaran = OLD.id_pembayaran
                    ) - COALESCE(diskon, 0))
                    WHERE id_pembayaran = OLD.id_pembayaran;
                END
            ');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_total_insert');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_total_update');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_total_delete');
        }
    }
};
