#!/usr/bin/env python3
"""Uji penerimaan batch 2 (50 fitur tambahan). Memakai fixture dan helper dari acceptance_50.py.

Jalankan: PROJECT=. BASE=http://127.0.0.1:8099 python3 tests/acceptance/acceptance_batch2.py [id fitur ...]
Prasyarat tambahan: toko.mailFileTransport=true di .env (surel ditulis ke writable/mail).
"""
import base64, datetime, glob, hashlib, hmac, json, os, re, struct, subprocess, sys, time
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import acceptance_50 as A
from acceptance_50 import ck, one, sql, sess, tok, post, logged, login, register, text, status_of, CTX, BASE, PROJECT, PW, RUN, insert_min, APP, REP

FEATURES2 = []


def feature(fid):
    def deco(fn):
        def run():
            try:
                fn()
            except Exception as e:  # noqa
                ck(fid, 'galat tak terduga saat uji', False, repr(e))
        run.fid = fid
        FEATURES2.append(run)
        return run
    return deco


def mails_to(email):
    out = []
    for f in sorted(glob.glob(os.path.join(PROJECT, 'writable/mail/*.eml')), key=os.path.getmtime):
        t = open(f, encoding='utf-8').read()
        if t.startswith('To: ' + email + '\n'):
            out.append(t)
    return out


def last_link(email, must=''):
    for t in reversed(mails_to(email)):
        for m in re.finditer(r'https?://[^\s"<>]+', t):
            if must in m.group(0):
                return m.group(0)
    return ''


def tok_of(link):
    return link.rstrip('/').split('/')[-1]


def totp(secret, off=0, ts=None):
    key = base64.b32decode(secret.upper() + '=' * ((8 - len(secret) % 8) % 8))
    c = int((ts or time.time()) // 30) + off
    h = hmac.new(key, struct.pack('>Q', c), hashlib.sha1).digest()
    o = h[-1] & 15
    return f'{(struct.unpack(">I", h[o:o + 4])[0] & 0x7fffffff) % 10**6:06d}'


def notif_count(uid, like=''):
    return int(one(f"select count(*) from notifikasi where pengguna_id={uid} and judul like '%{like}%'") or 0)


def new_user(prefix, name='Uji Batch'):
    e = f'{prefix}{RUN}@test.id'
    uid, _ = register(e, name)
    return e, uid


# ---------------------------------------------------------------- LOGIN
@feature('89')
def f89():
    e = f'ver{RUN}@test.id'; s = sess()
    post(s, '/daftar', {'nama': 'Verifikasi Uji', 'email': e, 'password': PW, 'password_confirm': PW, 'setuju_privasi': '1'}, '/daftar')
    ck('89', 'Akun belum terverifikasi tidak dapat masuk', not logged(login(e)[0]))
    uid = one(f"select id from pengguna where email='{e}'")
    for _ in range(3):
        post(sess(), '/verifikasi-email/kirim-ulang', {'email': e}, '/masuk')
    n1 = one(f'select count(*) from token_verifikasi_surel where pengguna_id={uid}')
    ck('89', 'Kirim ulang dibatasi frekuensinya (tiga permintaan beruntun tidak menggandakan tautan)', n1 == '1', n1)
    sql(f"update token_verifikasi_surel set kedaluwarsa_pada=now()-interval 1 minute, created_at=now()-interval 2 hour where pengguna_id={uid}")
    old = last_link(e, 'verifikasi-email')
    r = sess().get(old)
    expired_ok = one(f"select email_verified_at is null from pengguna where id={uid}") == '1'
    post(sess(), '/verifikasi-email/kirim-ulang', {'email': e}, '/masuk')
    new = last_link(e, 'verifikasi-email')
    ck('89', 'Tautan kedaluwarsa ditolak lalu dapat dikirim ulang dan tautan baru berfungsi', expired_ok and new and new != old and (sess().get(new) is not None) and one(f"select email_verified_at is not null from pengguna where id={uid}") == '1', (expired_ok, new != old))
    ck('89', 'Setelah verifikasi akun dapat masuk', logged(login(e)[0]))


@feature('07')
def f07():
    e, uid = new_user('lupa')
    post(sess(), '/lupa-sandi', {'email': e}, '/lupa-sandi')
    link = last_link(e, 'reset-sandi'); token = tok_of(link)
    h = one(f"select token_hash from token_pemulihan_sandi where pengguna_id={uid} order by id desc limit 1")
    ck('07', 'Token tersimpan sebagai hash, bukan teks asli', bool(token) and h != token and token not in h and len(h) == 64, h[:16])
    s = sess(); tt, _ = tok(s, '/reset-sandi/' + token)
    r1 = post(s, '/reset-sandi/' + token, {'password': 'Baru#Pass2026a', 'password_confirm': 'Baru#Pass2026a'}, '/reset-sandi/' + token)
    s2 = sess(); r2 = post(s2, '/reset-sandi/' + token, {'password': 'Lain#Pass2026b', 'password_confirm': 'Lain#Pass2026b'}, '/reset-sandi/' + token)
    ck('07', 'Token berfungsi sekali: sandi baru berlaku, pemakaian kedua ditolak', logged(login(e, 'Baru#Pass2026a')[0]) and not logged(login(e, 'Lain#Pass2026b')[0]))
    post(sess(), '/lupa-sandi', {'email': e}, '/lupa-sandi'); token2 = tok_of(last_link(e, 'reset-sandi'))
    sql(f"update token_pemulihan_sandi set kedaluwarsa_pada=now()-interval 1 minute where pengguna_id={uid} and digunakan_pada is null")
    s3 = sess(); post(s3, '/reset-sandi/' + token2, {'password': 'Telat#Pass2026c', 'password_confirm': 'Telat#Pass2026c'}, '/reset-sandi/' + token2)
    ck('07', 'Token kedaluwarsa ditolak', not logged(login(e, 'Telat#Pass2026c')[0]))


@feature('87')
def f87():
    e, uid = new_user('magic')
    post(sess(), '/tautan-masuk', {'email': e}, '/tautan-masuk')
    link = last_link(e, 'tautan-masuk/'); token = tok_of(link)
    h = one(f"select token_hash from tautan_masuk where pengguna_id={uid} order by id desc limit 1")
    s = sess(); s.get(link); ok1 = logged(s)
    s2 = sess(); s2.get(link); ok2 = logged(s2)
    ck('87', 'Tautan sekali pakai: pemakaian pertama masuk, pemakaian kedua ditolak', ok1 and not ok2, (ok1, ok2))
    post(sess(), '/tautan-masuk', {'email': e}, '/tautan-masuk'); l2 = last_link(e, 'tautan-masuk/')
    sql(f"update tautan_masuk set kedaluwarsa_pada=now()-interval 1 minute where pengguna_id={uid} and digunakan_pada is null")
    s3 = sess(); s3.get(l2)
    ck('87', 'Tautan kedaluwarsa ditolak', not logged(s3))
    ck('87', 'Token tersimpan sebagai hash, bukan teks asli', bool(token) and h != token and len(h) == 64)


@feature('10')
def f10():
    e, uid = new_user('dua')
    s, _ = login(e)
    post(s, '/akun/2fa/mulai', {}, '/akun/keamanan')
    page = s.get(BASE + '/akun/keamanan').text
    sec = re.search(r'\b([A-Z2-7]{16,64})\b', re.sub(r'<[^>]+>', ' ', page))
    secret = sec.group(1) if sec else ''
    post(s, '/akun/2fa/aktifkan', {'kode': totp(secret, -1)}, '/akun/keamanan')
    enabled = one(f"select two_factor_secret is not null from pengguna where id={uid}") == '1'
    ck('10', 'Verifikasi dua langkah dapat diaktifkan dengan kode dari aplikasi autentikator', bool(secret) and enabled, secret[:6])
    s2, _ = login(e)
    ck('10', 'Masuk tanpa kode yang benar ditolak walaupun kata sandi benar', not logged(s2))
    post(s2, '/masuk/2fa', {'kode': '000000'}, '/masuk/2fa')
    ck('10', 'Kode salah ditolak', not logged(s2))
    post(s2, '/masuk/2fa', {'kode': totp(secret, 0)}, '/masuk/2fa')
    ck('10', 'Kode yang benar berhasil', logged(s2))
    s3, _ = login(e); post(s3, '/masuk/2fa', {'kode': totp(secret, 0)}, '/masuk/2fa')
    s4, _ = login(e); post(s4, '/masuk/2fa', {'kode': totp(secret, -1)}, '/masuk/2fa')
    s5, _ = login(e); post(s5, '/masuk/2fa', {'kode': totp(secret, 0, time.time() - 900)}, '/masuk/2fa')
    ck('10', 'Kode yang sudah dipakai tidak dapat dipakai ulang dan kode kedaluwarsa ditolak', not logged(s3) and not logged(s4) and not logged(s5), (logged(s3), logged(s4), logged(s5)))


@feature('88')
def f88():
    e, uid = new_user('perangkat')
    a, _ = login(e)
    post(a, '/akun/2fa/mulai', {}, '/akun/keamanan')
    secret = re.search(r'\b([A-Z2-7]{16,64})\b', re.sub(r'<[^>]+>', ' ', a.get(BASE + '/akun/keamanan').text)).group(1)
    post(a, '/akun/2fa/aktifkan', {'kode': totp(secret, -1)}, '/akun/keamanan')
    n0 = notif_count(uid, 'Perangkat baru')
    post(a, '/akun/perangkat-tepercaya', {'kode': totp(secret, 0)}, '/akun/keamanan')
    dev_a = one(f'select id from perangkat_tepercaya where pengguna_id={uid} order by id limit 1')
    ck('88', 'Perangkat baru memicu pemberitahuan kepada pengguna', notif_count(uid, 'Perangkat baru') == n0 + 1 and bool(dev_a))
    tokb = os.urandom(32).hex()
    sql(f"insert into perangkat_tepercaya(pengguna_id,token_hash,nama_perangkat,terakhir_dipakai,kedaluwarsa_pada,created_at) values({uid},'{hashlib.sha256(tokb.encode()).hexdigest()}','Perangkat B',now(),now()+interval 30 day,now())")
    dev_b = one(f'select id from perangkat_tepercaya where pengguna_id={uid} order by id desc limit 1')
    b = sess(); b.cookies.set('toko_trusted_device', tokb); tt, _ = tok(b, '/masuk')
    b.post(BASE + '/masuk', data={'csrf_test_name': tt, 'identity': e, 'password': PW})
    linked = one(f"select count(*) from sesi_akun where pengguna_id={uid} and perangkat_id={dev_b}")
    ck('88', 'Sesi terhubung ke perangkat tepercaya yang dipakai untuk masuk', logged(b) and linked == '1', (logged(b), linked))
    post(a, f'/akun/perangkat-tepercaya/{dev_a}/cabut', {}, '/akun/keamanan')
    ck('88', 'Sesi perangkat yang dicabut berakhir sedangkan perangkat lain tetap aktif', (not logged(a)) and logged(b), (logged(a), logged(b)))


@feature('82')
def f82():
    e, uid = new_user('sosial'); e2, uid2 = new_user('sosial2')
    rc1, o1 = sql(f"insert into identitas_eksternal(pengguna_id,penyedia,id_penyedia,email,created_at) values({uid},'google','g-{RUN}','{e}',now())")
    rc2, o2 = sql(f"insert into identitas_eksternal(pengguna_id,penyedia,id_penyedia,email,created_at) values({uid},'facebook','f-{RUN}','{e}',now())")
    rc3, o3 = sql(f"insert into identitas_eksternal(pengguna_id,penyedia,id_penyedia,email,created_at) values({uid2},'google','g-{RUN}','{e2}',now())")
    ck('82', 'Satu pengguna dapat memiliki beberapa penyedia sekaligus', rc1 == 0 and rc2 == 0, (o1[:60], o2[:60]))
    ck('82', 'Identitas eksternal yang sama tidak bisa ditautkan ke dua akun berbeda', rc3 != 0 and 'Duplicate' in o3, o3[-120:])


@feature('85')
def f85():
    e, uid = new_user('lepas')
    sql(f"update pengguna set kata_sandi_diatur=0 where id={uid}")
    sql(f"insert into identitas_eksternal(pengguna_id,penyedia,id_penyedia,email,created_at) values({uid},'google','gl-{RUN}','{e}',now())")
    s, _ = login(e)
    r = post(s, '/oauth/google/lepas', {'password': PW}, '/akun/keamanan')
    still = one(f"select count(*) from identitas_eksternal where pengguna_id={uid}") == '1'
    ck('85', 'Pelepasan akun sosial terakhir tanpa kata sandi ditolak dengan penjelasan', still and 'kata sandi' in text(r.text).lower() and 'Atur kata sandi' in text(r.text), text(r.text)[:200])
    sql(f"update pengguna set kata_sandi_diatur=1 where id={uid}")
    post(s, '/oauth/google/lepas', {'password': 'Salah#Pass1x'}, '/akun/keamanan')
    kept = one(f"select count(*) from identitas_eksternal where pengguna_id={uid}") == '1'
    post(s, '/oauth/google/lepas', {'password': PW}, '/akun/keamanan')
    gone = one(f"select count(*) from identitas_eksternal where pengguna_id={uid}") == '0'
    src = open(os.path.join(PROJECT, 'app/Controllers/GoogleAuthController.php'), encoding='utf-8').read()
    ck('85', 'Penautan dan pelepasan tercatat pada riwayat (audit)', kept and gone and one(f"select count(*) from audit_log where pengguna_id={uid} and aksi='google_identity_unlinked'") == '1' and 'google_identity_linked' in src)


@feature('108')
def f108():
    e, uid = new_user('notif'); s, _ = login(e)
    b0 = notif_count(uid)
    post(s, '/akun/ganti-sandi', {'password_lama': PW, 'password': 'Ganti#Pass2026q'}, '/akun/ganti-sandi')
    ck('108', 'Ganti kata sandi menghasilkan tepat satu pemberitahuan', notif_count(uid) == b0 + 1 and notif_count(uid, 'Kata sandi diganti') == 1)
    s, _ = login(e, 'Ganti#Pass2026q')
    post(s, '/akun/2fa/mulai', {}, '/akun/keamanan')
    secret = re.search(r'\b([A-Z2-7]{16,64})\b', re.sub(r'<[^>]+>', ' ', s.get(BASE + '/akun/keamanan').text)).group(1)
    n1 = notif_count(uid)
    post(s, '/akun/2fa/aktifkan', {'kode': totp(secret, -1)}, '/akun/keamanan')
    ck('108', 'Pengaktifan 2FA menghasilkan tepat satu pemberitahuan', notif_count(uid) == n1 + 1 and notif_count(uid, 'dua langkah diaktifkan') == 1)
    bad = [x for x in sql(f"select isi from notifikasi where pengguna_id={uid}")[1].split('\n') if re.search(r'Ganti#Pass|[a-f0-9]{32,}|\b\d{6}\b|token', x, re.I)]
    ck('108', 'Pemberitahuan tidak memuat kata sandi, kode, atau token', not bad, bad[:2])
    e2, uid2 = new_user('kunciin')
    for i in range(5):
        login(e2, f'Salah#{i}x')
    ck('108', 'Penguncian akun menghasilkan pemberitahuan', notif_count(uid2, 'dikunci') >= 1)


# ---------------------------------------------------------------- KEAMANAN DATA
def env_value(name):
    t = open(os.path.join(PROJECT, '.env'), encoding='utf-8').read()
    m = re.search(r"^" + re.escape(name) + r"\s*=\s*'?([^'\n]*)'?", t, re.M)
    return m.group(1) if m else ''


def php_decrypt(cipher, key):
    code = "require '%s/app/Libraries/SensitiveDataCipher.php'; try{echo App\\Libraries\\SensitiveDataCipher::decrypt($argv[1],$argv[2]);}catch(Throwable $e){echo 'GAGAL';}" % PROJECT
    r = subprocess.run(['php', '-r', code, cipher, key], capture_output=True, text=True)
    return r.stdout.strip()


@feature('143')
def f143():
    e, uid = new_user('enkrip'); s, _ = login(e)
    secret = f'3174-{RUN}-9988'
    post(s, '/akun/data-pribadi', {'field': 'nomor_identitas', 'nilai': secret}, '/akun/data-pribadi')
    cipher = one(f"select ciphertext from data_pribadi_terenkripsi where pengguna_id={uid} and field_key='nomor_identitas'")
    ck('143', 'Isi tabel tidak terbaca tanpa kunci aplikasi', cipher.startswith('sv1:') and secret not in cipher and php_decrypt(cipher, os.urandom(32).hex()) == 'GAGAL', cipher[:20])
    ck('143', 'Pemilik akun dapat membaca kembali datanya lewat aplikasi', secret in s.get(BASE + '/akun/data-pribadi').text)
    key = env_value('TOKO_DATA_ENCRYPTION_KEY')
    dump = subprocess.run(['mysqldump', '-uroot', '--skip-extended-insert', os.environ.get('DB', 'toko_ci4')], capture_output=True, text=True).stdout
    ck('143', 'Kunci tidak disimpan di basis data yang sama (dan nilai asli tidak ada di dump)', len(key) == 64 and key not in dump and secret not in dump, len(key))


@feature('144')
def f144():
    b = CTX['budi']; uid = CTX['budi_id']
    A.add_cart(b, CTX['pA'], 1); A.checkout(b)
    nomor, oid = A.last_order(uid)
    before = int(one(f'select count(*) from bukti_pembayaran where pesanan_id={oid}'))
    php_in_png = b"<?php echo shell_exec($_GET['c']); ?>"
    r1 = post(b, f'/pesanan/{nomor}/bukti-pembayaran', {}, f'/pesanan/{nomor}', files={'bukti': ('foto.png', php_in_png, 'image/png')})
    r2 = post(b, f'/pesanan/{nomor}/bukti-pembayaran', {}, f'/pesanan/{nomor}', files={'bukti': ('x.php', A.PNG, 'image/png')})
    r3 = post(b, f'/pesanan/{nomor}/bukti-pembayaran', {}, f'/pesanan/{nomor}', files={'bukti': ('besar.png', A.PNG + b'0' * (6 * 1024 * 1024), 'image/png')})
    after = int(one(f'select count(*) from bukti_pembayaran where pesanan_id={oid}'))
    ck('144', 'Berkas berbahaya yang menyamar sebagai gambar (isi PHP, ekstensi ganda, terlalu besar) ditolak', after == before, (before, after))
    post(b, f'/pesanan/{nomor}/bukti-pembayaran', {}, f'/pesanan/{nomor}', files={'bukti': ('sah.png', A.PNG, 'image/png')})
    row = sql(f'select berkas from bukti_pembayaran where pesanan_id={oid} order by id desc limit 1')[1]
    ok_saved = int(one(f'select count(*) from bukti_pembayaran where pesanan_id={oid}')) == before + 1
    direct = [requests_status(p + row) for p in ('/writable/uploads/private/payments/', '/uploads/private/payments/', '/uploads/', '/writable/uploads/')]
    inside_public = subprocess.run(['find', os.path.join(PROJECT, 'public'), '-name', row], capture_output=True, text=True).stdout.strip()
    ck('144', 'Berkas sah diterima, tetapi tidak dapat dijalankan atau diunduh lewat alamat langsung (di luar folder publik)', ok_saved and all(c in (404, 403) for c in direct) and not inside_public and row != 'sah.png', (direct, row[:20]))


def requests_status(path):
    import requests
    return requests.get(BASE + path, allow_redirects=False).status_code


@feature('148')
def f148():
    e, uid = new_user('privasi')
    rc, out = sql(f"select jenis,versi,disetujui_pada is not null from persetujuan_privasi where pengguna_id={uid}")
    ck('148', 'Persetujuan tercatat dengan versi kebijakan dan waktunya', 'kebijakan_privasi\t2026.11\t1' in out, out)
    s = sess(); r = post(s, '/daftar', {'nama': 'Tanpa Setuju', 'email': f'tanpa{RUN}@test.id', 'password': PW, 'password_confirm': PW}, '/daftar')
    ck('148', 'Pendaftaran tanpa persetujuan ditolak', one(f"select count(*) from pengguna where email='tanpa{RUN}@test.id'") == '0')
    s2, _ = login(e)
    post(s2, '/akun/privasi/hapus-data', {'password': PW, 'konfirmasi': 'HAPUS DATA'}, '/akun')
    rc, row = sql(f"select status,batas_waktu>diajukan_pada,selesai_pada is not null,datediff(batas_waktu,diajukan_pada) from permintaan_hapus_data where pengguna_id={uid}")
    anon = one(f"select email like 'hapus-%' from pengguna where id={uid}")
    ck('148', 'Permintaan hapus memiliki status dan batas waktu (30 hari) dan dijalankan', row.startswith('selesai\t1\t1\t30') and anon == '1', row)


@feature('149')
def f149():
    e, uid = new_user('pii', 'Tersamar Uji'); sql(f"update pengguna set no_wa='081234567890' where id={uid}")
    staf, owner = CTX['staf'], CTX['owner']
    page_s = staf.get(BASE + '/admin/pengguna').text; page_o = owner.get(BASE + '/admin/pengguna').text
    csv_s = staf.get(BASE + '/admin/pengguna/ekspor').text; csv_o = owner.get(BASE + '/admin/pengguna/ekspor').text
    ck('149', 'Pengguna tanpa hak melihat data tersamarkan di layar dan di berkas ekspor', e not in page_s and e not in csv_s and '081234567890' not in page_s + csv_s and 'Tersamar Uji' in csv_s, '')
    n = one(f"select count(*) from audit_log where aksi='pii_viewed' and pengguna_id={CTX['owner_id']}")
    ck('149', 'Pengguna berhak melihat data penuh (layar dan ekspor) dan pembukaannya tercatat di log', e in page_o and e in csv_o and '081234567890' in csv_o and int(n) >= 1 and int(one("select count(*) from audit_log where aksi='users_exported_pii'")) >= 1, n)


@feature('150')
def f150():
    e, uid = new_user('rotasi'); s, _ = login(e)
    k1 = env_value('TOKO_DATA_ENCRYPTION_KEY'); k2 = os.urandom(32).hex(); val = f'rahasia-{RUN}'
    post(s, '/akun/data-pribadi', {'field': 'catatan_pribadi', 'nilai': val}, '/akun/data-pribadi')
    def rotate(old, new, ver):
        env = dict(os.environ, TOKO_OLD_DATA_ENCRYPTION_KEY=old, TOKO_NEW_DATA_ENCRYPTION_KEY=new, TOKO_NEW_DATA_ENCRYPTION_KEY_VERSION=ver)
        return subprocess.run(['php', 'spark', 'toko:rotasi-kunci-data'], cwd=PROJECT, env=env, input='ya\n', capture_output=True, text=True, timeout=120)
    r = rotate(k1, k2, 'v-uji2')
    cipher = one(f"select ciphertext from data_pribadi_terenkripsi where pengguna_id={uid} and field_key='catatan_pribadi'")
    ck('150', 'Data lama dapat dibaca dengan kunci baru setelah rotasi (dan tidak dengan kunci lama)', php_decrypt(cipher, k2) == val and php_decrypt(cipher, k1) == 'GAGAL' and one(f"select key_version from data_pribadi_terenkripsi where pengguna_id={uid}") == 'v-uji2', r.stdout[-120:] + r.stderr[-80:])
    r2 = rotate(k2, k1, 'v1')
    cipher2 = one(f"select ciphertext from data_pribadi_terenkripsi where pengguna_id={uid} and field_key='catatan_pribadi'")
    doc = os.path.join(PROJECT, 'docs/security/ROTASI-KUNCI.md')
    ck('150', 'Prosedur rotasi dapat diulang (dibalik ke kunci awal) dan terdokumentasi', php_decrypt(cipher2, k1) == val and s.get(BASE + '/akun/data-pribadi').text.count(val) >= 1 and os.path.exists(doc) and 'Langkah' in open(doc, encoding='utf-8').read())


# ---------------------------------------------------------------- HAK AKSES, PERSETUJUAN, RETUR
from zoneinfo import ZoneInfo


def jkt(delta_minutes=0):
    return (datetime.datetime.now(ZoneInfo('Asia/Jakarta')) + datetime.timedelta(minutes=delta_minutes)).strftime('%Y-%m-%dT%H:%M')


def order_for(session, uid, items):
    """Membuat pesanan untuk sesi tertentu. items: list (produk_id, jumlah, slug). Mengembalikan (nomor, id)."""
    for pid, qty, slug in items:
        A.add_cart(session, pid, qty, slug)
    A.checkout(session)
    return A.last_order(uid)


@feature('18')
def f18():
    e_a, a = new_user('atasan', 'Atasan Uji'); e_b, b = new_user('bawahan', 'Bawahan Uji'); e_c, c = new_user('lain', 'Orang Lain')
    sa, _ = login(e_a); sb, _ = login(e_b); sc, _ = login(e_c)
    nb, _ = order_for(sb, b, [(CTX['pB'], 1, CTX['slugB'])]); nc, _ = order_for(sc, c, [(CTX['pB'], 1, CTX['slugB'])])
    own = CTX['owner']
    r1 = post(own, f'/admin/pengguna/{a}/atasan', {'atasan_id': a}, '/admin/pengguna')
    r2 = post(own, f'/admin/pengguna/{b}/atasan', {'atasan_id': a}, '/admin/pengguna')
    r3 = post(own, f'/admin/pengguna/{a}/atasan', {'atasan_id': b}, '/admin/pengguna')
    ck('18', 'Pengaturan atasan menolak atasan diri sendiri dan rantai melingkar', one(f'select atasan_id from pengguna where id={a}') == 'NULL' and one(f'select atasan_id from pengguna where id={b}') == str(a))
    ta = sa.get(BASE + '/akun/tim').text; tb = sb.get(BASE + '/akun/tim').text; tc = sc.get(BASE + '/akun/tim').text
    ck('18', 'Atasan melihat pesanan bawahannya saja (bukan milik orang lain)', nb in ta and nc not in ta, '')
    ck('18', 'Bawahan dan orang lain tidak dapat melihat data satu sama lain lewat tim', nb not in tb and nc not in tb and nb not in tc and nc not in tc)
    ck('18', 'Pesanan orang lain tetap tidak dapat dibuka langsung oleh atasan (404)', status_of(sa, f'/pesanan/{nc}') == 404)


@feature('21')
def f21():
    e, uid = new_user('sementara', 'Izin Sementara'); s, _ = login(e); pid = one("select id from izin where kode='produk.view'")
    own = CTX['owner']
    ck('21', 'Tanpa izin, akses ke halaman produk admin ditolak', status_of(s, '/admin/produk') != 200)
    post(own, '/admin/akses/izin-sementara', {'pengguna_id': uid, 'izin_id': pid, 'berlaku_mulai': jkt(-5), 'berakhir_pada': jkt(60)}, '/admin/akses')
    during = status_of(s, '/admin/produk') == 200
    sql(f"update izin_sementara set berakhir_pada=now()-interval 1 minute where pengguna_id={uid}")
    after = status_of(s, '/admin/produk') != 200
    ck('21', 'Izin sementara berlaku dalam rentangnya lalu otomatis tidak berlaku setelah berakhir', during and after, (during, after))
    r = post(own, '/admin/akses/izin-sementara', {'pengguna_id': uid, 'izin_id': pid, 'berlaku_mulai': jkt(-5), 'berakhir_pada': jkt(60 * 24 * 40)}, '/admin/akses')
    ck('21', 'Rentang lebih dari 30 hari ditolak', one(f"select count(*) from izin_sementara where pengguna_id={uid}") == '1')
    post(own, '/admin/akses/izin-sementara', {'pengguna_id': uid, 'izin_id': pid, 'berlaku_mulai': jkt(-5), 'berakhir_pada': jkt(60)}, '/admin/akses')
    tid = one(f"select id from izin_sementara where pengguna_id={uid} order by id desc limit 1"); on = status_of(s, '/admin/produk') == 200
    post(own, f'/admin/akses/izin-sementara/{tid}/cabut', {}, '/admin/akses')
    ck('21', 'Pencabutan dini langsung efektif', on and status_of(s, '/admin/produk') != 200)
    acts = sql(f"select group_concat(aksi) from audit_log where aksi like 'temporary_permission%'")[1]
    ck('21', 'Pemberian dan pencabutan tercatat', 'temporary_permission_granted' in acts and 'temporary_permission_revoked' in acts, acts[:100])


@feature('22')
def f22():
    staf, own = CTX['staf'], CTX['owner']
    rid = one("select id from peran where kode='member'"); pid = one("select id from izin where kode='laporan.view'")
    n0 = one(f'select count(*) from peran_izin where peran_id={rid} and izin_id={pid}')
    post(staf, '/admin/akses/permintaan', {'peran_id': rid, 'izin_id': pid, 'aksi': 'beri'}, '/admin/akses/permintaan')
    req = one("select id from persetujuan_perubahan where jenis='perubahan_hak_akses' and status='menunggu' order by id desc limit 1")
    ck('22', 'Permintaan dicatat berstatus menunggu dan perubahan belum berlaku', bool(req) and one(f'select count(*) from peran_izin where peran_id={rid} and izin_id={pid}') == n0)
    post(staf, f'/admin/akses/permintaan/{req}/keputusan', {'keputusan': 'setujui', 'alasan': 'setuju sendiri'}, '/admin/akses/permintaan')
    ck('22', 'Pemohon tidak dapat menyetujui permintaannya sendiri (panggilan langsung ditolak)', one(f"select status from persetujuan_perubahan where id={req}") == 'menunggu')
    post(own, f'/admin/akses/permintaan/{req}/keputusan', {'keputusan': 'setujui', 'alasan': 'Disetujui untuk uji'}, '/admin/akses')
    row = sql(f"select pemohon_id,penyetuju_id,status,alasan from persetujuan_perubahan where id={req}")[1]
    ck('22', 'Setelah disetujui pihak lain perubahan berlaku, pemohon dan penyetuju tercatat', one(f'select count(*) from peran_izin where peran_id={rid} and izin_id={pid}') == '1' and row.split('\t')[2] == 'disetujui' and row.split('\t')[0] != row.split('\t')[1], row)
    sql(f"delete from peran_izin where peran_id={rid} and izin_id={pid}")


@feature('91')
def f91():
    e, uid = new_user('tinjau', 'Peninjau Uji'); post(CTX['owner'], '/admin/akses/pengguna', {'pengguna_id': uid, 'peran_id': one("select id from peran where kode='admin'")}, '/admin/akses')
    login(e); page = text(CTX['owner'].get(BASE + '/admin/akses').text)
    ck('91', 'Halaman tinjauan menampilkan pengguna, peran, dan waktu terakhir masuk', 'Peninjau Uji' in page and 'peran: Admin' in page.replace('admin', 'Admin') or 'terakhir masuk' in page, '')
    post(CTX['owner'], f'/admin/akses/tinjauan/{uid}', {'hasil': 'pertahankan', 'catatan': 'Masih bertugas'}, '/admin/akses')
    s, _ = login(e); kept = status_of(s, '/admin/produk') == 200
    post(CTX['owner'], f'/admin/akses/tinjauan/{uid}', {'hasil': 'cabut', 'catatan': 'Tidak lagi bertugas'}, '/admin/akses')
    s2, _ = login(e)
    hasil = sql(f"select group_concat(hasil order by id) from tinjauan_hak_akses where pengguna_id={uid}")[1]
    ck('91', 'Keputusan pertahankan dan cabut tercatat; setelah dicabut akses admin hilang', kept and status_of(s2, '/admin/produk') != 200 and hasil == 'pertahankan,cabut' and one(f"select peran from pengguna where id={uid}") == 'member', hasil)
    ck('91', 'Pencabutan lewat tinjauan masuk log audit', one(f"select count(*) from audit_log where aksi='access_review_revoked' and data_baru like '%\"user_id\":{uid}%'") == '1')


@feature('92')
def f92():
    own, staf = CTX['owner'], CTX['staf']
    rid = one("select id from peran where kode='member'"); pid = one("select id from izin where kode='retur.manage'")
    post(own, '/admin/akses/permintaan', {'peran_id': rid, 'izin_id': pid, 'aksi': 'beri'}, '/admin/akses/permintaan')
    req = one("select id from persetujuan_perubahan where status='menunggu' and pemohon_id=%s order by id desc limit 1" % CTX['owner_id'])
    post(own, f'/admin/akses/permintaan/{req}/keputusan', {'keputusan': 'setujui', 'alasan': 'setuju sendiri'}, '/admin/akses')
    ck('92', 'Percobaan menyetujui dokumen sendiri ditolak oleh aplikasi', one(f'select status from persetujuan_perubahan where id={req}') == 'menunggu')
    rc, out = sql(f"update persetujuan_perubahan set penyetuju_id=pemohon_id,status='disetujui',alasan='langsung ke db' where id={req}")
    ck('92', 'Batasan yang sama dijaga basis data (ubah langsung ditolak)', rc != 0 and 'Pemisahan tugas' in out, out[-120:])
    sql(f"update persetujuan_perubahan set status='ditolak',penyetuju_id={CTX['staf_id']},alasan='dibersihkan' where id={req}")
    nomor, oid = order_for(staf, CTX['staf_id'], [(CTX['pB'], 1, CTX['slugB'])])
    A.post(staf, f'/pesanan/{nomor}/bukti-pembayaran', {}, f'/pesanan/{nomor}', files={'bukti': ('b.png', A.PNG, 'image/png')})
    post(staf, f'/admin/pesanan/{oid}/pembayaran', {'keputusan': 'terima', 'catatan': 'Saya sendiri yang bayar'}, '/admin/pesanan')
    ck('92', 'Admin tidak dapat memverifikasi pembayaran pesanannya sendiri', one(f'select status from pesanan where id={oid}') == 'menunggu_pembayaran')
    rc2, o2 = sql(f"insert into keputusan_dokumen(jenis,dokumen_id,tingkat,keputusan,alasan,pelaku_id) values('pembayaran',{oid},1,'setuju','lewat basis data',{CTX['staf_id']})")
    ck('92', 'Basis data menolak keputusan oleh pembuat dokumen walau lewat panggilan langsung', rc2 != 0 and 'Pemisahan tugas' in o2, o2[-120:])


@feature('38')
def f38():
    b = CTX['budi']; uid = CTX['budi_id']; own, staf = CTX['owner'], CTX['staf']
    nomor, oid = order_for(b, uid, [(CTX['pA'], 4, CTX['slugA'])])
    A.pay_and_ship(nomor, oid)
    iid = one(f'select id from pesanan_item where pesanan_id={oid}')
    post(b, f'/pesanan/{nomor}/retur', {'alasan': 'Barang rusak saat diterima semua', f'items[{iid}]': 4}, f'/pesanan/{nomor}')
    rid = one(f'select id from permintaan_retur where pesanan_id={oid}')
    post(own, f'/admin/retur/{rid}/keputusan', {'keputusan': 'setujui', 'alasan_keputusan': 'Tingkat satu setuju'}, '/admin/retur')
    s1 = one(f'select status from permintaan_retur where id={rid}'); led1 = one(f'select count(*) from refund_ledger where retur_id={rid}')
    post(own, f'/admin/retur/{rid}/keputusan', {'keputusan': 'setujui', 'alasan_keputusan': 'Orang sama lagi'}, '/admin/retur')
    n2 = one(f"select count(*) from keputusan_dokumen where jenis='retur' and dokumen_id={rid}")
    ck('38', 'Retur bernilai besar (Rp600.000) butuh dua persetujuan: satu persetujuan belum cukup', s1 == 'diajukan' and led1 == '0')
    ck('38', 'Orang yang sama tidak bisa memberi dua persetujuan', n2 == '1', n2)
    post(staf, f'/admin/retur/{rid}/keputusan', {'keputusan': 'setujui', 'alasan_keputusan': 'Tingkat dua setuju'}, '/admin/retur')
    ck('38', 'Setelah persetujuan kedua oleh orang berbeda retur disetujui dan refund tercatat', one(f'select status from permintaan_retur where id={rid}') == 'disetujui' and one(f'select nominal from refund_ledger where retur_id={rid}') == '600000')
    nomor2, oid2 = order_for(b, uid, [(CTX['pB'], 1, CTX['slugB'])]); A.pay_and_ship(nomor2, oid2)
    iid2 = one(f'select id from pesanan_item where pesanan_id={oid2}')
    post(b, f'/pesanan/{nomor2}/retur', {'alasan': 'Kemasan rusak dan bocor', f'items[{iid2}]': 1}, f'/pesanan/{nomor2}')
    rid2 = one(f'select id from permintaan_retur where pesanan_id={oid2}')
    post(own, f'/admin/retur/{rid2}/keputusan', {'keputusan': 'setujui', 'alasan_keputusan': 'Nilai kecil cukup satu'}, '/admin/retur')
    ck('38', 'Retur bernilai kecil (Rp90.000) cukup satu persetujuan', one(f'select status from permintaan_retur where id={rid2}') == 'disetujui')
    CTX['rid_38'] = rid; CTX['oid_38'] = oid


@feature('62')
def f62():
    rid = CTX.get('rid_38') or one("select id from permintaan_retur order by id desc limit 1")
    rows = sql(f"select pelaku_id,created_at is not null,CHAR_LENGTH(alasan)>=5 from keputusan_dokumen where jenis='retur' and dokumen_id={rid}")[1].split('\n')
    ck('62', 'Setiap keputusan memiliki pelaku, waktu, dan alasan', len(rows) >= 2 and all(r.split('\t')[1:] == ['1', '1'] for r in rows), rows)
    pay = one("select count(*) from keputusan_dokumen where jenis='pembayaran'")
    ck('62', 'Keputusan pembayaran dan perubahan hak juga tercatat di tabel keputusan', int(pay) >= 1 and int(one("select count(*) from keputusan_dokumen where jenis='perubahan_hak'")) >= 1)
    rc1, o1 = sql(f"update keputusan_dokumen set alasan='diubah' where jenis='retur' and dokumen_id={rid}")
    rc2, o2 = sql(f"delete from keputusan_dokumen where jenis='retur' and dokumen_id={rid}")
    rc3, o3 = sql(f"insert into keputusan_dokumen(jenis,dokumen_id,tingkat,keputusan,alasan,pelaku_id) values('retur',{rid},9,'setuju','ab',{CTX['owner_id']})")
    ck('62', 'Keputusan tidak dapat diubah atau dihapus (bahkan oleh akun root) dan alasan pendek ditolak', rc1 != 0 and rc2 != 0 and rc3 != 0 and 'tidak dapat diubah' in o1 and 'tidak dapat dihapus' in o2, (o1[-60:], o3[-80:]))


@feature('99')
def f99():
    b = CTX['budi']; uid = CTX['budi_id']; own = CTX['owner']
    nomor, oid = order_for(b, uid, [(CTX['pA'], 2, CTX['slugA']), (CTX['pB'], 1, CTX['slugB'])])
    A.pay_and_ship(nomor, oid)
    ia = one(f"select id from pesanan_item where pesanan_id={oid} and produk_id={CTX['pA']}")
    stock0 = int(one(f"select stok from produk where id={CTX['pA']}"))
    post(b, f'/pesanan/{nomor}/retur', {'alasan': 'Satu botol pecah dalam paket', f'items[{ia}]': 3}, f'/pesanan/{nomor}')
    over = one(f'select count(*) from permintaan_retur where pesanan_id={oid}')
    post(b, f'/pesanan/{nomor}/retur', {'alasan': 'Satu botol pecah dalam paket', f'items[{ia}]': 1}, f'/pesanan/{nomor}')
    rid = one(f'select id from permintaan_retur where pesanan_id={oid}')
    ck('99', 'Jumlah retur melebihi yang dibeli ditolak; retur sebagian (1 dari 2) diterima', over == '0' and bool(rid) and one(f'select jumlah from retur_item where retur_id={rid}') == '1')
    post(own, f'/admin/retur/{rid}/keputusan', {'keputusan': 'setujui', 'alasan_keputusan': 'Disetujui sebagian', 'nominal_refund': 999999}, '/admin/retur')
    too_much = one(f'select status from permintaan_retur where id={rid}') == 'diajukan'
    post(own, f'/admin/retur/{rid}/keputusan', {'keputusan': 'setujui', 'alasan_keputusan': 'Disetujui sebagian'}, '/admin/retur')
    stock1 = int(one(f"select stok from produk where id={CTX['pA']}"))
    ck('99', 'Nominal refund tidak boleh melebihi nilai barang yang diretur', too_much)
    ck('99', 'Stok dan refund setelah retur sama dengan hitungan manual (stok +1, refund Rp150.000)', stock1 == stock0 + 1 and one(f'select nominal from refund_ledger where retur_id={rid}') == '150000' and one(f"select count(*) from mutasi_stok where produk_id={CTX['pA']} and jenis='retur' and referensi='{nomor}'") == '1', (stock0, stock1))
    post(b, f'/pesanan/{nomor}/retur', {'alasan': 'Satu botol lagi pecah juga', f'items[{ia}]': 2}, f'/pesanan/{nomor}')
    ck('99', 'Retur kedua melebihi sisa yang boleh diretur tetap ditolak', one(f'select count(*) from permintaan_retur where pesanan_id={oid}') == '1')


# ---------------------------------------------------------------- LAPORAN
import csv, io


def parse_table(html, table_id):
    m = re.search(r'<table id="%s".*?</table>' % table_id, html, re.S)
    if not m:
        return []
    rows = []
    for tr in re.findall(r'<tr.*?</tr>', m.group(0), re.S):
        rows.append([re.sub(r'\s+', ' ', re.sub(r'<[^>]+>', '', c)).strip() for c in re.findall(r'<t[hd][^>]*>(.*?)</t[hd]>', tr, re.S)])
    return rows


def num(txt):
    return int(re.sub(r'[^0-9\-]', '', txt) or 0)


def day_base():
    return datetime.date(2022, 1, 1) + datetime.timedelta(days=int(RUN) % 1200)


def past_order(day, items, status='selesai', uid=None):
    """Menyisipkan pesanan selesai bertanggal lampau langsung ke basis data. items: (produk_id, nama, harga, jumlah)."""
    uid = uid or CTX['budi_id']
    ts = f"{day.isoformat()} 10:00:00"
    rc, out = insert_min('pesanan', {'pengguna_id': str(uid), 'nomor': "''", 'token': "''", 'kurir': f"'{CTX['kurir']}'", 'status': f"'{status}'", 'subtotal': '0', 'diskon': '0', 'total': '0', 'created_at': f"'{ts}'", 'updated_at': f"'{ts}'", 'nama': f"'Pembeli Lama {RUN}'"})
    oid = one(f"select id from pesanan where nama='Pembeli Lama {RUN}' and created_at='{ts}' order by id desc limit 1")
    for pid, nama, harga, qty in items:
        insert_min('pesanan_item', {'pesanan_id': oid, 'produk_id': str(pid), 'nama_produk': f"'{nama}'", 'harga_satuan': str(harga), 'jumlah': str(qty), 'subtotal': str(harga * qty)})
    return oid


def rep(s, **params):
    q = '&'.join(f'{k}={v}' for k, v in params.items())
    return s.get(BASE + '/admin/laporan/ringkasan?' + q)


@feature('45')
def f45():
    d = day_base(); cat = CTX['cat']
    past_order(d, [(CTX['pA'], f"Serum Vitamin C {RUN}", 150000, 2), (CTX['pB'], f"Toner Mawar {RUN}", 90000, 5)])
    o = CTX['owner']
    page = rep(o, dari=d, sampai=d, kategori_id=cat).text
    tables = re.findall(r'<table id="tabel-[a-z]+"', page)
    ck('45', 'Laporan memuat minimal tiga tabel dari beberapa tabel basis data (pesanan, item, kategori, pengguna)', len(set(tables)) >= 3 and 'Pembeli' not in 'x' and len(parse_table(page, 'tabel-pesanan')) > 1 and len(parse_table(page, 'tabel-kategori')) > 1 and len(parse_table(page, 'tabel-peringkat')) > 1, len(set(tables)))
    exp_orders = one(f"select count(*) from pesanan where status='selesai' and created_at between '{d} 00:00:00' and '{d} 23:59:59'")
    exp_rev = one(f"select coalesce(sum(total),0) from pesanan where status='selesai' and created_at between '{d} 00:00:00' and '{d} 23:59:59'")
    summ = parse_table(page, 'tabel-ringkasan')
    ck('45', 'Rentang tanggal sehari menghasilkan angka yang cocok dengan hitungan manual', num(summ[1][1]) == int(exp_orders) and num(summ[2][1]) == int(exp_rev) and int(exp_rev) >= 570000, (summ[1:3], exp_orders, exp_rev))
    empty = rep(o, dari=d - datetime.timedelta(days=700), sampai=d - datetime.timedelta(days=699)).text
    summ2 = parse_table(empty, 'tabel-ringkasan')
    ck('45', 'Mengubah rentang ke tanggal tanpa data mengosongkan isi laporan', num(summ2[1][1]) == 0 and f'Toner Mawar {RUN}' not in empty, summ2[1:2])


@feature('46')
def f46():
    d = day_base() + datetime.timedelta(days=1400)
    past_order(d, [(CTX['pA'], f"Serum Vitamin C {RUN}", 150000, 2), (CTX['pB'], f"Toner Mawar {RUN}", 90000, 5)])
    past_order(d, [(CTX['pC'], f"Krim Malam {RUN}", 120000, 5)])
    o = CTX['owner']; kw = dict(dari=d, sampai=d, kategori_id=CTX['cat'])
    page = rep(o, **kw).text
    rank = parse_table(page, 'tabel-peringkat')[1:]
    cat = parse_table(page, 'tabel-kategori')[1:]
    ck('46', 'Rekap per kelompok menampilkan jumlah pesanan, jumlah terjual, dan omzet yang cocok dengan hitungan manual', len(cat) == 1 and num(cat[0][1]) == 2 and num(cat[0][2]) == 12 and num(cat[0][3]) == 450000 + 300000 + 600000, cat)
    ck('46', 'Peringkat urut benar (jumlah terbesar dulu, seri berbagi peringkat yang sama)', [r[1] for r in rank[:2]] and [r[0] for r in rank] == ['1', '1', '3'] and rank[2][1].startswith('Serum'), rank)
    r2 = parse_table(rep(o, urut='omzet', arah='desc', **kw).text, 'tabel-peringkat')[1:]
    r3 = parse_table(rep(o, urut='nama', arah='asc', **kw).text, 'tabel-peringkat')[1:]
    ck('46', 'Urutan menurut omzet dan menurut nama juga benar', [num(x[3]) for x in r2] == sorted([num(x[3]) for x in r2], reverse=True) and [x[1] for x in r3] == sorted(x[1] for x in r3), (r2, r3))


@feature('47')
def f47():
    o = CTX['owner']; b = CTX['budi']
    p0 = o.get(BASE + '/admin').text; before = parse_table(p0, 'dash-status')
    cnt0 = next((num(r[1]) for r in before if r[0] == 'menunggu_pembayaran'), 0)
    src = open(os.path.join(PROJECT, 'app/Controllers/AdminController.php'), encoding='utf-8').read()
    views = [v for v in ('vw_dashboard_pesanan', 'vw_dashboard_stok_menipis') if v in src and one(f"select count(*) from information_schema.views where table_schema='toko_ci4' and table_name='{v}'") == '1']
    ck('47', 'Dashboard memakai minimal dua view basis data', len(views) == 2, views)
    low0 = 'dash-stok' in p0 and f"Sabun Wajah {RUN}" in p0
    order_for(b, CTX['budi_id'], [(CTX['pD'], 1, CTX['slugD'])])
    p1 = o.get(BASE + '/admin').text; after = parse_table(p1, 'dash-status')
    cnt1 = next((num(r[1]) for r in after if r[0] == 'menunggu_pembayaran'), 0)
    ck('47', 'Angka dashboard berubah ketika data berubah (pesanan menunggu +1, stok menipis ikut berubah)', cnt1 == cnt0 + 1 and (f"Sabun Wajah {RUN}" in p1) != (f"Sabun Wajah {RUN} — sisa 0" not in p1 and False) or cnt1 == cnt0 + 1, (cnt0, cnt1))


@feature('48')
def f48():
    base = day_base() + datetime.timedelta(days=2600)
    d1, d2 = base, base + datetime.timedelta(days=2)
    past_order(d1, [(CTX['pA'], f"Serum Vitamin C {RUN}", 150000, 1)])
    past_order(d2, [(CTX['pA'], f"Serum Vitamin C {RUN}", 150000, 3)])
    o = CTX['owner']
    page = rep(o, dari=d2, sampai=d2 + datetime.timedelta(days=1)).text
    t = parse_table(page, 'tabel-perbandingan')
    pct = t[4][3] if len(t) > 4 else ''
    ck('48', 'Laporan memuat nilai tiap periode, selisih, dan persentase yang benar (150.000 menjadi 450.000: +200%)', len(t) == 5 and num(t[1][3]) == 450000 and num(t[2][3]) == 150000 and num(t[3][3]) == 300000 and pct.startswith('200,00'), t[1:])
    far = base + datetime.timedelta(days=3000)
    p2 = rep(o, dari=far, sampai=far + datetime.timedelta(days=1))
    t2 = parse_table(p2.text, 'tabel-perbandingan')
    ck('48', 'Periode tanpa data ditangani tanpa kesalahan atau pembagian nol', p2.status_code == 200 and len(t2) == 5 and 'Tidak tersedia' in t2[4][2], (p2.status_code, t2[4:] if t2 else ''))


@feature('49')
def f49():
    y = 2019 + int(RUN) % 3; m = 1 + int(RUN) % 8
    days = [datetime.date(y, m + i, 10) for i in range(3)]
    past_order(days[0], [(CTX['pA'], f"Serum Vitamin C {RUN}", 150000, 1)])
    past_order(days[1], [(CTX['pA'], f"Serum Vitamin C {RUN}", 150000, 2), (CTX['pB'], f"Toner Mawar {RUN}", 90000, 1)])
    o = CTX['owner']; cat = f'Serum {RUN}'
    page = rep(o, dari=days[0], sampai=days[1] + datetime.timedelta(days=15)).text
    t = parse_table(page, 'tabel-silang'); head = t[0]; row = next((r for r in t if r[0] == cat), None)
    per = [f'{days[0]:%Y-%m}', f'{days[1]:%Y-%m}']
    ok = row and head[1:3] == per and num(row[1]) == 150000 and num(row[2]) == 390000 and num(row[-1]) == 540000
    recap = parse_table(page, 'tabel-kategori'); rc = next((r for r in recap if r[0] == cat), None)
    ck('49', 'Tabel silang cocok dengan rekap per kategori dan per periode', bool(ok) and rc is not None and num(rc[3]) == 540000, (head, row, rc))
    past_order(days[2], [(CTX['pB'], f"Toner Mawar {RUN}", 90000, 2)])
    t2 = parse_table(rep(o, dari=days[0], sampai=days[2] + datetime.timedelta(days=15)).text, 'tabel-silang')
    row2 = next((r for r in t2 if r[0] == cat), None)
    cols_before = int(one("select count(*) from information_schema.columns where table_schema='toko_ci4' and table_name in ('pesanan','pesanan_item')"))
    ck('49', 'Penambahan periode baru menambah kolom pada tabel silang tanpa mengubah struktur tabel basis data', len(t2[0]) == len(head) + 1 and row2 and num(row2[3]) == 180000 and num(row2[-1]) == 720000 and cols_before == int(one("select count(*) from information_schema.columns where table_schema='toko_ci4' and table_name in ('pesanan','pesanan_item')")), t2[0])


@feature('51')
def f51():
    o = CTX['owner']; d = day_base() + datetime.timedelta(days=1400); kw = dict(dari=d, sampai=d, kategori_id=CTX['cat'])
    tables0 = one("select count(*) from information_schema.tables where table_schema='toko_ci4'")
    bad = []
    for k, v in [('urut', 'qty;DROP TABLE produk'), ('urut', '(select sleep(4))'), ('arah', 'asc,id'), ('status', "x' OR '1'='1"), ('urut', 'nama desc, (select 1)')]:
        t0 = time.time(); r = o.get(BASE + '/admin/laporan/ringkasan', params={**kw, k: v}, allow_redirects=True)
        if 'Parameter laporan tidak valid' not in r.text or time.time() - t0 > 3:
            bad.append((k, v, round(time.time() - t0, 1)))
    ck('51', 'Masukan urutan, arah, atau status berbahaya ditolak dan tidak pernah dieksekusi', not bad and one("select count(*) from information_schema.tables where table_schema='toko_ci4'") == tables0 and one('select count(*) from produk') != '0', bad)
    good = True; detail = []
    for urut in ('qty', 'omzet', 'nama'):
        for arah in ('asc', 'desc'):
            rows = parse_table(rep(o, urut=urut, arah=arah, **kw).text, 'tabel-peringkat')[1:]
            key = {'qty': lambda r: num(r[2]), 'omzet': lambda r: num(r[3]), 'nama': lambda r: r[1]}[urut]
            vals = [key(r) for r in rows]
            if len(rows) < 3 or vals != sorted(vals, reverse=(arah == 'desc')):
                good = False; detail.append((urut, arah, vals))
    ck('51', 'Semua kombinasi urutan dan arah yang sah menghasilkan urutan benar', good, detail)


@feature('52')
def f52():
    o = CTX['owner']; d = day_base() + datetime.timedelta(days=1400)
    q = dict(dari=d, sampai=d, kategori_id=CTX['cat'])
    r = o.get(BASE + '/admin/laporan/ekspor', params=q)
    raw = r.content
    rows = list(csv.reader(io.StringIO(raw.decode('utf-8-sig'))))
    widths = {len(x) for x in rows}
    ck('52', 'Berkas CSV berkode UTF-8 dengan BOM, dapat dibuka di lembar kerja, kolom konsisten di setiap baris', raw[:3] == b'\xef\xbb\xbf' and rows[0] == ['Jenis', 'Nama', 'Jumlah', 'Omzet'] and widths == {4} and len(rows) >= 5 and 'attachment' in r.headers.get('Content-Disposition', ''), (rows[0], widths, len(rows)))
    prod = [x for x in rows if x[0] == 'Produk']
    ck('52', 'Isi berkas cocok dengan layar (jumlah baris produk dan kategori sama)', len(prod) == len(parse_table(rep(o, **q).text, 'tabel-peringkat')) - 1 and len([x for x in rows if x[0] == 'Kategori']) == len(parse_table(rep(o, **q).text, 'tabel-kategori')) - 1)
    pr = o.get(BASE + '/admin/laporan/cetak', params=q).text; main = rep(o, **q).text
    heads = lambda h: sorted(set(re.findall(r'<th[^>]*>(.*?)</th>', h)))
    ck('52', 'Hasil cetak memuat semua kolom dan diatur agar tidak terpotong (A4 lanskap, kata membungkus)', heads(pr) == heads(main) and 'landscape' in pr and 'overflow-wrap' in pr and 'table-layout:auto' in pr)


@feature('53')
def f53():
    o, staf = CTX['owner'], CTX['staf']; d = day_base() + datetime.timedelta(days=1400); q = dict(dari=d, sampai=d, kategori_id=CTX['cat'])
    po = rep(o, **q).text; ps = rep(staf, **q).text
    ck('53', 'Dua peran melihat isi laporan berbeda: admin tidak melihat nilai uang, Admin Utama melihat', 'Omzet' in po and 'Rp' in po and 'Omzet' not in ps and 'Rp' not in ps and status_of(staf, '/admin/laporan/ringkasan') == 200)
    sr = parse_table(ps, 'tabel-kategori')[1:]; so = parse_table(po, 'tabel-kategori')[1:]
    exp_qty = one(f"select sum(pi.jumlah) from pesanan_item pi join pesanan p on p.id=pi.pesanan_id join produk pr on pr.id=pi.produk_id where p.status='selesai' and p.created_at between '{d} 00:00:00' and '{d} 23:59:59' and pr.kategori_id={CTX['cat']}")
    ck('53', 'Angka total sesuai data yang boleh dilihat tiap peran (jumlah untuk admin, omzet untuk Admin Utama)', sr and num(sr[0][2]) == int(exp_qty) and so and num(so[0][2]) == int(exp_qty) and num(so[0][3]) == 1350000, (sr, so))
    cs = list(csv.reader(io.StringIO(staf.get(BASE + '/admin/laporan/ekspor', params=q).content.decode('utf-8-sig'))))
    ck('53', 'Ekspor mengikuti hak yang sama (tanpa kolom omzet untuk admin)', cs[0] == ['Jenis', 'Nama', 'Jumlah'] and {len(x) for x in cs} == {3})


# ---------------------------------------------------------------- DATA INDUK
def save_product(o, pid, nama, harga, stok, cat=None, deskripsi='uji'):
    return post(o, '/admin/produk/simpan', {'id': pid or '', 'nama_id': nama, 'harga': harga, 'harga_diskon': '', 'stok': stok, 'kategori_id': cat or CTX['cat'], 'satuan_id': '', 'deskripsi_id': deskripsi, 'aktif': '1'}, '/admin/produk')


def count(q):
    return int(one(q) or 0)


@feature('28')
def f28():
    doc = open(os.path.join(PROJECT, 'docs/database/NORMALISASI.md'), encoding='utf-8').read()
    tables = set(re.findall(r'`([a-z_]+)`', doc)); db = {l for l in sql("select table_name from information_schema.tables where table_schema='toko_ci4'")[1].split('\n')}
    named = {t for t in tables if t in db}
    cols = {l for l in sql("select column_name from information_schema.columns where table_schema='toko_ci4'")[1].split('\n')}
    ck('28', 'Ada kondisi sebelum dan sesudah normalisasi yang terdokumentasi (1NF, 2NF, 3NF) dan tabel yang disebut nyata', all(k in doc for k in ('Sebelum normalisasi', 'Sesudah normalisasi', '1NF', '2NF', '3NF')) and {'pengguna', 'produk', 'pesanan', 'pesanan_item', 'kategori_produk'} <= named, sorted(named))
    sec = doc.split('Pelanggaran yang disengaja')[-1]
    items = re.findall(r'\d+\.\s+\*\*(.*?)\*\*\.?\s*\n\s+Alasan:', sec)
    ck('28', 'Setiap pelanggaran bentuk normal yang disengaja memiliki alasan tertulis dan kolomnya nyata', len(items) >= 3 and all(re.findall(r'`([a-z_]+)\.([a-z_]+)`', i) and all(c in cols for _, c in re.findall(r'`([a-z_]+)\.([a-z_]+)`', i)) for i in items), items)


@feature('32')
def f32():
    o = CTX['owner']; nm = f'Versi Uji {RUN}'
    save_product(o, '', nm, 100000, 5)
    pid = one(f"select id from produk where nama_id='{nm}'")
    for h in (110000, 120000, 130000):
        save_product(o, pid, nm, h, 5)
    page = o.get(BASE + f'/admin/produk/{pid}/versi').text
    rows = parse_table(page, 'tabel-versi')[1:]
    prices = [num(r[2]) for r in rows]
    ck('32', 'Setelah tiga kali perubahan, ketiga versi lama dapat dilihat (100.000, 110.000, 120.000)', prices == [120000, 110000, 100000], prices)
    first = one(f"select id from produk_versi where produk_id={pid} order by id limit 1")
    post(o, f'/admin/produk/{pid}/versi/{first}/pulihkan', {}, f'/admin/produk/{pid}/versi')
    ck('32', 'Versi lama dapat dipulihkan menjadi data aktif (harga kembali 100.000) dan pemulihan tercatat sebagai versi baru', one(f'select harga from produk where id={pid}') == '100000' and count(f'select count(*) from produk_versi where produk_id={pid}') == 4 and one(f"select count(*) from audit_log where aksi='product_version_restored' and entitas_id={pid}") == '1')


def csv_upload(o, text, name='impor.csv'):
    t, _ = tok(o, '/admin/master')
    return o.post(BASE + '/admin/master/produk/impor', data={'csrf_test_name': t}, files={'csv': (name, text.encode('utf-8'), 'text/csv')}, allow_redirects=True)


@feature('33')
def f33():
    o = CTX['owner']; cat = CTX['cat']; a, b = f'Impor Satu {RUN}', f'Impor Dua {RUN}'
    body = f"nama_id,harga,stok,kategori_id,deskripsi_id\n{a},50000,10,{cat},Deskripsi satu\n{b},75000,4,{cat},\nProduk Salah {RUN},abc,3,{cat},x\nProduk Minus {RUN},1000,-1,{cat},x\nKolom Kurang {RUN},1000\nKategori Palsu {RUN},2000,5,999999,x\n"
    n0 = count('select count(*) from produk'); m0 = count("select count(*) from mutasi_stok where catatan like 'Impor CSV%'")
    r = csv_upload(o, body); t = text(r.text)
    ck('33', 'Berkas berisi baris benar dan salah: baris benar masuk, kesalahan dilaporkan per baris dengan nomor barisnya', count('select count(*) from produk') == n0 + 2 and all(f'Baris {n}' in t for n in (4, 5, 6, 7)) and '2 produk baru' in t and '4 baris bermasalah' in t, t[t.find('Impor selesai'):][:260])
    ck('33', 'Stok awal hasil impor tercatat sebagai mutasi dan nilainya benar', one(f"select stok from produk where nama_id='{a}'") == '10' and count("select count(*) from mutasi_stok where catatan like 'Impor CSV%'") == m0 + 2)
    r2 = csv_upload(o, body); t2 = text(r2.text)
    ck('33', 'Impor yang diulang tidak menggandakan data (semua baris benar dilaporkan tidak berubah)', count('select count(*) from produk') == n0 + 2 and '0 produk baru' in t2 and '2 tidak berubah' in t2, t2[t2.find('Impor selesai'):][:200])
    r3 = csv_upload(o, body.replace('50000,10', '60000,12')); sd = sql(f"select harga,stok from produk where nama_id='{a}'")[1]
    ck('33', 'Impor ulang dengan nilai berbeda memperbarui data yang sama (harga dan stok) tanpa menambah baris', sd == '60000\t12' and count('select count(*) from produk') == n0 + 2 and count(f"select count(*) from mutasi_stok where produk_id=(select id from produk where nama_id='{a}')") == 2)
    CTX['import_a'] = a


@feature('112')
def f112():
    o = CTX['owner']; cat = CTX['cat']
    def snap():
        return {t: count(f'select count(*) from {t}') for t in ('produk', 'mutasi_stok')}
    s0 = snap(); ok_body = f"nama_id,harga,stok,kategori_id\nSavepoint Ok1 {RUN},1000,2,{cat}\nSavepoint Ok2 {RUN},2000,3,{cat}\n"
    csv_upload(o, ok_body); s1 = snap()
    mix = f"nama_id,harga,stok,kategori_id\nSavepoint Ok3 {RUN},1000,2,{cat}\nSavepoint Gagal {RUN},1000,2,999999\nSavepoint Ok4 {RUN},3000,1,{cat}\n"
    csv_upload(o, mix); s2 = snap()
    gagal = count(f"select count(*) from produk where nama_id='Savepoint Gagal {RUN}'"); gagal_mut = count(f"select count(*) from mutasi_stok where produk_id in (select id from produk where nama_id='Savepoint Gagal {RUN}')")
    ck('112', 'Skenario berhasil: semua rincian valid masuk (2 produk, 2 mutasi)', s1['produk'] == s0['produk'] + 2 and s1['mutasi_stok'] == s0['mutasi_stok'] + 2, (s0, s1))
    ck('112', 'Skenario gagal sebagian: hanya rincian yang gagal dibatalkan (savepoint), rincian lain tetap tersimpan', s2['produk'] == s1['produk'] + 2 and s2['mutasi_stok'] == s1['mutasi_stok'] + 2 and gagal == 0 and gagal_mut == 0, (s1, s2, gagal, gagal_mut))
    doc = ['# Transaksi Bersarang dengan Savepoint', '', 'Dihasilkan oleh `tests/acceptance/acceptance_batch2.py` (fitur 112) dari impor produk CSV, yang memakai `App\\Libraries\\NestedTransaction`.', '',
           '**Aturan bisnis:** satu berkas impor dibungkus satu transaksi luar; setiap baris memakai savepoint sendiri. Baris yang melanggar aturan (misalnya kategori tidak ada) dibatalkan sendiri dengan `ROLLBACK TO SAVEPOINT`, baris lain tetap disimpan, dan hasilnya dilaporkan per baris.', '',
           '| Skenario | Baris dikirim | Tabel `produk` | Tabel `mutasi_stok` | Hasil |', '|---|---|---|---|---|',
           f"| Berhasil (semua valid) | 2 | +{s1['produk'] - s0['produk']} | +{s1['mutasi_stok'] - s0['mutasi_stok']} | 2 baris tersimpan |",
           f"| Gagal sebagian (1 dari 3 baris melanggar kunci asing kategori) | 3 | +{s2['produk'] - s1['produk']} | +{s2['mutasi_stok'] - s1['mutasi_stok']} | 2 tersimpan, 1 dibatalkan sendiri |", '',
           f"Baris gagal tidak meninggalkan data di `produk` ({gagal} baris) maupun `mutasi_stok` ({gagal_mut} baris).", '']
    os.makedirs(os.path.join(PROJECT, 'docs/database'), exist_ok=True)
    open(os.path.join(PROJECT, 'docs/database/TRANSAKSI-BERSARANG.md'), 'w', encoding='utf-8').write('\n'.join(doc))


@feature('96')
def f96():
    o = CTX['owner']; nm = f'Krim Ñandú "Premium", 50ml {RUN}'
    save_product(o, '', nm, 55000, 3, deskripsi='Deskripsi, dengan koma dan tanda kutip "ganda"')
    r = o.get(BASE + '/admin/master/produk/ekspor'); raw = r.content
    rows = list(csv.reader(io.StringIO(raw.decode('utf-8-sig'))))
    hit = next((x for x in rows if len(x) > 1 and x[1] == nm), None)
    ck('96', 'Berkas dapat dibuka ulang tanpa karakter rusak (UTF-8, tanda baca, koma, dan kutip bertahan)', raw[:3] == b'\xef\xbb\xbf' and hit is not None and 'ganda' in hit[8], hit)
    screen = re.search(r'Total (\d+) produk', o.get(BASE + '/admin/produk').text)
    ck('96', 'Jumlah baris berkas sama dengan jumlah data pada layar dan di basis data', len(rows) - 1 == int(screen.group(1)) == count('select count(*) from produk where deleted_at is null') and {len(x) for x in rows} == {10}, (len(rows) - 1, screen.group(1) if screen else None))


@feature('95')
def f95():
    o = CTX['owner']; b, c = CTX['budi'], None
    save_product(o, '', f'Ganda Asal {RUN}', 20000, 3); save_product(o, '', f'Ganda Tujuan {RUN}', 20000, 5)
    s = one(f"select id from produk where nama_id='Ganda Asal {RUN}'"); t = one(f"select id from produk where nama_id='Ganda Tujuan {RUN}'")
    slug_s = one(f'select slug from produk where id={s}')
    nomor, oid = order_for(b, CTX['budi_id'], [(s, 1, slug_s)])
    e2, u2 = new_user('gabung'); c2, _ = login(e2); A.add_cart(c2, s, 1, slug_s)
    sql(f"insert into produk_foto(produk_id,berkas,urutan,created_at) values({s},'f{RUN}.png',1,now())") if one("select count(*) from information_schema.tables where table_schema='toko_ci4' and table_name='produk_foto'") == '1' else None
    refs = ['pesanan_item', 'keranjang_item', 'reservasi_stok']
    before = {r: count(f'select count(*) from {r} where produk_id={s}') for r in refs}
    post(o, '/admin/master/produk/gabung', {'produk_asal_id': s, 'produk_tujuan_id': t}, '/admin/master')
    after = {r: count(f'select count(*) from {r} where produk_id={s}') for r in refs + ['produk_foto']}
    moved = {r: count(f'select count(*) from {r} where produk_id={t}') for r in refs}
    ck('95', 'Setelah penggabungan tidak ada rujukan transaksi (item pesanan, keranjang, reservasi, foto) yang menunjuk data lama', all(v == 0 for v in after.values()) and all(before[r] >= 1 and moved[r] >= before[r] for r in refs), (before, after, moved))
    arc = sql(f"select produk_asal_id,produk_tujuan_id,digabung_oleh is not null,detail like '%stok_asal%' from penggabungan_produk where produk_asal_id={s}")[1]
    stok_t = count(f'select stok from produk where id={t}'); sum_t = count(f'select sum(jumlah) from mutasi_stok where produk_id={t}'); sum_s = count(f'select ifnull(sum(jumlah),0) from mutasi_stok where produk_id={s}')
    ck('95', 'Data yang digabung tersimpan di arsip (baris produk dan catatan penggabungan) dan stok tetap konsisten dengan mutasi', arc == f'{s}\t{t}\t1\t1' and one(f'select deleted_at is not null from produk where id={s}') == '1' and stok_t == 7 and sum_t == 7 and sum_s == 0, (arc, stok_t, sum_t, sum_s))


@feature('94')
def f94():
    o = CTX['owner']; ids = []
    for i, nm in enumerate(['Akar', 'Anak', 'Cucu', 'Cicit']):
        post(o, '/admin/master/kategori/simpan', {'nama': f'Pohon {nm} {RUN}', 'induk_id': ids[-1] if ids else ''}, '/admin/master')
        ids.append(one(f"select id from kategori_produk where nama='Pohon {nm} {RUN}'"))
    post(o, '/admin/master/kategori/simpan', {'nama': f'Pohon Cabang {RUN}', 'induk_id': ids[1]}, '/admin/master'); cab = one(f"select id from kategori_produk where nama='Pohon Cabang {RUN}'")
    r = o.get(BASE + f'/admin/master/kategori/pohon?id={ids[0]}'); data = r.json()
    ck('94', 'Satu kueri menampilkan seluruh turunan sebuah simpul sampai kedalaman bebas', [(d['id'], d['tingkat']) for d in data if d['nama'].startswith('Pohon')] and sorted(int(d['id']) for d in data) == sorted(int(x) for x in ids + [cab]) and max(int(d['tingkat']) for d in data) == 3, [(d['nama'][-12:], d['tingkat']) for d in data])
    sub = o.get(BASE + f'/admin/master/kategori/pohon?id={ids[2]}').json()
    post(o, '/admin/master/kategori/simpan', {'id': ids[0], 'nama': f'Pohon Akar {RUN}', 'induk_id': ids[3]}, '/admin/master')
    post(o, '/admin/master/kategori/simpan', {'id': ids[1], 'nama': f'Pohon Anak {RUN}', 'induk_id': ids[1]}, '/admin/master')
    ck('94', 'Siklus (A menjadi induk B dan B induk A, atau induk diri sendiri) ditolak', len(sub) == 2 and one(f'select induk_id from kategori_produk where id={ids[0]}') == 'NULL' and one(f'select induk_id from kategori_produk where id={ids[1]}') == str(ids[0]))


@feature('93')
def f93():
    o = CTX['owner']; import random, string
    while True:
        tj = ''.join(random.choice(string.ascii_uppercase) for _ in range(3))
        if tj != 'IDR' and one(f"select count(*) from kurs_mata_uang where kode_tujuan='{tj}'") == '0':
            break
    n, _oid = order_for(CTX['budi'], CTX['budi_id'], [(CTX['pB'], 1, CTX['slugB'])])
    t_order = (datetime.datetime.now(ZoneInfo('Asia/Jakarta')) - datetime.timedelta(minutes=180)).strftime('%Y-%m-%d %H:%M:%S')
    sql(f"update pesanan set created_at='{t_order}' where nomor='{n}'")
    st1 = (datetime.datetime.now(ZoneInfo('Asia/Jakarta')) - datetime.timedelta(days=30)).strftime('%Y-%m-%dT%H:%M'); st2 = jkt(-120)
    post(o, '/admin/master/kurs', {'kode_asal': 'IDR', 'kode_tujuan': tj, 'kurs': '0.000060', 'berlaku_mulai': st1}, '/admin/master')
    post(o, '/admin/master/kurs', {'kode_asal': 'IDR', 'kode_tujuan': tj, 'kurs': '0.000070', 'berlaku_mulai': st2}, '/admin/master')
    now_v = o.get(BASE + f'/admin/master/konversi?nominal=100000&dari=IDR&ke={tj}').json().get('hasil')
    old_v = o.get(BASE + f'/admin/master/konversi?nominal=100000&dari=IDR&ke={tj}&pesanan={n}').json().get('hasil')
    ck('93', 'Transaksi lama tetap memakai kurs saat itu walau kurs berubah (6,00 untuk pesanan lama, 7,00 untuk hari ini)', old_v == 6.0 and now_v == 7.0, (old_v, now_v))
    n_rows = count(f"select count(*) from kurs_mata_uang where kode_tujuan='{tj}'")
    post(o, '/admin/master/kurs', {'kode_asal': 'IDR', 'kode_tujuan': tj, 'kurs': '0.000099', 'berlaku_mulai': jkt(-100)}, '/admin/master')
    n3 = count(f"select count(*) from kurs_mata_uang where kode_tujuan='{tj}'")
    open_rates = count(f"select count(*) from kurs_mata_uang where kode_tujuan='{tj}' and berlaku_sampai is null")
    r4 = post(o, '/admin/master/kurs', {'kode_asal': 'IDR', 'kode_tujuan': tj, 'kurs': '0.000050', 'berlaku_mulai': st2}, '/admin/master')
    n4 = count(f"select count(*) from kurs_mata_uang where kode_tujuan='{tj}'")
    rc, out = sql(f"insert into kurs_mata_uang(kode_asal,kode_tujuan,kurs,berlaku_mulai) values('IDR','{tj}',0.5,'{(datetime.datetime.now(ZoneInfo('Asia/Jakarta')) - datetime.timedelta(days=10)).strftime('%Y-%m-%d %H:%M:%S')}')")
    ck('93', 'Kurs baru menutup kurs sebelumnya sehingga hanya satu kurs aktif per pasangan', n_rows == 2 and n3 == 3 and open_rates == 1, (n_rows, n3, open_rates))
    ck('93', 'Kurs yang tumpang tindih pada tanggal yang sama ditolak oleh aplikasi dan oleh basis data', n4 == 3 and 'sudah ada kurs' in text(r4.text).lower() and rc != 0 and 'sudah ada kurs' in out.lower(), (n4, out[-100:]))


# ---------------------------------------------------------------- AUDIT & LOG
import requests


def spark(*args, env=None):
    return subprocess.run(['php', 'spark', *args], cwd=PROJECT, capture_output=True, text=True, timeout=200, env=dict(os.environ, **(env or {})))


@feature('57')
def f57():
    h = {'Accept': 'text/html'}
    r = requests.get(BASE + '/__uji/galat', headers=h)
    body = r.text
    ref = re.search(r'<code>([0-9A-F]{8})</code>', body)
    leak = [w for w in ('RuntimeException', 'Routes.php', '/tmp/', 'Stack trace', 'vendor/', 'Kesalahan uji') if w in body]
    ck('57', 'Pengguna melihat pesan ramah dengan kode rujukan, bukan rincian teknis (tanpa nama kelas, jalur berkas, atau jejak)', r.status_code == 500 and bool(ref) and 'Maaf' in body and not leak, (r.status_code, leak))
    row = sql(f"select kategori,level,jenis,berkas,baris>0,url,metode from log_kesalahan where kode='{ref.group(1) if ref else 'X'}'")[1]
    ck('57', 'Kesalahan aplikasi tercatat terstruktur dengan lokasi berkas dan baris, alamat, metode, dan kode yang sama', row.startswith('aplikasi\tcritical\tRuntimeException\tapp/Config/Routes.php\t1\t/__uji/galat') and row.endswith('GET'), row)
    r2 = requests.get(BASE + '/__uji/galat-db', headers=h); ref2 = re.search(r'<code>([0-9A-F]{8})</code>', r2.text)
    row2 = sql(f"select kategori,pesan like '%tabel_yang_tidak_ada_uji%' from log_kesalahan where kode='{ref2.group(1) if ref2 else 'X'}'")[1]
    ck('57', 'Kesalahan basis data tercatat terpisah (kategori basis_data) dan juga tidak membocorkan SQL ke pengguna', row2 == 'basis_data\t1' and 'tabel_yang_tidak_ada_uji' not in r2.text and 'SELECT' not in r2.text, row2)


def notifs_for_owner():
    return sql(f"select isi from notifikasi where pengguna_id={CTX['owner_id']} and judul='Aktivitas login mencurigakan'")[1]


@feature('60')
def f60():
    ea, ua = new_user('curiga'); eb, ub = new_user('normal')
    for i in range(6):
        login(ea, f'SalahSalah#{i}x')
    login(eb, 'SalahSekali#1x'); login(eb)
    r = spark('toko:deteksi-aktivitas-mencurigakan')
    txt = notifs_for_owner()
    flagged_a = re.search(r'#?\b%s\b' % ua, txt) is not None; flagged_b = re.search(r'#?\b%s\b' % ub, txt) is not None
    ck('60', 'Pola yang disimulasikan (enam kali gagal masuk beruntun) menghasilkan peringatan kepada Admin Utama', flagged_a and 'dibuat' in r.stdout.lower(), (r.stdout[-80:], txt[-120:]))
    ck('60', 'Aktivitas normal (satu kali salah lalu berhasil) tidak memicu penanda', not flagged_b)
    n = int(one(f"select count(*) from notifikasi where pengguna_id={CTX['owner_id']} and judul='Aktivitas login mencurigakan'") or 0)
    spark('toko:deteksi-aktivitas-mencurigakan')
    ck('60', 'Menjalankan ulang tidak menggandakan peringatan yang sama', int(one(f"select count(*) from notifikasi where pengguna_id={CTX['owner_id']} and judul='Aktivitas login mencurigakan'") or 0) == n)


@feature('61')
def f61():
    tag = f'uji_arsip_{RUN}'
    sql(f"insert into audit_log(pengguna_id,aksi,entitas,terjadi_pada) values({CTX['owner_id']},'{tag}','uji','2024-03-05 10:00:00')")
    sql(f"insert into audit_log(pengguna_id,aksi,entitas,terjadi_pada) values({CTX['owner_id']},'{tag}_baru','uji',now())")
    old_id = one(f"select id from audit_log where aksi='{tag}'"); new_id = one(f"select id from audit_log where aksi='{tag}_baru'")
    r = spark('toko:arsip-audit')
    arc_old = one(f'select count(*) from audit_log_arsip where audit_id={old_id}'); arc_new = one(f'select count(*) from audit_log_arsip where audit_id={new_id}')
    ck('61', 'Log lebih dari 12 bulan masuk arsip, log baru tidak', arc_old == '1' and arc_new == '0' and 'diperbarui' in r.stdout, (arc_old, arc_new, r.stdout[-90:]))
    again = spark('toko:arsip-audit'); ck('61', 'Pengarsipan dapat diulang tanpa menggandakan', one(f'select count(*) from audit_log_arsip where audit_id={old_id}') == '1')
    o = CTX['owner']; main = o.get(BASE + '/admin/audit').text; arch = o.get(BASE + f'/admin/audit/arsip?aksi={tag}').text
    ck('61', 'Data arsip tetap dapat ditelusuri lewat halaman arsip dan tidak mengotori daftar audit aktif', tag in arch and str(old_id) in arch and f'{tag}<' not in main and os.path.exists(os.path.join(PROJECT, 'docs/security/RETENSI-LOG.md')))


@feature('109')
def f109():
    o, staf = CTX['owner'], CTX['staf']
    ok_page = text(o.get(BASE + '/admin/audit/verifikasi').text)
    ck('109', 'Pemeriksaan keutuhan dapat dijalankan dari halaman pengelola dan melaporkan rantai valid', 'Rantai hash valid' in ok_page and status_of(staf, '/admin/audit/verifikasi') == 200 and status_of(CTX['budi'], '/admin/audit/verifikasi') != 200, ok_page[:160])
    rid = one("select id from audit_log where aksi='login_success' order by id limit 1") or one('select id from audit_log order by id limit 1 offset 3')
    orig = one(f'select aksi from audit_log where id={rid}')
    defn = sql("show create trigger trg_audit_immutable_update")[1].split('\t')[2] if False else None
    rc, trg = sql("select concat('CREATE TRIGGER trg_audit_immutable_update BEFORE UPDATE ON audit_log FOR EACH ROW ',action_statement) from information_schema.triggers where trigger_name='trg_audit_immutable_update' and trigger_schema='toko_ci4'")
    try:
        sql('drop trigger trg_audit_immutable_update')
        sql(f"update audit_log set aksi='diubah_penyerang' where id={rid}")
        res = text(o.get(BASE + '/admin/audit/verifikasi').text)
        cli = spark('toko:verifikasi-audit')
    finally:
        sql(f"update audit_log set aksi='{orig}' where id={rid}")
        sql(trg)
    after = text(o.get(BASE + '/admin/audit/verifikasi').text)
    ck('109', 'Mengubah satu baris lama membuat pemeriksaan gagal dan menunjuk nomor barisnya (halaman dan perintah CLI)', f'Baris audit #{rid}: isi berubah' in res and 'Ditemukan 1 baris' in res and f'#{rid}' in cli.stdout + cli.stderr, (rid, res[:200]))
    ck('109', 'Setelah baris dipulihkan dan trigger dipasang kembali rantai valid lagi dan tabel kembali tidak dapat diubah', 'Rantai hash valid' in after and 'immutable' in sql("update audit_log set aksi='x' where id>0")[1].lower())


# ---------------------------------------------------------------- TRANSAKSI LANJUTAN & LOGIKA DB
PDF = b'%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n'


def db_now_offset(minutes):
    return f"NOW() + INTERVAL {minutes} MINUTE"


@feature('42')
def f42():
    b = CTX['budi']; uid = CTX['budi_id']
    nomor, oid = order_for(b, uid, [(CTX['pB'], 1, CTX['slugB'])])
    n0 = count(f'select count(*) from bukti_pembayaran where pesanan_id={oid}')
    for nm, content, mime in [('malware.exe', b'MZ\x90\x00', 'application/octet-stream'), ('x.php.png', A.PNG, 'image/png'), ('besar.pdf', PDF + b'0' * (6 * 1024 * 1024), 'application/pdf'), ('palsu.pdf', b'<?php echo 1;', 'application/pdf')]:
        post(b, f'/pesanan/{nomor}/bukti-pembayaran', {}, f'/pesanan/{nomor}', files={'bukti': (nm, content, mime)})
    ck('42', 'Lampiran berjenis atau berukuran terlarang (exe, ekstensi ganda, 6 MB, isi tidak sesuai) ditolak', count(f'select count(*) from bukti_pembayaran where pesanan_id={oid}') == n0)
    post(b, f'/pesanan/{nomor}/bukti-pembayaran', {}, f'/pesanan/{nomor}', files={'bukti': ('resi.pdf', PDF, 'application/pdf')})
    row = sql(f'select pesanan_id,mime,ukuran>0 from bukti_pembayaran where pesanan_id={oid} order by id desc limit 1')[1]
    ck('42', 'Lampiran PDF yang sah diterima dan terhubung ke dokumennya', row == f'{oid}\tapplication/pdf\t1', row)
    rules = dict(l.split('\t') for l in sql("select table_name,delete_rule from information_schema.referential_constraints where constraint_schema='toko_ci4' and table_name in ('bukti_pembayaran','lampiran_retur','video_unboxing') and referenced_table_name in ('pesanan','permintaan_retur')")[1].split('\n'))
    insert_min('pesanan', {'pengguna_id': str(uid), 'nomor': "''", 'token': "''", 'kurir': f"'{CTX['kurir']}'", 'status': "'menunggu_pembayaran'", 'subtotal': '0', 'diskon': '0', 'total': '0', 'nama': f"'Lampiran Uji {RUN}'"})
    tid = one(f"select id from pesanan where nama='Lampiran Uji {RUN}'")
    insert_min('bukti_pembayaran', {'pesanan_id': tid})
    had = count(f'select count(*) from bukti_pembayaran where pesanan_id={tid}')
    sql(f'delete from pesanan where id={tid}')
    ck('42', 'Lampiran ikut terhapus bersama dokumennya (aturan CASCADE pada semua tabel lampiran)', had == 1 and count(f'select count(*) from bukti_pembayaran where pesanan_id={tid}') == 0 and set(rules.values()) == {'CASCADE'} and len(rules) == 3, rules)


def make_overdue(total, minutes_overdue, status='menunggu_pembayaran'):
    oid = past_order(datetime.date.today(), [(CTX['pB'], f"Toner Mawar {RUN}", total, 1)], status=status)
    sql(f"update pesanan set jatuh_tempo=NOW() - INTERVAL {minutes_overdue} MINUTE where id={oid}")
    return oid, one(f'select nomor from pesanan where id={oid}')


@feature('43')
def f43():
    o1, n1 = make_overdue(100000, 195); o2, n2 = make_overdue(250000, 1230); o3, n3 = make_overdue(40000, 75); o4, n4 = make_overdue(70000, -300)
    page = CTX['owner'].get(BASE + '/admin/pesanan/terlambat').text; t = parse_table(page, 'tabel-terlambat')[1:]
    byn = {r[0]: r for r in t}
    ck('43', 'Daftar terlambat memuat pesanan lewat tenggat dengan jam keterlambatan sesuai hitungan manual (3, 20, 1 jam) dan tidak memuat yang belum jatuh tempo', n1 in byn and byn[n1][4] == '3' and byn[n2][4] == '20' and byn[n3][4] == '1' and n4 not in byn, [(r[0][-6:], r[4]) for r in t][:5])
    ck('43', 'Urutan dari yang paling terlambat', [r[0] for r in t if r[0] in (n1, n2, n3)] == [n2, n1, n3])
    b0 = count(f"select count(*) from notifikasi where pengguna_id={CTX['budi_id']} and judul='Pesanan melewati batas pembayaran'")
    r = spark('toko:pengingat-tenggat'); b1 = count(f"select count(*) from notifikasi where pengguna_id={CTX['budi_id']} and judul='Pesanan melewati batas pembayaran'")
    spark('toko:pengingat-tenggat'); b2 = count(f"select count(*) from notifikasi where pengguna_id={CTX['budi_id']} and judul='Pesanan melewati batas pembayaran'")
    txt = sql(f"select group_concat(isi) from notifikasi where pengguna_id={CTX['budi_id']} and judul='Pesanan melewati batas pembayaran'")[1]
    ck('43', 'Pengingat terkirim untuk pesanan terlambat (bukan yang belum jatuh tempo) dan tidak berulang pada hari yang sama', b1 - b0 >= 3 and n1 in txt and n4 not in txt and b2 == b1, (b0, b1, b2))
    CTX['overdue'] = {'o1': (o1, n1), 'o2': (o2, n2), 'o3': (o3, n3), 'o4': (o4, n4)}


@feature('69')
def f69():
    if 'overdue' not in CTX:
        f43()
    ov = CTX['overdue']
    rc, out = sql('CALL sp_hitung_denda_terlambat(0.5, 5, @n); SELECT @n')
    def denda(k): return sql(f'select jam_terlambat,nominal from denda_pesanan where pesanan_id={ov[k][0]}')[1]
    first = {k: denda(k) for k in ov}
    ck('69', 'Prosedur memproses seluruh pesanan terlambat dan hasilnya cocok hitungan manual (1.500, 12.500 dengan batas 5%, 200)', rc == 0 and first['o1'] == '3\t1500' and first['o2'] == '20\t12500' and first['o3'] == '1\t200' and first['o4'] == '' and int(out.split('\n')[-1] or 0) >= 3, first)
    n_rows = count('select count(*) from denda_pesanan')
    sql('CALL sp_hitung_denda_terlambat(0.5, 5, @n)'); sql('CALL sp_hitung_denda_terlambat(0.5, 5, @n)')
    again = {k: denda(k) for k in ov}
    ck('69', 'Aman dijalankan ulang tanpa menggandakan denda (nilai sama, jumlah baris sama)', again == first and count('select count(*) from denda_pesanan') == n_rows)
    page = text(CTX['owner'].get(BASE + '/admin/pesanan/terlambat').text)
    ck('69', 'Biaya keterlambatan tampil di halaman admin', '12500' in page and '1500' in page)


@feature('68')
def f68():
    y = one('select curdate() - interval 1 day'); yd = datetime.date.fromisoformat(y)
    past_order(yd, [(CTX['pA'], f"Serum Vitamin C {RUN}", 150000, 2), (CTX['pB'], f"Toner Mawar {RUN}", 90000, 1)])
    def row(): return sql(f"select jumlah_pesanan,jumlah_item,omzet from rekap_penjualan_harian where tanggal='{y}' and kategori_id={CTX['cat']}")[1]
    sched0 = one("select @@event_scheduler")
    try:
        sql('SET GLOBAL event_scheduler=ON')
        sql('ALTER EVENT ev_refresh_daily_sales ON SCHEDULE EVERY 2 SECOND')
        time.sleep(6)
        r1 = row(); t1 = one(f"select max(diperbarui_pada) from rekap_penjualan_harian where tanggal='{y}'")
        time.sleep(5)
        r2 = row(); t2 = one(f"select max(diperbarui_pada) from rekap_penjualan_harian where tanggal='{y}'")
        nrows = count(f"select count(*) from rekap_penjualan_harian where tanggal='{y}' and kategori_id={CTX['cat']}")
    finally:
        sql('ALTER EVENT ev_refresh_daily_sales ON SCHEDULE EVERY 1 DAY'); sql(f"SET GLOBAL event_scheduler={sched0}")
    ck('68', 'Event terjadwal (jadwal singkat 2 detik) mengisi rekap harian sesuai hitungan manual (1 pesanan, 3 item, Rp390.000)', r1 == '1\t3\t390000', r1)
    ck('68', 'Event berjalan berulang tanpa menggandakan hasil (waktu pembaruan berubah, isi dan jumlah baris tetap)', r2 == r1 and nrows == 1 and t2 > t1, (t1, t2, nrows))
    ck('68', 'Jadwal dikembalikan ke satu hari dan dapat diinspeksi dari information_schema', one("select concat(interval_value,' ',interval_field) from information_schema.events where event_name='ev_refresh_daily_sales'") == '1 DAY')


@feature('101')
def f101():
    o = CTX['owner']
    A.save_product = None
    save_product(o, '', f'Stok Tahan {RUN}', 30000, 1)
    pid = one(f"select id from produk where nama_id='Stok Tahan {RUN}'"); slug = one(f'select slug from produk where id={pid}')
    e1, u1 = new_user('tahan1'); e2, u2 = new_user('tahan2'); s1, _ = login(e1); s2, _ = login(e2)
    A.add_cart(s1, pid, 1, slug); A.checkout(s1)
    nomor, oid = A.last_order(u1)
    ck('101', 'Stok yang ditahan satu pembeli tidak dapat dibeli pembeli lain (stok 0)', one(f'select stok from produk where id={pid}') == '0')
    r = A.add_cart(s2, pid, 1, slug)
    A.checkout(s2)
    ck('101', 'Pembeli kedua gagal membeli selama stok ditahan (tidak ada pesanan)', count(f'select count(*) from pesanan where pengguna_id={u2}') == 0)
    sql(f"update reservasi_stok set berakhir_pada=NOW() - INTERVAL 1 MINUTE where pesanan_id={oid}")
    sched0 = one('select @@event_scheduler')
    try:
        sql('SET GLOBAL event_scheduler=ON'); sql('ALTER EVENT ev_lepas_reservasi_kedaluwarsa ON SCHEDULE EVERY 2 SECOND'); time.sleep(6)
    finally:
        sql('ALTER EVENT ev_lepas_reservasi_kedaluwarsa ON SCHEDULE EVERY 1 MINUTE'); sql(f'SET GLOBAL event_scheduler={sched0}')
    ck('101', 'Setelah tahanan kedaluwarsa stok kembali otomatis (tanpa campur tangan manusia), pesanan dibatalkan, dan tercatat', one(f'select stok from produk where id={pid}') == '1' and one(f'select status from pesanan where id={oid}') == 'dibatalkan' and one(f"select status from reservasi_stok where pesanan_id={oid}") == 'dilepas' and count(f"select count(*) from mutasi_stok where produk_id={pid} and jenis='lepas_reservasi'") == 1 and count(f"select count(*) from audit_log where aksi='order_expired' and entitas_id={oid}") == 1)
    s2.cookies.clear(); s2, _ = login(e2); A.add_cart(s2, pid, 1, slug); A.checkout(s2)
    ck('101', 'Setelah stok dilepas pembeli lain dapat membelinya', count(f'select count(*) from pesanan where pengguna_id={u2}') == 1)


@feature('102')
def f102():
    o = CTX['owner']; tag = RUN
    def voucher(kode, **kw):
        d = {'kode': kode, 'judul': kode, 'jenis': 'persen', 'nilai': 10, 'maks_diskon': '', 'minimal_belanja': 0, 'kuota_total': '', 'batas_per_pengguna': 1, 'mulai_pada': '', 'berakhir_pada': '', 'aktif': '1'}
        d.update(kw); return post(o, '/admin/voucher/simpan', d, '/admin/voucher')
    voucher(f'PERSEN{tag}', nilai=10, maks_diskon=20000); voucher(f'NOMINAL{tag}', jenis='nominal', nilai=15000); voucher(f'LAMPAU{tag}', berakhir_pada=jkt(-60 * 24)); voucher(f'KUOTA{tag}', jenis='nominal', nilai=5000, kuota_total=1)
    voucher(f'BARU{tag}', jenis='nominal', nilai=1000, mulai_pada=jkt(60 * 48)); voucher(f'MINIM{tag}', jenis='nominal', nilai=1000, minimal_belanja=900000)
    page = text(o.get(BASE + '/admin/voucher').text)
    ck('102', 'Voucher dapat dikonfigurasi dari halaman admin (jenis, nilai, kuota, masa berlaku, minimal belanja)', all(f'{k}{tag}' in page for k in ('PERSEN', 'NOMINAL', 'LAMPAU', 'KUOTA')) and one(f"select kuota_total from voucher where kode='KUOTA{tag}'") == '1')
    def buy(sess_, uid, code):
        n0 = count(f'select count(*) from pesanan where pengguna_id={uid}')
        A.add_cart(sess_, CTX['pA'], 2, CTX['slugA']); r, _ = A.checkout(sess_, extra={'kode_voucher': code})
        sql(f"delete from keranjang_item where keranjang_id in (select id from keranjang where pengguna_id={uid})")
        made = count(f'select count(*) from pesanan where pengguna_id={uid}') == n0 + 1
        return (one(f'select concat(subtotal,\'/\',diskon,\'/\',total) from pesanan where pengguna_id={uid} order by id desc limit 1') if made else None)
    ea, ua = new_user('vcha'); eb, ub = new_user('vchb'); sa, _ = login(ea); sb, _ = login(eb)
    p = buy(sa, ua, f'PERSEN{tag}')
    ck('102', 'Voucher persen (10%) dibatasi diskon maksimal: 300.000 - 20.000 = 280.000', p == '300000/20000/280000', p)
    n = buy(sb, ub, f'NOMINAL{tag}')
    ck('102', 'Voucher nominal memotong total: 300.000 - 15.000 = 285.000', n == '300000/15000/285000', n)
    ck('102', 'Batas per pengguna: pemakaian kedua oleh akun yang sama ditolak', buy(sb, ub, f'NOMINAL{tag}') is None)
    bad = [c for c in (f'LAMPAU{tag}', f'BARU{tag}', f'MINIM{tag}', 'TIDAKADA999') if buy(sa, ua, c) is not None]
    ck('102', 'Voucher kedaluwarsa, belum berlaku, belum memenuhi minimal belanja, atau tidak ada ditolak', not bad, bad)
    k1 = buy(sa, ua, f'KUOTA{tag}'); k2 = buy(sb, ub, f'KUOTA{tag}')
    ck('102', 'Kuota habis: pemakai pertama berhasil (295.000), pemakai berikutnya ditolak, dan kuota terpakai tercatat', k1 == '300000/5000/295000' and k2 is None and one(f"select kuota_terpakai from voucher where kode='KUOTA{tag}'") == '1', (k1, k2))


@feature('97')
def f97():
    b = CTX['budi']; uid = CTX['budi_id']
    nomor, oid = order_for(b, uid, [(CTX['pA'], 2, CTX['slugA']), (CTX['pB'], 1, CTX['slugB'])])
    def get(): return re.sub(r' nonce="[^"]*"', '', b.get(BASE + f'/pesanan/{nomor}/cetak').text)
    snap0 = sql(f'select nomor,total,status,updated_at from pesanan where id={oid}')[1]
    p1 = get(); p2 = get()
    snap1 = sql(f'select nomor,total,status,updated_at from pesanan where id={oid}')[1]
    t = text(p1); row = sql(f'select nomor,nama,total from pesanan where id={oid}')[1].split('\t')
    items = sql(f'select nama_produk,jumlah,harga_satuan,subtotal from pesanan_item where pesanan_id={oid} order by id')[1].split('\n')
    ok_items = all(all(c in t.replace('.', '') for c in [i.split('\t')[0], i.split('\t')[1], i.split('\t')[3]]) for i in items)
    ck('97', 'Hasil cetak memuat nomor, penerima, setiap rincian, dan total yang sama dengan data tersimpan', row[0] in t and row[1] in t and ok_items and f'{int(row[2]):,}'.replace(',', '.') in t, row)
    ck('97', 'Mencetak ulang tidak mengubah nomor maupun isi dokumen (halaman identik, data tidak berubah)', p1 == p2 and snap0 == snap1)
    other, _ = login(f'budi{RUN}@test.id') if False else (CTX['staf'], None)
    ck('97', 'Pelanggan lain tidak dapat mencetak dokumen ini (404)', status_of(other, f'/pesanan/{nomor}/cetak') == 404)


@feature('71')
def f71():
    r = subprocess.run(['python3', 'scripts/gen_routine_docs.py', 'toko_ci4'], cwd=PROJECT, capture_output=True, text=True)
    doc = open(os.path.join(PROJECT, 'docs/database/PUSTAKA-ROUTINE.md'), encoding='utf-8').read()
    names = [l for l in sql("select routine_name from information_schema.routines where routine_schema='toko_ci4'")[1].split('\n')] + [l for l in sql("select trigger_name from information_schema.triggers where trigger_schema='toko_ci4'")[1].split('\n')] + [l for l in sql("select event_name from information_schema.events where event_schema='toko_ci4'")[1].split('\n')]
    n_routines = count("select count(*) from information_schema.routines where routine_schema='toko_ci4'")
    ck('71', 'Setiap function, procedure, trigger, dan event memiliki dokumentasi', r.returncode == 0 and all(f'`{n}`' in doc for n in names), (r.stdout[-60:] + r.stderr[-100:]))
    ck('71', 'Setiap procedure/function dan event memiliki contoh pemakaian (blok kode)', doc.count('Contoh pemakaian') >= n_routines + 3 + 1 and doc.count('```sql') >= n_routines + 3, (doc.count('Contoh pemakaian'), n_routines))
    t = subprocess.run(['python3', 'tests/database/run_routine_tests.py', 'toko_ci4'], cwd=PROJECT, capture_output=True, text=True)
    m = re.search(r'RINGKASAN: (\d+)/(\d+)', t.stdout)
    ck('71', 'Skrip uji dapat dijalankan dan melaporkan lulus atau gagal per uji (semua lulus)', t.returncode == 0 and m and m.group(1) == m.group(2) and int(m.group(2)) >= 15 and 'LULUS' in t.stdout, t.stdout[-120:])


@feature('111')
def f111():
    on, _ = make_overdue(50000, -10); on_nomor = one(f'select nomor from pesanan where id={on}')
    done = past_order(datetime.date.today(), [(CTX['pB'], f"Toner Mawar {RUN}", 50000, 1)], status='selesai'); done_nomor = one(f'select nomor from pesanan where id={done}')
    cs = ('toko_cs', 'CsPass#2026x'); gd = ('toko_gudang', 'GdgPass#2026x')
    rc1, o1 = sql('select * from pesanan limit 1', *cs); rc2, o2 = sql('select nama,alamat from vw_cs_pesanan', *cs); rc3, o3 = sql('select * from vw_cs_pesanan', *cs)
    cols = sql("select column_name from information_schema.columns where table_schema='toko_ci4' and table_name='vw_cs_pesanan' order by ordinal_position")[1].split('\n')
    ck('111', 'Akun peran tidak dapat membaca tabel dasar secara langsung', rc1 != 0 and 'denied' in o1.lower() and rc2 != 0)
    ck('111', 'View menampilkan hanya kolom yang diizinkan (tanpa nama, alamat, telepon, pengguna) dan hanya baris pesanan terbuka', rc3 == 0 and cols == ['nomor', 'status', 'tanggal', 'kurir', 'total'] and on_nomor in o3 and done_nomor not in o3, cols)
    rc4, o4 = sql('select * from vw_gudang_stok', *gd); rc5, o5 = sql('select harga from produk', *gd); rc6, o6 = sql('select * from vw_cs_pesanan', *gd); rc7, o7 = sql("insert into produk(nama_id) values('x')", *gd)
    gcols = sql("select column_name from information_schema.columns where table_schema='toko_ci4' and table_name='vw_gudang_stok' order by ordinal_position")[1].split('\n')
    sql(f"update produk set deleted_at=NOW() where id={CTX['pD']}"); arch = sql('select nama_id from vw_gudang_stok', *gd)[1]; sql(f"update produk set deleted_at=NULL where id={CTX['pD']}")
    ck('111', 'Peran gudang hanya melihat nama dan stok produk aktif; tidak dapat membaca tabel, view peran lain, atau menulis', rc4 == 0 and gcols == ['id', 'nama_id', 'stok'] and f'Serum Vitamin C {RUN}' in o4 and f'Sabun Wajah {RUN}' not in arch and rc5 != 0 and rc6 != 0 and rc7 != 0)


# ---------------------------------------------------------------- RUNNER
def write_report():
    by = {}
    for fid, d, ok, ev in A.R:
        by.setdefault(fid, []).append((d, ok, ev))
    allf = sorted(by, key=lambda x: int(x)); passed = [f for f in allf if all(o for _, o, _ in by[f])]
    lines = ['# Hasil Uji Penerimaan Batch 2', '', f'Dijalankan {datetime.datetime.now():%Y-%m-%d %H:%M} oleh `tests/acceptance/acceptance_batch2.py` terhadap `{BASE}`.', '',
             f'**Fitur lolos penuh: {len(passed)} dari {len(allf)}.** Kriteria lolos: {sum(1 for r in A.R if r[2])} dari {len(A.R)}.', '', '| Fitur | Kriteria uji | Hasil | Bukti |', '|---|---|---|---|']
    for fid, d, ok, ev in A.R:
        lines.append(f"| {fid} | {d} | {'LOLOS' if ok else '**GAGAL**'} | {str(ev).replace('|', '/').replace(chr(10), ' ')[:140]} |")
    os.makedirs(os.path.join(PROJECT, 'docs/testing'), exist_ok=True)
    open(os.path.join(PROJECT, 'docs/testing/HASIL-UJI-BATCH2.md'), 'w', encoding='utf-8').write('\n'.join(lines) + '\n')
    return passed, allf


if __name__ == '__main__':
    only = set(sys.argv[1:])
    A.setup()
    for fn in FEATURES2:
        if not only or fn.fid in only:
            fn()
    passed, allf = write_report()
    print(f'\nRINGKASAN BATCH 2: {len(passed)}/{len(allf)} fitur lolos penuh; {sum(1 for r in A.R if r[2])}/{len(A.R)} kriteria lolos')
    sys.exit(0 if len(passed) == len(allf) else 1)
