<?php
require_once __DIR__ . '/includes/bootstrap.php';
$layanan = Database::all('SELECT * FROM layanan WHERE status_aktif = 1 ORDER BY id_layanan');
$deskripsi = [
    'Cuci Kering Lipat' => 'Cuci bersih, kering, dan lipat rapi.',
    'Cuci Setrika' => 'Pakaian bersih dan siap digunakan.',
    'Setrika Saja' => 'Rapikan pakaian tanpa proses cuci.',
    'Express Cuci Setrika' => 'Selesai dalam sekitar 6 jam.',
    'Bedcover' => 'Perawatan khusus untuk bedcover.',
    'Selimut' => 'Selimut bersih, wangi, dan lembut.',
];

/* Gambar layanan. Jika file belum tersedia, kartu tetap tampil tanpa gambar rusak. */
function gambar_layanan(string $nama): string
{
    $nama = strtolower($nama);
    if (str_contains($nama, 'express')) return 'service-express.jpg';
    if (str_contains($nama, 'bedcover')) return 'service-bedcover.jpg';
    if (str_contains($nama, 'selimut')) return 'service-selimut.jpg';
    if (str_contains($nama, 'setrika')) return 'service-setrika.jpg';
    return 'service-cuci.jpg';
}

public_header('Beranda', 'beranda');
?>

<!-- HERO SECTION -->
<section class="wrap hero hero-modern">
  <div class="hero-copy">
    <p class="eyebrow"><span class="eyebrow-dot"></span> LAUNDRY PRAKTIS UNTUK HARI YANG LEBIH RINGAN</p>
    <h1>Pakaian bersih,<br><span>waktu lebih lega.</span></h1>
    <p class="lead">Layanan laundry yang praktis dan terpercaya. Serahkan urusan cucian kepada kami, lalu gunakan waktumu untuk hal yang lebih penting.</p>
    <div class="btn-row">
      <a class="btn" href="<?= e(url('pesan.php')) ?>">Pesan Sekarang <span aria-hidden="true">→</span></a>
      <a class="btn btn-line" href="<?= e(url('cek.php')) ?>">Cek Status Pesanan</a>
    </div>
    <div class="hero-benefits">
      <span><i class="mini-check">✓</i> Proses transparan</span>
      <span><i class="mini-check">✓</i> Harga jelas</span>
      <span><i class="mini-check">✓</i> Hasil terawat</span>
    </div>
  </div>

  <div class="hero-visual">
    <img src="<?= e(asset('images/hero-laundry.jpg')) ?>" alt="Layanan Ating Laundry dengan pakaian bersih dan rapi" class="hero-photo"
         onerror="this.style.display='none';this.nextElementSibling.style.display='grid';">
    <div class="hero-image-fallback" aria-hidden="true">
      <span class="fallback-icon">✦</span>
      <strong>Foto hero belum ditambahkan</strong>
      <small>Masukkan gambar dengan nama <b>hero-laundry.jpg</b></small>
    </div>
    <div class="hero-floating-card">
      <span class="floating-icon">✦</span>
      <span><b>Fresh &amp; clean</b><small>Pakaian bersih, hati tenang</small></span>
    </div>
    <div class="hero-deco hero-deco-one"></div>
    <div class="hero-deco hero-deco-two"></div>
  </div>
</section>

<!-- TRUST / KEUNGGULAN -->
<section class="wrap">
  <div class="strip strip-modern">
    <div class="strip-intro"><small>KENAPA ATING LAUNDRY?</small><b>Perawatan yang lebih praktis</b></div>
    <div class="trust-item"><span class="trust-icon">₨</span><span><b>Harga transparan</b><small>Biaya jelas sejak awal</small></span></div>
    <div class="trust-item"><span class="trust-icon">◷</span><span><b>Proses teratur</b><small>Status pesanan mudah dicek</small></span></div>
    <div class="trust-item"><span class="trust-icon">✧</span><span><b>Hasil terawat</b><small>Bersih dan rapi</small></span></div>
  </div>
</section>

<!-- LAYANAN -->
<section class="wrap sect sect-modern" id="layanan">
  <div class="section-heading">
    <div><p class="section-kicker">PILIHAN LAYANAN</p><h2>Layanan kami</h2><p class="muted">Pilih layanan sesuai kebutuhan pakaian dan perlengkapan rumahmu.</p></div>
    <a class="text-link" href="<?= e(url('pesan.php')) ?>">Lihat cara pemesanan <span>→</span></a>
  </div>
  <div class="cards cards-modern">
    <?php foreach ($layanan as $l): ?>
      <?php $gambar = gambar_layanan((string)$l['nama_layanan']); ?>
      <article class="svc svc-modern">
        <div class="svc-photo-wrap">
          <img src="<?= e(asset('images/' . $gambar)) ?>" alt="<?= e($l['nama_layanan']) ?>" class="svc-photo"
               onerror="this.style.display='none';this.nextElementSibling.style.display='grid';">
          <div class="svc-photo-fallback" aria-hidden="true"><span>✦</span><small>Foto layanan</small></div>
        </div>
        <div class="svc-content"><small class="svc-label">ATING LAUNDRY</small>
          <h3><?= e($l['nama_layanan']) ?></h3>
          <strong><?= e(rupiah($l['harga'])) ?> <span>/ <?= e($l['satuan']) ?></span></strong>
          <p class="muted"><?= e($deskripsi[$l['nama_layanan']] ?? 'Estimasi ' . $l['estimasi_durasi_jam'] . ' jam.') ?></p>
        </div>
      </article>
    <?php endforeach; ?>
    <?php if (!$layanan): ?><p class="muted">Daftar layanan belum tersedia.</p><?php endif; ?>
  </div>
</section>

<!-- CARA KERJA -->
<section class="wrap sect sect-modern" id="cara-kerja">
  <div class="section-heading"><div><p class="section-kicker">LANGKAH MUDAH</p><h2>Mudah dalam tiga langkah</h2><p class="muted">Pemesanan sederhana tanpa perlu membuat akun.</p></div></div>
  <div class="steps steps-modern">
    <div><span class="step-icon">01</span><h3>Isi data pesanan</h3><p class="muted">Pilih layanan dan masukkan kontak.</p></div>
    <div><span class="step-icon">02</span><h3>Kami proses cucian</h3><p class="muted">Pantau status pesanan melalui nomor nota.</p></div>
    <div><span class="step-icon">03</span><h3>Ambil pakaian bersih</h3><p class="muted">Pakaian siap diambil sesuai estimasi.</p></div>
  </div>
</section>

<!-- CEK PESANAN CTA -->
<section class="wrap"><div class="cta cta-modern"><div><small>SUDAH MEMESAN?</small><h2>Cek status laundry kamu.</h2><p>Masukkan nomor nota dan nomor HP yang terdaftar.</p></div><a class="btn btn-light" href="<?= e(url('cek.php')) ?>">Cek Pesanan <span>→</span></a></div></section>

<!-- LOKASI OUTLET -->
<section class="wrap sect loc loc-modern" id="lokasi">
  <div><p class="section-kicker">KUNJUNGI KAMI</p><h2>Kunjungi Ating Laundry</h2><p class="muted">Antar dan ambil cucian langsung di outlet kami.</p>
    <div class="outlet-info"><span class="outlet-icon">⌖</span><div><h4>Alamat outlet</h4><p><?= e(OUTLET_ALAMAT) ?></p></div></div>
    <div class="outlet-info"><span class="outlet-icon">◷</span><div><h4>Jam operasional</h4><p><?= e(OUTLET_JAM) ?></p></div></div>
    <?php if (MAPS_LINK): ?><a class="btn btn-line" href="<?= e(MAPS_LINK) ?>" target="_blank" rel="noopener">Buka di Google Maps</a><?php endif; ?></div>
  <div class="map map-modern"><div class="map-pin"><span class="map-pin-icon">⌖</span><b>ating laundry</b><span class="muted"><?= e(MAPS_LINK ? 'Lokasi outlet' : 'Tambahkan tautan Google Maps pada konfigurasi') ?></span></div></div>
</section>
<?php public_footer(); ?>
