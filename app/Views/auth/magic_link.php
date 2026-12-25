<?= $this->extend('layouts/main') ?><?= $this->section('content') ?>
<section class="panel"><h1>Masuk dengan Tautan Email</h1><p>Masukkan email terverifikasi. Tautan masuk berlaku 15 menit dan hanya bisa digunakan sekali.</p><form method="post" action="<?= site_url('tautan-masuk') ?>"><?= csrf_field() ?><label>Email <input type="email" name="email" required></label><button>Kirim tautan masuk</button></form></section>
<?= $this->endSection() ?>
