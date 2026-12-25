<?= $this->extend('layouts/main') ?><?= $this->section('content') ?>
<section class="panel">
<h1>Katalog Produk</h1>
<form method="get" class="search-form" role="search"><input type="search" aria-label="Cari produk" name="q" value="<?= esc($q) ?>" placeholder="Cari produk"><button type="submit">Cari</button><?php if($q!==''): ?><a class="link-reset" href="<?= site_url('katalog') ?>">Reset</a><?php endif ?></form>
<p class="muted result-info"><?= (int)$total ?> produk<?= $q!=='' ? ' untuk "'.esc($q).'"' : '' ?></p>
<div class="product-grid"><?php foreach($products as $p): ?><article class="product-card">
<?php if(!empty($p['kategori'])): ?><span class="badge"><?= esc($p['kategori']) ?></span><?php endif ?>
<h2><?= esc($p['nama_id']) ?></h2>
<div class="product-foot"><p class="price">Rp <?= number_format((int)$p['harga'],0,',','.') ?></p>
<?php if(!empty($p['preorder'])): ?><span class="badge badge-info">Pre-order</span><?php elseif(isset($p['stok']) && (int)$p['stok']===0): ?><span class="badge badge-warn">Stok habis</span><?php endif ?>
<a class="button" href="<?= site_url('produk/'.$p['slug']) ?>">Detail</a></div>
</article><?php endforeach ?></div>
<?php if(!$products): ?><p class="empty-state">Produk tidak ditemukan.</p><?php endif ?>
<?php if($pages>1): $qs=$q!=='' ? '&q='.urlencode($q) : ''; ?><nav class="pagination" aria-label="Halaman katalog"><?php if($page>1): ?><a href="?page=<?= $page-1 ?><?= $qs ?>">&lsaquo; Sebelumnya</a><?php endif ?><span>Halaman <?= (int)$page ?> dari <?= (int)$pages ?></span><?php if($page<$pages): ?><a href="?page=<?= $page+1 ?><?= $qs ?>">Berikutnya &rsaquo;</a><?php endif ?></nav><?php endif ?>
</section>
<?= $this->endSection() ?>
