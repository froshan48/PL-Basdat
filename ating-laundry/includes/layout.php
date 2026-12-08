<?php
function logo(string $sub = ''): string
{
    $logoImage = asset('images/logo.png');
    $fallback = '<span class="logo-mark" aria-hidden="true">✦</span>';
    $image = '<img class="logo-image" src="' . e($logoImage) . '" alt="" onerror="this.style.display=\'none\'">';
    return '<span class="logo">' . $image . $fallback . '<span class="logo-text">ating laundry' .
           ($sub ? '<small>' . e($sub) . '</small>' : '') . '</span></span>';
}

function html_head(string $title): void
{
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>' . e($title) . ' | ' . e(APP_NAME) . '</title>'
       . '<link rel="stylesheet" href="' . e(asset('style.css')) . '"></head>';
}

/* ================= PUBLIC ================= */
function public_header(string $title, string $active = ''): void
{
    html_head($title);
    $nav = [
        'beranda' => ['Beranda', 'index.php'],
        'layanan' => ['Layanan', 'index.php#layanan'],
        'cara'    => ['Cara Kerja', 'index.php#cara-kerja'],
        'tentang' => ['Tentang Kami', 'index.php#lokasi'],
        'cek'     => ['Cek Pesanan', 'cek.php'],
    ];
    echo '<body class="pub"><header class="pub-head"><div class="wrap bar">'
       . '<a href="' . e(url('index.php')) . '" aria-label="Beranda">' . logo() . '</a><nav class="pub-nav" aria-label="Menu utama">';
    foreach ($nav as $k => [$label, $href]) {
        echo '<a href="' . e(url($href)) . '"' . ($k === $active ? ' class="on"' : '') . '>' . e($label) . '</a>';
    }
    echo '</nav><a class="btn" href="' . e(url('pesan.php')) . '">Pesan Sekarang</a></div></header><main>';
}

function public_footer(): void
{
    echo '</main><footer class="pub-foot"><div class="wrap foot-grid">'
       . '<div><strong class="foot-brand">ating laundry</strong><p class="muted">Laundry praktis untuk keseharianmu. Bersih, rapi, dan siap menemani aktivitasmu setiap hari.</p></div>'
       . '<div><h4>Hubungi admin</h4><p class="muted">WhatsApp admin</p>'
       . (WA_LINK ? '<a class="wa" href="' . e(WA_LINK) . '">' . e(WA_ADMIN) . '</a>' : '<span class="wa">' . e(WA_ADMIN) . '</span>')
       . '</div><div><h4>Informasi outlet</h4><p class="muted">' . e(OUTLET_ALAMAT) . '</p><p class="muted">' . e(OUTLET_JAM) . '</p></div>'
       . '</div><div class="wrap foot-bar"><span>&copy; ' . date('Y') . ' ' . e(APP_NAME) . '</span>'
       . '<a href="' . e(url('admin/login.php')) . '">Masuk petugas</a></div></footer></body></html>';
}

/* ================= ADMIN ================= */
function admin_menu(): array
{
    $m = [
        'index'     => ['Dashboard', 'admin/index.php', false],
        'pesanan'   => ['Pesanan', 'admin/pesanan.php', false],
        'pelanggan' => ['Pelanggan', 'admin/master.php?t=pelanggan', false],
        'layanan'   => ['Layanan', 'admin/master.php?t=layanan', false],
        'petugas'   => ['Petugas', 'admin/master.php?t=petugas', false],
        'proses_cucian'   => ['Proses Cucian', 'admin/master.php?t=proses_cucian', false],
        'mesin'     => ['Mesin', 'admin/master.php?t=mesin', false],
        'pembayaran' => ['Pembayaran', 'admin/master.php?t=pembayaran', false],
        'bahan'     => ['Stok Bahan', 'admin/master.php?t=bahan', false],
        'pemakaian_bahan' => ['Pemakaian Bahan', 'admin/master.php?t=pemakaian_bahan', false],
        'laporan'   => ['Laporan', 'admin/laporan.php', false],
        'pengguna'  => ['Pengguna', 'admin/master.php?t=pengguna', true],
    ];
    return $m;
}

function admin_header(string $title, string $active, string $crumb = ''): void
{
    Auth::require();
    $u = Auth::user();
    html_head($title);
    echo '<body class="adm"><aside class="side"><a class="side-logo" href="' . e(url('admin/index.php')) . '">' . logo('ADMIN PANEL') . '</a>'
       . '<nav aria-label="Menu admin">';
    foreach (admin_menu() as $k => [$label, $href, $adminOnly]) {
        if ($adminOnly && !Auth::isAdmin()) continue;
        echo '<a href="' . e(url($href)) . '"' . ($k === $active ? ' class="on"' : '') . '>' . e($label) . '</a>';
    }
    echo '</nav><div class="side-foot"><a href="' . e(url('index.php')) . '" target="_blank" rel="noopener">Lihat halaman public</a></div></aside>'
       . '<div class="main"><header class="top"><div><div class="crumb">' . e($crumb ?: 'Admin') . '</div><h1>' . e($title) . '</h1></div>'
       . '<div class="who"><span>' . e($u['nama']) . ' <em>' . ($u['role'] === 'admin' ? 'Administrator' : 'Petugas') . '</em></span>'
       . '<form method="post" action="' . e(url('admin/logout.php')) . '">' . csrf_field() . '<button class="btn btn-line btn-sm">Keluar</button></form></div></header><div class="content">';
    flash_show();
}

function admin_footer(): void
{
    echo '</div></div><dialog id="konfirmasi"><form method="dialog"><h3 id="k-judul">Hapus data ini?</h3>'
       . '<p class="muted" id="k-teks"></p><div class="row-end"><button value="batal" class="btn btn-line">Batal</button>'
       . '<button value="ya" class="btn btn-danger">Ya, hapus</button></div></form></dialog>'
       . '<script>
document.addEventListener("submit",function(ev){
  var f=ev.target; if(!f.dataset||!f.dataset.confirm||f.dataset.ok) return;
  ev.preventDefault();
  var d=document.getElementById("konfirmasi");
  document.getElementById("k-teks").textContent=f.dataset.confirm;
  d.returnValue="";
  d.onclose=function(){ if(d.returnValue==="ya"){ f.dataset.ok="1"; f.submit(); } };
  d.showModal();
});
</script></body></html>';
}
