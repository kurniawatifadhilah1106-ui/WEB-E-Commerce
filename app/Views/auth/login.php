<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="auth-card"><h1>Masuk ke Toko Online</h1><p>Gunakan email atau nama pengguna.</p>
<?php if (session()->getFlashdata('errors')): ?><ul class="errors"><?php foreach (session()->getFlashdata('errors') as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul><?php endif ?>
<form method="post" action="<?= site_url('masuk') ?>">
<?= csrf_field() ?><label>Email atau username<input name="identity" value="<?= old('identity') ?>" required maxlength="190" autocomplete="username"></label>
<label>Kata sandi<input type="password" name="password" required autocomplete="current-password"></label><button type="submit">Masuk</button></form><p><a href="<?= site_url('lupa-sandi') ?>">Lupa kata sandi?</a> · <a href="<?= site_url('tautan-masuk') ?>">Masuk tanpa kata sandi</a></p><p><a href="<?= site_url('oauth/google/login') ?>">Masuk dengan Google</a></p><details><summary>Kirim ulang verifikasi email</summary><form method="post" action="<?= site_url('verifikasi-email/kirim-ulang') ?>"><?= csrf_field() ?><label>Email <input type="email" name="email" required></label><button>Kirim ulang</button></form></details></section>
<?= $this->endSection() ?>
