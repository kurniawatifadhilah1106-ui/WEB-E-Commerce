# Prosedur Rotasi Kunci Enkripsi Data Pribadi

Data pribadi terenkripsi (tabel `data_pribadi_terenkripsi`, AES-256-GCM, awalan `sv1:`) memakai kunci `TOKO_DATA_ENCRYPTION_KEY` yang disimpan di `.env` server, tidak pernah di basis data atau repositori.

## Kapan dirotasi
Setiap 12 bulan, saat staf yang memegang kunci berganti, atau segera setelah dugaan kebocoran.

## Langkah (dapat diulang)
1. Buat cadangan: `php spark toko:backup-db`, lalu `php spark toko:verifikasi-backup`.
2. Buat kunci baru 32 byte heksadesimal: `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`.
3. Jalankan rotasi (kunci lama dan baru hanya di lingkungan perintah ini):
   `TOKO_OLD_DATA_ENCRYPTION_KEY=<kunci lama> TOKO_NEW_DATA_ENCRYPTION_KEY=<kunci baru> TOKO_NEW_DATA_ENCRYPTION_KEY_VERSION=v3 php spark toko:rotasi-kunci-data`
   Ketik `ya` saat diminta konfirmasi. Seluruh baris dienkripsi ulang dalam satu transaksi; bila ada yang gagal, semuanya dibatalkan.
4. Ganti `TOKO_DATA_ENCRYPTION_KEY` di `.env` dengan kunci baru, lalu muat ulang aplikasi.
5. Verifikasi: buka **Akun → Data Pribadi** dan pastikan nilai lama masih terbaca.
6. Simpan kunci lama aman selama masa pemulihan cadangan (minimal 30 hari), lalu hancurkan.

## Pengulangan dan pembalikan
Prosedur dapat dijalankan berulang dengan pasangan kunci baru. Untuk membalik, tukar kunci lama dan baru. Kolom `key_version` mencatat versi kunci tiap baris.
