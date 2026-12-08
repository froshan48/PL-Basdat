<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::require();

function delta(float $now, float $prev): string
{
    if ($prev == 0) return $now > 0 ? 'Naik dari kemarin' : 'Sama seperti kemarin';
    $p = round(($now - $prev) / $prev * 100);
    return ($p >= 0 ? '+' : '') . $p . '% dari kemarin';
}

$hari   = (int)Database::val('SELECT COUNT(*) FROM pesanan WHERE DATE(tanggal_masuk) = CURDATE()');
$kemarin = (int)Database::val('SELECT COUNT(*) FROM pesanan WHERE DATE(tanggal_masuk) = CURDATE() - INTERVAL 1 DAY');
$proses = (int)Database::val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'diproses'");
$siap   = (int)Database::val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'selesai'");
$menunggu = (int)Database::val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'diterima'");
$uang   = (float)Database::val('SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran WHERE DATE(tanggal_bayar) = CURDATE()');
$uangK  = (float)Database::val('SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran WHERE DATE(tanggal_bayar) = CURDATE() - INTERVAL 1 DAY');
$bayarHari = (int)Database::val('SELECT COUNT(*) FROM pembayaran WHERE DATE(tanggal_bayar) = CURDATE()');
$selesaiCuci = (int)Database::val('SELECT COUNT(*) FROM proses_cucian WHERE DATE(waktu_selesai) = CURDATE()');
$public = (int)Database::val("SELECT COUNT(*) FROM pesanan WHERE sumber_pesanan = 'public' AND status_pesanan = 'diterima'");

$terbaru = Database::all(
    "SELECT p.id_pesanan, p.no_nota, p.total_biaya, p.status_pesanan, pl.nama_pelanggan,
            GROUP_CONCAT(l.nama_layanan ORDER BY l.nama_layanan SEPARATOR ', ') AS layanan
     FROM pesanan p JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
     LEFT JOIN detail_pesanan d ON d.id_pesanan = p.id_pesanan LEFT JOIN layanan l ON l.id_layanan = d.id_layanan
     GROUP BY p.id_pesanan ORDER BY p.tanggal_masuk DESC, p.id_pesanan DESC LIMIT 6");
$bahan = Database::all('SELECT * FROM bahan ORDER BY nama_bahan');

admin_header('Dashboard', 'index', 'Admin / Dashboard');
$u = Auth::user();
?>
<div class="toolbar"><div><strong>Selamat datang kembali, <?= e($u['nama']) ?>.</strong><div class="muted">Ringkasan operasional laundry &bull; <?= e(tgl(date('Y-m-d'))) ?></div></div>
  <a class="btn" href="<?= e(url('admin/pesanan_form.php')) ?>">+ Buat Pesanan</a></div>

<?php if ($public > 0): ?>
  <div class="alert alert-warn"><?= $public ?> pesanan dari halaman public menunggu konfirmasi berat/jumlah. <a href="<?= e(url('admin/pesanan.php?status=diterima')) ?>">Lihat pesanan</a></div>
<?php endif; ?>

<div class="stats">
  <div class="card stat"><span>Pesanan hari ini</span><b><?= $hari ?></b><em><?= e(delta($hari, $kemarin)) ?></em></div>
  <div class="card stat"><span>Sedang diproses</span><b><?= $proses ?></b><em><?= $menunggu ?> menunggu diproses</em></div>
  <div class="card stat"><span>Siap diambil</span><b><?= $siap ?></b><em>Menunggu pelanggan</em></div>
  <div class="card stat"><span>Pendapatan hari ini</span><b><?= e(rupiah($uang)) ?></b><em><?= e(delta($uang, $uangK)) ?></em></div>
</div>

<div class="dash-grid">
  <div class="card"><div class="row-between"><h2>Pesanan terbaru</h2><a href="<?= e(url('admin/pesanan.php')) ?>">Lihat semua &rarr;</a></div>
    <div class="tbl-wrap"><table class="tbl"><thead><tr><th>No. nota</th><th>Pelanggan</th><th>Layanan</th><th>Total</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($terbaru as $r): ?>
      <tr><td><a href="<?= e(url('admin/pesanan_detail.php?id=' . $r['id_pesanan'])) ?>"><b><?= e($r['no_nota']) ?></b></a></td><td><?= e($r['nama_pelanggan']) ?></td>
        <td class="muted"><?= e($r['layanan'] ?? '-') ?></td><td><?= (float)$r['total_biaya'] > 0 ? e(rupiah($r['total_biaya'])) : '<span class="muted">Menunggu berat</span>' ?></td><td><?= badge($r['status_pesanan']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$terbaru): ?><tr><td colspan="5" class="empty">Belum ada pesanan.</td></tr><?php endif; ?>
    </tbody></table></div></div>
  <div class="card"><h2>Aktivitas hari ini</h2>
    <p><b><?= $hari ?></b> pesanan baru masuk</p><p class="muted"><?= $selesaiCuci ?> proses cucian selesai</p><p class="muted"><?= $bayarHari ?> pembayaran diterima</p>
    <hr><h2>Stok bahan</h2>
    <?php foreach ($bahan as $b): $low = (float)$b['stok'] <= (float)$b['stok_minimum']; ?>
      <p class="stok"><b><?= e($b['nama_bahan']) ?></b><br><span class="<?= $low ? 'warn' : 'ok' ?>"><?= e(rtrim(rtrim(number_format((float)$b['stok'], 2, ',', '.'), '0'), ',')) ?> <?= e($b['satuan']) ?> &bull; <?= $low ? 'Perlu dipantau' : 'Aman' ?></span></p>
    <?php endforeach; ?></div>
</div>
<?php admin_footer();
