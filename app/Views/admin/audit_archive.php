<?= $this->extend('layouts/main') ?><?= $this->section('content') ?>
<section class="panel"><h1>Arsip Audit (lebih dari 12 bulan)</h1>
<form method="get" action="<?= site_url('admin/audit/arsip') ?>"><label>Aksi <input name="aksi" value="<?= esc($aksi) ?>"></label> <button>Cari</button></form>
<table id="tabel-arsip"><thead><tr><th>ID audit</th><th>Waktu kejadian</th><th>Aksi</th><th>Entitas</th><th>Pengguna</th><th>Diarsipkan</th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><?= (int)$r['audit_id'] ?></td><td><?= esc($r['terjadi_pada']) ?></td><td><?= esc($r['aksi']) ?></td><td><?= esc($r['entitas']) ?></td><td><?= esc($r['pengguna_id']??'-') ?></td><td><?= esc($r['diarsipkan_pada']) ?></td></tr><?php endforeach ?>
</tbody></table></section>
<?= $this->endSection() ?>