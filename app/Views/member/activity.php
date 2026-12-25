<?= $this->extend('layouts/main') ?><?= $this->section('content') ?>
<section class="panel"><h1>Aktivitas Terbaru Saya</h1><table id="tabel-aktivitas"><thead><tr><th>Waktu</th><th>Metode</th><th>Alamat</th><th>Status</th><th>Alamat jaringan</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= esc($r['created_at']) ?></td><td><?= esc($r['metode']) ?></td><td><?= esc($r['path']) ?></td><td><?= (int)$r['status_http'] ?></td><td><?= esc($r['ip_address']??'-') ?></td></tr><?php endforeach ?></tbody></table></section>
<?= $this->endSection() ?>
