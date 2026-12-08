<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (Auth::check()) redirect('admin/index.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $_SESSION['login_try'] = array_values(array_filter($_SESSION['login_try'] ?? [], fn($t) => $t > time() - 600));
    if (count($_SESSION['login_try']) >= 6) {
        $err = 'Terlalu banyak percobaan masuk. Coba lagi dalam beberapa menit.';
    } elseif (Auth::login(trim((string)($_POST['username'] ?? '')), (string)($_POST['password'] ?? ''))) {
        unset($_SESSION['login_try']);
        redirect('admin/index.php');
    } else {
        $_SESSION['login_try'][] = time();
        $err = 'Username atau password salah, atau akun tidak aktif.';
    }
}
html_head('Masuk');
?>
<body class="login"><main class="card login-box">
  <?= logo('ADMIN PANEL') ?>
  <h1>Masuk ke dashboard</h1><p class="muted">Khusus admin dan petugas.</p>
  <?php if ($err): ?><div class="alert alert-err" role="alert"><?= e($err) ?></div><?php endif; ?>
  <form method="post" class="form"><?= csrf_field() ?>
    <label class="field"><span>Username</span><input name="username" autocomplete="username" required autofocus></label>
    <label class="field"><span>Password</span><input name="password" type="password" autocomplete="current-password" required></label>
    <button class="btn">Masuk</button>
  </form>
  <p><a class="back" href="<?= e(url('index.php')) ?>">&larr; Kembali ke halaman public</a></p>
</main></body></html>
