<?php
$loggedIn = (bool) session()->get('authenticated');
$path     = trim(service('request')->getUri()->getPath(), '/');
$link = static function (string $href, string $label, bool $exact = false, string $attr = '') use ($path): string {
    $h      = trim($href, '/');
    $active = $exact ? ($path === $h) : ($path === $h || str_starts_with($path, $h . '/'));
    return '<a href="' . $href . '"' . ($active ? ' class="active" aria-current="page"' : '') . $attr . '>' . $label . '</a>';
};
$adminLinks = [];
if ($loggedIn) {
    helper('authz');
    $unread = \App\Libraries\Notifier::unreadCount((int) session('user_id'));
    if (can('produk.view') || can('pesanan.view')) { $adminLinks[] = $link('/admin', 'Dashboard', true); }
    if (can('produk.view'))   { $adminLinks[] = $link('/admin/produk', 'Produk'); }
    if (can('master.manage')) { $adminLinks[] = $link('/admin/master', 'Data Induk'); }
    if (can('pesanan.view'))  { $adminLinks[] = $link('/admin/pesanan', 'Pesanan'); }
    if (can('retur.manage'))  { $adminLinks[] = $link('/admin/retur', 'Retur'); }
    if (can('member.view'))   { $adminLinks[] = $link('/admin/pengguna', 'Pengguna'); }
    if (can('laporan.view'))  { $adminLinks[] = $link('/admin/laporan/ringkasan', 'Laporan'); }
    if (can('audit.view'))    { $adminLinks[] = $link('/admin/audit', 'Audit'); }
    if (can('akses.manage'))       { $adminLinks[] = $link('/admin/akses', 'Hak Akses'); }
    elseif (can('akses.request'))  { $adminLinks[] = $link('/admin/akses/permintaan', 'Ajukan Hak Akses'); }
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= esc($title ?? 'Toko Online') ?></title><link rel="stylesheet" href="<?= base_url('assets/app.css') ?>"></head><body>
<a class="skip" href="#isi">Lewati ke konten utama</a>
<header class="site-header">
  <div class="bar">
    <a class="brand" href="/">Toko Online</a>
    <nav class="nav-main" aria-label="Menu utama">
      <?= $link('/katalog', 'Katalog') ?>
      <?php if ($loggedIn): ?>
        <?= $link('/akun', 'Akun', true) ?>
        <?= $link('/akun/keamanan', 'Keamanan') ?>
        <?= $link('/akun/notifikasi', 'Notifikasi' . ($unread > 0 ? ' (' . $unread . ')' : ''), false, ' id="nav-notifikasi"') ?>
        <?= $link('/akun/berkas', 'Berkas') ?>
        <form method="post" action="<?= site_url('keluar') ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn-logout">Keluar</button></form>
      <?php else: ?>
        <?= $link('/masuk', 'Masuk') ?><?= $link('/daftar', 'Daftar') ?>
      <?php endif ?>
    </nav>
  </div>
  <?php if ($adminLinks): ?>
  <nav class="nav-admin" aria-label="Menu admin"><div class="inner"><?= implode('', $adminLinks) ?></div></nav>
  <?php endif ?>
</header>
<main class="container" id="isi"><?php foreach (['error', 'success'] as $type): if (session()->getFlashdata($type)): ?><div class="alert <?= esc($type) ?>"><?= esc(session()->getFlashdata($type)) ?></div><?php endif; endforeach ?><?= $this->renderSection('content') ?></main>
<footer>© <?= date('Y') ?> Toko Online</footer>
<script src="<?= base_url('assets/app.js') ?>" defer></script>
</body></html>
