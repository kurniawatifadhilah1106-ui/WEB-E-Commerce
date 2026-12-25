# Normalisasi Skema Toko Online sampai Bentuk Normal Ketiga (3NF)

Dokumen ini menunjukkan kondisi **sebelum** dan **sesudah** normalisasi untuk transaksi penjualan, serta pelanggaran yang disengaja beserta alasannya. Seluruh tabel yang disebut ada di skema (`docs/ERD-CI4.md`).

## Sebelum normalisasi: satu tabel datar
Rancangan awal menyimpan semua data pesanan dalam satu tabel `pesanan_datar`:

| nomor | nama_pembeli | email_pembeli | alamat | produk_1 | harga_1 | jumlah_1 | produk_2 | harga_2 | jumlah_2 | kategori_1 | total |
|---|---|---|---|---|---|---|---|---|---|---|---|

Masalah yang muncul:
- **Melanggar 1NF:** kolom berulang (`produk_1`, `produk_2`, ...) dan batas jumlah item per pesanan.
- **Melanggar 2NF:** `harga_n` dan `kategori_n` bergantung pada produknya, bukan pada nomor pesanan.
- **Melanggar 3NF:** `email_pembeli` dan `nama_pembeli` bergantung pada pembeli (bukan pada nomor pesanan); `total` dapat dihitung dari item.
- **Anomali:** mengganti harga produk atau alamat pembeli harus mengubah banyak baris; menghapus pesanan terakhir sebuah produk menghilangkan data produknya.

## Sesudah normalisasi
- `pengguna` menyimpan data pembeli sekali (`id`, `nama`, `email`).
- `kategori_produk` menyimpan kategori sekali (bertingkat lewat `induk_id`).
- `produk` menyimpan data produk dan merujuk `kategori_produk`.
- `pesanan` menyimpan kepala dokumen (nomor, pembeli, status, total) dan merujuk `pengguna`.
- `pesanan_item` menyimpan satu baris per produk dalam pesanan dan merujuk `pesanan` serta `produk`.
- `referensi_status_pesanan` dan `referensi_kurir` menyimpan nilai acuan sekali (tidak ada teks bebas).

Hasilnya: tiap fakta tersimpan di satu tempat, tidak ada kolom berulang, dan setiap kolom non-kunci bergantung pada kunci tabelnya saja (1NF, 2NF, 3NF terpenuhi).

## Pelanggaran yang disengaja
Beberapa kolom sengaja disalin atau diturunkan. Setiap kasus punya alasan tertulis dan dijaga agar tetap konsisten.

1. **`pesanan.nama`, `pesanan.alamat`, `pesanan.no_wa` (salinan data pembeli).**
   Alasan: dokumen penjualan harus menyimpan identitas dan alamat kirim **sebagaimana adanya saat transaksi**. Bila pembeli mengubah profil atau menghapus akun (anonimisasi), pesanan lama tidak boleh ikut berubah.
2. **`pesanan_item.nama_produk` dan `pesanan_item.harga_satuan` (salinan data produk).**
   Alasan: harga dan nama pada nota harus tetap seperti saat dibeli walau harga produk berubah kemudian. Perubahan harga produk tercatat di riwayat versi (`produk_versi`).
3. **`pesanan.total` dan `pesanan_item.subtotal` (nilai turunan).**
   Alasan: laporan dan pembayaran membaca total dengan cepat dan tanpa menjumlah ulang. Konsistensi dijaga trigger (`total` dihitung otomatis dari rincian) dan diuji.
4. **`produk.stok` (nilai turunan dari `mutasi_stok`).**
   Alasan: pembelian membaca stok dalam satu baris yang dikunci (`FOR UPDATE`) agar cepat dan tanpa menjumlah seluruh mutasi. Konsistensi dijaga dengan aturan: stok sama dengan penjumlahan semua mutasi, dan diuji otomatis.
