# Pengujian dan demo

1. `php artisan test` — smoke test HTTP.
2. `php artisan migrate:fresh --seed` pada database uji.
3. Jalankan `database/sql/tes_objek_sql.sql` di phpMyAdmin.
4. Checkout satu produk dan pastikan stok tidak berubah.
5. Admin mengirim ongkir; status menjadi `menunggu_pembayaran` dan tenggat 24 jam dibuat.
6. Pembeli mengunggah bukti; status menjadi `menunggu_konfirmasi` dan tenggat berhenti.
7. Admin menjalankan konfirmasi; procedure SQL mengurangi stok dan mencatat mutasi.
8. Admin memasukkan resi; status menjadi `selesai`, tanggal resi disimpan, poin member dihitung.
9. Batalkan pesanan belum bayar; pastikan stok tidak berubah dan kuota voucher kembali.
10. Uji lima login admin gagal, lalu uji 2FA dengan authenticator. Pastikan kegagalan kode 2FA juga menaikkan `gagal_login`, tercatat pada `riwayat_masuk`, dan percobaan kelima mengunci akun 15 menit. Uji bahwa login berhasil setelah masa kunci berakhir mengatur ulang penghitung menjadi nol.
11. Jalankan scheduler lokal `php artisan schedule:work` dan queue worker `php artisan queue:work --tries=5 --timeout=30` untuk uji tenggat dan pekerjaan berkala.
12. Uji ekspor CSV/XLSX/cetak, favorit laporan, evaluasi AI, riwayat versi master, log aktivitas, pengarsipan, dan peringatan keamanan.
13. Jalankan `scripts/backup-mysql.bat`, verifikasi SHA-256, lalu restore ke `toko_restore_test` dengan `scripts/restore-test.ps1`.
14. Aktifkan binary log MariaDB dan uji replay PITR hanya ke `toko_restore_test` menggunakan `scripts/restore-pitr-test.ps1`.

Runtime integration test belum dijalankan pada mesin pembuat paket karena Composer tidak tersedia di lingkungan pembuatan ZIP. Jalankan langkah di atas setelah `composer install` di laptop.

## Upload video retur sampai 500 MB

Di `php.ini` XAMPP, sesuaikan batas berikut sebelum menguji video besar:

```ini
upload_max_filesize=512M
post_max_size=520M
max_execution_time=300
max_input_time=300
memory_limit=512M
```

Restart Apache setelah mengubah `php.ini`. Pengaturan PHP ini hanya untuk lokal; hosting publik harus ditinjau lagi.

## Pengujian alur tambahan

12. Buat paket bundling dari menu Admin → Paket Bundling. Tambahkan satu produk yang sama sebagai pembelian langsung dan komponen paket. Checkout gabungan, lalu konfirmasi bayar. Pastikan procedure mengurangi stok berdasarkan total gabungan dan tidak membuat stok negatif.
13. Buat voucher member-only, klaim dari akun member, pakai di checkout, lalu batalkan pesanan. Pastikan kuota dan status klaim dikembalikan. Ulangi dengan voucher khusus satu produk dan pembatasan per nomor WA tamu.
14. Uji refund di bawah ambang persetujuan dan di atas ambang. Untuk nilai di atas ambang, admin yang mengajukan tidak boleh menyetujui sendiri; admin kedua harus memutuskan.
15. Buat API key dari Pengaturan Toko, salin satu kali, uji `GET /api/v1/produk` dan `POST /api/v1/pesanan/cek`, lalu nonaktifkan key dan pastikan request berikutnya ditolak.
16. Kirim pesan pembeli yang berisi kata ongkir/bukti bayar/retur. Periksa label otomatis dan koreksi label oleh admin.
17. Uji tautan reset admin: token berlaku 30 menit, hanya satu kali, dan tidak dapat digunakan ulang.
18. Buat paket bundling lalu ubah komposisinya. Pastikan pesanan lama tetap menyimpan nama produk dan harga snapshot.

19. Setelah pesanan berstatus selesai, tekan Pesanan Sudah Diterima, kirim rating untuk setiap produk, pastikan ulasan belum tampil publik sebelum moderasi, lalu setujui/tolak dari Admin → Moderasi Ulasan.

20. Login sebagai member, ekspor data JSON, ajukan penghapusan dengan mengetik HAPUS, proses dari Admin Utama → Permintaan Privasi, lalu pastikan akun dinonaktifkan, identitas pesanan dianonimkan, lampiran dihapus, dan catatan transaksi non-identitas tetap ada.

21. Pada checkout, pilih provinsi → kabupaten/kota → kecamatan → kelurahan/desa. Pastikan kode pos terisi otomatis jika data tersedia; putuskan koneksi API dan pastikan alamat tetap dapat diisi manual.
22. Ajukan retur/refund dengan video unboxing dan foto pendukung; pastikan kedua file wajib diterima dan muncul pada halaman admin.

23. Buat penyesuaian poin di bawah dan di atas ambang. Penyesuaian di atas ambang harus masuk daftar Persetujuan, tidak boleh disetujui oleh admin pengaju, dan harus menambah/mengurangi poin hanya setelah admin kedua memutuskan.
24. Uji hadiah voucher: buat hadiah poin bertipe voucher, ajukan tukar dari member, setujui admin, pastikan voucher masuk akun member dan kuota voucher bertambah satu. Uji percakapan member-admin pada permintaan tersebut.

25. Lakukan checkout dua kali dari dua tab dengan nonce yang sama. Hanya satu pesanan boleh tercipta; submit kedua harus ditolak.
26. Tolak bukti bayar, ajukan banding dalam 24 jam, pastikan status kembali ke antrean konfirmasi dan tidak dibatalkan otomatis; tanpa banding, scheduler harus membatalkan setelah tenggat.
27. Gunakan poin pesanan sebagian, lalu uji refund. Jika saldo tidak cukup untuk menarik kembali poin yang sudah terpakai, persetujuan refund harus gagal aman; pulihkan saldo melalui penyesuaian poin yang disetujui admin lain, lalu ulangi keputusan refund.


28. Input resi untuk pesanan berstatus Dikemas. Pastikan kurir J&T/MGM Express yang dipilih saat checkout tetap tercatat, status berubah menjadi Selesai/dikirim, riwayat status bertambah, notifikasi member muncul, dan poin diberikan satu kali. Kirim ulang form resi untuk pesanan yang sama harus ditolak.
29. Ajukan dua permintaan tukar hadiah yang sama secara berurutan dari dua tab. Pastikan hanya satu permintaan menunggu per hadiah dan saldo/stok diperiksa kembali ketika admin menyetujui.

## Tes otomatis

Jalankan `php artisan test`. Database harus `toko_test` sesuai `.env.testing`. Suite dan migrasi memakai fitur MySQL/MariaDB (procedure, trigger, event, view); jangan menggantinya dengan SQLite.

Cakupan utama:

- `BuyerThrottleTest`: 10 permintaan pertama cek pesanan diterima, permintaan ke-11 mendapat 429.
- `BuyerOrderAuthorizationTest`: halaman pesanan pembeli menolak ID angka.
- `MassAssignmentTest`: model memakai whitelist `fillable`, kolom seperti `totp_secret` dan `peran` tidak dapat diisi lewat form.
- `ApiContractTest`: kunci hilang atau salah ditolak (401, JSON), struktur paginasi, header `X-API-Version: 1`, dan kuota harian (429).
- `AiFunctionRegistryTest`: fungsi di luar daftar, parameter ekstra, nomor pesanan tidak valid, dan ID member tidak valid ditolak.
- `MemberScopedOrderViewTest`: migrasi membuat `fn_sesi_pengguna()` dan view `v_member_pesanan_sesi`, dan sesi NULL tidak mengembalikan baris.
- `AdminRoutePermissionCoverageTest`: rute bisnis admin memakai `admin.only` dan permission eksplisit; login, reset sandi, ganti sandi, 2FA, dan logout adalah pengecualian autentikasi.
- Tes alur pembayaran (procedure konfirmasi bayar) dan tes 2FA/TOTP.

Uji isolasi view member: jalankan `database/sql/member_view_isolation_test.sql` pada koneksi terpisah untuk dua member dan sesi NULL. Jalankan `scripts/uji-semua.bat` untuk lint dan suite otomatis dengan guard database `toko_test`.

### Penjadwal manual

`php artisan toko:jalankan-jadwal --sekarang` menjalankan pembatalan otomatis, pengingat pesan 30 menit, penghapusan lampiran, pemberitahuan akhir retur, dan pemrosesan poin kedaluwarsa satu kali. Gunakan database uji terlebih dahulu; jalankan dengan `--help` untuk opsi lain.
