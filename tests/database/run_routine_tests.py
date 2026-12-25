#!/usr/bin/env python3
"""Uji otomatis function, procedure, dan trigger basis data. Melaporkan LULUS atau GAGAL per uji; kode keluar 0 bila semua lulus.
Pemakaian: python3 tests/database/run_routine_tests.py [nama_db] [-u user] [-p password]"""
import argparse, subprocess, sys

ap = argparse.ArgumentParser(); ap.add_argument('db', nargs='?', default='toko_ci4'); ap.add_argument('-u', default='root'); ap.add_argument('-p', default=''); a = ap.parse_args()


def sql(q):
    cmd = ['mysql', '-u' + a.u, '-N', '-B', '-e', q, a.db]
    if a.p:
        cmd.insert(2, '-p' + a.p)
    r = subprocess.run(cmd, capture_output=True, text=True)
    return r.returncode, (r.stdout + r.stderr).strip()


def val(q):
    rc, out = sql(q)
    return out.split('\n')[0] if rc == 0 else 'ERROR'


results = []
def check(name, cond):
    results.append((name, bool(cond)))
    print(('LULUS ' if cond else 'GAGAL ') + name)


for expr, want in [("fn_total_item(25000,4)", '100000'), ("fn_total_item(-1,2)", 'NULL'), ("fn_total_item(500,0)", '0'),
                   ("fn_harga_setelah_diskon(100000,10000)", '90000'), ("fn_harga_setelah_diskon(1000,2000)", 'NULL'),
                   ("fn_valid_email('a@b.co')", '1'), ("fn_valid_email('a@@b.com')", '0'), ("fn_valid_telepon('081234567890')", '1'), ("fn_valid_telepon('123')", '0'),
                   ("fn_valid_kode('produk.view')", '1'), ("fn_valid_kode('Kode Salah')", '0')]:
    check(f'function {expr} = {want}', val(f'select {expr}') == want)
rc, out = sql('CALL sp_reservasi_produk(999999999,999999999,1,NULL,@a,@b,@c); SELECT @a,@b,@c')
check('procedure sp_reservasi_produk menolak pesanan tidak ada dengan kode PESANAN_TIDAK_ADA', rc == 0 and out.split('\t')[2] == 'PESANAN_TIDAK_ADA')
rc, out = sql('CALL sp_buka_periode(2099,12,NULL,\'pendek\',@a,@b); SELECT @a,@b')
check('procedure sp_buka_periode menolak alasan pendek', rc == 0 and out.startswith('0\t'))
rc, out = sql("insert into pengguna(nama,email,peran,aktif) values('X','bukan-email','member',1)")
check('trigger trg_user_validate_insert menolak email salah', rc != 0 and 'tidak valid' in out)
rc, out = sql("update audit_log set aksi='x' where id>0")
check('trigger trg_audit_immutable_update menolak ubah audit', rc != 0 and 'immutable' in out.lower())
rc, out = sql("insert into kurs_mata_uang(kode_asal,kode_tujuan,kurs,berlaku_mulai) values('IDR','ZZZ',1,'2030-01-01'),('IDR','ZZZ',2,'2030-01-01')")
check('trigger trg_kurs_no_overlap menolak kurs tumpang tindih', rc != 0)
sql("delete from kurs_mata_uang where kode_tujuan='ZZZ'")
passed = sum(1 for _, ok in results if ok)
print(f'\nRINGKASAN: {passed}/{len(results)} uji lulus')
sys.exit(0 if passed == len(results) else 1)
