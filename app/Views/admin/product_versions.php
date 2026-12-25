<?= $this->extend('layouts/main') ?><?= $this->section('content') ?>
<section class="panel"><h1>Riwayat Versi: <?= esc($product['nama_id']) ?></h1><p>Harga aktif Rp<?= number_format((int)$product['harga'],0,',','.') ?>.</p>
<table id="tabel-versi"><thead><tr><th>Versi</th><th>Nama</th><th>Harga</th><th>Diubah oleh</th><th>Waktu</th><th></th></tr></thead><tbody>
<?php foreach($versions as $v): $d=json_decode((string)$v['data_lama'],true)?:[]; ?><tr><td>#<?= (int)$v['id'] ?></td><td><?= esc($d['nama_id']??'-') ?></td><td>Rp<?= number_format((int)($d['harga']??0),0,',','.') ?></td><td><?= esc($v['pengubah']??'-') ?></td><td><?= esc($v['created_at']) ?></td><td><form method="post" action="<?= site_url('admin/produk/'.(int)$product['id'].'/versi/'.(int)$v['id'].'/pulihkan') ?>"><?= csrf_field() ?><button>Pulihkan versi ini</button></form></td></tr><?php endforeach ?>
</tbody></table><p><a href="<?= site_url('admin/produk') ?>">Kembali</a></p></section>
<?= $this->endSection() ?>