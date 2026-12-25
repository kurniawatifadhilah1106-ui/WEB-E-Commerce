# Webhook keluar Toko Online

Admin Utama dapat menambahkan endpoint pada Pengaturan Toko. URL wajib HTTPS dan pemeriksaan awal menolak host lokal, alamat IP privat/khusus, serta nama host yang tidak dapat diresolusikan ke alamat publik. Pemeriksaan yang sama diulang oleh worker sebelum setiap pengiriman; redirect HTTP dinonaktifkan.

Peristiwa yang tersedia:

- `pesanan.dibuat`
- `pesanan.dibayar`
- `pesanan.dikirim`
- `pesanan.dibatalkan`

Payload hanya berisi nomor pesanan, status, total (jika relevan), resi (jika dikirim), alasan pembatalan (jika dibatalkan), dan waktu kejadian. Nama pembeli, nomor WhatsApp, alamat, token pesanan, serta lampiran tidak dikirim.

Setiap endpoint memiliki secret acak yang disimpan terenkripsi. Secret mentah ditampilkan satu kali ketika endpoint dibuat. Header yang dikirim:

- `X-Toko-Event`: nama peristiwa.
- `X-Toko-Timestamp`: Unix timestamp.
- `X-Toko-Signature`: `sha256=` diikuti HMAC-SHA256 dari `timestamp + "." + raw_body`.
- `X-Toko-Delivery`: ID pengiriman untuk deduplikasi penerima.

Worker mengirim maksimal lima percobaan dengan jeda 30 detik, 2 menit, 10 menit, dan 30 menit. Status, kode respons, jumlah percobaan, dan galat terakhir disimpan pada `webhook_delivery`. Endpoint dapat dinonaktifkan kapan saja. Jalankan `run-local.bat` agar server, scheduler, dan queue worker berjalan bersama; atau jalankan `php artisan queue:work --tries=5 --timeout=30` secara terpisah.

Catatan: endpoint HTTPS tetap harus dikelola oleh penerima dengan memverifikasi tanda tangan, membatasi umur timestamp, dan menyimpan ID delivery yang sudah diproses agar pengiriman ulang tidak menggandakan aksi.
