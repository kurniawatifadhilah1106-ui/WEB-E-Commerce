# Arsitektur dan rencana pengujian

## Arsitektur

- UI: Laravel 12, Blade, CSS/JS lokal, mobile-first.
- Domain: katalog, keranjang, checkout tamu/member, voucher, bundling, pesanan, pembayaran manual, retur/refund, poin, hadiah, chat, ulasan, laporan, API, dan asisten AI.
- Penyimpanan: MySQL/MariaDB; transaksi checkout dan pembaruan domain melalui Laravel DB transaction; konfirmasi pembayaran melalui stored procedure SQL; objek SQL didefinisikan dengan SQL asli pada migration.
- File: foto produk/testimoni tetap pada disk public; bukti pembayaran, lampiran chat, dan bukti retur pada disk private. Unduh file pribadi melalui endpoint yang memeriksa token pesanan atau sesi admin.
- Operasional: scheduler untuk tenggat, notifikasi, retensi, poin, voucher, ringkasan harian, dan heartbeat; `/status` memeriksa database, storage private, cache, dan heartbeat scheduler.

## Rencana uji otomatis

1. HTTP health dan keamanan akses nomor ID pesanan.
2. API key hilang, API produk dengan paginasi, dan kuota harian.
3. TOTP dan whitelist fungsi AI.
4. Migrasi fresh + seed pada MySQL/MariaDB uji.
5. Konfirmasi pembayaran, stok habis, konfirmasi ganda, rollback.
6. Voucher member/guest, kuota global, batas akun, batas WA, produk target, expired, cancellation restore.
7. Upload bukti/chat/retur privat, download token, admin auth, kuota dan versi file.
8. Retur 3 hari sejak pembeli klik diterima, auto-notice, admin case khusus, penolakan wajib alasan, persetujuan admin kedua.
9. Poin FIFO, expiry, refund reversal, dan penukaran hadiah bersamaan.
10. API callback signature salah dan callback duplikat.
11. Responsive browser 360/768/1280 px.
12. Persetujuan privasi sebelum akses member, penarikan persetujuan, dan ekspor data pribadi.
13. Jadwal pesanan berulang: idempotensi, stok tidak cukup, alamat/kurir nonaktif, dan pesanan menunggu ongkir tanpa auto-charge.
14. Trigger nomor pesanan/total, penutupan periode, rekap harian, forecast, fungsi validasi SQL, kuota AI atomik, dan API key per member.

`composer test` menjalankan suite PHPUnit. Uji database memakai `.env.testing` dan database terpisah `toko_test`; migrasi SQL mensyaratkan MySQL 8.0.16+ atau MariaDB 10.11+ dan hak membuat view/function/procedure/trigger/event. Belum ada hasil runtime yang dapat diklaim sebelum suite dijalankan pada lingkungan tersebut.
