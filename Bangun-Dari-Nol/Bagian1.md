# 🛠️ Membangun Ating Laundry dari File Kosong — BAGIAN 1: Fondasi & Login

**Cara memakai:** ketik (jangan hanya copy-paste) kode di tiap langkah, lalu jalankan **Titik Uji**. Setiap langkah punya: 🎯 **Tujuan** → 💻 **Kode** → 🔍 **Penjelasan** → ✅ **Titik uji**.

**Peta 3 bagian**
| Bagian | Isi |
|---|---|
| **1 (ini)** | Folder, database, config, bootstrap, Database, helpers, Auth, layout, login/logout, dashboard sementara |
| 2 | `Pesanan.php`, halaman pelanggan (`index`, `pesan`, `sukses`, `cek`), pesanan admin (`pesanan`, `form`, `detail`), data contoh |
| 3 | CRUD generik (`tables.php`, `crud.php`, `master.php`), dashboard final, laporan, CSS, `.htaccess` |

---

## LANGKAH 1 — Siapkan Kerangka Folder

🎯 **Tujuan:** menyiapkan rumah untuk semua file.

Di `C:\xampp\htdocs\` buat folder berikut (kosong dulu):

```
ating-laundry/
├── admin/
├── includes/
├── config/
├── database/
└── assets/
```

🔍 **Kenapa dipisah?**
- `admin/` = halaman petugas (wajib login).
- `includes/` = "dapur": logika yang dipakai banyak halaman (supaya tidak copy-paste).
- `config/` = pengaturan & rahasia (password DB).
- `database/` = skrip SQL.
- `assets/` = CSS & gambar.

Prinsip: **halaman = tampilan, includes = logika, config = pengaturan, database = data.**

---

## LANGKAH 2 — Buat Database

🎯 **Tujuan:** membuat 11 tabel tempat semua data disimpan.

💻 Buat file `database/db_laundry.sql`:

```sql
DROP DATABASE IF EXISTS db_laundry;
CREATE DATABASE db_laundry CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_laundry;

CREATE TABLE pelanggan (
  id_pelanggan VARCHAR(10) PRIMARY KEY,
  nama_pelanggan VARCHAR(100) NOT NULL,
  no_hp VARCHAR(20) NOT NULL,
  alamat TEXT,
  catatan TEXT,
  tanggal_daftar DATE NOT NULL,
  INDEX idx_pelanggan_hp (no_hp)
);

CREATE TABLE petugas (
  id_petugas VARCHAR(10) PRIMARY KEY,
  nama_petugas VARCHAR(100) NOT NULL,
  no_hp VARCHAR(20)
);

CREATE TABLE pengguna (
  id_pengguna INT AUTO_INCREMENT PRIMARY KEY,
  id_petugas VARCHAR(10) NULL UNIQUE,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','petugas') NOT NULL,
  status_aktif BOOLEAN NOT NULL DEFAULT TRUE,
  FOREIGN KEY (id_petugas) REFERENCES petugas(id_petugas)
);

CREATE TABLE layanan (
  id_layanan VARCHAR(10) PRIMARY KEY,
  nama_layanan VARCHAR(100) NOT NULL,
  satuan ENUM('kg','pcs') NOT NULL,
  harga DECIMAL(12,2) NOT NULL,
  estimasi_durasi_jam INT NOT NULL,
  status_aktif BOOLEAN NOT NULL DEFAULT TRUE
);

CREATE TABLE mesin (
  id_mesin VARCHAR(10) PRIMARY KEY,
  nama_mesin VARCHAR(100) NOT NULL,
  jenis_mesin ENUM('cuci','pengering') NOT NULL,
  kapasitas_kg DECIMAL(6,2) NOT NULL,
  status_mesin ENUM('tersedia','dipakai','rusak') NOT NULL DEFAULT 'tersedia'
);

CREATE TABLE bahan (
  id_bahan VARCHAR(10) PRIMARY KEY,
  nama_bahan VARCHAR(100) NOT NULL,
  satuan VARCHAR(20) NOT NULL,
  stok DECIMAL(10,2) NOT NULL DEFAULT 0,
  stok_minimum DECIMAL(10,2) NOT NULL DEFAULT 0
);

CREATE TABLE pesanan (
  id_pesanan VARCHAR(10) PRIMARY KEY,
  no_nota VARCHAR(30) NOT NULL UNIQUE,
  id_pelanggan VARCHAR(10) NOT NULL,
  id_petugas VARCHAR(10) NULL,
  sumber_pesanan ENUM('public','admin') NOT NULL DEFAULT 'admin',
  tanggal_masuk DATETIME NOT NULL,
  estimasi_selesai DATETIME,
  tanggal_diambil DATETIME,
  status_pesanan ENUM('diterima','diproses','selesai','diambil') NOT NULL DEFAULT 'diterima',
  total_biaya DECIMAL(12,2) NOT NULL DEFAULT 0,
  biaya_antar_jemput DECIMAL(12,2) NOT NULL DEFAULT 0,
  catatan TEXT,
  FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan),
  FOREIGN KEY (id_petugas) REFERENCES petugas(id_petugas)
);

CREATE TABLE detail_pesanan (
  id_detail VARCHAR(10) PRIMARY KEY,
  id_pesanan VARCHAR(10) NOT NULL,
  id_layanan VARCHAR(10) NOT NULL,
  jumlah DECIMAL(10,2) NOT NULL,
  harga_satuan DECIMAL(12,2) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE,
  FOREIGN KEY (id_layanan) REFERENCES layanan(id_layanan)
);

CREATE TABLE proses_cucian (
  id_proses VARCHAR(10) PRIMARY KEY,
  id_pesanan VARCHAR(10) NOT NULL,
  id_mesin VARCHAR(10) NOT NULL,
  id_petugas VARCHAR(10) NOT NULL,
  tahap ENUM('cuci','kering') NOT NULL,
  berat_dimuat_kg DECIMAL(6,2),
  waktu_mulai DATETIME,
  waktu_selesai DATETIME,
  FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan),
  FOREIGN KEY (id_mesin) REFERENCES mesin(id_mesin),
  FOREIGN KEY (id_petugas) REFERENCES petugas(id_petugas)
);

CREATE TABLE pembayaran (
  id_pembayaran VARCHAR(10) PRIMARY KEY,
  id_pesanan VARCHAR(10) NOT NULL,
  tanggal_bayar DATETIME NOT NULL,
  jumlah_bayar DECIMAL(12,2) NOT NULL,
  metode_bayar ENUM('tunai','transfer','QRIS') NOT NULL,
  jenis_bayar ENUM('DP','cicilan','pelunasan') NOT NULL,
  FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan)
);

CREATE TABLE pemakaian_bahan (
  id_pemakaian VARCHAR(10) PRIMARY KEY,
  id_proses VARCHAR(10) NOT NULL,
  id_bahan VARCHAR(10) NOT NULL,
  jumlah_dipakai DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (id_proses) REFERENCES proses_cucian(id_proses),
  FOREIGN KEY (id_bahan) REFERENCES bahan(id_bahan)
);

-- ===== DATA AWAL (master). Data pesanan contoh ditambahkan di Bagian 2 =====
INSERT INTO layanan VALUES
('L01','Cuci Kering Lipat','kg',6000,48,TRUE),
('L02','Cuci Setrika','kg',8000,48,TRUE),
('L03','Setrika Saja','kg',5000,24,TRUE),
('L04','Express Cuci Setrika','kg',11000,6,TRUE),
('L05','Bedcover','pcs',25000,72,TRUE),
('L06','Selimut','pcs',20000,72,TRUE);

INSERT INTO bahan VALUES
('B01','Deterjen cair','liter',12,3),
('B02','Pewangi/pelembut','liter',8,2),
('B03','Plastik kemasan','pack',5,1);

INSERT INTO petugas VALUES
('PT01','Marlina','081200000001'),
('PT02','Petugas Simulasi 1','081200000002'),
('PT03','Petugas Simulasi 2','081200000003');

INSERT INTO mesin VALUES
('M001','Mesin Cuci 1','cuci',8,'tersedia'),
('M002','Mesin Cuci 2','cuci',8,'tersedia'),
('M003','Mesin Pengering 1','pengering',8,'tersedia'),
('M004','Mesin Pengering 2','pengering',8,'tersedia');

-- admin / admin123  dan  marlina / petugas123 (password disimpan sebagai hash bcrypt)
INSERT INTO pengguna (id_petugas, username, password, role, status_aktif) VALUES
(NULL,'admin','$2y$12$Y7rDDvJoW/JbkAqQxIeke.axqkyZj88vW72KFtwMolhPm.0FDIqDi','admin',TRUE),
('PT01','marlina','$2y$12$hNbaLdsgMJlGQA0LAPEOsOdqZiuqbiCwJB6Fh2uzx5mnT6OwvTpHC','petugas',TRUE);
```

🔍 **Penjelasan bagian penting**

| Potongan | Arti & kegunaan |
|---|---|
| `DROP DATABASE IF EXISTS` | Hapus database lama agar impor bisa diulang bersih. ⚠️ **Data lama hilang.** |
| `utf8mb4` | Mendukung semua karakter (termasuk emoji) |
| `PRIMARY KEY` | Identitas unik tiap baris |
| `FOREIGN KEY ... REFERENCES` | Menjaga relasi: pesanan **harus** punya pelanggan yang benar-benar ada |
| `ON DELETE CASCADE` | Hapus pesanan → detailnya ikut terhapus |
| `ENUM(...)` | Kolom hanya boleh berisi pilihan tertentu (status, peran, dll.) |
| `DECIMAL(12,2)` | Angka uang dengan 2 desimal, tepat (float bisa selisih) |
| `id_petugas ... NULL` di `pesanan` | Pesanan online belum punya petugas |
| `no_nota UNIQUE` | Tak boleh ada nota kembar |
| `pengguna.id_petugas UNIQUE NULL` | Satu petugas maksimal satu akun; admin boleh NULL |
| `harga_satuan` di `detail_pesanan` | **Snapshot** harga (nota lama tak berubah saat harga naik) |
| `INSERT ... VALUES` | Mengisi data awal agar aplikasi bisa langsung dicoba |
| Password `$2y$12$...` | Hasil `password_hash` (bcrypt), bukan teks asli |

✅ **Titik uji 2:** buka `http://localhost/phpmyadmin` → tab **Import** → pilih file ini → **Go**. Database `db_laundry` harus muncul dengan 9–11 tabel (semua 11 dibuat) dan tabel `layanan` berisi 6 baris.

---

## LANGKAH 3 — `config/config.php`

🎯 **Tujuan:** satu tempat untuk semua pengaturan, supaya mengganti password DB atau nama usaha tidak perlu mencari di banyak file.

💻
```php
<?php
// ====== Pengaturan koneksi database ======
const DB_HOST = 'localhost';
const DB_NAME = 'db_laundry';
const DB_USER = 'root';
const DB_PASS = '';          // XAMPP default kosong

// ====== Informasi usaha (tampil di halaman public) ======
const APP_NAME      = 'Ating Laundry';
const OUTLET_ALAMAT = 'Jl. Letjen Suprapto 22-41, Baru Ulu, Kec. Balikpapan Barat, Kota Balikpapan';
const OUTLET_JAM    = 'Setiap hari, 07.30 - 20.00 WITA';
const WA_ADMIN      = '08xx-xxxx-xxxx';   // ganti dengan nomor WhatsApp admin
const WA_LINK       = '';                 // contoh: https://wa.me/628123456789
const MAPS_LINK     = '';                 // tautan Google Maps outlet

date_default_timezone_set('Asia/Makassar');
```

🔍 **Penjelasan**
- `<?php` membuka mode PHP. File ini **tidak** memakai `?>` penutup (aman, mencegah spasi tak sengaja).
- `const NAMA = nilai;` membuat **konstanta**: nilai tetap, bisa dipakai di mana saja (`DB_HOST`, `APP_NAME`).
- `date_default_timezone_set('Asia/Makassar')` membuat `date()` memakai WITA (Balikpapan), jadi jam di nota tidak meleset.
- Nilai kosong `WA_LINK`/`MAPS_LINK` nanti memicu teks placeholder di halaman publik.

✅ **Titik uji 3:** belum ada yang bisa diuji sendiri; lanjut.

---

## LANGKAH 4 — `includes/bootstrap.php`

🎯 **Tujuan:** "menyalakan lampu dan kompor" di awal **setiap** halaman: session, config, alamat dasar, dan semua alat.

💻
```php
<?php
declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
require_once __DIR__ . '/../config/config.php';

$__b = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
if (str_ends_with($__b, '/admin')) $__b = substr($__b, 0, -6);
define('BASE_URL', $__b);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Pesanan.php';
require_once __DIR__ . '/layout.php';
```

🔍 **Penjelasan baris demi baris**

| Kode | Arti & kegunaan |
|---|---|
| `declare(strict_types=1)` | Pemeriksaan tipe data lebih ketat → bug cepat ketahuan |
| `session_status() === PHP_SESSION_NONE` | Mulai session hanya jika belum berjalan |
| `session_set_cookie_params(httponly, samesite=Lax)` | Cookie sesi tak bisa dibaca JavaScript (anti XSS curi sesi) dan tak ikut dikirim dari situs lain (anti CSRF) |
| `session_start()` | Mengaktifkan `$_SESSION` (memori per pengunjung) |
| `require_once ... config.php` | Memuat pengaturan. `__DIR__` = folder file ini, `..` = naik satu tingkat |
| `dirname($_SERVER['SCRIPT_NAME'])` | Folder halaman yang sedang dibuka, mis. `/ating-laundry/admin` |
| `str_replace('\\','/')` | Windows memakai `\`, URL memakai `/` |
| `rtrim(..., '/')` | Buang `/` di akhir |
| `str_ends_with(..., '/admin')` lalu `substr(...,0,-6)` | Jika halaman di folder admin, buang `/admin` (6 karakter) agar `BASE_URL` selalu menunjuk akar aplikasi |
| `define('BASE_URL', ...)` | Simpan sebagai konstanta |
| 5 `require_once` terakhir | Memuat semua alat. `_once` = tak dimuat dua kali |

**Kenapa BASE_URL otomatis?** Aplikasi bisa ditaruh di folder mana saja tanpa mengubah link satu per satu.

> ⚠️ File `Pesanan.php` dan `helpers.php` dll. belum ada. Kita buat bertahap; **jangan buka halaman dulu** sampai langkah 9 selesai (atau buat file kosong `<?php` sementara untuk `Pesanan.php`).

**Sementara:** buat `includes/Pesanan.php` berisi hanya `<?php` agar tidak error. Nanti diisi di Bagian 2.

---

## LANGKAH 5 — `includes/Database.php`

🎯 **Tujuan:** satu pintu resmi ke MySQL. Halaman lain cukup menulis `Database::all(...)`.

💻
```php
<?php
class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            try {
                self::$pdo = new PDO(
                    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                    DB_USER, DB_PASS,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                        PDO::MYSQL_ATTR_FOUND_ROWS => true,
                    ]
                );
                self::$pdo->exec("SET time_zone = '" . date('P') . "'");
            } catch (PDOException $e) {
                http_response_code(500);
                exit('Koneksi database gagal. Periksa config/config.php dan pastikan db_laundry sudah diimpor.');
            }
        }
        return self::$pdo;
    }

    public static function run(string $sql, array $params = []): PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $r = self::run($sql, $params)->fetch();
        return $r === false ? null : $r;
    }

    public static function val(string $sql, array $params = [])
    {
        $r = self::run($sql, $params)->fetchColumn();
        return $r === false ? null : $r;
    }
}
```

🔍 **Penjelasan**

| Bagian | Arti & kegunaan |
|---|---|
| `private static ?PDO $pdo = null` | Tempat menyimpan **satu** koneksi. `private` = hanya class ini yang boleh akses; `?PDO` = PDO atau null |
| `if (self::$pdo === null)` | Pola **singleton**: koneksi dibuat sekali, dipakai ulang → hemat |
| `new PDO('mysql:host=...')` | Membuka koneksi ke MySQL |
| `ERRMODE_EXCEPTION` | Error SQL dilempar sebagai exception → bisa `try/catch` dan memicu rollback |
| `FETCH_ASSOC` | Hasil berupa `['kolom' => nilai]` |
| `EMULATE_PREPARES => false` | Memakai prepared statement asli (anti SQL injection lebih kuat) |
| `MYSQL_ATTR_FOUND_ROWS` | `rowCount()` menghitung baris yang **cocok**; dipakai nanti di `stok_ubah` |
| `SET time_zone = date('P')` | Jam MySQL = jam PHP (`+08:00`), sehingga `NOW()` konsisten |
| `catch ... exit(...)` | Gagal koneksi → pesan umum, tidak membocorkan detail |
| `run()` | `prepare` (siapkan SQL berlubang `?`) → `execute` (isi lubang) |
| `all()` / `one()` / `val()` | Ambil banyak baris / satu baris (atau null) / satu nilai |

**Contoh pakai:**
```php
$layanan = Database::all('SELECT * FROM layanan WHERE status_aktif = ?', [1]);
$jumlah  = Database::val('SELECT COUNT(*) FROM pesanan');
```

✅ **Titik uji 5** (sementara, setelah langkah 6): nanti kita tes lewat login.

---

## LANGKAH 6 — `includes/helpers.php`

🎯 **Tujuan:** kotak peralatan kecil yang dipakai di mana-mana.

💻
```php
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
```

🔍 **Penjelasan per kelompok**

**1. `STATUS_LABEL`** — peta nilai database → label manusia. Satu tempat untuk ganti kata ("Siap Diambil"). Dipakai `badge()`, dropdown status, dan validasi status.

**2. `e()` — anti XSS.** `htmlspecialchars` mengubah `<` jadi `&lt;`, dst. Aturan emas: **semua teks dari pengguna/database yang dicetak ke HTML dibungkus `e()`**. Contoh: nama `<script>x</script>` tampil sebagai teks, tidak dieksekusi.

**3. `url()` / `asset()`** — membangun link dari `BASE_URL`. `ltrim($path,'/')` membuang `/` ganda.

**4. `redirect()`** — kirim header `Location` lalu **`exit`** (wajib; tanpa itu kode di bawahnya tetap jalan).

**5. Flash message** — pesan sekali tampil. `flash('ok','...')` menyimpan di session; halaman berikutnya `flash_show()` mencetak lalu `unset` menghapusnya. Berguna karena setelah `redirect` data lokal hilang, tapi session bertahan.

**6. CSRF (3 fungsi)**
- `csrf_token()` buat token acak 64 karakter hex (sekali per sesi).
- `csrf_field()` input tersembunyi yang ditaruh di **setiap form POST**.
- `csrf_check()` bandingkan token form dengan token sesi pakai `hash_equals` (aman dari serangan waktu). Beda → HTTP **419**.
Tujuan: situs jahat tidak bisa menyuruh browser kamu mengirim form ke aplikasi kita, karena tidak tahu token rahasianya.

**7. `rupiah()`** — `number_format(angka, 0 desimal, ',' desimal, '.' ribuan)` → `Rp30.000`.

**8. `tgl()`** — format `25 Okt 2026, 08.00`; kosong → `-`. `?string` artinya boleh `null`.

**9. `badge()`** — cetak `<span class="badge b-selesai">Siap Diambil</span>`; `??` jaga-jaga status tak dikenal.

**10. `normalize_hp()`** — lihat langkah: buang non-angka → `62...` jadi `0...` → `8...` jadi `08...` → cocokkan regex `^0\d{8,14}$` (0 + 8–14 angka). Gagal = `null`. Mengapa? HP adalah kunci pencarian pesanan; format harus seragam.

**11. `next_id()`** — mencari angka terbesar setelah prefix (`SUBSTRING`, `CAST ... UNSIGNED`, `MAX`), tambah 1, `str_pad` isi nol di depan: `P007` → `P008`. (Kelemahan: `MAX()+1` bisa bentrok jika dua simpan bersamaan; PK menolak duplikat.)

**12. `new_nota()`** — 4 karakter acak dari alfabet tanpa `I,O,0,1`; `random_int` aman kriptografis; `do...while` ulang bila nota sudah ada.

**13. `stok_ubah()`** — satu `UPDATE` dengan syarat `stok + ? >= 0`. Gagal syarat → 0 baris cocok → throw. Pengecekan & perubahan **atomik**.

**14. `paginate()` & `pager()`** — hitung jumlah halaman & offset SQL; `pager` mencetak link halaman sambil mempertahankan parameter GET lain (`http_build_query`).

✅ **Titik uji 6:** buat file sementara `tes.php` di akar proyek:
```php
<?php
require_once __DIR__ . '/includes/bootstrap.php';
echo rupiah(30000), '<br>', normalize_hp('+62 812-3456-0001'), '<br>', new_nota(), '<br>', next_id('petugas','id_petugas','PT',2);
```
Buka `localhost/ating-laundry/tes.php`. Harus tampil `Rp30.000`, `081234560001`, nota acak `AT-…`, dan `PT04`. (Karena `Auth.php` & `layout.php` belum ada, buat dulu file kosong berisi `<?php` agar `require_once` tidak error; kita isi di langkah berikut.) Hapus `tes.php` setelah berhasil.

---

## LANGKAH 7 — `includes/Auth.php`

🎯 **Tujuan:** "satpam": cek siapa yang login dan apa haknya.

💻
```php
<?php
class Auth
{
    public static function login(string $username, string $password): bool
    {
        $u = Database::one(
            'SELECT u.*, p.nama_petugas FROM pengguna u LEFT JOIN petugas p ON p.id_petugas = u.id_petugas
             WHERE u.username = ? AND u.status_aktif = 1',
            [$username]
        );
        // verifikasi tetap dijalankan agar waktu respons seragam
        $hash = $u['password'] ?? '$2y$12$invalidinvalidinvalidinvalidinvalidinvalidinvalidinvalidi';
        if (!password_verify($password, $hash) || !$u) return false;

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int)$u['id_pengguna'],
            'username' => $u['username'],
            'role' => $u['role'],
            'id_petugas' => $u['id_petugas'],
            'nama' => $u['nama_petugas'] ?: ucfirst($u['username']),
        ];
        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public static function user(): ?array { return $_SESSION['user'] ?? null; }
    public static function check(): bool { return isset($_SESSION['user']); }
    public static function isAdmin(): bool { return (self::user()['role'] ?? '') === 'admin'; }

    public static function require(): void
    {
        if (!self::check()) redirect('admin/login.php');
    }

    public static function requireAdmin(): void
    {
        self::require();
        if (!self::isAdmin()) {
            flash('err', 'Menu ini hanya dapat diakses oleh admin.');
            redirect('admin/index.php');
        }
    }
}
```

🔍 **Penjelasan**

| Bagian | Arti & kegunaan |
|---|---|
| Query `pengguna LEFT JOIN petugas` | Ambil akun aktif + nama petugas. **LEFT JOIN**: admin tanpa petugas tetap ketemu |
| `$u['password'] ?? 'hash palsu'` | Bila username tak ada, tetap verifikasi ke hash palsu → waktu respons sama, penyerang tak bisa membedakan "user tak ada" vs "password salah" |
| `password_verify(ketikan, hash)` | Mencocokkan password dengan hash bcrypt (hash tak bisa dibalik) |
| `session_regenerate_id(true)` | Ganti ID sesi saat login → cegah *session fixation* |
| `$_SESSION['user'] = [...]` | Simpan data minimum (bukan password!) |
| `$u['nama_petugas'] ?: ucfirst(username)` | Pakai nama petugas; admin tanpa petugas → username berhuruf awal besar |
| `logout()` | Kosongkan array & hancurkan sesi |
| `require()` | Penjaga halaman admin: belum login → lempar ke login |
| `requireAdmin()` | Lapis kedua: login tapi bukan admin → pesan + ke dashboard |

**Autentikasi** = "kamu siapa" (`login`). **Otorisasi** = "kamu boleh apa" (`requireAdmin`).

---

## LANGKAH 8 — `includes/layout.php`

🎯 **Tujuan:** kerangka HTML (kepala, menu, kaki) yang dipakai semua halaman, jadi halaman cukup mengisi bagian isinya.

💻
```php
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
```

🔍 **Penjelasan**

| Fungsi | Kegunaan |
|---|---|
| `logo($sub)` | Gambar logo + simbol ✦ cadangan. `onerror` menyembunyikan gambar jika `logo.png` belum ada → simbol tetap tampil |
| `html_head($title)` | `<head>`: charset, viewport (responsif), judul, link CSS |
| `public_header/footer` | Bingkai halaman pelanggan. `$active` menyorot menu aktif. Pola: **header → isi halaman → footer** |
| `admin_menu()` | Daftar menu: `[label, link, adminOnly]` — satu tempat mengatur menu |
| `admin_header()` | **Memanggil `Auth::require()`** → otomatis semua halaman admin terlindungi. Menyembunyikan menu admin-only dari petugas, mencetak nama user, tombol Keluar (form POST + CSRF), lalu `flash_show()` |
| `admin_footer()` | Menutup layout + `<dialog>` konfirmasi hapus + JavaScript: form dengan atribut `data-confirm` **ditahan** (`preventDefault`), dialog tampil; bila user pilih "Ya" → `f.submit()` |

**Mengapa `f.dataset.ok="1"` sebelum `submit()`?** Supaya pengiriman ulang tidak dicegat lagi oleh listener yang sama (mencegah loop).

**Mengapa `Auth::require()` di `admin_header`?** Sehingga halaman admin tidak mungkin lupa dilindungi.

---

## LANGKAH 9 — Login, Logout, dan Dashboard Sementara

🎯 **Tujuan:** bisa masuk dan melihat halaman admin kosong yang terlindungi.

### 9a. `admin/login.php`
```php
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
```

🔍 **Alur kode (urutan eksekusi)**
1. Muat bootstrap. Sudah login? → langsung ke dashboard.
2. Jika **POST** (form dikirim): `csrf_check()` dulu.
3. **Rate limit:** `$_SESSION['login_try']` = daftar waktu percobaan gagal. `array_filter(... $t > time()-600)` membuang yang lebih tua dari 10 menit; `array_values` merapikan indeks.
4. ≥ 6 → tolak. Jika tidak → `Auth::login(username di-trim, password)`.
5. Berhasil → hapus catatan percobaan, redirect. Gagal → catat `time()` + pesan **satu jenis** (tidak bocorkan mana yang salah).
6. HTML: `<?= csrf_field() ?>` wajib; `required`/`autocomplete` hanya kenyamanan (validasi sejati di server).

### 9b. `admin/logout.php`
```php
<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); Auth::logout(); }
redirect('admin/login.php');
```
🔍 Logout hanya jalan lewat **POST + CSRF**. Kalau lewat link GET, siapa pun bisa memaksa kamu logout dengan menaruh `<img src=".../logout.php">` di halaman lain.

### 9c. `admin/index.php` (SEMENTARA, diganti di Bagian 3)
```php
<?php
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::require();
admin_header('Dashboard', 'index', 'Admin / Dashboard');
$u = Auth::user();
?>
<p><strong>Selamat datang, <?= e($u['nama']) ?>.</strong> Peran: <?= e($u['role']) ?></p>
<?php admin_footer();
```
🔍 Pola **semua halaman admin**: `require bootstrap` → `Auth::require()` → siapkan data → `admin_header()` → isi HTML → `admin_footer()`.

---

## ✅ TITIK UJI BAGIAN 1 (wajib lulus semua)

| # | Uji | Hasil yang benar |
|---|---|---|
| 1 | Buka `localhost/ating-laundry/admin/index.php` tanpa login | Dilempar ke halaman login |
| 2 | Login `admin` / `admin123` | Masuk, tampil "Selamat datang, Admin. Peran: admin" |
| 3 | Login `marlina` / `petugas123` | Tampil nama "Marlina", peran petugas; menu **Pengguna tidak ada** di sisi kiri (sedangkan di akun admin ada) |
| 4 | Salah password 7 kali | Muncul "Terlalu banyak percobaan masuk…" |
| 5 | Klik **Keluar** | Kembali ke login |
| 6 | Buka `…/admin/login.php` lalu View Source | Ada `<input type="hidden" name="_csrf" …>` |
| 7 | Hapus isi `_csrf` lewat DevTools lalu kirim | Error 419 |

> Tanpa `style.css` tampilan polos. Itu normal; CSS ditambahkan di Bagian 3.

### Kalau error
| Gejala | Penyebab umum |
|---|---|
| "Koneksi database gagal" | MySQL belum nyala / SQL belum diimpor / password DB salah |
| `Class "Auth" not found` | `Auth.php` belum dibuat / salah nama / salah folder |
| Layar putih | Aktifkan error (`display_errors`) atau cek log Apache; biasanya salah ketik `;` atau `}` |
| Login selalu gagal | Database lama; impor ulang SQL |

---

## 📝 Ringkasan Bagian 1
- **Kamu sudah punya:** database lengkap, config, bootstrap, koneksi aman (PDO), kotak peralatan (helpers), login aman (bcrypt, CSRF, rate limit, regenerasi sesi), dan kerangka layout publik & admin.
- **Konsep yang harus kamu kuasai sebelum Bagian 2:** prepared statement, session & flash, CSRF, `e()`, `Auth::require()`.

**Bagian 2 akan membangun otak aplikasinya:** `Pesanan.php` (transaksi, snapshot harga, perhitungan total/estimasi), halaman pelanggan (beranda, form pesan, sukses, cek status) dan halaman pesanan admin.
