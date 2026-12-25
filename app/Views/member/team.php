<?= $this->extend('layouts/main') ?><?= $this->section('content') ?>
<section class="panel"><h1>Pesanan Tim</h1><p>Anggota tim langsung dan tidak langsung: <?= (int)$teamSize ?>.</p>
<table><tr><th>Nomor</th><th>Pemilik</th><th>Total</th><th>Status</th><th>Dibuat</th></tr><?php foreach($orders as $o): ?><tr><td><?= esc($o['nomor']) ?></td><td><?= esc($o['pemilik']) ?></td><td>Rp<?= number_format((int)$o['total'],0,',','.') ?></td><td><?= esc($o['status']) ?></td><td><?= esc($o['created_at']) ?></td></tr><?php endforeach ?></table></section>
<?= $this->endSection() ?>