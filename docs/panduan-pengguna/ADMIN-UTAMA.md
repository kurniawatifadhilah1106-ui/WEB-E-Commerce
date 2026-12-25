# Panduan Admin Utama

Admin Utama memiliki kewenangan tertinggi: seluruh fungsi admin ditambah pengaturan toko, hak akses, penguncian periode, dan konfigurasi sensitif. Panduan ini berisi langkah kerja yang runtut dan dapat diikuti tanpa membaca kode.

## A. Menyiapkan akun dan akses
1. Buat Admin Utama pertama dari terminal server: `TOKO_ADMIN_PASSWORD='kata-sandi-kuat' php spark toko:buat-admin-utama email@toko.id "Nama Anda"`. Kata sandi tidak disimpan di berkas proyek.
2. Masuk di halaman **Masuk**, lalu aktifkan autentikasi dua langkah di **Akun → Keamanan**.
3. Buka **Hak Akses** (menu hanya tampil bila Anda memiliki izin `akses.manage`) untuk melihat daftar peran dan izin.
4. Tambah peran baru: isi kode peran (huruf kecil, angka, garis bawah), nama, dan peran induk bila perlu. Peran induk otomatis memperoleh seluruh izin peran anaknya.
5. Tambah izin baru bila fitur baru membutuhkannya (format `modul.aksi`), lalu beri izin itu ke peran yang sesuai dengan tombol **Beri**.
6. Berikan peran ke pengguna lewat **Berikan peran**. Seorang pengguna boleh memiliki lebih dari satu peran; izinnya digabung.
7. Cabut peran lewat **Cabut peran dari pengguna**. Izin langsung hilang pada permintaan berikutnya tanpa pengguna perlu masuk ulang.

## B. Pekerjaan berkala
1. Tinjau **Audit** setiap hari: saring berdasarkan pengguna dan rentang tanggal; ekspor CSV bila diperlukan (setiap ekspor tercatat).
2. Setelah laporan bulanan disetujui, buka **Pesanan → Kunci periode**, isi tahun dan bulan, lalu simpan. Setelah dikunci, data keuangan periode itu tidak dapat diubah dari aplikasi maupun langsung dari basis data.
3. Bila koreksi benar-benar perlu, gunakan **Buka kembali periode**, isi alasan minimal 10 karakter. Pembukaan tercatat bersama nama Anda dan alasannya; kunci ulang setelah koreksi selesai.
4. Nonaktifkan akun bermasalah di **Pengguna** dengan alasan tertulis; riwayatnya tersimpan.
5. Periksa kesehatan layanan di `/health` dan pastikan cadangan basis data harian berjalan.

## C. Aturan keamanan yang wajib dijaga
1. Jangan menaruh kata sandi atau kunci di kode; simpan di `.env` server (contoh ada di `env.production.example`).
2. Di server nyata gunakan `CI_ENVIRONMENT = production` dan HTTPS. Opsi simulasi pembayaran harus tetap `false`.
3. Gunakan akun basis data `toko_app` untuk aplikasi dan `toko_report` untuk laporan (lihat `docs/security/mysql_roles.sql`); jangan menjalankan aplikasi sebagai `root`.
