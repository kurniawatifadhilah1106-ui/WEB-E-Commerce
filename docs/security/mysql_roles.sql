-- Jalankan sebagai root/admin MySQL SETELAH `php spark migrate`.
-- Ganti kedua password placeholder sebelum menjalankan skrip ini.
-- Catatan: REVOKE tingkat tabel tidak bisa mengecualikan hak yang diberikan di tingkat database
-- (ERROR 1147), jadi hak diberikan per tabel dan tabel audit sengaja dikecualikan.
CREATE USER IF NOT EXISTS 'toko_app'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD_APP_YANG_KUAT';
CREATE USER IF NOT EXISTS 'toko_report'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD_REPORT_YANG_KUAT';

CREATE USER IF NOT EXISTS 'toko_cs'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD_CS_YANG_KUAT';
CREATE USER IF NOT EXISTS 'toko_gudang'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD_GUDANG_YANG_KUAT';

GRANT SELECT ON toko_ci4.* TO 'toko_report'@'localhost';
-- Peran terbatas hanya membaca VIEW (kolom dan baris dibatasi), tidak pernah tabel dasar.
GRANT SELECT ON toko_ci4.vw_cs_pesanan TO 'toko_cs'@'localhost';
GRANT SELECT ON toko_ci4.vw_gudang_stok TO 'toko_gudang'@'localhost';
GRANT SELECT, EXECUTE ON toko_ci4.* TO 'toko_app'@'localhost';

USE toko_ci4;
DROP PROCEDURE IF EXISTS toko_beri_hak_app;
DELIMITER //
CREATE PROCEDURE toko_beri_hak_app()
BEGIN
  DECLARE selesai INT DEFAULT 0;
  DECLARE t VARCHAR(128);
  DECLARE c CURSOR FOR
    SELECT table_name FROM information_schema.tables
    WHERE table_schema='toko_ci4' AND table_type='BASE TABLE'
      AND table_name NOT IN ('audit_log','audit_hash','audit_log_arsip','migrations');
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET selesai=1;
  OPEN c;
  baca: LOOP
    FETCH c INTO t;
    IF selesai=1 THEN LEAVE baca; END IF;
    SET @q=CONCAT('GRANT INSERT, UPDATE, DELETE ON toko_ci4.`',t,'` TO ''toko_app''@''localhost''');
    PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
  END LOOP;
  CLOSE c;
  -- Audit: aplikasi hanya boleh menambah log (tanpa UBAH/HAPUS); audit_hash diisi trigger.
  GRANT INSERT ON toko_ci4.audit_log TO 'toko_app'@'localhost';
  GRANT INSERT ON toko_ci4.audit_log_arsip TO 'toko_app'@'localhost';
END//
DELIMITER ;
CALL toko_beri_hak_app();
DROP PROCEDURE toko_beri_hak_app;
FLUSH PRIVILEGES;

SHOW GRANTS FOR 'toko_app'@'localhost';
SHOW GRANTS FOR 'toko_report'@'localhost';
