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
        // 1. View: v_rekam_medis
        DB::statement('DROP VIEW IF EXISTS v_rekam_medis');
        DB::statement('
            CREATE VIEW v_rekam_medis AS
            SELECT
                p.id_pemeriksaan,
                s.no_rm,
                s.nama,
                pd.tanggal_daftar,
                p.tanggal_pemeriksaan,
                mp.nama_penyakit,
                p.diagnosa,
                p.keterangan_tindakan,
                p.catatan_resep,
                p.keputusan
            FROM pemeriksaan p
            INNER JOIN santri s ON s.id_santri = p.id_santri
            INNER JOIN pendaftaran pd ON pd.id_pendaftaran = p.id_pendaftaran
            LEFT JOIN master_penyakit mp ON mp.id_penyakit = p.id_penyakit
        ');

        // 2. View: v_laporan_pembayaran
        DB::statement('DROP VIEW IF EXISTS v_laporan_pembayaran');
        DB::statement('
            CREATE VIEW v_laporan_pembayaran AS
            SELECT
                pb.id_pembayaran,
                pb.no_pembayaran,
                s.nama,
                pb.tanggal_bayar,
                pb.grand_total,
                pb.status,
                u.nama_lengkap AS kasir
            FROM pembayaran pb
            INNER JOIN pendaftaran pd ON pd.id_pendaftaran = pb.id_pendaftaran
            INNER JOIN santri s ON s.id_santri = pd.id_santri
            LEFT JOIN users u ON u.id_user = pb.kasir
        ');

        // 3. Triggers for pembayaran grand_total auto-calculation (MySQL only)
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
            DB::unprepared('DROP TRIGGER IF EXISTS trg_total_delete');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_total_update');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_total_insert');
        }
        DB::statement('DROP VIEW IF EXISTS v_laporan_pembayaran');
        DB::statement('DROP VIEW IF EXISTS v_rekam_medis');
    }
};
