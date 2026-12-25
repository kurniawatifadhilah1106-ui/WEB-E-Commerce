# Normalisasi Skema sampai 3NF

1. **1NF:** setiap kolom menyimpan satu nilai atomik. Rincian barang pesanan disimpan per baris pada `pesanan_item`, bukan daftar produk dalam satu kolom.
2. **2NF:** tabel penghubung seperti `pengguna_peran` dan `peran_izin` memakai kunci gabungan; atribut nonkunci bergantung pada keseluruhan kunci.
3. **3NF:** atribut pengguna, produk, kategori, satuan, peran, dan izin dipisahkan ke tabel masing-masing. Pesanan menyimpan snapshot nama/harga pada detail untuk mempertahankan riwayat transaksi, sedangkan referensi produk tetap menggunakan FK.

Pengecualian snapshot pada `pesanan_item` disengaja: nama dan harga transaksi harus tetap sama walaupun data induk produk berubah. JSON digunakan untuk payload/audit yang fleksibel, bukan menggantikan relasi inti.
