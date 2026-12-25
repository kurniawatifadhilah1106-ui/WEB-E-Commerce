# Panduan Admin

Admin mengelola katalog, pesanan, retur, dan laporan sesuai izin yang diberikan Admin Utama. Menu yang tampil mengikuti izin Anda; menu yang tidak muncul berarti Anda belum memiliki izinnya.

## A. Mengelola produk dan data induk
1. Buka **Produk**, isi nama, harga, stok awal, kategori, lalu simpan. Stok awal otomatis tercatat sebagai mutasi stok.
2. Cari produk dengan kotak **Cari produk**; daftar dibagi per halaman, gunakan tautan **Sebelumnya/Berikutnya**.
3. Ubah harga atau stok dengan memilih produk lalu menyimpan ulang. Perubahan dicatat di audit (nilai lama dan baru).
4. Arsipkan produk yang tidak dijual dengan tombol **Arsipkan**; produk hilang dari katalog tetapi riwayat pesanan tetap utuh. Pulihkan bila perlu lewat **Pulihkan**.
5. Kelola kategori di **Data Induk**: tambah, ubah nama, arsipkan, dan gunakan pencarian untuk daftar yang panjang.

## B. Memproses pesanan
1. Buka **Pesanan**. Pesanan baru berstatus *menunggu pembayaran*; stok sudah ditahan selama 24 jam.
2. Setelah pelanggan mengunggah bukti transfer, periksa bukti dan pilih **Terima** atau **Tolak** beserta catatan.
3. Ubah status berurutan: *dibayar → diproses → dikirim*. Saat *dikirim*, isi nomor resi.
4. Bila pesanan dibatalkan sebelum dibayar, pilih status *dibatalkan*; stok dikembalikan otomatis dan tercatat.
5. Pesanan *selesai* atau *dibatalkan* tidak dapat diubah lagi.
6. Bila muncul pesan bahwa periode terkunci, hubungi Admin Utama untuk membuka kembali periode.

## C. Retur dan laporan
1. Buka **Retur**, baca alasan pelanggan, lalu pilih **Setujui** (isi nominal refund) atau **Tolak** (isi alasan).
2. Setelah transfer refund, unggah buktinya agar status refund menjadi dibayar.
3. Buka **Laporan** untuk ringkasan penjualan; ekspor CSV tercatat di audit.
4. Buka **Audit** untuk menelusuri siapa mengubah apa; gunakan filter pengguna dan tanggal.
