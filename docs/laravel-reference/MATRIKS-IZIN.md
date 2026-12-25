# Matriks izin rute admin

Sumber: `routes/web.php`. Semua rute di bawah berada dalam grup `auth` + `admin.only`, kecuali login dan reset sandi.

| Kelompok/rute | Permission | Catatan |
|---|---|---|
| GET/POST `/admin/login` | Tidak ada | Harus dapat diakses sebelum autentikasi; POST dibatasi 10/menit |
| GET/POST `/admin/reset-sandi/{token}` | Tidak ada | Tautan reset berbasis token; throttle 10/menit dan 5/menit |
| POST `/admin/logout` | `auth` + `admin.only` | Keluar dari sesi terautentikasi |
| GET `/admin/berkas/{jenis}/{id}` | `auth` + `admin.only` | Berkas privat; pemeriksaan akses tambahan pada controller |
| GET `/admin`, `/admin/laporan` | `laporan.view` | Dashboard dan laporan |
| GET `/admin/notifikasi/status`, POST `/admin/notifikasi/baca` | `pesanan.view` | Data notifikasi operasional |
| GET `/admin/pesanan`, GET `/admin/pesanan/{order}` | `pesanan.view` | Daftar dan detail pesanan |
| POST `/admin/pesanan/{order}/ongkir`, `/konfirmasi`, `/resi`, `/tolak-bukti`, `/batal` | `pesanan.process` | Mutasi status pesanan |
| POST `/admin/pesanan/{order}/balas`, `/{message}/label`, `/catatan` | `chat.manage` | Percakapan dan catatan internal |
| POST `/admin/retur/{id}/keputusan`, `/admin/pesanan/{order}/buka-retur` | `retur.process` | Keputusan retur |
| GET `/admin/produk`, `/admin/produk/ekspor` | `produk.view` | Membaca dan mengekspor katalog |
| POST/PUT/DELETE `/admin/produk*`, `/admin/paket*` | `produk.manage` | Mutasi katalog dan paket |
| GET/POST `/admin/privasi*` | `privacy.manage` | Permintaan privasi |
| GET/POST `/admin/ulasan*` | `ulasan.manage` | Moderasi ulasan |
| GET/POST `/admin/voucher*` | `voucher.manage` | Pengelolaan voucher |
| GET/POST `/admin/hadiah*` | `hadiah.manage` | Hadiah dan permintaan poin |
| GET `/admin/audit` | `audit.view` | Audit log |
| GET/POST `/admin/persetujuan*`, `/admin/penyesuaian-poin*` | `approval.manage` | Persetujuan dan penyesuaian poin |
| GET/POST `/admin/akun-admin*` | `akun_admin.manage` | Khusus admin utama melalui pemberian permission |
| GET/POST `/admin/terjemahan*`, `/admin/pengaturan*`, `/admin/kunci-api*` | `pengaturan.manage` | Pengaturan sensitif; khusus admin utama |
| POST `/admin/asisten-ai` | `laporan.view` | Asisten admin berbasis ringkasan data |
| GET/POST `/admin/ganti-sandi` | Tidak ada permission spesifik | Wajib autentikasi dan `admin.only`; pengguna perlu dapat mengganti sandi sendiri |
| GET/POST `/admin/keamanan/2fa` | Tidak ada permission spesifik | Wajib autentikasi dan `admin.only`; throttle diterapkan |

## Prinsip peran
- `admin_utama`: seluruh permission operasional, termasuk `pengaturan.manage` dan `akun_admin.manage`.
- `admin`: hanya permission operasional yang diberikan; tidak boleh memperoleh pengaturan dan manajemen akun admin.
- `member`: ditolak oleh `admin.only`.
- `tamu`: ditolak oleh middleware autentikasi.

## Batas verifikasi
Matriks ini dibaca dari deklarasi route dan middleware. Tes otorisasi menyeluruh untuk setiap rute/peran belum dapat dijalankan tanpa Composer dan database; jalankan `php artisan test` pada XAMPP dan tambahkan kasus untuk tiap permission sebelum menyatakan penerimaan selesai.
