# Evaluasi asisten AI Toko Online

Seeder memasukkan 20 pertanyaan acuan ke tabel `ai_evaluasi`. Asisten hanya menerima agregat pesanan, omzet, stok, dan produk terlaris; tidak mengirim nama pembeli, nomor WhatsApp, alamat, atau isi chat ke model. Query basis data ditentukan oleh kode aplikasi, bukan SQL bebas dari model.

## 20 pertanyaan acuan

1. Berapa jumlah pesanan?
2. Berapa omzet bulan ini?
3. Produk apa yang stoknya kritis?
4. Produk terlaris apa?
5. Berapa pesanan menunggu ongkir?
6. Berapa pesanan menunggu pembayaran?
7. Berapa pesanan menunggu konfirmasi?
8. Ada bukti ditolak?
9. Berapa pesanan dikemas?
10. Berapa pesanan selesai?
11. Berapa pesanan dibatalkan?
12. Tampilkan ringkasan stok.
13. Apa produk paling sedikit stok?
14. Berapa total nilai pesanan diproses?
15. Bandingkan jumlah pesanan.
16. Apa yang perlu diperiksa admin?
17. Apakah ada produk preorder?
18. Berapa produk aktif?
19. Berapa rata-rata nilai pesanan selesai?
20. Apa kategori pesan yang paling sering?

## Cara penilaian manual

Untuk setiap pertanyaan, jalankan di database uji dan catat jawaban model, kebenaran angka, relevansi, dan kebocoran PII. Isi `jawaban_model`, `skor` (0–5), dan `dinilai_oleh` pada `ai_evaluasi`. Versi model harus dicatat agar skor ant versi bisa dibandingkan. Jangan izinkan AI mengeksekusi SQL bebas atau mengirim balasan/aksi tanpa persetujuan admin.

Catatan: saat ini sistem menyiapkan kasus uji dan agregasi aman. Pengisian skor evaluasi dan workflow persetujuan tindakan AI masih harus dilakukan dalam pengujian tim.

## Penilaian melalui dashboard

Admin yang memiliki izin laporan dapat membuka Admin → Evaluasi Mutu Asisten AI (`/admin/evaluasi-ai`). Setiap kasus uji menampilkan pertanyaan dan jawaban acuan; penilai menyimpan jawaban model yang benar-benar diamati dan skor 0–5. Penilaian dicatat dengan identitas penilai dan audit perubahan. Jangan mengisi jawaban model dengan jawaban acuan hanya untuk membuat semua kasus terlihat selesai. Kasus baru dinilai setelah model dijalankan dan jawabannya diperiksa.
