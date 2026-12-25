<?= $this->extend('layouts/main') ?><?= $this->section('content') ?>
<section class="panel"><h1>Pekerjaan Latar</h1>
<form method="post" action="<?= site_url('akun/pekerjaan/ekspor-pesanan') ?>"><?= csrf_field() ?><button type="submit">Ekspor semua pesanan saya (CSV)</button></form>
<table id="tabel-pekerjaan"><thead><tr><th>ID</th><th>Jenis</th><th>Status</th><th>Percobaan</th><th>Keterangan</th><th></th></tr></thead><tbody><?php foreach($jobs as $j): ?><tr><td><?= (int)$j['id'] ?></td><td><?= esc($j['jenis']) ?></td><td><?= esc($j['status']) ?></td><td><?= (int)$j['percobaan'] ?></td><td><?= esc($j['pesan_gagal']??'') ?></td><td><?php if($j['status']==='selesai'&&$j['jenis']==='export_pesanan'): ?><a href="<?= site_url('akun/pekerjaan/'.(int)$j['id'].'/unduh') ?>">Unduh</a><?php endif ?></td></tr><?php endforeach ?></tbody></table></section>
<?= $this->endSection() ?>
