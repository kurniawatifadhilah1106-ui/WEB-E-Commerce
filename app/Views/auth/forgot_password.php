<?= $this->extend('layouts/main') ?><?= $this->section('content') ?>
<section class="panel"><h1>Lupa Kata Sandi</h1><p>Masukkan email akun. Jika terdaftar, sistem akan mengirim tautan pemulihan yang berlaku 30 menit.</p><form method="post" action="<?= site_url('lupa-sandi') ?>"><?= csrf_field() ?><label>Email <input type="email" name="email" required autocomplete="email"></label><button>Kirim tautan</button></form></section>
<?= $this->endSection() ?>
