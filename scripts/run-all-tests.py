#!/usr/bin/env python3
"""Satu perintah untuk seluruh uji (fitur 165).

Menjalankan berurutan: pemeriksaan statis, PHPUnit, uji rutin basis data, uji konkurensi stok, lalu (dengan server
uji yang dijalankan otomatis bila belum hidup) uji penerimaan tahap 1, batch 2, batch 3, dan alur utama web.
Kode keluar 0 hanya bila SEMUA uji lulus. Laporan tersimpan di docs/testing/LAPORAN-UJI-TERAKHIR.md.

Pemakaian:
  python scripts/run-all-tests.py                 # semua uji, ketat
  python scripts/run-all-tests.py --only statis   # satu atau beberapa uji (pisahkan dengan koma)
  python scripts/run-all-tests.py --skip beban    # lewati uji tertentu secara sadar
  python scripts/run-all-tests.py --izinkan-lewat # prasyarat tak tersedia = DILEWATI, bukan GAGAL
Pasang sebagai pemeriksaan sebelum penggabungan kode:  git config core.hooksPath .githooks
"""
import argparse
import datetime
import os
import shutil
import subprocess
import sys
import time
import urllib.request

ROOT = os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..'))
PY = sys.executable


def parse():
    ap = argparse.ArgumentParser(description='Jalankan seluruh uji dengan satu perintah.')
    ap.add_argument('--only', default='', help='nama uji dipisah koma')
    ap.add_argument('--skip', default='', help='nama uji yang dilewati dipisah koma')
    ap.add_argument('--izinkan-lewat', action='store_true', help='prasyarat tidak tersedia dihitung DILEWATI, bukan GAGAL')
    ap.add_argument('--base', default=os.environ.get('BASE', 'http://127.0.0.1:8099'))
    ap.add_argument('--db', default=os.environ.get('DB', 'toko_ci4'))
    ap.add_argument('--timeout', type=int, default=1800, help='batas waktu per uji (detik)')
    return ap.parse_args()


def which(name):
    return shutil.which(name)


def daftar_uji(a):
    php, mysql = which('php'), which('mysql')
    vendor = os.path.join(ROOT, 'vendor', 'bin', 'phpunit')
    uji = [
        # nama, perintah, prasyarat (nama alat), butuh server
        ('skema-statis', [PY, 'scripts/check-schema.py'], [], False),
        ('statis', [php, 'scripts/verify-static.php'], ['php'], False),
        ('phpunit', [php, vendor, '-c', 'phpunit.xml.dist'], ['php', 'vendor'], False),
        ('rutin-db', [PY, 'tests/database/run_routine_tests.py', a.db, '-u', 'root'], ['mysql'], False),
        ('konkurensi', [php, 'tests/concurrency/reservation-race.php'], ['php', 'mysql'], False),
        ('penerimaan-tahap1', [PY, 'tests/acceptance/acceptance_50.py'], ['php', 'mysql'], True),
        ('penerimaan-batch2', [PY, 'tests/acceptance/acceptance_batch2.py'], ['php', 'mysql'], True),
        ('penerimaan-batch3', [PY, 'tests/acceptance/acceptance_batch3.py'], ['php', 'mysql'], True),
        ('penerimaan-batch4', [PY, 'tests/acceptance/acceptance_batch4.py'], ['php', 'mysql'], True),
        ('alur-utama', [PY, 'tests/e2e/alur_utama.py'], ['php', 'mysql'], True),
    ]
    ada = {'php': php, 'mysql': mysql, 'vendor': vendor if os.path.exists(vendor) else None}
    return uji, ada


def server_hidup(base):
    try:
        with urllib.request.urlopen(base + '/health', timeout=3) as r:
            return r.status == 200
    except Exception:  # noqa: BLE001
        return False


def jalankan_server(a, php):
    """Mengembalikan (proses atau None, pesan). None bila server sudah hidup atau gagal dinyalakan."""
    if server_hidup(a.base):
        return None, 'server sudah hidup'
    port = a.base.rsplit(':', 1)[-1].split('/')[0]
    log = open(os.path.join(ROOT, 'writable', 'logs', 'run-all-server.log'), 'w') if os.path.isdir(os.path.join(ROOT, 'writable', 'logs')) else subprocess.DEVNULL
    proses = subprocess.Popen([php, 'spark', 'serve', '--port', port], cwd=ROOT, stdout=log, stderr=subprocess.STDOUT)
    for _ in range(40):
        if server_hidup(a.base):
            return proses, 'server dinyalakan otomatis'
        if proses.poll() is not None:
            break
        time.sleep(1)
    proses.terminate()
    return None, 'server uji gagal menyala dalam 40 detik'


def ekor(teks, n=6):
    baris = [b for b in teks.strip().splitlines() if b.strip()]
    return ' / '.join(b.strip() for b in baris[-n:])[:400]


def main():
    a = parse()
    only = {x for x in a.only.split(',') if x}
    skip = {x for x in a.skip.split(',') if x}
    uji, ada = daftar_uji(a)
    nama_semua = {u[0] for u in uji}
    salah = (only | skip) - nama_semua
    if salah:
        print('Nama uji tidak dikenal:', ', '.join(sorted(salah)), '| pilihan:', ', '.join(sorted(nama_semua)))
        return 2
    hasil = []
    proses_server = None
    butuh_server = any(u[3] for u in uji if (not only or u[0] in only) and u[0] not in skip)
    env = dict(os.environ, PROJECT=ROOT, BASE=a.base, DB=a.db)
    status_server = ''
    if butuh_server and ada['php']:
        proses_server, status_server = jalankan_server(a, ada['php'])
        print(f'[server] {status_server}')
    server_ok = server_hidup(a.base)
    try:
        for nama, cmd, syarat, perlu_server in uji:
            if only and nama not in only:
                continue
            if nama in skip:
                hasil.append((nama, 'DILEWATI', 0.0, 'dilewati atas permintaan (--skip)'))
                print(f'DILEWATI {nama}')
                continue
            hilang = [s for s in syarat if not ada.get(s)]
            if perlu_server and not server_ok:
                hilang.append('server-uji')
            if hilang:
                st = 'DILEWATI' if a.izinkan_lewat else 'GAGAL'
                hasil.append((nama, st, 0.0, 'prasyarat tidak tersedia: ' + ', '.join(hilang)))
                print(f'{st} {nama}: prasyarat tidak tersedia: {", ".join(hilang)}')
                continue
            print(f'--- {nama}: {" ".join(os.path.relpath(c, ROOT) if os.path.isabs(c) and c.startswith(ROOT) else c for c in cmd[1:])}')
            t0 = time.time()
            try:
                r = subprocess.run(cmd, cwd=ROOT, env=env, capture_output=True, text=True, timeout=a.timeout)
                st, ket = ('LULUS' if r.returncode == 0 else 'GAGAL'), ekor(r.stdout + '\n' + r.stderr)
            except subprocess.TimeoutExpired:
                st, ket = 'GAGAL', f'melewati batas waktu {a.timeout} detik'
            hasil.append((nama, st, time.time() - t0, ket))
            print(f'{st} {nama} ({time.time() - t0:.1f} detik)')
    finally:
        if proses_server is not None:
            proses_server.terminate()
    simpan_laporan(a, hasil, status_server)
    lulus = sum(1 for h in hasil if h[1] == 'LULUS')
    gagal = [h[0] for h in hasil if h[1] == 'GAGAL']
    lewat = [h[0] for h in hasil if h[1] == 'DILEWATI']
    print(f'\nRINGKASAN: {lulus} lulus, {len(gagal)} gagal, {len(lewat)} dilewati dari {len(hasil)} uji.')
    if gagal:
        print('GAGAL:', ', '.join(gagal))
    return 1 if gagal or not hasil else 0


def simpan_laporan(a, hasil, status_server):
    folder = os.path.join(ROOT, 'docs', 'testing')
    os.makedirs(folder, exist_ok=True)
    lulus = sum(1 for h in hasil if h[1] == 'LULUS')
    baris = ['# Laporan Uji Terakhir (satu perintah)', '',
             f'Dijalankan {datetime.datetime.now():%Y-%m-%d %H:%M} oleh `scripts/run-all-tests.py` terhadap `{a.base}`' + (f' ({status_server})' if status_server else '') + '.', '',
             f'**{lulus} lulus dari {len(hasil)} uji.** Laporan ini ditulis ulang setiap perintah dijalankan; simpan salinannya sebagai bukti.', '',
             '| Uji | Hasil | Waktu (detik) | Keterangan |', '|---|---|---|---|']
    for nama, st, dt, ket in hasil:
        baris.append(f"| {nama} | {'LULUS' if st == 'LULUS' else '**' + st + '**'} | {dt:.1f} | {ket.replace('|', '/').replace(chr(10), ' ')} |")
    with open(os.path.join(folder, 'LAPORAN-UJI-TERAKHIR.md'), 'w', encoding='utf-8') as f:
        f.write('\n'.join(baris) + '\n')


if __name__ == '__main__':
    sys.exit(main())
