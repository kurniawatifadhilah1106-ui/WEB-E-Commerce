<?= $this->extend('layouts/main') ?><?= $this->section('content') ?>
<section class="panel"><h1>Verifikasi Dua Langkah</h1><p>Masukkan kode 6 digit dari aplikasi authenticator untuk melanjutkan masuk.</p><form method="post" action="<?= site_url('masuk/2fa') ?>"><?= csrf_field() ?><label>Kode autentikasi <input name="kode" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" required autofocus></label><button>Verifikasi</button></form></section>
<?= $this->endSection() ?>
