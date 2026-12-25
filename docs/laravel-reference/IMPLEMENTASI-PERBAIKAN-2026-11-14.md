# Catatan perbaikan teknis — 14 November 2026

## Perubahan kode pada paket ini

1. **Log aktivitas pengguna, sesi perangkat, dan aktivitas terbaru member**: middleware mencatat nama rute, metode, aksi controller, status respons, waktu, identitas pengguna bila tersedia, user-agent, dan hash SHA-256 alamat IP. Isi formulir, token, nomor WhatsApp, dan data transaksi tidak disalin ke log aktivitas. Endpoint health probe dikecualikan. Kegagalan pencatatan tidak menggagalkan permintaan bisnis. Member melihat 20 aktivitas terbaru dan daftar sesi aktif miliknya sendiri; tombol keluar mencabut semua sesi member, termasuk sesi saat ini.
2. **Audit otomatis dan append-only**: trigger mencatat insert/update penting pada produk, pesanan, pengguna, dan voucher; trigger lain menolak UPDATE/DELETE audit log. Koneksi `mysql_audit` menggunakan akun penulis khusus yang hanya diberi INSERT.
3. **Retensi dan pengarsipan aktivitas**: tabel arsip terpisah dan perintah `php artisan aktivitas:arsipkan` memindahkan data lama per batch. Data sumber hanya dihapus setelah ID arsip diverifikasi dalam transaksi. Scheduler menjalankannya setiap hari pukul 02.45 dengan retensi 180 hari.
4. **Validasi retur/refund**: pembeli hanya dapat mengajukan setelah pesanan berstatus selesai dan telah diterima. Jika tenggat lama belum tersimpan, tenggat dihitung dari waktu penerimaan dan konfigurasi jumlah hari. Pengajuan setelah tenggat ditolak; alur pembukaan kasus khusus oleh admin tetap terpisah.
5. **Penggantian kata sandi admin**: formulir meminta kata sandi lama, menolak kata sandi baru yang sama, menerapkan kebijakan kompleksitas, dan mencabut sesi admin lain setelah perubahan.
6. **Pembatasan akses pesanan member**: daftar dan ekspor pesanan membaca view berlingkup sesi; klaim pesanan tamu menggunakan stored procedure yang mengikat pesanan ke identitas member pada koneksi. Grant langsung `SELECT`/`UPDATE` tabel `pesanan` untuk akun `app_member` dihapus dari skrip role.
7. **Laporan analitik**: item pesanan menyimpan snapshot kategori produk sehingga laporan dapat menampilkan tabel silang periode bulanan × kategori tanpa berubah ketika kategori produk diedit di masa depan.
8. **Ekspor laporan**: laporan penjualan sekarang menyediakan CSV yang melindungi formula spreadsheet, XLSX OpenXML, dan tampilan cetak / Simpan PDF.
9. **Evaluasi AI**: admin dapat melihat dataset evaluasi, menyimpan jawaban model yang benar-benar diuji, memberi skor 0–5, dan mencatat penilai serta audit.
10. **Webhook keluar dan antrean**: admin utama dapat mengelola endpoint HTTPS publik, secret disimpan terenkripsi, payload ringkas ditandatangani HMAC-SHA256, pengiriman berjalan melalui queue dengan retry dan status delivery, dan queue worker ikut dijalankan oleh `run-local.bat`. Redirect dinonaktifkan dan DNS dipatok ke IP publik yang sudah diperiksa untuk mengurangi risiko SSRF/DNS rebinding.
11. **Filter laporan favorit**: admin dapat menyimpan dan menghapus periode laporan miliknya; favorit tidak dibagikan ke akun admin lain.
12. **Pemantauan query lambat**: listener `DB::listen` mencatat query di atas ambang `DB_SLOW_QUERY_THRESHOLD_MS` ke log aplikasi dengan fingerprint SQL dan jumlah binding, tanpa menyimpan nilai binding.
13. **Deteksi aktivitas mencurigakan**: command terjadwal memeriksa gagal login berulang, lonjakan request, dan galat berulang; membuat peringatan yang dapat ditangani dari halaman audit.
14. **Pesanan berulang terjadwal**: member dapat membuat jadwal mingguan/bulanan. Command membuat pesanan baru secara idempoten, memeriksa akun/alamat/produk/stok/kurir, mencatat log dan notifikasi. Ongkir dan pembayaran tetap manual; tidak ada auto-charge.
15. **Backup dan PITR**: skrip backup terjadwal menyertakan koordinat binary log dan SHA-256; restore uji memetakan `USE` ke database uji; skrip PITR memeriksa koordinat dan rewrite database sebelum replay.
16. **Satu perintah uji**: `scripts/uji-semua.bat` memeriksa bahwa environment dan database tepat `testing` / `toko_test`, lalu menjalankan pemeriksaan sintaks PHP, JavaScript, dan suite Laravel. File `.env.testing` lokal tidak lagi disertakan dalam paket; gunakan `.env.testing.example`.

## Pemeriksaan yang benar-benar dijalankan pada lingkungan pembuat paket

- `php -l` seluruh 114 file PHP sebelum perubahan: lulus.
- `php -l` seluruh 131 file PHP setelah perubahan: lulus.
- `node --check public/js/app.js`: lulus.
- `php -l` untuk file migration, middleware, command, route scheduler, controller, dan test baru setelah perubahan: lulus.

## Pemeriksaan yang belum dapat diklaim

Paket tidak menyertakan `vendor/`. Lingkungan pembuat paket juga tidak memiliki ekstensi `pdo_mysql` dan `mbstring`, sehingga Composer/Laravel test, migrasi MySQL/MariaDB, prosedur/trigger/event, job queue pada database, webhook end-to-end, dan uji browser belum dijalankan. Uji backup/restore, PITR, beban, konkurensi dua sesi, dan verifikasi semua 156 fitur masih harus dibuktikan. Catatan ini sengaja tidak menyatakan seluruh kontrak sudah lulus.

## Perbaikan lanjutan pada rebuild dari ZIP unggahan

Kode berikut ditambahkan setelah proyek asli berhasil diekstrak. Ini belum dinyatakan lulus runtime sampai migration dan tes MariaDB/XAMPP dijalankan:

- **Hierarki kategori (#94)**: kategori memiliki `parent_id`; tampilan admin menggunakan recursive CTE dan validasi mencegah siklus.
- **Penggabungan produk (#95)**: stok dipindahkan ke produk tujuan dengan kategori/satuan/preorder yang sama; produk sumber dinonaktifkan dan URL lama diarahkan ke tujuan; histori pesanan tidak dipindahkan.
- **Pembelian berulang (#100)**: jadwal mingguan/bulanan membuat pesanan baru secara idempoten; akun/alamat/produk/stok/kurir diperiksa; ongkir dan pembayaran tetap manual.
- **Audit otomatis (#55/#58/#59/#110)**: trigger audit master/pesanan/voucher, audit append-only, filter rentang waktu, dan jejak audit pada detail pesanan. Snapshot email menggunakan hash; nomor kontak/alamat/token disamarkan pada audit manual.
- **Penutupan periode (#44)**: snapshot bulanan dan trigger pengunci nilai finansial/rincian untuk periode tertutup.
- **Rekap dan forecast (#50/#107)**: ringkasan harian terjadwal dan regresi linear sederhana untuk perkiraan omzet bulan berikutnya.
- **Validasi/otomatisasi SQL (#67/#70)**: fungsi validasi nomor identitas/kode dokumen, nomor pesanan otomatis sebagai fallback, dan total header dihitung ulang dari item.
- **AI (#124/#125/#126)**: kuota harian atomik, redaksi prompt, dan persetujuan admin kedua untuk keluaran berisiko. Tidak ada tindakan operasional yang dieksekusi oleh AI.
- **API (#130/#137/#138/#139)**: API key terikat pada satu member, kuota atomik per key, pembatasan 60 request/menit, dan versi header `X-API-Version`.
- **Wilayah (#134/#135)**: cache API eksternal 12 jam dan command `wilayah:sync` terjadwal.
- **Privasi (#148/#156)**: persetujuan versi kebijakan sebelum area member, pencatatan hash perangkat/IP, penarikan persetujuan, penonaktifan API key, dan ekspor JSON data pribadi.
- **Operasional (#161/#165/#166/#170)**: installer Windows tanpa `migrate:fresh`, launcher scheduler/queue, changelog, dan skenario demo.
