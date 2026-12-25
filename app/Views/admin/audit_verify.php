<?= $this->extend('layouts/main') ?><?= $this->section('content') ?>
<section class="panel"><h1>Verifikasi Keutuhan Audit</h1>
<?php if (!$result['rusak']): ?><p id="hasil-verifikasi" class="alert success">Rantai hash valid: <?= (int)$result['total'] ?> baris audit diperiksa, tidak ada yang berubah atau hilang.</p>
<?php else: ?><p id="hasil-verifikasi" class="alert error">Ditemukan <?= count($result['rusak']) ?> baris tidak cocok dari <?= (int)$result['total'] ?> baris.</p><ul><?php foreach($result['rusak'] as $r): ?><li>Baris audit #<?= (int)$r['id'] ?>: <?= esc($r['alasan']) ?></li><?php endforeach ?></ul><?php endif ?>
<p><a href="<?= site_url('admin/audit') ?>">Kembali ke audit</a></p></section>
<?= $this->endSection() ?>