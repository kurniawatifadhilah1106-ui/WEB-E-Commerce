<?php $rp = static fn($v) => 'Rp' . number_format((float) $v, 0, ',', '.'); ?>
<h2>Ringkasan (status pesanan: <?= esc($filters['status']) ?>)</h2>
<table id="tabel-ringkasan"><thead><tr><th>Keterangan</th><th>Nilai</th></tr></thead><tbody>
<tr><td>Jumlah pesanan</td><td><?= number_format($stats['orders']) ?></td></tr>
<?php if ($money): ?><tr><td>Omzet</td><td><?= $rp($stats['revenue']) ?></td></tr><tr><td>Rata-rata transaksi</td><td><?= $rp($stats['average']) ?></td></tr><?php endif ?>
</tbody></table>
<h2>Perbandingan periode</h2>
<table id="tabel-perbandingan"><thead><tr><th>Periode</th><th>Tanggal</th><th>Jumlah pesanan</th><?php if ($money): ?><th>Omzet</th><?php endif ?></tr></thead><tbody>
<tr><td>Periode ini</td><td><?= esc($filters['from']) ?> s.d. <?= esc($filters['to']) ?></td><td><?= number_format($stats['orders']) ?></td><?php if ($money): ?><td><?= $rp($stats['revenue']) ?></td><?php endif ?></tr>
<tr><td>Periode sebelumnya</td><td><?= esc($previousStart) ?> s.d. <?= esc($previousEnd) ?></td><td><?= number_format($stats['previous_orders']) ?></td><?php if ($money): ?><td><?= $rp($stats['previous_revenue']) ?></td><?php endif ?></tr>
<tr><td>Selisih</td><td>-</td><td><?= number_format($stats['orders_diff']) ?></td><?php if ($money): ?><td><?= $rp($stats['revenue_diff']) ?></td><?php endif ?></tr>
<tr><td>Perubahan (%)</td><td>-</td><td><?= $stats['orders_change'] === null ? 'Tidak tersedia (periode sebelumnya kosong)' : number_format($stats['orders_change'], 2, ',', '.') . '%' ?></td><?php if ($money): ?><td><?= $stats['revenue_change'] === null ? 'Tidak tersedia (periode sebelumnya kosong)' : number_format($stats['revenue_change'], 2, ',', '.') . '%' ?></td><?php endif ?></tr>
</tbody></table>
<h2>Peringkat produk</h2>
<table id="tabel-peringkat"><thead><tr><th>Peringkat</th><th>Produk</th><th>Jumlah terjual</th><?php if ($money): ?><th>Omzet</th><?php endif ?></tr></thead><tbody>
<?php foreach ($topProducts as $r): ?><tr><td><?= (int) $r['peringkat'] ?></td><td><?= esc($r['nama_produk']) ?></td><td><?= number_format($r['qty']) ?></td><?php if ($money): ?><td><?= $rp($r['revenue']) ?></td><?php endif ?></tr><?php endforeach ?>
</tbody></table>
<h2>Rekap per kategori</h2>
<table id="tabel-kategori"><thead><tr><th>Kategori</th><th>Jumlah pesanan</th><th>Jumlah terjual</th><?php if ($money): ?><th>Omzet</th><?php endif ?></tr></thead><tbody>
<?php foreach ($categoryRows as $r): ?><tr><td><?= esc($r['kategori']) ?></td><td><?= number_format($r['orders']) ?></td><td><?= number_format($r['qty']) ?></td><?php if ($money): ?><td><?= $rp($r['revenue']) ?></td><?php endif ?></tr><?php endforeach ?>
</tbody></table>
<h2>Tabel silang kategori dan bulan (<?= $money ? 'omzet' : 'jumlah terjual' ?>)</h2>
<table id="tabel-silang"><thead><tr><th>Kategori</th><?php foreach ($periods as $p): ?><th><?= esc($p) ?></th><?php endforeach ?><th>Total</th></tr></thead><tbody>
<?php foreach ($matrix as $kategori => $row): ?><tr><td><?= esc($kategori) ?></td><?php foreach ($periods as $p): ?><td><?= $money ? $rp($row[$p] ?? 0) : number_format($row[$p] ?? 0) ?></td><?php endforeach ?><td><?= $money ? $rp(array_sum($row)) : number_format(array_sum($row)) ?></td></tr><?php endforeach ?>
</tbody></table>
<h2>Daftar pesanan</h2>
<table id="tabel-pesanan"><thead><tr><th>Nomor</th><th>Pemilik</th><th>Tanggal</th><?php if ($money): ?><th>Total</th><?php endif ?></tr></thead><tbody>
<?php foreach ($orderList as $o): ?><tr><td><?= esc($o['nomor']) ?></td><td><?= esc($o['pemilik'] ?? '-') ?></td><td><?= esc($o['created_at']) ?></td><?php if ($money): ?><td><?= $rp($o['total']) ?></td><?php endif ?></tr><?php endforeach ?>
</tbody></table>
