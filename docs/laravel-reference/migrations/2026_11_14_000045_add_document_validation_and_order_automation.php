<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared('DROP FUNCTION IF EXISTS fn_validasi_nomor_identitas');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_validasi_kode_dokumen');
        DB::unprepared(<<<'SQL'
            CREATE FUNCTION fn_validasi_nomor_identitas(p_nomor VARCHAR(30)) RETURNS TINYINT DETERMINISTIC
            RETURN IF(p_nomor REGEXP '^[0-9]{16}$', 1, 0)
        SQL);
        DB::unprepared(<<<'SQL'
            CREATE FUNCTION fn_validasi_kode_dokumen(p_kode VARCHAR(80)) RETURNS TINYINT DETERMINISTIC
            RETURN IF(UPPER(p_kode) REGEXP '^[A-Z0-9][A-Z0-9/_-]{2,79}$', 1, 0)
        SQL);

        DB::unprepared('DROP TRIGGER IF EXISTS trg_pesanan_bi_auto_number');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_pesanan_item_ai_total');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_pesanan_item_au_total');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_pesanan_item_ad_total');
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_pesanan_bi_auto_number BEFORE INSERT ON pesanan FOR EACH ROW
            BEGIN
                IF NEW.nomor IS NULL OR TRIM(NEW.nomor) = '' THEN
                    SET NEW.nomor = CONCAT('ORD-', DATE_FORMAT(NOW(), '%y%m%d'), '-', UPPER(SUBSTRING(REPLACE(UUID(), '-', ''), 1, 5)));
                END IF;
            END
        SQL);
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_pesanan_item_ai_total AFTER INSERT ON pesanan_item FOR EACH ROW
            BEGIN
                UPDATE pesanan p
                   SET p.subtotal = (SELECT COALESCE(SUM(i.subtotal), 0) FROM pesanan_item i WHERE i.pesanan_id = NEW.pesanan_id),
                       p.total = GREATEST(0, (SELECT COALESCE(SUM(i.subtotal), 0) FROM pesanan_item i WHERE i.pesanan_id = NEW.pesanan_id) - p.diskon + COALESCE(p.ongkir, 0)),
                       p.updated_at = NOW()
                 WHERE p.id = NEW.pesanan_id;
            END
        SQL);
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_pesanan_item_au_total AFTER UPDATE ON pesanan_item FOR EACH ROW
            BEGIN
                UPDATE pesanan p
                   SET p.subtotal = (SELECT COALESCE(SUM(i.subtotal), 0) FROM pesanan_item i WHERE i.pesanan_id = OLD.pesanan_id),
                       p.total = GREATEST(0, (SELECT COALESCE(SUM(i.subtotal), 0) FROM pesanan_item i WHERE i.pesanan_id = OLD.pesanan_id) - p.diskon + COALESCE(p.ongkir, 0)),
                       p.updated_at = NOW()
                 WHERE p.id = OLD.pesanan_id;
                IF NEW.pesanan_id <> OLD.pesanan_id THEN
                    UPDATE pesanan p
                       SET p.subtotal = (SELECT COALESCE(SUM(i.subtotal), 0) FROM pesanan_item i WHERE i.pesanan_id = NEW.pesanan_id),
                           p.total = GREATEST(0, (SELECT COALESCE(SUM(i.subtotal), 0) FROM pesanan_item i WHERE i.pesanan_id = NEW.pesanan_id) - p.diskon + COALESCE(p.ongkir, 0)),
                           p.updated_at = NOW()
                     WHERE p.id = NEW.pesanan_id;
                END IF;
            END
        SQL);
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_pesanan_item_ad_total AFTER DELETE ON pesanan_item FOR EACH ROW
            BEGIN
                UPDATE pesanan p
                   SET p.subtotal = (SELECT COALESCE(SUM(i.subtotal), 0) FROM pesanan_item i WHERE i.pesanan_id = OLD.pesanan_id),
                       p.total = GREATEST(0, (SELECT COALESCE(SUM(i.subtotal), 0) FROM pesanan_item i WHERE i.pesanan_id = OLD.pesanan_id) - p.diskon + COALESCE(p.ongkir, 0)),
                       p.updated_at = NOW()
                 WHERE p.id = OLD.pesanan_id;
            END
        SQL);
    }

    public function down(): void
    {
        foreach (['trg_pesanan_bi_auto_number','trg_pesanan_item_ai_total','trg_pesanan_item_au_total','trg_pesanan_item_ad_total'] as $trigger) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
        }
        DB::unprepared('DROP FUNCTION IF EXISTS fn_validasi_nomor_identitas');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_validasi_kode_dokumen');
    }
};
