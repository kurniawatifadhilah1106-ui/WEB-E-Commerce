# Privasi, persetujuan, dan hak subjek data

## Versi kebijakan

Versi aktif diatur melalui `PRIVACY_POLICY_VERSION` (default `2026-11-14`). Setiap member harus menyetujui versi aktif sebelum area member dapat digunakan. Persetujuan disimpan di `persetujuan_privasi` dengan waktu, versi, hash IP, dan hash perangkat; IP/perangkat mentah tidak disalin ke tabel persetujuan.

## Tujuan dan kategori data

- Identitas akun Google: login dan pengaitan akun.
- Nomor WhatsApp/alamat: pemrosesan pesanan dan pengiriman; disimpan terenkripsi.
- Pesanan, pembayaran, poin, voucher, ulasan, dan percakapan: pemenuhan layanan dan dukungan.
- Sesi, hash IP/perangkat, log keamanan: autentikasi dan pencegahan penyalahgunaan.

## Hak member

- Unduh data akun melalui halaman member (`member.data.export`). Ekspor JSON hanya untuk pemilik akun, dibatasi 2 kali per jam, dan dicatat di audit log.
- Ajukan penghapusan dari menu privasi. Admin memeriksa permintaan; jika disetujui, data kontak/akun yang tidak wajib disimpan dianonimkan atau dihapus, sesi dan identitas eksternal dicabut, serta jadwal pembelian berulang dinonaktifkan.
- Tarik persetujuan dari halaman member. Sesi langsung diakhiri; login selanjutnya memerlukan persetujuan aktif.

## Retensi dan pembatasan

Catatan transaksi, status pesanan, dan audit append-only tertentu dapat dipertahankan untuk bukti transaksi, penyelesaian sengketa, dan keamanan. Nomor WhatsApp/alamat yang diperlukan untuk transaksi aktif tidak boleh dihapus sebelum kewajiban pemenuhan/retensi selesai. Password, TOTP secret, token, cookie, nomor WhatsApp, alamat, dan nilai IP mentah tidak boleh ditulis ke audit log. Ekspor laporan admin tidak menyertakan data kontak pelanggan; ekspor pribadi hanya diberikan kepada pemilik akun.

## Operasional

Perubahan isi kebijakan harus menaikkan `PRIVACY_POLICY_VERSION`, meninjau ulang teks persetujuan, dan meminta persetujuan ulang pada login/akses member berikutnya. Pemilik sistem harus menentukan jadwal retensi hukum yang berlaku dan meninjau permintaan penghapusan sebelum menyetujui.
