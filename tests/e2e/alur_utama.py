#!/usr/bin/env python3
"""Uji otomatis alur utama web (fitur 164): daftar, masuk, lihat produk, keranjang, checkout, riwayat, admin, keluar.

Tiap langkah diberi nomor dan nama. Bila gagal, skrip menyebut langkah yang salah beserta buktinya,
lalu berhenti (langkah berikutnya bergantung pada langkah sebelumnya). Kode keluar 0 bila semua langkah lulus.

Prasyarat sama dengan tests/acceptance/acceptance_50.py: aplikasi berjalan di BASE, basis data sudah dimigrasi,
klien mysql tersedia, dan `php spark` dapat dijalankan dari PROJECT.
Pemakaian: PROJECT=. BASE=http://127.0.0.1:8099 python3 tests/e2e/alur_utama.py
Hasil tersimpan di docs/testing/HASIL-ALUR-UTAMA.md
"""
import datetime
import os
import re
import sys

import requests

HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, '..', 'acceptance'))
import acceptance_50 as A  # noqa: E402
from acceptance_50 import BASE, PROJECT, RUN, PW, CTX, one, login, register, logged, post, text, add_cart, checkout, last_order  # noqa: E402


class LangkahGagal(Exception):
    pass


def harus(kondisi, pesan, bukti=''):
    if not kondisi:
        raise LangkahGagal(f'{pesan} | bukti: {str(bukti)[:200]}')


S = {}
HASIL = []


def l01_kesiapan():
    r = requests.get(BASE + '/health', timeout=20)
    harus(r.status_code == 200, 'Pemeriksaan kesehatan /health tidak 200', r.status_code)
    r = requests.get(BASE + '/', timeout=20)
    harus(r.status_code == 200, 'Beranda tidak dapat dibuka', r.status_code)
    return 'health dan beranda 200'


def l02_persiapan():
    A.setup()
    harus(CTX.get('pA') and CTX.get('slugA'), 'Produk uji tidak berhasil dibuat lewat panel admin', {k: CTX.get(k) for k in ('pA', 'slugA')})
    harus(CTX.get('kurir'), 'Referensi kurir aktif tidak ada di basis data', CTX.get('kurir'))
    return f"produk id {CTX['pA']}, kurir {CTX['kurir']}"


def l03_daftar():
    S['email'] = f'e2e{RUN}@test.id'
    uid, r = register(S['email'], 'Pembeli E2E')
    harus(uid, 'Akun baru tidak tercatat di tabel pengguna setelah mendaftar', r.status_code)
    sandi = one(f"select password from pengguna where id={uid}")
    harus(sandi and sandi != PW, 'Kata sandi tersimpan sebagai teks asli atau kosong', '(disembunyikan)')
    S['uid'] = uid
    return f'pengguna id {uid}'


def l04_masuk():
    s, r = login(S['email'])
    harus(logged(s), 'Setelah masuk, halaman /akun tidak dapat dibuka', r.status_code)
    S['s'] = s
    return 'sesi aktif'


def l05_produk():
    r = S['s'].get(BASE + '/produk/' + CTX['slugA'])
    harus(r.status_code == 200, 'Halaman detail produk tidak dapat dibuka', r.status_code)
    harus(f'Serum Vitamin C {RUN}' in text(r.text), 'Nama produk tidak tampil pada halaman detail', text(r.text)[:120])
    r = S['s'].get(BASE + '/katalog')
    harus(r.status_code == 200, 'Katalog tidak dapat dibuka', r.status_code)
    return 'detail dan katalog 200'


def l06_keranjang():
    add_cart(S['s'], CTX['pA'], 2, CTX['slugA'])
    r = S['s'].get(BASE + '/keranjang')
    harus(r.status_code == 200, 'Halaman keranjang tidak dapat dibuka', r.status_code)
    harus(f'Serum Vitamin C {RUN}' in text(r.text), 'Produk yang ditambahkan tidak tampil di keranjang', text(r.text)[:120])
    return 'dua barang di keranjang'


def l07_checkout():
    r, key = checkout(S['s'])
    nomor, oid = last_order(S['uid'])
    harus(nomor and oid, 'Checkout tidak membuat pesanan untuk pengguna ini', r.status_code)
    harus(nomor.startswith('ORD-'), 'Nomor pesanan tidak berformat ORD-...', nomor)
    S['nomor'], S['oid'] = nomor, oid
    return nomor


def l08_isi_pesanan():
    status = one(f"select status from pesanan where id={S['oid']}")
    harus(status == 'menunggu_pembayaran', 'Status awal pesanan bukan menunggu_pembayaran', status)
    jumlah = one(f"select sum(jumlah) from pesanan_item where pesanan_id={S['oid']}")
    harus(jumlah == '2', 'Jumlah barang pada pesanan tidak sama dengan isi keranjang (2)', jumlah)
    subtotal = one(f"select subtotal from pesanan where id={S['oid']}")
    harus(subtotal == str(2 * 150000), 'Subtotal pesanan tidak sama dengan harga x jumlah', subtotal)
    return f'status {status}, jumlah {jumlah}, subtotal {subtotal}'


def l09_riwayat_akun():
    r = S['s'].get(BASE + '/akun/pesanan')
    harus(r.status_code == 200, 'Halaman riwayat pesanan akun tidak dapat dibuka', r.status_code)
    harus(S['nomor'] in r.text, 'Nomor pesanan tidak muncul di riwayat pesanan pembeli', S['nomor'])
    return 'pesanan muncul di riwayat'


def l10_admin():
    r = CTX['owner'].get(BASE + f"/admin/pesanan/{S['oid']}")
    harus(r.status_code == 200, 'Admin tidak dapat membuka detail pesanan', r.status_code)
    harus(S['nomor'] in r.text, 'Detail pesanan di admin tidak memuat nomor pesanan', S['nomor'])
    return 'admin melihat pesanan yang sama'


def l11_keluar():
    post(S['s'], '/keluar', {}, '/akun')
    harus(not logged(S['s']), 'Sesi masih aktif setelah keluar', 'halaman /akun masih 200')
    return 'sesi berakhir'


LANGKAH = [
    ('Aplikasi hidup', l01_kesiapan),
    ('Persiapan data uji (admin dan produk)', l02_persiapan),
    ('Pembeli mendaftar', l03_daftar),
    ('Pembeli masuk', l04_masuk),
    ('Pembeli melihat produk dan katalog', l05_produk),
    ('Pembeli menambah ke keranjang', l06_keranjang),
    ('Pembeli checkout dan pesanan dibuat', l07_checkout),
    ('Isi pesanan sesuai keranjang', l08_isi_pesanan),
    ('Pesanan muncul di riwayat pembeli', l09_riwayat_akun),
    ('Admin melihat pesanan yang sama', l10_admin),
    ('Pembeli keluar', l11_keluar),
]


def tulis_laporan(gagal_di):
    lulus = sum(1 for h in HASIL if h[2])
    baris = ['# Hasil Uji Alur Utama Web (fitur 164)', '',
             f'Dijalankan {datetime.datetime.now():%Y-%m-%d %H:%M} oleh `tests/e2e/alur_utama.py` terhadap `{BASE}`.', '',
             f'**Langkah lulus: {lulus} dari {len(LANGKAH)}.**' + (f' Berhenti pada langkah {gagal_di}.' if gagal_di else ''), '',
             '| Langkah | Nama | Hasil | Bukti |', '|---|---|---|---|']
    for no, nama, ok, bukti in HASIL:
        baris.append(f"| {no} | {nama} | {'LOLOS' if ok else '**GAGAL**'} | {bukti.replace('|', '/').replace(chr(10), ' ')[:160]} |")
    folder = os.path.join(PROJECT, 'docs', 'testing')
    os.makedirs(folder, exist_ok=True)
    with open(os.path.join(folder, 'HASIL-ALUR-UTAMA.md'), 'w', encoding='utf-8') as f:
        f.write('\n'.join(baris) + '\n')


def main():
    gagal_di = None
    for no, (nama, fn) in enumerate(LANGKAH, 1):
        try:
            bukti = fn() or ''
            HASIL.append((no, nama, True, str(bukti)))
            print(f'LULUS  langkah {no}/{len(LANGKAH)}: {nama}')
        except Exception as e:  # noqa: BLE001 - semua galat dilaporkan sebagai kegagalan langkah
            HASIL.append((no, nama, False, str(e)))
            print(f'GAGAL  langkah {no}/{len(LANGKAH)}: {nama} -> {e}')
            gagal_di = no
            break
    tulis_laporan(gagal_di)
    if gagal_di:
        print(f'\nALUR UTAMA GAGAL pada langkah {gagal_di}: {LANGKAH[gagal_di - 1][0]}')
        return 1
    print(f'\nALUR UTAMA LULUS: {len(LANGKAH)} langkah')
    return 0


if __name__ == '__main__':
    sys.exit(main())
