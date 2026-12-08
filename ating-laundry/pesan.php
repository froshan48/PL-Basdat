<?php
require_once __DIR__ . '/includes/bootstrap.php';
$layanan = Database::all('SELECT * FROM layanan WHERE status_aktif = 1 ORDER BY id_layanan');
$err = []; $v = ['nama' => '', 'no_hp' => '', 'alamat' => '', 'catatan' => '', 'layanan' => []];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v = [
        'nama' => trim((string)($_POST['nama'] ?? '')), 'no_hp' => trim((string)($_POST['no_hp'] ?? '')),
        'alamat' => trim((string)($_POST['alamat'] ?? '')), 'catatan' => trim((string)($_POST['catatan'] ?? '')),
        'layanan' => array_values(array_filter((array)($_POST['layanan'] ?? []), 'is_string')),
    ];
    if (!empty($_POST['website'])) { redirect('index.php'); }          // honeypot anti-bot
    $hp = normalize_hp($v['no_hp']);
    if ($v['nama'] === '' || mb_strlen($v['nama']) > 100) $err[] = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
    if ($hp === null) $err[] = 'Nomor HP tidak valid. Contoh: 081234567890.';
    if (!$v['layanan']) $err[] = 'Pilih minimal satu layanan.';
    if (mb_strlen($v['alamat']) > 500 || mb_strlen($v['catatan']) > 500) $err[] = 'Alamat dan catatan maksimal 500 karakter.';
    if (($_SESSION['last_post'] ?? 0) > time() - 5) $err[] = 'Mohon tunggu beberapa detik sebelum mengirim lagi.';

    if (!$err) {
        try {
            $items = array_map(fn($id) => ['id_layanan' => $id, 'jumlah' => 0], $v['layanan']);
            $r = Pesanan::create([
                'nama' => $v['nama'], 'no_hp' => $hp, 'alamat' => $v['alamat'], 'catatan' => $v['catatan'],
                'sumber' => 'public', 'id_petugas' => null, 'items' => $items,
            ]);
            $_SESSION['last_post'] = time();
            $_SESSION['last_order'] = ['nota' => $r['nota']];
            redirect('sukses.php');
        } catch (RuntimeException $e) { $err[] = $e->getMessage(); }
    }
}
public_header('Buat pesanan', '');
?>
<section class="wrap narrow-top">
  <p class="crumb"><a href="<?= e(url('index.php')) ?>">Beranda</a> / Pemesanan</p>
  <h1 class="h1s">Buat pesanan laundry</h1><p class="muted">Isi data berikut. Tidak perlu membuat akun untuk memesan.</p>
  <div class="order-grid">
    <form method="post" class="card form" novalidate><?= csrf_field() ?>
      <?php foreach ($err as $m): ?><div class="alert alert-err" role="alert"><?= e($m) ?></div><?php endforeach; ?>
      <h2>1. Data pelanggan</h2>
      <div class="grid2">
        <label class="field"><span>Nama lengkap *</span><input name="nama" value="<?= e($v['nama']) ?>" maxlength="100" placeholder="Masukkan nama lengkap" required></label>
        <label class="field"><span>Nomor HP *</span><input name="no_hp" type="tel" value="<?= e($v['no_hp']) ?>" maxlength="20" placeholder="Masukkan nomor HP" required></label>
        <label class="field wide"><span>Alamat penjemputan (kosongkan jika antar sendiri)</span><textarea name="alamat" rows="2" maxlength="500" placeholder="Masukkan alamat penjemputan"><?= e($v['alamat']) ?></textarea></label>
      </div>
      <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
      <h2>2. Pilih layanan</h2><p class="muted">Boleh memilih lebih dari satu layanan.</p>
      <div class="pick">
        <?php foreach ($layanan as $l): ?>
          <label class="pick-row"><input type="checkbox" name="layanan[]" value="<?= e($l['id_layanan']) ?>" <?= in_array($l['id_layanan'], $v['layanan'], true) ? 'checked' : '' ?>>
            <span class="pick-body"><span><?= e($l['nama_layanan']) ?> &bull; <?= e(rupiah($l['harga'])) ?>/<?= e($l['satuan']) ?></span>
            <em class="off">Pilih</em><em class="on">Terpilih</em></span></label>
        <?php endforeach; ?>
      </div>
      <label class="field"><span>Catatan pesanan (opsional)</span><textarea name="catatan" rows="2" maxlength="500" placeholder="Contoh: pisahkan pakaian putih dan berwarna"><?= e($v['catatan']) ?></textarea></label>
      <div class="row-between"><small class="muted">Dengan mengirim pesanan, data digunakan untuk proses laundry.</small><button class="btn">Kirim Pesanan</button></div>
    </form>
    <aside class="card side-note"><h2>Ringkasan pesanan</h2><p class="muted">Estimasi biaya</p><strong>Dihitung setelah berat/jumlah dikonfirmasi</strong><hr>
      <h4>Informasi penting</h4>
      <p class="muted small">Simpan nomor nota setelah pesanan berhasil dibuat. Gunakan nomor nota dan nomor HP untuk mengecek status.</p>
      <p class="muted small">Pembayaran dilakukan sesuai konfirmasi petugas.</p></aside>
  </div>
  <p><a class="back" href="<?= e(url('index.php')) ?>">&larr; Kembali ke Beranda</a></p>
</section>
<?php public_footer();
