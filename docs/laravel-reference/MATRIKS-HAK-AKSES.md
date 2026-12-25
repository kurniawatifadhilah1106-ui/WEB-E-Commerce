# Matriks hak akses aplikasi

Matriks implementasi yang saat ini terdaftar di `izin` dan middleware `permission:kode`:

| Kemampuan | Admin | Admin utama | Member | Tamu |
|---|---:|---:|---:|---:|
| Lihat pesanan admin (`pesanan.view`) | Ya | Ya (warisan admin) | Tidak | Tidak |
| Proses ongkir/bukti/resi (`pesanan.process`) | Ya | Ya (warisan admin) | Tidak | Tidak |
| Kelola produk (`produk.manage`) | Ya | Ya (warisan admin) | Tidak | Tidak |
| Lihat produk admin (`produk.view`) | Ya | Ya (warisan admin) | Tidak | Tidak |
| Kelola voucher (`voucher.manage`) | Ya | Ya (warisan admin) | Tidak | Tidak |
| Kelola hadiah (`hadiah.manage`) | Ya | Ya (warisan admin) | Tidak | Tidak |
| Kelola ulasan (`ulasan.manage`) | Ya | Ya (warisan admin) | Tidak | Tidak |
| Proses retur (`retur.process`) | Ya | Ya (warisan admin) | Tidak | Tidak |
| Kelola persetujuan (`approval.manage`) | Ya | Ya (warisan admin) | Tidak | Tidak |
| Kelola chat (`chat.manage`) | Ya | Ya (warisan admin) | Tidak | Tidak |
| Lihat laporan/AI (`laporan.view`) | Ya | Ya (warisan admin) | Tidak | Tidak |
| Lihat audit (`audit.view`) | Ya | Ya (warisan admin) | Tidak | Tidak |
| Kelola pengaturan/terjemahan (`pengaturan.manage`) | Tidak | Ya | Tidak | Tidak |
| Kelola akun admin (`akun_admin.manage`) | Tidak | Ya | Tidak | Tidak |
| Area member | Tidak | Tidak | Ya (akun sendiri difilter controller) | Tidak |
| Katalog/checkout/cek pesanan token | Tidak perlu login | Tidak perlu login | Ya | Ya |

Role `admin_utama` mewarisi role `admin` melalui `peran.induk_id`. `pengguna_peran.berlaku_sampai` diperiksa middleware dan role kedaluwarsa tidak memberi izin. Sebagian pengamanan tingkat tinggi masih berupa pemeriksaan `peran` di controller. Tabel ini perlu dicocokkan dengan hasil pengujian izin per peran sebelum dianggap final.

## Bukti uji yang harus dilampirkan

- Admin dengan izin: 200 pada route yang diizinkan.
- Admin tanpa izin: 403 pada route yang tidak diizinkan.
- Admin utama: memperoleh izin admin melalui pewarisan dan izin pengaturan sendiri.
- Role sementara kedaluwarsa: 403.
- Member/tamu: 403 pada route admin.

Tes positif/negatif database tersebut belum dijalankan pada server uji.
