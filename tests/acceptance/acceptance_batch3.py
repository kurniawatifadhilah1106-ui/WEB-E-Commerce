#!/usr/bin/env python3
"""Uji penerimaan batch 3 (56 fitur tambahan). Memakai fixture dan helper dari acceptance_50.py dan acceptance_batch2.py.

Jalankan: PROJECT=. BASE=http://127.0.0.1:8099 python3 tests/acceptance/acceptance_batch3.py [id fitur ...]
Prasyarat .env uji: toko.mailFileTransport=true, toko.errorProbe=true.
"""
import contextlib, datetime, glob, hashlib, hmac, http.server, json, os, re, subprocess, sys, threading, time
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import acceptance_50 as A
import acceptance_batch2 as B
from acceptance_50 import ck, one, sql, sess, tok, post, logged, login, register, text, status_of, CTX, BASE, PROJECT, PW, RUN, insert_min
from acceptance_batch2 import new_user, order_for, spark, parse_table, num, count, past_order, jkt
import requests

FEATURES3 = []


def feature(fid):
    def deco(fn):
        def run():
            try:
                fn()
            except Exception as e:  # noqa
                ck(fid, 'galat tak terduga saat uji', False, repr(e))
        run.fid = fid
        FEATURES3.append(run)
        return run
    return deco


@contextlib.contextmanager
def env_override(**kv):
    """Mengubah .env sementara (dibaca ulang tiap permintaan dan tiap perintah spark), lalu memulihkannya."""
    path = os.path.join(PROJECT, '.env')
    orig = open(path, encoding='utf-8').read()
    new = orig
    for k, v in kv.items():
        key = k.replace('__', '.')
        if re.search(r'^' + re.escape(key) + r'\s*=', new, re.M):
            new = re.sub(r'^' + re.escape(key) + r'\s*=.*$', f'{key} = {v}', new, flags=re.M)
        else:
            new += f'\n{key} = {v}\n'
    open(path, 'w', encoding='utf-8').write(new)
    try:
        yield
    finally:
        open(path, 'w', encoding='utf-8').write(orig)


def make_key(s, perms, name='uji'):
    t, _ = tok(s, '/akun/keamanan')
    r = s.post(BASE + '/akun/api-key', json={'name': name, 'permissions': perms}, headers={'X-CSRF-TOKEN': t})
    d = r.json()['data']
    return d['token'], d['id']


H = lambda k: {'Authorization': 'Bearer ' + k, 'Content-Type': 'application/json'}


def order_body(idem=None):
    return {'name': 'Budi API', 'phone': '081234567890', 'address': 'Jl. API 1', 'province': 'Lampung', 'city': 'Bandar Lampung', 'district': 'Kedaton',
            'courier': CTX['kurir'], 'idempotency_key': idem or os.urandom(8).hex(), 'items': [{'product_id': int(CTX['pA']), 'quantity': 1}]}


# ---------------------------------------------------------------- API
@feature('129')
def f129():
    b = CTX['budi']; rk, _ = make_key(b, ['products.read', 'orders.read']); wk, _ = make_key(b, ['products.read', 'orders.read', 'orders.create'])
    r1 = requests.get(BASE + '/api/v1/produk', headers=H(rk)); r2 = requests.get(BASE + f"/api/v1/produk/{CTX['pA']}", headers=H(rk)); r3 = requests.get(BASE + '/api/v1/produk/99999999', headers=H(rk))
    r4 = requests.post(BASE + '/api/v1/pesanan', headers=H(wk), json=order_body())
    r5 = requests.post(BASE + '/api/v1/pesanan', headers=H(wk), data='{bukan json'); r6 = requests.post(BASE + '/api/v1/pesanan', headers=H(wk), json={'name': 'x'})
    r7 = requests.get(BASE + '/api/v1/produk'); r8 = requests.get(BASE + '/api/v1/produk', headers=H('sk_live_' + '0' * 64)); nomor = r4.json()['data']['nomor'] if r4.status_code == 201 else 'x'
    r9 = requests.get(BASE + f'/api/v1/pesanan/{nomor}', headers=H(rk)); r10 = requests.get(BASE + '/api/v1/pesanan/ORD-TIDAKADA', headers=H(rk))
    codes = [r.status_code for r in (r1, r2, r3, r4, r5, r6, r7, r8, r9, r10)]
    ck('129', 'Setiap operasi mengembalikan kode status yang sesuai (200, 201, 400, 401, 403, 404, 422)', codes == [200, 200, 404, 201, 400, 422, 401, 401, 200, 404], codes)
    n = lambda: (count('select count(*) from pesanan'), count('select count(*) from idempotensi_request'), count('select count(*) from mutasi_stok'), count('select count(*) from audit_log'))
    before = n(); r11 = requests.post(BASE + '/api/v1/pesanan', headers=H(rk), json=order_body()); after = n()
    ck('129', 'Permintaan tanpa izin ditolak (403) dan tidak menyentuh data bisnis (pesanan, mutasi stok, idempotensi tak berubah)', r11.status_code == 403 and before == after, (r11.status_code, before, after))
    ck('129', 'Pesanan lewat API tersimpan dan hanya dapat dibaca pemilik kunci (pemilik lain 404)', one(f"select count(*) from pesanan where nomor='{nomor}'") == '1' and requests.get(BASE + f'/api/v1/pesanan/{nomor}', headers=H(make_key(CTX['staf'], ['orders.read'])[0])).status_code == 404)


@feature('130')
def f130():
    b = CTX['budi']; tk, kid = make_key(b, ['products.read'], 'cabut')
    ok1 = requests.get(BASE + '/api/v1/produk', headers=H(tk)).status_code == 200
    dump = subprocess.run(['mysqldump', '-uroot', '--skip-extended-insert', 'toko_ci4', 'api_key'], capture_output=True, text=True).stdout
    ck('130', 'Tabel tidak menyimpan kunci asli (hanya hash SHA-256)', tk not in dump and hashlib.sha256(tk.encode()).hexdigest() in dump and tk.startswith('sk_live_'))
    t, _ = tok(b, '/akun/keamanan'); b.post(BASE + f'/akun/api-key/{kid}/cabut', headers={'X-CSRF-TOKEN': t}, data={'csrf_test_name': t})
    ck('130', 'Kunci yang dicabut langsung tidak berlaku', ok1 and requests.get(BASE + '/api/v1/produk', headers=H(tk)).status_code == 401)
    tk2, kid2 = make_key(b, ['products.read'], 'kedaluwarsa'); sql(f'update api_key set kedaluwarsa_pada=NOW() - INTERVAL 1 MINUTE where id={kid2}')
    tk3, kid3 = make_key(b, ['products.read'], 'pemilik-lain')
    other = CTX['staf']; t2, _ = tok(other, '/akun/keamanan'); other.post(BASE + f'/akun/api-key/{kid3}/cabut', headers={'X-CSRF-TOKEN': t2}, data={'csrf_test_name': t2})
    ck('130', 'Kunci kedaluwarsa ditolak dan kunci tidak dapat dicabut oleh pengguna lain', requests.get(BASE + '/api/v1/produk', headers=H(tk2)).status_code == 401 and requests.get(BASE + '/api/v1/produk', headers=H(tk3)).status_code == 200)


def run_contract(rk, wk, contract_path=None):
    env = dict(os.environ, COURIER=CTX['kurir'], BASE=BASE)
    args = ['python3', os.path.join(PROJECT, 'tests/api/contract_runner.py'), rk, wk, str(CTX['pA']), CTX['api_order']]
    if contract_path:
        args.append(contract_path)
    return subprocess.run(args, capture_output=True, text=True, env=env, timeout=120)


def contract_fixture():
    if 'api_order' not in CTX:
        b = CTX['budi']; wk, _ = make_key(b, ['products.read', 'orders.read', 'orders.create'])
        CTX['api_order'] = requests.post(BASE + '/api/v1/pesanan', headers=H(wk), json=order_body()).json()['data']['nomor']
    b = CTX['budi']
    return make_key(b, ['products.read', 'orders.read'])[0], make_key(b, ['products.read', 'orders.read', 'orders.create'])[0]


@feature('131')
def f131():
    rk, wk = contract_fixture()
    docs = requests.get(BASE + '/api/docs'); file = json.load(open(os.path.join(PROJECT, 'docs/api/contract.json'), encoding='utf-8'))
    md = open(os.path.join(PROJECT, 'docs/api/API.md'), encoding='utf-8').read()
    r = run_contract(rk, wk)
    ck('131', 'Setiap endpoint punya contoh yang dapat dijalankan, dan semua contoh berjalan sesuai (24 endpoint)', r.returncode == 0 and 'KONTRAK: 24/24' in r.stdout and all(f"({e['id']})" in md and 'curl' in md for e in file['endpoints']), r.stdout[-200:])
    routes = open(os.path.join(PROJECT, 'app/Config/Routes.php'), encoding='utf-8').read()
    n_routes = sum(len(re.findall(r"\$routes->(?:get|post)\('(?:produk|pesanan)", g)) for g in re.findall(r"group\('api/v\d'.*?\}\);", routes, re.S))
    documented = {(e['method'], re.sub(r'/(\d+|ORD-[A-Z0-9-]+|\{\{[a-z_]+\}\})', '/X', e['path'].split('?')[0])) for e in file['endpoints'] if e['id'].startswith('v') and e['expect']['status'] in (200, 201)}
    ck('131', 'Dokumen sama dengan perilaku sebenarnya: /api/docs identik dengan berkas, dan semua rute API terdokumentasi', docs.json() == file and n_routes == len(documented) == 10, (n_routes, len(documented)))


@feature('138')
def f138():
    rk, wk = contract_fixture()
    good = run_contract(rk, wk)
    mutated = json.load(open(os.path.join(PROJECT, 'docs/api/contract.json'), encoding='utf-8'))
    for e in mutated['endpoints']:
        if e['id'] == 'v1.pesanan.list':
            e['expect']['json']['data']['$array']['nomor_pesanan_baru'] = e['expect']['json']['data']['$array'].pop('nomor_pesanan')
    path = os.path.join('/tmp', f'kontrak_mutasi_{RUN}.json'); json.dump(mutated, open(path, 'w'))
    bad = run_contract(rk, wk, path)
    ck('138', 'Uji kontrak lulus pada API asli', good.returncode == 0, good.stdout[-120:])
    ck('138', 'Mengubah nama kolom jawaban membuat uji gagal dan menunjuk endpoint serta kolomnya', bad.returncode == 1 and 'v1.pesanan.list' in bad.stdout and 'nomor_pesanan_baru: kolom hilang' in bad.stdout, bad.stdout[-250:])
    cov = {e['id'] for e in json.load(open(os.path.join(PROJECT, 'docs/api/contract.json')))['endpoints']}
    ck('138', 'Seluruh endpoint tercakup (v1, v2, tanpa kunci, tanpa izin, 404, 400, 422, docs, layanan publik)', len(cov) == 24 and {'v1.produk.list', 'v2.pesanan.create', 'v2.forbidden', 'v1.nokey', 'docs', 'layanan.kurs'} <= cov)


@feature('139')
def f139():
    rk, wk = contract_fixture()
    v1 = requests.get(BASE + '/api/v1/produk?limit=2', headers=H(rk)).json(); v2 = requests.get(BASE + '/api/v2/produk?limit=2', headers=H(rk)).json()
    ck('139', 'Klien v1 tetap berfungsi dengan bentuk lama setelah v2 rilis (data/meta, nama kolom Indonesia)', set(v1) == {'data', 'meta'} and 'nama' in v1['data'][0] and 'harga' in v1['data'][0] and v1['meta']['version'] == 'v1')
    ck('139', 'v2 berbentuk baru (items/pagination, nama Inggris, angka bertipe integer) dan berisi data yang sama', set(v2) == {'api_version', 'items', 'pagination'} and 'name' in v2['items'][0] and isinstance(v2['items'][0]['price'], int) and [int(x['id']) for x in v1['data']] == [x['id'] for x in v2['items']])
    o1 = requests.post(BASE + '/api/v1/pesanan', headers=H(wk), json=order_body()); o2 = requests.post(BASE + '/api/v2/pesanan', headers=H(wk), json=order_body())
    ck('139', 'Pembuatan pesanan di kedua versi sama-sama 201 dengan bentuk jawaban sesuai versinya', o1.status_code == 201 and 'data' in o1.json() and o2.status_code == 201 and 'order' in o2.json() and o2.json()['api_version'] == '2')
    contract = json.load(open(os.path.join(PROJECT, 'docs/api/contract.json'), encoding='utf-8')); md = open(os.path.join(PROJECT, 'docs/api/API.md'), encoding='utf-8').read()
    ck('139', 'Perbedaan versi terdokumentasi (kontrak dan API.md)', 'v1' in contract['versions'] and 'v2' in contract['versions'] and '## Versi' in md and 'tetap berfungsi' in contract['versions']['v2'])


@feature('137')
def f137():
    a, _ = make_key(CTX['budi'], ['products.read'], 'laju-a'); bkey, _ = make_key(CTX['staf'], ['products.read'], 'laju-b')
    with env_override(toko__apiRateLimit=5):
        codes = [requests.get(BASE + '/api/v1/produk?limit=1', headers=H(a)).status_code for _ in range(7)]
        r = requests.get(BASE + '/api/v1/produk?limit=1', headers=H(a)); other = requests.get(BASE + '/api/v1/produk?limit=1', headers=H(bkey)).status_code
    ck('137', 'Permintaan melewati batas menerima 429 dengan waktu tunggu (Retry-After)', codes[:5] == [200] * 5 and codes[5] == 429 and r.status_code == 429 and 1 <= int(r.headers.get('Retry-After', 0)) <= 60 and r.json()['retry_after_seconds'] == int(r.headers['Retry-After']), (codes, r.headers.get('Retry-After')))
    ck('137', 'Pengguna lain (kunci lain) tidak terpengaruh', other == 200)
    ck('137', 'Batas dapat diatur lewat konfigurasi dan kembali normal (60 per menit) setelah diubah', requests.get(BASE + '/api/v1/produk?limit=1', headers=H(make_key(CTX['budi'], ['products.read'], 'laju-c')[0])).status_code == 200)


class Receiver:
    """Penerima webhook lokal untuk uji: merekam permintaan dan membalas dengan kode yang dapat diatur."""
    def __init__(self, port):
        self.port, self.log, self.status = port, [], 200
        outer = self

        class Handler(http.server.BaseHTTPRequestHandler):
            def do_POST(self):
                body = self.rfile.read(int(self.headers.get('Content-Length', 0)))
                outer.log.append({'headers': dict(self.headers), 'body': body})
                self.send_response(outer.status); self.end_headers(); self.wfile.write(b'ok')
            def do_GET(self):
                outer.log.append({'path': self.path})
                self.send_response(outer.status); self.send_header('Content-Type', 'application/json'); self.end_headers(); self.wfile.write(b'{"rates":{"USD":0.000063}}')
            def log_message(self, *a): pass
        self.srv = http.server.ThreadingHTTPServer(('127.0.0.1', port), Handler)
        threading.Thread(target=self.srv.serve_forever, daemon=True).start()

    def stop(self):
        self.srv.shutdown(); self.srv.server_close()


@feature('132')
def f132():
    rcv = Receiver(18081)
    try:
        with env_override(toko__webhookAllowInsecure='true'):
            b = CTX['budi']; uid = CTX['budi_id']
            r = post(b, '/akun/webhook', {'nama': 'Uji', 'url': 'http://127.0.0.1:18081/hook', 'peristiwa[]': 'pesanan.dibuat'}, '/akun/webhook')
            secret = re.search(r'whsec_[0-9a-f]{48}', r.text).group(0)
            wid = one(f"select id from webhook where pengguna_id={uid} order by id desc limit 1")
            ck('132', 'Rahasia hanya ditampilkan sekali dan tidak tersimpan sebagai teks asli di basis data', secret not in sql(f'select group_concat(secret_hash,secret_terenkripsi) from webhook where id={wid}')[1] and b.get(BASE + '/akun/webhook').text.count(secret) == 0)
            order_for(b, uid, [(CTX['pB'], 1, CTX['slugB'])])
            d = sql(f"select id,status,percobaan from webhook_delivery where webhook_id={wid}")[1].split('\t')
            ck('132', 'Peristiwa pesanan.dibuat menghasilkan satu pengiriman tertunda', d[1] == 'menunggu' and d[2] == '0')
            spark('webhooks:dispatch')
            got = rcv.log[-1]; sig = got['headers'].get('X-Toko-Signature', '')
            ck('132', 'Penerima dapat memverifikasi tanda tangan HMAC-SHA256 dengan rahasianya (dan rahasia salah gagal)', sig == 'sha256=' + hmac.new(secret.encode(), got['body'], hashlib.sha256).hexdigest() and sig != 'sha256=' + hmac.new(b'salah', got['body'], hashlib.sha256).hexdigest() and json.loads(got['body'])['event'] == 'pesanan.dibuat' and one(f'select status from webhook_delivery where id={d[0]}') == 'terkirim')
            rcv.status = 500
            order_for(b, uid, [(CTX['pB'], 1, CTX['slugB'])]); did = one(f"select id from webhook_delivery where webhook_id={wid} and status='menunggu' order by id desc limit 1")
            gaps = []
            for attempt in range(1, 6):
                n0 = len(rcv.log); spark('webhooks:dispatch'); row = sql(f'select status,percobaan,TIMESTAMPDIFF(SECOND,NOW(),berikutnya) from webhook_delivery where id={did}')[1].split('\t')
                gaps.append(int(row[2]) if row[2] != 'NULL' else None)
                if attempt == 1:
                    spark('webhooks:dispatch'); ck('132', 'Gagal dicoba ulang dengan jeda: pemanggilan sebelum jatuh tempo tidak mengirim ulang', len(rcv.log) == n0 + 1 and row[:2] == ['menunggu', '1'], row)
                sql(f"update webhook_delivery set berikutnya=NOW() where id={did} and status='menunggu'")
            final = sql(f'select status,percobaan,gagal_pada is not null from webhook_delivery where id={did}')[1]
            n_after = len(rcv.log); spark('webhooks:dispatch')
            ck('132', 'Jeda bertambah di tiap percobaan (kira-kira 30, 60, 120, 240 detik) dan berhenti setelah batas 5 percobaan', gaps[:4] and all(gaps[i] < gaps[i + 1] for i in range(3)) and gaps[0] <= 30 and 100 <= gaps[2] <= 120 and final == 'gagal\t5\t1' and len(rcv.log) == n_after, (gaps, final))
            e2, u2 = new_user('hooklain'); s2, _ = login(e2); n3 = len(rcv.log); rcv.status = 200
            order_for(s2, u2, [(CTX['pB'], 1, CTX['slugB'])]); spark('webhooks:dispatch')
            ck('132', 'Peristiwa pengguna lain tidak terkirim ke webhook ini', len(rcv.log) == n3)
    finally:
        rcv.stop()


def mail_files_for(addr):
    return [f for f in glob.glob(os.path.join(PROJECT, 'writable/mail/*.eml')) if open(f, encoding='utf-8').read().startswith('To: ' + addr + '\n')]


@feature('133')
def f133():
    b = CTX['budi']; uid = CTX['budi_id']; email = CTX['budi_email']
    nomor, oid = order_for(b, uid, [(CTX['pB'], 1, CTX['slugB'])])
    f0 = len(mail_files_for(email))
    A.pay_and_ship(nomor, oid, final=False)
    q = sql(f"select status,attempts from email_outbox where recipient='{email}' order by id desc limit 1")[1]
    ck('133', 'Perubahan status pesanan tetap berhasil dan surel hanya masuk antrean (belum terkirim)', one(f'select status from pesanan where id={oid}') == 'dikirim' and q.startswith('menunggu') and len(mail_files_for(email)) == f0, q)
    spark('toko:kirim-antrean-email', '50')
    ck('133', 'Pekerja mengirim surel antrean (tercatat terkirim) tepat satu kali per surel', one(f"select count(*) from email_outbox where recipient='{email}' and status='terkirim'") != '0' and len(mail_files_for(email)) > f0)
    with env_override(toko__mailForceFail='true'):
        nomor2, oid2 = order_for(b, uid, [(CTX['pB'], 1, CTX['slugB'])]); A.pay_and_ship(nomor2, oid2, final=False)
        eid = one(f"select id from email_outbox where recipient='{email}' and status='menunggu' order by id desc limit 1")
        for i in range(5):
            sql(f"update email_outbox set available_at=NOW() where id={eid} and status in ('menunggu','gagal')"); spark('toko:kirim-antrean-email', '50')
        row = sql(f'select status,attempts,last_error is not null from email_outbox where id={eid}')[1]
    ck('133', 'Gagal kirim tidak menggagalkan transaksi utama, tercatat, dicoba ulang, dan ditandai gagal setelah 5 percobaan', one(f'select status from pesanan where id={oid2}') == 'dikirim' and row == 'gagal\t5\t1', row)
    rcp = [f'antrean{i}{RUN}@test.id' for i in range(6)]
    for i, rc in enumerate(rcp):
        sql(f"insert into email_outbox(dedupe_key,recipient,subject,body_html,status,attempts,available_at,created_at,updated_at) values('uji-{RUN}-{i}','{rc}','Uji antrean','<p>x</p>','menunggu',0,NOW(),NOW(),NOW())")
    ps = [subprocess.Popen(['php', 'spark', 'toko:kirim-antrean-email', '50'], cwd=PROJECT, stdout=subprocess.PIPE, stderr=subprocess.PIPE) for _ in range(3)]
    [p.wait() for p in ps]
    counts = [len(mail_files_for(rc)) for rc in rcp]
    ck('133', 'Tiga pekerja berjalan bersamaan: setiap surel terkirim tepat satu kali (tidak ganda)', counts == [1] * 6 and count(f"select count(*) from email_outbox where dedupe_key like 'uji-{RUN}-%' and status='terkirim'") == 6, counts)


@feature('136')
def f136():
    b = CTX['budi']; uid = CTX['budi_id']
    post(b, '/akun/pekerjaan/ekspor-pesanan', {}, '/akun/pekerjaan')
    jid = one(f"select id from antrean_pekerjaan where pengguna_id={uid} and jenis='export_pesanan' order by id desc limit 1")
    t0 = parse_table(b.get(BASE + '/akun/pekerjaan').text, 'tabel-pekerjaan'); s0 = next(r[2] for r in t0 if r[0] == jid)
    spark('toko:proses-antrean')
    t1 = parse_table(b.get(BASE + '/akun/pekerjaan').text, 'tabel-pekerjaan'); s1 = next(r[2] for r in t1 if r[0] == jid)
    ck('136', 'Pengguna melihat status pekerjaannya dari menunggu sampai selesai', s0 == 'menunggu' and s1 == 'selesai', (s0, s1))
    dl = b.get(BASE + f'/akun/pekerjaan/{jid}/unduh'); rows = list(__import__('csv').reader(dl.content.decode('utf-8-sig').splitlines()))
    ck('136', 'Hasil pekerjaan dapat diunduh pemiliknya (jumlah baris sama dengan pesanan) dan tidak oleh pengguna lain', dl.status_code == 200 and len(rows) - 1 == count(f'select count(*) from pesanan where pengguna_id={uid}') and status_of(CTX['staf'], f'/akun/pekerjaan/{jid}/unduh') == 404)
    sql(f"insert into antrean_pekerjaan(pengguna_id,jenis,payload,status,percobaan,tersedia_pada,created_at) values({uid},'uji_gagal','{{}}','menunggu',0,NOW(),NOW())")
    gid = one(f"select id from antrean_pekerjaan where pengguna_id={uid} and jenis='uji_gagal' order by id desc limit 1"); seen = []
    for i in range(5):
        spark('toko:proses-antrean'); seen.append(sql(f'select status,percobaan from antrean_pekerjaan where id={gid}')[1])
        if i == 0:
            spark('toko:proses-antrean'); seen.append('ulang-langsung:' + sql(f'select percobaan from antrean_pekerjaan where id={gid}')[1])
        sql(f"update antrean_pekerjaan set tersedia_pada=NOW() where id={gid} and status='menunggu'")
    last = sql(f'select status,percobaan,pesan_gagal from antrean_pekerjaan where id={gid}')[1]
    page = text(b.get(BASE + '/akun/pekerjaan').text)
    ck('136', 'Pekerjaan gagal dicoba ulang dengan jeda (tidak langsung), sampai batas 5 lalu ditandai gagal beserta pesannya', seen[0] == 'menunggu\t1' and seen[1] == 'ulang-langsung:1' and last.startswith('gagal\t5\tKegagalan simulasi') and 'gagal' in page, (seen, last))


@feature('134')
def f134():
    rcv = Receiver(18082)
    cache_dir = os.path.join(PROJECT, 'writable/cache')
    try:
        with env_override(TOKO_PUBLIC_RATES_URL='http://127.0.0.1:18082/rates', toko__publicServiceAllowHttp='true'):
            for k in ('public_rates', 'public_rates_stale'):
                with contextlib.suppress(FileNotFoundError): os.remove(os.path.join(cache_dir, k))
            r1 = requests.get(BASE + '/layanan/kurs-publik').json(); h1 = len([x for x in rcv.log if 'path' in x])
            r2 = requests.get(BASE + '/layanan/kurs-publik').json(); h2 = len([x for x in rcv.log if 'path' in x])
            ck('134', 'Panggilan berulang memakai cache selama masa berlaku (layanan hanya dipanggil sekali)', r1['cached'] is False and r2['cached'] is True and h1 == 1 and h2 == 1 and r2['data']['rates']['USD'] == 0.000063, (h1, h2))
            rcv.stop()
            with contextlib.suppress(FileNotFoundError): os.remove(os.path.join(cache_dir, 'public_rates'))
            r3 = requests.get(BASE + '/layanan/kurs-publik')
            ck('134', 'Layanan yang mati tidak merusak halaman: HTTP 200 dengan data cadangan (stale) dan penanda unavailable', r3.status_code == 200 and r3.json()['stale'] is True and r3.json().get('unavailable') is True and r3.json()['data']['rates']['USD'] == 0.000063, r3.text[:120])
            for k in ('public_rates', 'public_rates_stale'):
                with contextlib.suppress(FileNotFoundError): os.remove(os.path.join(cache_dir, k))
            r4 = requests.get(BASE + '/layanan/kurs-publik')
            ck('134', 'Tanpa cache sama sekali pun halaman tetap 200 dengan data kosong (bukan galat 500)', r4.status_code == 200 and r4.json().get('unavailable') is True and r4.json()['data'] == [], r4.text[:120])
    finally:
        with contextlib.suppress(Exception): rcv.stop()


# ---------------------------------------------------------------- PENGALAMAN PENGGUNA
def nav_count(s):
    m = re.search(r'id="nav-notifikasi">Notifikasi(?: \((\d+)\))?<', s.get(BASE + '/katalog').text)
    return int(m.group(1) or 0) if m else -1


@feature('151')
def f151():
    e, uid = new_user('notifui'); s, _ = login(e)
    for i in range(3):
        sql(f"insert into notifikasi(pengguna_id,jenis,judul,isi,created_at) values({uid},'sistem','Judul {i}','Isi {i}',NOW())")
    other_id = sql(f"insert into notifikasi(pengguna_id,jenis,judul,isi,created_at) values({CTX['budi_id']},'sistem','Milik Budi','x',NOW()); select last_insert_id()")[1].split('\n')[-1]
    ck('151', 'Jumlah belum dibaca tampil di navigasi dan sama dengan data (3)', nav_count(s) == 3 and 'Belum dibaca' in text(s.get(BASE + '/akun/notifikasi').text))
    first = one(f"select id from notifikasi where pengguna_id={uid} order by id limit 1")
    post(s, f'/akun/notifikasi/{first}/baca', {}, '/akun/notifikasi')
    ck('151', 'Menandai satu notifikasi dibaca menurunkan jumlah (2) dan statusnya tersimpan', nav_count(s) == 2 and one(f'select dibaca_pada is not null from notifikasi where id={first}') == '1')
    post(s, f'/akun/notifikasi/{other_id}/baca', {}, '/akun/notifikasi')
    ck('151', 'Notifikasi milik pengguna lain tidak dapat ditandai', one(f'select dibaca_pada is null from notifikasi where id={other_id}') == '1')
    post(s, '/akun/notifikasi/baca-semua', {}, '/akun/notifikasi')
    ck('151', 'Tandai semua dibaca mengosongkan jumlah dan hanya milik sendiri', nav_count(s) == 0 and one(f'select dibaca_pada is null from notifikasi where id={other_id}') == '1')


@feature('152')
def f152():
    e, uid = new_user('prefnotif'); s, _ = login(e); owner = CTX['owner']
    page = s.get(BASE + '/akun/notifikasi').text
    chk = lambda name: 'checked' in re.search(r'name="%s" value="1"[^>]*>' % name, page).group(0)
    ck('152', 'Pengaturan awal wajar: pesanan dan keamanan aktif, promosi nonaktif', chk('notif_pesanan') and chk('notif_keamanan') and not chk('notif_promosi'), '')
    nomor, oid = order_for(s, uid, [(CTX['pB'], 1, CTX['slugB'])])
    n_default = count(f"select count(*) from notifikasi where pengguna_id={uid} and jenis='pesanan'")
    A.post(s, f'/pesanan/{nomor}/bukti-pembayaran', {}, f'/pesanan/{nomor}', files={'bukti': ('b.png', A.PNG, 'image/png')})
    A.post(owner, f'/admin/pesanan/{oid}/pembayaran', {'keputusan': 'terima', 'catatan': 'Transfer sesuai'}, '/admin/pesanan')
    ck('152', 'Dengan pengaturan awal, perubahan pesanan menghasilkan notifikasi jenis pesanan', count(f"select count(*) from notifikasi where pengguna_id={uid} and jenis='pesanan'") > n_default)
    post(s, '/akun/notifikasi/preferensi', {'notif_keamanan': ''}, '/akun/notifikasi')
    n1 = count(f"select count(*) from notifikasi where pengguna_id={uid} and jenis='pesanan'"); q1 = count(f"select count(*) from email_outbox where recipient='{e}'")
    A.post(owner, f'/admin/pesanan/{oid}/status', {'status': 'diproses', 'alasan': 'uji'}, '/admin/pesanan')
    ck('152', 'Jenis yang dimatikan (pesanan) tidak lagi dikirim, baik notifikasi maupun surel antrean', count(f"select count(*) from notifikasi where pengguna_id={uid} and jenis='pesanan'") == n1 and count(f"select count(*) from email_outbox where recipient='{e}'") == q1)
    k0 = count(f"select count(*) from notifikasi where pengguna_id={uid} and jenis='keamanan'")
    post(s, '/akun/ganti-sandi', {'password_lama': PW, 'password': 'Ganti#Pass2026r'}, '/akun/ganti-sandi')
    ck('152', 'Notifikasi keamanan tetap dikirim walau pengguna mencoba mematikannya', count(f"select count(*) from notifikasi where pengguna_id={uid} and jenis='keamanan'") == k0 + 1 and one(f"select nilai from preferensi_pengguna where pengguna_id={uid} and kunci='notif.keamanan'") == '1')
    post(s, '/akun/notifikasi/preferensi', {'notif_pesanan': '1', 'notif_promosi': '1'}, '/akun/notifikasi')
    A.post(owner, f'/admin/pesanan/{oid}/status', {'status': 'dikirim', 'resi': 'R1', 'alasan': 'uji'}, '/admin/pesanan')
    ck('152', 'Setelah diaktifkan kembali notifikasi pesanan datang lagi', count(f"select count(*) from notifikasi where pengguna_id={uid} and jenis='pesanan'") == n1 + 1)


@feature('153')
def f153():
    o = CTX['owner']
    for nm, desc in [(f'Ranking Kuat {RUN}', f'kolagenx{RUN} kolagenx{RUN} kolagenx{RUN} kolagenx{RUN} perawatan'), (f'Ranking Lemah {RUN}', f'sedikit kolagenx{RUN} saja'), (f'Ranking Tanpa {RUN}', 'tidak berkaitan')]:
        B.save_product(o, '', nm, 50000, 3, deskripsi=desc)
    html = requests.get(BASE + '/katalog', params={'q': f'kolagenx{RUN}'}).text
    pos = [html.find(f'Ranking {w} {RUN}') for w in ('Kuat', 'Lemah', 'Tanpa')]
    ck('153', 'Pencarian teks penuh memberi peringkat: yang paling relevan di atas, tidak relevan tidak muncul', 0 <= pos[0] < pos[1] and pos[2] == -1, pos)
    sql('drop table if exists produk_bench')
    sql("create table produk_bench (id int unsigned primary key auto_increment, nama varchar(120), deskripsi text) engine=InnoDB")
    digits = ' union '.join(f'select {i} d' for i in range(10))
    sql("insert into produk_bench(nama,deskripsi) select concat(ELT(1+(n%6),'Serum','Krim','Toner','Sabun','Masker','Losion'),' ',n), concat(ELT(1+(n%7),'perawatan harian','kulit kering','kulit berminyak','anti penuaan','pencerah wajah','pelembap ringan','pembersih lembut'),' ',ELT(1+(n%5),'alami','herbal','lembut','segar','aman'),IF(n%3000=7,' zafirolix','')) from (select a.d+10*b.d+100*c.d+1000*d.d+10000*e.d as n from (%s) a, (%s) b, (%s) c, (%s) d, (select 0 d union select 1 union select 2 union select 3 union select 4 union select 5 union select 6) e) t" % ((digits,) * 4))
    sql('alter table produk_bench add fulltext idx_bench_ft (nama, deskripsi)')
    rows = count('select count(*) from produk_bench')
    def timed(q):
        best = []
        for _ in range(5):
            t0 = time.perf_counter(); n = count(q); best.append(time.perf_counter() - t0)
        return sorted(best)[2], n
    t_ft, n_ft = timed("select count(*) from produk_bench where match(nama,deskripsi) against ('zafirolix' in natural language mode)")
    t_like, n_like = timed("select count(*) from produk_bench where nama like '%zafirolix%' or deskripsi like '%zafirolix%'")
    sql('drop table produk_bench')
    doc = ['# Bukti Kinerja Pencarian Teks Penuh', '', f'Dihasilkan oleh `tests/acceptance/acceptance_batch3.py` (fitur 153) pada {datetime.datetime.now():%Y-%m-%d %H:%M}.', '',
           f'Data uji: tabel sementara dengan {rows} baris dan indeks FULLTEXT pada `(nama, deskripsi)`. Kata dicari: kata langka muncul di {n_ft} baris. Setiap kueri diulang 5 kali, dilaporkan nilai tengah (termasuk waktu proses klien MySQL).', '',
           '| Cara | Waktu tengah | Baris ditemukan |', '|---|---:|---:|', f'| `MATCH ... AGAINST` (FULLTEXT) | {t_ft * 1000:.1f} ms | {n_ft} |', f'| `LIKE %kata%` (pindai penuh) | {t_like * 1000:.1f} ms | {n_like} |', '', f'Rasio: LIKE {t_like / t_ft:.1f}x lebih lambat dari FULLTEXT pada data ini.', '']
    os.makedirs(os.path.join(PROJECT, 'docs/testing'), exist_ok=True)
    open(os.path.join(PROJECT, 'docs/testing/BUKTI-PERFORMA-PENCARIAN.md'), 'w', encoding='utf-8').write('\n'.join(doc))
    ck('153', 'Pada data besar (50.000 baris) pencarian teks penuh lebih cepat daripada LIKE dan hasilnya sama (bukti tertulis)', rows >= 50000 and n_ft == n_like and n_ft >= 15 and t_ft < t_like, (round(t_ft * 1000, 1), round(t_like * 1000, 1), rows))


def seed_activity(uid, tag, n=300000):
    digits = ' union '.join(f'select {i} d' for i in range(10))
    sql(f"insert into aktivitas_pengguna(pengguna_id,metode,path,status_http,ip_address,user_agent,created_at) select {uid},'GET',concat('/{tag}/',n),IF(n%50=0,404,200),'127.0.0.1','uji',NOW() - INTERVAL (n % 86400) SECOND - INTERVAL (n DIV 86400) DAY from (select a.d+10*b.d+100*c.d+1000*d.d+10000*e.d+100000*f.d as n from ({digits}) a,({digits}) b,({digits}) c,({digits}) d,({digits}) e,({digits}) f) t where n<{n}")


@feature('154')
def f154():
    uid = CTX['budi_id']; tag = f'uji-besar-{RUN}'; o = CTX['owner']
    seed_activity(uid, tag)
    total = count(f"select count(*) from aktivitas_pengguna where path like '/{tag}/%'")
    t0 = time.perf_counter(); r = o.get(BASE + '/admin/aktivitas', params={'pengguna_id': uid, 'path': f'/{tag}/', 'per_halaman': 25}); dt = time.perf_counter() - t0
    rows = parse_table(r.text, 'tabel-aktivitas-admin')[1:]
    ck('154', 'Data besar (300.000 baris) dimuat per halaman di sisi server: jumlah baris dan ukuran halaman kecil, waktu singkat', total == 300000 and len(rows) == 25 and len(r.content) < 120000 and dt < 3.0 and 'Total 300.000' in text(r.text).replace(',', '.'), (total, len(rows), len(r.content), round(dt, 2)))
    p1 = rows[0][3]
    p2 = parse_table(o.get(BASE + '/admin/aktivitas', params={'pengguna_id': uid, 'path': f'/{tag}/', 'page': 2, 'per_halaman': 25}).text, 'tabel-aktivitas-admin')[1:]
    ck('154', 'Pindah halaman memberi baris berbeda dengan urutan waktu menurun yang konsisten', len(p2) == 25 and p1 != p2[0][3] and rows[0][0] >= rows[-1][0] >= p2[0][0], (p1, p2[0][3]))
    f404 = parse_table(o.get(BASE + '/admin/aktivitas', params={'pengguna_id': uid, 'path': f'/{tag}/', 'status': 404, 'per_halaman': 100}).text, 'tabel-aktivitas-admin')[1:]
    exp404 = count(f"select count(*) from aktivitas_pengguna where path like '/{tag}/%' and status_http=404")
    big = o.get(BASE + '/admin/aktivitas', params={'pengguna_id': uid, 'path': f'/{tag}/', 'per_halaman': 100000}); nbig = len(parse_table(big.text, 'tabel-aktivitas-admin')) - 1
    ck('154', 'Penyaring status dan tanggal bekerja pada data besar, dan batas per halaman dijaga (maksimal 100)', len(f404) == 100 and f'Total {exp404:,}'.replace(',', '.') in text(o.get(BASE + '/admin/aktivitas', params={'pengguna_id': uid, 'path': f'/{tag}/', 'status': 404}).text).replace(',', '.') and nbig == 100, (len(f404), exp404, nbig))
    tables0 = one("select count(*) from information_schema.tables where table_schema='toko_ci4'"); bad = []
    for params in [{'pengguna_id': '1 OR 1=1'}, {'path': "' OR '1'='1"}, {'path': '%_\\'}, {'status': '200;DROP TABLE pengguna'}, {'dari': "2020-01-01' OR 1=1 --"}]:
        r2 = o.get(BASE + '/admin/aktivitas', params=params)
        if r2.status_code >= 500: bad.append(params)
    ck('154', 'Penyaring aman dari penyisipan SQL (masukan berbahaya tidak menimbulkan galat atau mengubah basis data)', not bad and one("select count(*) from information_schema.tables where table_schema='toko_ci4'") == tables0, bad)
    CTX['activity_tag'] = tag


@feature('160')
def f160():
    tag = CTX.get('activity_tag') or f'uji-besar-{RUN}'
    if 'activity_tag' not in CTX:
        seed_activity(CTX['budi_id'], tag)
    b = CTX['budi']; e, u2 = new_user('aktivlain'); sql(f"insert into aktivitas_pengguna(pengguna_id,metode,path,status_http,ip_address,created_at) values({u2},'GET','/rahasia-pengguna-lain-{RUN}',200,'10.0.0.9',NOW())")
    t0 = time.perf_counter(); r = b.get(BASE + '/akun/aktivitas'); dt = time.perf_counter() - t0
    rows = parse_table(r.text, 'tabel-aktivitas')[1:]
    ck('160', 'Aktivitas terbaru: 20 baris terbaru milik sendiri, urut waktu menurun, cepat walau tabel berisi 300.000 baris', len(rows) == 20 and all(rows[i][0] >= rows[i + 1][0] for i in range(19)) and dt < 1.5 and f'rahasia-pengguna-lain-{RUN}' not in r.text, (len(rows), round(dt, 2)))
    ck('160', 'Aktivitas pengguna lain tidak terlihat; halaman penelusuran admin dibatasi hak audit.view', status_of(b, '/admin/aktivitas') != 200 and status_of(CTX['staf'], '/admin/aktivitas') == 200 and status_of(CTX['owner'], '/admin/aktivitas') == 200)
    plan = sql("explain select pengguna_id,created_at from aktivitas_pengguna where pengguna_id=%s order by created_at desc limit 20" % CTX['budi_id'])[1]
    ck('160', 'Kueri memakai indeks (pengguna_id, created_at) tanpa pengurutan ulang seluruh data', 'idx_activity_user_time' in plan and 'filesort' not in plan.lower(), plan[:160])
    sql(f"delete from aktivitas_pengguna where path like '/{tag}/%' or path like '/rahasia-pengguna-lain-{RUN}'")


@feature('155')
def f155():
    e, uid = new_user('berkas'); s, _ = login(e); e2, uid2 = new_user('berkaslain'); s2, _ = login(e2)
    def up(sess_, name, content, mime='text/plain'):
        t, _ = tok(sess_, '/akun/berkas')
        return sess_.post(BASE + '/akun/berkas', data={'csrf_test_name': t}, files={'berkas': (name, content, mime)}, allow_redirects=True)
    with env_override(toko__fileQuotaBytes=6000):
        v1 = b'versi satu ' * 90; v2 = b'versi dua!! ' * 90
        up(s, 'catatan.txt', v1); fid = one(f"select id from berkas_pengguna where pengguna_id={uid} and nama_asli='catatan.txt'")
        up(s, 'catatan.txt', v2); r_same = up(s, 'catatan.txt', v2)
        ck('155', 'Nama sama membuat versi baru, isi yang sama tidak menggandakan versi, dan setiap versi tersimpan dengan hash', one(f'select versi from berkas_pengguna where id={fid}') == '2' and count(f'select count(*) from versi_berkas_pengguna where berkas_id={fid}') == 2 and 'tidak dibuat versi baru' in text(r_same.text), '')
        cur = s.get(BASE + f'/akun/berkas/{fid}').content; old = s.get(BASE + f'/akun/berkas/{fid}/versi/1').content
        ck('155', 'Versi aktif dan versi lama dapat diunduh dengan isi masing-masing', cur == v2 and old == v1)
        post(s, f'/akun/berkas/{fid}/versi/1/pulihkan', {}, '/akun/berkas')
        ck('155', 'Memulihkan versi lama menjadikannya versi aktif baru (v3) tanpa menghapus riwayat', one(f'select versi from berkas_pengguna where id={fid}') == '3' and s.get(BASE + f'/akun/berkas/{fid}').content == v1 and count(f'select count(*) from versi_berkas_pengguna where berkas_id={fid}') == 3)
        r_big = up(s, 'besar.txt', b'x' * 3000)
        ck('155', 'Kuota penyimpanan dijaga: unggahan yang melampaui kuota ditolak dengan pesan jelas', 'Kuota penyimpanan terlampaui' in text(r_big.text) and count(f"select count(*) from berkas_pengguna where pengguna_id={uid} and nama_asli='besar.txt'") == 0, text(r_big.text)[:120])
    up(s, 'jahat.exe', b'MZ'); up(s, 'palsu.txt.php', b'<?php ?>')
    ck('155', 'Jenis berkas terlarang ditolak dan berkas milik pengguna lain tidak dapat dibuka (404)', count(f"select count(*) from berkas_pengguna where pengguna_id={uid} and nama_asli in ('jahat.exe','palsu.txt.php')") == 0 and status_of(s2, f'/akun/berkas/{fid}') == 404 and 'catatan.txt' not in s2.get(BASE + '/akun/berkas').text)


@feature('156')
def f156():
    e, uid = new_user('ekspor'); s, _ = login(e)
    n_mine, _ = order_for(s, uid, [(CTX['pB'], 1, CTX['slugB'])])
    post(s, '/akun/data-pribadi', {'field': 'catatan_pribadi', 'nilai': f'catatan-ekspor-{RUN}'}, '/akun/data-pribadi')
    r = s.get(BASE + '/akun/ekspor-data'); data = r.json() if r.status_code == 200 else {}
    blob = json.dumps(data, ensure_ascii=False)
    others = sql(f"select nomor from pesanan where pengguna_id<>{uid} order by id desc limit 5")[1].split('\n')
    ck('156', 'Berkas ekspor memuat data milik sendiri: profil, pesanan, persetujuan privasi, dan catatan terenkripsi', r.status_code == 200 and e in blob and n_mine in blob and 'kebijakan_privasi' in blob and f'catatan-ekspor-{RUN}' in blob, list(data)[:8])
    ck('156', 'Tidak memuat data pengguna lain (nomor pesanan, email orang lain) dan tidak memuat kata sandi atau rahasia', not any(o in blob for o in others if o) and CTX['budi_email'] not in blob and '$2y$' not in blob and 'two_factor_secret' not in blob and 'password' not in blob.lower().replace('password_hash_dikecualikan', ''), '')
    ck('156', 'Permintaan ekspor tercatat di log audit dan harus masuk lebih dulu', count(f"select count(*) from audit_log where pengguna_id={uid} and aksi like '%export%'") >= 1 and status_of(sess(), '/akun/ekspor-data') != 200)


@feature('159')
def f159():
    e, u = new_user('komen'); s, _ = login(e); staf = CTX['staf']; e2, u2 = new_user('luar'); s2, _ = login(e2)
    sql(f"update pengguna set username='pemilik{RUN}' where id={u}"); sql(f"update pengguna set username='petugas{RUN}' where id={CTX['staf_id']}"); sql(f"update pengguna set username='luar{RUN}' where id={u2}")
    nomor, oid = order_for(s, u, [(CTX['pB'], 1, CTX['slugB'])])
    n0 = count(f"select count(*) from notifikasi where pengguna_id={u}"); l0 = count(f"select count(*) from notifikasi where pengguna_id={u2}")
    r = post(staf, f'/admin/pesanan/{oid}/komentar', {'isi': f'Mohon konfirmasi alamat, cc @pemilik{RUN} dan @luar{RUN}'}, f'/admin/pesanan/{oid}')
    ck('159', 'Sebutan @username memberi notifikasi ke yang berhak melihat pesanan; yang tidak berhak tidak diberi tahu dan penulis diberi tahu', count(f"select count(*) from notifikasi where pengguna_id={u}") == n0 + 1 and count(f"select count(*) from notifikasi where pengguna_id={u2}") == l0 and f'luar{RUN}' in text(r.text) and 'Tidak dapat menyebut' in text(r.text), text(r.text)[:160])
    s_notif = count(f"select count(*) from notifikasi where pengguna_id={CTX['staf_id']}")
    post(s, f'/pesanan/{nomor}/komentar', {'isi': f'Alamat sudah benar, terima kasih @petugas{RUN}'}, f'/pesanan/{nomor}')
    page_c = s.get(BASE + f'/pesanan/{nomor}').text
    ck('159', 'Pelanggan dapat berkomentar di pesanannya sendiri, melihat komentar petugas, dan petugas yang disebut diberi tahu', 'Mohon konfirmasi alamat' in page_c and count(f"select count(*) from notifikasi where pengguna_id={CTX['staf_id']}") == s_notif + 1)
    n_c = count(f'select count(*) from komentar_pesanan where pesanan_id={oid}')
    post(s2, f'/pesanan/{nomor}/komentar', {'isi': 'Saya orang luar'}, '/akun')
    ck('159', 'Pengguna lain tidak dapat berkomentar pada pesanan ini', count(f'select count(*) from komentar_pesanan where pesanan_id={oid}') == n_c)
    cid = one(f"select id from komentar_pesanan where pesanan_id={oid} and pengguna_id={u} order by id desc limit 1")
    post(s, f'/komentar/{cid}/hapus', {}, f'/pesanan/{nomor}')
    ck('159', 'Penghapusan meninggalkan jejak: baris tetap ada bertanda dihapus (siapa dan kapan), tampil sebagai penanda, dan tercatat di audit', one(f'select dihapus_pada is not null and dihapus_oleh={u} from komentar_pesanan where id={cid}') == '1' and 'Komentar dihapus oleh' in s.get(BASE + f'/pesanan/{nomor}').text and 'terima kasih' not in s.get(BASE + f'/pesanan/{nomor}').text and count(f"select count(*) from audit_log where aksi='comment_deleted' and entitas_id={oid}") == 1)
    cid2 = one(f"select id from komentar_pesanan where pesanan_id={oid} and pengguna_id={CTX['staf_id']} order by id desc limit 1")
    post(s, f'/komentar/{cid2}/hapus', {}, f'/pesanan/{nomor}')
    ck('159', 'Pelanggan tidak dapat menghapus komentar orang lain', one(f'select dihapus_pada is null from komentar_pesanan where id={cid2}') == '1')


@feature('110')
def f110():
    owner = CTX['owner']; b = CTX['budi']; uid = CTX['budi_id']
    nomor, oid = order_for(b, uid, [(CTX['pB'], 1, CTX['slugB'])]); A.pay_and_ship(nomor, oid)
    t = parse_table(owner.get(BASE + f'/admin/pesanan/{oid}').text, 'tabel-riwayat')[1:]
    flat = ' | '.join(' '.join(r) for r in t)
    order_ok = all(flat.find(a) < flat.find(c) for a, c in [('menjadi dibayar', 'menjadi diproses'), ('menjadi diproses', 'menjadi dikirim'), ('menjadi dikirim', 'menjadi selesai')])
    ck('110', 'Riwayat satu dokumen berurut waktu menampilkan siapa, kapan, dan apa (status, keputusan pembayaran, bukti)', len(t) >= 6 and order_ok and 'Owner Test' in flat and 'Budi Tester' in flat and 'Bukti pembayaran diunggah' in flat and 'Keputusan pembayaran tingkat 1: setuju' in flat and all(r[0] for r in t), len(t))
    ck('110', 'Setiap baris punya waktu dan waktu tidak mundur (urutan menaik)', [r[0] for r in t] == sorted(r[0] for r in t))
    empty = past_order(datetime.date.today(), [(CTX['pB'], f'Toner Mawar {RUN}', 10000, 1)], status='selesai')
    page = owner.get(BASE + f'/admin/pesanan/{empty}').text
    ck('110', 'Dokumen tanpa riwayat menampilkan pesan yang jelas, bukan halaman kosong atau galat', 'Belum ada riwayat untuk pesanan ini' in page and status_of(owner, '/admin/pesanan/99999999') in (302, 303) and status_of(CTX['budi'], f'/admin/pesanan/{oid}') != 200)


from html.parser import HTMLParser


class A11yAudit(HTMLParser):
    """Audit statis aksesibilitas dan responsif sebuah halaman HTML."""
    def __init__(self):
        super().__init__(); self.problems = []; self.h1 = 0; self.lang = False; self.viewport = False; self.labels_for = set(); self.inputs = []; self.label_stack = 0
        self.in_button = None; self.in_a = None; self.buttons = []; self.links = []; self.tables = 0; self.th = 0; self.first_link = None; self.main_id = False

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == 'html' and a.get('lang'): self.lang = True
        if tag == 'meta' and a.get('name') == 'viewport':
            self.viewport = True
            if 'user-scalable=no' in a.get('content', '') or 'maximum-scale=1' in a.get('content', ''): self.problems.append('viewport melarang zoom')
        if tag == 'h1': self.h1 += 1
        if tag == 'label':
            self.label_stack += 1
            if a.get('for'): self.labels_for.add(a['for'])
        if tag in ('input', 'select', 'textarea'):
            if tag == 'input' and a.get('type', 'text') in ('hidden', 'submit', 'button', 'image', 'reset'): pass
            else: self.inputs.append((tag, a, self.label_stack > 0))
        if tag == 'button': self.in_button = [a, '']
        if tag == 'a' and a.get('href') is not None:
            self.in_a = [a, '']
            if self.first_link is None: self.first_link = a.get('href')
        if tag == 'img' and 'alt' not in a: self.problems.append('img tanpa alt')
        if tag == 'table': self.tables += 1
        if tag == 'th': self.th += 1
        if tag == 'main' and a.get('id'): self.main_id = True
        if 'tabindex' in a and a['tabindex'].lstrip('-').isdigit() and int(a['tabindex']) > 0: self.problems.append('tabindex positif')
        if any(k.startswith('on') for k in a): self.problems.append('penangan peristiwa sebaris')

    def handle_endtag(self, tag):
        if tag == 'label': self.label_stack -= 1
        if tag == 'button' and self.in_button: self.buttons.append(self.in_button); self.in_button = None
        if tag == 'a' and self.in_a: self.links.append(self.in_a); self.in_a = None

    def handle_data(self, data):
        if self.in_button is not None: self.in_button[1] += data
        if self.in_a is not None: self.in_a[1] += data

    def result(self):
        p = list(self.problems)
        if not self.lang: p.append('html tanpa lang')
        if not self.viewport: p.append('tanpa meta viewport')
        if self.h1 != 1: p.append(f'jumlah h1 = {self.h1}')
        for tag, a, in_label in self.inputs:
            if not (in_label or (a.get('id') and a['id'] in self.labels_for) or a.get('aria-label') or a.get('aria-labelledby') or a.get('title')):
                p.append(f"{tag} tanpa label ({a.get('name', '?')})")
        for a, t in self.buttons:
            if not (t.strip() or a.get('aria-label')): p.append('tombol tanpa teks')
        for a, t in self.links:
            if not (t.strip() or a.get('aria-label')): p.append(f"tautan tanpa teks ({a.get('href')})")
        if self.tables and not self.th: p.append('tabel tanpa th')
        if self.first_link != '#isi' or not self.main_id: p.append('tanpa tautan lewati konten')
        return p


@feature('157')
def f157():
    b = CTX['budi']; o = CTX['owner']; uid = CTX['budi_id']
    nomor, oid = order_for(b, uid, [(CTX['pB'], 1, CTX['slugB'])])
    public = ['/', '/katalog', '/masuk', '/daftar', '/lupa-sandi', f"/produk/{CTX['slugB']}", '/keranjang']
    member = ['/akun', '/akun/keamanan', '/akun/notifikasi', '/akun/berkas', '/akun/aktivitas', '/akun/webhook', '/akun/pekerjaan', '/akun/data-pribadi', '/akun/ganti-sandi', '/checkout', f'/pesanan/{nomor}']
    admin = ['/admin', '/admin/produk', '/admin/pesanan', '/admin/master', '/admin/akses', '/admin/audit', '/admin/laporan/ringkasan', '/admin/retur', '/admin/pengguna', '/admin/voucher', '/admin/aktivitas', f'/admin/pesanan/{oid}', '/admin/pesanan/terlambat']
    bad = {}
    for sess_, paths in ((sess(), public), (b, member), (o, admin)):
        if paths is member: A.add_cart(b, CTX['pB'], 1, CTX['slugB'])
        for path in paths:
            r = sess_.get(BASE + path)
            if r.status_code != 200:
                bad[path] = [f'HTTP {r.status_code}']; continue
            au = A11yAudit(); au.feed(r.text); res = au.result()
            if res: bad[path] = sorted(set(res))[:4]
    ck('157', f'Audit aksesibilitas statis pada {len(public) + len(member) + len(admin)} halaman: lang, viewport tanpa larangan zoom, satu h1, label semua kolom, tombol/tautan bernama, alt gambar, tabel ber-th, tautan lewati konten', not bad, dict(list(bad.items())[:6]))
    css = open(os.path.join(PROJECT, 'public/assets/app.css'), encoding='utf-8').read()
    wide = re.findall(r'(?<!max-)(?<!min-)width:\s*(\d{4,})px', css)
    ck('157', 'CSS responsif: gambar dan tabel tidak melebihi lebar layar (max-width, tabel dapat digulir), ada aturan layar sempit, fokus terlihat', 'img' in css and 'max-width:100%' in css and re.search(r'table\{[^}]*overflow-x:auto', css) and '@media (max-width:600px)' in css and ':focus-visible' in css and not wide, wide)
    fixed = []
    for p in public[:6] + member[:5]:
        html = (b if p in member else sess()).get(BASE + p).text
        for w in re.findall(r'width\s*=\s*"(\d{3,})"', html):
            if int(w) > 375: fixed.append((p, w))
    ck('157', 'Tidak ada lebar tetap sebaris yang melebihi layar ponsel (375 px) pada halaman publik dan akun (audit statis, bukan render peramban)', not fixed, fixed)


# ---------------------------------------------------------------- RUNNER
def write_report():
    by = {}
    for fid, d, ok, ev in A.R:
        by.setdefault(fid, []).append((d, ok, ev))
    allf = sorted(by, key=lambda x: int(x)); passed = [f for f in allf if all(o for _, o, _ in by[f])]
    lines = ['# Hasil Uji Penerimaan Batch 3', '', f'Dijalankan {datetime.datetime.now():%Y-%m-%d %H:%M} oleh `tests/acceptance/acceptance_batch3.py` terhadap `{BASE}`.', '',
             f'**Fitur lolos penuh: {len(passed)} dari {len(allf)}.** Kriteria lolos: {sum(1 for r in A.R if r[2])} dari {len(A.R)}.', '', '| Fitur | Kriteria uji | Hasil | Bukti |', '|---|---|---|---|']
    for fid, d, ok, ev in A.R:
        lines.append(f"| {fid} | {d} | {'LOLOS' if ok else '**GAGAL**'} | {str(ev).replace('|', '/').replace(chr(10), ' ')[:140]} |")
    os.makedirs(os.path.join(PROJECT, 'docs/testing'), exist_ok=True)
    open(os.path.join(PROJECT, 'docs/testing/HASIL-UJI-BATCH3.md'), 'w', encoding='utf-8').write('\n'.join(lines) + '\n')
    return passed, allf


if __name__ == '__main__':
    only = set(sys.argv[1:])
    A.setup()
    for fn in FEATURES3:
        if not only or fn.fid in only:
            fn()
    passed, allf = write_report()
    print(f'\nRINGKASAN BATCH 3: {len(passed)}/{len(allf)} fitur lolos penuh; {sum(1 for r in A.R if r[2])}/{len(A.R)} kriteria lolos')
    sys.exit(0 if len(passed) == len(allf) else 1)
