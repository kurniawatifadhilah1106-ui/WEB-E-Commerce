<?= $this->extend('layouts/main') ?><?= $this->section('content') ?>
<section class="panel"><h1>Riwayat <?= esc($entity) ?> #<?= esc($entityId) ?></h1><ol><?php foreach($rows as $r): ?><li><strong><?= esc($r['terjadi_pada']) ?> — <?= esc($r['aksi']) ?></strong><p>Pelaku: <?= esc($r['pelaku']??'Sistem') ?></p><details><summary>Perubahan</summary><pre><?= esc($r['data_lama']??'') ?></pre><pre><?= esc($r['data_baru']??'') ?></pre></details></li><?php endforeach ?></ol></section>
<?= $this->endSection() ?>
