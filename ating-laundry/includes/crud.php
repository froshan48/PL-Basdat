<?php
/* Mesin CRUD generik: dipakai oleh admin/master.php */

function crud_input_value(array $f, $v): string
{
    if ($v === null) return '';
    if ($f['type'] === 'datetime') return $v === '' ? '' : date('Y-m-d\TH:i', strtotime((string)$v));
    return (string)$v;
}

function crud_default(array $f)
{
    $d = $f['default'] ?? '';
    if ($d === 'today') return date('Y-m-d');
    if ($d === 'now') return date('Y-m-d H:i:s');
    return $d;
}

function crud_fk_options(array $f): array
{
    [$tbl, $key, $label, $order] = array_pad($f['fk'], 4, null);
    $rows = Database::all("SELECT `$key` AS k, `$label` AS l FROM `$tbl` ORDER BY " . ($order ?: $label));
    return array_column($rows, 'l', 'k');
}

/** Membaca & memvalidasi $_POST. Mengembalikan [data, errors]. */
function crud_collect(array $c, ?array $old): array
{
    $data = []; $err = [];
    foreach ($c['fields'] as $name => $f) {
        $raw = $_POST[$name] ?? '';
        $raw = is_string($raw) ? trim($raw) : '';
        $label = $f['label'];
        $type = $f['type'];

        if ($type === 'bool') { $data[$name] = isset($_POST[$name]) ? 1 : 0; continue; }

        if ($type === 'password') {
            if ($raw === '') { if (!$old) $data[$name] = ''; continue; }   // kosong saat edit = tidak diubah
            if (strlen($raw) < ($f['min'] ?? 6)) { $err[] = 'Password minimal ' . ($f['min'] ?? 6) . ' karakter.'; continue; }
            $data[$name] = $raw; continue;
        }

        if ($raw === '') {
            if (!empty($f['required'])) $err[] = $label . ' wajib diisi.';
            $data[$name] = null; continue;
        }
        if (!empty($f['max']) && mb_strlen($raw) > $f['max']) $err[] = $label . ' maksimal ' . $f['max'] . ' karakter.';

        switch ($type) {
            case 'number': case 'money':
                $raw = str_replace(',', '.', $raw);
                if (!is_numeric($raw) || (float)$raw < 0) { $err[] = $label . ' harus berupa angka (tidak negatif).'; }
                break;
            case 'date':
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) || !strtotime($raw)) $err[] = $label . ' tidak valid.';
                break;
            case 'datetime':
                $raw = str_replace('T', ' ', $raw);
                if (strlen($raw) === 16) $raw .= ':00';
                if (!strtotime($raw)) $err[] = $label . ' tidak valid.';
                break;
            case 'select':
                if (!isset($f['options'][$raw])) $err[] = $label . ' tidak valid.';
                break;
            case 'fk':
                if (!array_key_exists($raw, crud_fk_options($f))) $err[] = $label . ' tidak valid.';
                break;
        }
        if (($f['normalize'] ?? '') === 'hp') {
            $hp = normalize_hp($raw);
            if ($hp === null) $err[] = $label . ' tidak valid (contoh: 081234567890).'; else $raw = $hp;
        }
        $data[$name] = $raw;
    }
    if (isset($data['password']) && $data['password'] !== '' && $data['password'] !== null) {
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
    }
    return [$data, $err];
}

function crud_save(array $c, array $data, ?array $old): ?string
{
    $t = $c['t']; $pk = $c['pk']; $pdo = Database::pdo();
    try {
        $pdo->beginTransaction();
        if (isset($c['validate']) && ($m = $c['validate']($data, $old))) { $pdo->rollBack(); return $m; }
        if ($old) {
            $id = $old[$pk];
            $sets = implode(',', array_map(fn($k) => "`$k`=?", array_keys($data)));
            Database::run("UPDATE `$t` SET $sets WHERE `$pk`=?", [...array_values($data), $id]);
        } else {
            if (empty($c['auto'])) { $id = next_id($t, $pk, $c['prefix'], $c['pad']); $data = [$pk => $id] + $data; }
            $cols = implode(',', array_map(fn($k) => "`$k`", array_keys($data)));
            $qs = implode(',', array_fill(0, count($data), '?'));
            Database::run("INSERT INTO `$t` ($cols) VALUES ($qs)", array_values($data));
            if (!empty($c['auto'])) $id = (int)$pdo->lastInsertId();
        }
        if (isset($c['on_save'])) $c['on_save']($id, $old, array_merge($old ?? [], $data, [$pk => $id]));
        $pdo->commit();
        return null;
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return $e->getMessage();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if (str_contains($e->getMessage(), 'username')) return 'Username sudah dipakai.';
        if (str_contains($e->getMessage(), 'id_petugas')) return 'Petugas tersebut sudah memiliki akun.';
        return 'Data tidak dapat disimpan. Periksa kembali isian Anda.';
    }
}

function crud_delete(array $c, string $id): void
{
    $t = $c['t']; $pk = $c['pk']; $pdo = Database::pdo();
    $old = Database::one("SELECT * FROM `$t` WHERE `$pk`=?", [$id]);
    if (!$old) { flash('err', 'Data tidak ditemukan.'); return; }
    if (isset($c['can_delete']) && ($m = $c['can_delete']($old))) { flash('err', $m); return; }
    try {
        $pdo->beginTransaction();
        Database::run("DELETE FROM `$t` WHERE `$pk`=?", [$id]);
        if (isset($c['on_save'])) $c['on_save']($id, $old, null);
        $pdo->commit();
        flash('ok', 'Data berhasil dihapus.');
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('err', $e->getMessage());
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('err', 'Data tidak dapat dihapus karena masih dipakai oleh data lain.');
    }
}

function crud_cell(array $c, string $col, array $row, array $maps): string
{
    $v = $row[$col];
    if ($v === null || $v === '') return '<span class="muted">-</span>';
    $f = $c['fields'][$col] ?? null;
    if (!$f) return e($v);
    switch ($f['type']) {
        case 'money': return e(rupiah($v));
        case 'bool': return $v ? '<span class="badge b-selesai">Aktif</span>' : '<span class="badge b-off">Nonaktif</span>';
        case 'datetime': return e(tgl($v, true));
        case 'date': return e(tgl($v));
        case 'number': return e(rtrim(rtrim(number_format((float)$v, 2, ',', '.'), '0'), ','));
        case 'fk': return e($maps[$col][$v] ?? $v);
        case 'textarea': return e(mb_strimwidth($v, 0, 60, '…'));
        case 'select': return e($f['options'][$v] ?? $v);
    }
    return e($v);
}

function crud_run(string $t): void
{
    $all = require __DIR__ . '/tables.php';
    if (!isset($all[$t])) { http_response_code(404); exit('Data tidak ditemukan.'); }
    $c = $all[$t]; $c['t'] = $t; $pk = $c['pk'];
    if (!empty($c['admin_only'])) Auth::requireAdmin(); else Auth::require();

    $self = url('admin/master.php?t=' . $t);
    $a = $_GET['a'] ?? 'list';
    $id = (string)($_GET['id'] ?? ($_POST['id'] ?? ''));
    $errors = []; $old = null; $vals = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $do = $_POST['do'] ?? '';
        if ($do === 'delete') { crud_delete($c, $id); redirect('admin/master.php?t=' . $t); }
        if ($do === 'save') {
            $old = $id !== '' ? Database::one("SELECT * FROM `$t` WHERE `$pk`=?", [$id]) : null;
            if ($id !== '' && !$old) { flash('err', 'Data tidak ditemukan.'); redirect('admin/master.php?t=' . $t); }
            [$data, $errors] = crud_collect($c, $old);
            if (!$errors && ($m = crud_save($c, $data, $old))) $errors[] = $m;
            if (!$errors) { flash('ok', 'Data berhasil disimpan.'); redirect('admin/master.php?t=' . $t); }
            $a = $old ? 'edit' : 'new';
            $vals = $_POST;
        }
    }

    admin_header($c['title'], $t, 'Admin / ' . $c['title']);

    /* ---------- FORM ---------- */
    if ($a === 'new' || $a === 'edit') {
        if ($a === 'edit' && !$old) {
            $old = Database::one("SELECT * FROM `$t` WHERE `$pk`=?", [$id]);
            if (!$old) { echo '<div class="alert alert-err">Data tidak ditemukan.</div>'; admin_footer(); return; }
        }
        if (!$vals) {
            foreach ($c['fields'] as $n => $f) {
                $vals[$n] = $old ? ($old[$n] ?? null) : ($_GET[$n] ?? crud_default($f));
            }
        }
        echo '<a class="btn btn-line" href="' . e($self) . '">&larr; Kembali ke daftar</a>';
        foreach ($errors as $m) echo '<div class="alert alert-err" role="alert">' . e($m) . '</div>';
        echo '<form method="post" action="' . e($self) . '" class="card form" autocomplete="off">' . csrf_field()
           . '<input type="hidden" name="do" value="save"><input type="hidden" name="id" value="' . e($old[$pk] ?? '') . '">'
           . '<h2>' . ($old ? 'Edit ' : 'Tambah ') . e(strtolower($c['title'])) . ($old ? ' <small class="muted">' . e($old[$pk]) . '</small>' : '') . '</h2><div class="grid2">';
        foreach ($c['fields'] as $n => $f) {
            $v = crud_input_value($f, $vals[$n] ?? null);
            $req = !empty($f['required']) ? ' required' : '';
            $wide = !empty($f['wide']) ? ' wide' : '';
            if ($f['type'] === 'bool') {
                $chk = (!empty($vals[$n]) && $vals[$n] !== '0') ? ' checked' : '';
                echo '<label class="check' . $wide . '"><input type="checkbox" name="' . e($n) . '" value="1"' . $chk . '> ' . e($f['label']) . '</label>';
                continue;
            }
            echo '<label class="field' . $wide . '"><span>' . e($f['label']) . (!empty($f['required']) ? ' *' : '') . '</span>';
            switch ($f['type']) {
                case 'textarea':
                    echo '<textarea name="' . e($n) . '" rows="3">' . e($v) . '</textarea>'; break;
                case 'select': case 'fk':
                    $opts = $f['type'] === 'select' ? $f['options'] : crud_fk_options($f);
                    echo '<select name="' . e($n) . '"' . $req . '>' . (empty($f['required']) || $f['type'] === 'fk' && empty($f['required']) ? '<option value="">- Tidak dipilih -</option>' : '<option value="">Pilih...</option>');
                    foreach ($opts as $k => $l) echo '<option value="' . e($k) . '"' . ((string)$k === $v ? ' selected' : '') . '>' . e($l) . '</option>';
                    echo '</select>'; break;
                case 'number':
                    echo '<input type="number" name="' . e($n) . '" value="' . e($v) . '" min="0" step="' . e($f['step'] ?? 1) . '"' . $req . '>'; break;
                case 'money':
                    echo '<input type="number" name="' . e($n) . '" value="' . e($v) . '" min="0" step="500"' . $req . '>'; break;
                case 'password':
                    echo '<input type="password" name="' . e($n) . '" autocomplete="new-password"' . ($old ? '' : ' required') . '>'; break;
                default:
                    $type = ['tel' => 'tel', 'date' => 'date', 'datetime' => 'datetime-local'][$f['type']] ?? 'text';
                    echo '<input type="' . $type . '" name="' . e($n) . '" value="' . e($v) . '"' . (!empty($f['max']) ? ' maxlength="' . (int)$f['max'] . '"' : '') . $req . '>';
            }
            echo '</label>';
        }
        echo '</div><div class="row-end"><a class="btn btn-line" href="' . e($self) . '">Batal</a><button class="btn">Simpan</button></div></form>';
        admin_footer(); return;
    }

    /* ---------- DAFTAR ---------- */
    $q = trim((string)($_GET['q'] ?? ''));
    $where = ''; $params = [];
    if ($q !== '') {
        $where = ' WHERE ' . implode(' OR ', array_map(fn($s) => "`$s` LIKE ?", $c['search']));
        $params = array_fill(0, count($c['search']), '%' . $q . '%');
    }
    $total = (int)Database::val("SELECT COUNT(*) FROM `$t`$where", $params);
    [$page, $pages, $off] = paginate($total, 15, (int)($_GET['p'] ?? 1));
    $rows = Database::all("SELECT * FROM `$t`$where ORDER BY {$c['order']} LIMIT 15 OFFSET $off", $params);
    $maps = [];
    foreach ($c['fields'] as $n => $f) if ($f['type'] === 'fk') $maps[$n] = crud_fk_options($f);

    echo '<div class="toolbar"><form method="get" class="search"><input type="hidden" name="t" value="' . e($t) . '">'
       . '<input type="search" name="q" value="' . e($q) . '" placeholder="Cari ' . e(strtolower($c['title'])) . '..." aria-label="Cari">'
       . '<button class="btn btn-sm">Cari</button>' . ($q !== '' ? '<a class="btn btn-line btn-sm" href="' . e($self) . '">Bersihkan</a>' : '') . '</form>'
       . '<a class="btn" href="' . e($self . '&a=new') . '">+ Tambah ' . e(strtolower($c['title'])) . '</a></div>'
       . '<div class="card tbl-wrap"><table class="tbl"><thead><tr>';
    foreach ($c['list'] as $label) echo '<th>' . e($label) . '</th>';
    echo '<th>Aksi</th></tr></thead><tbody>';
    if (!$rows) echo '<tr><td colspan="' . (count($c['list']) + 1) . '" class="empty">Belum ada data. Klik "Tambah" untuk membuat data pertama.</td></tr>';
    foreach ($rows as $r) {
        echo '<tr>';
        foreach ($c['list'] as $col => $_) {
            $extra = ($t === 'bahan' && $col === 'stok' && (float)$r['stok'] <= (float)$r['stok_minimum']) ? ' <span class="badge b-diterima">Menipis</span>' : '';
            echo '<td>' . crud_cell($c, $col, $r, $maps) . $extra . '</td>';
        }
        echo '<td class="actions"><a class="btn btn-sm" href="' . e($self . '&a=edit&id=' . urlencode((string)$r[$pk])) . '">Edit</a>'
           . '<form method="post" action="' . e($self) . '" data-confirm="Data ' . e($r[$pk]) . ' akan dihapus. Pastikan data yang dipilih sudah benar.">' . csrf_field()
           . '<input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="' . e($r[$pk]) . '"><button class="btn btn-sm btn-danger">Hapus</button></form></td></tr>';
    }
    echo '</tbody></table></div><p class="muted small">' . $total . ' data</p>' . pager($page, $pages);
    admin_footer();
}
