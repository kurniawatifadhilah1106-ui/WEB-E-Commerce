-- Jalankan hanya pada database uji/demo dengan hak SELECT.
-- Pesanan selesai per tanggal resi: target index idx_pesanan_resi_status.
EXPLAIN FORMAT=JSON
SELECT id, nomor, tanggal_resi, total
FROM pesanan
WHERE status = 'selesai'
  AND tanggal_resi >= '2026-10-01 00:00:00'
  AND tanggal_resi <  '2026-11-01 00:00:00';

-- Produk per kategori aktif: target index idx_product_active_category.
EXPLAIN FORMAT=JSON
SELECT id, nama_id, harga, stok
FROM produk
WHERE aktif = 1 AND kategori = 'bodycare'
ORDER BY nama_id LIMIT 50;

-- Riwayat aktivitas satu alamat hash: target index idx_activity_ip_time.
EXPLAIN FORMAT=JSON
SELECT id, route_name, response_status, terjadi_pada
FROM aktivitas_pengguna
WHERE ip_hash = REPEAT('a', 64)
  AND terjadi_pada >= NOW() - INTERVAL 5 MINUTE;

-- Audit entity: target index idx_audit_entity_time.
EXPLAIN FORMAT=JSON
SELECT id, aksi, terjadi_pada
FROM audit_log
WHERE entitas = 'pesanan' AND entitas_id = 1
ORDER BY terjadi_pada DESC LIMIT 50;
