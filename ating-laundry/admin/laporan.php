<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::require();
$dari = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['dari'] ?? '') ? $_GET['dari'] : date('Y-m-01');
$sampai = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['sampai'] ?? '') ? $_GET['sampai'] : date('Y-m-d');

$rekap = Database::all('SELECT DATE(tanggal_bayar) AS tgl, COUNT(*) AS n, SUM(jumlah_bayar) AS total FROM pembayaran
    WHERE DATE(tanggal_bayar) BETWEEN ? AND ? GROUP BY DATE(tanggal_bayar) ORDER BY tgl DESC', [$dari, $sampai]);
$sumTotal = array_sum(array_column($rekap, 'total'));
$terlaris = Database::all('SELECT l.nama_layanan, COUNT(dp.id_detail) AS transaksi, SUM(dp.jumlah) AS jumlah, l.satuan
    FROM detail_pesanan dp JOIN layanan l ON l.id_layanan = dp.id_layanan JOIN pesanan p ON p.id_pesanan = dp.id_pesanan
    WHERE DATE(p.tanggal_masuk) BETWEEN ? AND ? GROUP BY l.id_layanan, l.nama_layanan, l.satuan ORDER BY transaksi DESC, jumlah DESC', [$dari, $sampai]);
$belumAmbil = Database::all("SELECT p.id_pesanan, p.no_nota, pl.nama_pelanggan, pl.no_hp, p.estimasi_selesai, p.total_biaya
    FROM pesanan p JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan WHERE p.status_pesanan = 'selesai' ORDER BY p.estimasi_selesai");
$belumLunas = Database::all("SELECT * FROM (SELECT p.id_pesanan, p.no_nota, pl.nama_pelanggan, p.status_pesanan,
    p.total_biaya + p.biaya_antar_jemput AS tagihan,
    (SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran b WHERE b.id_pesanan = p.id_pesanan) AS dibayar, p.tanggal_masuk
    FROM pesanan p JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan WHERE p.total_biaya > 0) x
    WHERE tagihan > dibayar ORDER BY tanggal_masuk");
$menipis = Database::all('SELECT * FROM bahan WHERE stok <= stok_minimum ORDER BY nama_bahan');

admin_header('Laporan', 'laporan', 'Admin / Laporan');
?>
<form method="get" class="toolbar search"><label>Dari <input type="date" name="dari" value="<?= e($dari) ?>"></label>
  <label>Sampai <input type="date" name="sampai" value="<?= e($sampai) ?>"></label><button class="btn btn-sm">Tampilkan</button></form>

<div class="two">
  <div class="card"><h2>Rekap pembayaran per hari</h2><p class="muted small">Penerimaan pembayaran yang tercatat, bukan nilai seluruh pesanan masuk.</p>
    <table class="tbl"><thead><tr><th>Tanggal</th><th>Transaksi</th><th>Total</th></tr></thead><tbody>
    <?php foreach ($rekap as $r): ?><tr><td><?= e(tgl($r['tgl'])) ?></td><td><?= (int)$r['n'] ?></td><td><?= e(rupiah($r['total'])) ?></td></tr><?php endforeach; ?>
    <?php if (!$rekap): ?><tr><td colspan="3" class="empty">Tidak ada pembayaran pada periode ini.</td></tr><?php else: ?><tr><td colspan="2"><b>Total periode</b></td><td><b><?= e(rupiah($sumTotal)) ?></b></td></tr><?php endif; ?></tbody></table></div>
  <div class="card"><h2>Layanan paling banyak dipesan</h2>
    <table class="tbl"><thead><tr><th>Layanan</th><th>Transaksi</th><th>Total jumlah</th></tr></thead><tbody>
    <?php foreach ($terlaris as $r): ?><tr><td><?= e($r['nama_layanan']) ?></td><td><?= (int)$r['transaksi'] ?></td><td><?= e(rtrim(rtrim(number_format((float)$r['jumlah'], 2, ',', '.'), '0'), ',')) ?> <?= e($r['satuan']) ?></td></tr><?php endforeach; ?>
    <?php if (!$terlaris): ?><tr><td colspan="3" class="empty">Belum ada data pada periode ini.</td></tr><?php endif; ?></tbody></table></div>
</div>

<div class="card"><h2>Cucian selesai, belum diambil</h2>
  <table class="tbl"><thead><tr><th>No. nota</th><th>Pelanggan</th><th>No. HP</th><th>Estimasi selesai</th><th>Total</th></tr></thead><tbody>
  <?php foreach ($belumAmbil as $r): ?><tr><td><a href="<?= e(url('admin/pesanan_detail.php?id=' . $r['id_pesanan'])) ?>"><?= e($r['no_nota']) ?></a></td><td><?= e($r['nama_pelanggan']) ?></td><td><?= e($r['no_hp']) ?></td><td><?= e(tgl($r['estimasi_selesai'], true)) ?></td><td><?= e(rupiah($r['total_biaya'])) ?></td></tr><?php endforeach; ?>
  <?php if (!$belumAmbil): ?><tr><td colspan="5" class="empty">Tidak ada cucian yang menunggu diambil.</td></tr><?php endif; ?></tbody></table></div>

<div class="two">
  <div class="card"><h2>Pesanan belum lunas</h2>
    <table class="tbl"><thead><tr><th>No. nota</th><th>Pelanggan</th><th>Sisa</th></tr></thead><tbody>
    <?php foreach ($belumLunas as $r): ?><tr><td><a href="<?= e(url('admin/pesanan_detail.php?id=' . $r['id_pesanan'])) ?>"><?= e($r['no_nota']) ?></a></td><td><?= e($r['nama_pelanggan']) ?></td><td class="warn"><?= e(rupiah((float)$r['tagihan'] - (float)$r['dibayar'])) ?></td></tr><?php endforeach; ?>
    <?php if (!$belumLunas): ?><tr><td colspan="3" class="empty">Semua pesanan sudah lunas.</td></tr><?php endif; ?></tbody></table></div>
  <div class="card"><h2>Stok bahan menipis</h2>
    <table class="tbl"><thead><tr><th>Bahan</th><th>Stok</th><th>Minimum</th></tr></thead><tbody>
    <?php foreach ($menipis as $r): ?><tr><td><?= e($r['nama_bahan']) ?></td><td class="warn"><?= e((float)$r['stok'] . ' ' . $r['satuan']) ?></td><td><?= e((float)$r['stok_minimum'] . ' ' . $r['satuan']) ?></td></tr><?php endforeach; ?>
    <?php if (!$menipis): ?><tr><td colspan="3" class="empty">Semua stok aman.</td></tr><?php endif; ?></tbody></table></div>
</div>
<?php admin_footer();
