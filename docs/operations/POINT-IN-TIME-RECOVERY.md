# Pemulihan MySQL ke titik waktu tertentu (PITR)

PITR memerlukan **backup penuh yang konsisten**, binary log aktif, dan `mysqlbinlog` dari versi MySQL yang kompatibel. Jangan menguji pada database produksi.

1. Aktifkan binary log dan tetapkan `server_id` unik di konfigurasi MySQL; restart layanan.
2. Buat backup penuh dengan `php spark toko:backup-db` dan simpan SHA-256 beserta waktu backup.
3. Salin seluruh binary log sejak backup ke lokasi aman; jangan menghapus log sebelum masa retensi habis.
4. Siapkan database pemulihan terpisah, bukan database aktif.
5. Pulihkan backup penuh ke database pemulihan, lalu replay binary log sampai waktu sebelum kesalahan.
6. Bandingkan jumlah tabel/baris, jalankan `php spark toko:verifikasi-audit`, dan uji login, katalog, checkout, serta laporan.
7. Catat titik waktu, operator, checksum, hasil, dan waktu pemulihan aktual.

Contoh replay manual (ganti nama file dan waktu; jangan jalankan sebelum backup diverifikasi):

```powershell
mysqlbinlog.exe --stop-datetime="2026-11-15 11:30:00" "C:\mysql\binlog.000123" | mysql.exe -u root -p toko_recovery
```

PITR belum dinyatakan lulus sebelum simulasi pemulihan di server MySQL lokal berhasil.
