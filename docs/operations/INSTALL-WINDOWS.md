# Pemasangan Toko Online CI4 di Windows/XAMPP

1. Instal XAMPP dengan PHP 8.1+ dan MySQL 8.0+; aktifkan `mysqli`, `intl`, `mbstring`, `curl`, `fileinfo`, dan `openssl`.
2. Instal Composer 2 dan pastikan `php`, `composer`, `mysql`, serta `mysqldump` tersedia di PATH.
3. Buat database kosong `toko_ci4` dengan `utf8mb4_unicode_ci`. Jangan arahkan CI4 ke database Laravel.
4. Salin `env` menjadi `.env`, isi `app.baseURL`, kredensial database, SMTP, Google OAuth (jika dipakai), dan kunci enkripsi acak.
5. Jalankan `composer install`, `php spark migrate`, lalu `php spark toko:buat-admin-utama ...` memakai password melalui environment variable.
6. Jalankan `php scripts/verify-static.php`, `composer test`, dan uji database dengan `TOKO_RUN_DB_TESTS=1`.
7. Atur Windows Task Scheduler untuk perintah tenggat pesanan, backup, rekap, antrean email, antrean pekerjaan, webhook, dan verifikasi audit.
8. Buka `http://localhost:8080` dengan `php spark serve` atau konfigurasi virtual host Apache ke folder `public`.

Jangan gunakan contoh password/kunci dalam dokumentasi sebagai kredensial nyata.
