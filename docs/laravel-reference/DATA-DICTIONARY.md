# Kamus data ringkas

| Tabel | Kegunaan |
|---|---|
| pengguna | Identitas member/admin, hash sandi, status, TOTP |
| peran, izin, peran_izin, pengguna_peran | Struktur peran dan hak akses |
| identitas_eksternal | Penautan akun Google |
| riwayat_masuk, sesi_akun, reset_admin_token | Jejak autentikasi dan pengelolaan sesi/reset |
| produk, produk_foto, produk_harga_riwayat | Data produk/kategori, foto asli dan varian, histori harga normal/diskon |
| paket_bundling, paket_bundling_item | Definisi paket bundling |
| pesanan, pesanan_item, riwayat_status_pesanan | Kepala, rincian, dan jejak status pesanan |
| mutasi_stok | Perubahan stok bertanda plus/minus |
| bukti_pembayaran | Bukti bayar dan keputusan admin |
| percakapan, catatan_internal | Chat pembeli-admin dan catatan internal |
| pengajuan_retur | Pengajuan retur/refund |
| voucher, voucher_pemakaian | Definisi dan pemakaian voucher |
| member_poin | Ledger perolehan/penggunaan/penyesuaian/penghangusan poin |
| hadiah_poin, permintaan_tukar_poin | Hadiah dan permintaan penukaran |
| notifikasi | Notifikasi dalam aplikasi |
| pengaturan_toko, terjemahan | Pengaturan dan teks antarmuka ID/EN |
| persetujuan | Persetujuan bertingkat refund/penyesuaian |
| ulasan_produk | Rating dan ulasan pembeli setelah pesanan diterima; menunggu moderasi admin |
| ai_evaluasi | Pertanyaan acuan, jawaban model, skor evaluasi AI |
| permintaan_privasi | Permintaan penghapusan akun dan keputusan admin utama |
| penyesuaian_poin | Penambahan/pengurangan poin manual dan status persetujuan admin kedua |
| percakapan_tukar_poin | Percakapan terpisah antara member dan admin untuk setiap permintaan penukaran poin |

| audit_log, log_galat, ai_log, ai_evaluasi, kunci_api | Audit append-only, galat tersanitasi, log/evaluasi AI, dan kunci API hash |
| ringkasan_harian | Agregasi penjualan harian |


## Kolom tambahan alur

- `voucher.berlaku_untuk` dan `voucher.produk_id`: target pengguna dan produk yang memenuhi voucher.
- `voucher_pemakaian.no_wa_hash`: HMAC nomor WhatsApp untuk pembatasan voucher tamu; nomor mentah tidak disimpan.
- `pesanan.kelurahan`, `alamat_member.kelurahan`: tingkat wilayah kelurahan/desa untuk alamat.
- `produk.kategori`: filter kategori katalog.
- `produk_foto.berkas_kecil/berkas_sedang/berkas_besar`: varian WebP untuk optimasi tampilan.
- `pesanan_item.paket_id`: referensi paket bundling; rincian produk dan harga tetap disalin ke baris pesanan.
- `pengajuan_retur.dibuka_oleh`, `diputuskan_oleh`, `diputuskan_pada`: jejak kasus pembeli/admin dan keputusan.
- `percakapan.label_ai`, `label_koreksi`: klasifikasi pesan dan koreksi admin.

- `pesanan`, `pengguna`, `alamat_member`: nilai WhatsApp/alamat disimpan pada kolom terenkripsi; `no_wa_hash` menggunakan HMAC berbasis APP_KEY untuk pencarian tanpa menyimpan nomor mentah.
