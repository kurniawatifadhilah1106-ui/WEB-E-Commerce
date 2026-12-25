#!/usr/bin/env python3
"""Membuat docs/database/PUSTAKA-ROUTINE.md: dokumentasi seluruh function, procedure, trigger, dan event
beserta contoh pemakaian. Gagal bila ada objek basis data yang belum memiliki penjelasan (fitur 71).

Pemakaian: python3 scripts/gen_routine_docs.py [nama_db] [-u user] [-p password]
"""
import argparse, os, subprocess, sys

ap = argparse.ArgumentParser(); ap.add_argument('db', nargs='?', default='toko_ci4'); ap.add_argument('-u', default='root'); ap.add_argument('-p', default=''); a = ap.parse_args()
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))


def q(sql):
    cmd = ['mysql', '-u' + a.u, '-N', '-B', '-e', sql]
    if a.p:
        cmd.insert(2, '-p' + a.p)
    r = subprocess.run(cmd, capture_output=True, text=True)
    if r.returncode:
        sys.exit(r.stderr)
    return [l.split('\t') for l in r.stdout.splitlines() if l]


ROUTINES = {
    'fn_total_item': ('Menghitung subtotal satu rincian (harga x jumlah). Menghasilkan NULL bila harga negatif atau jumlah negatif.', "SELECT fn_total_item(25000, 4);  -- 100000"),
    'fn_harga_setelah_diskon': ('Harga setelah dipotong diskon nominal; NULL bila diskon lebih besar dari harga.', "SELECT fn_harga_setelah_diskon(100000, 10000);  -- 90000"),
    'fn_valid_email': ('Memeriksa format email (1 = valid). Dipakai trigger pengguna.', "SELECT fn_valid_email('nama@contoh.id');  -- 1"),
    'fn_valid_telepon': ('Memeriksa nomor seluler Indonesia (08xx, 62xx, +62xx).', "SELECT fn_valid_telepon('081234567890');  -- 1"),
    'fn_valid_kode': ('Memeriksa format kode peran/izin: huruf kecil, angka, titik, garis bawah, diawali huruf.', "SELECT fn_valid_kode('produk.view');  -- 1"),
    'sp_reservasi_produk': ('Menahan stok untuk satu rincian pesanan secara atomik. Keluaran: kode galat OK, STOK_TIDAK_CUKUP, PRODUK_TIDAK_TERSEDIA, JUMLAH_TIDAK_VALID, PESANAN_TIDAK_ADA.', "CALL sp_reservasi_produk(12, 3, 1, NULL, @ok, @pesan, @kode); SELECT @ok, @pesan, @kode;"),
    'sp_lepas_reservasi_pesanan': ('Mengembalikan stok seluruh reservasi aktif sebuah pesanan dan mencatat mutasi pembalikan.', "CALL sp_lepas_reservasi_pesanan(12, 1, @dilepas);"),
    'sp_lepas_reservasi_kedaluwarsa': ('Memakai kursor untuk membatalkan semua pesanan yang reservasinya sudah kedaluwarsa, mengembalikan stok, dan mencatat riwayat. Dijadwalkan event ev_lepas_reservasi_kedaluwarsa.', "CALL sp_lepas_reservasi_kedaluwarsa(@n); SELECT @n;"),
    'sp_tutup_periode': ('Mengunci periode bulanan; data keuangan periode itu tidak dapat diubah (dijaga trigger).', "CALL sp_tutup_periode(2026, 10, 1, @ok, @pesan);"),
    'sp_buka_periode': ('Membuka kembali periode terkunci; wajib beralasan minimal 10 karakter dan tercatat di riwayat_periode.', "CALL sp_buka_periode(2026, 10, 1, 'Koreksi data penjualan', @ok, @pesan);"),
    'sp_anonimisasi_pengguna': ('Menganonimkan data pribadi pengguna (hak penghapusan data); Admin Utama dilindungi.', "CALL sp_anonimisasi_pengguna(25, 25, @ok, @pesan);"),
    'sp_refresh_rekap_penjualan': ('Membangun ulang rekap penjualan harian 90 hari terakhir (idempotent). Dijadwalkan event ev_refresh_daily_sales.', "CALL sp_refresh_rekap_penjualan();"),
    'sp_hitung_denda_terlambat': ('Memakai kursor untuk menghitung biaya keterlambatan pesanan belum dibayar (persen per jam, dengan batas maksimal). Aman dijalankan ulang.', "CALL sp_hitung_denda_terlambat(0.5, 5, @n); SELECT @n;"),
    'sp_batch_audit_review': ('Memproses sejumlah pengguna aktif untuk tinjauan hak akses berkala (batas 1-500).', "CALL sp_batch_audit_review(100, @jumlah);"),
    'sp_pesanan_member': ('Daftar pesanan terbaru seorang pelanggan (maksimal 100).', "CALL sp_pesanan_member(25, 20);"),
}
TRIGGERS = {
    'trg_audit_hash_after_insert': 'Menghitung dan menyimpan hash berantai setiap baris audit baru.',
    'trg_audit_immutable_delete': 'Menolak penghapusan baris audit.',
    'trg_audit_immutable_update': 'Menolak perubahan baris audit.',
    'trg_izin_validate_insert': 'Menolak kode izin berformat salah saat ditambah.',
    'trg_izin_validate_update': 'Menolak kode izin berformat salah saat diubah.',
    'trg_keputusan_no_delete': 'Keputusan dokumen tidak boleh dihapus.',
    'trg_keputusan_no_update': 'Keputusan dokumen tidak boleh diubah.',
    'trg_keputusan_sod': 'Pemisahan tugas: pembuat dokumen tidak boleh memutuskan dokumennya sendiri.',
    'trg_kurs_no_overlap': 'Menolak kurs yang rentang berlakunya tumpang tindih untuk pasangan mata uang yang sama.',
    'trg_stock_movement_validate': 'Memastikan mutasi stok seimbang (stok sesudah = sebelum + jumlah) dan tidak negatif.',
    'trg_pengguna_atasan_guard': 'Menolak pengguna menjadi atasan dirinya sendiri.',
    'trg_user_audit_delete': 'Mencatat penghapusan pengguna ke audit.',
    'trg_user_audit_insert': 'Mencatat penambahan pengguna ke audit.',
    'trg_user_audit_update': 'Mencatat perubahan pengguna (nilai lama dan baru) ke audit.',
    'trg_user_validate_insert': 'Memvalidasi email dan telepon pengguna baru memakai function validasi.',
    'trg_user_validate_update': 'Memvalidasi email dan telepon saat diubah.',
    'trg_peran_validate_insert': 'Menolak kode peran berformat salah saat ditambah.',
    'trg_peran_validate_update': 'Menolak kode peran berformat salah saat diubah.',
    'trg_perubahan_hak_sod': 'Pemohon tidak boleh menyetujui permintaan perubahan hak aksesnya sendiri.',
    'trg_order_audit_delete': 'Mencatat penghapusan pesanan ke audit.',
    'trg_order_audit_insert': 'Mencatat pembuatan pesanan ke audit.',
    'trg_order_audit_update': 'Mencatat perubahan pesanan ke audit.',
    'trg_order_number_before_insert': 'Membuat nomor pesanan dan token otomatis.',
    'trg_pesanan_jatuh_tempo': 'Mengisi batas pembayaran 12 jam bila belum diisi.',
    'trg_pesanan_periode_delete': 'Menolak penghapusan pesanan pada periode terkunci.',
    'trg_pesanan_periode_update': 'Menolak perubahan data keuangan pesanan pada periode terkunci.',
    'trg_pesanan_status_guard': 'Pesanan berstatus akhir tidak boleh berpindah status.',
    'trg_item_periode_delete': 'Menolak penghapusan rincian pada periode terkunci.',
    'trg_item_periode_insert': 'Menolak penambahan rincian pada periode terkunci.',
    'trg_item_periode_update': 'Menolak perubahan rincian pada periode terkunci.',
    'trg_order_item_total_after_delete': 'Menghitung ulang total pesanan setelah rincian dihapus.',
    'trg_order_item_total_after_insert': 'Menghitung ulang total pesanan setelah rincian ditambah.',
    'trg_order_item_total_after_update': 'Menghitung ulang total pesanan setelah rincian diubah.',
    'trg_order_item_validate': 'Memvalidasi rincian baru (jumlah dan harga) dan mengisi subtotal.',
    'trg_order_item_validate_update': 'Memvalidasi rincian yang diubah.',
    'trg_product_audit_delete': 'Mencatat penghapusan produk ke audit.',
    'trg_product_audit_insert': 'Mencatat penambahan produk ke audit.',
    'trg_product_audit_update': 'Mencatat perubahan produk ke audit.',
    'trg_product_guard_insert': 'Menolak produk baru berharga nol/negatif atau stok negatif.',
    'trg_product_guard_update': 'Menolak perubahan produk menjadi berharga nol/negatif atau stok negatif.',
}
EVENTS = {
    'ev_refresh_daily_sales': ('Setiap hari membangun ulang rekap penjualan harian.', "ALTER EVENT ev_refresh_daily_sales ON SCHEDULE EVERY 2 SECOND;  -- uji jadwal singkat"),
    'ev_lepas_reservasi_kedaluwarsa': ('Setiap menit membatalkan pesanan dengan reservasi stok kedaluwarsa.', "SELECT event_name, interval_value FROM information_schema.events;"),
    'ev_hitung_denda_terlambat': ('Setiap jam menghitung biaya keterlambatan pesanan.', "SELECT * FROM denda_pesanan;"),
}
DB = a.db
routines = q(f"select routine_type,routine_name from information_schema.routines where routine_schema='{DB}' order by 1,2")
triggers = q(f"select trigger_name,event_object_table,action_timing,event_manipulation from information_schema.triggers where trigger_schema='{DB}' order by 2,1")
events = q(f"select event_name,interval_value,interval_field from information_schema.events where event_schema='{DB}' order by 1")
missing = [r[1] for r in routines if r[1] not in ROUTINES] + [t[0] for t in triggers if t[0] not in TRIGGERS] + [e[0] for e in events if e[0] not in EVENTS]
if missing:
    sys.exit('Objek tanpa dokumentasi: ' + ', '.join(missing))
params = {}
for r in q(f"select specific_name,parameter_mode,parameter_name,dtd_identifier from information_schema.parameters where specific_schema='{DB}' and parameter_name is not null order by specific_name,ordinal_position"):
    params.setdefault(r[0], []).append(f'{r[1]} {r[2]} {r[3]}')
out = ['# Pustaka Routine Basis Data Toko Online', '', f'Dibuat otomatis oleh `scripts/gen_routine_docs.py` dari skema `{DB}`: {len(routines)} function/procedure, {len(triggers)} trigger, {len(events)} event. Setiap objek punya penjelasan dan contoh pemakaian. Uji otomatis: `python3 tests/database/run_routine_tests.py`.', '', '## Function dan Procedure', '']
for t, n in routines:
    d, ex = ROUTINES[n]
    out += [f'### `{n}` ({t.lower()})', '', d, '']
    if n in params:
        out += ['Parameter: ' + '; '.join(f'`{p}`' for p in params[n]), '']
    out += ['Contoh pemakaian:', '', '```sql', ex, '```', '']
out += ['## Trigger', '', '| Trigger | Tabel | Waktu | Peristiwa | Fungsi |', '|---|---|---|---|---|']
for n, tbl, tm, ev in triggers:
    out.append(f'| `{n}` | `{tbl}` | {tm} | {ev} | {TRIGGERS[n]} |')
out += ['', '**Contoh pemakaian trigger** (dijalankan otomatis oleh basis data):', '', '```sql', "INSERT INTO pengguna(nama,email,peran,aktif) VALUES('X','bukan-email','member',1);  -- ditolak trg_user_validate_insert", '```', '', '## Event terjadwal', '', 'Aktifkan penjadwal: `SET GLOBAL event_scheduler = ON;` (atau `event_scheduler=ON` di my.cnf).', '']
for n, iv, fld in events:
    d, ex = EVENTS[n]
    out += [f'### `{n}`', '', f'{d} Jadwal: setiap {iv} {fld}.', '', 'Contoh pemakaian:', '', '```sql', ex, '```', '']
os.makedirs(os.path.join(ROOT, 'docs', 'database'), exist_ok=True)
open(os.path.join(ROOT, 'docs', 'database', 'PUSTAKA-ROUTINE.md'), 'w', encoding='utf-8').write('\n'.join(out))
print(f'OK: {len(routines)} routine, {len(triggers)} trigger, {len(events)} event')
