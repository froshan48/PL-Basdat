<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::require();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'delete') {
    csrf_check();
    $msg = Pesanan::delete((string)($_POST['id'] ?? ''));
    $msg ? flash('err', $msg) : flash('ok', 'Pesanan berhasil dihapus.');
    redirect('admin/pesanan.php');
}

$q = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['status'] ?? '');
$where = []; $params = [];
if ($q !== '') { $where[] = '(p.no_nota LIKE ? OR pl.nama_pelanggan LIKE ? OR pl.no_hp LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
if (isset(STATUS_LABEL[$status])) { $where[] = 'p.status_pesanan = ?'; $params[] = $status; }
$w = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$total = (int)Database::val("SELECT COUNT(*) FROM pesanan p JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan$w", $params);
[$page, $pages, $off] = paginate($total, 15, (int)($_GET['p'] ?? 1));
$rows = Database::all(
    "SELECT p.*, pl.nama_pelanggan, GROUP_CONCAT(l.nama_layanan ORDER BY l.nama_layanan SEPARATOR ', ') AS layanan
     FROM pesanan p JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
     LEFT JOIN detail_pesanan d ON d.id_pesanan = p.id_pesanan LEFT JOIN layanan l ON l.id_layanan = d.id_layanan
     $w GROUP BY p.id_pesanan ORDER BY p.tanggal_masuk DESC, p.id_pesanan DESC LIMIT 15 OFFSET $off", $params);

admin_header('Pesanan', 'pesanan', 'Admin / Pesanan');
?>
<div class="toolbar">
  <form method="get" class="search">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nomor nota, nama, atau nomor HP..." aria-label="Cari pesanan">
    <select name="status" aria-label="Filter status"><option value="">Semua status</option>
      <?php foreach (STATUS_LABEL as $k => $l): ?><option value="<?= e($k) ?>" <?= $k === $status ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <button class="btn btn-sm">Cari</button><?php if ($q !== '' || $status !== ''): ?><a class="btn btn-line btn-sm" href="<?= e(url('admin/pesanan.php')) ?>">Bersihkan</a><?php endif; ?>
  </form>
  <a class="btn" href="<?= e(url('admin/pesanan_form.php')) ?>">+ Tambah pesanan</a>
</div>
<div class="card tbl-wrap"><table class="tbl"><thead><tr><th>No. nota</th><th>Pelanggan</th><th>Layanan</th><th>Total</th><th>Status</th><th>Sumber</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td><b><?= e($r['no_nota']) ?></b><div class="muted small"><?= e(tgl($r['tanggal_masuk'])) ?></div></td>
    <td><?= e($r['nama_pelanggan']) ?></td><td class="muted"><?= e($r['layanan'] ?? '-') ?></td>
    <td><?= (float)$r['total_biaya'] > 0 ? e(rupiah($r['total_biaya'])) : '<span class="muted">Menunggu berat</span>' ?></td>
    <td><?= badge($r['status_pesanan']) ?></td><td><span class="badge b-off"><?= $r['sumber_pesanan'] === 'public' ? 'Public' : 'Admin' ?></span></td>
    <td class="actions"><a class="btn btn-sm" href="<?= e(url('admin/pesanan_detail.php?id=' . $r['id_pesanan'])) ?>">Detail</a>
      <a class="btn btn-sm" href="<?= e(url('admin/pesanan_form.php?id=' . $r['id_pesanan'])) ?>">Edit</a>
      <form method="post" data-confirm="<?= e($r['no_nota'] . ' - ' . $r['nama_pelanggan']) ?>. Pesanan akan dihapus dari daftar. Pastikan data yang dipilih sudah benar."><?= csrf_field() ?>
        <input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= e($r['id_pesanan']) ?>"><button class="btn btn-sm btn-danger">Hapus</button></form></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="empty"><?= $q !== '' || $status !== '' ? 'Tidak ada pesanan yang cocok dengan pencarian.' : 'Belum ada pesanan. Klik "Tambah pesanan" untuk memulai.' ?></td></tr><?php endif; ?>
</tbody></table></div>
<p class="muted small"><?= $total ?> pesanan</p><?= pager($page, $pages) ?>
<?php admin_footer();
