# Instalasi Windows/XAMPP

1. Ekstrak proyek ke folder lokal, misalnya `C:\xampp\htdocs\Toko-Laravel`.
2. Pastikan XAMPP MariaDB berjalan dan database kosong yang akan dipakai sudah dibuat melalui phpMyAdmin.
3. Salin `.env.example` menjadi `.env`, lalu isi `DB_DATABASE`, kredensial database, `APP_URL`, dan kredensial Google OAuth bila login Google akan diuji. Jangan salin kredensial contoh ke server publik.
4. Buka PowerShell pada folder proyek. Jalankan:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\install-windows.ps1 -PhpExe C:\php84\php.exe
```

Skrip memeriksa ekstensi PHP, memasang Composer dependencies, membuat `APP_KEY` bila kosong, membersihkan cache, menjalankan `migrate --seed` tanpa menghapus tabel/data, membuat storage link, dan memeriksa aplikasi. Skrip meminta nama database diketik persis sebagai konfirmasi. Skrip tidak menjalankan `migrate:fresh`.

5. Untuk scheduler, sinkronisasi wilayah, pesanan berulang, rekap harian, dan queue webhook, jalankan `scripts\start-workers.bat` dan biarkan dua jendela proses tetap aktif.
6. Jalankan `php artisan serve` atau gunakan virtual host XAMPP.
7. Uji dengan `scripts\uji-semua.bat`. Skrip pengujian mengunci target ke database `toko_test`; jangan mengganti targetnya ke database demo/utama.

Jika migrasi gagal, jangan jalankan `migrate:fresh`. Periksa error pertama, versi MariaDB (minimal 10.11), hak `CREATE VIEW/ROUTINE/TRIGGER/EVENT`, dan tipe/collation foreign key. Buat backup sebelum mengulang migrasi pada database yang sudah berisi data.
