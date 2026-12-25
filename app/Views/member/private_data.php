<?= $this->extend('layouts/main') ?><?= $this->section('content') ?>
<section class="panel"><h1>Data Pribadi Terenkripsi</h1>
<p>Data di bawah disimpan terenkripsi (AES-256-GCM) dengan kunci yang disimpan di server, bukan di basis data.</p>
<?php foreach($values as $field=>$value): ?>
<form method="post" action="<?= site_url('akun/data-pribadi') ?>"><?= csrf_field() ?><input type="hidden" name="field" value="<?= esc($field) ?>">
<label><?= esc(str_replace('_',' ',$field)) ?> <input name="nilai" value="<?= esc((string)$value) ?>" maxlength="500" required></label> <button type="submit">Simpan</button></form>
<?php endforeach; ?></section>
<?= $this->endSection() ?>