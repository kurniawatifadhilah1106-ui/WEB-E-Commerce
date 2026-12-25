<?= $this->extend('layouts/main') ?><?= $this->section('content') ?>
<section class="panel"><h1>Pesanan Terlambat Dibayar</h1><p>Pesanan berstatus menunggu pembayaran yang melewati batas waktu. Biaya keterlambatan dihitung 0,5% per jam (maksimal 5%) oleh prosedur <code>sp_hitung_denda_terlambat</code>.</p>
<table id="tabel-terlambat"><thead><tr><th>Nomor</th><th>Pemilik</th><th>Total</th><th>Jatuh tempo</th><th>Terlambat (jam)</th><th>Biaya keterlambatan</th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><?= esc($r['nomor']) ?></td><td><?= esc($r['pemilik']) ?></td><td><?= (int)$r['total'] ?></td><td><?= esc($r['jatuh_tempo']) ?></td><td><?= (int)$r['jam_terlambat'] ?></td><td><?= $r['denda']===null?'-':(int)$r['denda'] ?></td></tr><?php endforeach ?>
</tbody></table></section>
<?= $this->endSection() ?>