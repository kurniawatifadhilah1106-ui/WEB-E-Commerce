<?= $this->extend('layouts/main') ?><?= $this->section('content') ?>
<section class="panel product-detail">
<a class="back-link" href="<?= site_url('katalog') ?>">&lsaquo; Kembali ke katalog</a>
<h1><?= esc($product['nama_id']) ?></h1>
<p class="price price-lg">Rp <?= number_format((int)$product['harga'],0,',','.') ?></p>
<?php if(!empty($product['deskripsi_id'])): ?><p><?= nl2br(esc($product['deskripsi_id'])) ?></p><?php endif ?>
<ul class="meta-list"><li>Stok: <strong><?= (int)$product['stok'] ?></strong></li><?php if(!empty($product['bpom'])): ?><li>BPOM: <strong><?= esc($product['bpom']) ?></strong></li><?php endif ?></ul>
<form method="post" action="/keranjang/tambah" class="buy-form"><?= csrf_field() ?><input type="hidden" name="produk_id" value="<?= $product['id'] ?>"><label>Jumlah <input type="number" name="jumlah" value="1" min="1" max="99"></label><button type="submit">Tambah ke Keranjang</button></form>
</section>
<?= $this->endSection() ?>
