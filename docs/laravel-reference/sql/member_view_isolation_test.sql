-- Jalankan sebagai app_member setelah migrasi dan grant selesai.
-- Ganti ID 1 dan 2 dengan dua pengguna yang benar-benar memiliki pesanan.
-- Jalankan blok tiap identitas pada koneksi terpisah untuk membuktikan isolasi sesi.

-- KONEKSI MEMBER 1
SET @pengguna_id = 1;
SELECT 'MEMBER_1' AS sesi, COUNT(*) AS baris_terlihat FROM v_member_pesanan_sesi;
SELECT COUNT(*) AS baris_pemilik_lain FROM v_member_pesanan_sesi WHERE pengguna_id <> 1;

-- KONEKSI MEMBER 2 (jalankan pada koneksi baru)
SET @pengguna_id = 2;
SELECT 'MEMBER_2' AS sesi, COUNT(*) AS baris_terlihat FROM v_member_pesanan_sesi;
SELECT COUNT(*) AS baris_pemilik_lain FROM v_member_pesanan_sesi WHERE pengguna_id <> 2;

-- KONEKSI TANPA IDENTITAS (jalankan pada koneksi baru)
SET @pengguna_id = NULL;
SELECT COUNT(*) AS baris_tanpa_identitas FROM v_member_pesanan_sesi;

-- Ekspektasi: baris_pemilik_lain = 0 untuk kedua member; tanpa identitas = 0.
-- Catatan: app_member masih memiliki SELECT langsung pada pesanan untuk kompatibilitas
-- kueri aplikasi. Karena itu view ini belum menjadi batas keamanan penuh.
