# Daftar periksa tinjauan kode silang

## Keamanan
- [ ] Validasi input dan otorisasi dilakukan di server.
- [ ] Tidak ada `create($request->all())` atau mass assignment tanpa whitelist.
- [ ] Jalur pembeli memiliki rate limit.
- [ ] Token pesanan dan file privat tidak dapat ditebak/diakses tanpa otorisasi.
- [ ] Rahasia tidak masuk Git, log, fixture, atau screenshot.
- [ ] Permission admin sesuai peran dan prinsip least privilege.

## SQL
- [ ] Trigger, procedure, view, event, dan transaksi ada sebagai SQL asli di migration.
- [ ] Perubahan skema memakai migration baru bernomor lanjut.
- [ ] Indeks cocok dengan query; bukti EXPLAIN disimpan.
- [ ] Backup/restore dan PITR dilakukan di database uji.
- [ ] Uji konkurensi tidak menghasilkan stok negatif atau proses ganda.

## Pengujian
- [ ] `php artisan test` lulus pada database `toko_test`.
- [ ] Skenario sukses dan gagal untuk alur utama tersedia.
- [ ] API, AI registry, otorisasi, dan rate limit diuji.
- [ ] Tidak ada klaim hasil uji yang belum dijalankan.

## Gaya kode
- [ ] `php -l` untuk file PHP yang berubah.
- [ ] Controller mudah dibaca dan method tidak terlalu besar.
- [ ] Pesan pengguna konsisten dan dapat diterjemahkan.
- [ ] Dokumentasi perubahan dan cara uji diperbarui.

Reviewer: __________  Tanggal: __________  Temuan: __________
