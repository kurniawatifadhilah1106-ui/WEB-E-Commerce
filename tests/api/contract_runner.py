#!/usr/bin/env python3
"""Uji kontrak API otomatis: menjalankan setiap contoh di docs/api/contract.json dan membandingkan status serta bentuk jawaban.

Pemakaian: python3 tests/api/contract_runner.py KUNCI_BACA KUNCI_TULIS ID_PRODUK NOMOR_PESANAN [contract.json]
Kode keluar 0 bila semua endpoint sesuai kontrak."""
import json, os, sys, uuid
import requests

BASE = os.environ.get('BASE', 'http://127.0.0.1:8099')


def type_ok(v, t):
    for part in t.split('|'):
        if part == 'null' and v is None: return True
        if part == 'int' and isinstance(v, int) and not isinstance(v, bool): return True
        if part == 'number' and isinstance(v, (int, float)) and not isinstance(v, bool): return True
        if part == 'string' and isinstance(v, str): return True
        if part == 'bool' and isinstance(v, bool): return True
        if part == 'array' and isinstance(v, list): return True
        if part == 'object' and isinstance(v, dict): return True
    return False


def check(v, schema, path='$'):
    errs = []
    if isinstance(schema, str):
        if not type_ok(v, schema): errs.append(f'{path}: tipe {type(v).__name__} bukan {schema}')
    elif isinstance(schema, dict) and '$array' in schema:
        if not isinstance(v, list): return [f'{path}: bukan array']
        if v: errs += check(v[0], schema['$array'], path + '[0]')
    elif isinstance(schema, dict):
        if not isinstance(v, dict): return [f'{path}: bukan objek']
        for k, s in schema.items():
            if k not in v: errs.append(f'{path}.{k}: kolom hilang')
            else: errs += check(v[k], s, f'{path}.{k}')
    return errs


def subst(x, ctx):
    if isinstance(x, str):
        for k, val in ctx.items(): x = x.replace('{{' + k + '}}', str(val))
        return x
    if isinstance(x, list): return [subst(i, ctx) for i in x]
    if isinstance(x, dict): return {k: subst(v, ctx) for k, v in x.items()}
    return x


def run(contract, read_key, write_key, product_id, order_number, courier):
    fails = []
    for e in contract['endpoints']:
        ctx = {'product_id': product_id, 'order_number': order_number, 'courier': courier, 'idem': uuid.uuid4().hex}
        headers = {'Content-Type': 'application/json'}
        key = {'read': read_key, 'write': write_key}.get(e['key'])
        if key: headers['Authorization'] = 'Bearer ' + key
        url = BASE + subst(e['path'], ctx)
        data = e.get('raw_body') if 'raw_body' in e else (json.dumps(subst(e['body'], ctx)) if 'body' in e else None)
        r = requests.request(e['method'], url, headers=headers, data=data)
        if r.status_code != e['expect']['status']:
            fails.append(f"{e['id']}: status {r.status_code} bukan {e['expect']['status']}"); continue
        try: body = r.json()
        except ValueError: fails.append(f"{e['id']}: jawaban bukan JSON"); continue
        fails += [f"{e['id']}: {m}" for m in check(body, e['expect']['json'])]
    return fails


if __name__ == '__main__':
    rk, wk, pid, num = sys.argv[1:5]
    contract = json.load(open(sys.argv[5] if len(sys.argv) > 5 else os.path.join(os.path.dirname(__file__), '../../docs/api/contract.json')))
    fails = run(contract, rk, wk, pid, num, os.environ.get('COURIER', 'jne'))
    for f in fails: print('GAGAL', f)
    print(f"KONTRAK: {len(contract['endpoints']) - len({f.split(':')[0] for f in fails})}/{len(contract['endpoints'])} endpoint sesuai")
    sys.exit(1 if fails else 0)
