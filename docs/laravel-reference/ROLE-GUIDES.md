# Panduan pengguna Toko Online

Panduan ini untuk lingkungan demo. Nama menu dapat berubah mengikuti versi UI. Ambil screenshot pada setiap langkah penting sebelum laporan dikumpulkan.

## Pembeli (tamu)
1. Buka Beranda, pilih Produk, lalu buka detail produk.
2. Tambahkan produk ke Keranjang dan periksa jumlah serta subtotal.
3. Buka Checkout, isi nama, WhatsApp, alamat, wilayah, kurir, dan voucher jika ada.
4. Kirim pesanan. Simpan nomor pesanan dan tautan token; tautan tersebut bersifat rahasia.
5. Tunggu admin mengonfirmasi ongkir. Setelah total tampil, bayar dalam 24 jam.
6. Unggah bukti pembayaran. Pantau status dan percakapan melalui tautan pesanan.
7. Setelah resi dimasukkan admin, status menjadi Selesai. Tekan Pesanan Sudah Diterima untuk memulai hitung 3 hari retur.
8. Jika memenuhi syarat, ajukan retur/refund dengan video unboxing dan foto pendukung.

Screenshot: katalog, keranjang, checkout, halaman pesanan, unggah bukti, status resi, penerimaan, dan formulir retur.

## Member
1. Masuk melalui Google sesuai konfigurasi aplikasi.
2. Periksa dashboard member dan data poin.
3. Kelola alamat, klaim voucher, dan tukar poin jika memenuhi syarat.
4. Gunakan ekspor data atau ajukan penghapusan data melalui menu privasi.

Screenshot: login, dashboard, poin, voucher, alamat, ekspor/permintaan hapus.

## Admin
1. Login menggunakan akun admin yang diberikan tim.
2. Periksa dashboard, notifikasi, dan pesanan yang menunggu tindakan.
3. Konfirmasi ongkir secara manual; sistem memberi pembeli waktu 24 jam untuk membayar.
4. Periksa bukti pembayaran. Tolak dengan alasan bila tidak sesuai atau konfirmasi pembayaran bila valid.
5. Setelah konfirmasi bayar, stok dikurangi oleh prosedur SQL. Proses pengemasan dan masukkan resi.
6. Tanggapi pesan, retur, ulasan, dan tugas sesuai permission yang diberikan.

Screenshot: dashboard, daftar/detail pesanan, konfirmasi ongkir, verifikasi bukti, stok, resi, chat, retur.

## Admin utama
Selain alur admin, admin utama dapat mengelola pengaturan toko, terjemahan, akun admin, dan kunci API. Lengkapi data brand resmi sebelum rilis. Aktifkan 2FA dan gunakan sandi unik.

Screenshot: pengaturan, data brand, terjemahan, akun admin, audit, dan 2FA.

## Aturan bisnis yang tidak boleh diubah
Stok berkurang hanya saat Konfirmasi Bayar; pembeli hanya dapat membatalkan saat Menunggu Ongkir atau Menunggu Pembayaran; status Selesai berarti resi sudah diinput; retur reguler dihitung 3 hari sejak pembeli menekan Pesanan Sudah Diterima; ongkir dikonfirmasi manual; tidak ada email, push, atau payment gateway otomatis.
