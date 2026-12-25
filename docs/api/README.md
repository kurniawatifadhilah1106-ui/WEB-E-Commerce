# REST API Toko Online v1

Base URL: `/api/v1`. Semua permintaan API membaca data menggunakan `Authorization: Bearer <API_KEY>`.

## Membuat API key

Login sebagai member, lalu kirim `POST /akun/api-key` dengan CSRF token dan JSON:

```json
{"name":"Integrasi katalog","permissions":["products.read"],"expires_at":null}
```

Token hanya ditampilkan sekali. Simpan dengan aman; database hanya menyimpan SHA-256 token. Cabut token melalui `POST /akun/api-key/{id}/cabut`.

## Endpoint

- `GET /api/v1/produk?page=1&limit=20&q=serum` — daftar produk aktif; `limit` maksimum 50.
- `GET /api/v1/pesanan` — pesanan milik pemilik API key saja.

Izin yang tersedia: `products.read`, `orders.read`. Batas awal: 60 permintaan per menit per API key. Respons error menggunakan HTTP 401, 403, 429, 422.

## Webhook keluar

Tanda tangan memakai HMAC-SHA256 dan header `X-Toko-Signature: sha256=...`. Secret webhook harus disimpan di environment dengan nama `TOKO_WEBHOOK_SECRET_{ID}`; jangan menyimpan secret polos di tabel. Jalankan `php spark webhooks:dispatch` melalui cron/Task Scheduler untuk retry eksponensial. Target webhook wajib HTTPS dan host harus dibatasi oleh konfigurasi deployment sebelum fitur diaktifkan di internet.

## Catatan keamanan

- Jangan mengaktifkan API key sebelum HTTPS dan rate-limit cache production disiapkan.
- Database user reporting tidak boleh dipakai untuk endpoint tulis.
- Jangan memasukkan API key ke Git, screenshot, atau log.
