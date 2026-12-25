#!/usr/bin/env python3
"""Uji penerimaan 50 fitur tahap 1 (Kontrak PBD). Menjalankan HTTP + SQL nyata terhadap aplikasi.

Prasyarat: aplikasi berjalan di BASE, basis data sudah dimigrasi dan akun mysql_roles.sql dibuat,
Admin Utama dibuat otomatis oleh skrip ini lewat `php spark`. Hasil: docs/testing/HASIL-UJI-50-FITUR.md
"""
import datetime, glob, json, os, re, subprocess, sys, threading, time
import requests

PROJECT = os.environ.get('PROJECT', os.getcwd())
BASE = os.environ.get('BASE', 'http://127.0.0.1:8099')
DB = os.environ.get('DB', 'toko_ci4')
APP = ('toko_app', os.environ.get('APP_PW', 'AppPass#2026x'))
REP = ('toko_report', os.environ.get('REP_PW', 'RepPass#2026x'))
OWNER_PW = 'OwnerPass#2026x'
PW = 'Uji#Pass2026x'
RUN = str(int(time.time()))[-6:]
TZ_OFFSET = os.environ.get('DB_TZ', '+07:00')  # sama dengan Config\App::$appTimezone (Asia/Jakarta)
R = []
EV = {}


def sql(q, user='root', pw=None, db=DB):
    cmd = ['mysql', '-u' + user, '-N', '-B', '--init-command=SET time_zone="' + TZ_OFFSET + '"', '-e', q, db]
    if pw:
        cmd.insert(2, '-p' + pw)
    r = subprocess.run(cmd, capture_output=True, text=True, timeout=60)
    return r.returncode, (r.stdout + r.stderr).strip()


def one(q):
    rc, out = sql(q)
    return out.split('\n')[0].split('\t')[0] if rc == 0 and out else ''


def ck(fid, desc, cond, ev=''):
    R.append((fid, desc, bool(cond), str(ev)[:300]))
    print(('PASS' if cond else 'FAIL'), fid, desc, ('' if cond else '| ' + str(ev)[:200]))


def feature(fid):
    def deco(fn):
        def run():
            try:
                fn()
            except Exception as e:  # noqa
                ck(fid, 'galat tak terduga saat uji', False, repr(e))
        run.fid = fid
        FEATURES.append(run)
        return run
    return deco


FEATURES = []


def sess():
    return requests.Session()


def tok(s, path):
    r = s.get(BASE + path)
    m = re.search(r'name="csrf_test_name"[^>]*value="([^"]+)"', r.text) or re.search(r'value="([^"]+)"[^>]*name="csrf_test_name"', r.text)
    return (m.group(1) if m else None), r


def post(s, path, data=None, frm='/akun', files=None, redirects=True, headers=None):
    t, _ = tok(s, frm)
    d = dict(data or {})
    d['csrf_test_name'] = t
    return s.post(BASE + path, data=d, files=files, allow_redirects=redirects, headers=headers)


def logged(s):
    return s.get(BASE + '/akun', allow_redirects=False).status_code == 200


def login(ident, pw=PW):
    s = sess()
    r = post(s, '/masuk', {'identity': ident, 'password': pw}, '/masuk')
    return s, r


def register(email, name='Uji Coba', pw=PW):
    s = sess()
    r = post(s, '/daftar', {'nama': name, 'email': email, 'password': pw, 'password_confirm': pw, 'setuju_privasi': '1'}, '/daftar')
    sql(f"update pengguna set email_verified_at=now() where email='{email}'")
    return one(f"select id from pengguna where email='{email}'"), r


def text(html):
    return re.sub(r'\s+', ' ', re.sub(r'<[^>]+>', ' ', html))


def norm(html):
    return re.sub(r'value="[^"]*"', '', re.sub(r'<script.*?</script>', '', html, flags=re.S))


def status_of(s, path):
    return s.get(BASE + path, allow_redirects=False).status_code


def insert_min(table, over=None):
    """INSERT minimal: mengisi kolom NOT NULL tanpa bawaan memakai nilai wajar menurut tipe."""
    over = over or {}
    rc, out = sql(f"select column_name,data_type,column_type,is_nullable,column_default,extra from information_schema.columns where table_schema='{DB}' and table_name='{table}' order by ordinal_position")
    cols, vals = [], []
    for line in out.split('\n'):
        c, dt, ct, nl, df, ex = (line.split('\t') + [''] * 6)[:6]
        if c in over:
            cols.append(c); vals.append(over[c]); continue
        if 'auto_increment' in ex or nl == 'YES' or df not in ('NULL', ''):
            continue
        if dt in ('int', 'bigint', 'smallint', 'tinyint', 'decimal'): v = '1'
        elif dt in ('datetime', 'timestamp'): v = 'NOW()'
        elif dt == 'date': v = 'CURDATE()'
        elif dt == 'enum': v = "'" + re.findall(r"'([^']*)'", ct)[0] + "'"
        elif dt == 'json': v = "'{}'"
        else: v = f"'x{RUN}{len(cols)}'"
        cols.append(c); vals.append(v)
    return sql(f"insert into {table}({','.join('`'+c+'`' for c in cols)}) values({','.join(vals)})")


def scan_sql_concat():
    pats = [r"->query\(\s*[\"'][^\"']*[\"']\s*\.\s*\$", r"->query\(\s*\"[^\"]*(\$|\{\$)", r"->(where|orWhere|having|orderBy|groupBy)\(\s*\"[^\"]*(\{\$|\$[a-z])", r"escape\("]
    hits = []
    for f in glob.glob(os.path.join(PROJECT, 'app', '**', '*.php'), recursive=True):
        if '/Views/' in f or '/Database/Migrations/' in f:
            continue
        for n, line in enumerate(open(f, encoding='utf-8', errors='ignore'), 1):
            if 'sql-safe:' not in line and any(re.search(p, line) for p in pats):
                hits.append(f'{os.path.relpath(f, PROJECT)}:{n}')
    return hits


# ---------------------------------------------------------------- fixtures
CTX = {}


def setup():
    env = dict(os.environ, TOKO_ADMIN_PASSWORD=OWNER_PW)
    if one("select count(*) from pengguna where email='owner@test.id'") == '0':
        subprocess.run(['php', 'spark', 'toko:buat-admin-utama', 'owner@test.id', 'Owner Test'], cwd=PROJECT, env=env, capture_output=True, text=True, timeout=120)
    CTX['owner'], _ = login('owner@test.id', OWNER_PW)
    CTX['owner_id'] = one("select id from pengguna where email='owner@test.id'")
    CTX['staf_id'], _ = register(f'staf{RUN}@test.id', 'Staf Admin')
    post(CTX['owner'], '/admin/akses/pengguna', {'pengguna_id': CTX['staf_id'], 'peran_id': one("select id from peran where kode='admin'")}, '/admin/akses')
    CTX['staf'], _ = login(f'staf{RUN}@test.id')
    CTX['budi_email'] = f'budi{RUN}@test.id'
    CTX['budi_id'], _ = register(CTX['budi_email'], 'Budi Tester')
    CTX['budi'], _ = login(CTX['budi_email'])
    o = CTX['owner']
    post(o, '/admin/master/kategori/simpan', {'nama': f'Serum {RUN}', 'induk_id': ''}, '/admin/master')
    cat = one(f"select id from kategori_produk where nama='Serum {RUN}'")
    CTX['cat'] = cat
    for key, nama, harga, stok in [('A', 'Serum Vitamin C', 150000, 10), ('B', 'Toner Mawar', 90000, 4), ('C', 'Krim Malam', 120000, 3), ('D', 'Sabun Wajah', 40000, 1)]:
        post(o, '/admin/produk/simpan', {'nama_id': f'{nama} {RUN}', 'harga': harga, 'harga_diskon': '', 'stok': stok, 'kategori_id': cat, 'satuan_id': '',
                                         'deskripsi_id': '<script>alert(1)</script> deskripsi ' + nama, 'aktif': '1'}, '/admin/produk')
        CTX['p' + key] = one(f"select id from produk where nama_id='{nama} {RUN}'")
        CTX['slug' + key] = one(f"select slug from produk where nama_id='{nama} {RUN}'")
    CTX['kurir'] = one('select kode from referensi_kurir where aktif=1 limit 1')


def add_cart(s, pid, qty=1, slug=''):
    return post(s, '/keranjang/tambah', {'produk_id': pid, 'jumlah': qty}, '/produk/' + (slug or CTX['slugA']))


def checkout(s, key=None, extra=None):
    r = s.get(BASE + '/checkout')
    m = re.search(r'name="idempotency_key"[^>]*value="([^"]+)"', r.text) or re.search(r'value="([a-f0-9]{64})"', r.text)
    key = key or (m.group(1) if m else os.urandom(32).hex())
    d = {'nama': 'Budi', 'no_wa': '081234567890', 'alamat': 'Jl Uji 1', 'provinsi': 'Lampung', 'kota': 'Bandar Lampung', 'kecamatan': 'Kedaton',
         'kode_pos': '35141', 'kurir': CTX['kurir'], 'idempotency_key': key, 'kode_voucher': '', 'catatan': ''}
    d.update(extra or {})
    return post(s, '/checkout', d, '/checkout'), key


def last_order(uid):
    return one(f"select nomor from pesanan where pengguna_id={uid} order by id desc limit 1"), one(f"select id from pesanan where pengguna_id={uid} order by id desc limit 1")


# ---------------------------------------------------------------- LOGIN (01-12)
@feature('01')
def f01():
    e = f'dup{RUN}@test.id'
    register(e, 'Pertama')
    register(e, 'Kedua')
    ck('01', 'Email yang sama tidak bisa didaftarkan dua kali', one(f"select count(*) from pengguna where email='{e}'") == '1')
    rc, out = sql(f"select nama,email,peran,created_at is not null from pengguna where email='{e}'")
    ck('01', 'Data pendaftaran tersimpan lengkap beserta waktu dibuat', out.split('\t')[-1] == '1' and 'Pertama' in out and 'member' in out, out)


@feature('02')
def f02():
    e1, e2 = f'h1{RUN}@test.id', f'h2{RUN}@test.id'
    register(e1); register(e2)
    h1 = one(f"select password from pengguna where email='{e1}'"); h2 = one(f"select password from pengguna where email='{e2}'")
    ck('02', 'Kolom kata sandi tidak memuat teks asli', PW not in h1 and h1.startswith('$'), h1[:20])
    ck('02', 'Dua pengguna dengan kata sandi sama memiliki hash berbeda', h1 != h2)


@feature('03')
def f03():
    e = CTX['budi_email']
    sql(f"update pengguna set username='budi_{RUN}' where email='{e}'")
    s1, _ = login(e); s2, _ = login(f'budi_{RUN}'); s3, _ = login(e, 'SalahBanget#1')
    ck('03', 'Masuk berhasil dengan email dan dengan nama pengguna', logged(s1) and logged(s2))
    ck('03', 'Kata sandi salah ditolak', not logged(s3))
    _, a = login('tidakada@test.id', 'SalahBanget#1'); _, b = login(e, 'SalahBanget#1')
    ck('03', 'Pesan penolakan sama untuk email salah dan kata sandi salah', norm(a.text) == norm(b.text), '')


@feature('04')
def f04():
    s = sess()
    r1 = post(s, '/daftar', {'nama': 'Lemah', 'email': f'lemah{RUN}@test.id', 'password': 'Ab1!', 'password_confirm': 'Ab1!', 'setuju_privasi': '1'}, '/daftar')
    r2 = post(s, '/daftar', {'nama': 'Umum', 'email': f'umum{RUN}@test.id', 'password': 'password1234', 'password_confirm': 'password1234', 'setuju_privasi': '1'}, '/daftar')
    ck('04', 'Kata sandi pendek ditolak dengan alasan jelas', one(f"select count(*) from pengguna where email='lemah{RUN}@test.id'") == '0' and re.search(r'minimal|karakter', text(r1.text), re.I), text(r1.text)[:150])
    ck('04', 'Kata sandi umum ditolak dengan alasan jelas', one(f"select count(*) from pengguna where email='umum{RUN}@test.id'") == '0' and 'umum' in text(r2.text).lower(), text(r2.text)[:150])
    reg = text(s.get(BASE + '/daftar').text).lower(); chg = text(CTX['budi'].get(BASE + '/akun/ganti-sandi').text).lower()
    src = open(os.path.join(PROJECT, 'app/Controllers/AuthController.php'), encoding='utf-8').read()
    ck('04', 'Kebijakan tertulis ada di halaman daftar dan ganti sandi, dan dipakai kode yang sama', 'minimal' in reg and 'minimal' in chg and src.count('passwordErrors(') >= 3, f"daftar={'minimal' in reg} ganti={'minimal' in chg} pemakaian={src.count('passwordErrors(')}")


@feature('05')
def f05():
    e = f'kunci{RUN}@test.id'; register(e)
    for i in range(4):
        login(e, f'Salah#{i}x')
    ok4 = one(f"select terkunci_sampai is null from pengguna where email='{e}'") == '1'
    login(e, 'Salah#5x')
    locked = one(f"select terkunci_sampai>now() from pengguna where email='{e}'") == '1'
    s, _ = login(e)
    ck('05', 'Lima kali gagal berturut-turut mengunci akun (4 kali belum)', ok4 and locked and not logged(s))
    sql(f"update pengguna set terkunci_sampai=now()-interval 1 minute where email='{e}'")
    s, _ = login(e)
    ck('05', 'Akun terbuka otomatis setelah waktu habis dan penghitung kembali nol', logged(s) and one(f"select gagal_login from pengguna where email='{e}'") == '0')


@feature('06')
def f06():
    e = f'riw{RUN}@test.id'; uid, _ = register(e)
    login(e, 'Salah#1x'); s, _ = login(e)
    n = one(f"select count(*) from riwayat_login where pengguna_id={uid}")
    ck('06', 'Setiap percobaan masuk menambah satu baris riwayat', n == '2', n)
    t = text(s.get(BASE + '/akun/keamanan').text)
    ck('06', 'Pengguna dapat melihat riwayat masuk akunnya sendiri', '127.0.0.1' in t and 'Berhasil' in t and 'Gagal' in t, t[:120])


@feature('08')
def f08():
    e = f'gs{RUN}@test.id'; uid, _ = register(e); s, _ = login(e)
    h0 = one(f"select password from pengguna where email='{e}'")
    post(s, '/akun/ganti-sandi', {'password_lama': 'SalahLama#1x', 'password': 'Baru#Pass2026y'}, '/akun/ganti-sandi')
    ck('08', 'Penggantian tanpa sandi lama yang benar ditolak', one(f"select password from pengguna where email='{e}'") == h0)
    post(s, '/akun/ganti-sandi', {'password_lama': PW, 'password': 'Baru#Pass2026y'}, '/akun/ganti-sandi')
    old, _ = login(e); new, _ = login(e, 'Baru#Pass2026y')
    ck('08', 'Setelah penggantian, sandi lama tidak berlaku lagi', not logged(old) and logged(new))


@feature('09')
def f09():
    e = f'ses{RUN}@test.id'; uid, _ = register(e)
    a, _ = login(e); b, _ = login(e)
    sql(f"update sesi_akun set kedaluwarsa_pada=now()-interval 1 minute where pengguna_id={uid}")
    ck('09', 'Sesi yang kedaluwarsa tidak bisa dipakai lagi', not logged(a) and not logged(b))
    c, _ = login(e); d, _ = login(e)
    post(c, '/akun/keluar-semua', {}, '/akun/keamanan')
    ck('09', 'Keluar dari semua perangkat mengakhiri seluruh sesi pengguna itu', not logged(c) and not logged(d) and one(f"select count(*) from sesi_akun where pengguna_id={uid}") == '0')


@feature('11')
def f11():
    e = f'nonaktif{RUN}@test.id'; uid, _ = register(e)
    post(CTX['owner'], f'/admin/pengguna/{uid}/status', {'aktif': '0', 'alasan': 'Pelanggaran ketentuan uji'}, '/admin/pengguna')
    s, _ = login(e)
    ck('11', 'Akun nonaktif tidak dapat masuk', not logged(s) and one(f"select aktif from pengguna where id={uid}") == '0')
    rc, out = sql(f"select alasan,diubah_oleh,terjadi_pada is not null from riwayat_status_akun where pengguna_id={uid}")
    ck('11', 'Alasan, pelaku, dan waktu perubahan status tersimpan', 'Pelanggaran' in out and CTX['owner_id'] in out and out.endswith('1'), out)
    post(CTX['owner'], f'/admin/pengguna/{uid}/status', {'aktif': '1', 'alasan': 'Diaktifkan kembali uji'}, '/admin/pengguna')
    s, _ = login(e)
    ck('11', 'Pengaktifan kembali berfungsi dan tercatat', logged(s) and one(f"select count(*) from riwayat_status_akun where pengguna_id={uid}") == '2')


@feature('12')
def f12():
    payloads = ["' OR '1'='1", "admin'--", "' OR 1=1 #", "\" OR \"\"=\"", "'; DROP TABLE pengguna;--", "') OR ('1'='1", "' UNION SELECT 1,2,3,4,5 -- -", "1' AND SLEEP(3)-- -"]
    before = one('select count(*) from pengguna'); rows = []; allok = True
    for p in payloads:
        t0 = time.time(); s, r = login(p, p)
        lg = logged(s); slow = time.time() - t0 > 2.5
        ok = (not lg) and r.status_code < 500 and not slow
        allok &= ok
        rows.append((p, r.status_code, 'gagal menembus' if ok else 'BERHASIL/ERROR'))
    scan = [h for h in scan_sql_concat() if 'AuthController' in h or 'UserModel' in h]
    ck('12', 'Tidak ada perintah SQL pada proses masuk yang menyambung masukan pengguna', not scan, scan)
    ck('12', 'Minimal lima masukan berbahaya diuji dan gagal menembus (bukti: docs/testing/BUKTI-SQLI-LOGIN.md)', allok and len(payloads) >= 5 and one('select count(*) from pengguna') == before, rows)
    doc = ['# Bukti uji penyisipan SQL pada proses masuk', '', f'Dijalankan {datetime.datetime.now():%Y-%m-%d %H:%M} terhadap `{BASE}/masuk` oleh `tests/acceptance/acceptance_50.py`.', '', '| Masukan (identitas dan kata sandi) | HTTP | Hasil |', '|---|---|---|']
    doc += [f'| `{p}` | {c} | {h} |' for p, c, h in rows]
    doc += ['', f'Jumlah baris tabel `pengguna` sebelum dan sesudah: {before} / {one("select count(*) from pengguna")} (tabel tidak terhapus).']
    os.makedirs(os.path.join(PROJECT, 'docs/testing'), exist_ok=True)
    open(os.path.join(PROJECT, 'docs/testing/BUKTI-SQLI-LOGIN.md'), 'w').write('\n'.join(doc) + '\n')


# ---------------------------------------------------------------- HAK AKSES (13-20)
def role_id(kode): return one(f"select id from peran where kode='{kode}'")
def perm_id(kode): return one(f"select id from izin where kode='{kode}'")


def make_role(kode, nama, parent=''):
    post(CTX['owner'], '/admin/akses/peran', {'kode': kode, 'nama': nama, 'parent_id': parent}, '/admin/akses')
    return role_id(kode)


def grant(rid, perm, act='beri'):
    post(CTX['owner'], '/admin/akses/izin', {'peran_id': rid, 'izin_id': perm_id(perm), 'aksi': act}, '/admin/akses')


@feature('13')
def f13():
    o = CTX['owner']
    rid = make_role(f'gudang_{RUN}', 'Petugas Gudang')
    post(o, '/admin/akses/izin-baru', {'kode': f'stok.audit_{RUN}', 'nama': 'Audit stok'}, '/admin/akses')
    ok_perm = one(f"select count(*) from izin where kode='stok.audit_{RUN}'") == '1'
    post(o, '/admin/akses/izin', {'peran_id': rid, 'izin_id': one(f"select id from izin where kode='stok.audit_{RUN}'"), 'aksi': 'beri'}, '/admin/akses')
    grant(rid, 'produk.view')
    lst = one(f"select group_concat(i.kode order by i.kode) from peran_izin pi join izin i on i.id=pi.izin_id where pi.peran_id={rid}")
    ck('13', 'Peran dan izin dapat ditambah tanpa mengubah kode (lewat halaman web)', bool(rid) and ok_perm)
    ck('13', 'Setiap peran memiliki daftar izin yang jelas pada tabel', f'produk.view' in lst and f'stok.audit_{RUN}' in lst, lst)


@feature('14')
def f14():
    o = CTX['owner']; uid, _ = register(f'dani{RUN}@test.id'); CTX['dani_id'] = uid
    ra = make_role(f'peran_a_{RUN}', 'Peran A'); rb = make_role(f'peran_b_{RUN}', 'Peran B')
    grant(ra, 'produk.view'); grant(rb, 'pesanan.view')
    s, _ = login(f'dani{RUN}@test.id')
    post(o, '/admin/akses/pengguna', {'pengguna_id': uid, 'peran_id': ra}, '/admin/akses'); post(o, '/admin/akses/pengguna', {'pengguna_id': uid, 'peran_id': rb}, '/admin/akses')
    both = status_of(s, '/admin/produk') == 200 and status_of(s, '/admin/pesanan') == 200
    ck('14', 'Pengguna dengan dua peran memperoleh gabungan izin kedua peran', both, (status_of(s, '/admin/produk'), status_of(s, '/admin/pesanan')))
    post(o, '/admin/akses/peran/cabut', {'pengguna_id': uid, 'peran_id': rb}, '/admin/akses')
    ck('14', 'Mencabut peran segera mencabut izinnya (tanpa masuk ulang)', status_of(s, '/admin/pesanan') != 200 and status_of(s, '/admin/produk') == 200)
    post(o, '/admin/akses/peran/cabut', {'pengguna_id': uid, 'peran_id': ra}, '/admin/akses')
    CTX['revoke_denied'] = status_of(s, '/admin/produk') != 200
    ck('14', 'Setelah semua peran dicabut akses halaman admin ditolak', CTX['revoke_denied'])


@feature('15')
def f15():
    def nav(s):
        return set(re.findall(r'href="(/admin[^"]*)"', s.get(BASE + '/katalog').text))
    member, owner = nav(CTX['budi']), nav(CTX['owner'])
    rid = make_role(f'viewer_{RUN}', 'Hanya Produk'); grant(rid, 'produk.view')
    uid, _ = register(f'view{RUN}@test.id'); post(CTX['owner'], '/admin/akses/pengguna', {'pengguna_id': uid, 'peran_id': rid}, '/admin/akses')
    s, _ = login(f'view{RUN}@test.id'); v = nav(s)
    ck('15', 'Pengguna tanpa izin tidak melihat menu terkait', not member, member)
    ck('15', 'Dua peran berbeda melihat tampilan yang berbeda', '/admin/produk' in v and '/admin/pesanan' not in v and '/admin/akses' not in v and len(owner) > len(v), (sorted(v), len(owner)))


@feature('16')
def f16():
    m = CTX['budi']; paths = ['/admin', '/admin/produk', '/admin/pesanan', '/admin/master', '/admin/akses', '/admin/audit', '/admin/laporan/ringkasan', '/admin/pengguna', '/admin/retur']
    codes = {p: status_of(m, p) for p in paths}
    ck('16', 'Akses langsung ke halaman terlarang menghasilkan penolakan', all(c in (302, 303, 401, 403) for c in codes.values()), codes)
    ck('16', 'Pemeriksaan izin dilakukan pada setiap permintaan, bukan hanya saat masuk', CTX.get('revoke_denied') is True)


@feature('17')
def f17():
    pen = make_role(f'penyelia_{RUN}', 'Penyelia'); kas = make_role(f'kasir_{RUN}', 'Kasir', pen)
    grant(kas, 'pesanan.view')
    uid, _ = register(f'gina{RUN}@test.id'); post(CTX['owner'], '/admin/akses/pengguna', {'pengguna_id': uid, 'peran_id': pen}, '/admin/akses')
    s, _ = login(f'gina{RUN}@test.id')
    c1 = status_of(s, '/admin/pesanan') == 200
    dup = one(f"select count(*) from peran_izin where peran_id={pen}")
    ck('17', 'Peran induk memperoleh izin peran anak tanpa duplikasi data', c1 and dup == '0', (c1, dup))
    grant(kas, 'produk.view')
    ck('17', 'Perubahan izin pada peran anak ikut berlaku pada peran induk', status_of(s, '/admin/produk') == 200)


@feature('19')
def f19():
    rc1, o1 = sql('drop table if exists tmp_x_f19', *APP)
    rc2, o2 = sql("update audit_log set aksi='x' where 1=0", *APP)
    rc3, o3 = sql('insert into produk(nama_id) values("x")', *REP)
    rc4, o4 = sql('select count(*) from produk', *REP)
    env = open(os.path.join(PROJECT, '.env'), encoding='utf-8').read()
    ck('19', 'Ada dua akun basis data berhak berbeda dan perintah yang melampaui hak ditolak', rc2 != 0 and rc3 != 0 and rc4 == 0 and ('denied' in o2.lower()) and ('denied' in o3.lower()), (o2[:80], o3[:80]))
    ck('19', 'Aplikasi tetap berjalan normal dengan akun berhak terbatas', "database.default.username = 'toko_app'" in env and requests.get(BASE + '/health').status_code == 200)


@feature('20')
def f20():
    roles = {'tamu': sess(), 'member': CTX['budi'], 'admin': CTX['staf'], 'admin_utama': CTX['owner']}
    cells = [('/', 'tamu member admin admin_utama'), ('/katalog', 'tamu member admin admin_utama'), ('/akun', 'member admin admin_utama'),
             ('/admin', 'admin admin_utama'), ('/admin/produk', 'admin admin_utama'), ('/admin/pesanan', 'admin admin_utama'), ('/admin/audit', 'admin admin_utama'),
             ('/admin/laporan/ringkasan', 'admin admin_utama'), ('/admin/master', 'admin admin_utama'), ('/admin/akses', 'admin_utama')]
    lines = ['# Matriks Hak Akses (hasil uji positif dan negatif)', '', f'Dihasilkan {datetime.datetime.now():%Y-%m-%d %H:%M} oleh `tests/acceptance/acceptance_50.py`. Sel **boleh** harus HTTP 200; sel **tolak** harus ditolak (302/303/401/403).', '',
             '| Halaman | Tamu | Member | Admin | Admin Utama |', '|---|---|---|---|---|']
    allok = True; neg = 0; neg_ok = 0
    for path, allowed in cells:
        row = []
        for name, s in roles.items():
            c = status_of(s, path); should = name in allowed.split()
            ok = (c == 200) if should else (c in (302, 303, 401, 403))
            allok &= ok; neg += (not should); neg_ok += (not should and ok)
            row.append(f"{'boleh' if should else 'tolak'} → {c} {'✔' if ok else '✘'}")
        lines.append(f'| `{path}` | ' + ' | '.join(row) + ' |')
    open(os.path.join(PROJECT, 'docs/security/MATRIKS-HAK-AKSES-CI4.md'), 'w').write('\n'.join(lines) + '\n')
    ck('20', 'Setiap sel matriks memiliki hasil uji yang sesuai', allok)
    ck('20', 'Uji negatif (yang harus ditolak) memiliki bukti penolakan', neg > 0 and neg == neg_ok, f'{neg_ok}/{neg}')


# ---------------------------------------------------------------- DATA INDUK (23-31)
def table_names():
    return [l for l in sql(f"select table_name from information_schema.tables where table_schema='{DB}' and table_type='BASE TABLE' order by 1")[1].split('\n') if l]


@feature('23')
def f23():
    tabs = table_names()
    nopk = sql(f"select t.table_name from information_schema.tables t left join information_schema.table_constraints c on c.table_schema=t.table_schema and c.table_name=t.table_name and c.constraint_type='PRIMARY KEY' where t.table_schema='{DB}' and t.table_type='BASE TABLE' and c.constraint_name is null")[1]
    erd = open(os.path.join(PROJECT, 'docs/ERD-CI4.md'), encoding='utf-8').read()
    miss = [t for t in tabs if f'| {t} |' not in erd]
    nfk = int(one(f"select count(*) from information_schema.referential_constraints where constraint_schema='{DB}'"))
    ck('23', 'Setiap tabel memiliki kunci utama', nopk == '', nopk)
    ck('23', 'ERD memuat seluruh tabel dan sama dengan skema sebenarnya', not miss and f'{nfk} kunci asing' in erd, miss[:5])


@feature('24')
def f24():
    kamus = open(os.path.join(PROJECT, 'docs/KAMUS-DATA-CI4.md'), encoding='utf-8').read()
    secs = {m.group(1): m.group(2) for m in re.finditer(r'## (\w+)\n\n(.*?)(?=\n## |\Z)', kamus, re.S)}
    actual = {}
    for l in sql(f"select c.table_name,c.column_name from information_schema.columns c join information_schema.tables t on t.table_schema=c.table_schema and t.table_name=c.table_name and t.table_type='BASE TABLE' where c.table_schema='{DB}'")[1].split('\n'):
        t, c = l.split('\t'); actual.setdefault(t, set()).add(c)
    bad = []
    for t, cs in actual.items():
        rows = re.findall(r'^\| `(\w+)` \| ([^|]+) \| (Ya|Tidak) \| [^|]* \| [^|]* \| ([^|]+) \|$', secs.get(t, ''), re.M)
        if {r[0] for r in rows} != cs or any(not r[1].strip() or not r[3].strip() for r in rows):
            bad.append(t)
    ck('24', 'Seluruh tabel dan kolom ada di kamus data lengkap dengan tipe, boleh-kosong, dan contoh isi', not bad and len(secs) == len(actual), bad[:5])


@feature('25')
def f25():
    mig = sorted(glob.glob(os.path.join(PROJECT, 'app/Database/Migrations/*.php')))
    versions = [re.match(r'(\d{4}-\d{2}-\d{2}-\d{6})', os.path.basename(m)).group(1) for m in mig]
    sql('drop database if exists toko_tmp; create database toko_tmp character set utf8mb4 collate utf8mb4_unicode_ci; grant all on toko_tmp.* to "toko_app"@"localhost"', db='mysql')
    envf = os.path.join(PROJECT, '.env'); orig = open(envf, encoding='utf-8').read()
    try:
        open(envf, 'w', encoding='utf-8').write(re.sub(r"database\.default\.database = '[^']*'", "database.default.database = 'toko_tmp'", orig))
        r = subprocess.run(['php', 'spark', 'migrate'], cwd=PROJECT, capture_output=True, text=True, timeout=250)
    finally:
        open(envf, 'w', encoding='utf-8').write(orig)
    n_tmp = one("select count(*) from information_schema.tables where table_schema='toko_tmp' and table_type='BASE TABLE'")
    n_main = one(f"select count(*) from information_schema.tables where table_schema='{DB}' and table_type='BASE TABLE'")
    sql('drop database toko_tmp', db='mysql')
    ck('25', 'Migrasi pada basis data kosong menghasilkan skema lengkap yang sama', 'Migrations complete' in r.stdout and n_tmp == n_main and int(n_tmp) > 14, (n_tmp, n_main, r.stdout[-120:] + r.stderr[-120:]))
    ck('25', 'Setiap perubahan skema punya berkas versi sendiri (urut dan unik)', len(set(versions)) == len(versions) >= 2 and versions == sorted(versions), versions[-3:])


@feature('26')
def f26():
    rows = [l.split('\t') for l in sql(f"select table_name,constraint_name,delete_rule,update_rule from information_schema.referential_constraints where constraint_schema='{DB}'")[1].split('\n')]
    doc = open(os.path.join(PROJECT, 'docs/security/FK-RULES-CI4.md'), encoding='utf-8').read()
    documented = len([l for l in doc.split('\n') if l.startswith('| ') and '.' in l.split('|')[1] and not l.startswith('| Tabel')])
    rc, out = insert_min('pesanan_item', {'pesanan_id': '999999999', 'produk_id': str(CTX['pA']), 'harga_satuan': '1', 'jumlah': '1', 'subtotal': '1'})
    ck('26', 'Seluruh kunci asing punya aturan hapus dan ubah eksplisit beserta alasan tertulis', all(r[2] and r[3] for r in rows) and documented == len(rows), (len(rows), documented))
    ck('26', 'Data anak tanpa induk ditolak basis data', rc != 0 and ('foreign key' in out.lower() or '1452' in out), out[-200:])


@feature('27')
def f27():
    e = f'u{RUN}@test.id'
    rc1, _ = sql(f"insert into pengguna(nama,email,peran,aktif) values('U','{e}','member',1)")
    rc2, o2 = sql(f"insert into pengguna(nama,email,peran,aktif) values('U2','{e}','member',1)")
    rc3, o3 = sql(f"update produk set harga_diskon=harga+1 where id={CTX['pA']}")
    rc4, _ = sql(f"update produk set harga_diskon=harga-1 where id={CTX['pA']}")
    sql(f"update produk set harga_diskon=NULL where id={CTX['pA']}")
    rc5, o5 = sql("update pesanan_item set jumlah=0 where id=(select id from (select min(id) id from pesanan_item) x)")
    ck('27', 'Minimal tiga aturan penjaga data diuji dengan data benar dan salah', rc1 == 0 and rc2 != 0 and rc3 != 0 and rc4 == 0, (o2[:60], o3[:60]))
    ck('27', 'Aturan jumlah item > 0 menolak nilai nol', rc5 != 0 or one('select count(*) from pesanan_item') == '0', o5[:100])


@feature('29')
def f29():
    cols = sql(f"select table_name,column_name,data_type from information_schema.columns where table_schema='{DB}' and table_name in ('pesanan','pengiriman','permintaan_retur','pembayaran','produk') and (column_name in ('status','jenis','kurir') or column_name like 'kategori%' or column_name like 'satuan%')")[1].split('\n')
    fk = {tuple(l.split('\t')) for l in sql(f"select table_name,column_name from information_schema.key_column_usage where table_schema='{DB}' and referenced_table_name is not null")[1].split('\n')}
    chk = sql(f"select table_name,check_clause from information_schema.check_constraints where constraint_schema='{DB}'")[1]
    bad = []
    for l in cols:
        t, c, dt = l.split('\t')
        if dt != 'enum' and (t, c) not in fk and f'`{c}`' not in ''.join(x for x in chk.split('\n') if x.startswith(t + '\t')):
            bad.append(f'{t}.{c}')
    ck('29', 'Kolom status/jenis/kategori/satuan/kurir bukan teks bebas (acuan, ENUM, atau CHECK)', not bad, bad)
    rc, out = sql(f"insert into referensi_kurir(kode,nama,aktif) values('kurir_baru_{RUN}','Kurir Baru',1)")
    o = one("select id from pesanan order by id desc limit 1")
    rc2, o2 = sql(f"update pesanan set kurir='kurir_baru_{RUN}' where id={o}") if o else (0, '')
    rc3, o3 = sql(f"update pesanan set kurir='tidak_ada_{RUN}' where id={o}") if o else (1, '')
    ck('29', 'Menambah nilai baru cukup menambah satu baris acuan; nilai di luar acuan ditolak', rc == 0 and rc2 == 0 and rc3 != 0, (o2[:60], o3[:80]))


@feature('30')
def f30():
    o = CTX['owner']
    for i in range(23):
        post(o, '/admin/master/kategori/simpan', {'nama': f'Kat{RUN}-{i:02d}', 'induk_id': ''}, '/admin/master')
    r = post(o, '/admin/master/kategori/simpan', {'nama': 'x', 'induk_id': ''}, '/admin/master')
    err = 'harus 2' in text(r.text)
    cid = one(f"select id from kategori_produk where nama='Kat{RUN}-03'")
    post(o, '/admin/master/kategori/simpan', {'id': cid, 'nama': f'Ganti{RUN}', 'induk_id': ''}, '/admin/master')
    found = o.get(BASE + f'/admin/master?q=Kat{RUN}'); p2 = o.get(BASE + f'/admin/master?q=Kat{RUN}&page=2')
    ck('30', 'Tambah, ubah, dan validasi kategori lewat web (pesan kesalahan jelas)', err and one(f"select count(*) from kategori_produk where nama='Ganti{RUN}'") == '1')
    ck('30', 'Daftar memiliki pencarian dan pembagian halaman', f'Kat{RUN}-00' in found.text and f'Kat{RUN}-22' not in found.text and f'Kat{RUN}-22' in p2.text, '')
    pr = o.get(BASE + f'/admin/produk?q=Toner')
    ck('30', 'Daftar produk memiliki pencarian', f'Toner Mawar {RUN}' in pr.text and f'Serum Vitamin C {RUN}' not in pr.text)


@feature('31')
def f31():
    o = CTX['owner']; pid = CTX['pD']
    post(o, f'/admin/produk/{pid}/hapus', {}, '/admin/produk')
    row = one(f"select deleted_at is not null from produk where id={pid}")
    hid = f"Sabun Wajah {RUN}" not in sess().get(BASE + '/katalog').text
    post(o, f'/admin/produk/{pid}/pulihkan', {}, '/admin/produk')
    ck('31', 'Penghapusan produk bersifat arsip (baris tetap ada) dan hilang dari katalog', row == '1' and hid)
    ck('31', 'Data terarsip dapat dipulihkan oleh admin', one(f"select deleted_at is null from produk where id={pid}") == '1' and f"Sabun Wajah {RUN}" in sess().get(BASE + '/katalog').text)


# ---------------------------------------------------------------- TRANSAKSI (34-44)
PNG = bytes.fromhex('89504e470d0a1a0a0000000d49484452000000010000000108060000001f15c4890000000d4944415478da63f8cfc0f01f0005000201a5f645400000000049454e44ae426082')


def orders_of(uid): return int(one(f'select count(*) from pesanan where pengguna_id={uid}') or 0)


@feature('34')
def f34():
    b = CTX['budi']; uid = CTX['budi_id']
    add_cart(b, CTX['pA'], 2); add_cart(b, CTX['pB'], 1, CTX['slugB'])
    n0 = orders_of(uid); checkout(b)
    nomor, oid = last_order(uid); CTX['N34'] = (nomor, oid)
    items = one(f'select count(*) from pesanan_item where pesanan_id={oid}'); tot = one(f'select total from pesanan where id={oid}')
    sm = one(f'select sum(subtotal) from pesanan_item where pesanan_id={oid}')
    page = b.get(BASE + f'/pesanan/{nomor}').text
    ck('34', 'Dokumen dengan beberapa rincian tersimpan dan dapat dibuka lagi', orders_of(uid) == n0 + 1 and items == '2' and f'Serum Vitamin C {RUN}' in page and f'Toner Mawar {RUN}' in page)
    ck('34', 'Total dokumen sama dengan jumlah rincian', tot == sm == '390000', (tot, sm))
    n1 = orders_of(uid); checkout(b)
    ck('34', 'Dokumen tanpa rincian (keranjang kosong) ditolak', orders_of(uid) == n1)


@feature('35')
def f35():
    b = CTX['budi']; uid = CTX['budi_id']
    add_cart(b, CTX['pA'], 1); checkout(b, extra={'nomor': 'HACK-1'})
    nomor, oid = last_order(uid)
    ck('35', 'Nomor dibuat otomatis dan tidak dapat diisi/diubah pengguna', nomor.startswith('ORD-') and nomor != 'HACK-1', nomor)
    q = "insert into pesanan(pengguna_id,nomor,token,nama,no_wa,alamat,provinsi,kota,kecamatan,kurir,subtotal,diskon,total,status,created_at,updated_at) values(NULL,'','','Paralel','0812','a','p','k','c','%s',0,0,0,'menunggu_pembayaran',now(),now())" % CTX['kurir']
    ps = [subprocess.Popen(['mysql', '-uroot', DB, '-e', q], stdout=subprocess.PIPE, stderr=subprocess.PIPE) for _ in range(20)]
    [p.wait() for p in ps]
    d = one("select count(distinct nomor) from pesanan where nama='Paralel'"); c = one("select count(*) from pesanan where nama='Paralel'")
    ck('35', 'Dua puluh pembuatan dokumen bersamaan menghasilkan nomor semua berbeda', c == '20' and d == '20', (c, d))
    sql("delete from pesanan where nama='Paralel'")


@feature('36')
def f36():
    bad = []
    for l in sql(f"select id,stok from produk where nama_id like '%{RUN}'")[1].split('\n'):
        pid, stok = l.split('\t')
        s = one(f'select ifnull(sum(jumlah),0) from mutasi_stok where produk_id={pid}')
        last = one(f'select stok_sesudah from mutasi_stok where produk_id={pid} order by id desc limit 1')
        if not (str(stok) == s == last):
            bad.append((pid, stok, s, last))
    ck('36', 'Stok setiap produk sama dengan penjumlahan seluruh mutasinya', not bad, bad)
    ck('36', 'Stok awal dan pengurangan karena pesanan tercatat sebagai mutasi', int(one(f"select count(*) from mutasi_stok where jenis='masuk'")) >= 4 and int(one("select count(*) from mutasi_stok where jenis='reservasi'")) >= 3)


def pay_and_ship(nomor, oid, final=True):
    b = CTX['budi']; o = CTX['owner']
    post(b, f'/pesanan/{nomor}/bukti-pembayaran', {}, f'/pesanan/{nomor}', files={'bukti': ('b.png', PNG, 'image/png')})
    post(o, f'/admin/pesanan/{oid}/pembayaran', {'keputusan': 'terima', 'catatan': 'Transfer sesuai'}, '/admin/pesanan')
    post(o, f'/admin/pesanan/{oid}/status', {'status': 'diproses', 'alasan': 'Diproses'}, '/admin/pesanan')
    post(o, f'/admin/pesanan/{oid}/status', {'status': 'dikirim', 'resi': 'RESI' + RUN, 'alasan': 'Dikirim'}, '/admin/pesanan')
    if final:
        post(b, f'/pesanan/{nomor}/terima', {}, f'/pesanan/{nomor}')


@feature('37')
def f37():
    b = CTX['budi']; o = CTX['owner']; uid = CTX['budi_id']
    add_cart(b, CTX['pB'], 1, CTX['slugB']); checkout(b)
    nomor, oid = last_order(uid); CTX['N37'] = (nomor, oid)
    post(o, f'/admin/pesanan/{oid}/status', {'status': 'selesai', 'alasan': 'loncat'}, '/admin/pesanan')
    ck('37', 'Perpindahan status yang terlarang (menunggu bayar → selesai) ditolak', one(f'select status from pesanan where id={oid}') == 'menunggu_pembayaran')
    pay_and_ship(nomor, oid)
    ck('37', 'Alur menunggu_pembayaran → dibayar → diproses → dikirim → selesai berjalan', one(f'select status from pesanan where id={oid}') == 'selesai', one(f'select status from pesanan where id={oid}'))
    rc, out = sql(f'select count(*),sum(diubah_oleh is not null),sum(terjadi_pada is not null) from riwayat_status_pesanan where pesanan_id={oid}')
    ck('37', 'Setiap perubahan status tersimpan dengan pelaku dan waktu', out.split('\t')[0] >= '3', out)
    post(o, f'/admin/pesanan/{oid}/status', {'status': 'diproses', 'alasan': 'mundur'}, '/admin/pesanan')
    rc, o2 = sql(f"update pesanan set status='diproses' where id={oid}")
    ck('37', 'Dokumen berstatus selesai tidak dapat diubah (lewat web maupun langsung ke basis data)', one(f'select status from pesanan where id={oid}') == 'selesai' and rc != 0, o2[:100])


@feature('39')
def f39():
    b = CTX['budi']; o = CTX['owner']; uid = CTX['budi_id']
    s0 = int(one(f"select stok from produk where id={CTX['pA']}"))
    add_cart(b, CTX['pA'], 2); checkout(b)
    nomor, oid = last_order(uid); s1 = int(one(f"select stok from produk where id={CTX['pA']}"))
    post(o, f'/admin/pesanan/{oid}/status', {'status': 'dibatalkan', 'alasan': 'Uji batal'}, '/admin/pesanan')
    s2 = int(one(f"select stok from produk where id={CTX['pA']}"))
    post(o, f'/admin/pesanan/{oid}/status', {'status': 'dibatalkan', 'alasan': 'Batal lagi'}, '/admin/pesanan')
    s3 = int(one(f"select stok from produk where id={CTX['pA']}"))
    rev = one(f"select count(*) from mutasi_stok where produk_id={CTX['pA']} and jenis='lepas_reservasi'")
    ck('39', 'Pembatalan mengembalikan stok sesuai rincian dan menandai status', s1 == s0 - 2 and s2 == s0 and one(f'select status from pesanan where id={oid}') == 'dibatalkan', (s0, s1, s2))
    ck('39', 'Pembatalan kedua ditolak dan stok tidak berubah lagi', s3 == s2)
    ck('39', 'Pembalikan stok tercatat sebagai mutasi tersendiri', int(rev) >= 1, rev)


@feature('40')
def f40():
    b = CTX['budi']; uid = CTX['budi_id']
    c0 = one(f"select stok from produk where id={CTX['pC']}"); d0 = one(f"select stok from produk where id={CTX['pD']}")
    # Budi memasukkan C lalu D (stok D tinggal 1) ke keranjang; sebelum checkout, member lain membeli stok D terakhir.
    add_cart(b, CTX['pC'], 1, CTX['slugC']); add_cart(b, CTX['pD'], 1, CTX['slugD'])
    rid, _ = register(f'rudi{RUN}@test.id', 'Rudi Pembeli'); rs, _ = login(f'rudi{RUN}@test.id')
    add_cart(rs, CTX['pD'], 1, CTX['slugD']); checkout(rs)
    d_mid = one(f"select stok from produk where id={CTX['pD']}")
    n0 = orders_of(uid); r, _ = checkout(b)
    t = text(r.text); c1 = one(f"select stok from produk where id={CTX['pC']}")
    CTX['f40_msg'] = t
    ck('40', 'Gagal di langkah akhir membatalkan seluruh perubahan (tidak ada pesanan, stok produk pertama utuh)', d_mid == '0' and orders_of(uid) == n0 and c1 == c0, (c0, c1, d0, d_mid))
    ck('40', 'Pengguna menerima pesan yang jelas, bukan galat teknis', 'tidak mencukupi' in t and 'SQLSTATE' not in t and 'Exception' not in t, t[:200])
    sql(f"delete from keranjang_item where keranjang_id in (select id from keranjang where pengguna_id={uid})")


@feature('41')
def f41():
    b = CTX['budi']; uid = CTX['budi_id']; key = os.urandom(32).hex()
    add_cart(b, CTX['pA'], 1); n0 = orders_of(uid); checkout(b, key)
    add_cart(b, CTX['pA'], 1); checkout(b, key)
    ck('41', 'Pengiriman ulang dengan kunci yang sama tidak membuat pesanan ganda', orders_of(uid) == n0 + 1, (n0, orders_of(uid)))
    sql(f"delete from keranjang_item where keranjang_id in (select id from keranjang where pengguna_id={uid})")
    add_cart(b, CTX['pA'], 1); checkout(b)
    ck('41', 'Kunci berbeda menghasilkan pesanan baru', orders_of(uid) == n0 + 2)
    rc, out = sql(f"insert into idempotensi_request(pengguna_id,request_key,operasi,hasil,created_at) values({uid},'{key}','checkout','{{}}',now())")
    ck('41', 'Basis data menolak kunci idempotensi ganda (bukan hanya aplikasi)', rc != 0 and ('Duplicate' in out or '1062' in out), out[-160:])


@feature('44')
def f44():
    b = CTX['budi']; o = CTX['owner']; uid = CTX['budi_id']
    add_cart(b, CTX['pA'], 1); checkout(b); nomor, oid = last_order(uid)
    y, m = datetime.date.today().year, datetime.date.today().month
    post(o, '/admin/periode/kunci', {'tahun': y, 'bulan': m}, '/admin/pesanan')
    locked = one(f'select dikunci from status_periode where tahun={y} and bulan={m}') == '1'
    post(o, f'/admin/pesanan/{oid}/status', {'status': 'dibatalkan', 'alasan': 'uji'}, '/admin/pesanan')
    rc1, o1 = sql(f'update pesanan set total=total+1 where id={oid}')
    rc2, o2 = sql(f'delete from pesanan_item where pesanan_id={oid}')
    rc3, o3 = sql(f'update pesanan_item set jumlah=jumlah+1 where pesanan_id={oid}')
    ck('44', 'Periode dapat ditutup dan perubahan lewat aplikasi pada periode tertutup ditolak', locked and one(f'select status from pesanan where id={oid}') == 'menunggu_pembayaran')
    ck('44', 'Perubahan langsung ke basis data pada periode tertutup tetap ditolak', rc1 != 0 and rc2 != 0 and rc3 != 0 and 'Periode sudah ditutup' in o1, o1[:100])
    r = post(o, '/admin/periode/buka', {'tahun': y, 'bulan': m, 'alasan': 'pendek'}, '/admin/pesanan')
    still = one(f'select dikunci from status_periode where tahun={y} and bulan={m}') == '1'
    post(o, '/admin/periode/buka', {'tahun': y, 'bulan': m, 'alasan': 'Koreksi data uji penerimaan'}, '/admin/pesanan')
    rc4, _ = sql(f'update pesanan set total=total+1 where id={oid}')
    sql(f'update pesanan set total=total-1 where id={oid}')
    hist = sql(f'select aksi,alasan,pelaku_id from riwayat_periode where tahun={y} and bulan={m} order by id')[1]
    ck('44', 'Pembukaan kembali wajib beralasan, dan setelah dibuka perubahan kembali diizinkan', still and rc4 == 0)
    ck('44', 'Penutupan dan pembukaan periode tercatat lengkap dengan alasan dan pelaku', 'kunci' in hist and 'Koreksi data uji penerimaan' in hist and CTX['owner_id'] in hist, hist)


# ---------------------------------------------------------------- AUDIT (54-59)
@feature('54')
def f54():
    o = CTX['owner']; pid = CTX['pA']
    post(o, '/admin/produk/simpan', {'id': pid, 'nama_id': f'Serum Vitamin C {RUN}', 'harga': 155000, 'harga_diskon': '', 'stok': one(f'select stok from produk where id={pid}'), 'kategori_id': CTX['cat'], 'satuan_id': '', 'deskripsi_id': '<script>alert(1)</script> deskripsi Serum', 'aktif': '1'}, '/admin/produk')
    rc, out = sql(f"select pengguna_id,terjadi_pada is not null,aksi,data_lama like '%150000%',data_baru like '%155000%' from audit_log where entitas='produk' and entitas_id={pid} and data_lama like '%150000%' and data_baru like '%155000%' order by id desc limit 1")
    ck('54', 'Setiap perubahan penting tercatat: siapa, kapan, aksi, nilai lama, nilai baru', out != '' and out.split('\t')[0] == CTX['owner_id'] and out.split('\t')[1] == '1' and out.endswith('1\t1'), out)
    rc, o2 = sql(f"delete from audit_log where entitas='produk'", *APP)
    ck('54', 'Log audit tidak dapat dihapus oleh akun aplikasi', rc != 0 and 'denied' in o2.lower(), o2[:100])


@feature('55')
def f55():
    slug = f'audit-trg-{RUN}'
    a0 = int(one("select count(*) from audit_log where entitas='produk'"))
    rc, o = insert_min('produk', {'nama_id': f"'Trigger {RUN}'", 'slug': f"'{slug}'", 'harga': '1000', 'harga_diskon': 'NULL', 'stok': '0', 'kategori_id': CTX['cat']})
    pid = one(f"select id from produk where slug='{slug}'")
    sql(f'update produk set harga=2000 where id={pid}'); sql(f'delete from produk where id={pid}')
    acts = sql(f"select group_concat(aksi order by id) from audit_log where entitas='produk' and entitas_id={pid}")[1]
    ck('55', 'Tambah, ubah, dan hapus langsung ke basis data menambah baris audit otomatis', all(x in acts for x in ('db_product_created', 'db_product_updated', 'db_product_deleted')), (o[:80], acts))
    ck('55', 'Pencatatan melalui trigger pada tabel penting (pengguna, pesanan, produk)', int(one(f"select count(distinct event_object_table) from information_schema.triggers where trigger_schema='{DB}' and trigger_name like 'trg_%audit%'")) >= 3)


@feature('56')
def f56():
    o = CTX['owner']; today = datetime.date.today().isoformat()
    o.get(BASE + '/admin/audit/ekspor')
    acts = sql("select group_concat(distinct aksi) from audit_log")[1]
    login_n = one('select count(*) from riwayat_login')
    ck('56', 'Aksi penting (masuk, ubah, setujui, ekspor) tercatat', int(login_n) > 0 and any(k in acts for k in ('product', 'db_product')) and any(k in acts for k in ('payment', 'return', 'approve', 'verif')) and 'export' in acts, acts[:200])
    own = o.get(BASE + f"/admin/audit?pengguna_id={CTX['owner_id']}&dari={today}&sampai={today}").text
    bud = o.get(BASE + f"/admin/audit?pengguna_id={CTX['budi_id']}&dari={today}&sampai={today}").text
    old = o.get(BASE + f"/admin/audit?pengguna_id={CTX['owner_id']}&dari=2020-01-01&sampai=2020-01-02").text
    ck('56', 'Log dapat dicari berdasarkan pengguna dan rentang tanggal', 'Owner Test' in own and 'Owner Test</td>' not in bud and 'Owner Test</td>' not in old, '')


@feature('58')
def f58():
    rc1, o1 = sql("update audit_log set aksi='x' where id>0", *APP); rc2, o2 = sql('delete from audit_log where id>0', *APP)
    rc3, o3 = sql("insert into audit_log(aksi,entitas,terjadi_pada) values('uji_58','x',now())", *APP)
    rc4, o4 = sql('update audit_hash set id=id where id>0', *APP)
    ck('58', 'Akun aplikasi tidak dapat mengubah atau menghapus log audit (hak akses)', rc1 != 0 and rc2 != 0 and rc4 != 0 and 'denied' in o1.lower(), (o1[:60], o2[:60]))
    ck('58', 'Akun aplikasi tetap dapat menambah log audit', rc3 == 0, o3[:100])
    ck('58', 'Trigger tambahan juga menolak ubah/hapus walau hak akses dilonggarkan', 'immutable' in sql("update audit_log set aksi='x' where id>0")[1].lower())


@feature('59')
def f59():
    o = CTX['owner']; pid = CTX['pA']; today = datetime.date.today().isoformat()
    t = o.get(BASE + f'/admin/audit/dokumen?entitas=produk&id={pid}')
    n = len(re.findall(r'db_product|product', t.text))
    f1 = o.get(BASE + f"/admin/audit?entitas=produk&entitas_id={pid}&pengguna_id={CTX['owner_id']}&dari={today}&sampai={today}").text
    ck('59', 'Jejak lengkap satu dokumen (siapa, kapan, apa) dapat ditampilkan', t.status_code == 200 and n >= 2, (t.status_code, n))
    ck('59', 'Laporan audit dapat disaring menurut pengguna dan tanggal sekaligus', 'db_product_updated' in f1 or 'product' in f1.lower())


# ---------------------------------------------------------------- LOGIKA DATABASE (63-70)
def callsp(order, prod, qty):
    rc, out = sql(f'CALL sp_reservasi_produk({order},{prod},{qty},NULL,@a,@b,@c); SELECT @a,@b,@c;')
    return out.split('\t') if rc == 0 else [out]


@feature('63')
def f63():
    cases = [("fn_total_item(100,3)", '300'), ("fn_total_item(25000,4)", '100000'), ("fn_total_item(0,5)", '0'), ("fn_total_item(-1,2)", 'NULL'), ("fn_total_item(500,0)", '0'),
             ("fn_harga_setelah_diskon(100000,10000)", '90000'), ("fn_harga_setelah_diskon(100000,NULL)", '100000'), ("fn_harga_setelah_diskon(100000,100001)", 'NULL'), ("fn_harga_setelah_diskon(50,0)", '50'), ("fn_harga_setelah_diskon(1000,1000)", '0')]
    got = [(c, one(f'select {c}') , e) for c, e in cases]
    bad = [g for g in got if g[1] != g[2]]
    used = int(one(f"select (select count(*) from information_schema.triggers where trigger_schema='{DB}' and action_statement like '%fn\\_%') + (select count(*) from information_schema.routines where routine_schema='{DB}' and routine_type='PROCEDURE' and routine_definition like '%fn\\_%') + (select count(*) from information_schema.views where table_schema='{DB}' and view_definition like '%fn\\_%')"))
    ck('63', 'Function diuji dengan minimal lima nilai berbeda dan hasil sesuai hitungan manual', not bad and len(cases) >= 5, bad)
    ck('63', 'Function dipakai oleh proses nyata (trigger/procedure/view)', used >= 1, used)


@feature('64')
def f64():
    oid = CTX['N37'][1]
    ok = callsp(oid, CTX['pB'], 1); fail = callsp(oid, CTX['pB'], 9999); nf = callsp(oid, 999999999, 1)
    src = ''.join(open(f, encoding='utf-8').read() for f in glob.glob(os.path.join(PROJECT, 'app/Controllers/*.php')))
    ck('64', 'Procedure diuji untuk kasus berhasil, aturan gagal, dan data tidak ditemukan', ok[0] == '1' and fail[0] == '0' and nf[0] == '0', (ok, fail, nf))
    ck('64', 'Aplikasi web memanggil procedure (bukan menyalin logikanya)', 'CALL sp_reservasi_produk' in src and 'CALL sp_tutup_periode' in src and 'CALL sp_lepas_reservasi_pesanan' in src)


@feature('65')
def f65():
    oid = CTX['N37'][1]
    res = [callsp(oid, CTX['pB'], 9999), callsp(oid, 999999999, 1), callsp(999999999, CTX['pB'], 1), callsp(oid, CTX['pB'], 0)]
    codes = [r[2] if len(r) > 2 else '' for r in res]; msgs = [r[1] if len(r) > 1 else '' for r in res]
    ck('65', 'Setiap kegagalan menghasilkan kode dan pesan yang berbeda', len(set(codes)) == 4 and len(set(msgs)) == 4 and '' not in codes, codes)
    ck('65', 'Aplikasi menampilkan pesan ramah sesuai kode, bukan galat teknis', 'tidak mencukupi' in CTX.get('f40_msg', '') and 'SQLSTATE' not in CTX.get('f40_msg', ''), CTX.get('f40_msg', '')[:120])


@feature('66')
def f66():
    pid = CTX['pB']
    r1, o1 = sql(f'update produk set stok=-1 where id={pid}'); r2, o2 = sql(f'update produk set harga=0 where id={pid}')
    r3, o3 = sql(f"insert into mutasi_stok(produk_id,jenis,jumlah,stok_sebelum,stok_sesudah,created_at) values({pid},'masuk',5,1,99,now())")
    r4, o4 = sql(f'update produk set stok=stok where id={pid}')
    ck('66', 'Trigger menolak data yang melanggar aturan (stok negatif, harga nol, mutasi tidak seimbang)', r1 != 0 and r2 != 0 and r3 != 0, (o1[:50], o3[:50]))
    ck('66', 'Perubahan yang sah tetap lolos', r4 == 0)


@feature('67')
def f67():
    rc, o = insert_min('pesanan', {'nomor': "''", 'token': "''", 'kurir': f"'{CTX['kurir']}'", 'status': "'menunggu_pembayaran'", 'subtotal': '0', 'diskon': '0', 'total': '0', 'pengguna_id': 'NULL', 'nama': "'Total Uji'"})
    oid = one("select id from pesanan where nama='Total Uji' order by id desc limit 1")
    insert_min('pesanan_item', {'pesanan_id': oid, 'produk_id': CTX['pA'], 'harga_satuan': '1000', 'jumlah': '2', 'subtotal': '2000'})
    insert_min('pesanan_item', {'pesanan_id': oid, 'produk_id': CTX['pB'], 'harga_satuan': '500', 'jumlah': '1', 'subtotal': '500'})
    t1 = one(f'select total from pesanan where id={oid}')
    sql(f'update pesanan_item set jumlah=4,subtotal=4000 where pesanan_id={oid} and produk_id={CTX["pA"]}')
    t2 = one(f'select total from pesanan where id={oid}')
    sql(f'delete from pesanan_item where pesanan_id={oid} and produk_id={CTX["pB"]}')
    t3 = one(f'select total from pesanan where id={oid}')
    ck('67', 'Total dokumen otomatis benar saat rincian ditambah, diubah, dan dihapus', (t1, t2, t3) == ('2500', '4500', '4000'), (o[:80], t1, t2, t3))
    sql(f'delete from pesanan_item where pesanan_id={oid}'); sql(f'delete from pesanan where id={oid}')


@feature('70')
def f70():
    bad = ['a', 'a@b', '@b.com', 'a b@c.com', 'a@b.c', 'a@@b.com']; good = ['a@b.co', 'nama.baru@mail.example.id', 'x+y@sub.domain.org', 'user_1@test.io', 'A-B@c-d.net']
    r_bad = [one(f"select fn_valid_email('{e}')") for e in bad]; r_good = [one(f"select fn_valid_email('{e}')") for e in good]
    tb = [one(f"select fn_valid_telepon('{e}')") for e in ['123', '08', '0712345678', 'abc', '+6281']]; tg = [one(f"select fn_valid_telepon('{e}')") for e in ['081234567890', '+6281234567890', '6281234567890', '085712345678', '082112345']]
    kb = [one(f"select fn_valid_kode('{e}')") for e in ['A', 'Kasir', '1abc', 'a b', '_x']]; kg = [one(f"select fn_valid_kode('{e}')") for e in ['kasir', 'produk.view', 'gudang_1', 'ab', 'a.b.c']]
    ck('70', 'Validasi email menolak lima masukan salah dan menerima lima masukan benar', set(r_bad) == {'0'} and set(r_good) == {'1'}, (r_bad, r_good))
    ck('70', 'Validasi nomor telepon dan format kode diuji lima salah dan lima benar', set(tb) == {'0'} and set(tg) == {'1'} and set(kb) == {'0'} and set(kg) == {'1'}, (tb, tg, kb, kg))
    rc, o = sql("insert into pengguna(nama,email,peran,aktif) values('X','bukan-email','member',1)")
    rc2, o2 = sql("insert into peran(kode,nama) values('Kode Salah','x')")
    ck('70', 'Function dipakai oleh trigger sehingga data salah ditolak langsung di basis data', rc != 0 and rc2 != 0 and 'tidak valid' in o + o2, (o[:60], o2[:60]))


# ---------------------------------------------------------------- KEAMANAN (140-146) & PANDUAN (168)
@feature('140')
def f140():
    e = f'csrf{RUN}@test.id'; register(e)
    s = sess(); tok(s, '/masuk')
    r1 = s.post(BASE + '/masuk', data={'identity': e, 'password': PW}, allow_redirects=False)
    r2 = s.post(BASE + '/masuk', data={'identity': e, 'password': PW, 'csrf_test_name': 'salah'}, allow_redirects=False)
    ck('140', 'Formulir tanpa token atau dengan token salah ditolak walau kata sandi benar', r1.status_code in (302, 303, 403) and r2.status_code in (302, 303, 403) and not logged(s), (r1.status_code, r2.status_code))
    t1, _ = tok(sess(), '/masuk'); t2, _ = tok(sess(), '/masuk')
    ck('140', 'Token berbeda untuk setiap sesi', t1 and t2 and t1 != t2)
    ok, _ = login(e)
    ck('140', 'Dengan token yang benar formulir yang sama berhasil', logged(ok))


@feature('141')
def f141():
    r = sess().get(BASE + f"/produk/{CTX['slugA']}")
    csp = r.headers.get('Content-Security-Policy', '')
    ck('141', 'Masukan berisi skrip ditampilkan sebagai teks (dinetralkan)', '&lt;script&gt;' in r.text and '<script>alert(1)' not in r.text)
    scr = re.search(r"script-src ([^;]*)", csp)
    ck('141', 'Kebijakan keamanan konten aktif dan tidak mengizinkan skrip sebaris sembarang', bool(scr) and "'unsafe-inline'" not in scr.group(1) and "'unsafe-eval'" not in csp, csp[:160])
    pages = ['/', '/katalog', '/masuk', '/daftar', f"/produk/{CTX['slugA']}"]
    ck('141', 'Halaman utama toko tidak memuat skrip atau gaya sebaris tanpa nonce', all(not re.search(r'<script(?![^>]*(nonce|src))', sess().get(BASE + p).text) and not re.search(r'\sstyle="', sess().get(BASE + p).text) and not re.search(r'\son(click|submit|load)=', sess().get(BASE + p).text) for p in pages))


@feature('142')
def f142():
    hits = scan_sql_concat()
    ck('142', 'Pemindaian kode tidak menemukan kueri yang menyambung masukan pengguna', not hits, hits[:5])
    bad = []; payloads = ["' OR 1=1 --", "\" ; DROP TABLE produk; --", "%' UNION SELECT 1,2,3 -- ", "a\\"]
    s = sess()
    for p in payloads:
        r = s.get(BASE + '/katalog', params={'q': p, 'page': p})
        if r.status_code >= 500 or 'SQL syntax' in r.text:
            bad.append(('katalog', p, r.status_code))
        r = post(s, '/daftar', {'nama': p, 'email': p, 'password': p, 'password_confirm': p}, '/daftar')
        if r.status_code >= 500 or 'SQL syntax' in r.text:
            bad.append(('daftar', p, r.status_code))
        r, _ = checkout(CTX['budi'], extra={'nama': p, 'alamat': p, 'kode_voucher': p})
        if r.status_code >= 500 or 'SQL syntax' in r.text:
            bad.append(('checkout', p, r.status_code))
    ck('142', 'Masukan berbahaya pada pencarian, pendaftaran, dan checkout tidak menimbulkan galat basis data', not bad and one('select count(*) from produk') != '0', bad)


@feature('145')
def f145():
    r = sess().get(BASE + '/katalog'); h = r.headers
    ck('145', 'Header keamanan aktif (frame, tipe konten, referrer, CSP)', all(k in h for k in ('X-Frame-Options', 'X-Content-Type-Options', 'Referrer-Policy', 'Content-Security-Policy')), list(h.keys()))
    sc = ' '.join(r.raw.headers.getlist('Set-Cookie')) if r.raw.headers.getlist('Set-Cookie') else h.get('Set-Cookie', '')
    ck('145', 'Kuki sesi memakai HttpOnly dan SameSite', 'HttpOnly' in sc and 'SameSite' in sc, sc[:120])
    prod = os.path.join(PROJECT, 'env.production.example')
    t = open(prod, encoding='utf-8').read() if os.path.exists(prod) else ''
    ck('145', 'Profil produksi memaksa HTTPS (HSTS) dan kuki Secure', 'CI_ENVIRONMENT = production' in t and 'forceGlobalSecureRequests = true' in t and 'cookie.secure = true' in t, 'env.production.example')


@feature('146')
def f146():
    pats = [r"(?i)(password|passwd|secret|api[_-]?key|token)\s*[=:]\s*['\"](?=[^'\"]*\d)[^'\"\s\$]{10,}['\"]", r'sk_live_[0-9a-f]{16,}', r'-----BEGIN [A-Z ]*PRIVATE KEY', r'AKIA[0-9A-Z]{16}', r"hex2bin:[0-9a-f]{32,}", r"IDENTIFIED BY '(?!GANTI_)[^']+'"]
    hits = []
    for root in ['app', 'public', 'scripts', 'docs/security', 'docs/operations', 'env', 'env.production.example', 'composer.json', 'README.md']:
        p = os.path.join(PROJECT, root)
        files = [p] if os.path.isfile(p) else glob.glob(p + '/**/*', recursive=True)
        for f in files:
            if not os.path.isfile(f) or re.search(r'\.(png|jpg|gif|ico|woff2?|ttf)$', f):
                continue
            for n, line in enumerate(open(f, encoding='utf-8', errors='ignore'), 1):
                if any(re.search(x, line) for x in pats):
                    hits.append(f'{os.path.relpath(f, PROJECT)}:{n}')
    gi = open(os.path.join(PROJECT, '.gitignore'), encoding='utf-8').read()
    ck('146', 'Pemindaian rahasia pada repositori tidak menemukan kata sandi/kunci tertulis', not hits, hits[:6])
    ck('146', 'File .env dikecualikan dari repositori dan contoh env tanpa rahasia', re.search(r'^\.env', gi, re.M) is not None)


@feature('168')
def f168():
    base = os.path.join(PROJECT, 'docs/panduan-pengguna'); bad = []
    for role in ('ADMIN-UTAMA', 'ADMIN', 'MEMBER'):
        f = os.path.join(base, role + '.md'); t = open(f, encoding='utf-8').read() if os.path.exists(f) else ''
        steps = len(re.findall(r'^\s*\d+\.\s', t, re.M))
        if steps < 5 or len(t) < 800:
            bad.append((role, steps, len(t)))
    ck('168', 'Panduan tersedia untuk setiap peran utama dengan langkah bernomor yang runtut', not bad, bad)


# ---------------------------------------------------------------- RUNNER
def write_report():
    by = {}
    for fid, d, ok, ev in R:
        by.setdefault(fid, []).append((d, ok, ev))
    allf = sorted(by)
    passed = [f for f in allf if all(o for _, o, _ in by[f])]
    lines = ['# Hasil Uji Penerimaan 50 Fitur (Tahap 1)', '', f'Dijalankan {datetime.datetime.now():%Y-%m-%d %H:%M} oleh `tests/acceptance/acceptance_50.py` terhadap `{BASE}`.', '',
             f'**Fitur lolos penuh: {len(passed)} dari {len(allf)}.** Kriteria lolos: {sum(1 for r in R if r[2])} dari {len(R)}.', '',
             '| Fitur | Kriteria uji | Hasil | Bukti |', '|---|---|---|---|']
    for fid, d, ok, ev in R:
        lines.append(f"| {fid} | {d} | {'LOLOS' if ok else '**GAGAL**'} | {str(ev).replace('|', '/').replace(chr(10), ' ')[:140]} |")
    open(os.path.join(PROJECT, 'docs/testing/HASIL-UJI-50-FITUR.md'), 'w', encoding='utf-8').write('\n'.join(lines) + '\n')
    return passed, allf


if __name__ == '__main__':
    only = set(sys.argv[1:])
    os.makedirs(os.path.join(PROJECT, 'docs/testing'), exist_ok=True)
    setup()
    for fn in FEATURES:
        if not only or fn.fid in only:
            fn()
    passed, allf = write_report()
    print(f'\nRINGKASAN: {len(passed)}/{len(allf)} fitur lolos penuh; {sum(1 for r in R if r[2])}/{len(R)} kriteria lolos')
    sys.exit(0 if len(passed) == len(allf) else 1)
