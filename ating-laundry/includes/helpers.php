<?php
const STATUS_LABEL = [
    'diterima' => 'Menunggu',
    'diproses' => 'Diproses',
    'selesai'  => 'Siap Diambil',
    'diambil'  => 'Sudah Diambil',
];

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function asset(string $f): string { return url('assets/' . $f); }

function redirect(string $path): void
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flash_show(): void
{
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) {
        echo '<div class="alert alert-' . e($t) . '" role="status">' . e($m) . '</div>';
    }
    unset($_SESSION['flash']);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['_csrf'] ?? ''))) {
        http_response_code(419);
        exit('Sesi formulir kedaluwarsa. Kembali dan muat ulang halaman.');
    }
}

function rupiah($n): string { return 'Rp' . number_format((float)$n, 0, ',', '.'); }

function tgl(?string $dt, bool $jam = false): string
{
    if (!$dt) return '-';
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($dt);
    $s = date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
    return $jam ? $s . ', ' . date('H.i', $t) : $s;
}

function badge(string $status): string
{
    return '<span class="badge b-' . e($status) . '">' . e(STATUS_LABEL[$status] ?? $status) . '</span>';
}

function normalize_hp(string $hp): ?string
{
    $d = preg_replace('/\D+/', '', $hp);
    if (str_starts_with($d, '62')) $d = '0' . substr($d, 2);
    elseif (str_starts_with($d, '8')) $d = '0' . $d;
    return (preg_match('/^0\d{8,14}$/', $d)) ? $d : null;
}

function next_id(string $table, string $col, string $prefix, int $pad = 3): string
{
    $len = strlen($prefix) + 1;
    $max = (int)Database::val(
        "SELECT MAX(CAST(SUBSTRING(`$col`, $len) AS UNSIGNED)) FROM `$table` WHERE `$col` LIKE ?",
        [$prefix . '%']
    );
    return $prefix . str_pad((string)($max + 1), $pad, '0', STR_PAD_LEFT);
}

/** Nomor nota acak (tidak berurutan) supaya sulit ditebak: AT-261121-K7M2 */
function new_nota(): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $r = '';
        for ($i = 0; $i < 4; $i++) $r .= $chars[random_int(0, strlen($chars) - 1)];
        $nota = 'AT-' . date('ymd') . '-' . $r;
    } while (Database::val('SELECT COUNT(*) FROM pesanan WHERE no_nota = ?', [$nota]));
    return $nota;
}

/** Ubah stok bahan (delta negatif = berkurang). Melempar RuntimeException bila stok kurang. */
function stok_ubah(string $idBahan, float $delta): void
{
    if ($delta == 0.0) return;
    $st = Database::run('UPDATE bahan SET stok = stok + ? WHERE id_bahan = ? AND stok + ? >= 0', [$delta, $idBahan, $delta]);
    if ($st->rowCount() === 0) throw new RuntimeException('Stok bahan tidak cukup untuk pemakaian ini.');
}

function paginate(int $total, int $per, int $page): array
{
    $pages = max(1, (int)ceil($total / $per));
    $page = min(max(1, $page), $pages);
    return [$page, $pages, ($page - 1) * $per];
}

function pager(int $page, int $pages): string
{
    if ($pages <= 1) return '';
    $q = $_GET; $out = '<nav class="pager" aria-label="Halaman">';
    for ($i = 1; $i <= $pages; $i++) {
        $q['p'] = $i;
        $out .= '<a href="?' . e(http_build_query($q)) . '"' . ($i === $page ? ' class="on" aria-current="page"' : '') . '>' . $i . '</a>';
    }
    return $out . '</nav>';
}
