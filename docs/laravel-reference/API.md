# Dokumentasi API v1

Base path: `/api/v1`. Endpoint API menggunakan Bearer API key yang dibuat oleh admin utama. Batas umum rute adalah 60 permintaan per menit; setiap key juga memiliki kuota harian tersendiri.

## GET `/api/v1/produk`

Header: `Authorization: Bearer <API_KEY>`.

Respons sukses `200` memakai bentuk:

```json
{
  "data": {
    "current_page": 1,
    "data": [{"id": 1, "slug": "produk", "nama_id": "Nama", "nama_en": "Name", "harga": 10000, "harga_diskon": null, "stok": 5, "preorder": false}],
    "last_page": 1,
    "per_page": 20,
    "total": 1
  }
}
```

Header versi sukses: `X-API-Version: 1`. Parameter paginasi Laravel `page` dapat dipakai.

## POST `/api/v1/pesanan/cek`

Header Bearer sama. JSON body: `{"nomor":"ORD-YYMMDD-ABCDE","no_wa":"08xxxxxxxxxx"}`. Respons sukses hanya menampilkan nomor, status, total, kurir, dan resi.

## Kode status

- `401`: Bearer key tidak ada/tidak valid.
- `404`: pesanan tidak cocok dengan nomor dan hash WhatsApp.
- `422`: validasi body gagal.
- `429`: kuota harian API key atau throttle rute terlampaui.

Jangan mengirim API key melalui query string atau membagikannya di screenshot.

## Kepemilikan API key dan kuota

Admin utama menerbitkan key untuk satu member aktif. Endpoint cek pesanan hanya mengembalikan pesanan milik member pemilik key; nomor pesanan dan hash WhatsApp tetap harus cocok. Kuota disimpan secara atomik per key dan tanggal pada `api_kuota_harian`, sehingga dua request bersamaan tidak dapat melewati batas harian. Key mentah hanya ditampilkan sekali saat dibuat; database menyimpan SHA-256.
