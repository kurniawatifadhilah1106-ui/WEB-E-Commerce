# Versi API

- `GET /api/v1/produk` dan `GET /api/v1/pesanan` dipertahankan untuk klien versi 1.
- `GET /api/v2/produk` dan `GET /api/v2/pesanan` tersedia sebagai rute versi 2 dengan kontrak respons yang sama pada rilis awal.
- Autentikasi memakai `Authorization: Bearer <API_KEY>`; izin dibatasi per kunci.
- Kode respons: 200 berhasil, 401 kunci tidak ada/tidak valid, 403 izin tidak cukup, 429 batas laju tercapai.
- Perubahan kontrak yang merusak tidak boleh diterapkan pada v1. Tambahkan uji kontrak sebelum mengubah struktur respons.

Contoh:

```bash
curl -H "Authorization: Bearer sk_live_REDACTED" http://localhost:8080/api/v2/produk
```

Kunci contoh sengaja disamarkan. Jangan masukkan kunci nyata ke dokumentasi atau Git.

## Membuat pesanan

`POST /api/v1/pesanan` dan `POST /api/v2/pesanan` memerlukan izin `orders.create` dan field body `idempotency_key` yang unik per pengguna.

```json
{
  "name": "Nama Pembeli",
  "phone": "081234567890",
  "address": "Alamat pengiriman",
  "province": "Lampung",
  "city": "Bandar Lampung",
  "district": "Kedaton",
  "courier": "REG",
  "idempotency_key": "checkout-2026-unique-0001",
  "items": [{"product_id": 1, "quantity": 2}]
}
```

Kunci idempotensi di-hash dan disimpan per pengguna. Permintaan ulang dengan kunci yang sama mengembalikan pesanan yang sama, bukan membuat pesanan baru. Stok dikunci dan direservasi melalui transaksi MySQL.
