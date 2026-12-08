<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::require();

$id = (string)($_GET['id'] ?? ($_POST['id'] ?? ''));
$old = $id !== '' ? Pesanan::find($id) : null;
if ($id !== '' && !$old) { flash('err', 'Pesanan tidak ditemukan.'); redirect('admin/pesanan.php'); }

$layanan = Database::all('SELECT * FROM layanan ORDER BY status_aktif DESC, id_layanan');
$pelanggan = Database::all('SELECT id_pelanggan, nama_pelanggan, no_hp FROM pelanggan ORDER BY nama_pelanggan');
$petugas = Database::all('SELECT id_petugas, nama_petugas FROM petugas ORDER BY nama_petugas');
$err = [];

if ($old) {
    $oldItems = Pesanan::items($id);
    $f = ['id_pelanggan' => $old['id_pelanggan'], 'nama' => '', 'no_hp' => '', 'alamat' => '', 'id_petugas' => $old['id_petugas'] ?? '',
          'status' => $old['status_pesanan'], 'biaya_antar_jemput' => $old['biaya_antar_jemput'], 'catatan' => $old['catatan'] ?? '',
          'items' => array_map(fn($r) => ['id_layanan' => $r['id_layanan'], 'jumlah' => (float)$r['jumlah']], $oldItems)];
} else {
    $f = ['id_pelanggan' => '', 'nama' => '', 'no_hp' => '', 'alamat' => '', 'id_petugas' => Auth::user()['id_petugas'] ?? '',
          'status' => 'diterima', 'biaya_antar_jemput' => 0, 'catatan' => '', 'items' => [['id_layanan' => '', 'jumlah' => '']]];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $f = [
        'id_pelanggan' => (string)($_POST['id_pelanggan'] ?? ''), 'nama' => trim((string)($_POST['nama'] ?? '')),
        'no_hp' => trim((string)($_POST['no_hp'] ?? '')), 'alamat' => trim((string)($_POST['alamat'] ?? '')),
        'id_petugas' => (string)($_POST['id_petugas'] ?? ''), 'status' => (string)($_POST['status'] ?? 'diterima'),
        'biaya_antar_jemput' => (string)($_POST['biaya_antar_jemput'] ?? '0'), 'catatan' => trim((string)($_POST['catatan'] ?? '')), 'items' => [],
    ];
    foreach ((array)($_POST['item_layanan'] ?? []) as $i => $lid) {
        if ($lid === '') continue;
        $f['items'][] = ['id_layanan' => (string)$lid, 'jumlah' => (string)($_POST['item_jumlah'][$i] ?? '')];
    }
    if (!$f['items']) $f['items'][] = ['id_layanan' => '', 'jumlah' => ''];

    $in = ['id_petugas' => $f['id_petugas'], 'catatan' => $f['catatan'], 'status' => $f['status'], 'sumber' => 'admin',
           'items' => array_filter($f['items'], fn($x) => $x['id_layanan'] !== '')];
    if (!isset(STATUS_LABEL[$f['status']])) $err[] = 'Status tidak valid.';
    $antar = str_replace(',', '.', $f['biaya_antar_jemput']);
    if (!is_numeric($antar) || (float)$antar < 0) $err[] = 'Biaya antar jemput harus berupa angka (tidak negatif).'; else $in['biaya_antar_jemput'] = (float)$antar;
    foreach ($in['items'] as $it) if (!is_numeric(str_replace(',', '.', $it['jumlah'] ?: '0')) || (float)str_replace(',', '.', $it['jumlah'] ?: '0') < 0) { $err[] = 'Berat/jumlah harus berupa angka (tidak negatif).'; break; }

    if ($f['id_pelanggan'] !== '') {
        $in['id_pelanggan'] = $f['id_pelanggan'];
    } else {
        $hp = normalize_hp($f['no_hp']);
        if ($f['nama'] === '') $err[] = 'Pilih pelanggan atau isi nama pelanggan baru.';
        if ($hp === null) $err[] = 'Nomor HP pelanggan baru tidak valid.';
        $in += ['nama' => $f['nama'], 'no_hp' => $hp, 'alamat' => $f['alamat']];
    }
    if (!$err) {
        try {
            if ($old) { Pesanan::update($id, $in); flash('ok', 'Perubahan pesanan berhasil disimpan.'); redirect('admin/pesanan_detail.php?id=' . $id); }
            $r = Pesanan::create($in);
            if ($f['status'] !== 'diterima') Pesanan::setStatus($r['id'], $f['status']);
            flash('ok', 'Pesanan ' . $r['nota'] . ' berhasil dibuat.');
            redirect('admin/pesanan_detail.php?id=' . $r['id']);
        } catch (RuntimeException $e) { $err[] = $e->getMessage(); }
    }
}

admin_header($old ? 'Edit pesanan' : 'Tambah pesanan', 'pesanan', 'Admin / Pesanan');
$opsiLayanan = function (string $sel) use ($layanan): string {
    $h = '<option value="">Pilih layanan...</option>';
    foreach ($layanan as $l) {
        if (!$l['status_aktif'] && $l['id_layanan'] !== $sel) continue;
        $h .= '<option value="' . e($l['id_layanan']) . '" data-harga="' . e($l['harga']) . '" data-satuan="' . e($l['satuan']) . '"' . ($l['id_layanan'] === $sel ? ' selected' : '') . '>'
            . e($l['nama_layanan'] . ' - ' . rupiah($l['harga']) . '/' . $l['satuan']) . '</option>';
    }
    return $h;
};
?>
<a class="btn btn-line" href="<?= e(url($old ? 'admin/pesanan_detail.php?id=' . $id : 'admin/pesanan.php')) ?>">&larr; Batal</a>
<?php foreach ($err as $m): ?><div class="alert alert-err" role="alert"><?= e($m) ?></div><?php endforeach; ?>
<form method="post" class="card form" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($id) ?>">
  <h2><?= $old ? e($old['no_nota']) : 'Pesanan baru' ?></h2>
  <?php if ($old && $old['sumber_pesanan'] === 'public'): ?><p class="muted">Pesanan ini dibuat pelanggan lewat halaman public. Isi berat/jumlah untuk menghitung total biaya.</p><?php endif; ?>
  <div class="grid2">
    <label class="field wide"><span>Pelanggan</span><select name="id_pelanggan"><option value="">+ Pelanggan baru (isi data di bawah)</option>
      <?php foreach ($pelanggan as $p): ?><option value="<?= e($p['id_pelanggan']) ?>" <?= $p['id_pelanggan'] === $f['id_pelanggan'] ? 'selected' : '' ?>><?= e($p['nama_pelanggan'] . ' - ' . $p['no_hp']) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span>Nama pelanggan baru</span><input name="nama" value="<?= e($f['nama']) ?>" maxlength="100"></label>
    <label class="field"><span>Nomor HP / WhatsApp</span><input name="no_hp" type="tel" value="<?= e($f['no_hp']) ?>" maxlength="20"></label>
    <label class="field wide"><span>Alamat pelanggan baru</span><input name="alamat" value="<?= e($f['alamat']) ?>"></label>
  </div>
  <h3>Layanan</h3>
  <div id="items">
    <?php foreach ($f['items'] as $it): ?>
      <div class="item-row"><select name="item_layanan[]" aria-label="Layanan"><?= $opsiLayanan((string)$it['id_layanan']) ?></select>
        <input type="number" name="item_jumlah[]" value="<?= e($it['jumlah']) ?>" min="0" step="0.1" placeholder="Berat / jumlah" aria-label="Berat atau jumlah">
        <button type="button" class="btn btn-line btn-sm rm" aria-label="Hapus baris">Hapus</button></div>
    <?php endforeach; ?>
  </div>
  <template id="tpl"><div class="item-row"><select name="item_layanan[]" aria-label="Layanan"><?= $opsiLayanan('') ?></select>
    <input type="number" name="item_jumlah[]" min="0" step="0.1" placeholder="Berat / jumlah" aria-label="Berat atau jumlah"><button type="button" class="btn btn-line btn-sm rm">Hapus</button></div></template>
  <p><button type="button" class="btn btn-line btn-sm" id="add">+ Tambah layanan</button> <span class="muted">Estimasi total: <b id="est">Rp0</b></span></p>
  <div class="grid2">
    <label class="field"><span>Petugas penerima <?= ($old && $old['sumber_pesanan'] === 'public') ? '' : '*' ?></span><select name="id_petugas"><option value="">- Belum ada -</option>
      <?php foreach ($petugas as $p): ?><option value="<?= e($p['id_petugas']) ?>" <?= $p['id_petugas'] === $f['id_petugas'] ? 'selected' : '' ?>><?= e($p['nama_petugas']) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span>Status pesanan</span><select name="status"><?php foreach (STATUS_LABEL as $k => $l): ?><option value="<?= e($k) ?>" <?= $k === $f['status'] ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span>Biaya antar jemput (Rp)</span><input type="number" name="biaya_antar_jemput" value="<?= e($f['biaya_antar_jemput']) ?>" min="0" step="500"></label>
    <label class="field wide"><span>Catatan</span><textarea name="catatan" rows="2" placeholder="Contoh: pisahkan pakaian putih dan berwarna"><?= e($f['catatan']) ?></textarea></label>
  </div>
  <div class="row-end"><a class="btn btn-line" href="<?= e(url('admin/pesanan.php')) ?>">Batal</a><button class="btn"><?= $old ? 'Simpan perubahan' : 'Simpan pesanan' ?></button></div>
</form>
<script>
(function(){
  var box=document.getElementById('items'), est=document.getElementById('est');
  function hitung(){
    var t=0; box.querySelectorAll('.item-row').forEach(function(r){
      var o=r.querySelector('select').selectedOptions[0], q=parseFloat(r.querySelector('input').value)||0;
      if(o&&o.dataset.harga) t+=q*parseFloat(o.dataset.harga);
    });
    est.textContent='Rp'+Math.round(t).toLocaleString('id-ID');
  }
  document.getElementById('add').onclick=function(){ box.appendChild(document.getElementById('tpl').content.cloneNode(true)); };
  box.addEventListener('click',function(e){
    if(e.target.classList.contains('rm')){ if(box.children.length>1) e.target.closest('.item-row').remove(); hitung(); }
  });
  box.addEventListener('input',hitung); box.addEventListener('change',hitung); hitung();
})();
</script>
<?php admin_footer();
