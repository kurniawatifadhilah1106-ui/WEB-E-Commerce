-- Dataset sintetis terpisah dari data toko. Jalankan hanya pada database uji.
CREATE TABLE IF NOT EXISTS data_uji_kinerja (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 kode VARCHAR(40) NOT NULL,
 status VARCHAR(30) NOT NULL,
 nilai BIGINT NOT NULL,
 dibuat_pada DATETIME NOT NULL

) ENGINE=InnoDB;
DELIMITER //
DROP PROCEDURE IF EXISTS sp_buat_data_uji_kinerja//
CREATE PROCEDURE sp_buat_data_uji_kinerja(IN p_jumlah INT)
BEGIN
 DECLARE i INT DEFAULT 1;
 IF p_jumlah < 1 OR p_jumlah > 100000 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Jumlah data uji harus 1 sampai 100000'; END IF;
 WHILE i <= p_jumlah DO
  INSERT INTO data_uji_kinerja(kode,status,nilai,dibuat_pada)
  VALUES(CONCAT('UJI-',LPAD(i,8,'0')),ELT(1+MOD(i,5),'baru','proses','selesai','batal','tinjau'),10000+MOD(i*7919,900000),DATE_SUB(NOW(),INTERVAL MOD(i,730) DAY));
  SET i=i+1;
 END WHILE;
END//
DELIMITER ;
-- Contoh: CALL sp_buat_data_uji_kinerja(30000);
-- Bandingkan rencana sebelum dan sesudah indeks:
-- EXPLAIN SELECT * FROM data_uji_kinerja WHERE status='selesai' AND dibuat_pada >= NOW()-INTERVAL 30 DAY;
-- CREATE INDEX idx_fixture_status_date ON data_uji_kinerja(status,dibuat_pada);
-- EXPLAIN SELECT * FROM data_uji_kinerja WHERE status='selesai' AND dibuat_pada >= NOW()-INTERVAL 30 DAY;
