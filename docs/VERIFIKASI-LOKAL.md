# Catatan verifikasi tahap autentikasi

Tanggal pengerjaan: 15 November 2026

## Yang benar-benar diperiksa di lingkungan pembuat
- `php -l` untuk seluruh berkas PHP di `app/` dan `tests/`: berhasil.
- Pemeriksaan langsung `AuthSecurity`: hash dan verifikasi kata sandi, aturan kebijakan kata sandi, vektor TOTP RFC 6238 (waktu 59 menghasilkan `287082`), pembuatan token acak, dan hash token: berhasil.

## Yang belum bisa dinyatakan lulus
- PHPUnit belum dijalankan karena Composer/PHPUnit tidak tersedia di lingkungan pembuat.
- Migration belum dijalankan pada MySQL, sehingga kompatibilitas SQL dan relasi harus dibuktikan di XAMPP.
- Alur HTTP pendaftaran/login, penguncian akun, sesi, reset kata sandi, verifikasi surel, TOTP, OAuth, magic link, dan perangkat tepercaya belum diuji integrasi.
- Tidak ada fitur yang ditandai `dihitung_terpenuhi=Ya` pada matriks hanya berdasarkan pemeriksaan sintaks atau uji manual helper.

## Cara verifikasi di Windows/XAMPP
Dari folder proyek:
```powershell
composer install
php spark migrate
vendor\bin\phpunit -c phpunit.xml.dist
```
Jalankan migration hanya pada database baru `toko_ci4`, bukan database Laravel yang sedang dipakai.

## Fitur autentikasi dan RBAC tahap 4

- `Authorization` menghitung izin berdasarkan banyak peran dan pewarisan peran; pengulangan/siklus relasi dicegah.
- `RequirePermission` memeriksa izin pada setiap request server-side. Admin Utama memiliki bypass akses penuh; Admin biasa tidak mendapat `pengaturan.manage`.
- Menu `/admin/akses` mengelola peran, relasi izin, dan penetapan peran pengguna. Perubahan dicatat pada `perubahan_hak_akses` serta `audit_log`.
- `/akun/keamanan` menampilkan sesi aktif, mengelola TOTP, dan menyediakan keluar dari semua perangkat.
- Secret TOTP disimpan terenkripsi AES-256-GCM. Atur `encryption.key` di `.env` dengan string acak minimal 32 karakter. Jangan gunakan nilai contoh atau membagikan kuncinya.
- `/akun/ganti-sandi` memerlukan kata sandi lama dan kebijakan kata sandi. Sesi perangkat lain diakhiri setelah penggantian.
- Admin dapat menonaktifkan/mengaktifkan akun dengan alasan, pelaku, waktu, dan riwayat status. Akun Admin Utama dan akun sendiri dilindungi.

Pemeriksaan yang sudah dapat dijalankan tanpa Composer:

```powershell
php tests/run-static-tests.php
```

Ini adalah pengujian mandiri untuk fungsi PHP murni, bukan pengganti PHPUnit/tes integrasi MySQL. Jalankan juga `composer test` dan `php spark migrate` pada instalasi XAMPP untuk menguji kerangka CI4 dan basis data.

## Membuat Admin Utama pertama

Setelah migration selesai, buka PowerShell di folder proyek:

```powershell
$env:TOKO_ADMIN_PASSWORD = 'GantiDenganPasswordKuat!2026'
php spark toko:buat-admin-utama admin@domain.test "Admin Utama"
Remove-Item Env:TOKO_ADMIN_PASSWORD
```

Gunakan password pribadi yang kuat, jangan memakai contoh di atas, jangan kirim password ke chat, dan hapus variabel environment setelah command. Command hanya membuat Admin Utama jika belum ada.

## Pengujian cepat tanpa PHPUnit

Jalankan:

```powershell
php tests/run-static-tests.php
```

Pengujian ini mencakup hash dan salt kata sandi, kebijakan kata sandi, vektor TOTP RFC 6238, enkripsi secret TOTP, token acak/hash, serta pewarisan peran. Pengujian ini tidak menjalankan controller, HTTP, query MySQL, migration, atau email SMTP.

## Google OAuth, tautan masuk, dan perangkat tepercaya

- Isi `google.clientId`, `google.clientSecret`, dan `google.redirectUri` pada `.env`. Daftarkan redirect URI yang sama di Google Cloud Console.
- Pengguna dapat masuk lewat tautan email di `/tautan-masuk`; token di-hash, sekali pakai, dan berlaku 15 menit. SMTP harus aktif.
- Akun Google dapat dihubungkan setelah pengguna masuk melalui `/akun/keamanan`. Akun yang emailnya sudah ada tidak digabung otomatis; lakukan login biasa lalu hubungkan provider.
- Perangkat tepercaya memerlukan 2FA aktif dan verifikasi TOTP saat pendaftaran. Token cookie disimpan hash-nya di database, cookie HttpOnly/SameSite dan masa berlaku 30 hari.
- OAuth Google, pengiriman SMTP, dan cookie trusted-device tetap perlu diuji di browser lokal dengan kredensial provider nyata sebelum fitur dihitung lulus.

## RBAC lanjutan

- Admin biasa dapat mengajukan perubahan izin melalui `/admin/akses/permintaan`; permintaan menunggu persetujuan Admin Utama. Pemohon tidak dapat menyetujui permintaannya sendiri (separation of duties).
- Admin Utama dapat memberi izin langsung sementara maksimal 30 hari. Izin hanya berlaku dalam rentang tanggal dan otomatis tidak berlaku setelah kedaluwarsa.
- Tinjauan akses per pengguna dicatat dengan hasil, reviewer, waktu, dan jadwal tinjauan berikutnya 90 hari.
- `docs/security/mysql_roles.sql` membuat akun aplikasi CRUD tanpa DDL dan akun laporan SELECT-only. Laporan CI4 memakai koneksi `reporting`. Migration harus dijalankan dengan akun DDL terpisah sebelum `.env` default diganti ke akun aplikasi.
- Pengujian hak MySQL baru sah setelah skrip dijalankan pada MySQL lokal dan akses DDL benar-benar ditolak oleh akun aplikasi.

## Proses transaksi dan penjadwalan

- Checkout mengunci baris produk dengan `SELECT ... FOR UPDATE`, memeriksa stok lagi di dalam transaksi, mencatat mutasi dan reservasi 24 jam, serta menyimpan kunci idempotensi unik per pengguna.
- Voucher persen/nominal diperiksa masa berlaku, minimum belanja, kuota total, batas per pengguna, dan dikunci saat checkout.
- Bukti pembayaran disimpan di `writable/uploads/private/payments`, bukan folder publik. Admin memverifikasi dari `/admin/pesanan`. Pembayaran simulasi hanya aktif di `CI_ENVIRONMENT=development` dan tidak memproses uang nyata.
- Perintah `php spark toko:proses-tenggat` melepas reservasi yang habis, membatalkan pesanan yang belum dibayar, menyelesaikan pesanan 7 hari setelah dikirim tanpa keluhan terbuka, serta menghapus video unboxing yang lewat masa simpan. Jadwalkan tiap jam melalui Windows Task Scheduler.
- Perintah `php spark toko:proses-pesanan-berulang` membuat pesanan dari jadwal berulang yang jatuh tempo. Jadwalkan sekali sehari.
- Retur/refund diajukan maksimal 10 hari sejak resi. Admin menentukan nominal refund parsial; bukti transfer diunggah sebelum ledger berstatus dibayar.
- Video unboxing menerima MP4/MOV/MKV maksimal 500 MB dan dijadwalkan dihapus setelah 6 bulan. Sesuaikan `upload_max_filesize=500M` dan `post_max_size=520M` pada `php.ini` XAMPP, lalu restart Apache.
- Perintah terjadwal belum dijalankan pada MySQL lokal; fitur terkait belum dihitung lulus.

## Laporan dan analitik

- Halaman `/admin/laporan/ringkasan` memakai koneksi baca `reporting`, filter tanggal/kategori yang divalidasi, peringkat produk, rekap kategori, perbandingan periode, grafik batang interaktif, dan perkiraan rata-rata 3 bulan.
- Ekspor CSV dan tampilan cetak tersedia. Favorit laporan disimpan per pengguna.
- `php spark toko:perbarui-rekap-harian` membangun ulang ringkasan harian 90 hari. Jadwalkan harian sebelum laporan mengandalkan rekap.
- `php spark toko:kirim-laporan-terjadwal` mengirim ringkasan melalui SMTP. Jadwalkan harian.
- Query bulanan menggunakan `LAG()` (MySQL 8). Pengujian query dan kinerja memerlukan MySQL 8 lokal.

## Audit, log, dan kepatuhan

- Migration `000010` membuat trigger audit otomatis pada perubahan produk, pengguna, dan pesanan; trigger membuat rantai hash audit yang diserialisasi melalui `audit_chain_lock`.
- Trigger menolak UPDATE/DELETE pada `audit_log`. Skrip MySQL juga mencabut UPDATE/DELETE akun aplikasi pada audit dan hash. Jangan berikan privilege admin/root kepada akun web.
- Filter global mencatat metode, path (token pada URL disamarkan), status HTTP, pengguna, IP, dan user-agent. Error HTTP 5xx dicatat terstruktur pada `log_aplikasi`.
- `/admin/audit` menyediakan filter, ekspor, dan timeline dokumen.
- `php spark toko:verifikasi-audit` memeriksa hash chain; `php spark toko:deteksi-aktivitas-mencurigakan` membuat notifikasi untuk Admin Utama; `php spark toko:arsip-audit` menyalin audit lebih dari 365 hari ke arsip tanpa menghapus sumber immutable.
- Ketiga perintah harus diuji setelah migration di MySQL 8. Uji juga bahwa akun `toko_app` gagal menjalankan UPDATE/DELETE langsung ke `audit_log`.
