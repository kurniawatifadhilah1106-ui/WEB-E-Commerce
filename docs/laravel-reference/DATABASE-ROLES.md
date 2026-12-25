# Akun basis data berlapis

Jalankan `database/sql/create_app_roles.sql` sebagai DBA **setelah migrasi selesai**. Ganti password contoh, sesuaikan nama database dan host akun (misalnya `localhost` atau `127.0.0.1`). Jangan menggunakan password contoh pada hosting.

Aplikasi memilih koneksi per jalur HTTP melalui `DatabaseRoleConnection`:

- halaman toko, checkout, dan pesanan berbasis token: `mysql_public`;
- halaman admin dan autentikasi Google/persetujuan privasi: `mysql_admin`;
- halaman member: `mysql_member`;
- API baca dan lookup wilayah: `mysql_laporan`;
- callback simulasi pembayaran: `mysql_admin`.

Gunakan `DB_CONNECTION=mysql_admin` untuk proses CLI/scheduler/worker. Isi `DB_PUBLIC_USERNAME/PASSWORD`, `DB_ADMIN_USERNAME/PASSWORD`, `DB_MEMBER_USERNAME/PASSWORD`, `DB_REPORT_USERNAME/PASSWORD`, dan `DB_AUDIT_USERNAME/PASSWORD` di `.env`; queue dan failed jobs diarahkan ke `mysql_admin`. Jika variabel itu kosong, koneksi runtime memakai `DB_USERNAME/PASSWORD` sebagai fallback agar XAMPP baru tetap dapat dijalankan sebelum akun berlapis dibuat. Perintah Artisan/migrasi tetap memakai koneksi `DB_CONNECTION` (default `mysql`) sehingga migrasi objek SQL harus dijalankan dengan akun DBA yang memiliki hak CREATE VIEW/ROUTINE/TRIGGER/EVENT.

Akun `app_member` juga memerlukan `SELECT` pada `toko.pengaturan_toko` untuk membaca aturan poin (`poin_per_10000`, `masa_poin_bulan`). Grant ini sudah dicantumkan pada `database/sql/create_app_roles.sql`.

Catatan keamanan: daftar dan ekspor pesanan member memakai view berlingkup sesi. Batas keamanan tetap bergantung pada kredensial koneksi server yang tidak boleh dibagikan; lihat bagian Penguatan akses member di bawah.


## Catatan akses member dan publik

`app_public` memiliki hak terbatas pada katalog, checkout, pesanan berbasis token, lampiran, ulasan, dan simulasi pembayaran. Akun ini tidak memiliki hak administrasi pengguna, audit, pengaturan, atau pengelolaan endpoint webhook. Operasi webhook keluar memakai koneksi `mysql_admin` secara eksplisit. `app_member` membaca `pengaturan_toko` untuk perhitungan poin dan memiliki akses pesanan melalui view sesi/prosedur klaim. Jangan membagikan kredensial database ke browser atau pengguna akhir.

Jika `DB_PUBLIC_USERNAME` kosong, aplikasi memakai fallback koneksi admin agar instalasi XAMPP baru tetap dapat berjalan. Untuk penerapan least-privilege, jalankan grant `app_public` pada `create_app_roles.sql` dan isi `DB_PUBLIC_USERNAME=app_public` serta password unik. Hak `UPDATE` pada `pesanan` tetap dibutuhkan untuk workflow berbasis token; karena itu keamanan tetap mengandalkan validasi token di aplikasi dan jaringan database privat.


## View member dengan konteks sesi

Migration `2026_11_10_000021_create_member_scoped_order_view.php` membuat stored function `fn_sesi_pengguna()` yang membaca `@pengguna_id`, lalu view `v_member_pesanan_sesi` memfilter `pengguna_id = fn_sesi_pengguna()`. Ini menghindari galat MySQL/MariaDB yang melarang user variable langsung di definisi view. Middleware `MemberOnly` mengatur variabel sesi pada koneksi `mysql_member` setelah pengguna terautentikasi. Grant `EXECUTE` pada function diberikan kepada `app_member`. Jika variabel sesi NULL, view seharusnya mengembalikan 0 baris. Migration 000023 mengalihkan daftar/ekspor pesanan ke view ini dan prosedur klaim; skrip grant terbaru tidak memberi SELECT/UPDATE langsung ke tabel `pesanan`. Jalankan `database/sql/member_view_isolation_test.sql` pada tiga koneksi (member 1, member 2, tanpa identitas) untuk membuktikan hasil runtime.

**Batas keamanan penting:** variabel sesi MySQL bukan identitas yang tidak dapat dipalsukan oleh pemegang kredensial SQL. Pengguna yang dapat menjalankan SQL bebas dengan akun `app_member` dapat mencoba mengubah `@pengguna_id`. Karena itu view ini merupakan isolasi untuk jalur aplikasi yang mengendalikan koneksi, bukan pengganti prosedur berparameter/otorisasi database terhadap klien SQL yang bermusuhan. Uji dua member harus dijalankan memakai koneksi terpisah dan akun aplikasi; jangan mengklaim perlindungan absolut.

## Penguatan akses member (migration 000023)

Jalur member membaca daftar dan ekspor pesanan melalui `v_member_pesanan_sesi`, yang hanya menampilkan baris dengan `pengguna_id = fn_sesi_pengguna()` pada koneksi `mysql_member`. Klaim pesanan tamu dilakukan melalui `sp_klaim_pesanan_member`; prosedur memvalidasi nomor + token, mengunci baris, menautkan pesanan dan voucher ke identitas sesi, lalu mengembalikan ringkasan yang diperlukan aplikasi. Karena itu akun `app_member` tidak lagi memerlukan hak `SELECT` atau `UPDATE` langsung pada tabel `pesanan`; skrip role memberi hak `SELECT` hanya pada view berlingkup sesi dan `EXECUTE` pada prosedur klaim.

View berlingkup sesi tetap merupakan lapisan pembatasan jalur aplikasi, bukan row-level security kriptografis terhadap pihak yang telah mencuri kredensial database. Jangan pernah mendistribusikan kredensial `app_member` ke browser atau pengguna akhir. Jalankan ulang `database/sql/create_app_roles.sql` sebagai DBA setelah migrasi 000023 untuk menerapkan grant terbaru; cabut grant lama yang mungkin sudah ada secara manual dengan `REVOKE SELECT, UPDATE ON toko.pesanan FROM 'app_member'@'localhost'` dan `REVOKE SELECT ON toko.v_member_pesanan FROM 'app_member'@'localhost'`.

## Audit append-only dan koneksi penulis khusus

Migration 000033 memasang trigger `BEFORE UPDATE` dan `BEFORE DELETE` pada `audit_log`; keduanya menolak perubahan baris lama. Migration 000034 memasang trigger audit otomatis pada perubahan penting di `produk`, `pesanan`, `pengguna`, dan `voucher`. Trigger hanya menulis field bisnis yang relevan; password, TOTP secret, nomor WhatsApp, alamat, dan token tidak dimasukkan ke snapshot.

Aplikasi menulis audit manual melalui koneksi `mysql_audit`. Jalankan `database/sql/create_app_roles.sql`, lalu atur `DB_AUDIT_USERNAME=app_audit_writer` dan `DB_AUDIT_PASSWORD` pada `.env`. Akun `app_audit_writer` hanya diberi `INSERT` ke `audit_log`; trigger append-only tetap menjadi pengaman tambahan terhadap UPDATE/DELETE dari akun aplikasi lain. Akun DBA terpisah diperlukan untuk pemeliharaan dan tidak boleh dipakai aplikasi.
