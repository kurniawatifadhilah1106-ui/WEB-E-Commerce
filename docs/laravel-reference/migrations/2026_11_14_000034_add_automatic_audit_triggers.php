<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        foreach (['trg_produk_ai','trg_produk_au','trg_pesanan_ai','trg_pesanan_au','trg_pengguna_ai','trg_pengguna_au','trg_voucher_au'] as $trigger) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
        }

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_produk_ai AFTER INSERT ON produk FOR EACH ROW
            BEGIN
                INSERT INTO audit_log (pengguna_id, aksi, entitas, entitas_id, data_lama, data_baru, terjadi_pada)
                VALUES (NULLIF(@pengguna_id, 0), 'trigger_insert', 'produk', NEW.id, NULL,
                    JSON_OBJECT('slug', NEW.slug, 'nama_id', NEW.nama_id, 'kategori', NEW.kategori,
                                'satuan', NEW.satuan, 'harga', NEW.harga, 'stok', NEW.stok, 'aktif', NEW.aktif), NOW());
            END
        SQL);
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_produk_au AFTER UPDATE ON produk FOR EACH ROW
            BEGIN
                IF NOT (OLD.slug <=> NEW.slug) OR NOT (OLD.nama_id <=> NEW.nama_id)
                   OR NOT (OLD.kategori <=> NEW.kategori) OR NOT (OLD.satuan <=> NEW.satuan)
                   OR NOT (OLD.harga <=> NEW.harga) OR NOT (OLD.harga_diskon <=> NEW.harga_diskon)
                   OR NOT (OLD.stok <=> NEW.stok) OR NOT (OLD.aktif <=> NEW.aktif) THEN
                    INSERT INTO audit_log (pengguna_id, aksi, entitas, entitas_id, data_lama, data_baru, terjadi_pada)
                    VALUES (NULLIF(@pengguna_id, 0), 'trigger_update', 'produk', NEW.id,
                        JSON_OBJECT('slug', OLD.slug, 'nama_id', OLD.nama_id, 'kategori', OLD.kategori,
                                    'satuan', OLD.satuan, 'harga', OLD.harga, 'harga_diskon', OLD.harga_diskon,
                                    'stok', OLD.stok, 'aktif', OLD.aktif),
                        JSON_OBJECT('slug', NEW.slug, 'nama_id', NEW.nama_id, 'kategori', NEW.kategori,
                                    'satuan', NEW.satuan, 'harga', NEW.harga, 'harga_diskon', NEW.harga_diskon,
                                    'stok', NEW.stok, 'aktif', NEW.aktif), NOW());
                END IF;
            END
        SQL);
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_pesanan_ai AFTER INSERT ON pesanan FOR EACH ROW
            BEGIN
                INSERT INTO audit_log (pengguna_id, aksi, entitas, entitas_id, data_lama, data_baru, terjadi_pada)
                VALUES (NULLIF(@pengguna_id, 0), 'trigger_insert', 'pesanan', NEW.id, NULL,
                    JSON_OBJECT('nomor', NEW.nomor, 'status', NEW.status, 'subtotal', NEW.subtotal,
                                'diskon', NEW.diskon, 'ongkir', NEW.ongkir, 'total', NEW.total, 'kurir', NEW.kurir), NOW());
            END
        SQL);
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_pesanan_au AFTER UPDATE ON pesanan FOR EACH ROW
            BEGIN
                IF NOT (OLD.status <=> NEW.status) OR NOT (OLD.total <=> NEW.total)
                   OR NOT (OLD.ongkir <=> NEW.ongkir) OR NOT (OLD.resi <=> NEW.resi)
                   OR NOT (OLD.pengguna_id <=> NEW.pengguna_id) THEN
                    INSERT INTO audit_log (pengguna_id, aksi, entitas, entitas_id, data_lama, data_baru, terjadi_pada)
                    VALUES (NULLIF(@pengguna_id, 0), 'trigger_update', 'pesanan', NEW.id,
                        JSON_OBJECT('status', OLD.status, 'total', OLD.total, 'ongkir', OLD.ongkir,
                                    'resi', OLD.resi, 'pengguna_id', OLD.pengguna_id),
                        JSON_OBJECT('status', NEW.status, 'total', NEW.total, 'ongkir', NEW.ongkir,
                                    'resi', NEW.resi, 'pengguna_id', NEW.pengguna_id), NOW());
                END IF;
            END
        SQL);
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_pengguna_ai AFTER INSERT ON pengguna FOR EACH ROW
            BEGIN
                INSERT INTO audit_log (pengguna_id, aksi, entitas, entitas_id, data_lama, data_baru, terjadi_pada)
                VALUES (NULLIF(@pengguna_id, 0), 'trigger_insert', 'pengguna', NEW.id, NULL,
                    JSON_OBJECT('email_hash', SHA2(LOWER(NEW.email), 256), 'peran', NEW.peran, 'aktif', NEW.aktif), NOW());
            END
        SQL);
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_pengguna_au AFTER UPDATE ON pengguna FOR EACH ROW
            BEGIN
                IF NOT (OLD.email <=> NEW.email) OR NOT (OLD.peran <=> NEW.peran)
                   OR NOT (OLD.aktif <=> NEW.aktif) OR NOT (OLD.totp_aktif <=> NEW.totp_aktif)
                   OR NOT (OLD.wajib_ganti_password <=> NEW.wajib_ganti_password) THEN
                    INSERT INTO audit_log (pengguna_id, aksi, entitas, entitas_id, data_lama, data_baru, terjadi_pada)
                    VALUES (NULLIF(@pengguna_id, 0), 'trigger_update', 'pengguna', NEW.id,
                        JSON_OBJECT('email_hash', SHA2(LOWER(OLD.email), 256), 'peran', OLD.peran, 'aktif', OLD.aktif,
                                    'totp_aktif', OLD.totp_aktif, 'wajib_ganti_password', OLD.wajib_ganti_password),
                        JSON_OBJECT('email_hash', SHA2(LOWER(NEW.email), 256), 'peran', NEW.peran, 'aktif', NEW.aktif,
                                    'totp_aktif', NEW.totp_aktif, 'wajib_ganti_password', NEW.wajib_ganti_password), NOW());
                END IF;
            END
        SQL);
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_voucher_au AFTER UPDATE ON voucher FOR EACH ROW
            BEGIN
                IF NOT (OLD.aktif <=> NEW.aktif) OR NOT (OLD.nilai <=> NEW.nilai)
                   OR NOT (OLD.kuota_total <=> NEW.kuota_total) OR NOT (OLD.kuota_terpakai <=> NEW.kuota_terpakai) THEN
                    INSERT INTO audit_log (pengguna_id, aksi, entitas, entitas_id, data_lama, data_baru, terjadi_pada)
                    VALUES (NULLIF(@pengguna_id, 0), 'trigger_update', 'voucher', NEW.id,
                        JSON_OBJECT('aktif', OLD.aktif, 'nilai', OLD.nilai, 'kuota_total', OLD.kuota_total, 'kuota_terpakai', OLD.kuota_terpakai),
                        JSON_OBJECT('aktif', NEW.aktif, 'nilai', NEW.nilai, 'kuota_total', NEW.kuota_total, 'kuota_terpakai', NEW.kuota_terpakai), NOW());
                END IF;
            END
        SQL);
    }

    public function down(): void
    {
        foreach (['trg_produk_ai','trg_produk_au','trg_pesanan_ai','trg_pesanan_au','trg_pengguna_ai','trg_pengguna_au','trg_voucher_au'] as $trigger) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
        }
    }
};
