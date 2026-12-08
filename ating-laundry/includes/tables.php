<?php
/**
 * Konfigurasi CRUD generik (admin/master.php?t=NAMA_TABEL).
 * type: text | tel | textarea | date | datetime | number | money | select | fk | bool | password
 */
return [

'pelanggan' => [
    'title' => 'Pelanggan', 'pk' => 'id_pelanggan', 'prefix' => 'C', 'pad' => 3, 'order' => 'id_pelanggan DESC',
    'list' => ['id_pelanggan' => 'ID', 'nama_pelanggan' => 'Nama', 'no_hp' => 'No. HP', 'alamat' => 'Alamat', 'tanggal_daftar' => 'Terdaftar'],
    'search' => ['nama_pelanggan', 'no_hp', 'alamat'],
    'fields' => [
        'nama_pelanggan' => ['label' => 'Nama pelanggan', 'type' => 'text', 'required' => 1, 'max' => 100],
        'no_hp' => ['label' => 'Nomor HP / WhatsApp', 'type' => 'tel', 'required' => 1, 'max' => 20, 'normalize' => 'hp'],
        'alamat' => ['label' => 'Alamat', 'type' => 'textarea', 'wide' => 1],
        'catatan' => ['label' => 'Catatan khusus', 'type' => 'textarea', 'wide' => 1],
        'tanggal_daftar' => ['label' => 'Tanggal daftar', 'type' => 'date', 'required' => 1, 'default' => 'today'],
    ],
],

'layanan' => [
    'title' => 'Layanan', 'pk' => 'id_layanan', 'prefix' => 'L', 'pad' => 2, 'order' => 'id_layanan',
    'list' => ['id_layanan' => 'ID', 'nama_layanan' => 'Layanan', 'satuan' => 'Satuan', 'harga' => 'Harga', 'estimasi_durasi_jam' => 'Estimasi (jam)', 'status_aktif' => 'Status'],
    'search' => ['nama_layanan'],
    'fields' => [
        'nama_layanan' => ['label' => 'Nama layanan', 'type' => 'text', 'required' => 1, 'max' => 100],
        'satuan' => ['label' => 'Satuan', 'type' => 'select', 'options' => ['kg' => 'kg', 'pcs' => 'pcs'], 'required' => 1],
        'harga' => ['label' => 'Harga per satuan (Rp)', 'type' => 'money', 'required' => 1],
        'estimasi_durasi_jam' => ['label' => 'Estimasi pengerjaan (jam)', 'type' => 'number', 'step' => 1, 'required' => 1],
        'status_aktif' => ['label' => 'Layanan aktif (tampil di halaman public)', 'type' => 'bool', 'default' => 1],
    ],
],

'petugas' => [
    'title' => 'Petugas', 'pk' => 'id_petugas', 'prefix' => 'PT', 'pad' => 2, 'order' => 'id_petugas',
    'list' => ['id_petugas' => 'ID', 'nama_petugas' => 'Nama', 'no_hp' => 'No. HP'],
    'search' => ['nama_petugas', 'no_hp'],
    'fields' => [
        'nama_petugas' => ['label' => 'Nama petugas', 'type' => 'text', 'required' => 1, 'max' => 100],
        'no_hp' => ['label' => 'Nomor HP', 'type' => 'tel', 'max' => 20, 'normalize' => 'hp'],
    ],
],

'mesin' => [
    'title' => 'Mesin', 'pk' => 'id_mesin', 'prefix' => 'M', 'pad' => 3, 'order' => 'id_mesin',
    'list' => ['id_mesin' => 'ID', 'nama_mesin' => 'Nama mesin', 'jenis_mesin' => 'Jenis', 'kapasitas_kg' => 'Kapasitas (kg)', 'status_mesin' => 'Status'],
    'search' => ['nama_mesin'],
    'fields' => [
        'nama_mesin' => ['label' => 'Nama mesin', 'type' => 'text', 'required' => 1, 'max' => 100],
        'jenis_mesin' => ['label' => 'Jenis mesin', 'type' => 'select', 'options' => ['cuci' => 'Mesin cuci', 'pengering' => 'Pengering'], 'required' => 1],
        'kapasitas_kg' => ['label' => 'Kapasitas (kg)', 'type' => 'number', 'step' => 0.5, 'required' => 1],
        'status_mesin' => ['label' => 'Status', 'type' => 'select', 'options' => ['tersedia' => 'Tersedia', 'dipakai' => 'Dipakai', 'rusak' => 'Rusak'], 'required' => 1, 'default' => 'tersedia'],
    ],
],

'bahan' => [
    'title' => 'Stok Bahan', 'pk' => 'id_bahan', 'prefix' => 'B', 'pad' => 2, 'order' => 'id_bahan',
    'list' => ['id_bahan' => 'ID', 'nama_bahan' => 'Bahan', 'stok' => 'Stok', 'satuan' => 'Satuan', 'stok_minimum' => 'Stok minimum'],
    'search' => ['nama_bahan'],
    'fields' => [
        'nama_bahan' => ['label' => 'Nama bahan', 'type' => 'text', 'required' => 1, 'max' => 100],
        'satuan' => ['label' => 'Satuan (liter, pack, ...)', 'type' => 'text', 'required' => 1, 'max' => 20],
        'stok' => ['label' => 'Stok tersedia', 'type' => 'number', 'step' => 0.01, 'required' => 1, 'default' => 0],
        'stok_minimum' => ['label' => 'Batas stok minimum', 'type' => 'number', 'step' => 0.01, 'required' => 1, 'default' => 0],
    ],
],

'proses_cucian' => [
    'title' => 'Proses Cucian', 'pk' => 'id_proses', 'prefix' => 'PR', 'pad' => 3, 'order' => 'id_proses DESC',
    'list' => ['id_proses' => 'ID', 'id_pesanan' => 'Nota', 'tahap' => 'Tahap', 'id_mesin' => 'Mesin', 'id_petugas' => 'Petugas', 'berat_dimuat_kg' => 'Berat (kg)', 'waktu_mulai' => 'Mulai', 'waktu_selesai' => 'Selesai'],
    'search' => ['id_proses', 'id_pesanan'],
    'fields' => [
        'id_pesanan' => ['label' => 'Pesanan', 'type' => 'fk', 'fk' => ['pesanan', 'id_pesanan', 'no_nota', 'tanggal_masuk DESC'], 'required' => 1],
        'tahap' => ['label' => 'Tahap', 'type' => 'select', 'options' => ['cuci' => 'Cuci', 'kering' => 'Kering'], 'required' => 1],
        'id_mesin' => ['label' => 'Mesin', 'type' => 'fk', 'fk' => ['mesin', 'id_mesin', 'nama_mesin', 'id_mesin'], 'required' => 1],
        'id_petugas' => ['label' => 'Petugas pelaksana', 'type' => 'fk', 'fk' => ['petugas', 'id_petugas', 'nama_petugas', 'id_petugas'], 'required' => 1],
        'berat_dimuat_kg' => ['label' => 'Berat dimuat (kg)', 'type' => 'number', 'step' => 0.1],
        'waktu_mulai' => ['label' => 'Waktu mulai', 'type' => 'datetime', 'default' => 'now'],
        'waktu_selesai' => ['label' => 'Waktu selesai', 'type' => 'datetime'],
    ],
    'validate' => function (array $d, ?array $old): ?string {
        $m = Database::one('SELECT kapasitas_kg, jenis_mesin FROM mesin WHERE id_mesin = ?', [$d['id_mesin']]);
        if ($m) {
            $perlu = $d['tahap'] === 'cuci' ? 'cuci' : 'pengering';
            if ($m['jenis_mesin'] !== $perlu) return 'Tahap ' . $d['tahap'] . ' harus memakai mesin ' . ($perlu === 'cuci' ? 'cuci' : 'pengering') . '.';
            if ($d['berat_dimuat_kg'] !== null && (float)$d['berat_dimuat_kg'] > (float)$m['kapasitas_kg']) {
                return 'Berat melebihi kapasitas mesin (' . (float)$m['kapasitas_kg'] . ' kg).';
            }
        }
        if ($d['waktu_mulai'] && $d['waktu_selesai'] && $d['waktu_selesai'] < $d['waktu_mulai']) return 'Waktu selesai tidak boleh sebelum waktu mulai.';
        return null;
    },
],

'pembayaran' => [
    'title' => 'Pembayaran', 'pk' => 'id_pembayaran', 'prefix' => 'BY', 'pad' => 3, 'order' => 'tanggal_bayar DESC',
    'list' => ['id_pembayaran' => 'ID', 'id_pesanan' => 'Nota', 'tanggal_bayar' => 'Tanggal', 'jumlah_bayar' => 'Jumlah', 'metode_bayar' => 'Metode', 'jenis_bayar' => 'Jenis'],
    'search' => ['id_pembayaran', 'id_pesanan'],
    'fields' => [
        'id_pesanan' => ['label' => 'Pesanan', 'type' => 'fk', 'fk' => ['pesanan', 'id_pesanan', 'no_nota', 'tanggal_masuk DESC'], 'required' => 1],
        'tanggal_bayar' => ['label' => 'Waktu pembayaran', 'type' => 'datetime', 'required' => 1, 'default' => 'now'],
        'jumlah_bayar' => ['label' => 'Jumlah bayar (Rp)', 'type' => 'money', 'required' => 1],
        'metode_bayar' => ['label' => 'Metode', 'type' => 'select', 'options' => ['tunai' => 'Tunai', 'transfer' => 'Transfer', 'QRIS' => 'QRIS'], 'required' => 1],
        'jenis_bayar' => ['label' => 'Jenis pembayaran', 'type' => 'select', 'options' => ['DP' => 'DP', 'cicilan' => 'Cicilan', 'pelunasan' => 'Pelunasan'], 'required' => 1],
    ],
    // total pembayaran tidak boleh melebihi tagihan
    'validate' => function (array $d, ?array $old): ?string {
        $p = Database::one('SELECT total_biaya + biaya_antar_jemput AS tagihan FROM pesanan WHERE id_pesanan = ?', [$d['id_pesanan']]);
        if (!$p) return 'Pesanan tidak ditemukan.';
        if ((float)$d['jumlah_bayar'] <= 0) return 'Jumlah bayar harus lebih dari 0.';
        $paid = (float)Database::val(
            'SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran WHERE id_pesanan = ? AND id_pembayaran <> ?',
            [$d['id_pesanan'], $old['id_pembayaran'] ?? '']
        );
        $sisa = (float)$p['tagihan'] - $paid;
        if ((float)$d['jumlah_bayar'] > $sisa + 0.001) {
            return 'Pembayaran melebihi tagihan. Sisa tagihan pesanan ini ' . rupiah(max(0, $sisa)) . '.';
        }
        return null;
    },
],

'pemakaian_bahan' => [
    'title' => 'Pemakaian Bahan', 'pk' => 'id_pemakaian', 'prefix' => 'PB', 'pad' => 3, 'order' => 'id_pemakaian DESC',
    'list' => ['id_pemakaian' => 'ID', 'id_proses' => 'Proses', 'id_bahan' => 'Bahan', 'jumlah_dipakai' => 'Jumlah dipakai'],
    'search' => ['id_pemakaian', 'id_proses'],
    'fields' => [
        'id_proses' => ['label' => 'Proses cucian', 'type' => 'fk', 'fk' => ['proses_cucian', 'id_proses', 'id_proses', 'id_proses DESC'], 'required' => 1],
        'id_bahan' => ['label' => 'Bahan', 'type' => 'fk', 'fk' => ['bahan', 'id_bahan', 'nama_bahan', 'nama_bahan'], 'required' => 1],
        'jumlah_dipakai' => ['label' => 'Jumlah dipakai', 'type' => 'number', 'step' => 0.01, 'required' => 1],
    ],
    // stok bahan ikut berubah saat pemakaian dicatat, diubah, atau dihapus
    'on_save' => function ($id, ?array $old, ?array $new): void {
        if ($old) stok_ubah($old['id_bahan'], (float)$old['jumlah_dipakai']);
        if ($new) stok_ubah($new['id_bahan'], -(float)$new['jumlah_dipakai']);
    },
    'validate' => fn(array $d, ?array $old): ?string => (float)$d['jumlah_dipakai'] <= 0 ? 'Jumlah dipakai harus lebih dari 0.' : null,
],

'pengguna' => [
    'title' => 'Pengguna', 'pk' => 'id_pengguna', 'auto' => true, 'order' => 'id_pengguna', 'admin_only' => true,
    'list' => ['id_pengguna' => 'ID', 'username' => 'Username', 'role' => 'Peran', 'id_petugas' => 'Petugas', 'status_aktif' => 'Status'],
    'search' => ['username'],
    'fields' => [
        'username' => ['label' => 'Username', 'type' => 'text', 'required' => 1, 'max' => 50],
        'password' => ['label' => 'Password (kosongkan jika tidak diubah)', 'type' => 'password', 'min' => 6],
        'role' => ['label' => 'Peran', 'type' => 'select', 'options' => ['admin' => 'Admin', 'petugas' => 'Petugas'], 'required' => 1],
        'id_petugas' => ['label' => 'Terhubung ke petugas', 'type' => 'fk', 'fk' => ['petugas', 'id_petugas', 'nama_petugas', 'id_petugas']],
        'status_aktif' => ['label' => 'Akun aktif', 'type' => 'bool', 'default' => 1],
    ],
    'validate' => function (array $d, ?array $old): ?string {
        if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $d['username'])) return 'Username 3-50 karakter: huruf, angka, titik, atau garis bawah.';
        if ($d['role'] === 'petugas' && empty($d['id_petugas'])) return 'Akun petugas harus terhubung ke data petugas.';
        if (!$old && empty($d['password'])) return 'Password wajib diisi untuk akun baru.';
        if ($old && (int)$old['id_pengguna'] === Auth::user()['id'] && (!$d['status_aktif'] || $d['role'] !== 'admin') && $old['role'] === 'admin') {
            return 'Anda tidak dapat menonaktifkan atau menurunkan akun admin yang sedang dipakai.';
        }
        return null;
    },
    'can_delete' => fn(array $old): ?string => (int)$old['id_pengguna'] === Auth::user()['id'] ? 'Akun yang sedang dipakai tidak dapat dihapus.' : null,
],

];
