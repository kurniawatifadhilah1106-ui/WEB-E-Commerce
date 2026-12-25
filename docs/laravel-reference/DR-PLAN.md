# Rencana pemulihan bencana Toko Online

Dokumen ini adalah runbook awal untuk latihan akademik/lokal. Target waktu di bawah adalah sasaran yang diusulkan dan harus disetujui pemilik sistem sebelum dipakai sebagai SLA.

## Sasaran pemulihan yang diusulkan

- **RPO:** maksimal 24 jam bila hanya full backup harian; dapat dipersempit menjadi beberapa menit bila binary log diarsipkan terus-menerus dan diuji.
- **RTO:** maksimal 4 jam untuk pemulihan aplikasi lokal sederhana setelah host/database siap.
- **Retensi:** 30 hari backup full lokal, ditambah salinan terenkripsi terpisah; retensi binary log sekurang-kurangnya mencakup dua siklus full backup.

## Komponen yang harus diamankan

1. Dump database lengkap yang memuat routines, triggers, events, dan koordinat binary log.
2. Binary log MariaDB yang berurutan sejak koordinat backup.
3. Folder `storage/app/private` (bukti bayar, lampiran chat, retur) dan `storage/app/public` (foto produk/varian).
4. `.env` rahasia, versi PHP, Composer lockfile, source ZIP, konfigurasi Apache/PHP, `my.ini`, serta konfigurasi scheduler/queue.
5. Checksum SHA-256 untuk setiap file backup dan catatan waktu mulai/selesai.

## Prosedur pemulihan

1. Isolasi host yang gagal; jangan menjalankan aplikasi pada database yang tidak konsisten.
2. Siapkan host bersih dengan versi PHP, ekstensi, Composer, MariaDB, dan konfigurasi yang kompatibel.
3. Pulihkan full backup ke database pemulihan. Untuk latihan gunakan `toko_restore_test` dan `scripts/restore-test.ps1`.
4. Untuk titik waktu tertentu, replay binary log mulai dari file/posisi yang tercatat dalam dump sampai sebelum insiden dengan `scripts/restore-pitr-test.ps1`.
5. Pulihkan file `storage` dari backup yang waktunya cocok. Jangan mencampur file dari snapshot berbeda tanpa verifikasi.
6. Verifikasi jumlah tabel, migration status, jumlah produk/pesanan, relasi lampiran, prosedur, trigger, view, dan event scheduler.
7. Jalankan `scripts/uji-semua.bat`, smoke test checkout, login admin, 2FA, sesi member, dan API.
8. Pastikan scheduler heartbeat dan queue worker hidup; tinjau `log_galat`, `peringatan_keamanan`, dan queue failed jobs.
9. Alihkan trafik hanya setelah pemilik sistem menyetujui hasil pemeriksaan.

## Latihan simulasi dan bukti

Lakukan latihan terpisah pada database/host uji:

- Kehilangan database: restore full backup, ukur RTO, bandingkan jumlah baris dan checksum dump.
- Salah hapus/korupsi data: PITR ke waktu sebelum kejadian, verifikasi data target dan tidak ada replay setelah waktu target.
- Kehilangan disk lampiran: pulihkan storage, buka bukti bayar/chat/retur dari halaman admin.
- Kehilangan host: deploy source + `.env` + database + storage pada host bersih, lalu jalankan smoke test.

Catat tanggal, pelaksana, backup ID, rentang binlog, RPO aktual, RTO aktual, jumlah objek terverifikasi, kendala, dan tindakan korektif. Jangan menandai DR lulus sebelum latihan benar-benar dilakukan.

## Kontak dan tanggung jawab

Pemilik sistem menunjuk satu penanggung jawab database, satu penanggung jawab aplikasi, dan satu pengambil keputusan untuk persetujuan pemulihan. Simpan kontak darurat dan kredensial pemulihan di password manager organisasi, bukan di repositori atau dokumentasi publik.
