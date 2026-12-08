<?php
require_once __DIR__ . '/includes/bootstrap.php';
$hasil = null; $err = ''; $nota = ''; $hp = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nota = strtoupper(trim((string)($_POST['nota'] ?? '')));
    $hp = trim((string)($_POST['no_hp'] ?? ''));
    // pembatasan percobaan: maks 8 kali per 10 menit per sesi
    $_SESSION['cek'] = array_values(array_filter($_SESSION['cek'] ?? [], fn($t) => $t > time() - 600));
    if (count($_SESSION['cek']) >= 8) {
        $err = 'Terlalu banyak percobaan. Coba lagi dalam beberapa menit.';
    } else {
        $_SESSION['cek'][] = time();
        $n = normalize_hp($hp);
        if ($nota === '' || $n === null) {
            $err = 'Isi nomor nota dan nomor HP dengan benar.';
        } else {
            $hasil = Database::one(
                'SELECT p.id_pesanan, p.no_nota, p.tanggal_masuk, p.estimasi_selesai, p.status_pesanan
                 FROM pesanan p JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
                 WHERE p.no_nota = ? AND pl.no_hp = ?', [$nota, $n]);
            if (!$hasil) $err = 'Pesanan tidak ditemukan. Periksa kembali nomor nota dan nomor HP.';
        }
    }
}
public_header('Cek pesanan', 'cek');
$tahap = ['diterima', 'diproses', 'selesai', 'diambil'];
?>
<section class="wrap narrow-top">
  <h1 class="h1s">Cek status laundry</h1><p class="muted">Masukkan nomor nota dan nomor HP yang terdaftar.</p>
  <div class="cek-grid">
    <form method="post" class="card form"><?= csrf_field() ?>
      <?php if ($err): ?><div class="alert alert-err" role="alert"><?= e($err) ?></div><?php endif; ?>
      <label class="field"><span>Nomor nota</span><input name="nota" value="<?= e($nota) ?>" placeholder="Contoh: AT-261121-K7M2" required></label>
      <label class="field"><span>Nomor HP</span><input name="no_hp" type="tel" value="<?= e($hp) ?>" placeholder="Contoh: 081234567890" required></label>
      <button class="btn">Cek Pesanan</button>
    </form>
    <?php if ($hasil):
        $items = Database::all('SELECT l.nama_layanan FROM detail_pesanan d JOIN layanan l ON l.id_layanan = d.id_layanan WHERE d.id_pesanan = ?', [$hasil['id_pesanan']]);
        $idx = array_search($hasil['status_pesanan'], $tahap, true); ?>
      <div class="card result">
        <h2><?= e($hasil['no_nota']) ?> <?= badge($hasil['status_pesanan']) ?></h2>
        <ol class="timeline">
          <?php foreach ($tahap as $i => $s): ?>
            <li class="<?= $i < $idx ? 'done' : ($i === $idx ? 'now' : '') ?>"><?= e(STATUS_LABEL[$s]) ?></li>
          <?php endforeach; ?>
        </ol>
        <dl class="kv"><dt>Layanan</dt><dd><?= e(implode(', ', array_column($items, 'nama_layanan'))) ?></dd>
          <dt>Tanggal masuk</dt><dd><?= e(tgl($hasil['tanggal_masuk'], true)) ?></dd>
          <dt>Estimasi selesai</dt><dd><?= e(tgl($hasil['estimasi_selesai'], true)) ?></dd></dl>
        <p class="muted small">Untuk rincian biaya dan pembayaran, hubungi admin.</p>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php public_footer();
