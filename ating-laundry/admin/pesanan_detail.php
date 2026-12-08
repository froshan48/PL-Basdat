<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::require();
$id = (string)($_GET['id'] ?? ($_POST['id'] ?? ''));
$p = Pesanan::find($id);
if (!$p) { flash('err', 'Pesanan tidak ditemukan.'); redirect('admin/pesanan.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = $_POST['do'] ?? '';
    if ($do === 'status') {
        try {
            Pesanan::setStatus($id, (string)($_POST['status'] ?? ''));
            flash('ok', 'Status pesanan diperbarui.');
            if (($_POST['status'] ?? '') === 'diambil' && (float)$p['dibayar'] < (float)$p['total_biaya'] + (float)$p['biaya_antar_jemput']) {
                flash('warn', 'Pesanan ditandai sudah diambil, tetapi masih ada sisa tagihan.');
            }
        } catch (RuntimeException $e) { flash('err', $e->getMessage()); }
    } elseif ($do === 'delete') {
        $msg = Pesanan::delete($id);
        if ($msg) flash('err', $msg); else { flash('ok', 'Pesanan berhasil dihapus.'); redirect('admin/pesanan.php'); }
    }
    redirect('admin/pesanan_detail.php?id=' . $id);
}

$items = Pesanan::items($id);
$bayar = Database::all('SELECT * FROM pembayaran WHERE id_pesanan = ? ORDER BY tanggal_bayar', [$id]);
$proses = Database::all('SELECT pc.*, m.nama_mesin FROM proses_cucian pc JOIN mesin m ON m.id_mesin = pc.id_mesin WHERE pc.id_pesanan = ? ORDER BY pc.waktu_mulai', [$id]);
$tagihan = (float)$p['total_biaya'] + (float)$p['biaya_antar_jemput'];
$sisa = max(0, $tagihan - (float)$p['dibayar']);

admin_header('Detail pesanan', 'pesanan', 'Admin / Pesanan');
?>
<a class="btn btn-line" href="<?= e(url('admin/pesanan.php')) ?>">&larr; Daftar pesanan</a>
<div class="card detail">
  <div class="row-between"><div><h2><?= e($p['no_nota']) ?></h2><span class="muted"><?= e(tgl($p['tanggal_masuk'], true)) ?> &bull; <?= $p['sumber_pesanan'] === 'public' ? 'Dibuat pelanggan (public)' : 'Dibuat petugas' ?></span></div><?= badge($p['status_pesanan']) ?></div>
  <hr>
  <dl class="kv2">
    <div><dt>Nama pelanggan</dt><dd><?= e($p['nama_pelanggan']) ?></dd></div>
    <div><dt>Nomor WhatsApp</dt><dd><?= e($p['no_hp']) ?></dd></div>
    <div><dt>Alamat</dt><dd><?= e($p['alamat'] ?: '-') ?></dd></div>
    <div><dt>Petugas penerima</dt><dd><?= e($p['nama_petugas'] ?? 'Belum ada (pesanan public)') ?></dd></div>
    <div><dt>Estimasi selesai</dt><dd><?= e(tgl($p['estimasi_selesai'], true)) ?></dd></div>
    <div><dt>Tanggal diambil</dt><dd><?= e(tgl($p['tanggal_diambil'], true)) ?></dd></div>
    <div class="wide"><dt>Catatan</dt><dd><?= e($p['catatan'] ?: '-') ?></dd></div>
  </dl>
  <h3>Rincian layanan</h3>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Layanan</th><th>Jumlah</th><th>Harga satuan</th><th>Subtotal</th></tr></thead><tbody>
    <?php foreach ($items as $i): ?><tr><td><?= e($i['nama_layanan']) ?></td><td><?= e(rtrim(rtrim(number_format((float)$i['jumlah'], 2, ',', '.'), '0'), ',')) ?> <?= e($i['satuan']) ?></td><td><?= e(rupiah($i['harga_satuan'])) ?></td><td><?= e(rupiah($i['subtotal'])) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <?php if ((float)$p['total_biaya'] == 0): ?><div class="alert alert-warn">Berat/jumlah belum diisi. Klik "Edit pesanan" untuk menghitung total biaya.</div><?php endif; ?>
  <dl class="sum"><dt>Biaya layanan</dt><dd><?= e(rupiah($p['total_biaya'])) ?></dd><dt>Antar jemput</dt><dd><?= e(rupiah($p['biaya_antar_jemput'])) ?></dd>
    <dt>Total tagihan</dt><dd><b><?= e(rupiah($tagihan)) ?></b></dd><dt>Sudah dibayar</dt><dd><?= e(rupiah($p['dibayar'])) ?></dd><dt>Sisa tagihan</dt><dd><b class="<?= $sisa > 0 ? 'warn' : 'ok' ?>"><?= e(rupiah($sisa)) ?></b></dd></dl>

  <form method="post" class="status-form"><?= csrf_field() ?><input type="hidden" name="do" value="status"><input type="hidden" name="id" value="<?= e($id) ?>">
    <label for="st">Ubah status</label><select id="st" name="status"><?php foreach (STATUS_LABEL as $k => $l): ?><option value="<?= e($k) ?>" <?= $k === $p['status_pesanan'] ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <button class="btn btn-sm">Simpan status</button></form>

  <div class="btn-row"><a class="btn" href="<?= e(url('admin/pesanan_form.php?id=' . $id)) ?>">Edit pesanan</a>
    <a class="btn btn-line" href="<?= e(url('admin/master.php?t=pembayaran&a=new&id_pesanan=' . $id)) ?>">Catat pembayaran</a>
    <a class="btn btn-line" href="<?= e(url('admin/master.php?t=proses_cucian&a=new&id_pesanan=' . $id)) ?>">Catat proses cucian</a>
    <form method="post" data-confirm="<?= e($p['no_nota'] . ' - ' . $p['nama_pelanggan']) ?>. Pesanan akan dihapus dari daftar. Pastikan data yang dipilih sudah benar."><?= csrf_field() ?>
      <input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= e($id) ?>"><button class="btn btn-danger">Hapus pesanan</button></form></div>
</div>

<div class="two">
  <div class="card"><h3>Riwayat pembayaran</h3>
    <?php if (!$bayar): ?><p class="muted">Belum ada pembayaran.</p><?php else: ?><table class="tbl"><tbody>
      <?php foreach ($bayar as $b): ?><tr><td><?= e(tgl($b['tanggal_bayar'], true)) ?></td><td><?= e($b['jenis_bayar']) ?> &bull; <?= e($b['metode_bayar']) ?></td><td><b><?= e(rupiah($b['jumlah_bayar'])) ?></b></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div>
  <div class="card"><h3>Proses cucian</h3>
    <?php if (!$proses): ?><p class="muted">Belum ada proses tercatat.</p><?php else: ?><table class="tbl"><tbody>
      <?php foreach ($proses as $r): ?><tr><td><?= e(ucfirst($r['tahap'])) ?></td><td><?= e($r['nama_mesin']) ?></td><td><?= e(tgl($r['waktu_mulai'], true)) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div>
</div>
<?php admin_footer();
