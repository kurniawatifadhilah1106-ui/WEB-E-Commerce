# Catatan normalisasi relasional

Dokumen ini menjelaskan pemisahan entitas utama pada skema Toko Online. Penetapan 1NF/2NF/3NF final tetap perlu dicocokkan dengan diagram relasi.

- **1NF:** setiap baris tabel memiliki primary key; kolom menyimpan satu nilai per atribut. Rincian produk pesanan dipisah menjadi baris `pesanan_item`, bukan daftar produk dalam satu kolom.
- **2NF:** atribut detail pesanan (nama produk saat transaksi, harga satuan, jumlah, subtotal) bergantung pada identitas baris item; data pembeli dan header transaksi berada di `pesanan`.
- **3NF:** data produk berada di `produk`, komposisi bundling di `paket_bundling_item`, identitas/role/izin dipisah ke `pengguna`, `peran`, `izin`, dan tabel relasi; pemakaian voucher dipisah dari definisi voucher; riwayat status, mutasi stok, dan audit dipisah dari tabel transaksi utama.

Snapshot nama/harga produk pada `pesanan_item` sengaja dipertahankan sebagai data historis saat pembelian, bukan duplikasi yang harus mengikuti perubahan katalog. Tabel `pesanan` menyimpan snapshot alamat dan kontak untuk kebutuhan pemenuhan pesanan; PII dienkripsi/hash sesuai migration.
