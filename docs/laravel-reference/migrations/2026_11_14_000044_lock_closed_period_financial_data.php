<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $triggers = [
            <<<'SQL'
            CREATE TRIGGER trg_period_lock_pesanan_bi BEFORE INSERT ON pesanan FOR EACH ROW
            BEGIN
                IF NEW.tanggal_resi IS NOT NULL AND EXISTS (
                    SELECT 1 FROM periode_laporan WHERE status='tertutup' AND NEW.tanggal_resi >= mulai AND NEW.tanggal_resi < DATE_ADD(selesai, INTERVAL 1 DAY)
                ) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Periode laporan sudah ditutup'; END IF;
            END
            SQL,
            <<<'SQL'
            CREATE TRIGGER trg_period_lock_pesanan_bu BEFORE UPDATE ON pesanan FOR EACH ROW
            BEGIN
                IF (NOT (OLD.subtotal <=> NEW.subtotal) OR NOT (OLD.diskon <=> NEW.diskon)
                    OR NOT (OLD.ongkir <=> NEW.ongkir) OR NOT (OLD.total <=> NEW.total)
                    OR NOT (OLD.voucher_id <=> NEW.voucher_id) OR NOT (OLD.tanggal_resi <=> NEW.tanggal_resi))
                   AND EXISTS (SELECT 1 FROM periode_laporan WHERE status='tertutup'
                       AND ((OLD.tanggal_resi IS NOT NULL AND OLD.tanggal_resi >= mulai AND OLD.tanggal_resi < DATE_ADD(selesai, INTERVAL 1 DAY))
                         OR (NEW.tanggal_resi IS NOT NULL AND NEW.tanggal_resi >= mulai AND NEW.tanggal_resi < DATE_ADD(selesai, INTERVAL 1 DAY))))
                THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Nilai transaksi pada periode laporan tertutup tidak dapat diubah'; END IF;
            END
            SQL,
            <<<'SQL'
            CREATE TRIGGER trg_period_lock_pesanan_bd BEFORE DELETE ON pesanan FOR EACH ROW
            BEGIN
                IF OLD.tanggal_resi IS NOT NULL AND EXISTS (
                    SELECT 1 FROM periode_laporan WHERE status='tertutup' AND OLD.tanggal_resi >= mulai AND OLD.tanggal_resi < DATE_ADD(selesai, INTERVAL 1 DAY)
                ) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Pesanan pada periode laporan tertutup tidak dapat dihapus'; END IF;
            END
            SQL,
            <<<'SQL'
            CREATE TRIGGER trg_period_lock_item_bi BEFORE INSERT ON pesanan_item FOR EACH ROW
            BEGIN
                IF EXISTS (SELECT 1 FROM pesanan p JOIN periode_laporan r ON r.status='tertutup'
                    AND p.tanggal_resi >= r.mulai AND p.tanggal_resi < DATE_ADD(r.selesai, INTERVAL 1 DAY)
                    WHERE p.id=NEW.pesanan_id)
                THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Rincian pesanan pada periode tertutup tidak dapat ditambah'; END IF;
            END
            SQL,
            <<<'SQL'
            CREATE TRIGGER trg_period_lock_item_bu BEFORE UPDATE ON pesanan_item FOR EACH ROW
            BEGIN
                IF EXISTS (SELECT 1 FROM pesanan p JOIN periode_laporan r ON r.status='tertutup'
                    AND p.tanggal_resi >= r.mulai AND p.tanggal_resi < DATE_ADD(r.selesai, INTERVAL 1 DAY)
                    WHERE p.id IN (OLD.pesanan_id, NEW.pesanan_id))
                THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Rincian pesanan pada periode tertutup tidak dapat diubah'; END IF;
            END
            SQL,
            <<<'SQL'
            CREATE TRIGGER trg_period_lock_item_bd BEFORE DELETE ON pesanan_item FOR EACH ROW
            BEGIN
                IF EXISTS (SELECT 1 FROM pesanan p JOIN periode_laporan r ON r.status='tertutup'
                    AND p.tanggal_resi >= r.mulai AND p.tanggal_resi < DATE_ADD(r.selesai, INTERVAL 1 DAY)
                    WHERE p.id=OLD.pesanan_id)
                THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Rincian pesanan pada periode tertutup tidak dapat dihapus'; END IF;
            END
            SQL,
        ];
        foreach ($triggers as $sql) DB::unprepared($sql);
    }

    public function down(): void
    {
        foreach (['trg_period_lock_pesanan_bi','trg_period_lock_pesanan_bu','trg_period_lock_pesanan_bd','trg_period_lock_item_bi','trg_period_lock_item_bu','trg_period_lock_item_bd'] as $trigger) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
        }
    }
};
