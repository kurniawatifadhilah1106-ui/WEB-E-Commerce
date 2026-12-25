#!/usr/bin/env python3
"""Sumber tunggal kontrak API: menulis docs/api/contract.json (dipakai /api/docs dan uji kontrak) dan docs/api/API.md."""
import json, os
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
def arr(item): return {'$array': item}
P1 = {'id': 'int|string', 'nama': 'string', 'slug': 'string', 'deskripsi': 'string|null', 'harga': 'int|string', 'harga_diskon': 'int|string|null', 'stok': 'int|string'}
O1 = {'id': 'int|string', 'nomor_pesanan': 'string', 'status': 'string', 'total': 'int|string', 'created_at': 'string'}
P2 = {'id': 'int', 'name': 'string', 'slug': 'string', 'description': 'string|null', 'price': 'int', 'discount_price': 'int|null', 'stock': 'int'}
O2 = {'id': 'int', 'order_number': 'string', 'status': 'string', 'total': 'int', 'created_at': 'string'}
ERR = {'error': 'string', 'message': 'string'}
BODY = {'name': 'Budi Contoh', 'phone': '081234567890', 'address': 'Jl. Contoh 1', 'province': 'Lampung', 'city': 'Bandar Lampung', 'district': 'Kedaton', 'courier': '{{courier}}', 'idempotency_key': '{{idem}}', 'items': [{'product_id': '{{product_id}}', 'quantity': 1}]}
E = []
def ep(id, method, path, key, status, schema, desc, body=None, raw=None):
    d = {'id': id, 'method': method, 'path': path, 'key': key, 'description': desc, 'expect': {'status': status, 'json': schema}}
    if body is not None: d['body'] = body
    if raw is not None: d['raw_body'] = raw
    E.append(d)
for v, P, O in (('v1', P1, O1), ('v2', P2, O2)):
    base = f'/api/{v}'
    if v == 'v1':
        lst = {'data': arr(P), 'meta': {'page': 'int', 'limit': 'int', 'total': 'int', 'version': 'string'}}
        one = {'data': P, 'meta': {'version': 'string'}}
        olst = {'data': arr(O), 'meta': {'version': 'string'}}
        oone = {'data': dict(O, rincian=arr({'produk_id': 'int|string', 'nama_produk': 'string', 'harga_satuan': 'int|string', 'jumlah': 'int|string', 'subtotal': 'int|string'})), 'meta': {'version': 'string'}}
        created = {'data': {'id': 'int', 'nomor': 'string', 'status': 'string', 'subtotal': 'int', 'total': 'int', 'batas_pembayaran': 'string'}, 'idempotent': 'bool', 'version': 'string'}
    else:
        lst = {'api_version': 'string', 'items': arr(P), 'pagination': {'page': 'int', 'per_page': 'int', 'total': 'int'}}
        one = {'api_version': 'string', 'item': P}
        olst = {'api_version': 'string', 'items': arr(O)}
        oone = {'api_version': 'string', 'item': dict(O, lines=arr({'product_id': 'int', 'name': 'string', 'unit_price': 'int', 'quantity': 'int', 'subtotal': 'int'}))}
        created = {'api_version': 'string', 'order': {'id': 'int', 'nomor': 'string', 'status': 'string', 'subtotal': 'int', 'total': 'int', 'batas_pembayaran': 'string'}, 'idempotent': 'bool'}
    ep(f'{v}.produk.list', 'GET', f'{base}/produk?limit=2', 'read', 200, lst, 'Daftar produk aktif (limit 1-50, page).')
    ep(f'{v}.produk.show', 'GET', f'{base}/produk/{{{{product_id}}}}', 'read', 200, one, 'Satu produk.')
    ep(f'{v}.produk.notfound', 'GET', f'{base}/produk/99999999', 'read', 404, ERR, 'Produk tidak ada.')
    ep(f'{v}.pesanan.list', 'GET', f'{base}/pesanan', 'read', 200, olst, 'Pesanan milik pemilik kunci.')
    ep(f'{v}.pesanan.show', 'GET', f'{base}/pesanan/{{{{order_number}}}}', 'read', 200, oone, 'Satu pesanan milik pemilik kunci.')
    ep(f'{v}.pesanan.notfound', 'GET', f'{base}/pesanan/ORD-TIDAK-ADA', 'read', 404, ERR, 'Pesanan tidak ada atau bukan milik pemilik kunci.')
    ep(f'{v}.pesanan.create', 'POST', f'{base}/pesanan', 'write', 201, created, 'Membuat pesanan (idempotensi lewat idempotency_key).', body=BODY)
    ep(f'{v}.pesanan.badjson', 'POST', f'{base}/pesanan', 'write', 400, ERR, 'Isi bukan JSON.', raw='{bukan json')
    ep(f'{v}.pesanan.invalid', 'POST', f'{base}/pesanan', 'write', 422, {'error': 'string'}, 'Data tidak lengkap.', body={'name': 'x'})
    ep(f'{v}.nokey', 'GET', f'{base}/produk', 'none', 401, ERR, 'Tanpa kunci API.')
    ep(f'{v}.forbidden', 'POST', f'{base}/pesanan', 'read', 403, ERR, 'Kunci tidak punya izin orders.create.', body=BODY)
E.append({'id': 'docs', 'method': 'GET', 'path': '/api/docs', 'key': 'none', 'description': 'Kontrak API (dokumen ini dalam bentuk JSON).', 'expect': {'status': 200, 'json': {'endpoints': arr({'id': 'string', 'method': 'string', 'path': 'string'})}}})
E.append({'id': 'layanan.kurs', 'method': 'GET', 'path': '/layanan/kurs-publik', 'key': 'none', 'description': 'Kurs publik dengan cache dan cadangan saat layanan mati.', 'expect': {'status': 200, 'json': {'data': 'object|array', 'cached': 'bool', 'stale': 'bool'}}})
contract = {'name': 'Toko Online API', 'keys': {'read': ['products.read', 'orders.read'], 'write': ['products.read', 'orders.read', 'orders.create'], 'none': []},
            'rate_limit': '60 permintaan per menit per kunci (env toko.apiRateLimit); melebihi batas: HTTP 429 dengan header Retry-After.',
            'versions': {'v1': 'Bentuk asli: {"data","meta"}, nama kolom Indonesia, nilai angka dari basis data dapat berupa string.', 'v2': 'Bentuk baru: {"api_version","items"/"item"/"order","pagination"}, nama kolom Inggris, angka bertipe integer. v1 tetap berfungsi tanpa perubahan.'},
            'endpoints': E}
os.makedirs(os.path.join(ROOT, 'docs', 'api'), exist_ok=True)
json.dump(contract, open(os.path.join(ROOT, 'docs', 'api', 'contract.json'), 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
md = ['# Dokumentasi API Toko Online', '', 'Dibuat otomatis dari `docs/api/contract.json` oleh `scripts/gen_api_contract.py`. Kontrak yang sama dijalankan sebagai contoh dan sebagai uji (`tests/api/contract_runner.py`), sehingga dokumen sama dengan perilaku sebenarnya.', '',
      '**Autentikasi:** header `Authorization: Bearer sk_live_...` (kunci dibuat di halaman Keamanan akun; hanya hash yang disimpan). **Batas laju:** ' + contract['rate_limit'], '', '## Versi', '']
md += [f'- **{k}**: {v}' for k, v in contract['versions'].items()]
md += ['', '## Endpoint', '']
for e in E:
    md += [f"### `{e['method']} {e['path']}` ({e['id']})", '', e['description'], '', f"Kunci: `{e['key']}`. Status yang diharapkan: **{e['expect']['status']}**.", '', '```bash']
    hdr = '' if e['key'] == 'none' else ' -H "Authorization: Bearer $API_KEY"'
    if e['method'] == 'POST':
        b = e.get('raw_body') or json.dumps(e.get('body'), ensure_ascii=False)
        md.append(f"curl -X POST \"$BASE{e['path']}\"{hdr} -H \"Content-Type: application/json\" -d '{b}'")
    else:
        md.append(f"curl \"$BASE{e['path']}\"{hdr}")
    md += ['```', '', 'Bentuk jawaban:', '', '```json', json.dumps(e['expect']['json'], ensure_ascii=False, indent=1), '```', '']
open(os.path.join(ROOT, 'docs', 'api', 'API.md'), 'w', encoding='utf-8').write('\n'.join(md))
print('OK', len(E), 'endpoint')
