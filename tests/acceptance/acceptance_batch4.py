#!/usr/bin/env python3
"""Uji penerimaan penyempurnaan (fitur 113 anonimisasi lengkap). Memakai helper acceptance_50.

Pemakaian: PROJECT=. BASE=http://127.0.0.1:8099 python3 tests/acceptance/acceptance_batch4.py
Hasil: docs/testing/HASIL-UJI-BATCH4.md
"""
import datetime
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import acceptance_50 as A  # noqa: E402
from acceptance_50 import BASE, PROJECT, RUN, PW, CTX, DB, sql, one, login, register, logged, post, add_cart, checkout  # noqa: E402

FEATURES4 = []


def feature(fid):
    def deco(fn):
        def run():
            try:
                fn()
            except Exception as e:  # noqa: BLE001
                A.ck(fid, 'galat tak terduga saat uji', False, repr(e))
        run.fid = fid
        FEATURES4.append(run)
        return run
    return deco


def scan_tables(tokens):
    """Mencari token di SEMUA kolom teks semua tabel basis data. Mengembalikan daftar 'tabel.kolom' yang memuatnya."""
    rc, out = sql("select table_name,column_name from information_schema.columns where table_schema='%s' "
                  "and data_type in ('char','varchar','text','tinytext','mediumtext','longtext','json','enum') order by table_name" % DB)
    if rc != 0:
        raise RuntimeError('tidak dapat membaca information_schema: ' + out[:200])
    cols = {}
    for line in out.splitlines():
        t, c = line.split('\t')
        cols.setdefault(t, []).append(c)
    hits = []
    for t, cs in cols.items():
        for c in cs:
            cond = ' or '.join("cast(`%s` as char) like '%%%s%%'" % (c, tok) for tok in tokens)
            n = one("select count(*) from `%s` where %s" % (t, cond))
            if n not in ('', '0'):
                hits.append(f'{t}.{c}')
    return hits


@feature('113')
def f113():
    email = f'anon{RUN}@test.id'
    nama = f'Nama Anon {RUN}'
    wa = f'0812{RUN}00'
    alamat = f'Jl Rahasia {RUN}'
    penerima = f'Penerima Rahasia {RUN}'
    uid, _ = register(email, nama)
    sql(f"update pengguna set username='anon{RUN}', no_wa='{wa}' where id={uid}")
    s, _ = login(email)
    add_cart(s, CTX['pA'], 1, CTX['slugA'])
    r, _ = checkout(s, extra={'alamat': alamat, 'nama': penerima})
    total_sebelum = one(f"select coalesce(sum(total),0) from pesanan where pengguna_id={uid}")
    jumlah_sebelum = one(f"select count(*) from pesanan where pengguna_id={uid}")
    A.ck('113', 'Persiapan: pengguna punya pesanan dan data pribadi', total_sebelum not in ('', '0') and jumlah_sebelum == '1', f'total={total_sebelum} jumlah={jumlah_sebelum}')

    post(s, '/akun/privasi/hapus-data', {'password': PW, 'konfirmasi': 'HAPUS DATA'}, '/akun')
    baris = one(f"select concat(nama,'|',email,'|',coalesce(username,'NULL'),'|',coalesce(no_wa,'NULL'),'|',aktif) from pengguna where id={uid}")
    A.ck('113', 'Akun dianonimkan: nama dan email pengganti, username dan nomor WA kosong, akun nonaktif',
         baris.startswith('Pengguna dihapus #') and '|hapus-' in baris and '|NULL|NULL|0' in baris, baris)

    hits = scan_tables([email, nama, wa, alamat, penerima, f'anon{RUN}'])
    A.ck('113', 'Data pribadi asli tidak dapat ditemukan di kolom teks tabel mana pun (termasuk audit_log dan antrean surel)', not hits, hits[:8])

    total_sesudah = one(f"select coalesce(sum(total),0) from pesanan where pengguna_id={uid}")
    jumlah_sesudah = one(f"select count(*) from pesanan where pengguna_id={uid}")
    A.ck('113', 'Catatan keuangan pesanan tetap sama setelah pengguna dianonimkan', total_sesudah == total_sebelum and jumlah_sesudah == jumlah_sebelum, f'{total_sebelum}->{total_sesudah}')

    s2, _ = login(email)
    A.ck('113', 'Akun yang dianonimkan tidak dapat masuk lagi dengan email dan sandi lama', not logged(s2), 'masih bisa masuk' if logged(s2) else 'ditolak')


def write_report():
    by = {}
    for fid, d, ok, ev in A.R:
        by.setdefault(fid, []).append((d, ok, ev))
    allf = sorted(by)
    passed = [f for f in allf if all(o for _, o, _ in by[f])]
    lines = ['# Hasil Uji Penerimaan Penyempurnaan (batch 4)', '', f'Dijalankan {datetime.datetime.now():%Y-%m-%d %H:%M} oleh `tests/acceptance/acceptance_batch4.py` terhadap `{BASE}`.', '',
             f'**Fitur lolos penuh: {len(passed)} dari {len(allf)}.**', '', '| Fitur | Kriteria uji | Hasil | Bukti |', '|---|---|---|---|']
    for fid, d, ok, ev in A.R:
        lines.append(f"| {fid} | {d} | {'LOLOS' if ok else '**GAGAL**'} | {str(ev).replace('|', '/').replace(chr(10), ' ')[:140]} |")
    os.makedirs(os.path.join(PROJECT, 'docs/testing'), exist_ok=True)
    with open(os.path.join(PROJECT, 'docs/testing/HASIL-UJI-BATCH4.md'), 'w', encoding='utf-8') as f:
        f.write('\n'.join(lines) + '\n')
    return passed, allf


if __name__ == '__main__':
    only = set(sys.argv[1:])
    A.setup()
    for fn in FEATURES4:
        if not only or fn.fid in only:
            fn()
    passed, allf = write_report()
    print(f'\nRINGKASAN BATCH 4: {len(passed)}/{len(allf)} fitur lolos penuh; {sum(1 for r in A.R if r[2])}/{len(A.R)} kriteria lolos')
    sys.exit(0 if len(passed) == len(allf) else 1)
