<?php
require_once __DIR__ . '/includes/bootstrap.php';
$o = $_SESSION['last_order'] ?? null;
if (!$o) redirect('pesan.php');
public_header('Pesanan diterima', '');
?>
<section class="wrap narrow-top"><div class="card done">
  <h1 class="h1s">Pesanan kamu sudah kami terima</h1>
  <p class="muted">Simpan nomor nota ini. Nomor nota hanya ditampilkan di halaman ini.</p>
  <div class="nota"><?= e($o['nota']) ?></div>
  <p>Petugas akan mengonfirmasi berat/jumlah cucian dan total biaya. Pantau status pesanan kapan saja dengan nomor nota dan nomor HP yang kamu isi.</p>
  <div class="btn-row"><a class="btn" href="<?= e(url('cek.php')) ?>">Cek Status Pesanan</a><a class="btn btn-line" href="<?= e(url('index.php')) ?>">Kembali ke Beranda</a></div>
</div></section>
<?php public_footer();
