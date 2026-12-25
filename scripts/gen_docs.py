#!/usr/bin/env python3
"""Membuat KAMUS-DATA, ERD, dan aturan kunci asing langsung dari skema basis data hasil migrasi.

Pemakaian: python3 scripts/gen_docs.py [nama_db] [-u user] [-p password]
Dokumen dibuat dari information_schema sehingga selalu cocok dengan basis data (fitur 23, 24, 26).
"""
import argparse, os, subprocess, sys

ap = argparse.ArgumentParser()
ap.add_argument('db', nargs='?', default='toko_ci4')
ap.add_argument('-u', default='root')
ap.add_argument('-p', default='')
a = ap.parse_args()
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))


def q(sql):
    cmd = ['mysql', '-u' + a.u, '-N', '-B', '-e', sql]
    if a.p:
        cmd.insert(2, '-p' + a.p)
    r = subprocess.run(cmd, capture_output=True, text=True)
    if r.returncode:
        sys.exit(r.stderr)
    return [l.split('\t') for l in r.stdout.splitlines() if l]


DB = a.db
tables = [r[0] for r in q(f"select table_name from information_schema.tables where table_schema='{DB}' and table_type='BASE TABLE' order by 1")]
cols = q(f"select table_name,column_name,column_type,is_nullable,ifnull(column_default,'-'),column_key,extra,ordinal_position from information_schema.columns where table_schema='{DB}' order by table_name,ordinal_position")
fks = q(f"""select k.table_name,k.column_name,k.referenced_table_name,k.referenced_column_name,k.constraint_name,r.delete_rule,r.update_rule
 from information_schema.key_column_usage k join information_schema.referential_constraints r on r.constraint_schema=k.constraint_schema and r.constraint_name=k.constraint_name and r.table_name=k.table_name
 where k.table_schema='{DB}' and k.referenced_table_name is not null order by k.table_name,k.constraint_name""")


def contoh(name, ctype):
    n, t = name.lower(), ctype.lower()
    if t.startswith('enum'):
        return t[5:].split(',')[0].strip("')(") or 'nilai'
    if 'email' in n: return 'budi@example.com'
    if n in ('password', 'kata_sandi'): return '$2y$10$abc...(hash)'
    if 'hash' in n or 'token' in n or n == 'key': return 'a3f5c9e1b27d...'
    if n == 'nama' or n.startswith('nama_'): return 'Serum Vitamin C'
    if 'no_wa' in n or 'telp' in n: return '081234567890'
    if n == 'slug': return 'serum-vitamin-c'
    if 'ip_address' in n or n == 'ip': return '127.0.0.1'
    if n == 'nomor': return 'ORD-20261115-FA17D91A'
    if 'kode' in n: return 'produk.view'
    if n in ('id',) or n.endswith('_id'): return '1'
    if t.startswith('json') or n in ('payload', 'detail', 'konteks', 'parameter'): return '{"kunci":"nilai"}'
    if t.startswith(('datetime', 'timestamp')): return '2026-11-15 10:00:00'
    if t.startswith('date'): return '2026-11-15'
    if t.startswith('tinyint(1)'): return '1'
    if t.startswith(('decimal', 'float', 'double')): return '12.50'
    if t.startswith(('int', 'bigint', 'smallint', 'tinyint', 'mediumint')):
        return '150000' if any(x in n for x in ('harga', 'total', 'nominal', 'subtotal', 'diskon', 'ongkir')) else '5'
    if t.startswith(('text', 'longtext', 'mediumtext')): return 'Contoh teks keterangan'
    if 'status' in n: return 'menunggu_pembayaran'
    return 'contoh'


out = ['# Kamus Data Toko Online CI4', '',
       f'Dibuat otomatis dari skema `{DB}` oleh `scripts/gen_docs.py` ({len(tables)} tabel). Jangan diedit manual; jalankan ulang skrip setelah migrasi.', '',
       'Keterangan kolom: **Kunci** PK = kunci utama, UNI = nilai unik, MUL = indeks/kunci asing. **Boleh kosong** = NULL diizinkan.', '']
by = {}
for r in cols:
    by.setdefault(r[0], []).append(r)
for t in tables:
    out += [f'## {t}', '', '| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |', '|---|---|---|---|---|---|']
    for _, c, ty, nl, df, key, extra, _o in by.get(t, []):
        out.append(f"| `{c}` | {ty} | {'Ya' if nl == 'YES' else 'Tidak'} | {df.replace('|', '/')} | {key or '-'} | {contoh(c, ty)} |")
    out.append('')
open(os.path.join(ROOT, 'docs', 'KAMUS-DATA-CI4.md'), 'w').write('\n'.join(out))

# ERD
erd = ['# Diagram Relasi (ERD) Toko Online CI4', '',
       f'Dibuat otomatis dari skema `{DB}`: {len(tables)} tabel, {len(fks)} kunci asing. Setiap tabel memiliki kunci utama (PK).', '', '```mermaid', 'erDiagram']
pk = {}
for r in cols:
    if r[5] == 'PRI':
        pk.setdefault(r[0], []).append((r[1], r[2].split('(')[0]))
for t in tables:
    erd.append(f'    {t} {{')
    for c, ty in pk.get(t, []):
        erd.append(f'        {ty.replace(" ", "_")} {c} PK')
    erd.append('    }')
seen = set()
colkey = {(r[0], r[1]): r[5] for r in cols}
for t, c, rt, rc, cn, dr, ur in fks:
    key = (t, rt, c)
    if key in seen: continue
    seen.add(key)
    # Kolom FK yang unik (atau satu-satunya kunci utama) berarti hubungan satu-ke-satu, bukan satu-ke-banyak.
    one = colkey.get((t, c)) == 'UNI' or (colkey.get((t, c)) == 'PRI' and len(pk.get(t, [])) == 1)
    rel = '||--o|' if one else '||--o{'
    erd.append(f'    {rt} {rel} {t} : "{c}"')
erd += ['```', '', '## Tabel dan kunci utama', '', '| Tabel | Kunci utama |', '|---|---|']
for t in tables:
    erd.append(f"| {t} | {', '.join(c for c, _ in pk.get(t, [])) or '(tidak ada)'} |")
open(os.path.join(ROOT, 'docs', 'ERD-CI4.md'), 'w').write('\n'.join(erd) + '\n')

# Aturan FK
DEL = {'CASCADE': 'rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk',
       'SET NULL': 'jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan',
       'RESTRICT': 'induk tidak boleh dihapus selama masih dipakai agar tidak ada data yatim',
       'NO ACTION': 'induk tidak boleh dihapus selama masih dipakai agar tidak ada data yatim'}
UPD = {'CASCADE': 'perubahan nilai kunci induk otomatis diikuti anak', 'RESTRICT': 'kunci induk tidak boleh diubah selama masih dipakai',
       'NO ACTION': 'kunci induk tidak boleh diubah selama masih dipakai', 'SET NULL': 'kunci anak dikosongkan bila kunci induk berubah'}
fk = ['# Aturan Kunci Asing (Foreign Key) Toko Online CI4', '', f'Dibuat otomatis dari skema `{DB}`: {len(fks)} kunci asing. Setiap baris menyebut aturan hapus dan ubah beserta alasannya.', '',
      '| Tabel anak.kolom | Tabel induk.kolom | Saat induk dihapus | Alasan hapus | Saat induk diubah | Alasan ubah |', '|---|---|---|---|---|---|']
for t, c, rt, rc, cn, dr, ur in fks:
    fk.append(f'| {t}.{c} | {rt}.{rc} | {dr} | {DEL.get(dr, dr)} | {ur} | {UPD.get(ur, ur)} |')
os.makedirs(os.path.join(ROOT, 'docs', 'security'), exist_ok=True)
open(os.path.join(ROOT, 'docs', 'security', 'FK-RULES-CI4.md'), 'w').write('\n'.join(fk) + '\n')
print(f'OK: {len(tables)} tabel, {len(cols)} kolom, {len(fks)} FK')
