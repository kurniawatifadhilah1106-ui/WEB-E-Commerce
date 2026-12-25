# Versioning Skema

Perubahan skema dilakukan melalui migration CodeIgniter 4 di `app/Database/Migrations` dengan timestamp dan nama kelas unik. Jangan mengedit migration yang sudah dijalankan pada database bersama; buat migration baru yang additive. Migration CI4 bukan migration Laravel dan tidak boleh dijalankan pada database produksi Laravel.

Urutan saat ini:
- `000002` skema inti pengguna, peran, produk, pesanan, audit, voucher, poin, dan sesi.
- `000003` token autentikasi dan riwayat status akun.
- `000004` modul transaksi, integrasi, AI, privasi, dan operasi.
- `000005` relasi hierarki peran dan katalog izin.
- `000006` tinjauan akses berkala dan permintaan izin.
- `000007` versi produk, penggabungan, referensi status/kurir/satuan, dan soft delete kategori.
