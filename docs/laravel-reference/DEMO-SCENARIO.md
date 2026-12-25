# Skenario demo end-to-end Toko Online

Gunakan database uji dan akun dummy. Jangan memakai nomor WhatsApp, alamat, atau data pelanggan nyata.

## Persiapan

1. Jalankan instalasi sesuai `docs/INSTALL-WINDOWS.md`.
2. Pastikan scheduler dan queue worker aktif.
3. Jalankan `php artisan wilayah:sync` jika dropdown wilayah belum berisi data.
4. Buat satu produk aktif dengan stok terbatas, satu voucher, satu bundling, satu hadiah poin, dan satu akun member dummy.

## Alur pembeli

1. Login Google; akun baru harus membaca dan menyetujui versi kebijakan privasi aktif sebelum area member terbuka.
2. Simpan alamat pengiriman, tambahkan produk/produk bundling ke keranjang, dan buat pesanan.
3. Periksa nomor pesanan otomatis, snapshot harga/kategori, ringkasan total, dan status `menunggu_ongkir`.
4. Setelah admin menetapkan ongkir, kirim bukti pembayaran. Pastikan bukti disimpan pada private disk dan tidak dapat diakses lewat URL publik.
5. Admin mengonfirmasi pembayaran. Pastikan stored procedure memeriksa stok agregat, mengurangi stok satu kali, menulis mutasi, dan mencatat riwayat.
6. Member melihat status, invoice, chat, poin, notifikasi, ekspor data pribadi, dan opsi permintaan penghapusan.
7. Buat jadwal pembelian berulang. Jalankan `php artisan pesanan:berulang`; pesanan baru harus menunggu konfirmasi ongkir dan pembayaran manual, tanpa auto-charge.

## Alur admin

1. Tinjau pesanan, bukti, retur, chat, dan jejak audit.
2. Uji perubahan status akun admin: perubahan harus menunggu persetujuan admin lain.
3. Uji keluaran AI berisiko: hasil ditahan dan baru ditampilkan setelah admin kedua menyetujui; AI tidak mengeksekusi aksi.
4. Uji ekspor laporan CSV/XLSX/print, filter tanggal, crosstab kategori, rekap harian, forecast, dan penutupan periode.
5. Tutup satu periode uji. Perubahan nilai finansial/rincian pesanan bertanggal resi pada periode tersebut harus ditolak database; perubahan status operasional tetap diperbolehkan.
6. Buat API key untuk member dummy. Pastikan key hanya dapat melihat pesanan pemiliknya dan kuota harian tidak dapat dilewati.
7. Buat webhook endpoint uji dan periksa signature, retry, serta log delivery.

## Hasil yang harus disimpan

- Screenshot halaman member/admin dan hasil HTTP API.
- Output `php artisan test` dan `php artisan route:list`.
- Hasil `EXPLAIN`, uji konkurensi stok, dan uji kuota.
- Log backup, checksum, restore ke `toko_restore_test`, dan hasil PITR latihan.
- Catat versi PHP/MariaDB, tanggal, jumlah data, dan setiap kegagalan. Jangan menyebut fitur lulus jika salah satu bukti tersebut belum tersedia.
