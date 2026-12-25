# Dokumentasi API Toko Online

Dibuat otomatis dari `docs/api/contract.json` oleh `scripts/gen_api_contract.py`. Kontrak yang sama dijalankan sebagai contoh dan sebagai uji (`tests/api/contract_runner.py`), sehingga dokumen sama dengan perilaku sebenarnya.

**Autentikasi:** header `Authorization: Bearer sk_live_...` (kunci dibuat di halaman Keamanan akun; hanya hash yang disimpan). **Batas laju:** 60 permintaan per menit per kunci (env toko.apiRateLimit); melebihi batas: HTTP 429 dengan header Retry-After.

## Versi

- **v1**: Bentuk asli: {"data","meta"}, nama kolom Indonesia, nilai angka dari basis data dapat berupa string.
- **v2**: Bentuk baru: {"api_version","items"/"item"/"order","pagination"}, nama kolom Inggris, angka bertipe integer. v1 tetap berfungsi tanpa perubahan.

## Endpoint

### `GET /api/v1/produk?limit=2` (v1.produk.list)

Daftar produk aktif (limit 1-50, page).

Kunci: `read`. Status yang diharapkan: **200**.

```bash
curl "$BASE/api/v1/produk?limit=2" -H "Authorization: Bearer $API_KEY"
```

Bentuk jawaban:

```json
{
 "data": {
  "$array": {
   "id": "int|string",
   "nama": "string",
   "slug": "string",
   "deskripsi": "string|null",
   "harga": "int|string",
   "harga_diskon": "int|string|null",
   "stok": "int|string"
  }
 },
 "meta": {
  "page": "int",
  "limit": "int",
  "total": "int",
  "version": "string"
 }
}
```

### `GET /api/v1/produk/{{product_id}}` (v1.produk.show)

Satu produk.

Kunci: `read`. Status yang diharapkan: **200**.

```bash
curl "$BASE/api/v1/produk/{{product_id}}" -H "Authorization: Bearer $API_KEY"
```

Bentuk jawaban:

```json
{
 "data": {
  "id": "int|string",
  "nama": "string",
  "slug": "string",
  "deskripsi": "string|null",
  "harga": "int|string",
  "harga_diskon": "int|string|null",
  "stok": "int|string"
 },
 "meta": {
  "version": "string"
 }
}
```

### `GET /api/v1/produk/99999999` (v1.produk.notfound)

Produk tidak ada.

Kunci: `read`. Status yang diharapkan: **404**.

```bash
curl "$BASE/api/v1/produk/99999999" -H "Authorization: Bearer $API_KEY"
```

Bentuk jawaban:

```json
{
 "error": "string",
 "message": "string"
}
```

### `GET /api/v1/pesanan` (v1.pesanan.list)

Pesanan milik pemilik kunci.

Kunci: `read`. Status yang diharapkan: **200**.

```bash
curl "$BASE/api/v1/pesanan" -H "Authorization: Bearer $API_KEY"
```

Bentuk jawaban:

```json
{
 "data": {
  "$array": {
   "id": "int|string",
   "nomor_pesanan": "string",
   "status": "string",
   "total": "int|string",
   "created_at": "string"
  }
 },
 "meta": {
  "version": "string"
 }
}
```

### `GET /api/v1/pesanan/{{order_number}}` (v1.pesanan.show)

Satu pesanan milik pemilik kunci.

Kunci: `read`. Status yang diharapkan: **200**.

```bash
curl "$BASE/api/v1/pesanan/{{order_number}}" -H "Authorization: Bearer $API_KEY"
```

Bentuk jawaban:

```json
{
 "data": {
  "id": "int|string",
  "nomor_pesanan": "string",
  "status": "string",
  "total": "int|string",
  "created_at": "string",
  "rincian": {
   "$array": {
    "produk_id": "int|string",
    "nama_produk": "string",
    "harga_satuan": "int|string",
    "jumlah": "int|string",
    "subtotal": "int|string"
   }
  }
 },
 "meta": {
  "version": "string"
 }
}
```

### `GET /api/v1/pesanan/ORD-TIDAK-ADA` (v1.pesanan.notfound)

Pesanan tidak ada atau bukan milik pemilik kunci.

Kunci: `read`. Status yang diharapkan: **404**.

```bash
curl "$BASE/api/v1/pesanan/ORD-TIDAK-ADA" -H "Authorization: Bearer $API_KEY"
```

Bentuk jawaban:

```json
{
 "error": "string",
 "message": "string"
}
```

### `POST /api/v1/pesanan` (v1.pesanan.create)

Membuat pesanan (idempotensi lewat idempotency_key).

Kunci: `write`. Status yang diharapkan: **201**.

```bash
curl -X POST "$BASE/api/v1/pesanan" -H "Authorization: Bearer $API_KEY" -H "Content-Type: application/json" -d '{"name": "Budi Contoh", "phone": "081234567890", "address": "Jl. Contoh 1", "province": "Lampung", "city": "Bandar Lampung", "district": "Kedaton", "courier": "{{courier}}", "idempotency_key": "{{idem}}", "items": [{"product_id": "{{product_id}}", "quantity": 1}]}'
```

Bentuk jawaban:

```json
{
 "data": {
  "id": "int",
  "nomor": "string",
  "status": "string",
  "subtotal": "int",
  "total": "int",
  "batas_pembayaran": "string"
 },
 "idempotent": "bool",
 "version": "string"
}
```

### `POST /api/v1/pesanan` (v1.pesanan.badjson)

Isi bukan JSON.

Kunci: `write`. Status yang diharapkan: **400**.

```bash
curl -X POST "$BASE/api/v1/pesanan" -H "Authorization: Bearer $API_KEY" -H "Content-Type: application/json" -d '{bukan json'
```

Bentuk jawaban:

```json
{
 "error": "string",
 "message": "string"
}
```

### `POST /api/v1/pesanan` (v1.pesanan.invalid)

Data tidak lengkap.

Kunci: `write`. Status yang diharapkan: **422**.

```bash
curl -X POST "$BASE/api/v1/pesanan" -H "Authorization: Bearer $API_KEY" -H "Content-Type: application/json" -d '{"name": "x"}'
```

Bentuk jawaban:

```json
{
 "error": "string"
}
```

### `GET /api/v1/produk` (v1.nokey)

Tanpa kunci API.

Kunci: `none`. Status yang diharapkan: **401**.

```bash
curl "$BASE/api/v1/produk"
```

Bentuk jawaban:

```json
{
 "error": "string",
 "message": "string"
}
```

### `POST /api/v1/pesanan` (v1.forbidden)

Kunci tidak punya izin orders.create.

Kunci: `read`. Status yang diharapkan: **403**.

```bash
curl -X POST "$BASE/api/v1/pesanan" -H "Authorization: Bearer $API_KEY" -H "Content-Type: application/json" -d '{"name": "Budi Contoh", "phone": "081234567890", "address": "Jl. Contoh 1", "province": "Lampung", "city": "Bandar Lampung", "district": "Kedaton", "courier": "{{courier}}", "idempotency_key": "{{idem}}", "items": [{"product_id": "{{product_id}}", "quantity": 1}]}'
```

Bentuk jawaban:

```json
{
 "error": "string",
 "message": "string"
}
```

### `GET /api/v2/produk?limit=2` (v2.produk.list)

Daftar produk aktif (limit 1-50, page).

Kunci: `read`. Status yang diharapkan: **200**.

```bash
curl "$BASE/api/v2/produk?limit=2" -H "Authorization: Bearer $API_KEY"
```

Bentuk jawaban:

```json
{
 "api_version": "string",
 "items": {
  "$array": {
   "id": "int",
   "name": "string",
   "slug": "string",
   "description": "string|null",
   "price": "int",
   "discount_price": "int|null",
   "stock": "int"
  }
 },
 "pagination": {
  "page": "int",
  "per_page": "int",
  "total": "int"
 }
}
```

### `GET /api/v2/produk/{{product_id}}` (v2.produk.show)

Satu produk.

Kunci: `read`. Status yang diharapkan: **200**.

```bash
curl "$BASE/api/v2/produk/{{product_id}}" -H "Authorization: Bearer $API_KEY"
```

Bentuk jawaban:

```json
{
 "api_version": "string",
 "item": {
  "id": "int",
  "name": "string",
  "slug": "string",
  "description": "string|null",
  "price": "int",
  "discount_price": "int|null",
  "stock": "int"
 }
}
```

### `GET /api/v2/produk/99999999` (v2.produk.notfound)

Produk tidak ada.

Kunci: `read`. Status yang diharapkan: **404**.

```bash
curl "$BASE/api/v2/produk/99999999" -H "Authorization: Bearer $API_KEY"
```

Bentuk jawaban:

```json
{
 "error": "string",
 "message": "string"
}
```

### `GET /api/v2/pesanan` (v2.pesanan.list)

Pesanan milik pemilik kunci.

Kunci: `read`. Status yang diharapkan: **200**.

```bash
curl "$BASE/api/v2/pesanan" -H "Authorization: Bearer $API_KEY"
```

Bentuk jawaban:

```json
{
 "api_version": "string",
 "items": {
  "$array": {
   "id": "int",
   "order_number": "string",
   "status": "string",
   "total": "int",
   "created_at": "string"
  }
 }
}
```

### `GET /api/v2/pesanan/{{order_number}}` (v2.pesanan.show)

Satu pesanan milik pemilik kunci.

Kunci: `read`. Status yang diharapkan: **200**.

```bash
curl "$BASE/api/v2/pesanan/{{order_number}}" -H "Authorization: Bearer $API_KEY"
```

Bentuk jawaban:

```json
{
 "api_version": "string",
 "item": {
  "id": "int",
  "order_number": "string",
  "status": "string",
  "total": "int",
  "created_at": "string",
  "lines": {
   "$array": {
    "product_id": "int",
    "name": "string",
    "unit_price": "int",
    "quantity": "int",
    "subtotal": "int"
   }
  }
 }
}
```

### `GET /api/v2/pesanan/ORD-TIDAK-ADA` (v2.pesanan.notfound)

Pesanan tidak ada atau bukan milik pemilik kunci.

Kunci: `read`. Status yang diharapkan: **404**.

```bash
curl "$BASE/api/v2/pesanan/ORD-TIDAK-ADA" -H "Authorization: Bearer $API_KEY"
```

Bentuk jawaban:

```json
{
 "error": "string",
 "message": "string"
}
```

### `POST /api/v2/pesanan` (v2.pesanan.create)

Membuat pesanan (idempotensi lewat idempotency_key).

Kunci: `write`. Status yang diharapkan: **201**.

```bash
curl -X POST "$BASE/api/v2/pesanan" -H "Authorization: Bearer $API_KEY" -H "Content-Type: application/json" -d '{"name": "Budi Contoh", "phone": "081234567890", "address": "Jl. Contoh 1", "province": "Lampung", "city": "Bandar Lampung", "district": "Kedaton", "courier": "{{courier}}", "idempotency_key": "{{idem}}", "items": [{"product_id": "{{product_id}}", "quantity": 1}]}'
```

Bentuk jawaban:

```json
{
 "api_version": "string",
 "order": {
  "id": "int",
  "nomor": "string",
  "status": "string",
  "subtotal": "int",
  "total": "int",
  "batas_pembayaran": "string"
 },
 "idempotent": "bool"
}
```

### `POST /api/v2/pesanan` (v2.pesanan.badjson)

Isi bukan JSON.

Kunci: `write`. Status yang diharapkan: **400**.

```bash
curl -X POST "$BASE/api/v2/pesanan" -H "Authorization: Bearer $API_KEY" -H "Content-Type: application/json" -d '{bukan json'
```

Bentuk jawaban:

```json
{
 "error": "string",
 "message": "string"
}
```

### `POST /api/v2/pesanan` (v2.pesanan.invalid)

Data tidak lengkap.

Kunci: `write`. Status yang diharapkan: **422**.

```bash
curl -X POST "$BASE/api/v2/pesanan" -H "Authorization: Bearer $API_KEY" -H "Content-Type: application/json" -d '{"name": "x"}'
```

Bentuk jawaban:

```json
{
 "error": "string"
}
```

### `GET /api/v2/produk` (v2.nokey)

Tanpa kunci API.

Kunci: `none`. Status yang diharapkan: **401**.

```bash
curl "$BASE/api/v2/produk"
```

Bentuk jawaban:

```json
{
 "error": "string",
 "message": "string"
}
```

### `POST /api/v2/pesanan` (v2.forbidden)

Kunci tidak punya izin orders.create.

Kunci: `read`. Status yang diharapkan: **403**.

```bash
curl -X POST "$BASE/api/v2/pesanan" -H "Authorization: Bearer $API_KEY" -H "Content-Type: application/json" -d '{"name": "Budi Contoh", "phone": "081234567890", "address": "Jl. Contoh 1", "province": "Lampung", "city": "Bandar Lampung", "district": "Kedaton", "courier": "{{courier}}", "idempotency_key": "{{idem}}", "items": [{"product_id": "{{product_id}}", "quantity": 1}]}'
```

Bentuk jawaban:

```json
{
 "error": "string",
 "message": "string"
}
```

### `GET /api/docs` (docs)

Kontrak API (dokumen ini dalam bentuk JSON).

Kunci: `none`. Status yang diharapkan: **200**.

```bash
curl "$BASE/api/docs"
```

Bentuk jawaban:

```json
{
 "endpoints": {
  "$array": {
   "id": "string",
   "method": "string",
   "path": "string"
  }
 }
}
```

### `GET /layanan/kurs-publik` (layanan.kurs)

Kurs publik dengan cache dan cadangan saat layanan mati.

Kunci: `none`. Status yang diharapkan: **200**.

```bash
curl "$BASE/layanan/kurs-publik"
```

Bentuk jawaban:

```json
{
 "data": "object|array",
 "cached": "bool",
 "stale": "bool"
}
```
