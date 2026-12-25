# Anonimisasi dan penghapusan data pribadi (fitur 113)

Dijalankan lewat `POST /akun/privasi/hapus-data`. Alurnya: `PersonalDataEraser` mencatat nama berkas pengguna, memanggil `sp_anonimisasi_pengguna`, lalu menghapus berkas fisik hanya bila prosedur berhasil.

## Yang dihapus atau dianonimkan
- Akun: nama, email diganti nilai pengganti; username, nomor WA, rahasia 2FA dikosongkan; kata sandi diganti acak; akun dinonaktifkan.
- Dihapus: alamat, keranjang, pesanan berulang, sesi, perangkat tepercaya, token (sandi, surel, tautan masuk), kode pemulihan 2FA, identitas Google, peran, data terenkripsi, kunci API, webhook, laporan favorit dan terjadwal, preferensi, notifikasi, aktivitas, antrean pekerjaan, ringkasan dan vektor AI, berkas dan versinya (baris dan file fisik), video unboxing, permintaan ekspor.
- Antrean surel (`email_outbox`) dan riwayat masuk, termasuk percobaan gagal dengan email atau username yang sama.
- Pesanan: nama, nomor WA, alamat, wilayah, kode pos, catatan diganti penanda. Total dan item tetap.
- Komentar pesanan: isi diganti `[komentar dihapus]`.

## Yang dipertahankan
- Catatan keuangan dan item pesanan, agar laporan tetap benar.
- Log audit. Log ini immutable dan berantai hash, jadi tidak boleh memuat data pribadi: sejak migrasi 026 trigger hanya mencatat id, peran, status aktif, dan penanda "email/nama diubah".
- Permintaan penghapusan itu sendiri (hanya id dan waktu).

## Batasan
- Log audit yang ditulis sebelum migrasi 026 di basis data lama sudah memuat email dan nama asli dan tidak dapat diubah. Gunakan basis data baru.
- Bukti pembayaran yang diunggah ke pesanan dianggap dokumen keuangan dan tidak dihapus.
