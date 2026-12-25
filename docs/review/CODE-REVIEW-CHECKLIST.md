# Daftar periksa tinjauan kode silang

- [ ] Validasi input di server, bukan hanya HTML.
- [ ] Semua query memakai Query Builder atau parameter binding.
- [ ] Pemeriksaan hak akses dilakukan pada server dan membatasi data berdasarkan pemilik.
- [ ] Tidak ada kata sandi, token, API key, atau data pribadi mentah di log.
- [ ] Perubahan stok/pesanan/pembayaran berada dalam transaksi dan menangani konkurensi.
- [ ] File upload memeriksa MIME, ukuran, nama acak, dan lokasi privat.
- [ ] Perubahan skema memiliki migration naik/turun yang dapat diulang.
- [ ] Ada tes positif, negatif, batas, dan otorisasi.
- [ ] Error ditangani tanpa membocorkan stack trace atau query.
- [ ] Dokumentasi dan matriks fitur diperbarui berdasarkan bukti.

Setiap temuan dicatat dengan tingkat risiko, file/baris, penanggung jawab, tenggat, dan bukti uji ulang.
