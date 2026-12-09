# Panduan Belajar Ating Laundry — PHP, MySQL, HTML, CSS, dan JavaScript

> **Tujuan:** mempelajari proyek dari nol, memahami alur aplikasi, lalu membedah file dan baris kode berdasarkan ZIP `ating-laundry(1).zip` yang kamu unggah. Panduan ini mengikuti kode asli proyek, bukan membuat ulang aplikasi dengan struktur berbeda.

**Cara belajar yang disarankan:** jangan membaca 1.966 baris sekaligus. Ikuti urutan bab. Jalankan satu fitur, prediksi apa yang terjadi, baru lihat penjelasan. Bagian “peta baris” menyebutkan rentang baris pada file asli; nomor baris dihitung dari file di ZIP dan dapat berubah jika kamu mengeditnya.

## Daftar isi
1. Gambaran proyek dan teknologi
2. Cara menjalankan proyek
3. Dasar sintaks yang wajib dipahami
4. Alur aplikasi dari browser sampai database
5. Database dan relasi tabel
6. Fondasi PHP: konfigurasi, bootstrap, koneksi database
7. Helpers dan keamanan
8. Login dan hak akses
9. Logika inti pesanan (`Pelanggan` dan `Pesanan`)
10. Halaman pelanggan/public
11. Halaman admin
12. Mesin CRUD generik dan konfigurasi tabel
13. CSS dan JavaScript
14. Latihan bertahap + jawaban/petunjuk
15. Checklist penguasaan dan glosarium
16. Lampiran: kode sumber asli dengan nomor baris

---

## 1. Gambaran proyek

Ating Laundry adalah aplikasi pengelolaan laundry berbasis **PHP native + MySQL**, tanpa framework. Aplikasi punya dua sisi:

- **Public/pelanggan:** melihat layanan, membuat pesanan, melihat halaman sukses, mengecek status pesanan.
- **Admin/petugas:** login, melihat dashboard, mengelola pesanan, pelanggan, layanan, petugas, mesin, bahan, pembayaran, proses cucian, dan laporan.

### Teknologi yang digunakan

| Teknologi | Peran di proyek |
|---|---|
| PHP 8+ | Logika server, validasi, autentikasi, query database |
| MySQL/MariaDB | Menyimpan pelanggan, pesanan, layanan, pembayaran, dan lainnya |
| PDO | Penghubung PHP dengan database dan prepared statement |
| HTML | Struktur halaman dan formulir |
| CSS | Tampilan pada `assets/style.css` |
| JavaScript | Interaksi kecil, terutama tambah/hapus baris layanan dan estimasi total |
| Session | Menyimpan status login, CSRF, flash message, dan data sementara |

### Struktur folder

```text
ating-laundry/
├── index.php                 # beranda public
├── pesan.php                 # formulir pemesanan public
├── sukses.php                # konfirmasi pesanan berhasil
├── cek.php                   # cek status dengan nota + nomor HP
├── config/config.php         # konfigurasi database dan outlet
├── database/db_laundry.sql   # struktur tabel dan data awal
├── includes/
│   ├── bootstrap.php         # memulai session dan memuat file inti
│   ├── Database.php          # koneksi dan helper query PDO
│   ├── Auth.php              # login, logout, pemeriksaan role
│   ├── Pesanan.php           # class Pelanggan dan Pesanan
│   ├── helpers.php           # fungsi bantuan dan keamanan
│   ├── layout.php            # kerangka HTML public/admin
│   ├── crud.php              # mesin CRUD generik
│   └── tables.php            # definisi kolom untuk CRUD generik
├── admin/
│   ├── login.php             # login
│   ├── logout.php            # logout
│   ├── index.php             # dashboard
│   ├── pesanan.php           # daftar pesanan
│   ├── pesanan_detail.php    # detail pesanan
│   ├── pesanan_form.php      # tambah/edit pesanan
│   ├── master.php            # pintu masuk CRUD master
│   └── laporan.php           # laporan
└── assets/style.css          # seluruh gaya visual
```

**Penting:** `admin/master.php` bukan berisi seluruh CRUD. File itu memanggil `crud_run()`; aturan masing-masing tabel ada di `includes/tables.php`, sedangkan proses umumnya ada di `includes/crud.php`.

## 2. Menjalankan proyek

1. Ekstrak ZIP.
2. Salin folder `ating-laundry` ke `htdocs` XAMPP.
3. Jalankan Apache dan MySQL.
4. Buka phpMyAdmin, pilih **Import**, lalu impor `database/db_laundry.sql`.
5. Periksa `config/config.php`. Default proyek memakai `localhost`, database `db_laundry`, user `root`, password kosong (umum pada instalasi XAMPP lokal, bukan konfigurasi produksi).
6. Buka `http://localhost/ating-laundry/`.
7. Halaman admin: `http://localhost/ating-laundry/admin/login.php`.

Akun awal yang ditulis README proyek:

| Username | Password awal | Role |
|---|---|---|
| `admin` | `admin123` | admin |
| `marlina` | `petugas123` | petugas |

Gunakan hanya untuk instalasi latihan lokal. Ganti password awal sebelum aplikasi dipakai sungguhan. File SQL menyimpan **hash password**, bukan password teks biasa.

## 3. Dasar sintaks yang akan sering muncul

### 3.1 PHP dibuka dengan `<?php`

Kode PHP ditulis di antara `<?php` dan `?>`. Pada file yang seluruh isinya PHP, penutup `?>` sering tidak diperlukan.

```php
<?php
$nama = 'Rina';
echo $nama;
```

- `$nama`: variabel PHP selalu diawali `$`.
- `=`: memberikan nilai.
- `;`: mengakhiri pernyataan.
- `echo`: mengirim teks/HTML ke browser.

### 3.2 Array

```php
$pelanggan = ['nama' => 'Rina', 'hp' => '081234567890'];
echo $pelanggan['nama'];
```

`=>` menghubungkan **key** dengan **value**. Di proyek, data hasil query sering berupa associative array, sehingga diakses seperti `$row['nama_pelanggan']`.

### 3.3 Function dan return

```php
function tambah(int $a, int $b): int {
    return $a + $b;
}
```

`function` membuat fungsi; parameter menerima masukan; `: int` menyatakan tipe hasil; `return` mengirim hasil ke pemanggil.

### 3.4 Class dan static

```php
class Contoh {
    public static function sapa(): string {
        return 'Halo';
    }
}
echo Contoh::sapa();
```

`class` mengelompokkan fungsi/data. `static` membuat method dipanggil lewat nama class dengan `::`, bukan lewat objek. Proyek memakai pola ini pada `Database::all()` dan `Pesanan::create()`.

### 3.5 Operator penting

| Sintaks | Arti |
|---|---|
| `===` | sama nilai dan tipe (perbandingan ketat) |
| `!==` | tidak sama secara ketat |
| `??` | gunakan nilai kanan jika kiri tidak tersedia/null |
| `?:` | gunakan nilai kanan jika kiri dianggap kosong/false |
| `!` | NOT / negasi |
| `&&` | AND |
| `\|\|` | OR |
| `.` | menggabungkan string di PHP |
| `->` | mengakses properti/method objek |
| `::` | mengakses anggota static class |
| `[]` | membuat atau mengakses array |

Contoh dari proyek: `$in['sumber'] ?? 'admin'` berarti ambil `sumber` jika tersedia; jika tidak, gunakan `'admin'`.

### 3.6 `require_once` dan `__DIR__`

`require_once` memuat file PHP satu kali. `__DIR__` adalah alamat folder file yang sedang berjalan. Contoh:

```php
require_once __DIR__ . '/../includes/bootstrap.php';
```

Artinya: dari folder file sekarang, naik satu tingkat (`..`), lalu masuk `includes/bootstrap.php`. Ini lebih aman daripada mengandalkan folder kerja browser/server.

### 3.7 Superglobal

- `$_GET`: data dari query URL, misalnya `?id=P001`.
- `$_POST`: data formulir yang dikirim dengan method POST.
- `$_SESSION`: data yang disimpan antar-request untuk sesi browser.
- `$_SERVER`: informasi request, misalnya metode HTTP.

### 3.8 HTML di dalam PHP

```php
<p>Halo, <?= e($nama) ?></p>
```

`<?= ... ?>` adalah bentuk singkat `echo`. `e()` adalah fungsi proyek untuk mengamankan teks sebelum ditampilkan.

---

## 4. Alur aplikasi dari browser sampai database

Bayangkan pelanggan membuat pesanan:

1. Browser meminta `pesan.php`.
2. `pesan.php` memanggil `bootstrap.php`.
3. `bootstrap.php` memulai session, membaca konfigurasi, lalu memuat class/fungsi.
4. `pesan.php` mengambil layanan aktif dari database lewat `Database::all()`.
5. Browser menampilkan form HTML.
6. Pelanggan mengisi form dan menekan tombol kirim.
7. Browser mengirim POST kembali ke `pesan.php`.
8. PHP memeriksa token CSRF, memvalidasi nama/nomor HP/layanan, dan memeriksa honeypot serta jeda submit.
9. Jika valid, `Pesanan::create()` membuat pelanggan bila perlu, membuat pesanan, menyimpan detail, menghitung total/estimasi, lalu commit transaksi.
10. Server menyimpan nomor nota di session dan mengarahkan browser ke `sukses.php`.

```text
Browser
  │ GET /pesan.php
  ▼
pesan.php ──► bootstrap.php ──► config + Database + helpers + Auth + Pesanan
  │                                  │
  │ Database::all()                  ▼
  ├──────────────────────────────► MySQL
  │
  │ HTML form ditampilkan
  ▼
Pelanggan mengirim POST
  │
  ▼
CSRF + validasi input
  │ valid
  ▼
Pesanan::create()
  ├── Pelanggan::findOrCreate()
  ├── INSERT pesanan
  ├── saveItems() → INSERT detail_pesanan
  ├── UPDATE total dan estimasi
  └── COMMIT transaksi
  │
  ▼
Redirect ke sukses.php
```

Konsep penting: **browser tidak berkomunikasi langsung dengan MySQL**. Browser mengirim request ke PHP; PHP yang menjalankan query database.

---

## 5. Database: pahami bentuk data dahulu

File `database/db_laundry.sql` membuat database dari awal. Perhatikan perintah awal:

```sql
DROP DATABASE IF EXISTS db_laundry;
CREATE DATABASE db_laundry CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_laundry;
```

- `DROP DATABASE IF EXISTS`: menghapus database lama jika ada. **Berbahaya untuk data yang sudah ada**; impor ulang akan menghilangkan data sebelumnya.
- `CREATE DATABASE`: membuat database baru.
- `utf8mb4`: mendukung karakter Unicode termasuk emoji.
- `USE`: memilih database yang akan digunakan.

### 5.1 Daftar tabel dan kegunaannya

| Tabel | Fungsi | Primary key |
|---|---|---|
| `pelanggan` | identitas pelanggan | `id_pelanggan` |
| `petugas` | staf laundry | `id_petugas` |
| `pengguna` | akun untuk masuk dashboard | `id_pengguna` |
| `layanan` | daftar jasa dan harga | `id_layanan` |
| `mesin` | mesin cuci/pengering | `id_mesin` |
| `bahan` | stok bahan laundry | `id_bahan` |
| `pesanan` | transaksi utama | `id_pesanan` |
| `detail_pesanan` | rincian layanan dalam pesanan | `id_detail` |
| `proses_cucian` | tahap cuci/kering | `id_proses` |
| `pembayaran` | catatan pembayaran | `id_pembayaran` |
| `pemakaian_bahan` | bahan yang dipakai pada proses | `id_pemakaian` |

### 5.2 Primary key dan foreign key

- **Primary key (PK)**: identitas unik satu baris.
- **Foreign key (FK)**: kolom yang menunjuk baris di tabel lain.

Contoh: `pesanan.id_pelanggan` menunjuk `pelanggan.id_pelanggan`. Karena itu pesanan harus terkait pelanggan yang sudah ada.

Relasi utama:

```text
pelanggan 1 ─── banyak pesanan
petugas   1 ─── banyak pesanan (boleh kosong untuk pesanan public)
pesanan   1 ─── banyak detail_pesanan
layanan   1 ─── banyak detail_pesanan
pesanan   1 ─── banyak pembayaran
pesanan   1 ─── banyak proses_cucian
mesin     1 ─── banyak proses_cucian
petugas   1 ─── banyak proses_cucian
proses_cucian 1 ─── banyak pemakaian_bahan
bahan     1 ─── banyak pemakaian_bahan
petugas   1 ─── 0/1 akun pengguna (id_petugas UNIQUE)
```

### 5.3 Mengapa ada `detail_pesanan`?

Satu pesanan dapat memiliki lebih dari satu layanan. Misalnya satu nota berisi Cuci Setrika 4 kg dan Bedcover 1 pcs. Data layanan tidak ditaruh sebagai satu kolom di tabel `pesanan`; rincian disimpan sebagai beberapa baris di `detail_pesanan`.

### 5.4 Mengapa `harga_satuan` disimpan di detail?

Harga layanan dapat berubah. Ketika pesanan dibuat, harga saat itu disalin ke `detail_pesanan.harga_satuan`. Ini disebut **snapshot harga**. Jika harga layanan naik minggu depan, transaksi lama tidak ikut berubah.

### 5.5 ENUM, DECIMAL, INDEX, CASCADE

- `ENUM(...)`: nilai dibatasi pada pilihan yang ditentukan, misalnya status pesanan.
- `DECIMAL(12,2)`: angka desimal dengan dua digit pecahan, cocok untuk uang.
- `INDEX`: mempercepat pencarian pada kolom tertentu, misalnya nomor HP.
- `ON DELETE CASCADE`: jika pesanan dihapus, detail pesanan ikut terhapus. Di kode, penghapusan pesanan juga dibatasi jika sudah memiliki pembayaran/proses cucian.

### 5.6 Contoh query untuk latihan

```sql
-- Lihat semua layanan aktif
SELECT * FROM layanan WHERE status_aktif = 1;

-- Tampilkan pesanan beserta nama pelanggan
SELECT p.no_nota, pl.nama_pelanggan, p.status_pesanan
FROM pesanan p
JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan;

-- Hitung jumlah pembayaran tiap pesanan
SELECT id_pesanan, SUM(jumlah_bayar) AS sudah_dibayar
FROM pembayaran
GROUP BY id_pesanan;
```

---

## 6. Fondasi PHP

### 6.1 `config/config.php` — baris 1–16

- Baris 1: membuka PHP.
- Baris 2: komentar pembatas pengaturan database.
- Baris 3–6: konstanta `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`. `const` membuat nilai konfigurasi tetap.
- Baris 8: komentar bagian informasi usaha.
- Baris 9–14: nama aplikasi, alamat, jam buka, nomor/tautan WhatsApp, dan tautan Maps. Nilai ini ditampilkan di halaman public; ganti sesuai usaha.
- Baris 16: menetapkan zona waktu PHP ke `Asia/Makassar` (WITA).

**Latihan:** ubah `APP_NAME`, lalu cari halaman yang menampilkannya. Jangan menaruh password database produksi di repositori publik.

### 6.2 `includes/bootstrap.php` — baris 1–17

| Baris | Penjelasan |
|---|---|
| 1 | Memulai PHP. |
| 2 | `declare(strict_types=1)` mengaktifkan pemeriksaan tipe yang lebih ketat untuk pemanggilan fungsi pada file ini. |
| 3 | Memeriksa apakah session belum berjalan. |
| 4 | Mengatur cookie session agar tidak bisa dibaca JavaScript (`httponly`) dan kebijakan SameSite Lax. |
| 5 | `session_start()` memulai/melanjutkan sesi pengguna. |
| 6 | Menutup blok `if`. |
| 7 | Memuat konfigurasi. `__DIR__` menunjuk folder `includes`; `../config` naik satu folder. |
| 9 | Menghitung direktori URL dari `SCRIPT_NAME`, mengganti backslash menjadi slash dan membuang slash akhir. |
| 10 | Jika halaman berada di `/admin`, hapus bagian `/admin` agar URL dasar tetap menunjuk root aplikasi. |
| 11 | Mendefinisikan konstanta `BASE_URL`. |
| 13–17 | Memuat Database, helpers, Auth, Pesanan, dan layout. `require_once` mencegah file dimuat berulang. |

**Mengapa bootstrap penting?** Setiap halaman tidak perlu menulis ulang kode untuk session, koneksi, helper, dan class.

### 6.3 `includes/Database.php` — baris 1–52

Class `Database` membungkus PDO agar halaman lain tidak perlu membuat koneksi berulang.

- Baris 2: mendefinisikan class `Database`.
- Baris 4: `private static ?PDO $pdo = null;` menyimpan satu koneksi PDO untuk class ini. `private` hanya bisa diakses dari dalam class; `static` milik class; `?PDO` berarti PDO atau null.
- Baris 6: method static `pdo()` mengembalikan objek PDO.
- Baris 8: koneksi hanya dibuat jika belum ada.
- Baris 9: mulai blok `try` untuk menangani kegagalan koneksi.
- Baris 10–12: membuat objek PDO memakai host, nama database, charset, username, password.
- Baris 13–18: opsi PDO: lempar exception jika error, hasil fetch berbentuk associative array, nonaktifkan emulasi prepared statement, dan aktifkan found rows.
- Baris 20: menyamakan zona waktu MySQL dengan offset waktu PHP.
- Baris 21–24: menangkap `PDOException`, mengirim HTTP 500, lalu menghentikan aplikasi dengan pesan umum. Detail error database tidak dibocorkan ke pengunjung.
- Baris 26: mengembalikan koneksi yang sudah dibuat.
- Baris 29–34: `run()` menyiapkan SQL dengan `prepare()`, menjalankannya dengan parameter, lalu mengembalikan `PDOStatement`.
- Baris 36–39: `all()` menjalankan query dan mengambil semua baris.
- Baris 41–45: `one()` mengambil satu baris; jika tidak ada, mengembalikan `null`.
- Baris 47–51: `val()` mengambil satu kolom pertama dari hasil query; jika tidak ada, mengembalikan `null`.

**Contoh pemakaian:**

```php
$layanan = Database::all(
    'SELECT * FROM layanan WHERE status_aktif = ?',
    [1]
);
```

SQL memakai `?` sebagai placeholder. Nilai `[1]` dikirim terpisah, bukan ditempel ke string SQL. Inilah inti **prepared statement**.

### 6.4 `includes/helpers.php` — baris 1–112

File ini berisi fungsi umum. Pelajari berdasarkan kelompok:

1. **Baris 2–7 — `STATUS_LABEL`:** pemetaan nilai status database ke label yang lebih ramah untuk manusia. Contoh `selesai` ditampilkan sebagai `Siap Diambil`.
2. **Baris 9 — `e($v)`:** `htmlspecialchars()` mengubah karakter khusus HTML agar input tidak dieksekusi sebagai markup/script. Dipakai ketika menampilkan data dari database/form.
3. **Baris 10–11 — `url()` dan `asset()`:** membangun URL internal dan URL file aset CSS/gambar.
4. **Baris 13–17 — `redirect()`:** mengirim header Location lalu `exit` agar eksekusi berhenti. Jika path bukan URL lengkap, path dibangun dari `BASE_URL`.
5. **Baris 19–26 — flash message:** `flash()` menyimpan pesan sementara di session; `flash_show()` menampilkan pesan dan menghapusnya setelah ditampilkan.
6. **Baris 28–40 — CSRF:** `csrf_token()` membuat token acak jika belum ada; `csrf_field()` membuat input tersembunyi; `csrf_check()` membandingkan token session dengan token POST menggunakan `hash_equals()`. Jika berbeda, request ditolak dengan HTTP 419.
7. **Baris 42 — `rupiah()`:** memformat angka menjadi Rupiah dengan pemisah ribuan Indonesia.
8. **Baris 44–52 — `tgl()`:** memformat tanggal, dapat menyertakan jam jika parameter kedua `true`.
9. **Baris 53–56 — `badge()`:** membuat HTML badge status. `STATUS_LABEL[$status] ?? $status` mengambil label ramah pengguna; jika status tidak dikenal, tampilkan nilai status aslinya.
10. **Baris 58–64 — `normalize_hp()`:** membuang semua karakter selain angka; awalan `62` diubah menjadi `0`, awalan `8` diberi `0`; lalu memeriksa pola nomor yang dimulai 0 dengan panjang digit yang diizinkan. Mengembalikan nomor normal atau `null`.
11. **Baris 66–74 — `next_id()`:** mencari nomor terbesar untuk prefix tertentu dengan `MAX()` dan `SUBSTRING()`, menambah satu, lalu `str_pad()` menambahkan nol di depan. Contoh prefix `C`, padding 3 menghasilkan `C007`.
12. **Baris 76–86 — `new_nota()`:** membuat empat karakter acak menggunakan `random_int()`, menyusun nomor nota dengan tanggal, lalu mengulang jika nomor tersebut sudah dipakai.
13. **Baris 88–94 — `stok_ubah()`:** mengubah stok dengan nilai delta. Delta negatif mengurangi stok. Query hanya memperbarui jika hasil stok tidak negatif; jika tidak ada baris berubah, lempar `RuntimeException`.
14. **Baris 96–101 — `paginate()`:** menghitung jumlah halaman, membatasi nomor halaman agar tidak kurang dari 1 atau melebihi jumlah halaman, lalu menghitung offset SQL.
15. **Baris 103–112 — `pager()`:** membuat tautan nomor halaman sambil mempertahankan parameter GET lain. `http_build_query()` mengubah array query menjadi string URL.

Contoh keamanan output:

```php
// Jangan:
echo $_GET['nama'];

// Gunakan:
echo e($_GET['nama'] ?? '');
```

`e()` melindungi konteks HTML. Ia bukan pengganti validasi input atau prepared statement.

### 6.5 `includes/layout.php` — baris 1–103

File ini membangun kerangka tampilan. Penjelasan per blok:

- **Baris 1–9 — `logo()`:** membangun logo dari gambar `assets/images/logo.png`; jika gambar gagal dimuat, ikon teks menjadi fallback. Parameter `$sub` menambahkan teks kecil seperti ADMIN PANEL.
- **Baris 11–17 — `html_head()`:** mencetak doctype, bahasa Indonesia, charset UTF-8, viewport, judul halaman, dan link CSS.
- **Baris 20–36 — `public_header()`:** memanggil `html_head()`, membuat array navigasi, mengulang menu dengan `foreach`, menandai menu aktif, lalu membuka `<main>`.
- **Baris 38–47 — `public_footer()`:** menampilkan informasi usaha, WhatsApp, alamat, jam buka, tahun, dan link masuk petugas; kemudian menutup body/html.
- **Baris 50–67 — `admin_menu()`:** mengembalikan daftar menu admin. Elemen ketiga pada setiap menu adalah flag apakah menu khusus admin.
- **Baris 69–85 — `admin_header()`:** memastikan pengguna login, mengambil user session, mencetak sidebar dan navigasi, menyembunyikan menu admin-only dari petugas, menampilkan nama/role, membuat form logout POST dengan CSRF, membuka area konten, lalu menampilkan flash message.
- **Baris 87–103 — `admin_footer()`:** menutup layout, membuat dialog konfirmasi hapus, dan memasang JavaScript listener submit. Jika form punya `data-confirm`, submit ditahan sampai pengguna mengonfirmasi dialog. Setelah memilih “Ya, hapus”, form dikirim ulang.

**Konsep:** `public_header()` dan `admin_header()` adalah fungsi pembuat layout, bukan halaman itu sendiri. Halaman memanggilnya, lalu mencetak konten utama, lalu memanggil footer.

---

## 7. Keamanan dan autentikasi

### 7.1 `includes/Auth.php` — baris 1–49

`Auth` mengurus identitas pengguna.

- Baris 2: class `Auth`.
- Baris 4: method `login()` menerima username/password dan mengembalikan boolean.
- Baris 6–10: query pengguna aktif dan nama petugas. `LEFT JOIN` tetap mengizinkan akun admin yang tidak terkait petugas.
- Baris 11–13: mengambil hash password; jika username tidak ditemukan, tetap menjalankan `password_verify()` dengan hash dummy. Tujuannya membantu menyamakan pola waktu respons. Jika password salah atau user tidak ada, login gagal.
- Baris 15: `session_regenerate_id(true)` mengganti ID session setelah login untuk mengurangi risiko session fixation.
- Baris 16–22: menyimpan data minimum pengguna ke `$_SESSION['user']` (ID, username, role, petugas, nama tampilan).
- Baris 23: mengembalikan `true`.
- Baris 26–30: `logout()` mengosongkan session lalu menghancurkannya.
- Baris 32–34: `user()`, `check()`, `isAdmin()` untuk mengambil user, mengecek login, dan mengecek role admin.
- Baris 36–39: `require()` mengarahkan pengunjung yang belum login ke halaman login.
- Baris 41–48: `requireAdmin()` meminta login dan menolak pengguna non-admin dengan flash message.

**Perbedaan autentikasi dan otorisasi:**
- Autentikasi: “Kamu siapa?” — login.
- Otorisasi: “Kamu boleh melakukan apa?” — role admin/petugas.

### 7.2 Proteksi yang digunakan proyek

| Proteksi | Lokasi | Fungsi |
|---|---|---|
| Prepared statement | `Database.php` dan query | mengurangi risiko SQL injection pada nilai parameter |
| Password hash | `Auth.php`, `crud.php` | password disimpan sebagai hash dan dicek dengan `password_verify()` |
| CSRF token | `helpers.php` + form POST | mencegah pengiriman form lintas situs tanpa token yang benar |
| Escape output | `e()` | mencegah input tampil sebagai HTML/JavaScript aktif |
| Session cookie HttpOnly | `bootstrap.php` | mencegah JavaScript membaca cookie session |
| Regenerasi session ID | `Auth.php` | mengurangi risiko session fixation |
| Batas percobaan | `cek.php`, `pesan.php`, login | mengurangi spam/percobaan berulang |
| Hak akses | `Auth::require()`/`requireAdmin()` | membatasi halaman admin |

Tidak ada satu proteksi yang menyelesaikan semua risiko. Misalnya prepared statement melindungi parameter query, tetapi nama tabel/kolom yang disisipkan sebagai identifier tetap harus berasal dari konfigurasi internal tepercaya.

---

## 8. Logika inti pesanan — file terpenting untuk dipahami

File: `includes/Pesanan.php` (169 baris). Isinya dua class: `Pelanggan` dan `Pesanan`.

### 8.1 `Pelanggan::findOrCreate()` — baris 1–23

Tujuan: mencari pelanggan berdasarkan nama (tidak membedakan huruf besar/kecil) dan nomor HP. Jika ditemukan, gunakan ID yang sudah ada. Jika belum, buat pelanggan baru.

Urutan:
1. Method menerima nama, HP, dan alamat nullable.
2. `Database::one()` menjalankan SELECT dengan dua placeholder.
3. `if ($row)` berarti pelanggan ditemukan.
4. Jika alamat baru tersedia sementara alamat lama kosong, UPDATE alamat.
5. Kembalikan ID pelanggan yang ditemukan.
6. Jika tidak ditemukan, buat ID baru melalui `next_id()`.
7. Jalankan INSERT dengan parameter.
8. Kembalikan ID baru.

### 8.2 `Pesanan::create()` — baris 26–68

Ini alur pembuatan transaksi.

- Ambil sumber pesanan. Jika tidak disediakan, default `'admin'`.
- Jika sumber admin, petugas wajib ada.
- Minimal harus ada satu item layanan.
- Ambil koneksi PDO dan mulai transaksi database.
- Di dalam `try`, tentukan ID pelanggan: gunakan ID yang dikirim atau panggil `Pelanggan::findOrCreate()`.
- Buat ID pesanan dan nomor nota.
- INSERT tabel `pesanan` dengan status awal `diterima` dan waktu masuk `NOW()`.
- Panggil `saveItems()` untuk menyimpan rincian dan menghitung total serta durasi terlama.
- UPDATE total biaya dan estimasi selesai.
- `commit()` menyimpan seluruh perubahan sekaligus.
- Kembalikan array berisi ID dan nota.
- Jika terjadi error, `rollBack()` membatalkan seluruh perubahan yang belum commit, lalu error dilempar ulang.

**Mengapa transaksi?** Bayangkan INSERT pesanan berhasil tetapi INSERT detail gagal. Tanpa transaksi, database bisa menyimpan pesanan kosong. Dengan transaksi, kegagalan membuat semua perubahan dalam transaksi dibatalkan.

### 8.3 `Pesanan::update()` — baris 70–111

- Cari pesanan lama. Jika tidak ditemukan, lempar error.
- Pesanan admin tetap wajib memiliki petugas.
- Item layanan tidak boleh kosong.
- Mulai transaksi.
- Tentukan pelanggan.
- Ambil harga lama dari `detail_pesanan` dan simpan dalam array `$oldPrice` berdasarkan ID layanan.
- Hapus detail lama, lalu simpan detail baru lewat `saveItems()` dengan harga lama.
- Tentukan status baru; jika status menjadi `diambil` dan sebelumnya belum ada tanggal ambil, isi waktu sekarang. Jika status bukan `diambil`, tanggal ambil dikosongkan.
- UPDATE pesanan, commit. Jika error, rollback.

**Catatan snapshot harga:** untuk layanan yang sama, harga lama dipertahankan. Untuk layanan baru yang ditambahkan, fungsi memakai harga layanan terkini.

### 8.4 `Pesanan::setStatus()` — baris 113–122

- Memastikan status terdapat di `STATUS_LABEL`.
- UPDATE status dan tanggal diambil.
- Jika status `diambil`, isi tanggal sekarang; selain itu NULL.

### 8.5 `Pesanan::delete()` — baris 124–135

- Menghitung jumlah pembayaran + proses cucian yang terkait pesanan.
- Jika jumlah lebih dari nol, kembalikan pesan bahwa pesanan tidak boleh dihapus.
- Jika tidak ada relasi tersebut, hapus pesanan. Detail ikut terhapus karena FK `ON DELETE CASCADE`.
- `null` menandakan penghapusan diizinkan/berhasil.

### 8.6 `Pesanan::find()` dan `items()` — baris 137–155

- `find()` mengambil satu pesanan, data pelanggan, petugas, serta total pembayaran dengan subquery `SUM()` dan `COALESCE()`.
- `items()` mengambil daftar detail layanan dengan JOIN ke tabel `layanan`.

### 8.7 `saveItems()` — baris 157–168

Ini fungsi private, hanya dipakai dari class `Pesanan`.

1. Inisialisasi total, durasi, dan array `$seen` untuk mencegah layanan yang sama dimasukkan dua kali.
2. Loop setiap item.
3. Ambil ID layanan; lewati jika kosong atau duplikat.
4. Ambil data layanan dari database.
5. Tolak ID layanan yang tidak valid.
6. Tolak layanan nonaktif jika bukan layanan lama yang sudah ada pada snapshot.
7. Konversi jumlah menjadi float dan batasi minimal nol.
8. Tentukan harga: harga lama jika tersedia, jika tidak gunakan harga layanan saat ini.
9. Hitung subtotal = jumlah × harga.
10. INSERT satu baris detail pesanan.
11. Tambahkan subtotal ke total dan simpan durasi terlama.
12. Jika tidak ada item valid, lempar error.
13. Kembalikan `[total, jam]`.

**Contoh hitung:** layanan Rp8.000/kg dengan jumlah 4, maka subtotal = 4 × 8.000 = Rp32.000. Jika ada dua layanan dengan durasi 24 jam dan 48 jam, fungsi mengambil durasi terlama yaitu 48 jam, bukan menjumlahkan keduanya.

---

## 9. Halaman public

### 9.1 `index.php` — beranda, 118 baris

Peta baris:
- 1–3: memuat bootstrap dan mengambil layanan aktif dari database.
- 4 dan seterusnya: menyiapkan data yang diperlukan untuk tampilan.
- Bagian HTML: header public, hero/identitas usaha, daftar layanan, informasi outlet, tombol pemesanan/cek pesanan, footer.
- Semua teks dinamis yang berasal dari konfigurasi/database sebaiknya ditampilkan memakai `e()`.

Cara membaca file: pisahkan bagian PHP paling atas (menyiapkan data) dari HTML di bawahnya (menampilkan data). Loop `foreach` pada daftar layanan berarti satu kartu dibuat untuk setiap layanan.

### 9.2 `pesan.php` — formulir pesanan, 67 baris

Baris 1–4:
- Memuat bootstrap.
- Mengambil semua layanan aktif dengan urutan ID.
- Menyiapkan `$err` untuk pesan kesalahan dan `$v` untuk nilai awal formulir.

Baris 6 dan seterusnya:
- Memeriksa apakah request memakai POST.
- `csrf_check()` memvalidasi token.
- Mengambil nilai POST, melakukan cast ke string, `trim()`, dan memfilter array layanan.
- Honeypot: jika field tersembunyi `website` terisi, request dialihkan. Bot sering mengisi seluruh input, sedangkan manusia tidak melihat field itu.
- `normalize_hp()` menormalkan format nomor HP.
- Validasi nama, HP, layanan, panjang alamat/catatan, dan jeda pengiriman lima detik.
- Jika tidak ada error, `array_map()` membentuk array item dari ID layanan. Jumlah awal `0` karena pelanggan belum mengonfirmasi berat/jumlah.
- Panggil `Pesanan::create()` dengan sumber `public` dan petugas `null`.
- Simpan nomor nota pada session, lalu redirect ke `sukses.php`.
- `catch (RuntimeException $e)` menangkap kesalahan bisnis dan menambahkannya ke daftar error.
- Bagian HTML menampilkan formulir, token CSRF, pilihan layanan, dan pesan validasi.

**Penting:** pesanan public belum memiliki berat yang dikonfirmasi. Karena itu detail pesanan dapat dibuat dengan jumlah 0 dan total awal 0; petugas perlu memperbarui pesanan ketika berat/jumlah sudah diketahui.

### 9.3 `sukses.php` — 14 baris

- Memuat bootstrap.
- Membaca data nomor nota dari `$_SESSION['last_order']`.
- Menampilkan konfirmasi jika data sesi tersedia.
- Jika halaman dibuka langsung tanpa sesi pesanan, tampilkan alur alternatif/tautan kembali.

### 9.4 `cek.php` — 57 baris

- Memuat bootstrap.
- Menerima nomor nota dan nomor HP.
- Menormalkan nomor HP dan memvalidasi input.
- Membatasi percobaan pengecekan agar endpoint tidak mudah ditebak secara berulang.
- Query mencari pesanan berdasarkan **nomor nota dan nomor HP pelanggan**. Dua data ini harus cocok.
- Hanya menampilkan informasi status dan estimasi yang dibutuhkan pelanggan, bukan seluruh data internal pesanan.
- Hasil ditampilkan dengan escape output.

**Mengapa perlu nomor HP juga?** Nomor nota saja bisa diketahui orang lain; kombinasi nota + HP menambah verifikasi bahwa orang yang mengecek memiliki informasi pelanggan.

---

## 10. Halaman admin

### 10.1 `admin/login.php` — 30 baris

- Memuat bootstrap.
- Jika sudah login, arahkan ke dashboard.
- Jika request POST, cek CSRF, baca username/password, panggil `Auth::login()`.
- Jika berhasil, redirect ke `admin/index.php`; jika gagal, tampilkan pesan umum.
- Form login mengirim POST dan menyertakan token CSRF.

### 10.2 `admin/logout.php` — 4 baris

- Memuat bootstrap.
- Jika POST, cek CSRF lalu logout.
- Redirect ke halaman login.

Logout memakai POST agar perubahan status sesi tidak dipicu hanya dengan membuka tautan GET.

### 10.3 `admin/index.php` — dashboard, 64 baris

- Memuat bootstrap dan memanggil `Auth::require()`.
- Mengambil ringkasan dari database: jumlah pesanan/status, penerimaan, atau data operasional lain yang ditampilkan.
- Query agregat seperti `COUNT()` menghitung baris; `SUM()` menjumlahkan nilai.
- Header admin dipanggil, lalu kartu ringkasan dan tabel ditampilkan.

### 10.4 `admin/pesanan.php` — daftar pesanan, 52 baris

- Memuat bootstrap dan mewajibkan login.
- Membaca kata pencarian/filter dari GET.
- Mengambil pesanan dengan JOIN ke pelanggan/petugas.
- Menampilkan tabel, status, nilai biaya, dan link detail/edit.
- Tindakan hapus/status menggunakan form POST dan CSRF, bukan link GET.

### 10.5 `admin/pesanan_detail.php` — detail, 74 baris

- Memuat bootstrap, wajib login, membaca ID dari GET.
- Menggunakan `Pesanan::find()` untuk data induk dan `Pesanan::items()` untuk rincian.
- Mengambil pembayaran, proses cucian, atau pemakaian terkait sesuai query di file.
- Menampilkan nota, pelanggan, status, layanan, total tagihan, jumlah dibayar, dan sisa.
- Tombol perubahan status/penghapusan menggunakan POST + CSRF.

### 10.6 `admin/pesanan_form.php` — tambah/edit, 124 baris

Bagian awal memuat bootstrap dan memastikan pengguna login. File menentukan apakah form sedang membuat pesanan baru atau mengedit ID yang sudah ada. Data pelanggan, petugas, layanan, dan pesanan diambil dari database.

Bagian POST:
- Memeriksa CSRF.
- Mengumpulkan data pelanggan, layanan, jumlah, petugas, status, biaya antar jemput, dan catatan.
- Memvalidasi data dasar.
- Memanggil `Pesanan::create()` untuk data baru atau `Pesanan::update()` untuk data lama.
- Jika berhasil, redirect ke detail pesanan; jika gagal, simpan pesan error dan nilai form.

Bagian HTML:
- Pilihan pelanggan lama atau input pelanggan baru.
- Baris layanan dengan `item_layanan[]` dan `item_jumlah[]`.
- Tombol tambah baris menggunakan `<template id="tpl">`.
- JavaScript menghitung estimasi di browser berdasarkan harga yang disematkan pada opsi layanan (`data-harga`).

**Penting:** angka estimasi dari JavaScript hanya bantuan tampilan. Perhitungan final tetap dilakukan di server oleh `Pesanan::saveItems()`. Jangan mempercayai total dari browser karena pengguna dapat mengubah JavaScript/HTML.

### 10.7 `admin/laporan.php` — 53 baris

- Memuat bootstrap dan mewajibkan login.
- Memvalidasi format tanggal `dari` dan `sampai` dengan regex `YYYY-MM-DD`.
- Query rekap pembayaran harian menggunakan `DATE()`, `COUNT()`, `SUM()`, `GROUP BY`.
- Menghitung total periode dengan `array_sum(array_column(...))`.
- Query layanan terlaris dengan JOIN dan agregasi.
- Query pesanan selesai yang belum diambil.
- Query pesanan yang tagihannya lebih besar daripada jumlah pembayaran.
- Query stok bahan yang kurang dari/sama dengan stok minimum.
- HTML menampilkan lima kelompok laporan.

**Perbedaan omzet pesanan dan penerimaan uang:** rekap pembayaran menjumlahkan uang yang benar-benar dicatat di tabel `pembayaran`, bukan total semua pesanan yang dibuat.

---

## 11. Mesin CRUD generik

Ini bagian yang paling abstrak, tetapi sangat berguna untuk belajar desain program.

### 11.1 `admin/master.php` — 4 baris

File ini hanya:
1. memuat bootstrap,
2. memuat `includes/crud.php`,
3. memanggil `crud_run()` dengan nilai `t` dari URL.

Contoh URL `admin/master.php?t=layanan` berarti mesin CRUD mengelola tabel layanan.

### 11.2 `includes/tables.php`

File ini adalah **konfigurasi metadata**. Setiap entitas mendefinisikan:
- judul yang ditampilkan,
- primary key,
- urutan data,
- kolom pencarian,
- kolom yang ditampilkan di daftar,
- field form beserta tipe, label, validasi, pilihan, relasi FK,
- aturan khusus seperti `validate`, `can_delete`, `on_save`, atau `admin_only`.

Tipe field yang diproses oleh mesin CRUD meliputi text, tel, date, datetime, number, money, textarea, select, fk, bool, dan password.

Contoh konsep konfigurasi sederhana:

```php
'layanan' => [
    'title' => 'Layanan',
    'pk' => 'id_layanan',
    'order' => 'nama_layanan',
    'search' => ['nama_layanan'],
    'list' => ['id_layanan' => 'ID', 'nama_layanan' => 'Nama'],
    'fields' => [
        'nama_layanan' => [
            'label' => 'Nama layanan',
            'type' => 'text',
            'required' => 1,
        ],
    ],
],
```

Artinya mesin CRUD tahu cara membuat form dan tabel daftar hanya dari konfigurasi. Bukan berarti semua tabel otomatis aman tanpa aturan; validasi dan relasi tetap perlu diperiksa.

### 11.3 `includes/crud.php` — 265 baris

**Baris 1–8 — `crud_input_value()`**: mengubah nilai database menjadi format input HTML. Khusus datetime, format diubah menjadi `YYYY-MM-DDTHH:MM` yang diterima `datetime-local`.

**Baris 10–16 — `crud_default()`**: menentukan nilai default. String khusus `today` dan `now` diubah menjadi tanggal/waktu sekarang.

**Baris 18–23 — `crud_fk_options()`**: mengambil pilihan dropdown dari tabel relasi. Misalnya dropdown petugas menampilkan nama, tetapi value yang dikirim adalah ID petugas.

**Baris 25–72 — `crud_collect()`**: membaca `$_POST`, memangkas spasi, lalu memvalidasi sesuai tipe field.
- Checkbox `bool` disimpan sebagai 1 atau 0.
- Password kosong saat edit berarti tidak diubah.
- Password baru harus memenuhi panjang minimum.
- Field wajib tidak boleh kosong.
- Number/money harus numerik dan tidak negatif.
- Date/datetime diperiksa formatnya.
- Select harus termasuk daftar pilihan konfigurasi.
- FK harus ada di pilihan relasi yang valid.
- Nomor HP dapat dinormalisasi jika field punya `normalize => hp`.
- Password yang diisi di-hash dengan `password_hash()`.

**Baris 74–105 — `crud_save()`**: menyimpan data dalam transaksi.
- Jika ada callback `validate`, jalankan validasi khusus.
- Jika `$old` ada, jalankan UPDATE.
- Jika belum ada, jalankan INSERT; untuk ID non-auto, buat ID dengan prefix dan padding.
- Jika ada callback `on_save`, jalankan setelah penyimpanan.
- Commit jika berhasil; rollback jika gagal.
- Tangkap `RuntimeException` dan `PDOException` agar halaman dapat menampilkan pesan yang sesuai.

**Baris 107–129 — `crud_delete()`**: mengambil data lama, mengecek callback `can_delete`, menghapus dalam transaksi, menjalankan callback `on_save` jika ada, lalu flash pesan hasil.

**Baris 131–146 — `crud_cell()`**: menentukan cara menampilkan nilai tabel. Uang jadi Rupiah, boolean jadi badge, tanggal diformat, FK diterjemahkan ke label, teks panjang dipotong.

**Baris 148–265 — `crud_run()`**: pengatur utama CRUD.
1. Memuat konfigurasi `tables.php`.
2. Menolak nama tabel yang tidak terdaftar.
3. Memeriksa apakah tabel hanya boleh diakses admin.
4. Membaca aksi `list`, `new`, `edit` dan ID.
5. Jika POST, cek CSRF.
6. Jika aksi delete, panggil `crud_delete()`.
7. Jika aksi save, panggil `crud_collect()` dan `crud_save()`.
8. Jika form, bangun input HTML berdasarkan tipe field.
9. Jika daftar, lakukan pencarian, pagination, query data, bangun tabel, dan tombol aksi.

**Pelajaran desain:** logika CRUD generik dipisah dari metadata tabel. Untuk menambah entitas baru, biasanya konfigurasi `tables.php` yang ditambah; namun tetap perlu memahami callback dan relasi.

---

## 12. CSS dan JavaScript

### 12.1 `assets/style.css` — 21.788 byte

CSS tidak mengubah data. Ia mengatur tampilan. File ini cukup panjang, jadi baca per blok selector, bukan baris acak.

Konsep yang perlu dikenali:

- Selector elemen: `body`, `h1`, `a`, `button`.
- Selector class: `.card`, `.btn`, `.container`.
- Selector gabungan: `.btn.btn-sm` berarti elemen memiliki kedua class.
- Pseudo-class: `:hover`, `:focus`, `:disabled`.
- Properti: `color`, `background`, `padding`, `margin`, `display`, `grid-template-columns`, `border-radius`.
- Media query `@media`: aturan untuk ukuran layar tertentu.
- CSS variable `--nama`: nilai yang dapat dipakai ulang dengan `var(--nama)`.

Contoh membaca aturan:

```css
.card {
  padding: 20px;
  border-radius: 16px;
}
```

`.card` memilih semua elemen ber-class `card`; `padding` memberi ruang di dalam; `border-radius` membulatkan sudut.

### 12.2 JavaScript pada `admin/pesanan_form.php` — baris 107–123

```javascript
(function(){
  var box = document.getElementById('items');
  var est = document.getElementById('est');
  function hitung(){
    var t = 0;
    box.querySelectorAll('.item-row').forEach(function(r){
      var o = r.querySelector('select').selectedOptions[0];
      var q = parseFloat(r.querySelector('input').value) || 0;
      if(o && o.dataset.harga) t += q * parseFloat(o.dataset.harga);
    });
    est.textContent = 'Rp' + Math.round(t).toLocaleString('id-ID');
  }
  document.getElementById('add').onclick = function(){
    box.appendChild(document.getElementById('tpl').content.cloneNode(true));
  };
  box.addEventListener('click', function(e){
    if(e.target.classList.contains('rm')){
      if(box.children.length > 1) e.target.closest('.item-row').remove();
      hitung();
    }
  });
  box.addEventListener('input', hitung);
  box.addEventListener('change', hitung);
  hitung();
})();
```

Penjelasan baris demi baris:
1. `(function(){ ... })();` membuat fungsi langsung dijalankan (IIFE), sehingga variabelnya tidak bocor ke scope global.
2. `getElementById('items')` mengambil wadah baris layanan.
3. `getElementById('est')` mengambil elemen yang menampilkan estimasi.
4. `function hitung()` mendefinisikan fungsi perhitungan.
5. `t = 0` mengawali total.
6. `querySelectorAll('.item-row')` mengambil semua baris layanan.
7. `forEach` mengulang setiap baris.
8. `querySelector('select')` mengambil dropdown layanan pada baris itu.
9. `selectedOptions[0]` mengambil opsi yang sedang dipilih.
10. `parseFloat(...)` mengubah jumlah dari string menjadi angka desimal.
11. `|| 0` menjadikan nilai kosong/NaN sebagai nol.
12. `dataset.harga` membaca atribut HTML `data-harga`.
13. `t += q * harga` menambahkan subtotal ke total.
14. `Math.round()` membulatkan angka.
15. `toLocaleString('id-ID')` memformat angka sesuai lokal Indonesia.
16. Handler `onclick` pada tombol tambah mengambil isi `<template>`, menggandakan node, dan menambahkannya ke wadah.
17. Event listener click pada wadah menangani klik tombol hapus. Event bubbling memungkinkan satu listener menangani tombol pada baris yang sudah ada maupun baru.
18. `closest('.item-row')` mencari elemen baris terdekat dari tombol yang diklik.
19. Baris terakhir tidak boleh dihapus karena `children.length > 1`.
20. Event `input` dan `change` memanggil ulang fungsi hitung.
21. Pemanggilan `hitung()` di akhir membuat estimasi awal langsung tampil.

**Catatan:** jika jumlah diubah, JavaScript memperbarui angka di layar. Server tetap menghitung ulang dari harga database saat form disimpan.

---

## 13. Latihan bertahap

Kerjakan berurutan. Jangan langsung mengubah banyak file sekaligus.

### Level 1 — membaca struktur
1. Temukan file konfigurasi database.
2. Temukan file yang memulai session.
3. Temukan class yang membuat pesanan.
4. Temukan fungsi yang mengamankan output HTML.
5. Temukan file yang menyimpan struktur tabel.

**Target:** kamu bisa menjelaskan peran setiap folder tanpa membuka semua kode.

### Level 2 — tracing data
1. Buka `pesan.php`.
2. Cari `Database::all()` dan jelaskan data apa yang diambil.
3. Cari `$_POST['nama']` dan jelaskan asal nilainya.
4. Cari pemanggilan `Pesanan::create()`.
5. Ikuti ke `Pesanan.php` sampai query INSERT.

**Target:** bisa mengikuti satu data dari form sampai database.

### Level 3 — modifikasi aman
1. Ubah nama usaha di `config/config.php`.
2. Ubah jam operasional.
3. Ubah teks judul pada halaman public.
4. Tambahkan satu layanan melalui menu admin.
5. Pastikan layanan muncul di halaman pemesanan.

**Target:** paham bedanya konfigurasi, database, dan tampilan.

### Level 4 — pahami SQL
1. Tampilkan semua pesanan beserta nama pelanggan.
2. Hitung total pembayaran per pesanan.
3. Cari pesanan berstatus `selesai`.
4. Cari bahan yang stoknya di bawah minimum.

Contoh jawaban query:

```sql
SELECT p.no_nota, pl.nama_pelanggan, p.status_pesanan
FROM pesanan AS p
JOIN pelanggan AS pl ON pl.id_pelanggan = p.id_pelanggan
WHERE p.status_pesanan = 'selesai';
```

### Level 5 — modifikasi logika
1. Temukan validasi nama di `pesan.php`.
2. Temukan validasi layanan di `Pesanan::saveItems()`.
3. Jelaskan apa yang terjadi jika ID layanan tidak ditemukan.
4. Jelaskan apa yang terjadi jika query INSERT detail gagal.
5. Jelaskan kenapa transaksi di-rollback.

### Level 6 — debugging
Saat terjadi error:
1. Baca pesan error dan catat file/baris.
2. Periksa apakah file yang dipanggil sudah `require_once`.
3. Periksa nama kolom/tabel SQL.
4. Periksa tipe data dan nilai form.
5. Periksa query dengan placeholder dan jumlah parameter.
6. Periksa relasi foreign key.
7. Uji ulang satu kasus kecil.

Jangan menghapus validasi atau proteksi keamanan hanya agar error hilang.

---

## 14. Pertanyaan uji pemahaman

Coba jawab tanpa melihat catatan. Jawaban singkat/petunjuk tersedia setelah soal.

1. Apa perbedaan `require_once` dan `include` secara umum?
2. Mengapa koneksi PDO disimpan di properti static?
3. Apa fungsi `prepare()` dan `execute()`?
4. Apa perbedaan `Database::all()` dan `Database::one()`?
5. Mengapa output nama pelanggan harus melewati `e()`?
6. Apa fungsi token CSRF?
7. Apa beda `password_hash()` dan `password_verify()`?
8. Apa tujuan `session_regenerate_id(true)` setelah login?
9. Mengapa pesanan public boleh memiliki `id_petugas = NULL`?
10. Mengapa `detail_pesanan` terpisah dari `pesanan`?
11. Apa fungsi transaksi pada `Pesanan::create()`?
12. Mengapa harga satuan disimpan di detail transaksi?
13. Apa yang dilakukan `array_map()` pada form public?
14. Mengapa total dari JavaScript tidak boleh dipercaya server?
15. Apa fungsi `tables.php` dibanding `crud.php`?
16. Apa perbedaan autentikasi dan otorisasi?
17. Mengapa penghapusan pesanan dibatasi jika sudah punya pembayaran/proses?
18. Apa arti `LEFT JOIN` pada query login?
19. Apa fungsi `COALESCE(SUM(...),0)`?
20. Mengapa query yang menggunakan nilai input memakai placeholder `?`?

### Petunjuk jawaban

1. Keduanya memuat file; `require_once` menghentikan eksekusi jika file wajib tidak ditemukan dan memastikan file tidak dimuat dua kali. `include` umumnya memberi warning jika file gagal dimuat.
2. Agar satu koneksi dipakai ulang dalam satu request, tidak membuat koneksi baru untuk setiap query.
3. `prepare()` menyiapkan query; `execute()` mengirim nilai parameter dan menjalankannya.
4. `all()` mengambil banyak baris; `one()` satu baris atau null.
5. Untuk mengubah karakter khusus HTML sehingga data tidak dieksekusi sebagai markup/script.
6. Memastikan request POST berasal dari form/sesi yang memiliki token yang benar.
7. `password_hash()` membuat hash; `password_verify()` mencocokkan password masukan dengan hash.
8. Mengganti ID session setelah autentikasi.
9. Karena pesanan yang dibuat pelanggan belum diterima oleh petugas tertentu.
10. Karena satu pesanan dapat mempunyai banyak layanan/rincian.
11. Menjamin seluruh rangkaian simpan berhasil bersama; jika gagal, perubahan dibatalkan.
12. Agar harga transaksi lama tidak berubah ketika harga katalog diperbarui.
13. Mengubah daftar ID layanan menjadi array item yang dibutuhkan `Pesanan::create()`.
14. Browser dapat dimanipulasi; server harus menghitung berdasarkan data database.
15. `tables.php` berisi konfigurasi tiap entitas; `crud.php` menjalankan operasi CRUD berdasarkan konfigurasi.
16. Autentikasi memeriksa identitas; otorisasi memeriksa izin.
17. Agar riwayat transaksi dan proses operasional tidak rusak/hilang.
18. Semua akun pengguna tetap dapat muncul meski tidak terhubung ke data petugas.
19. Jika hasil SUM null, gunakan nol.
20. Agar nilai input tidak disambung langsung ke SQL dan mengurangi risiko SQL injection.

---

## 15. Peta file lengkap: apa yang harus kamu baca

| File | Baris | Fokus pembelajaran |
|---|---:|---|
| `config/config.php` | 1–16 | konstanta konfigurasi, zona waktu |
| `includes/bootstrap.php` | 1–17 | session, BASE_URL, pemuatan file |
| `includes/Database.php` | 1–52 | class, static, PDO, prepared statement |
| `includes/Auth.php` | 1–49 | login, session, role |
| `includes/helpers.php` | 1–112 | fungsi, CSRF, escape, format, ID |
| `includes/Pesanan.php` | 1–169 | class, transaksi, validasi bisnis, query |
| `includes/layout.php` | 1–103 | fungsi template dan HTML |
| `includes/tables.php` | seluruh file | metadata entitas dan field CRUD |
| `includes/crud.php` | 1–265 | CRUD dinamis, validasi, transaksi |
| `index.php` | 1–118 | halaman beranda public |
| `pesan.php` | 1–67 | form dan proses pesanan public |
| `sukses.php` | 1–14 | konfirmasi berbasis session |
| `cek.php` | 1–57 | cek status nota + HP |
| `admin/login.php` | 1–30 | form login dan pemanggilan Auth |
| `admin/logout.php` | 1–4 | logout via POST |
| `admin/index.php` | 1–64 | dashboard dan agregasi |
| `admin/pesanan.php` | 1–52 | daftar dan pencarian pesanan |
| `admin/pesanan_detail.php` | 1–74 | relasi detail pesanan |
| `admin/pesanan_form.php` | 1–124 | tambah/edit, form array, JavaScript |
| `admin/master.php` | 1–4 | router CRUD master |
| `admin/laporan.php` | 1–53 | JOIN, SUM, COUNT, GROUP BY, laporan |
| `database/db_laundry.sql` | 1–202 | DDL, relasi, seed data |
| `assets/style.css` | seluruh file | selector, layout, responsive design |

### Urutan belajar yang paling efektif

1. `README.txt` → pahami fitur dan cara instalasi.
2. `database/db_laundry.sql` → pahami bentuk data.
3. `config/config.php` → pahami konfigurasi.
4. `bootstrap.php` → pahami cara aplikasi memuat komponen.
5. `Database.php` → pahami komunikasi ke MySQL.
6. `helpers.php` → pahami fungsi yang dipakai berulang.
7. `Pesanan.php` → pahami logika bisnis utama.
8. `pesan.php` → lihat cara form memanggil logika bisnis.
9. `Auth.php` + `admin/login.php` → pahami login.
10. `admin/pesanan_form.php` → pahami CRUD pesanan.
11. `tables.php` + `crud.php` → pahami CRUD master generik.
12. `layout.php`, `style.css`, lalu halaman lainnya.

---

## 16. Hal yang perlu diperhatikan saat menilai kode

Ini bukan berarti aplikasi pasti gagal; ini adalah titik yang layak kamu pahami dan uji saat belajar:

1. **SQL import menghapus database lama.** Baris `DROP DATABASE` pada file SQL berarti data sebelumnya hilang jika file diimpor ulang. Gunakan database latihan atau backup dahulu.
2. **Konfigurasi default bukan untuk produksi.** `root` tanpa password umum di XAMPP lokal, tetapi bukan pilihan aman untuk server publik.
3. **Password awal wajib diganti.** README secara eksplisit menyarankan penggantian akun awal.
4. **Nomor WhatsApp dan Maps masih placeholder/kosong.** Isi di `config/config.php` jika fitur tersebut ingin digunakan.
5. **Pesanan public awalnya bernilai nol.** Ini desain alur: pelanggan memilih layanan, berat/jumlah dikonfirmasi petugas kemudian.
6. **Validasi server tetap wajib.** Validasi HTML/JavaScript hanya membantu pengguna; server harus memeriksa ulang semua input.
7. **ID tabel dinamis pada CRUD.** Nama tabel/kolom pada `crud.php` berasal dari konfigurasi `tables.php`; jangan pernah mengubahnya agar berasal langsung dari input bebas pengguna.
8. **Hak akses petugas/admin.** Baca `admin_only` pada `tables.php` dan `Auth::requireAdmin()` untuk memahami menu mana yang dibatasi.

---

## 17. Glosarium singkat

| Istilah | Arti sederhana |
|---|---|
| Backend | bagian server yang memproses data |
| Frontend | bagian yang dilihat/digunakan pengguna |
| Request | permintaan browser ke server |
| Response | jawaban server ke browser |
| CRUD | Create, Read, Update, Delete |
| Query | perintah SQL ke database |
| PDO | antarmuka PHP untuk database |
| Prepared statement | query dengan placeholder dan parameter terpisah |
| Session | penyimpanan data sementara per sesi browser |
| CSRF | serangan yang memanfaatkan sesi pengguna untuk mengirim request tanpa izin |
| Hash password | representasi satu arah untuk memverifikasi password |
| PK | primary key, identitas unik baris |
| FK | foreign key, penghubung antar tabel |
| JOIN | menggabungkan data dari beberapa tabel |
| Transaction | sekumpulan perubahan yang commit bersama atau rollback |
| Callback | fungsi yang dikirim sebagai argumen untuk dipanggil kemudian |
| IIFE | fungsi JavaScript yang langsung dijalankan |
| DOM | representasi elemen HTML yang dapat diakses JavaScript |
| Responsive | tampilan menyesuaikan ukuran layar |

## Penutup: target akhir belajar

Kamu sudah memahami proyek jika dapat melakukan lima hal ini tanpa menyalin jawaban:

1. Menjelaskan perjalanan request dari browser ke PHP lalu ke MySQL.
2. Menjelaskan relasi `pesanan`, `detail_pesanan`, `pelanggan`, `layanan`, dan `pembayaran`.
3. Membaca `Pesanan::create()` dan menerangkan setiap langkahnya.
4. Membuat perubahan sederhana pada form/tampilan tanpa merusak proses simpan.
5. Menemukan sumber masalah berdasarkan pesan error, file, baris, query, dan data yang dikirim.

**Saran belajar:** mulai dari `Database.php`, `Pesanan.php`, dan `pesan.php`. Tiga file ini akan mengajarkan konsep paling penting: koneksi database, logika bisnis, dan alur input pengguna.

---

# Lampiran A — kode sumber asli bernomor baris

Lampiran ini menyertakan kode asli yang diekstrak dari ZIP agar kamu bisa mencocokkan penjelasan dengan baris sebenarnya. Baca satu file per sesi. Kode tidak diubah oleh panduan ini.


## `.htaccess`

```text
1 | <FilesMatch "\.(sql|md|txt)$">
2 |   Require all denied
3 | </FilesMatch>
```

## `README.txt`

```txt
 1 | ATING LAUNDRY - Web CRUD (PHP + MySQL, tanpa framework)
 2 | ========================================================
 3 | Kebutuhan: PHP 8.0+ (ekstensi PDO MySQL), MySQL 8 / MariaDB 10.4+. Contoh: XAMPP.
 4 | 
 5 | CARA PASANG
 6 | 1. Salin folder "ating-laundry" ke htdocs (XAMPP) atau root web server.
 7 | 2. Buka phpMyAdmin > tab Import > pilih database/db_laundry.sql > Go.
 8 |    (Script ini membuat ulang database db_laundry beserta data contoh.)
 9 | 3. Sesuaikan config/config.php (user/password MySQL, alamat outlet, nomor WhatsApp).
10 | 4. Buka:
11 |    - Halaman public : http://localhost/ating-laundry/
12 |    - Login admin    : http://localhost/ating-laundry/admin/login.php
13 | 
14 | AKUN AWAL (ganti segera lewat menu Pengguna)
15 |    admin   / admin123     (peran: admin)
16 |    marlina / petugas123   (peran: petugas, terhubung ke PT01)
17 | 
18 | STRUKTUR
19 |    index.php, pesan.php, sukses.php, cek.php   -> halaman PUBLIC (tanpa login)
20 |    admin/                                      -> dashboard ADMIN (wajib login)
21 |      index.php          dashboard ringkasan
22 |      pesanan*.php       CRUD pesanan (daftar, detail, tambah/edit, hapus, ubah status)
23 |      master.php?t=...   CRUD generik: pelanggan, layanan, petugas, mesin, bahan,
24 |                         proses_cucian, pembayaran, pemakaian_bahan, pengguna
25 |      laporan.php        rekap pembayaran, layanan terlaris, belum diambil, belum lunas, stok menipis
26 |    includes/            Database, Auth, Pesanan/Pelanggan (class), helper, layout, mesin CRUD
27 |    database/db_laundry.sql
28 | 
29 | ATURAN BISNIS YANG DITERAPKAN
30 |    - Pelanggan tanpa akun; pesanan public punya id_petugas = NULL, pesanan admin wajib petugas.
31 |    - Cek pesanan: nomor nota + nomor HP; hanya menampilkan status & estimasi.
32 |    - Nomor nota acak (AT-yymmdd-XXXX), harga di detail_pesanan = snapshot saat pesanan dibuat.
33 |    - Pembayaran tidak boleh melebihi tagihan; stok bahan otomatis berkurang/kembali saat pemakaian dicatat/diubah/dihapus.
34 |    - Pesanan yang sudah punya pembayaran/proses cucian tidak bisa dihapus (ubah statusnya).
35 |    - Keamanan: PDO prepared statement, password_hash, token CSRF, escape output, batas percobaan login/cek.
```

## `admin/index.php`

```php
 1 | <?php
 2 | require_once __DIR__ . '/../includes/bootstrap.php';
 3 | Auth::require();
 4 | 
 5 | function delta(float $now, float $prev): string
 6 | {
 7 |     if ($prev == 0) return $now > 0 ? 'Naik dari kemarin' : 'Sama seperti kemarin';
 8 |     $p = round(($now - $prev) / $prev * 100);
 9 |     return ($p >= 0 ? '+' : '') . $p . '% dari kemarin';
10 | }
11 | 
12 | $hari   = (int)Database::val('SELECT COUNT(*) FROM pesanan WHERE DATE(tanggal_masuk) = CURDATE()');
13 | $kemarin = (int)Database::val('SELECT COUNT(*) FROM pesanan WHERE DATE(tanggal_masuk) = CURDATE() - INTERVAL 1 DAY');
14 | $proses = (int)Database::val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'diproses'");
15 | $siap   = (int)Database::val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'selesai'");
16 | $menunggu = (int)Database::val("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'diterima'");
17 | $uang   = (float)Database::val('SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran WHERE DATE(tanggal_bayar) = CURDATE()');
18 | $uangK  = (float)Database::val('SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran WHERE DATE(tanggal_bayar) = CURDATE() - INTERVAL 1 DAY');
19 | $bayarHari = (int)Database::val('SELECT COUNT(*) FROM pembayaran WHERE DATE(tanggal_bayar) = CURDATE()');
20 | $selesaiCuci = (int)Database::val('SELECT COUNT(*) FROM proses_cucian WHERE DATE(waktu_selesai) = CURDATE()');
21 | $public = (int)Database::val("SELECT COUNT(*) FROM pesanan WHERE sumber_pesanan = 'public' AND status_pesanan = 'diterima'");
22 | 
23 | $terbaru = Database::all(
24 |     "SELECT p.id_pesanan, p.no_nota, p.total_biaya, p.status_pesanan, pl.nama_pelanggan,
25 |             GROUP_CONCAT(l.nama_layanan ORDER BY l.nama_layanan SEPARATOR ', ') AS layanan
26 |      FROM pesanan p JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
27 |      LEFT JOIN detail_pesanan d ON d.id_pesanan = p.id_pesanan LEFT JOIN layanan l ON l.id_layanan = d.id_layanan
28 |      GROUP BY p.id_pesanan ORDER BY p.tanggal_masuk DESC, p.id_pesanan DESC LIMIT 6");
29 | $bahan = Database::all('SELECT * FROM bahan ORDER BY nama_bahan');
30 | 
31 | admin_header('Dashboard', 'index', 'Admin / Dashboard');
32 | $u = Auth::user();
33 | ?>
34 | <div class="toolbar"><div><strong>Selamat datang kembali, <?= e($u['nama']) ?>.</strong><div class="muted">Ringkasan operasional laundry &bull; <?= e(tgl(date('Y-m-d'))) ?></div></div>
35 |   <a class="btn" href="<?= e(url('admin/pesanan_form.php')) ?>">+ Buat Pesanan</a></div>
36 | 
37 | <?php if ($public > 0): ?>
38 |   <div class="alert alert-warn"><?= $public ?> pesanan dari halaman public menunggu konfirmasi berat/jumlah. <a href="<?= e(url('admin/pesanan.php?status=diterima')) ?>">Lihat pesanan</a></div>
39 | <?php endif; ?>
40 | 
41 | <div class="stats">
42 |   <div class="card stat"><span>Pesanan hari ini</span><b><?= $hari ?></b><em><?= e(delta($hari, $kemarin)) ?></em></div>
43 |   <div class="card stat"><span>Sedang diproses</span><b><?= $proses ?></b><em><?= $menunggu ?> menunggu diproses</em></div>
44 |   <div class="card stat"><span>Siap diambil</span><b><?= $siap ?></b><em>Menunggu pelanggan</em></div>
45 |   <div class="card stat"><span>Pendapatan hari ini</span><b><?= e(rupiah($uang)) ?></b><em><?= e(delta($uang, $uangK)) ?></em></div>
46 | </div>
47 | 
48 | <div class="dash-grid">
49 |   <div class="card"><div class="row-between"><h2>Pesanan terbaru</h2><a href="<?= e(url('admin/pesanan.php')) ?>">Lihat semua &rarr;</a></div>
50 |     <div class="tbl-wrap"><table class="tbl"><thead><tr><th>No. nota</th><th>Pelanggan</th><th>Layanan</th><th>Total</th><th>Status</th></tr></thead><tbody>
51 |     <?php foreach ($terbaru as $r): ?>
52 |       <tr><td><a href="<?= e(url('admin/pesanan_detail.php?id=' . $r['id_pesanan'])) ?>"><b><?= e($r['no_nota']) ?></b></a></td><td><?= e($r['nama_pelanggan']) ?></td>
53 |         <td class="muted"><?= e($r['layanan'] ?? '-') ?></td><td><?= (float)$r['total_biaya'] > 0 ? e(rupiah($r['total_biaya'])) : '<span class="muted">Menunggu berat</span>' ?></td><td><?= badge($r['status_pesanan']) ?></td></tr>
54 |     <?php endforeach; ?>
55 |     <?php if (!$terbaru): ?><tr><td colspan="5" class="empty">Belum ada pesanan.</td></tr><?php endif; ?>
56 |     </tbody></table></div></div>
57 |   <div class="card"><h2>Aktivitas hari ini</h2>
58 |     <p><b><?= $hari ?></b> pesanan baru masuk</p><p class="muted"><?= $selesaiCuci ?> proses cucian selesai</p><p class="muted"><?= $bayarHari ?> pembayaran diterima</p>
59 |     <hr><h2>Stok bahan</h2>
60 |     <?php foreach ($bahan as $b): $low = (float)$b['stok'] <= (float)$b['stok_minimum']; ?>
61 |       <p class="stok"><b><?= e($b['nama_bahan']) ?></b><br><span class="<?= $low ? 'warn' : 'ok' ?>"><?= e(rtrim(rtrim(number_format((float)$b['stok'], 2, ',', '.'), '0'), ',')) ?> <?= e($b['satuan']) ?> &bull; <?= $low ? 'Perlu dipantau' : 'Aman' ?></span></p>
62 |     <?php endforeach; ?></div>
63 | </div>
64 | <?php admin_footer();
```

## `admin/laporan.php`

```php
 1 | <?php
 2 | require_once __DIR__ . '/../includes/bootstrap.php';
 3 | Auth::require();
 4 | $dari = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['dari'] ?? '') ? $_GET['dari'] : date('Y-m-01');
 5 | $sampai = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['sampai'] ?? '') ? $_GET['sampai'] : date('Y-m-d');
 6 | 
 7 | $rekap = Database::all('SELECT DATE(tanggal_bayar) AS tgl, COUNT(*) AS n, SUM(jumlah_bayar) AS total FROM pembayaran
 8 |     WHERE DATE(tanggal_bayar) BETWEEN ? AND ? GROUP BY DATE(tanggal_bayar) ORDER BY tgl DESC', [$dari, $sampai]);
 9 | $sumTotal = array_sum(array_column($rekap, 'total'));
10 | $terlaris = Database::all('SELECT l.nama_layanan, COUNT(dp.id_detail) AS transaksi, SUM(dp.jumlah) AS jumlah, l.satuan
11 |     FROM detail_pesanan dp JOIN layanan l ON l.id_layanan = dp.id_layanan JOIN pesanan p ON p.id_pesanan = dp.id_pesanan
12 |     WHERE DATE(p.tanggal_masuk) BETWEEN ? AND ? GROUP BY l.id_layanan, l.nama_layanan, l.satuan ORDER BY transaksi DESC, jumlah DESC', [$dari, $sampai]);
13 | $belumAmbil = Database::all("SELECT p.id_pesanan, p.no_nota, pl.nama_pelanggan, pl.no_hp, p.estimasi_selesai, p.total_biaya
14 |     FROM pesanan p JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan WHERE p.status_pesanan = 'selesai' ORDER BY p.estimasi_selesai");
15 | $belumLunas = Database::all("SELECT * FROM (SELECT p.id_pesanan, p.no_nota, pl.nama_pelanggan, p.status_pesanan,
16 |     p.total_biaya + p.biaya_antar_jemput AS tagihan,
17 |     (SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran b WHERE b.id_pesanan = p.id_pesanan) AS dibayar, p.tanggal_masuk
18 |     FROM pesanan p JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan WHERE p.total_biaya > 0) x
19 |     WHERE tagihan > dibayar ORDER BY tanggal_masuk");
20 | $menipis = Database::all('SELECT * FROM bahan WHERE stok <= stok_minimum ORDER BY nama_bahan');
21 | 
22 | admin_header('Laporan', 'laporan', 'Admin / Laporan');
23 | ?>
24 | <form method="get" class="toolbar search"><label>Dari <input type="date" name="dari" value="<?= e($dari) ?>"></label>
25 |   <label>Sampai <input type="date" name="sampai" value="<?= e($sampai) ?>"></label><button class="btn btn-sm">Tampilkan</button></form>
26 | 
27 | <div class="two">
28 |   <div class="card"><h2>Rekap pembayaran per hari</h2><p class="muted small">Penerimaan pembayaran yang tercatat, bukan nilai seluruh pesanan masuk.</p>
29 |     <table class="tbl"><thead><tr><th>Tanggal</th><th>Transaksi</th><th>Total</th></tr></thead><tbody>
30 |     <?php foreach ($rekap as $r): ?><tr><td><?= e(tgl($r['tgl'])) ?></td><td><?= (int)$r['n'] ?></td><td><?= e(rupiah($r['total'])) ?></td></tr><?php endforeach; ?>
31 |     <?php if (!$rekap): ?><tr><td colspan="3" class="empty">Tidak ada pembayaran pada periode ini.</td></tr><?php else: ?><tr><td colspan="2"><b>Total periode</b></td><td><b><?= e(rupiah($sumTotal)) ?></b></td></tr><?php endif; ?></tbody></table></div>
32 |   <div class="card"><h2>Layanan paling banyak dipesan</h2>
33 |     <table class="tbl"><thead><tr><th>Layanan</th><th>Transaksi</th><th>Total jumlah</th></tr></thead><tbody>
34 |     <?php foreach ($terlaris as $r): ?><tr><td><?= e($r['nama_layanan']) ?></td><td><?= (int)$r['transaksi'] ?></td><td><?= e(rtrim(rtrim(number_format((float)$r['jumlah'], 2, ',', '.'), '0'), ',')) ?> <?= e($r['satuan']) ?></td></tr><?php endforeach; ?>
35 |     <?php if (!$terlaris): ?><tr><td colspan="3" class="empty">Belum ada data pada periode ini.</td></tr><?php endif; ?></tbody></table></div>
36 | </div>
37 | 
38 | <div class="card"><h2>Cucian selesai, belum diambil</h2>
39 |   <table class="tbl"><thead><tr><th>No. nota</th><th>Pelanggan</th><th>No. HP</th><th>Estimasi selesai</th><th>Total</th></tr></thead><tbody>
40 |   <?php foreach ($belumAmbil as $r): ?><tr><td><a href="<?= e(url('admin/pesanan_detail.php?id=' . $r['id_pesanan'])) ?>"><?= e($r['no_nota']) ?></a></td><td><?= e($r['nama_pelanggan']) ?></td><td><?= e($r['no_hp']) ?></td><td><?= e(tgl($r['estimasi_selesai'], true)) ?></td><td><?= e(rupiah($r['total_biaya'])) ?></td></tr><?php endforeach; ?>
41 |   <?php if (!$belumAmbil): ?><tr><td colspan="5" class="empty">Tidak ada cucian yang menunggu diambil.</td></tr><?php endif; ?></tbody></table></div>
42 | 
43 | <div class="two">
44 |   <div class="card"><h2>Pesanan belum lunas</h2>
45 |     <table class="tbl"><thead><tr><th>No. nota</th><th>Pelanggan</th><th>Sisa</th></tr></thead><tbody>
46 |     <?php foreach ($belumLunas as $r): ?><tr><td><a href="<?= e(url('admin/pesanan_detail.php?id=' . $r['id_pesanan'])) ?>"><?= e($r['no_nota']) ?></a></td><td><?= e($r['nama_pelanggan']) ?></td><td class="warn"><?= e(rupiah((float)$r['tagihan'] - (float)$r['dibayar'])) ?></td></tr><?php endforeach; ?>
47 |     <?php if (!$belumLunas): ?><tr><td colspan="3" class="empty">Semua pesanan sudah lunas.</td></tr><?php endif; ?></tbody></table></div>
48 |   <div class="card"><h2>Stok bahan menipis</h2>
49 |     <table class="tbl"><thead><tr><th>Bahan</th><th>Stok</th><th>Minimum</th></tr></thead><tbody>
50 |     <?php foreach ($menipis as $r): ?><tr><td><?= e($r['nama_bahan']) ?></td><td class="warn"><?= e((float)$r['stok'] . ' ' . $r['satuan']) ?></td><td><?= e((float)$r['stok_minimum'] . ' ' . $r['satuan']) ?></td></tr><?php endforeach; ?>
51 |     <?php if (!$menipis): ?><tr><td colspan="3" class="empty">Semua stok aman.</td></tr><?php endif; ?></tbody></table></div>
52 | </div>
53 | <?php admin_footer();
```

## `admin/login.php`

```php
 1 | <?php
 2 | require_once __DIR__ . '/../includes/bootstrap.php';
 3 | if (Auth::check()) redirect('admin/index.php');
 4 | $err = '';
 5 | if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 6 |     csrf_check();
 7 |     $_SESSION['login_try'] = array_values(array_filter($_SESSION['login_try'] ?? [], fn($t) => $t > time() - 600));
 8 |     if (count($_SESSION['login_try']) >= 6) {
 9 |         $err = 'Terlalu banyak percobaan masuk. Coba lagi dalam beberapa menit.';
10 |     } elseif (Auth::login(trim((string)($_POST['username'] ?? '')), (string)($_POST['password'] ?? ''))) {
11 |         unset($_SESSION['login_try']);
12 |         redirect('admin/index.php');
13 |     } else {
14 |         $_SESSION['login_try'][] = time();
15 |         $err = 'Username atau password salah, atau akun tidak aktif.';
16 |     }
17 | }
18 | html_head('Masuk');
19 | ?>
20 | <body class="login"><main class="card login-box">
21 |   <?= logo('ADMIN PANEL') ?>
22 |   <h1>Masuk ke dashboard</h1><p class="muted">Khusus admin dan petugas.</p>
23 |   <?php if ($err): ?><div class="alert alert-err" role="alert"><?= e($err) ?></div><?php endif; ?>
24 |   <form method="post" class="form"><?= csrf_field() ?>
25 |     <label class="field"><span>Username</span><input name="username" autocomplete="username" required autofocus></label>
26 |     <label class="field"><span>Password</span><input name="password" type="password" autocomplete="current-password" required></label>
27 |     <button class="btn">Masuk</button>
28 |   </form>
29 |   <p><a class="back" href="<?= e(url('index.php')) ?>">&larr; Kembali ke halaman public</a></p>
30 | </main></body></html>
```

## `admin/logout.php`

```php
1 | <?php
2 | require_once __DIR__ . '/../includes/bootstrap.php';
3 | if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); Auth::logout(); }
4 | redirect('admin/login.php');
```

## `admin/master.php`

```php
1 | <?php
2 | require_once __DIR__ . '/../includes/bootstrap.php';
3 | require_once __DIR__ . '/../includes/crud.php';
4 | crud_run((string)($_GET['t'] ?? ''));
```

## `admin/pesanan.php`

```php
 1 | <?php
 2 | require_once __DIR__ . '/../includes/bootstrap.php';
 3 | Auth::require();
 4 | 
 5 | if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'delete') {
 6 |     csrf_check();
 7 |     $msg = Pesanan::delete((string)($_POST['id'] ?? ''));
 8 |     $msg ? flash('err', $msg) : flash('ok', 'Pesanan berhasil dihapus.');
 9 |     redirect('admin/pesanan.php');
10 | }
11 | 
12 | $q = trim((string)($_GET['q'] ?? ''));
13 | $status = (string)($_GET['status'] ?? '');
14 | $where = []; $params = [];
15 | if ($q !== '') { $where[] = '(p.no_nota LIKE ? OR pl.nama_pelanggan LIKE ? OR pl.no_hp LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
16 | if (isset(STATUS_LABEL[$status])) { $where[] = 'p.status_pesanan = ?'; $params[] = $status; }
17 | $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';
18 | 
19 | $total = (int)Database::val("SELECT COUNT(*) FROM pesanan p JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan$w", $params);
20 | [$page, $pages, $off] = paginate($total, 15, (int)($_GET['p'] ?? 1));
21 | $rows = Database::all(
22 |     "SELECT p.*, pl.nama_pelanggan, GROUP_CONCAT(l.nama_layanan ORDER BY l.nama_layanan SEPARATOR ', ') AS layanan
23 |      FROM pesanan p JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
24 |      LEFT JOIN detail_pesanan d ON d.id_pesanan = p.id_pesanan LEFT JOIN layanan l ON l.id_layanan = d.id_layanan
25 |      $w GROUP BY p.id_pesanan ORDER BY p.tanggal_masuk DESC, p.id_pesanan DESC LIMIT 15 OFFSET $off", $params);
26 | 
27 | admin_header('Pesanan', 'pesanan', 'Admin / Pesanan');
28 | ?>
29 | <div class="toolbar">
30 |   <form method="get" class="search">
31 |     <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nomor nota, nama, atau nomor HP..." aria-label="Cari pesanan">
32 |     <select name="status" aria-label="Filter status"><option value="">Semua status</option>
33 |       <?php foreach (STATUS_LABEL as $k => $l): ?><option value="<?= e($k) ?>" <?= $k === $status ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
34 |     <button class="btn btn-sm">Cari</button><?php if ($q !== '' || $status !== ''): ?><a class="btn btn-line btn-sm" href="<?= e(url('admin/pesanan.php')) ?>">Bersihkan</a><?php endif; ?>
35 |   </form>
36 |   <a class="btn" href="<?= e(url('admin/pesanan_form.php')) ?>">+ Tambah pesanan</a>
37 | </div>
38 | <div class="card tbl-wrap"><table class="tbl"><thead><tr><th>No. nota</th><th>Pelanggan</th><th>Layanan</th><th>Total</th><th>Status</th><th>Sumber</th><th>Aksi</th></tr></thead><tbody>
39 | <?php foreach ($rows as $r): ?>
40 |   <tr><td><b><?= e($r['no_nota']) ?></b><div class="muted small"><?= e(tgl($r['tanggal_masuk'])) ?></div></td>
41 |     <td><?= e($r['nama_pelanggan']) ?></td><td class="muted"><?= e($r['layanan'] ?? '-') ?></td>
42 |     <td><?= (float)$r['total_biaya'] > 0 ? e(rupiah($r['total_biaya'])) : '<span class="muted">Menunggu berat</span>' ?></td>
43 |     <td><?= badge($r['status_pesanan']) ?></td><td><span class="badge b-off"><?= $r['sumber_pesanan'] === 'public' ? 'Public' : 'Admin' ?></span></td>
44 |     <td class="actions"><a class="btn btn-sm" href="<?= e(url('admin/pesanan_detail.php?id=' . $r['id_pesanan'])) ?>">Detail</a>
45 |       <a class="btn btn-sm" href="<?= e(url('admin/pesanan_form.php?id=' . $r['id_pesanan'])) ?>">Edit</a>
46 |       <form method="post" data-confirm="<?= e($r['no_nota'] . ' - ' . $r['nama_pelanggan']) ?>. Pesanan akan dihapus dari daftar. Pastikan data yang dipilih sudah benar."><?= csrf_field() ?>
47 |         <input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= e($r['id_pesanan']) ?>"><button class="btn btn-sm btn-danger">Hapus</button></form></td></tr>
48 | <?php endforeach; ?>
49 | <?php if (!$rows): ?><tr><td colspan="7" class="empty"><?= $q !== '' || $status !== '' ? 'Tidak ada pesanan yang cocok dengan pencarian.' : 'Belum ada pesanan. Klik "Tambah pesanan" untuk memulai.' ?></td></tr><?php endif; ?>
50 | </tbody></table></div>
51 | <p class="muted small"><?= $total ?> pesanan</p><?= pager($page, $pages) ?>
52 | <?php admin_footer();
```

## `admin/pesanan_detail.php`

```php
 1 | <?php
 2 | require_once __DIR__ . '/../includes/bootstrap.php';
 3 | Auth::require();
 4 | $id = (string)($_GET['id'] ?? ($_POST['id'] ?? ''));
 5 | $p = Pesanan::find($id);
 6 | if (!$p) { flash('err', 'Pesanan tidak ditemukan.'); redirect('admin/pesanan.php'); }
 7 | 
 8 | if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 9 |     csrf_check();
10 |     $do = $_POST['do'] ?? '';
11 |     if ($do === 'status') {
12 |         try {
13 |             Pesanan::setStatus($id, (string)($_POST['status'] ?? ''));
14 |             flash('ok', 'Status pesanan diperbarui.');
15 |             if (($_POST['status'] ?? '') === 'diambil' && (float)$p['dibayar'] < (float)$p['total_biaya'] + (float)$p['biaya_antar_jemput']) {
16 |                 flash('warn', 'Pesanan ditandai sudah diambil, tetapi masih ada sisa tagihan.');
17 |             }
18 |         } catch (RuntimeException $e) { flash('err', $e->getMessage()); }
19 |     } elseif ($do === 'delete') {
20 |         $msg = Pesanan::delete($id);
21 |         if ($msg) flash('err', $msg); else { flash('ok', 'Pesanan berhasil dihapus.'); redirect('admin/pesanan.php'); }
22 |     }
23 |     redirect('admin/pesanan_detail.php?id=' . $id);
24 | }
25 | 
26 | $items = Pesanan::items($id);
27 | $bayar = Database::all('SELECT * FROM pembayaran WHERE id_pesanan = ? ORDER BY tanggal_bayar', [$id]);
28 | $proses = Database::all('SELECT pc.*, m.nama_mesin FROM proses_cucian pc JOIN mesin m ON m.id_mesin = pc.id_mesin WHERE pc.id_pesanan = ? ORDER BY pc.waktu_mulai', [$id]);
29 | $tagihan = (float)$p['total_biaya'] + (float)$p['biaya_antar_jemput'];
30 | $sisa = max(0, $tagihan - (float)$p['dibayar']);
31 | 
32 | admin_header('Detail pesanan', 'pesanan', 'Admin / Pesanan');
33 | ?>
34 | <a class="btn btn-line" href="<?= e(url('admin/pesanan.php')) ?>">&larr; Daftar pesanan</a>
35 | <div class="card detail">
36 |   <div class="row-between"><div><h2><?= e($p['no_nota']) ?></h2><span class="muted"><?= e(tgl($p['tanggal_masuk'], true)) ?> &bull; <?= $p['sumber_pesanan'] === 'public' ? 'Dibuat pelanggan (public)' : 'Dibuat petugas' ?></span></div><?= badge($p['status_pesanan']) ?></div>
37 |   <hr>
38 |   <dl class="kv2">
39 |     <div><dt>Nama pelanggan</dt><dd><?= e($p['nama_pelanggan']) ?></dd></div>
40 |     <div><dt>Nomor WhatsApp</dt><dd><?= e($p['no_hp']) ?></dd></div>
41 |     <div><dt>Alamat</dt><dd><?= e($p['alamat'] ?: '-') ?></dd></div>
42 |     <div><dt>Petugas penerima</dt><dd><?= e($p['nama_petugas'] ?? 'Belum ada (pesanan public)') ?></dd></div>
43 |     <div><dt>Estimasi selesai</dt><dd><?= e(tgl($p['estimasi_selesai'], true)) ?></dd></div>
44 |     <div><dt>Tanggal diambil</dt><dd><?= e(tgl($p['tanggal_diambil'], true)) ?></dd></div>
45 |     <div class="wide"><dt>Catatan</dt><dd><?= e($p['catatan'] ?: '-') ?></dd></div>
46 |   </dl>
47 |   <h3>Rincian layanan</h3>
48 |   <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Layanan</th><th>Jumlah</th><th>Harga satuan</th><th>Subtotal</th></tr></thead><tbody>
49 |     <?php foreach ($items as $i): ?><tr><td><?= e($i['nama_layanan']) ?></td><td><?= e(rtrim(rtrim(number_format((float)$i['jumlah'], 2, ',', '.'), '0'), ',')) ?> <?= e($i['satuan']) ?></td><td><?= e(rupiah($i['harga_satuan'])) ?></td><td><?= e(rupiah($i['subtotal'])) ?></td></tr><?php endforeach; ?>
50 |   </tbody></table></div>
51 |   <?php if ((float)$p['total_biaya'] == 0): ?><div class="alert alert-warn">Berat/jumlah belum diisi. Klik "Edit pesanan" untuk menghitung total biaya.</div><?php endif; ?>
52 |   <dl class="sum"><dt>Biaya layanan</dt><dd><?= e(rupiah($p['total_biaya'])) ?></dd><dt>Antar jemput</dt><dd><?= e(rupiah($p['biaya_antar_jemput'])) ?></dd>
53 |     <dt>Total tagihan</dt><dd><b><?= e(rupiah($tagihan)) ?></b></dd><dt>Sudah dibayar</dt><dd><?= e(rupiah($p['dibayar'])) ?></dd><dt>Sisa tagihan</dt><dd><b class="<?= $sisa > 0 ? 'warn' : 'ok' ?>"><?= e(rupiah($sisa)) ?></b></dd></dl>
54 | 
55 |   <form method="post" class="status-form"><?= csrf_field() ?><input type="hidden" name="do" value="status"><input type="hidden" name="id" value="<?= e($id) ?>">
56 |     <label for="st">Ubah status</label><select id="st" name="status"><?php foreach (STATUS_LABEL as $k => $l): ?><option value="<?= e($k) ?>" <?= $k === $p['status_pesanan'] ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
57 |     <button class="btn btn-sm">Simpan status</button></form>
58 | 
59 |   <div class="btn-row"><a class="btn" href="<?= e(url('admin/pesanan_form.php?id=' . $id)) ?>">Edit pesanan</a>
60 |     <a class="btn btn-line" href="<?= e(url('admin/master.php?t=pembayaran&a=new&id_pesanan=' . $id)) ?>">Catat pembayaran</a>
61 |     <a class="btn btn-line" href="<?= e(url('admin/master.php?t=proses_cucian&a=new&id_pesanan=' . $id)) ?>">Catat proses cucian</a>
62 |     <form method="post" data-confirm="<?= e($p['no_nota'] . ' - ' . $p['nama_pelanggan']) ?>. Pesanan akan dihapus dari daftar. Pastikan data yang dipilih sudah benar."><?= csrf_field() ?>
63 |       <input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= e($id) ?>"><button class="btn btn-danger">Hapus pesanan</button></form></div>
64 | </div>
65 | 
66 | <div class="two">
67 |   <div class="card"><h3>Riwayat pembayaran</h3>
68 |     <?php if (!$bayar): ?><p class="muted">Belum ada pembayaran.</p><?php else: ?><table class="tbl"><tbody>
69 |       <?php foreach ($bayar as $b): ?><tr><td><?= e(tgl($b['tanggal_bayar'], true)) ?></td><td><?= e($b['jenis_bayar']) ?> &bull; <?= e($b['metode_bayar']) ?></td><td><b><?= e(rupiah($b['jumlah_bayar'])) ?></b></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div>
70 |   <div class="card"><h3>Proses cucian</h3>
71 |     <?php if (!$proses): ?><p class="muted">Belum ada proses tercatat.</p><?php else: ?><table class="tbl"><tbody>
72 |       <?php foreach ($proses as $r): ?><tr><td><?= e(ucfirst($r['tahap'])) ?></td><td><?= e($r['nama_mesin']) ?></td><td><?= e(tgl($r['waktu_mulai'], true)) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div>
73 | </div>
74 | <?php admin_footer();
```

## `admin/pesanan_form.php`

```php
  1 | <?php
  2 | require_once __DIR__ . '/../includes/bootstrap.php';
  3 | Auth::require();
  4 | 
  5 | $id = (string)($_GET['id'] ?? ($_POST['id'] ?? ''));
  6 | $old = $id !== '' ? Pesanan::find($id) : null;
  7 | if ($id !== '' && !$old) { flash('err', 'Pesanan tidak ditemukan.'); redirect('admin/pesanan.php'); }
  8 | 
  9 | $layanan = Database::all('SELECT * FROM layanan ORDER BY status_aktif DESC, id_layanan');
 10 | $pelanggan = Database::all('SELECT id_pelanggan, nama_pelanggan, no_hp FROM pelanggan ORDER BY nama_pelanggan');
 11 | $petugas = Database::all('SELECT id_petugas, nama_petugas FROM petugas ORDER BY nama_petugas');
 12 | $err = [];
 13 | 
 14 | if ($old) {
 15 |     $oldItems = Pesanan::items($id);
 16 |     $f = ['id_pelanggan' => $old['id_pelanggan'], 'nama' => '', 'no_hp' => '', 'alamat' => '', 'id_petugas' => $old['id_petugas'] ?? '',
 17 |           'status' => $old['status_pesanan'], 'biaya_antar_jemput' => $old['biaya_antar_jemput'], 'catatan' => $old['catatan'] ?? '',
 18 |           'items' => array_map(fn($r) => ['id_layanan' => $r['id_layanan'], 'jumlah' => (float)$r['jumlah']], $oldItems)];
 19 | } else {
 20 |     $f = ['id_pelanggan' => '', 'nama' => '', 'no_hp' => '', 'alamat' => '', 'id_petugas' => Auth::user()['id_petugas'] ?? '',
 21 |           'status' => 'diterima', 'biaya_antar_jemput' => 0, 'catatan' => '', 'items' => [['id_layanan' => '', 'jumlah' => '']]];
 22 | }
 23 | 
 24 | if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 25 |     csrf_check();
 26 |     $f = [
 27 |         'id_pelanggan' => (string)($_POST['id_pelanggan'] ?? ''), 'nama' => trim((string)($_POST['nama'] ?? '')),
 28 |         'no_hp' => trim((string)($_POST['no_hp'] ?? '')), 'alamat' => trim((string)($_POST['alamat'] ?? '')),
 29 |         'id_petugas' => (string)($_POST['id_petugas'] ?? ''), 'status' => (string)($_POST['status'] ?? 'diterima'),
 30 |         'biaya_antar_jemput' => (string)($_POST['biaya_antar_jemput'] ?? '0'), 'catatan' => trim((string)($_POST['catatan'] ?? '')), 'items' => [],
 31 |     ];
 32 |     foreach ((array)($_POST['item_layanan'] ?? []) as $i => $lid) {
 33 |         if ($lid === '') continue;
 34 |         $f['items'][] = ['id_layanan' => (string)$lid, 'jumlah' => (string)($_POST['item_jumlah'][$i] ?? '')];
 35 |     }
 36 |     if (!$f['items']) $f['items'][] = ['id_layanan' => '', 'jumlah' => ''];
 37 | 
 38 |     $in = ['id_petugas' => $f['id_petugas'], 'catatan' => $f['catatan'], 'status' => $f['status'], 'sumber' => 'admin',
 39 |            'items' => array_filter($f['items'], fn($x) => $x['id_layanan'] !== '')];
 40 |     if (!isset(STATUS_LABEL[$f['status']])) $err[] = 'Status tidak valid.';
 41 |     $antar = str_replace(',', '.', $f['biaya_antar_jemput']);
 42 |     if (!is_numeric($antar) || (float)$antar < 0) $err[] = 'Biaya antar jemput harus berupa angka (tidak negatif).'; else $in['biaya_antar_jemput'] = (float)$antar;
 43 |     foreach ($in['items'] as $it) if (!is_numeric(str_replace(',', '.', $it['jumlah'] ?: '0')) || (float)str_replace(',', '.', $it['jumlah'] ?: '0') < 0) { $err[] = 'Berat/jumlah harus berupa angka (tidak negatif).'; break; }
 44 | 
 45 |     if ($f['id_pelanggan'] !== '') {
 46 |         $in['id_pelanggan'] = $f['id_pelanggan'];
 47 |     } else {
 48 |         $hp = normalize_hp($f['no_hp']);
 49 |         if ($f['nama'] === '') $err[] = 'Pilih pelanggan atau isi nama pelanggan baru.';
 50 |         if ($hp === null) $err[] = 'Nomor HP pelanggan baru tidak valid.';
 51 |         $in += ['nama' => $f['nama'], 'no_hp' => $hp, 'alamat' => $f['alamat']];
 52 |     }
 53 |     if (!$err) {
 54 |         try {
 55 |             if ($old) { Pesanan::update($id, $in); flash('ok', 'Perubahan pesanan berhasil disimpan.'); redirect('admin/pesanan_detail.php?id=' . $id); }
 56 |             $r = Pesanan::create($in);
 57 |             if ($f['status'] !== 'diterima') Pesanan::setStatus($r['id'], $f['status']);
 58 |             flash('ok', 'Pesanan ' . $r['nota'] . ' berhasil dibuat.');
 59 |             redirect('admin/pesanan_detail.php?id=' . $r['id']);
 60 |         } catch (RuntimeException $e) { $err[] = $e->getMessage(); }
 61 |     }
 62 | }
 63 | 
 64 | admin_header($old ? 'Edit pesanan' : 'Tambah pesanan', 'pesanan', 'Admin / Pesanan');
 65 | $opsiLayanan = function (string $sel) use ($layanan): string {
 66 |     $h = '<option value="">Pilih layanan...</option>';
 67 |     foreach ($layanan as $l) {
 68 |         if (!$l['status_aktif'] && $l['id_layanan'] !== $sel) continue;
 69 |         $h .= '<option value="' . e($l['id_layanan']) . '" data-harga="' . e($l['harga']) . '" data-satuan="' . e($l['satuan']) . '"' . ($l['id_layanan'] === $sel ? ' selected' : '') . '>'
 70 |             . e($l['nama_layanan'] . ' - ' . rupiah($l['harga']) . '/' . $l['satuan']) . '</option>';
 71 |     }
 72 |     return $h;
 73 | };
 74 | ?>
 75 | <a class="btn btn-line" href="<?= e(url($old ? 'admin/pesanan_detail.php?id=' . $id : 'admin/pesanan.php')) ?>">&larr; Batal</a>
 76 | <?php foreach ($err as $m): ?><div class="alert alert-err" role="alert"><?= e($m) ?></div><?php endforeach; ?>
 77 | <form method="post" class="card form" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($id) ?>">
 78 |   <h2><?= $old ? e($old['no_nota']) : 'Pesanan baru' ?></h2>
 79 |   <?php if ($old && $old['sumber_pesanan'] === 'public'): ?><p class="muted">Pesanan ini dibuat pelanggan lewat halaman public. Isi berat/jumlah untuk menghitung total biaya.</p><?php endif; ?>
 80 |   <div class="grid2">
 81 |     <label class="field wide"><span>Pelanggan</span><select name="id_pelanggan"><option value="">+ Pelanggan baru (isi data di bawah)</option>
 82 |       <?php foreach ($pelanggan as $p): ?><option value="<?= e($p['id_pelanggan']) ?>" <?= $p['id_pelanggan'] === $f['id_pelanggan'] ? 'selected' : '' ?>><?= e($p['nama_pelanggan'] . ' - ' . $p['no_hp']) ?></option><?php endforeach; ?></select></label>
 83 |     <label class="field"><span>Nama pelanggan baru</span><input name="nama" value="<?= e($f['nama']) ?>" maxlength="100"></label>
 84 |     <label class="field"><span>Nomor HP / WhatsApp</span><input name="no_hp" type="tel" value="<?= e($f['no_hp']) ?>" maxlength="20"></label>
 85 |     <label class="field wide"><span>Alamat pelanggan baru</span><input name="alamat" value="<?= e($f['alamat']) ?>"></label>
 86 |   </div>
 87 |   <h3>Layanan</h3>
 88 |   <div id="items">
 89 |     <?php foreach ($f['items'] as $it): ?>
 90 |       <div class="item-row"><select name="item_layanan[]" aria-label="Layanan"><?= $opsiLayanan((string)$it['id_layanan']) ?></select>
 91 |         <input type="number" name="item_jumlah[]" value="<?= e($it['jumlah']) ?>" min="0" step="0.1" placeholder="Berat / jumlah" aria-label="Berat atau jumlah">
 92 |         <button type="button" class="btn btn-line btn-sm rm" aria-label="Hapus baris">Hapus</button></div>
 93 |     <?php endforeach; ?>
 94 |   </div>
 95 |   <template id="tpl"><div class="item-row"><select name="item_layanan[]" aria-label="Layanan"><?= $opsiLayanan('') ?></select>
 96 |     <input type="number" name="item_jumlah[]" min="0" step="0.1" placeholder="Berat / jumlah" aria-label="Berat atau jumlah"><button type="button" class="btn btn-line btn-sm rm">Hapus</button></div></template>
 97 |   <p><button type="button" class="btn btn-line btn-sm" id="add">+ Tambah layanan</button> <span class="muted">Estimasi total: <b id="est">Rp0</b></span></p>
 98 |   <div class="grid2">
 99 |     <label class="field"><span>Petugas penerima <?= ($old && $old['sumber_pesanan'] === 'public') ? '' : '*' ?></span><select name="id_petugas"><option value="">- Belum ada -</option>
100 |       <?php foreach ($petugas as $p): ?><option value="<?= e($p['id_petugas']) ?>" <?= $p['id_petugas'] === $f['id_petugas'] ? 'selected' : '' ?>><?= e($p['nama_petugas']) ?></option><?php endforeach; ?></select></label>
101 |     <label class="field"><span>Status pesanan</span><select name="status"><?php foreach (STATUS_LABEL as $k => $l): ?><option value="<?= e($k) ?>" <?= $k === $f['status'] ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
102 |     <label class="field"><span>Biaya antar jemput (Rp)</span><input type="number" name="biaya_antar_jemput" value="<?= e($f['biaya_antar_jemput']) ?>" min="0" step="500"></label>
103 |     <label class="field wide"><span>Catatan</span><textarea name="catatan" rows="2" placeholder="Contoh: pisahkan pakaian putih dan berwarna"><?= e($f['catatan']) ?></textarea></label>
104 |   </div>
105 |   <div class="row-end"><a class="btn btn-line" href="<?= e(url('admin/pesanan.php')) ?>">Batal</a><button class="btn"><?= $old ? 'Simpan perubahan' : 'Simpan pesanan' ?></button></div>
106 | </form>
107 | <script>
108 | (function(){
109 |   var box=document.getElementById('items'), est=document.getElementById('est');
110 |   function hitung(){
111 |     var t=0; box.querySelectorAll('.item-row').forEach(function(r){
112 |       var o=r.querySelector('select').selectedOptions[0], q=parseFloat(r.querySelector('input').value)||0;
113 |       if(o&&o.dataset.harga) t+=q*parseFloat(o.dataset.harga);
114 |     });
115 |     est.textContent='Rp'+Math.round(t).toLocaleString('id-ID');
116 |   }
117 |   document.getElementById('add').onclick=function(){ box.appendChild(document.getElementById('tpl').content.cloneNode(true)); };
118 |   box.addEventListener('click',function(e){
119 |     if(e.target.classList.contains('rm')){ if(box.children.length>1) e.target.closest('.item-row').remove(); hitung(); }
120 |   });
121 |   box.addEventListener('input',hitung); box.addEventListener('change',hitung); hitung();
122 | })();
123 | </script>
124 | <?php admin_footer();
```

## `assets/style.css`

```css
  1 | :root{--teal:#0a8391;--teal-d:#065f69;--mint:#e6f4f1;--bg:#f3f7f8;--ink:#16292f;--muted:#6a7b81;--line:#dde7ea;--btn:#272727;--ok:#0f7a4a;--warn:#b26a00;--bad:#b3261e;--r:14px}
  2 | *{box-sizing:border-box}
  3 | html{scroll-behavior:smooth}
  4 | body{margin:0;font:15px/1.55 Inter,"Segoe UI",system-ui,-apple-system,Roboto,Arial,sans-serif;color:var(--ink);background:var(--bg)}
  5 | h1,h2,h3,h4{line-height:1.2;margin:0 0 .5rem;letter-spacing:-.01em}
  6 | h1{font-size:clamp(2rem,5vw,3.2rem)} h2{font-size:1.25rem} h3{font-size:1.02rem} h4{font-size:.95rem}
  7 | p{margin:0 0 .8rem} a{color:var(--teal)} hr{border:0;border-top:1px solid var(--line);margin:1rem 0}
  8 | .muted{color:var(--muted)} .small{font-size:.85rem} .warn{color:var(--warn)} .ok{color:var(--ok)}
  9 | :focus-visible{outline:3px solid var(--teal);outline-offset:2px}
 10 | .wrap{max-width:1120px;margin:0 auto;padding:0 20px}
 11 | 
 12 | /* logo & buttons */
 13 | .logo{display:inline-flex;align-items:center;gap:10px;color:var(--ink);font-weight:700;font-size:1.1rem}
 14 | .logo-mark{width:34px;height:34px;border-radius:10px;background:var(--teal);display:inline-block}
 15 | .logo-text{display:flex;flex-direction:column;line-height:1.1}.logo-text small{font-size:.58rem;color:var(--muted);letter-spacing:.06em;font-weight:600}
 16 | .btn{display:inline-block;border:1px solid var(--btn);background:var(--btn);color:#fff;border-radius:10px;padding:10px 18px;font:inherit;font-weight:500;cursor:pointer;text-decoration:none;line-height:1.2}
 17 | .btn:hover{background:#000}.btn-sm{padding:6px 12px;font-size:.85rem;border-radius:8px}
 18 | .btn-line{background:#fff;color:var(--ink);border-color:var(--line)}.btn-line:hover{background:var(--mint)}
 19 | .btn-danger{background:#fff;color:var(--bad);border-color:#efc5c1}.btn-danger:hover{background:#fdeceb}
 20 | .btn-light{background:#fff;color:var(--teal-d);border-color:#fff}.btn-light:hover{background:var(--mint)}
 21 | .btn-row{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin:1rem 0}
 22 | 
 23 | /* public */
 24 | .pub-head{background:#fff;border-bottom:1px solid var(--line);position:sticky;top:0;z-index:5}
 25 | .bar{display:flex;align-items:center;justify-content:space-between;gap:16px;height:68px}
 26 | .pub-nav{display:flex;gap:22px}.pub-nav a{color:var(--muted);text-decoration:none;font-size:.9rem}.pub-nav a:hover,.pub-nav a.on{color:var(--teal);font-weight:600}
 27 | .hero{display:grid;grid-template-columns:1.1fr .9fr;gap:40px;align-items:center;padding-top:56px;padding-bottom:40px}
 28 | .eyebrow{color:var(--teal);font-weight:600;font-size:.82rem;margin-bottom:.8rem}
 29 | .lead{color:var(--muted);font-size:1.05rem;max-width:52ch;margin:1rem 0}
 30 | .ticks{list-style:none;display:flex;gap:18px;flex-wrap:wrap;padding:0;margin:1rem 0 0;color:var(--muted);font-size:.85rem}.ticks li::before{content:"\2713\00a0";color:var(--teal)}
 31 | .hero-card{background:var(--mint);border-radius:28px;padding:48px 32px;text-align:center;min-height:260px;display:flex;flex-direction:column;align-items:center;justify-content:center}
 32 | .hero-ico{width:80px;height:80px;border-radius:24px;background:#c9e9e3;margin-bottom:20px}.hero-card small{color:var(--teal);font-weight:600}
 33 | .strip{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;background:#eaf1f2;border-radius:var(--r);padding:16px 28px;margin:16px 0 8px;font-size:.9rem}.strip b{color:var(--teal)}
 34 | .sect{padding-top:44px;padding-bottom:12px}
 35 | .cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:14px;margin-top:18px}
 36 | .svc{background:#fff;border:1px solid var(--line);border-radius:var(--r);padding:18px}.svc small{color:var(--teal);font-weight:600;font-size:.7rem}.svc h3{margin:.3rem 0}.svc strong{color:var(--teal);display:block;margin-bottom:.4rem}
 37 | .steps{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin-top:18px}.steps>div{background:#eaf1f2;border-radius:var(--r);padding:20px}.steps b{color:var(--teal);font-size:1.4rem}
 38 | .cta{background:var(--teal-d);color:#fff;border-radius:var(--r);padding:28px 32px;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;margin-top:40px}.cta h2{margin:.2rem 0}.cta p{margin:0;opacity:.85}.cta small{opacity:.8}
 39 | .loc{display:grid;grid-template-columns:1fr 1.3fr;gap:32px;align-items:center;padding-bottom:56px}
 40 | .map{border:1px solid var(--line);border-radius:var(--r);min-height:260px;background:#fff;display:grid;place-items:center;background-image:linear-gradient(#eaf1f2 12px,transparent 12px),linear-gradient(90deg,#eaf1f2 12px,transparent 12px);background-size:110px 70px}
 41 | .map-pin{background:#f3f7f8;border:1px solid var(--line);border-radius:12px;padding:16px 22px;display:flex;flex-direction:column;gap:2px}
 42 | .pub-foot{background:#fff;border-top:1px solid var(--line);margin-top:20px;padding-top:32px}.foot-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:24px}
 43 | .foot-brand{font-size:1.1rem}.wa{font-size:1.3rem;font-weight:700;color:var(--teal);text-decoration:none}
 44 | .foot-bar{display:flex;justify-content:space-between;border-top:1px solid var(--line);margin-top:20px;padding:14px 20px;font-size:.85rem;color:var(--muted)}.foot-bar a{color:var(--muted)}
 45 | .narrow-top{padding-top:32px;padding-bottom:32px}.h1s{font-size:clamp(1.6rem,4vw,2.1rem)}
 46 | .crumb{font-size:.82rem;color:var(--muted);margin-bottom:.3rem}.crumb a{color:var(--muted)}
 47 | .order-grid,.cek-grid{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(0,1fr);gap:20px;align-items:start;margin:18px 0}
 48 | .side-note strong{display:block;margin:.2rem 0 .6rem}
 49 | .pick{display:grid;gap:8px;margin:10px 0 18px}
 50 | .pick-row{display:block;cursor:pointer}.pick-row input{position:absolute;opacity:0}
 51 | .pick-body{display:flex;justify-content:space-between;align-items:center;background:var(--bg);border:1px solid transparent;border-radius:10px;padding:12px 14px}
 52 | .pick-body em{font-style:normal;font-size:.8rem;color:var(--muted)}.pick-body .on{display:none;color:var(--teal);font-weight:600}
 53 | .pick-row input:checked+.pick-body{background:var(--mint);border-color:var(--teal);font-weight:600}
 54 | .pick-row input:checked+.pick-body .off{display:none}.pick-row input:checked+.pick-body .on{display:inline}
 55 | .pick-row input:focus-visible+.pick-body{outline:3px solid var(--teal);outline-offset:2px}
 56 | .hp{position:absolute;left:-9999px;height:0;width:0;opacity:0}
 57 | .back{font-size:.9rem;text-decoration:none}
 58 | .done{text-align:center;max-width:560px;margin:0 auto;padding:36px 28px}.nota{font-size:clamp(1.5rem,6vw,2.2rem);font-weight:800;letter-spacing:.04em;color:var(--teal-d);background:var(--mint);border-radius:12px;padding:16px;margin:16px 0;user-select:all}
 59 | .timeline{list-style:none;display:grid;grid-template-columns:repeat(4,1fr);gap:6px;padding:0;margin:14px 0;font-size:.78rem;text-align:center}
 60 | .timeline li{border-top:4px solid var(--line);padding-top:6px;color:var(--muted)}.timeline li.done{border-color:var(--teal);color:var(--ink)}.timeline li.now{border-color:var(--teal-d);color:var(--teal-d);font-weight:700}
 61 | .kv{display:grid;grid-template-columns:auto 1fr;gap:6px 16px;margin:0 0 .8rem}.kv dt{color:var(--muted)}.kv dd{margin:0}
 62 | 
 63 | /* forms, cards, alerts */
 64 | .card{background:#fff;border:1px solid var(--line);border-radius:var(--r);padding:22px;margin-bottom:16px}
 65 | .form h2{margin-top:1.2rem}.form>h2:first-child{margin-top:0}
 66 | .grid2{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px}.wide{grid-column:1/-1}
 67 | .field{display:flex;flex-direction:column;gap:5px;margin-bottom:12px}.grid2 .field{margin-bottom:0}.field>span{font-weight:600;font-size:.85rem}
 68 | input:not([type=checkbox]),select,textarea{width:100%;font:inherit;padding:10px 12px;border:1px solid #cfdcdf;border-radius:10px;background:#fff;color:var(--ink)}
 69 | textarea{resize:vertical}input::placeholder,textarea::placeholder{color:#9aa9ad}
 70 | .check{display:flex;gap:8px;align-items:center;font-weight:500}.check input{width:auto}
 71 | .row-end{display:flex;justify-content:flex-end;gap:10px;margin-top:10px}.row-between{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
 72 | .alert{border-radius:10px;padding:11px 14px;margin:0 0 14px;font-size:.92rem}.alert-ok{background:#e4f5ec;color:#0b5c37}.alert-err{background:#fdeceb;color:#8f1f18}.alert-warn{background:#fff3dc;color:#7a4a00}
 73 | .badge{display:inline-block;border-radius:999px;padding:3px 12px;font-size:.75rem;font-weight:600;background:var(--mint);color:var(--ok);white-space:nowrap}
 74 | .b-diterima{background:#fff3dc;color:#7a4a00}.b-diproses{background:#e1f0fb;color:#0b4f84}.b-selesai{background:var(--mint);color:var(--ok)}.b-diambil{background:#eceff0;color:#4a5a60}.b-off{background:#eceff0;color:#4a5a60}
 75 | 
 76 | /* tabel */
 77 | .tbl-wrap{overflow-x:auto;padding:6px 10px}.tbl{width:100%;border-collapse:collapse;font-size:.9rem}
 78 | .tbl th{text-align:left;color:var(--muted);font-size:.74rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;padding:10px 10px;white-space:nowrap}
 79 | .tbl td{padding:12px 10px;border-top:1px solid var(--line);vertical-align:middle}.empty{text-align:center;color:var(--muted);padding:28px!important}
 80 | .actions{display:flex;gap:6px;align-items:center;flex-wrap:wrap}.actions form{margin:0}
 81 | .pager{display:flex;gap:6px;flex-wrap:wrap;margin:8px 0}.pager a{padding:6px 11px;border:1px solid var(--line);border-radius:8px;background:#fff;text-decoration:none;color:var(--ink)}.pager a.on{background:var(--btn);color:#fff;border-color:var(--btn)}
 82 | .toolbar{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px}
 83 | .search{display:flex;gap:8px;flex-wrap:wrap;align-items:center}.search input[type=search],.search input[type=date]{width:auto;min-width:240px}.search select{width:auto}.search label{display:flex;gap:6px;align-items:center;font-size:.85rem}
 84 | 
 85 | /* admin */
 86 | .adm{display:grid;grid-template-columns:230px minmax(0,1fr);min-height:100vh}
 87 | .side{background:#fff;border-right:1px solid var(--line);padding:20px 14px;position:sticky;top:0;height:100vh;overflow-y:auto;display:flex;flex-direction:column}
 88 | .side-logo{text-decoration:none;margin:0 6px 18px}.side nav{display:flex;flex-direction:column;gap:2px}
 89 | .side nav a{color:var(--ink);text-decoration:none;padding:9px 12px;border-radius:9px;font-size:.92rem}.side nav a:hover{background:var(--bg)}.side nav a.on{background:var(--mint);color:var(--teal-d);font-weight:600}
 90 | .side-foot{margin-top:auto;padding:14px 8px 0;font-size:.8rem}
 91 | .main{min-width:0}.top{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;padding:22px 28px 6px;flex-wrap:wrap}.top h1{font-size:1.6rem;margin:0}
 92 | .crumb{margin:0}.who{display:flex;gap:12px;align-items:center;font-size:.88rem}.who em{color:var(--muted);font-style:normal;margin-left:6px}.who form{margin:0}
 93 | .content{padding:14px 28px 40px}
 94 | .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin-bottom:16px}
 95 | .stat{margin:0}.stat span{color:var(--muted);font-size:.85rem}.stat b{display:block;font-size:1.9rem;line-height:1.2;margin:2px 0}.stat em{font-style:normal;color:var(--ok);font-size:.82rem}
 96 | .dash-grid{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:16px;align-items:start}.two{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px}
 97 | .stok{margin:0 0 .6rem}
 98 | .kv2{display:grid;grid-template-columns:1fr 1fr;gap:14px 24px;margin:0 0 1rem}.kv2 dt{font-size:.8rem;font-weight:700}.kv2 dd{margin:2px 0 0;background:var(--bg);border:1px solid var(--line);border-radius:10px;padding:10px 12px}
 99 | .sum{display:grid;grid-template-columns:1fr auto;gap:4px 24px;max-width:340px;margin:1rem 0 1rem auto}.sum dd{margin:0;text-align:right}.sum dt{color:var(--muted)}
100 | .status-form{display:flex;gap:10px;align-items:center;flex-wrap:wrap;background:var(--bg);border-radius:10px;padding:12px 14px}.status-form select{width:auto}
101 | .item-row{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr) auto;gap:8px;margin-bottom:8px}
102 | dialog{border:0;border-radius:var(--r);padding:26px;max-width:440px;width:92%;box-shadow:0 20px 60px rgba(0,0,0,.25)}dialog::backdrop{background:rgba(22,41,47,.45)}
103 | .login{display:grid;place-items:center;min-height:100vh;padding:20px}.login-box{width:100%;max-width:400px;padding:30px}.login-box h1{font-size:1.5rem;margin:1.2rem 0 .2rem}
104 | 
105 | @media(max-width:860px){
106 |   .hero,.loc,.order-grid,.cek-grid,.dash-grid{grid-template-columns:1fr}.hero{padding-top:28px}
107 |   .pub-nav{display:none}.grid2,.kv2{grid-template-columns:1fr}
108 |   .adm{grid-template-columns:1fr}.side{position:static;height:auto;border-right:0;border-bottom:1px solid var(--line)}
109 |   .side nav{flex-direction:row;overflow-x:auto;gap:4px;padding-bottom:6px}.side nav a{white-space:nowrap}.side-foot{display:none}
110 |   .top,.content{padding-left:16px;padding-right:16px}.item-row{grid-template-columns:1fr}
111 | }
112 | @media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}}
113 | 
114 | /* =========================================================
115 |    ATING LAUNDRY - VISUAL UPGRADE
116 |    Gambar cukup diletakkan di assets/images dengan nama yang ditentukan.
117 |    ========================================================= */
118 | :root{--teal:#087f8c;--teal-d:#075e68;--mint:#e8f6f4;--bg:#f6f9f9;--ink:#172b32;--muted:#71838a;--line:#e0e9ea;--btn:#087f8c}
119 | .btn{background:var(--teal);border-color:var(--teal);box-shadow:0 7px 18px rgba(8,127,140,.13);transition:transform .2s ease,box-shadow .2s ease,background .2s ease}
120 | .btn:hover{background:var(--teal-d);border-color:var(--teal-d);transform:translateY(-2px);box-shadow:0 10px 22px rgba(8,127,140,.18)}
121 | .btn-line{background:#fff;color:var(--ink);border-color:var(--line);box-shadow:none}.btn-line:hover{background:var(--mint);color:var(--teal-d);border-color:#c5e5e1}
122 | .logo{gap:10px;text-decoration:none}.logo-image{width:39px;height:39px;object-fit:contain;border-radius:11px}.logo-mark{width:39px;height:39px;display:inline-grid;place-items:center;color:#fff;font-size:21px;background:linear-gradient(145deg,#0a9aa5,#075e68);box-shadow:0 5px 12px rgba(8,127,140,.2)}
123 | .logo-text{font-size:1.08rem;letter-spacing:-.035em}.logo-text small{margin-top:4px}
124 | .pub-head{box-shadow:0 3px 18px rgba(23,43,50,.035)}.bar{height:76px}
125 | .hero-modern{grid-template-columns:1fr 1fr;gap:54px;padding-top:68px;padding-bottom:58px;min-height:520px}
126 | .hero-copy{position:relative;z-index:1}.eyebrow{display:flex;align-items:center;gap:9px;letter-spacing:.08em;font-size:.72rem;font-weight:800}
127 | .eyebrow-dot{width:8px;height:8px;border-radius:50%;background:#23a68e;box-shadow:0 0 0 5px #e1f4ef}
128 | .hero-modern h1{font-size:clamp(2.6rem,5vw,4.35rem);letter-spacing:-.065em;line-height:1.08;margin:18px 0}
129 | .hero-modern h1 span{color:var(--teal)}.hero-modern .lead{font-size:1.03rem;line-height:1.8;max-width:48ch}
130 | .hero-modern .btn-row{margin:25px 0 20px;gap:12px}.hero-modern .btn{padding:14px 20px;border-radius:12px;font-size:.92rem}
131 | .hero-benefits{display:flex;gap:17px;flex-wrap:wrap;color:var(--muted);font-size:.78rem}.hero-benefits span{display:flex;align-items:center;gap:6px}
132 | .mini-check{font-style:normal;width:17px;height:17px;display:inline-grid;place-items:center;border-radius:50%;background:#e1f4ed;color:#14805b;font-size:11px;font-weight:800}
133 | .hero-visual{position:relative;min-height:410px;border-radius:32px;background:linear-gradient(145deg,#e6f5f2,#cfe9e4);padding:12px;box-shadow:0 22px 55px rgba(24,86,88,.12)}
134 | .hero-photo{position:absolute;inset:12px;width:calc(100% - 24px);height:calc(100% - 24px);object-fit:cover;border-radius:24px;z-index:1}
135 | .hero-image-fallback{position:absolute;inset:12px;display:none;place-content:center;text-align:center;gap:9px;border:2px dashed #a9d6d0;border-radius:24px;color:var(--teal-d);background:linear-gradient(135deg,#edf9f6,#d9efea)}
136 | .fallback-icon{font-size:52px}.hero-image-fallback small{color:var(--muted)}
137 | .hero-floating-card{position:absolute;z-index:2;left:-24px;bottom:36px;display:flex;align-items:center;gap:11px;background:#fff;border:1px solid rgba(255,255,255,.7);border-radius:16px;padding:13px 17px;box-shadow:0 12px 32px rgba(23,43,50,.13)}
138 | .floating-icon{width:38px;height:38px;display:grid;place-items:center;background:var(--mint);color:var(--teal);border-radius:12px;font-size:20px}
139 | .hero-floating-card b,.hero-floating-card small{display:block}.hero-floating-card b{font-size:.82rem}.hero-floating-card small{font-size:.7rem;color:var(--muted);margin-top:2px}
140 | .hero-deco{position:absolute;border:1px solid rgba(8,127,140,.15);border-radius:50%;z-index:0}.hero-deco-one{width:80px;height:80px;right:-24px;top:-24px}.hero-deco-two{width:36px;height:36px;left:-18px;top:55px;background:#d8f0eb}
141 | .strip-modern{background:#fff;border:1px solid var(--line);box-shadow:0 8px 28px rgba(23,43,50,.04);padding:19px 24px;margin:0 0 20px;align-items:center}
142 | .strip-intro{display:flex;flex-direction:column;gap:3px}.strip-intro small,.section-kicker{font-size:.67rem;letter-spacing:.12em;font-weight:800;color:var(--teal);margin:0 0 5px}.strip-intro b{font-size:.9rem}
143 | .trust-item{display:flex;align-items:center;gap:10px}.trust-icon{width:39px;height:39px;border-radius:12px;background:var(--mint);color:var(--teal);display:grid;place-items:center;font-size:1.25rem;font-weight:700}
144 | .trust-item b,.trust-item small{display:block}.trust-item b{font-size:.79rem}.trust-item small{font-size:.68rem;color:var(--muted);margin-top:2px}
145 | .sect-modern{padding-top:68px;padding-bottom:18px}.section-heading{display:flex;justify-content:space-between;align-items:end;gap:20px}.section-heading h2,.loc-modern h2{font-size:clamp(1.65rem,3vw,2.15rem);letter-spacing:-.045em;margin:0 0 8px}.section-heading .muted{margin:0}.text-link{text-decoration:none;font-size:.84rem;font-weight:700;white-space:nowrap}.text-link span{font-size:1.1rem;margin-left:5px}
146 | .cards-modern{grid-template-columns:repeat(auto-fit,minmax(225px,1fr));gap:18px;margin-top:25px}
147 | .svc-modern{padding:0;overflow:hidden;border-radius:18px;transition:transform .22s ease,box-shadow .22s ease,border-color .22s ease}.svc-modern:hover{transform:translateY(-5px);box-shadow:0 16px 32px rgba(23,43,50,.09);border-color:#c9e2df}
148 | .svc-photo-wrap{height:165px;position:relative;background:linear-gradient(135deg,#e5f4f1,#cce9e4);overflow:hidden}.svc-photo{width:100%;height:100%;object-fit:cover;display:block;transition:transform .35s ease}.svc-modern:hover .svc-photo{transform:scale(1.04)}
149 | .svc-photo-fallback{display:none;position:absolute;inset:0;place-content:center;text-align:center;color:var(--teal);gap:5px}.svc-photo-fallback span{font-size:35px}.svc-photo-fallback small{font-size:.75rem}
150 | .svc-content{padding:18px 19px 20px}.svc-label{font-size:.62rem!important;letter-spacing:.1em;font-weight:800!important}.svc-modern h3{font-size:1.04rem;margin:7px 0 9px}.svc-modern strong{font-size:1rem;margin-bottom:7px}.svc-modern strong span{font-size:.76rem;color:var(--muted);font-weight:500}.svc-modern p{font-size:.8rem;margin:0;line-height:1.6}
151 | .steps-modern{gap:18px;margin-top:24px}.steps-modern>div{position:relative;background:#fff;border:1px solid var(--line);border-radius:17px;padding:23px;box-shadow:0 7px 22px rgba(23,43,50,.035)}.step-icon{display:grid;place-items:center;width:44px;height:44px;border-radius:14px;background:var(--mint);color:var(--teal);font-size:1rem;font-weight:800;margin-bottom:18px}.steps-modern h3{font-size:.98rem}.steps-modern p{font-size:.82rem;margin:0}
152 | .cta-modern{background:linear-gradient(115deg,#075e68,#098895);border-radius:22px;padding:34px 38px;margin-top:48px;box-shadow:0 15px 32px rgba(7,94,104,.16)}.cta-modern h2{font-size:1.7rem;letter-spacing:-.035em}.cta-modern p{font-size:.88rem}.cta-modern .btn{box-shadow:none;padding:13px 19px}
153 | .loc-modern{padding-top:70px;padding-bottom:70px}.loc-modern h2{margin-bottom:10px}.outlet-info{display:flex;gap:12px;align-items:flex-start;margin:20px 0}.outlet-info h4{margin:0 0 4px}.outlet-info p{font-size:.86rem;color:var(--muted);margin:0}.outlet-icon{flex:0 0 38px;width:38px;height:38px;border-radius:12px;background:var(--mint);color:var(--teal);display:grid;place-items:center;font-size:1.15rem}
154 | .map-modern{min-height:310px;border:0;border-radius:22px;background-color:#e8f3f1;background-image:linear-gradient(35deg,transparent 48%,rgba(255,255,255,.7) 49%,rgba(255,255,255,.7) 52%,transparent 53%),linear-gradient(125deg,transparent 48%,rgba(255,255,255,.7) 49%,rgba(255,255,255,.7) 52%,transparent 53%);background-size:120px 100px;overflow:hidden}.map-modern .map-pin{align-items:center;text-align:center;box-shadow:0 10px 25px rgba(23,43,50,.08);padding:20px 28px}.map-pin-icon{font-size:1.8rem;color:var(--teal)}
155 | .pub-foot{padding-top:40px}.foot-brand{display:inline-flex;align-items:center;gap:9px}.foot-brand:before{content:'✦';width:30px;height:30px;display:inline-grid;place-items:center;border-radius:9px;background:var(--teal);color:#fff}
156 | @media(max-width:860px){.hero-modern{gap:28px;padding-top:40px}.hero-visual{min-height:340px}.hero-floating-card{left:12px;bottom:20px}.strip-modern{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}.strip-intro{grid-column:1/-1}.section-heading{align-items:flex-start;flex-direction:column}.sect-modern{padding-top:48px}.loc-modern{padding-top:50px}}
157 | @media(max-width:560px){.hero-modern h1{font-size:2.55rem}.hero-visual{min-height:285px;border-radius:23px}.hero-photo{border-radius:16px}.hero-modern .btn-row{align-items:stretch}.hero-modern .btn-row .btn{flex:1;text-align:center;padding:12px 10px;font-size:.8rem}.hero-benefits{gap:10px;font-size:.7rem}.strip-modern{padding:17px;gap:15px}.trust-item{gap:8px}.trust-icon{width:34px;height:34px}.trust-item b{font-size:.72rem}.trust-item small{font-size:.62rem}.cards-modern{grid-template-columns:1fr 1fr;gap:10px}.svc-photo-wrap{height:120px}.svc-content{padding:13px}.svc-modern h3{font-size:.9rem}.svc-modern strong{font-size:.86rem}.svc-modern p{font-size:.72rem}.cta-modern{padding:25px 22px}.loc-modern{gap:20px}}
```

## `cek.php`

```php
 1 | <?php
 2 | require_once __DIR__ . '/includes/bootstrap.php';
 3 | $hasil = null; $err = ''; $nota = ''; $hp = '';
 4 | 
 5 | if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 6 |     csrf_check();
 7 |     $nota = strtoupper(trim((string)($_POST['nota'] ?? '')));
 8 |     $hp = trim((string)($_POST['no_hp'] ?? ''));
 9 |     // pembatasan percobaan: maks 8 kali per 10 menit per sesi
10 |     $_SESSION['cek'] = array_values(array_filter($_SESSION['cek'] ?? [], fn($t) => $t > time() - 600));
11 |     if (count($_SESSION['cek']) >= 8) {
12 |         $err = 'Terlalu banyak percobaan. Coba lagi dalam beberapa menit.';
13 |     } else {
14 |         $_SESSION['cek'][] = time();
15 |         $n = normalize_hp($hp);
16 |         if ($nota === '' || $n === null) {
17 |             $err = 'Isi nomor nota dan nomor HP dengan benar.';
18 |         } else {
19 |             $hasil = Database::one(
20 |                 'SELECT p.id_pesanan, p.no_nota, p.tanggal_masuk, p.estimasi_selesai, p.status_pesanan
21 |                  FROM pesanan p JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
22 |                  WHERE p.no_nota = ? AND pl.no_hp = ?', [$nota, $n]);
23 |             if (!$hasil) $err = 'Pesanan tidak ditemukan. Periksa kembali nomor nota dan nomor HP.';
24 |         }
25 |     }
26 | }
27 | public_header('Cek pesanan', 'cek');
28 | $tahap = ['diterima', 'diproses', 'selesai', 'diambil'];
29 | ?>
30 | <section class="wrap narrow-top">
31 |   <h1 class="h1s">Cek status laundry</h1><p class="muted">Masukkan nomor nota dan nomor HP yang terdaftar.</p>
32 |   <div class="cek-grid">
33 |     <form method="post" class="card form"><?= csrf_field() ?>
34 |       <?php if ($err): ?><div class="alert alert-err" role="alert"><?= e($err) ?></div><?php endif; ?>
35 |       <label class="field"><span>Nomor nota</span><input name="nota" value="<?= e($nota) ?>" placeholder="Contoh: AT-261121-K7M2" required></label>
36 |       <label class="field"><span>Nomor HP</span><input name="no_hp" type="tel" value="<?= e($hp) ?>" placeholder="Contoh: 081234567890" required></label>
37 |       <button class="btn">Cek Pesanan</button>
38 |     </form>
39 |     <?php if ($hasil):
40 |         $items = Database::all('SELECT l.nama_layanan FROM detail_pesanan d JOIN layanan l ON l.id_layanan = d.id_layanan WHERE d.id_pesanan = ?', [$hasil['id_pesanan']]);
41 |         $idx = array_search($hasil['status_pesanan'], $tahap, true); ?>
42 |       <div class="card result">
43 |         <h2><?= e($hasil['no_nota']) ?> <?= badge($hasil['status_pesanan']) ?></h2>
44 |         <ol class="timeline">
45 |           <?php foreach ($tahap as $i => $s): ?>
46 |             <li class="<?= $i < $idx ? 'done' : ($i === $idx ? 'now' : '') ?>"><?= e(STATUS_LABEL[$s]) ?></li>
47 |           <?php endforeach; ?>
48 |         </ol>
49 |         <dl class="kv"><dt>Layanan</dt><dd><?= e(implode(', ', array_column($items, 'nama_layanan'))) ?></dd>
50 |           <dt>Tanggal masuk</dt><dd><?= e(tgl($hasil['tanggal_masuk'], true)) ?></dd>
51 |           <dt>Estimasi selesai</dt><dd><?= e(tgl($hasil['estimasi_selesai'], true)) ?></dd></dl>
52 |         <p class="muted small">Untuk rincian biaya dan pembayaran, hubungi admin.</p>
53 |       </div>
54 |     <?php endif; ?>
55 |   </div>
56 | </section>
57 | <?php public_footer();
```

## `config/.htaccess`

```text
1 | Require all denied
```

## `config/config.php`

```php
 1 | <?php
 2 | // ====== Pengaturan koneksi database ======
 3 | const DB_HOST = 'localhost';
 4 | const DB_NAME = 'db_laundry';
 5 | const DB_USER = 'root';
 6 | const DB_PASS = '';          // XAMPP default kosong
 7 | 
 8 | // ====== Informasi usaha (tampil di halaman public) ======
 9 | const APP_NAME     = 'Ating Laundry';
10 | const OUTLET_ALAMAT = 'Jl. Letjen Suprapto 22-41, Baru Ulu, Kec. Balikpapan Barat, Kota Balikpapan';
11 | const OUTLET_JAM    = 'Setiap hari, 07.30 - 20.00 WITA';
12 | const WA_ADMIN      = '08xx-xxxx-xxxx';   // ganti dengan nomor WhatsApp admin
13 | const WA_LINK       = '';                 // contoh: https://wa.me/628123456789
14 | const MAPS_LINK     = '';                 // tautan Google Maps outlet
15 | 
16 | date_default_timezone_set('Asia/Makassar');
```

## `database/db_laundry.sql`

```sql
  1 | -- =====================================================
  2 | -- Ating Laundry - db_laundry (MySQL 8+ / MariaDB 10.4+)
  3 | -- Impor lewat phpMyAdmin (tab Import) atau: mysql -u root < db_laundry.sql
  4 | -- =====================================================
  5 | DROP DATABASE IF EXISTS db_laundry;
  6 | CREATE DATABASE db_laundry CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  7 | USE db_laundry;
  8 | 
  9 | CREATE TABLE pelanggan (
 10 |   id_pelanggan VARCHAR(10) PRIMARY KEY,
 11 |   nama_pelanggan VARCHAR(100) NOT NULL,
 12 |   no_hp VARCHAR(20) NOT NULL,
 13 |   alamat TEXT,
 14 |   catatan TEXT,
 15 |   tanggal_daftar DATE NOT NULL,
 16 |   INDEX idx_pelanggan_hp (no_hp)
 17 | );
 18 | 
 19 | CREATE TABLE petugas (
 20 |   id_petugas VARCHAR(10) PRIMARY KEY,
 21 |   nama_petugas VARCHAR(100) NOT NULL,
 22 |   no_hp VARCHAR(20)
 23 | );
 24 | 
 25 | CREATE TABLE pengguna (
 26 |   id_pengguna INT AUTO_INCREMENT PRIMARY KEY,
 27 |   id_petugas VARCHAR(10) NULL UNIQUE,
 28 |   username VARCHAR(50) NOT NULL UNIQUE,
 29 |   password VARCHAR(255) NOT NULL,
 30 |   role ENUM('admin','petugas') NOT NULL,
 31 |   status_aktif BOOLEAN NOT NULL DEFAULT TRUE,
 32 |   FOREIGN KEY (id_petugas) REFERENCES petugas(id_petugas)
 33 | );
 34 | 
 35 | CREATE TABLE layanan (
 36 |   id_layanan VARCHAR(10) PRIMARY KEY,
 37 |   nama_layanan VARCHAR(100) NOT NULL,
 38 |   satuan ENUM('kg','pcs') NOT NULL,
 39 |   harga DECIMAL(12,2) NOT NULL,
 40 |   estimasi_durasi_jam INT NOT NULL,
 41 |   status_aktif BOOLEAN NOT NULL DEFAULT TRUE
 42 | );
 43 | 
 44 | CREATE TABLE mesin (
 45 |   id_mesin VARCHAR(10) PRIMARY KEY,
 46 |   nama_mesin VARCHAR(100) NOT NULL,
 47 |   jenis_mesin ENUM('cuci','pengering') NOT NULL,
 48 |   kapasitas_kg DECIMAL(6,2) NOT NULL,
 49 |   status_mesin ENUM('tersedia','dipakai','rusak') NOT NULL DEFAULT 'tersedia'
 50 | );
 51 | 
 52 | CREATE TABLE bahan (
 53 |   id_bahan VARCHAR(10) PRIMARY KEY,
 54 |   nama_bahan VARCHAR(100) NOT NULL,
 55 |   satuan VARCHAR(20) NOT NULL,
 56 |   stok DECIMAL(10,2) NOT NULL DEFAULT 0,
 57 |   stok_minimum DECIMAL(10,2) NOT NULL DEFAULT 0
 58 | );
 59 | 
 60 | CREATE TABLE pesanan (
 61 |   id_pesanan VARCHAR(10) PRIMARY KEY,
 62 |   no_nota VARCHAR(30) NOT NULL UNIQUE,
 63 |   id_pelanggan VARCHAR(10) NOT NULL,
 64 |   id_petugas VARCHAR(10) NULL,
 65 |   sumber_pesanan ENUM('public','admin') NOT NULL DEFAULT 'admin',
 66 |   tanggal_masuk DATETIME NOT NULL,
 67 |   estimasi_selesai DATETIME,
 68 |   tanggal_diambil DATETIME,
 69 |   status_pesanan ENUM('diterima','diproses','selesai','diambil') NOT NULL DEFAULT 'diterima',
 70 |   total_biaya DECIMAL(12,2) NOT NULL DEFAULT 0,
 71 |   biaya_antar_jemput DECIMAL(12,2) NOT NULL DEFAULT 0,
 72 |   catatan TEXT,
 73 |   FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan),
 74 |   FOREIGN KEY (id_petugas) REFERENCES petugas(id_petugas)
 75 | );
 76 | 
 77 | CREATE TABLE detail_pesanan (
 78 |   id_detail VARCHAR(10) PRIMARY KEY,
 79 |   id_pesanan VARCHAR(10) NOT NULL,
 80 |   id_layanan VARCHAR(10) NOT NULL,
 81 |   jumlah DECIMAL(10,2) NOT NULL,
 82 |   harga_satuan DECIMAL(12,2) NOT NULL,
 83 |   subtotal DECIMAL(12,2) NOT NULL,
 84 |   FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE,
 85 |   FOREIGN KEY (id_layanan) REFERENCES layanan(id_layanan)
 86 | );
 87 | 
 88 | CREATE TABLE proses_cucian (
 89 |   id_proses VARCHAR(10) PRIMARY KEY,
 90 |   id_pesanan VARCHAR(10) NOT NULL,
 91 |   id_mesin VARCHAR(10) NOT NULL,
 92 |   id_petugas VARCHAR(10) NOT NULL,
 93 |   tahap ENUM('cuci','kering') NOT NULL,
 94 |   berat_dimuat_kg DECIMAL(6,2),
 95 |   waktu_mulai DATETIME,
 96 |   waktu_selesai DATETIME,
 97 |   FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan),
 98 |   FOREIGN KEY (id_mesin) REFERENCES mesin(id_mesin),
 99 |   FOREIGN KEY (id_petugas) REFERENCES petugas(id_petugas)
100 | );
101 | 
102 | CREATE TABLE pembayaran (
103 |   id_pembayaran VARCHAR(10) PRIMARY KEY,
104 |   id_pesanan VARCHAR(10) NOT NULL,
105 |   tanggal_bayar DATETIME NOT NULL,
106 |   jumlah_bayar DECIMAL(12,2) NOT NULL,
107 |   metode_bayar ENUM('tunai','transfer','QRIS') NOT NULL,
108 |   jenis_bayar ENUM('DP','cicilan','pelunasan') NOT NULL,
109 |   FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan)
110 | );
111 | 
112 | CREATE TABLE pemakaian_bahan (
113 |   id_pemakaian VARCHAR(10) PRIMARY KEY,
114 |   id_proses VARCHAR(10) NOT NULL,
115 |   id_bahan VARCHAR(10) NOT NULL,
116 |   jumlah_dipakai DECIMAL(10,2) NOT NULL,
117 |   FOREIGN KEY (id_proses) REFERENCES proses_cucian(id_proses),
118 |   FOREIGN KEY (id_bahan) REFERENCES bahan(id_bahan)
119 | );
120 | 
121 | -- ================= DATA AWAL =================
122 | INSERT INTO layanan VALUES
123 | ('L01','Cuci Kering Lipat','kg',6000,48,TRUE),
124 | ('L02','Cuci Setrika','kg',8000,48,TRUE),
125 | ('L03','Setrika Saja','kg',5000,24,TRUE),
126 | ('L04','Express Cuci Setrika','kg',11000,6,TRUE),
127 | ('L05','Bedcover','pcs',25000,72,TRUE),
128 | ('L06','Selimut','pcs',20000,72,TRUE);
129 | 
130 | INSERT INTO bahan VALUES
131 | ('B01','Deterjen cair','liter',12,3),
132 | ('B02','Pewangi/pelembut','liter',8,2),
133 | ('B03','Plastik kemasan','pack',5,1);
134 | 
135 | INSERT INTO pelanggan VALUES
136 | ('C001','Andi Pratama','081234560001','Balikpapan',NULL,'2026-10-01'),
137 | ('C002','Siti Amelia','081234560002','Baru Ulu',NULL,'2026-10-02'),
138 | ('C003','Budi Santoso','081234560003','Balikpapan Barat',NULL,'2026-10-03'),
139 | ('C004','Nanda Putri','081234560004','Baru Ulu',NULL,'2026-10-04'),
140 | ('C005','Dimas Saputra','081234560005','Balikpapan',NULL,'2026-10-05'),
141 | ('C006','Rina Wulandari','081234560006','Baru Ulu, Balikpapan Barat',NULL,CURDATE());
142 | 
143 | INSERT INTO petugas VALUES
144 | ('PT01','Marlina','081200000001'),
145 | ('PT02','Petugas Simulasi 1','081200000002'),
146 | ('PT03','Petugas Simulasi 2','081200000003');
147 | 
148 | INSERT INTO mesin VALUES
149 | ('M001','Mesin Cuci 1','cuci',8,'tersedia'),
150 | ('M002','Mesin Cuci 2','cuci',8,'tersedia'),
151 | ('M003','Mesin Pengering 1','pengering',8,'tersedia'),
152 | ('M004','Mesin Pengering 2','pengering',8,'tersedia');
153 | 
154 | -- Akun awal (GANTI PASSWORD setelah login pertama):
155 | --   admin   / admin123
156 | --   marlina / petugas123  (terhubung ke petugas PT01)
157 | INSERT INTO pengguna (id_petugas, username, password, role, status_aktif) VALUES
158 | (NULL,'admin','$2y$12$Y7rDDvJoW/JbkAqQxIeke.axqkyZj88vW72KFtwMolhPm.0FDIqDi','admin',TRUE),
159 | ('PT01','marlina','$2y$12$hNbaLdsgMJlGQA0LAPEOsOdqZiuqbiCwJB6Fh2uzx5mnT6OwvTpHC','petugas',TRUE);
160 | 
161 | INSERT INTO pesanan (id_pesanan,no_nota,id_pelanggan,id_petugas,sumber_pesanan,tanggal_masuk,estimasi_selesai,tanggal_diambil,status_pesanan,total_biaya,biaya_antar_jemput,catatan) VALUES
162 | ('P001','AT-20261025-001','C001','PT01','admin','2026-10-25 08:00:00','2026-10-27 08:00:00',NULL,'diproses',30000,0,'Data contoh'),
163 | ('P002','AT-20261025-002','C002','PT01','admin','2026-10-25 09:00:00','2026-10-27 09:00:00',NULL,'diproses',40000,0,'Pembayaran DP'),
164 | ('P003','AT-20261026-001','C003','PT02','admin','2026-10-26 10:00:00','2026-10-27 10:00:00',NULL,'selesai',31000,0,'Belum diambil dan belum dibayar'),
165 | ('P004','AT-20261026-002','C004','PT01','admin','2026-10-26 11:00:00','2026-10-26 17:00:00','2026-10-26 18:00:00','diambil',33000,0,'Pesanan sudah diambil'),
166 | ('P005','AT-20261027-001','C005','PT02','admin','2026-10-27 08:30:00','2026-10-27 17:00:00','2026-10-27 18:00:00','diambil',40000,0,'Pembayaran DP dan pelunasan'),
167 | ('P006','AT-DEMO-K7M2','C006',NULL,'public',NOW(),DATE_ADD(NOW(),INTERVAL 48 HOUR),NULL,'diterima',0,0,'Pesanan dari halaman public (berat belum dikonfirmasi)'),
168 | ('P007','AT-DEMO-HARI1','C001','PT01','admin',NOW(),DATE_ADD(NOW(),INTERVAL 48 HOUR),NULL,'diproses',32000,0,'Pisahkan pakaian putih dan berwarna');
169 | 
170 | INSERT INTO detail_pesanan VALUES
171 | ('D001','P001','L01',5,6000,30000),
172 | ('D002','P002','L02',5,8000,40000),
173 | ('D003','P003','L05',1,25000,25000),
174 | ('D004','P003','L01',1,6000,6000),
175 | ('D005','P004','L04',3,11000,33000),
176 | ('D006','P005','L06',2,20000,40000),
177 | ('D007','P006','L02',0,8000,0),
178 | ('D008','P007','L02',4,8000,32000);
179 | 
180 | INSERT INTO pembayaran VALUES
181 | ('BY001','P001','2026-10-25 08:10:00',30000,'tunai','pelunasan'),
182 | ('BY002','P002','2026-10-25 09:10:00',20000,'transfer','DP'),
183 | ('BY003','P004','2026-10-26 18:00:00',33000,'QRIS','pelunasan'),
184 | ('BY004','P005','2026-10-27 08:35:00',10000,'tunai','DP'),
185 | ('BY005','P005','2026-10-27 18:00:00',30000,'tunai','pelunasan'),
186 | ('BY006','P007',NOW(),15000,'tunai','DP');
187 | 
188 | INSERT INTO proses_cucian VALUES
189 | ('PR001','P001','M001','PT02','cuci',5,'2026-10-25 09:00:00','2026-10-25 09:45:00'),
190 | ('PR002','P001','M003','PT03','kering',5,'2026-10-25 10:00:00','2026-10-25 11:00:00'),
191 | ('PR003','P002','M002','PT02','cuci',5,'2026-10-25 10:00:00','2026-10-25 10:45:00'),
192 | ('PR004','P003','M001','PT02','cuci',1,'2026-10-26 11:00:00','2026-10-26 11:45:00'),
193 | ('PR005','P004','M002','PT03','cuci',3,'2026-10-26 12:00:00','2026-10-26 12:45:00'),
194 | ('PR006','P005','M001','PT02','cuci',NULL,'2026-10-27 09:00:00','2026-10-27 09:45:00');
195 | 
196 | INSERT INTO pemakaian_bahan VALUES
197 | ('PB001','PR001','B01',0.25),
198 | ('PB002','PR001','B02',0.10),
199 | ('PB003','PR002','B03',1),
200 | ('PB004','PR003','B01',0.25),
201 | ('PB005','PR004','B01',0.10),
202 | ('PB006','PR005','B01',0.15);
```

## `includes/.htaccess`

```text
1 | Require all denied
```

## `includes/Auth.php`

```php
 1 | <?php
 2 | class Auth
 3 | {
 4 |     public static function login(string $username, string $password): bool
 5 |     {
 6 |         $u = Database::one(
 7 |             'SELECT u.*, p.nama_petugas FROM pengguna u LEFT JOIN petugas p ON p.id_petugas = u.id_petugas
 8 |              WHERE u.username = ? AND u.status_aktif = 1',
 9 |             [$username]
10 |         );
11 |         // verifikasi tetap dijalankan agar waktu respons seragam
12 |         $hash = $u['password'] ?? '$2y$12$invalidinvalidinvalidinvalidinvalidinvalidinvalidinvalidi';
13 |         if (!password_verify($password, $hash) || !$u) return false;
14 | 
15 |         session_regenerate_id(true);
16 |         $_SESSION['user'] = [
17 |             'id' => (int)$u['id_pengguna'],
18 |             'username' => $u['username'],
19 |             'role' => $u['role'],
20 |             'id_petugas' => $u['id_petugas'],
21 |             'nama' => $u['nama_petugas'] ?: ucfirst($u['username']),
22 |         ];
23 |         return true;
24 |     }
25 | 
26 |     public static function logout(): void
27 |     {
28 |         $_SESSION = [];
29 |         session_destroy();
30 |     }
31 | 
32 |     public static function user(): ?array { return $_SESSION['user'] ?? null; }
33 |     public static function check(): bool { return isset($_SESSION['user']); }
34 |     public static function isAdmin(): bool { return (self::user()['role'] ?? '') === 'admin'; }
35 | 
36 |     public static function require(): void
37 |     {
38 |         if (!self::check()) redirect('admin/login.php');
39 |     }
40 | 
41 |     public static function requireAdmin(): void
42 |     {
43 |         self::require();
44 |         if (!self::isAdmin()) {
45 |             flash('err', 'Menu ini hanya dapat diakses oleh admin.');
46 |             redirect('admin/index.php');
47 |         }
48 |     }
49 | }
```

## `includes/Database.php`

```php
 1 | <?php
 2 | class Database
 3 | {
 4 |     private static ?PDO $pdo = null;
 5 | 
 6 |     public static function pdo(): PDO
 7 |     {
 8 |         if (self::$pdo === null) {
 9 |             try {
10 |                 self::$pdo = new PDO(
11 |                     'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
12 |                     DB_USER, DB_PASS,
13 |                     [
14 |                         PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
15 |                         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
16 |                         PDO::ATTR_EMULATE_PREPARES => false,
17 |                         PDO::MYSQL_ATTR_FOUND_ROWS => true,
18 |                     ]
19 |                 );
20 |                 self::$pdo->exec("SET time_zone = '" . date('P') . "'");
21 |             } catch (PDOException $e) {
22 |                 http_response_code(500);
23 |                 exit('Koneksi database gagal. Periksa config/config.php dan pastikan db_laundry sudah diimpor.');
24 |             }
25 |         }
26 |         return self::$pdo;
27 |     }
28 | 
29 |     public static function run(string $sql, array $params = []): PDOStatement
30 |     {
31 |         $st = self::pdo()->prepare($sql);
32 |         $st->execute($params);
33 |         return $st;
34 |     }
35 | 
36 |     public static function all(string $sql, array $params = []): array
37 |     {
38 |         return self::run($sql, $params)->fetchAll();
39 |     }
40 | 
41 |     public static function one(string $sql, array $params = []): ?array
42 |     {
43 |         $r = self::run($sql, $params)->fetch();
44 |         return $r === false ? null : $r;
45 |     }
46 | 
47 |     public static function val(string $sql, array $params = [])
48 |     {
49 |         $r = self::run($sql, $params)->fetchColumn();
50 |         return $r === false ? null : $r;
51 |     }
52 | }
```

## `includes/Pesanan.php`

```php
  1 | <?php
  2 | class Pelanggan
  3 | {
  4 |     public static function findOrCreate(string $nama, string $hp, ?string $alamat): string
  5 |     {
  6 |         $row = Database::one(
  7 |             'SELECT id_pelanggan, alamat FROM pelanggan WHERE LOWER(nama_pelanggan) = LOWER(?) AND no_hp = ? LIMIT 1',
  8 |             [$nama, $hp]
  9 |         );
 10 |         if ($row) {
 11 |             if ($alamat && !$row['alamat']) {
 12 |                 Database::run('UPDATE pelanggan SET alamat = ? WHERE id_pelanggan = ?', [$alamat, $row['id_pelanggan']]);
 13 |             }
 14 |             return $row['id_pelanggan'];
 15 |         }
 16 |         $id = next_id('pelanggan', 'id_pelanggan', 'C', 3);
 17 |         Database::run(
 18 |             'INSERT INTO pelanggan (id_pelanggan, nama_pelanggan, no_hp, alamat, tanggal_daftar) VALUES (?,?,?,?,?)',
 19 |             [$id, $nama, $hp, $alamat ?: null, date('Y-m-d')]
 20 |         );
 21 |         return $id;
 22 |     }
 23 | }
 24 | 
 25 | class Pesanan
 26 | {
 27 |     /**
 28 |      * $in: id_pelanggan | (nama,no_hp,alamat), sumber, id_petugas, catatan,
 29 |      *      biaya_antar_jemput, items => [['id_layanan'=>..,'jumlah'=>..], ...]
 30 |      * Mengembalikan ['id'=>..., 'nota'=>...]. Melempar RuntimeException bila data tidak valid.
 31 |      */
 32 |     public static function create(array $in): array
 33 |     {
 34 |         $sumber = $in['sumber'] ?? 'admin';
 35 |         if ($sumber === 'admin' && empty($in['id_petugas'])) {
 36 |             throw new RuntimeException('Pesanan dari dashboard wajib memiliki petugas penerima.');
 37 |         }
 38 |         if (empty($in['items'])) throw new RuntimeException('Pilih minimal satu layanan.');
 39 | 
 40 |         $pdo = Database::pdo();
 41 |         $pdo->beginTransaction();
 42 |         try {
 43 |             $idPel = $in['id_pelanggan'] ?? Pelanggan::findOrCreate($in['nama'], $in['no_hp'], $in['alamat'] ?? null);
 44 |             $id = next_id('pesanan', 'id_pesanan', 'P', 3);
 45 |             $nota = new_nota();
 46 |             Database::run(
 47 |                 'INSERT INTO pesanan (id_pesanan,no_nota,id_pelanggan,id_petugas,sumber_pesanan,tanggal_masuk,status_pesanan,biaya_antar_jemput,catatan)
 48 |                  VALUES (?,?,?,?,?,NOW(),?,?,?)',
 49 |                 [$id, $nota, $idPel, $in['id_petugas'] ?: null, $sumber, 'diterima',
 50 |                  (float)($in['biaya_antar_jemput'] ?? 0), ($in['catatan'] ?? '') ?: null]
 51 |             );
 52 |             [$total, $jam] = self::saveItems($id, $in['items']);
 53 |             Database::run(
 54 |                 'UPDATE pesanan SET total_biaya = ?, estimasi_selesai = DATE_ADD(tanggal_masuk, INTERVAL ? HOUR) WHERE id_pesanan = ?',
 55 |                 [$total, $jam, $id]
 56 |             );
 57 |             $pdo->commit();
 58 |             return ['id' => $id, 'nota' => $nota];
 59 |         } catch (Throwable $e) {
 60 |             if ($pdo->inTransaction()) $pdo->rollBack();
 61 |             throw $e;
 62 |         }
 63 |     }
 64 | 
 65 |     public static function update(string $id, array $in): void
 66 |     {
 67 |         $old = Database::one('SELECT * FROM pesanan WHERE id_pesanan = ?', [$id]);
 68 |         if (!$old) throw new RuntimeException('Pesanan tidak ditemukan.');
 69 |         if ($old['sumber_pesanan'] === 'admin' && empty($in['id_petugas'])) {
 70 |             throw new RuntimeException('Pesanan dari dashboard wajib memiliki petugas penerima.');
 71 |         }
 72 |         if (empty($in['items'])) throw new RuntimeException('Pilih minimal satu layanan.');
 73 | 
 74 |         $pdo = Database::pdo();
 75 |         $pdo->beginTransaction();
 76 |         try {
 77 |             $idPel = $in['id_pelanggan'] ?? Pelanggan::findOrCreate($in['nama'], $in['no_hp'], $in['alamat'] ?? null);
 78 |             // harga lama dipertahankan untuk layanan yang sama (snapshot harga)
 79 |             $oldPrice = [];
 80 |             foreach (Database::all('SELECT id_layanan, harga_satuan FROM detail_pesanan WHERE id_pesanan = ?', [$id]) as $r) {
 81 |                 $oldPrice[$r['id_layanan']] = (float)$r['harga_satuan'];
 82 |             }
 83 |             Database::run('DELETE FROM detail_pesanan WHERE id_pesanan = ?', [$id]);
 84 |             [$total, $jam] = self::saveItems($id, $in['items'], $oldPrice);
 85 | 
 86 |             $status = $in['status'] ?? $old['status_pesanan'];
 87 |             $diambil = $old['tanggal_diambil'];
 88 |             if ($status === 'diambil' && !$diambil) $diambil = date('Y-m-d H:i:s');
 89 |             if ($status !== 'diambil') $diambil = null;
 90 | 
 91 |             Database::run(
 92 |                 'UPDATE pesanan SET id_pelanggan=?, id_petugas=?, status_pesanan=?, tanggal_diambil=?, total_biaya=?,
 93 |                         biaya_antar_jemput=?, catatan=?, estimasi_selesai=DATE_ADD(tanggal_masuk, INTERVAL ? HOUR)
 94 |                  WHERE id_pesanan=?',
 95 |                 [$idPel, $in['id_petugas'] ?: null, $status, $diambil, $total,
 96 |                  (float)($in['biaya_antar_jemput'] ?? 0), ($in['catatan'] ?? '') ?: null, $jam, $id]
 97 |             );
 98 |             $pdo->commit();
 99 |         } catch (Throwable $e) {
100 |             if ($pdo->inTransaction()) $pdo->rollBack();
101 |             throw $e;
102 |         }
103 |     }
104 | 
105 |     public static function setStatus(string $id, string $status): void
106 |     {
107 |         if (!isset(STATUS_LABEL[$status])) throw new RuntimeException('Status tidak valid.');
108 |         Database::run(
109 |             'UPDATE pesanan SET status_pesanan = ?, tanggal_diambil = ? WHERE id_pesanan = ?',
110 |             [$status, $status === 'diambil' ? date('Y-m-d H:i:s') : null, $id]
111 |         );
112 |     }
113 | 
114 |     /** Mengembalikan pesan error, atau null bila berhasil dihapus. */
115 |     public static function delete(string $id): ?string
116 |     {
117 |         $n = (int)Database::val(
118 |             'SELECT (SELECT COUNT(*) FROM pembayaran WHERE id_pesanan = ?) + (SELECT COUNT(*) FROM proses_cucian WHERE id_pesanan = ?)',
119 |             [$id, $id]
120 |         );
121 |         if ($n > 0) return 'Pesanan tidak dapat dihapus karena sudah memiliki pembayaran atau proses cucian. Ubah statusnya saja.';
122 |         Database::run('DELETE FROM pesanan WHERE id_pesanan = ?', [$id]);   // detail ikut terhapus (CASCADE)
123 |         return null;
124 |     }
125 | 
126 |     public static function find(string $id): ?array
127 |     {
128 |         return Database::one(
129 |             'SELECT p.*, pl.nama_pelanggan, pl.no_hp, pl.alamat, pt.nama_petugas,
130 |                     (SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran WHERE id_pesanan = p.id_pesanan) AS dibayar
131 |              FROM pesanan p JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
132 |              LEFT JOIN petugas pt ON pt.id_petugas = p.id_petugas WHERE p.id_pesanan = ?',
133 |             [$id]
134 |         );
135 |     }
136 | 
137 |     public static function items(string $id): array
138 |     {
139 |         return Database::all(
140 |             'SELECT d.*, l.nama_layanan, l.satuan FROM detail_pesanan d JOIN layanan l ON l.id_layanan = d.id_layanan
141 |              WHERE d.id_pesanan = ? ORDER BY d.id_detail',
142 |             [$id]
143 |         );
144 |     }
145 | 
146 |     private static function saveItems(string $id, array $items, array $oldPrice = []): array
147 |     {
148 |         $total = 0.0; $jam = 0; $seen = [];
149 |         foreach ($items as $it) {
150 |             $lid = (string)($it['id_layanan'] ?? '');
151 |             if ($lid === '' || isset($seen[$lid])) continue;
152 |             $seen[$lid] = true;
153 |             $l = Database::one('SELECT * FROM layanan WHERE id_layanan = ?', [$lid]);
154 |             if (!$l) throw new RuntimeException('Layanan tidak valid.');
155 |             if (!$l['status_aktif'] && !isset($oldPrice[$lid])) throw new RuntimeException('Layanan "' . $l['nama_layanan'] . '" sedang tidak aktif.');
156 |             $qty = max(0.0, (float)str_replace(',', '.', (string)($it['jumlah'] ?? 0)));
157 |             $harga = $oldPrice[$lid] ?? (float)$l['harga'];
158 |             $sub = round($qty * $harga, 2);
159 |             Database::run(
160 |                 'INSERT INTO detail_pesanan (id_detail,id_pesanan,id_layanan,jumlah,harga_satuan,subtotal) VALUES (?,?,?,?,?,?)',
161 |                 [next_id('detail_pesanan', 'id_detail', 'D', 3), $id, $lid, $qty, $harga, $sub]
162 |             );
163 |             $total += $sub;
164 |             $jam = max($jam, (int)$l['estimasi_durasi_jam']);
165 |         }
166 |         if (!$seen) throw new RuntimeException('Pilih minimal satu layanan.');
167 |         return [$total, $jam];
168 |     }
169 | }
```

## `includes/bootstrap.php`

```php
 1 | <?php
 2 | declare(strict_types=1);
 3 | if (session_status() === PHP_SESSION_NONE) {
 4 |     session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
 5 |     session_start();
 6 | }
 7 | require_once __DIR__ . '/../config/config.php';
 8 | 
 9 | $__b = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
10 | if (str_ends_with($__b, '/admin')) $__b = substr($__b, 0, -6);
11 | define('BASE_URL', $__b);
12 | 
13 | require_once __DIR__ . '/Database.php';
14 | require_once __DIR__ . '/helpers.php';
15 | require_once __DIR__ . '/Auth.php';
16 | require_once __DIR__ . '/Pesanan.php';
17 | require_once __DIR__ . '/layout.php';
```

## `includes/crud.php`

```php
  1 | <?php
  2 | /* Mesin CRUD generik: dipakai oleh admin/master.php */
  3 | 
  4 | function crud_input_value(array $f, $v): string
  5 | {
  6 |     if ($v === null) return '';
  7 |     if ($f['type'] === 'datetime') return $v === '' ? '' : date('Y-m-d\TH:i', strtotime((string)$v));
  8 |     return (string)$v;
  9 | }
 10 | 
 11 | function crud_default(array $f)
 12 | {
 13 |     $d = $f['default'] ?? '';
 14 |     if ($d === 'today') return date('Y-m-d');
 15 |     if ($d === 'now') return date('Y-m-d H:i:s');
 16 |     return $d;
 17 | }
 18 | 
 19 | function crud_fk_options(array $f): array
 20 | {
 21 |     [$tbl, $key, $label, $order] = array_pad($f['fk'], 4, null);
 22 |     $rows = Database::all("SELECT `$key` AS k, `$label` AS l FROM `$tbl` ORDER BY " . ($order ?: $label));
 23 |     return array_column($rows, 'l', 'k');
 24 | }
 25 | 
 26 | /** Membaca & memvalidasi $_POST. Mengembalikan [data, errors]. */
 27 | function crud_collect(array $c, ?array $old): array
 28 | {
 29 |     $data = []; $err = [];
 30 |     foreach ($c['fields'] as $name => $f) {
 31 |         $raw = $_POST[$name] ?? '';
 32 |         $raw = is_string($raw) ? trim($raw) : '';
 33 |         $label = $f['label'];
 34 |         $type = $f['type'];
 35 | 
 36 |         if ($type === 'bool') { $data[$name] = isset($_POST[$name]) ? 1 : 0; continue; }
 37 | 
 38 |         if ($type === 'password') {
 39 |             if ($raw === '') { if (!$old) $data[$name] = ''; continue; }   // kosong saat edit = tidak diubah
 40 |             if (strlen($raw) < ($f['min'] ?? 6)) { $err[] = 'Password minimal ' . ($f['min'] ?? 6) . ' karakter.'; continue; }
 41 |             $data[$name] = $raw; continue;
 42 |         }
 43 | 
 44 |         if ($raw === '') {
 45 |             if (!empty($f['required'])) $err[] = $label . ' wajib diisi.';
 46 |             $data[$name] = null; continue;
 47 |         }
 48 |         if (!empty($f['max']) && mb_strlen($raw) > $f['max']) $err[] = $label . ' maksimal ' . $f['max'] . ' karakter.';
 49 | 
 50 |         switch ($type) {
 51 |             case 'number': case 'money':
 52 |                 $raw = str_replace(',', '.', $raw);
 53 |                 if (!is_numeric($raw) || (float)$raw < 0) { $err[] = $label . ' harus berupa angka (tidak negatif).'; }
 54 |                 break;
 55 |             case 'date':
 56 |                 if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) || !strtotime($raw)) $err[] = $label . ' tidak valid.';
 57 |                 break;
 58 |             case 'datetime':
 59 |                 $raw = str_replace('T', ' ', $raw);
 60 |                 if (strlen($raw) === 16) $raw .= ':00';
 61 |                 if (!strtotime($raw)) $err[] = $label . ' tidak valid.';
 62 |                 break;
 63 |             case 'select':
 64 |                 if (!isset($f['options'][$raw])) $err[] = $label . ' tidak valid.';
 65 |                 break;
 66 |             case 'fk':
 67 |                 if (!array_key_exists($raw, crud_fk_options($f))) $err[] = $label . ' tidak valid.';
 68 |                 break;
 69 |         }
 70 |         if (($f['normalize'] ?? '') === 'hp') {
 71 |             $hp = normalize_hp($raw);
 72 |             if ($hp === null) $err[] = $label . ' tidak valid (contoh: 081234567890).'; else $raw = $hp;
 73 |         }
 74 |         $data[$name] = $raw;
 75 |     }
 76 |     if (isset($data['password']) && $data['password'] !== '' && $data['password'] !== null) {
 77 |         $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
 78 |     }
 79 |     return [$data, $err];
 80 | }
 81 | 
 82 | function crud_save(array $c, array $data, ?array $old): ?string
 83 | {
 84 |     $t = $c['t']; $pk = $c['pk']; $pdo = Database::pdo();
 85 |     try {
 86 |         $pdo->beginTransaction();
 87 |         if (isset($c['validate']) && ($m = $c['validate']($data, $old))) { $pdo->rollBack(); return $m; }
 88 |         if ($old) {
 89 |             $id = $old[$pk];
 90 |             $sets = implode(',', array_map(fn($k) => "`$k`=?", array_keys($data)));
 91 |             Database::run("UPDATE `$t` SET $sets WHERE `$pk`=?", [...array_values($data), $id]);
 92 |         } else {
 93 |             if (empty($c['auto'])) { $id = next_id($t, $pk, $c['prefix'], $c['pad']); $data = [$pk => $id] + $data; }
 94 |             $cols = implode(',', array_map(fn($k) => "`$k`", array_keys($data)));
 95 |             $qs = implode(',', array_fill(0, count($data), '?'));
 96 |             Database::run("INSERT INTO `$t` ($cols) VALUES ($qs)", array_values($data));
 97 |             if (!empty($c['auto'])) $id = (int)$pdo->lastInsertId();
 98 |         }
 99 |         if (isset($c['on_save'])) $c['on_save']($id, $old, array_merge($old ?? [], $data, [$pk => $id]));
100 |         $pdo->commit();
101 |         return null;
102 |     } catch (RuntimeException $e) {
103 |         if ($pdo->inTransaction()) $pdo->rollBack();
104 |         return $e->getMessage();
105 |     } catch (PDOException $e) {
106 |         if ($pdo->inTransaction()) $pdo->rollBack();
107 |         if (str_contains($e->getMessage(), 'username')) return 'Username sudah dipakai.';
108 |         if (str_contains($e->getMessage(), 'id_petugas')) return 'Petugas tersebut sudah memiliki akun.';
109 |         return 'Data tidak dapat disimpan. Periksa kembali isian Anda.';
110 |     }
111 | }
112 | 
113 | function crud_delete(array $c, string $id): void
114 | {
115 |     $t = $c['t']; $pk = $c['pk']; $pdo = Database::pdo();
116 |     $old = Database::one("SELECT * FROM `$t` WHERE `$pk`=?", [$id]);
117 |     if (!$old) { flash('err', 'Data tidak ditemukan.'); return; }
118 |     if (isset($c['can_delete']) && ($m = $c['can_delete']($old))) { flash('err', $m); return; }
119 |     try {
120 |         $pdo->beginTransaction();
121 |         Database::run("DELETE FROM `$t` WHERE `$pk`=?", [$id]);
122 |         if (isset($c['on_save'])) $c['on_save']($id, $old, null);
123 |         $pdo->commit();
124 |         flash('ok', 'Data berhasil dihapus.');
125 |     } catch (RuntimeException $e) {
126 |         if ($pdo->inTransaction()) $pdo->rollBack();
127 |         flash('err', $e->getMessage());
128 |     } catch (PDOException $e) {
129 |         if ($pdo->inTransaction()) $pdo->rollBack();
130 |         flash('err', 'Data tidak dapat dihapus karena masih dipakai oleh data lain.');
131 |     }
132 | }
133 | 
134 | function crud_cell(array $c, string $col, array $row, array $maps): string
135 | {
136 |     $v = $row[$col];
137 |     if ($v === null || $v === '') return '<span class="muted">-</span>';
138 |     $f = $c['fields'][$col] ?? null;
139 |     if (!$f) return e($v);
140 |     switch ($f['type']) {
141 |         case 'money': return e(rupiah($v));
142 |         case 'bool': return $v ? '<span class="badge b-selesai">Aktif</span>' : '<span class="badge b-off">Nonaktif</span>';
143 |         case 'datetime': return e(tgl($v, true));
144 |         case 'date': return e(tgl($v));
145 |         case 'number': return e(rtrim(rtrim(number_format((float)$v, 2, ',', '.'), '0'), ','));
146 |         case 'fk': return e($maps[$col][$v] ?? $v);
147 |         case 'textarea': return e(mb_strimwidth($v, 0, 60, '…'));
148 |         case 'select': return e($f['options'][$v] ?? $v);
149 |     }
150 |     return e($v);
151 | }
152 | 
153 | function crud_run(string $t): void
154 | {
155 |     $all = require __DIR__ . '/tables.php';
156 |     if (!isset($all[$t])) { http_response_code(404); exit('Data tidak ditemukan.'); }
157 |     $c = $all[$t]; $c['t'] = $t; $pk = $c['pk'];
158 |     if (!empty($c['admin_only'])) Auth::requireAdmin(); else Auth::require();
159 | 
160 |     $self = url('admin/master.php?t=' . $t);
161 |     $a = $_GET['a'] ?? 'list';
162 |     $id = (string)($_GET['id'] ?? ($_POST['id'] ?? ''));
163 |     $errors = []; $old = null; $vals = [];
164 | 
165 |     if ($_SERVER['REQUEST_METHOD'] === 'POST') {
166 |         csrf_check();
167 |         $do = $_POST['do'] ?? '';
168 |         if ($do === 'delete') { crud_delete($c, $id); redirect('admin/master.php?t=' . $t); }
169 |         if ($do === 'save') {
170 |             $old = $id !== '' ? Database::one("SELECT * FROM `$t` WHERE `$pk`=?", [$id]) : null;
171 |             if ($id !== '' && !$old) { flash('err', 'Data tidak ditemukan.'); redirect('admin/master.php?t=' . $t); }
172 |             [$data, $errors] = crud_collect($c, $old);
173 |             if (!$errors && ($m = crud_save($c, $data, $old))) $errors[] = $m;
174 |             if (!$errors) { flash('ok', 'Data berhasil disimpan.'); redirect('admin/master.php?t=' . $t); }
175 |             $a = $old ? 'edit' : 'new';
176 |             $vals = $_POST;
177 |         }
178 |     }
179 | 
180 |     admin_header($c['title'], $t, 'Admin / ' . $c['title']);
181 | 
182 |     /* ---------- FORM ---------- */
183 |     if ($a === 'new' || $a === 'edit') {
184 |         if ($a === 'edit' && !$old) {
185 |             $old = Database::one("SELECT * FROM `$t` WHERE `$pk`=?", [$id]);
186 |             if (!$old) { echo '<div class="alert alert-err">Data tidak ditemukan.</div>'; admin_footer(); return; }
187 |         }
188 |         if (!$vals) {
189 |             foreach ($c['fields'] as $n => $f) {
190 |                 $vals[$n] = $old ? ($old[$n] ?? null) : ($_GET[$n] ?? crud_default($f));
191 |             }
192 |         }
193 |         echo '<a class="btn btn-line" href="' . e($self) . '">&larr; Kembali ke daftar</a>';
194 |         foreach ($errors as $m) echo '<div class="alert alert-err" role="alert">' . e($m) . '</div>';
195 |         echo '<form method="post" action="' . e($self) . '" class="card form" autocomplete="off">' . csrf_field()
196 |            . '<input type="hidden" name="do" value="save"><input type="hidden" name="id" value="' . e($old[$pk] ?? '') . '">'
197 |            . '<h2>' . ($old ? 'Edit ' : 'Tambah ') . e(strtolower($c['title'])) . ($old ? ' <small class="muted">' . e($old[$pk]) . '</small>' : '') . '</h2><div class="grid2">';
198 |         foreach ($c['fields'] as $n => $f) {
199 |             $v = crud_input_value($f, $vals[$n] ?? null);
200 |             $req = !empty($f['required']) ? ' required' : '';
201 |             $wide = !empty($f['wide']) ? ' wide' : '';
202 |             if ($f['type'] === 'bool') {
203 |                 $chk = (!empty($vals[$n]) && $vals[$n] !== '0') ? ' checked' : '';
204 |                 echo '<label class="check' . $wide . '"><input type="checkbox" name="' . e($n) . '" value="1"' . $chk . '> ' . e($f['label']) . '</label>';
205 |                 continue;
206 |             }
207 |             echo '<label class="field' . $wide . '"><span>' . e($f['label']) . (!empty($f['required']) ? ' *' : '') . '</span>';
208 |             switch ($f['type']) {
209 |                 case 'textarea':
210 |                     echo '<textarea name="' . e($n) . '" rows="3">' . e($v) . '</textarea>'; break;
211 |                 case 'select': case 'fk':
212 |                     $opts = $f['type'] === 'select' ? $f['options'] : crud_fk_options($f);
213 |                     echo '<select name="' . e($n) . '"' . $req . '>' . (empty($f['required']) || $f['type'] === 'fk' && empty($f['required']) ? '<option value="">- Tidak dipilih -</option>' : '<option value="">Pilih...</option>');
214 |                     foreach ($opts as $k => $l) echo '<option value="' . e($k) . '"' . ((string)$k === $v ? ' selected' : '') . '>' . e($l) . '</option>';
215 |                     echo '</select>'; break;
216 |                 case 'number':
217 |                     echo '<input type="number" name="' . e($n) . '" value="' . e($v) . '" min="0" step="' . e($f['step'] ?? 1) . '"' . $req . '>'; break;
218 |                 case 'money':
219 |                     echo '<input type="number" name="' . e($n) . '" value="' . e($v) . '" min="0" step="500"' . $req . '>'; break;
220 |                 case 'password':
221 |                     echo '<input type="password" name="' . e($n) . '" autocomplete="new-password"' . ($old ? '' : ' required') . '>'; break;
222 |                 default:
223 |                     $type = ['tel' => 'tel', 'date' => 'date', 'datetime' => 'datetime-local'][$f['type']] ?? 'text';
224 |                     echo '<input type="' . $type . '" name="' . e($n) . '" value="' . e($v) . '"' . (!empty($f['max']) ? ' maxlength="' . (int)$f['max'] . '"' : '') . $req . '>';
225 |             }
226 |             echo '</label>';
227 |         }
228 |         echo '</div><div class="row-end"><a class="btn btn-line" href="' . e($self) . '">Batal</a><button class="btn">Simpan</button></div></form>';
229 |         admin_footer(); return;
230 |     }
231 | 
232 |     /* ---------- DAFTAR ---------- */
233 |     $q = trim((string)($_GET['q'] ?? ''));
234 |     $where = ''; $params = [];
235 |     if ($q !== '') {
236 |         $where = ' WHERE ' . implode(' OR ', array_map(fn($s) => "`$s` LIKE ?", $c['search']));
237 |         $params = array_fill(0, count($c['search']), '%' . $q . '%');
238 |     }
239 |     $total = (int)Database::val("SELECT COUNT(*) FROM `$t`$where", $params);
240 |     [$page, $pages, $off] = paginate($total, 15, (int)($_GET['p'] ?? 1));
241 |     $rows = Database::all("SELECT * FROM `$t`$where ORDER BY {$c['order']} LIMIT 15 OFFSET $off", $params);
242 |     $maps = [];
243 |     foreach ($c['fields'] as $n => $f) if ($f['type'] === 'fk') $maps[$n] = crud_fk_options($f);
244 | 
245 |     echo '<div class="toolbar"><form method="get" class="search"><input type="hidden" name="t" value="' . e($t) . '">'
246 |        . '<input type="search" name="q" value="' . e($q) . '" placeholder="Cari ' . e(strtolower($c['title'])) . '..." aria-label="Cari">'
247 |        . '<button class="btn btn-sm">Cari</button>' . ($q !== '' ? '<a class="btn btn-line btn-sm" href="' . e($self) . '">Bersihkan</a>' : '') . '</form>'
248 |        . '<a class="btn" href="' . e($self . '&a=new') . '">+ Tambah ' . e(strtolower($c['title'])) . '</a></div>'
249 |        . '<div class="card tbl-wrap"><table class="tbl"><thead><tr>';
250 |     foreach ($c['list'] as $label) echo '<th>' . e($label) . '</th>';
251 |     echo '<th>Aksi</th></tr></thead><tbody>';
252 |     if (!$rows) echo '<tr><td colspan="' . (count($c['list']) + 1) . '" class="empty">Belum ada data. Klik "Tambah" untuk membuat data pertama.</td></tr>';
253 |     foreach ($rows as $r) {
254 |         echo '<tr>';
255 |         foreach ($c['list'] as $col => $_) {
256 |             $extra = ($t === 'bahan' && $col === 'stok' && (float)$r['stok'] <= (float)$r['stok_minimum']) ? ' <span class="badge b-diterima">Menipis</span>' : '';
257 |             echo '<td>' . crud_cell($c, $col, $r, $maps) . $extra . '</td>';
258 |         }
259 |         echo '<td class="actions"><a class="btn btn-sm" href="' . e($self . '&a=edit&id=' . urlencode((string)$r[$pk])) . '">Edit</a>'
260 |            . '<form method="post" action="' . e($self) . '" data-confirm="Data ' . e($r[$pk]) . ' akan dihapus. Pastikan data yang dipilih sudah benar.">' . csrf_field()
261 |            . '<input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="' . e($r[$pk]) . '"><button class="btn btn-sm btn-danger">Hapus</button></form></td></tr>';
262 |     }
263 |     echo '</tbody></table></div><p class="muted small">' . $total . ' data</p>' . pager($page, $pages);
264 |     admin_footer();
265 | }
```

## `includes/helpers.php`

```php
  1 | <?php
  2 | const STATUS_LABEL = [
  3 |     'diterima' => 'Menunggu',
  4 |     'diproses' => 'Diproses',
  5 |     'selesai'  => 'Siap Diambil',
  6 |     'diambil'  => 'Sudah Diambil',
  7 | ];
  8 | 
  9 | function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
 10 | function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
 11 | function asset(string $f): string { return url('assets/' . $f); }
 12 | 
 13 | function redirect(string $path): void
 14 | {
 15 |     header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
 16 |     exit;
 17 | }
 18 | 
 19 | function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
 20 | function flash_show(): void
 21 | {
 22 |     foreach ($_SESSION['flash'] ?? [] as [$t, $m]) {
 23 |         echo '<div class="alert alert-' . e($t) . '" role="status">' . e($m) . '</div>';
 24 |     }
 25 |     unset($_SESSION['flash']);
 26 | }
 27 | 
 28 | function csrf_token(): string
 29 | {
 30 |     if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
 31 |     return $_SESSION['csrf'];
 32 | }
 33 | function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
 34 | function csrf_check(): void
 35 | {
 36 |     if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['_csrf'] ?? ''))) {
 37 |         http_response_code(419);
 38 |         exit('Sesi formulir kedaluwarsa. Kembali dan muat ulang halaman.');
 39 |     }
 40 | }
 41 | 
 42 | function rupiah($n): string { return 'Rp' . number_format((float)$n, 0, ',', '.'); }
 43 | 
 44 | function tgl(?string $dt, bool $jam = false): string
 45 | {
 46 |     if (!$dt) return '-';
 47 |     $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
 48 |     $t = strtotime($dt);
 49 |     $s = date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
 50 |     return $jam ? $s . ', ' . date('H.i', $t) : $s;
 51 | }
 52 | 
 53 | function badge(string $status): string
 54 | {
 55 |     return '<span class="badge b-' . e($status) . '">' . e(STATUS_LABEL[$status] ?? $status) . '</span>';
 56 | }
 57 | 
 58 | function normalize_hp(string $hp): ?string
 59 | {
 60 |     $d = preg_replace('/\D+/', '', $hp);
 61 |     if (str_starts_with($d, '62')) $d = '0' . substr($d, 2);
 62 |     elseif (str_starts_with($d, '8')) $d = '0' . $d;
 63 |     return (preg_match('/^0\d{8,14}$/', $d)) ? $d : null;
 64 | }
 65 | 
 66 | function next_id(string $table, string $col, string $prefix, int $pad = 3): string
 67 | {
 68 |     $len = strlen($prefix) + 1;
 69 |     $max = (int)Database::val(
 70 |         "SELECT MAX(CAST(SUBSTRING(`$col`, $len) AS UNSIGNED)) FROM `$table` WHERE `$col` LIKE ?",
 71 |         [$prefix . '%']
 72 |     );
 73 |     return $prefix . str_pad((string)($max + 1), $pad, '0', STR_PAD_LEFT);
 74 | }
 75 | 
 76 | /** Nomor nota acak (tidak berurutan) supaya sulit ditebak: AT-261121-K7M2 */
 77 | function new_nota(): string
 78 | {
 79 |     $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
 80 |     do {
 81 |         $r = '';
 82 |         for ($i = 0; $i < 4; $i++) $r .= $chars[random_int(0, strlen($chars) - 1)];
 83 |         $nota = 'AT-' . date('ymd') . '-' . $r;
 84 |     } while (Database::val('SELECT COUNT(*) FROM pesanan WHERE no_nota = ?', [$nota]));
 85 |     return $nota;
 86 | }
 87 | 
 88 | /** Ubah stok bahan (delta negatif = berkurang). Melempar RuntimeException bila stok kurang. */
 89 | function stok_ubah(string $idBahan, float $delta): void
 90 | {
 91 |     if ($delta == 0.0) return;
 92 |     $st = Database::run('UPDATE bahan SET stok = stok + ? WHERE id_bahan = ? AND stok + ? >= 0', [$delta, $idBahan, $delta]);
 93 |     if ($st->rowCount() === 0) throw new RuntimeException('Stok bahan tidak cukup untuk pemakaian ini.');
 94 | }
 95 | 
 96 | function paginate(int $total, int $per, int $page): array
 97 | {
 98 |     $pages = max(1, (int)ceil($total / $per));
 99 |     $page = min(max(1, $page), $pages);
100 |     return [$page, $pages, ($page - 1) * $per];
101 | }
102 | 
103 | function pager(int $page, int $pages): string
104 | {
105 |     if ($pages <= 1) return '';
106 |     $q = $_GET; $out = '<nav class="pager" aria-label="Halaman">';
107 |     for ($i = 1; $i <= $pages; $i++) {
108 |         $q['p'] = $i;
109 |         $out .= '<a href="?' . e(http_build_query($q)) . '"' . ($i === $page ? ' class="on" aria-current="page"' : '') . '>' . $i . '</a>';
110 |     }
111 |     return $out . '</nav>';
112 | }
```

## `includes/layout.php`

```php
  1 | <?php
  2 | function logo(string $sub = ''): string
  3 | {
  4 |     $logoImage = asset('images/logo.png');
  5 |     $fallback = '<span class="logo-mark" aria-hidden="true">✦</span>';
  6 |     $image = '<img class="logo-image" src="' . e($logoImage) . '" alt="" onerror="this.style.display=\'none\'">';
  7 |     return '<span class="logo">' . $image . $fallback . '<span class="logo-text">ating laundry' .
  8 |            ($sub ? '<small>' . e($sub) . '</small>' : '') . '</span></span>';
  9 | }
 10 | 
 11 | function html_head(string $title): void
 12 | {
 13 |     echo '<!doctype html><html lang="id"><head><meta charset="utf-8">'
 14 |        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
 15 |        . '<title>' . e($title) . ' | ' . e(APP_NAME) . '</title>'
 16 |        . '<link rel="stylesheet" href="' . e(asset('style.css')) . '"></head>';
 17 | }
 18 | 
 19 | /* ================= PUBLIC ================= */
 20 | function public_header(string $title, string $active = ''): void
 21 | {
 22 |     html_head($title);
 23 |     $nav = [
 24 |         'beranda' => ['Beranda', 'index.php'],
 25 |         'layanan' => ['Layanan', 'index.php#layanan'],
 26 |         'cara'    => ['Cara Kerja', 'index.php#cara-kerja'],
 27 |         'tentang' => ['Tentang Kami', 'index.php#lokasi'],
 28 |         'cek'     => ['Cek Pesanan', 'cek.php'],
 29 |     ];
 30 |     echo '<body class="pub"><header class="pub-head"><div class="wrap bar">'
 31 |        . '<a href="' . e(url('index.php')) . '" aria-label="Beranda">' . logo() . '</a><nav class="pub-nav" aria-label="Menu utama">';
 32 |     foreach ($nav as $k => [$label, $href]) {
 33 |         echo '<a href="' . e(url($href)) . '"' . ($k === $active ? ' class="on"' : '') . '>' . e($label) . '</a>';
 34 |     }
 35 |     echo '</nav><a class="btn" href="' . e(url('pesan.php')) . '">Pesan Sekarang</a></div></header><main>';
 36 | }
 37 | 
 38 | function public_footer(): void
 39 | {
 40 |     echo '</main><footer class="pub-foot"><div class="wrap foot-grid">'
 41 |        . '<div><strong class="foot-brand">ating laundry</strong><p class="muted">Laundry praktis untuk keseharianmu. Bersih, rapi, dan siap menemani aktivitasmu setiap hari.</p></div>'
 42 |        . '<div><h4>Hubungi admin</h4><p class="muted">WhatsApp admin</p>'
 43 |        . (WA_LINK ? '<a class="wa" href="' . e(WA_LINK) . '">' . e(WA_ADMIN) . '</a>' : '<span class="wa">' . e(WA_ADMIN) . '</span>')
 44 |        . '</div><div><h4>Informasi outlet</h4><p class="muted">' . e(OUTLET_ALAMAT) . '</p><p class="muted">' . e(OUTLET_JAM) . '</p></div>'
 45 |        . '</div><div class="wrap foot-bar"><span>&copy; ' . date('Y') . ' ' . e(APP_NAME) . '</span>'
 46 |        . '<a href="' . e(url('admin/login.php')) . '">Masuk petugas</a></div></footer></body></html>';
 47 | }
 48 | 
 49 | /* ================= ADMIN ================= */
 50 | function admin_menu(): array
 51 | {
 52 |     $m = [
 53 |         'index'     => ['Dashboard', 'admin/index.php', false],
 54 |         'pesanan'   => ['Pesanan', 'admin/pesanan.php', false],
 55 |         'pelanggan' => ['Pelanggan', 'admin/master.php?t=pelanggan', false],
 56 |         'layanan'   => ['Layanan', 'admin/master.php?t=layanan', false],
 57 |         'petugas'   => ['Petugas', 'admin/master.php?t=petugas', false],
 58 |         'proses_cucian'   => ['Proses Cucian', 'admin/master.php?t=proses_cucian', false],
 59 |         'mesin'     => ['Mesin', 'admin/master.php?t=mesin', false],
 60 |         'pembayaran' => ['Pembayaran', 'admin/master.php?t=pembayaran', false],
 61 |         'bahan'     => ['Stok Bahan', 'admin/master.php?t=bahan', false],
 62 |         'pemakaian_bahan' => ['Pemakaian Bahan', 'admin/master.php?t=pemakaian_bahan', false],
 63 |         'laporan'   => ['Laporan', 'admin/laporan.php', false],
 64 |         'pengguna'  => ['Pengguna', 'admin/master.php?t=pengguna', true],
 65 |     ];
 66 |     return $m;
 67 | }
 68 | 
 69 | function admin_header(string $title, string $active, string $crumb = ''): void
 70 | {
 71 |     Auth::require();
 72 |     $u = Auth::user();
 73 |     html_head($title);
 74 |     echo '<body class="adm"><aside class="side"><a class="side-logo" href="' . e(url('admin/index.php')) . '">' . logo('ADMIN PANEL') . '</a>'
 75 |        . '<nav aria-label="Menu admin">';
 76 |     foreach (admin_menu() as $k => [$label, $href, $adminOnly]) {
 77 |         if ($adminOnly && !Auth::isAdmin()) continue;
 78 |         echo '<a href="' . e(url($href)) . '"' . ($k === $active ? ' class="on"' : '') . '>' . e($label) . '</a>';
 79 |     }
 80 |     echo '</nav><div class="side-foot"><a href="' . e(url('index.php')) . '" target="_blank" rel="noopener">Lihat halaman public</a></div></aside>'
 81 |        . '<div class="main"><header class="top"><div><div class="crumb">' . e($crumb ?: 'Admin') . '</div><h1>' . e($title) . '</h1></div>'
 82 |        . '<div class="who"><span>' . e($u['nama']) . ' <em>' . ($u['role'] === 'admin' ? 'Administrator' : 'Petugas') . '</em></span>'
 83 |        . '<form method="post" action="' . e(url('admin/logout.php')) . '">' . csrf_field() . '<button class="btn btn-line btn-sm">Keluar</button></form></div></header><div class="content">';
 84 |     flash_show();
 85 | }
 86 | 
 87 | function admin_footer(): void
 88 | {
 89 |     echo '</div></div><dialog id="konfirmasi"><form method="dialog"><h3 id="k-judul">Hapus data ini?</h3>'
 90 |        . '<p class="muted" id="k-teks"></p><div class="row-end"><button value="batal" class="btn btn-line">Batal</button>'
 91 |        . '<button value="ya" class="btn btn-danger">Ya, hapus</button></div></form></dialog>'
 92 |        . '<script>
 93 | document.addEventListener("submit",function(ev){
 94 |   var f=ev.target; if(!f.dataset||!f.dataset.confirm||f.dataset.ok) return;
 95 |   ev.preventDefault();
 96 |   var d=document.getElementById("konfirmasi");
 97 |   document.getElementById("k-teks").textContent=f.dataset.confirm;
 98 |   d.returnValue="";
 99 |   d.onclose=function(){ if(d.returnValue==="ya"){ f.dataset.ok="1"; f.submit(); } };
100 |   d.showModal();
101 | });
102 | </script></body></html>';
103 | }
```

## `includes/tables.php`

```php
  1 | <?php
  2 | /**
  3 |  * Konfigurasi CRUD generik (admin/master.php?t=NAMA_TABEL).
  4 |  * type: text | tel | textarea | date | datetime | number | money | select | fk | bool | password
  5 |  */
  6 | return [
  7 | 
  8 | 'pelanggan' => [
  9 |     'title' => 'Pelanggan', 'pk' => 'id_pelanggan', 'prefix' => 'C', 'pad' => 3, 'order' => 'id_pelanggan DESC',
 10 |     'list' => ['id_pelanggan' => 'ID', 'nama_pelanggan' => 'Nama', 'no_hp' => 'No. HP', 'alamat' => 'Alamat', 'tanggal_daftar' => 'Terdaftar'],
 11 |     'search' => ['nama_pelanggan', 'no_hp', 'alamat'],
 12 |     'fields' => [
 13 |         'nama_pelanggan' => ['label' => 'Nama pelanggan', 'type' => 'text', 'required' => 1, 'max' => 100],
 14 |         'no_hp' => ['label' => 'Nomor HP / WhatsApp', 'type' => 'tel', 'required' => 1, 'max' => 20, 'normalize' => 'hp'],
 15 |         'alamat' => ['label' => 'Alamat', 'type' => 'textarea', 'wide' => 1],
 16 |         'catatan' => ['label' => 'Catatan khusus', 'type' => 'textarea', 'wide' => 1],
 17 |         'tanggal_daftar' => ['label' => 'Tanggal daftar', 'type' => 'date', 'required' => 1, 'default' => 'today'],
 18 |     ],
 19 | ],
 20 | 
 21 | 'layanan' => [
 22 |     'title' => 'Layanan', 'pk' => 'id_layanan', 'prefix' => 'L', 'pad' => 2, 'order' => 'id_layanan',
 23 |     'list' => ['id_layanan' => 'ID', 'nama_layanan' => 'Layanan', 'satuan' => 'Satuan', 'harga' => 'Harga', 'estimasi_durasi_jam' => 'Estimasi (jam)', 'status_aktif' => 'Status'],
 24 |     'search' => ['nama_layanan'],
 25 |     'fields' => [
 26 |         'nama_layanan' => ['label' => 'Nama layanan', 'type' => 'text', 'required' => 1, 'max' => 100],
 27 |         'satuan' => ['label' => 'Satuan', 'type' => 'select', 'options' => ['kg' => 'kg', 'pcs' => 'pcs'], 'required' => 1],
 28 |         'harga' => ['label' => 'Harga per satuan (Rp)', 'type' => 'money', 'required' => 1],
 29 |         'estimasi_durasi_jam' => ['label' => 'Estimasi pengerjaan (jam)', 'type' => 'number', 'step' => 1, 'required' => 1],
 30 |         'status_aktif' => ['label' => 'Layanan aktif (tampil di halaman public)', 'type' => 'bool', 'default' => 1],
 31 |     ],
 32 | ],
 33 | 
 34 | 'petugas' => [
 35 |     'title' => 'Petugas', 'pk' => 'id_petugas', 'prefix' => 'PT', 'pad' => 2, 'order' => 'id_petugas',
 36 |     'list' => ['id_petugas' => 'ID', 'nama_petugas' => 'Nama', 'no_hp' => 'No. HP'],
 37 |     'search' => ['nama_petugas', 'no_hp'],
 38 |     'fields' => [
 39 |         'nama_petugas' => ['label' => 'Nama petugas', 'type' => 'text', 'required' => 1, 'max' => 100],
 40 |         'no_hp' => ['label' => 'Nomor HP', 'type' => 'tel', 'max' => 20, 'normalize' => 'hp'],
 41 |     ],
 42 | ],
 43 | 
 44 | 'mesin' => [
 45 |     'title' => 'Mesin', 'pk' => 'id_mesin', 'prefix' => 'M', 'pad' => 3, 'order' => 'id_mesin',
 46 |     'list' => ['id_mesin' => 'ID', 'nama_mesin' => 'Nama mesin', 'jenis_mesin' => 'Jenis', 'kapasitas_kg' => 'Kapasitas (kg)', 'status_mesin' => 'Status'],
 47 |     'search' => ['nama_mesin'],
 48 |     'fields' => [
 49 |         'nama_mesin' => ['label' => 'Nama mesin', 'type' => 'text', 'required' => 1, 'max' => 100],
 50 |         'jenis_mesin' => ['label' => 'Jenis mesin', 'type' => 'select', 'options' => ['cuci' => 'Mesin cuci', 'pengering' => 'Pengering'], 'required' => 1],
 51 |         'kapasitas_kg' => ['label' => 'Kapasitas (kg)', 'type' => 'number', 'step' => 0.5, 'required' => 1],
 52 |         'status_mesin' => ['label' => 'Status', 'type' => 'select', 'options' => ['tersedia' => 'Tersedia', 'dipakai' => 'Dipakai', 'rusak' => 'Rusak'], 'required' => 1, 'default' => 'tersedia'],
 53 |     ],
 54 | ],
 55 | 
 56 | 'bahan' => [
 57 |     'title' => 'Stok Bahan', 'pk' => 'id_bahan', 'prefix' => 'B', 'pad' => 2, 'order' => 'id_bahan',
 58 |     'list' => ['id_bahan' => 'ID', 'nama_bahan' => 'Bahan', 'stok' => 'Stok', 'satuan' => 'Satuan', 'stok_minimum' => 'Stok minimum'],
 59 |     'search' => ['nama_bahan'],
 60 |     'fields' => [
 61 |         'nama_bahan' => ['label' => 'Nama bahan', 'type' => 'text', 'required' => 1, 'max' => 100],
 62 |         'satuan' => ['label' => 'Satuan (liter, pack, ...)', 'type' => 'text', 'required' => 1, 'max' => 20],
 63 |         'stok' => ['label' => 'Stok tersedia', 'type' => 'number', 'step' => 0.01, 'required' => 1, 'default' => 0],
 64 |         'stok_minimum' => ['label' => 'Batas stok minimum', 'type' => 'number', 'step' => 0.01, 'required' => 1, 'default' => 0],
 65 |     ],
 66 | ],
 67 | 
 68 | 'proses_cucian' => [
 69 |     'title' => 'Proses Cucian', 'pk' => 'id_proses', 'prefix' => 'PR', 'pad' => 3, 'order' => 'id_proses DESC',
 70 |     'list' => ['id_proses' => 'ID', 'id_pesanan' => 'Nota', 'tahap' => 'Tahap', 'id_mesin' => 'Mesin', 'id_petugas' => 'Petugas', 'berat_dimuat_kg' => 'Berat (kg)', 'waktu_mulai' => 'Mulai', 'waktu_selesai' => 'Selesai'],
 71 |     'search' => ['id_proses', 'id_pesanan'],
 72 |     'fields' => [
 73 |         'id_pesanan' => ['label' => 'Pesanan', 'type' => 'fk', 'fk' => ['pesanan', 'id_pesanan', 'no_nota', 'tanggal_masuk DESC'], 'required' => 1],
 74 |         'tahap' => ['label' => 'Tahap', 'type' => 'select', 'options' => ['cuci' => 'Cuci', 'kering' => 'Kering'], 'required' => 1],
 75 |         'id_mesin' => ['label' => 'Mesin', 'type' => 'fk', 'fk' => ['mesin', 'id_mesin', 'nama_mesin', 'id_mesin'], 'required' => 1],
 76 |         'id_petugas' => ['label' => 'Petugas pelaksana', 'type' => 'fk', 'fk' => ['petugas', 'id_petugas', 'nama_petugas', 'id_petugas'], 'required' => 1],
 77 |         'berat_dimuat_kg' => ['label' => 'Berat dimuat (kg)', 'type' => 'number', 'step' => 0.1],
 78 |         'waktu_mulai' => ['label' => 'Waktu mulai', 'type' => 'datetime', 'default' => 'now'],
 79 |         'waktu_selesai' => ['label' => 'Waktu selesai', 'type' => 'datetime'],
 80 |     ],
 81 |     'validate' => function (array $d, ?array $old): ?string {
 82 |         $m = Database::one('SELECT kapasitas_kg, jenis_mesin FROM mesin WHERE id_mesin = ?', [$d['id_mesin']]);
 83 |         if ($m) {
 84 |             $perlu = $d['tahap'] === 'cuci' ? 'cuci' : 'pengering';
 85 |             if ($m['jenis_mesin'] !== $perlu) return 'Tahap ' . $d['tahap'] . ' harus memakai mesin ' . ($perlu === 'cuci' ? 'cuci' : 'pengering') . '.';
 86 |             if ($d['berat_dimuat_kg'] !== null && (float)$d['berat_dimuat_kg'] > (float)$m['kapasitas_kg']) {
 87 |                 return 'Berat melebihi kapasitas mesin (' . (float)$m['kapasitas_kg'] . ' kg).';
 88 |             }
 89 |         }
 90 |         if ($d['waktu_mulai'] && $d['waktu_selesai'] && $d['waktu_selesai'] < $d['waktu_mulai']) return 'Waktu selesai tidak boleh sebelum waktu mulai.';
 91 |         return null;
 92 |     },
 93 | ],
 94 | 
 95 | 'pembayaran' => [
 96 |     'title' => 'Pembayaran', 'pk' => 'id_pembayaran', 'prefix' => 'BY', 'pad' => 3, 'order' => 'tanggal_bayar DESC',
 97 |     'list' => ['id_pembayaran' => 'ID', 'id_pesanan' => 'Nota', 'tanggal_bayar' => 'Tanggal', 'jumlah_bayar' => 'Jumlah', 'metode_bayar' => 'Metode', 'jenis_bayar' => 'Jenis'],
 98 |     'search' => ['id_pembayaran', 'id_pesanan'],
 99 |     'fields' => [
100 |         'id_pesanan' => ['label' => 'Pesanan', 'type' => 'fk', 'fk' => ['pesanan', 'id_pesanan', 'no_nota', 'tanggal_masuk DESC'], 'required' => 1],
101 |         'tanggal_bayar' => ['label' => 'Waktu pembayaran', 'type' => 'datetime', 'required' => 1, 'default' => 'now'],
102 |         'jumlah_bayar' => ['label' => 'Jumlah bayar (Rp)', 'type' => 'money', 'required' => 1],
103 |         'metode_bayar' => ['label' => 'Metode', 'type' => 'select', 'options' => ['tunai' => 'Tunai', 'transfer' => 'Transfer', 'QRIS' => 'QRIS'], 'required' => 1],
104 |         'jenis_bayar' => ['label' => 'Jenis pembayaran', 'type' => 'select', 'options' => ['DP' => 'DP', 'cicilan' => 'Cicilan', 'pelunasan' => 'Pelunasan'], 'required' => 1],
105 |     ],
106 |     // total pembayaran tidak boleh melebihi tagihan
107 |     'validate' => function (array $d, ?array $old): ?string {
108 |         $p = Database::one('SELECT total_biaya + biaya_antar_jemput AS tagihan FROM pesanan WHERE id_pesanan = ?', [$d['id_pesanan']]);
109 |         if (!$p) return 'Pesanan tidak ditemukan.';
110 |         if ((float)$d['jumlah_bayar'] <= 0) return 'Jumlah bayar harus lebih dari 0.';
111 |         $paid = (float)Database::val(
112 |             'SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran WHERE id_pesanan = ? AND id_pembayaran <> ?',
113 |             [$d['id_pesanan'], $old['id_pembayaran'] ?? '']
114 |         );
115 |         $sisa = (float)$p['tagihan'] - $paid;
116 |         if ((float)$d['jumlah_bayar'] > $sisa + 0.001) {
117 |             return 'Pembayaran melebihi tagihan. Sisa tagihan pesanan ini ' . rupiah(max(0, $sisa)) . '.';
118 |         }
119 |         return null;
120 |     },
121 | ],
122 | 
123 | 'pemakaian_bahan' => [
124 |     'title' => 'Pemakaian Bahan', 'pk' => 'id_pemakaian', 'prefix' => 'PB', 'pad' => 3, 'order' => 'id_pemakaian DESC',
125 |     'list' => ['id_pemakaian' => 'ID', 'id_proses' => 'Proses', 'id_bahan' => 'Bahan', 'jumlah_dipakai' => 'Jumlah dipakai'],
126 |     'search' => ['id_pemakaian', 'id_proses'],
127 |     'fields' => [
128 |         'id_proses' => ['label' => 'Proses cucian', 'type' => 'fk', 'fk' => ['proses_cucian', 'id_proses', 'id_proses', 'id_proses DESC'], 'required' => 1],
129 |         'id_bahan' => ['label' => 'Bahan', 'type' => 'fk', 'fk' => ['bahan', 'id_bahan', 'nama_bahan', 'nama_bahan'], 'required' => 1],
130 |         'jumlah_dipakai' => ['label' => 'Jumlah dipakai', 'type' => 'number', 'step' => 0.01, 'required' => 1],
131 |     ],
132 |     // stok bahan ikut berubah saat pemakaian dicatat, diubah, atau dihapus
133 |     'on_save' => function ($id, ?array $old, ?array $new): void {
134 |         if ($old) stok_ubah($old['id_bahan'], (float)$old['jumlah_dipakai']);
135 |         if ($new) stok_ubah($new['id_bahan'], -(float)$new['jumlah_dipakai']);
136 |     },
137 |     'validate' => fn(array $d, ?array $old): ?string => (float)$d['jumlah_dipakai'] <= 0 ? 'Jumlah dipakai harus lebih dari 0.' : null,
138 | ],
139 | 
140 | 'pengguna' => [
141 |     'title' => 'Pengguna', 'pk' => 'id_pengguna', 'auto' => true, 'order' => 'id_pengguna', 'admin_only' => true,
142 |     'list' => ['id_pengguna' => 'ID', 'username' => 'Username', 'role' => 'Peran', 'id_petugas' => 'Petugas', 'status_aktif' => 'Status'],
143 |     'search' => ['username'],
144 |     'fields' => [
145 |         'username' => ['label' => 'Username', 'type' => 'text', 'required' => 1, 'max' => 50],
146 |         'password' => ['label' => 'Password (kosongkan jika tidak diubah)', 'type' => 'password', 'min' => 6],
147 |         'role' => ['label' => 'Peran', 'type' => 'select', 'options' => ['admin' => 'Admin', 'petugas' => 'Petugas'], 'required' => 1],
148 |         'id_petugas' => ['label' => 'Terhubung ke petugas', 'type' => 'fk', 'fk' => ['petugas', 'id_petugas', 'nama_petugas', 'id_petugas']],
149 |         'status_aktif' => ['label' => 'Akun aktif', 'type' => 'bool', 'default' => 1],
150 |     ],
151 |     'validate' => function (array $d, ?array $old): ?string {
152 |         if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $d['username'])) return 'Username 3-50 karakter: huruf, angka, titik, atau garis bawah.';
153 |         if ($d['role'] === 'petugas' && empty($d['id_petugas'])) return 'Akun petugas harus terhubung ke data petugas.';
154 |         if (!$old && empty($d['password'])) return 'Password wajib diisi untuk akun baru.';
155 |         if ($old && (int)$old['id_pengguna'] === Auth::user()['id'] && (!$d['status_aktif'] || $d['role'] !== 'admin') && $old['role'] === 'admin') {
156 |             return 'Anda tidak dapat menonaktifkan atau menurunkan akun admin yang sedang dipakai.';
157 |         }
158 |         return null;
159 |     },
160 |     'can_delete' => fn(array $old): ?string => (int)$old['id_pengguna'] === Auth::user()['id'] ? 'Akun yang sedang dipakai tidak dapat dihapus.' : null,
161 | ],
162 | 
163 | ];
```

## `index.php`

```php
  1 | <?php
  2 | require_once __DIR__ . '/includes/bootstrap.php';
  3 | $layanan = Database::all('SELECT * FROM layanan WHERE status_aktif = 1 ORDER BY id_layanan');
  4 | $deskripsi = [
  5 |     'Cuci Kering Lipat' => 'Cuci bersih, kering, dan lipat rapi.',
  6 |     'Cuci Setrika' => 'Pakaian bersih dan siap digunakan.',
  7 |     'Setrika Saja' => 'Rapikan pakaian tanpa proses cuci.',
  8 |     'Express Cuci Setrika' => 'Selesai dalam sekitar 6 jam.',
  9 |     'Bedcover' => 'Perawatan khusus untuk bedcover.',
 10 |     'Selimut' => 'Selimut bersih, wangi, dan lembut.',
 11 | ];
 12 | 
 13 | /* Gambar layanan. Jika file belum tersedia, kartu tetap tampil tanpa gambar rusak. */
 14 | function gambar_layanan(string $nama): string
 15 | {
 16 |     $nama = strtolower($nama);
 17 |     if (str_contains($nama, 'express')) return 'service-express.jpg';
 18 |     if (str_contains($nama, 'bedcover')) return 'service-bedcover.jpg';
 19 |     if (str_contains($nama, 'selimut')) return 'service-selimut.jpg';
 20 |     if (str_contains($nama, 'setrika')) return 'service-setrika.jpg';
 21 |     return 'service-cuci.jpg';
 22 | }
 23 | 
 24 | public_header('Beranda', 'beranda');
 25 | ?>
 26 | 
 27 | <!-- HERO SECTION -->
 28 | <section class="wrap hero hero-modern">
 29 |   <div class="hero-copy">
 30 |     <p class="eyebrow"><span class="eyebrow-dot"></span> LAUNDRY PRAKTIS UNTUK HARI YANG LEBIH RINGAN</p>
 31 |     <h1>Pakaian bersih,<br><span>waktu lebih lega.</span></h1>
 32 |     <p class="lead">Layanan laundry yang praktis dan terpercaya. Serahkan urusan cucian kepada kami, lalu gunakan waktumu untuk hal yang lebih penting.</p>
 33 |     <div class="btn-row">
 34 |       <a class="btn" href="<?= e(url('pesan.php')) ?>">Pesan Sekarang <span aria-hidden="true">→</span></a>
 35 |       <a class="btn btn-line" href="<?= e(url('cek.php')) ?>">Cek Status Pesanan</a>
 36 |     </div>
 37 |     <div class="hero-benefits">
 38 |       <span><i class="mini-check">✓</i> Proses transparan</span>
 39 |       <span><i class="mini-check">✓</i> Harga jelas</span>
 40 |       <span><i class="mini-check">✓</i> Hasil terawat</span>
 41 |     </div>
 42 |   </div>
 43 | 
 44 |   <div class="hero-visual">
 45 |     <img src="<?= e(asset('images/hero-laundry.jpg')) ?>" alt="Layanan Ating Laundry dengan pakaian bersih dan rapi" class="hero-photo"
 46 |          onerror="this.style.display='none';this.nextElementSibling.style.display='grid';">
 47 |     <div class="hero-image-fallback" aria-hidden="true">
 48 |       <span class="fallback-icon">✦</span>
 49 |       <strong>Foto hero belum ditambahkan</strong>
 50 |       <small>Masukkan gambar dengan nama <b>hero-laundry.jpg</b></small>
 51 |     </div>
 52 |     <div class="hero-floating-card">
 53 |       <span class="floating-icon">✦</span>
 54 |       <span><b>Fresh &amp; clean</b><small>Pakaian bersih, hati tenang</small></span>
 55 |     </div>
 56 |     <div class="hero-deco hero-deco-one"></div>
 57 |     <div class="hero-deco hero-deco-two"></div>
 58 |   </div>
 59 | </section>
 60 | 
 61 | <!-- TRUST / KEUNGGULAN -->
 62 | <section class="wrap">
 63 |   <div class="strip strip-modern">
 64 |     <div class="strip-intro"><small>KENAPA ATING LAUNDRY?</small><b>Perawatan yang lebih praktis</b></div>
 65 |     <div class="trust-item"><span class="trust-icon">₨</span><span><b>Harga transparan</b><small>Biaya jelas sejak awal</small></span></div>
 66 |     <div class="trust-item"><span class="trust-icon">◷</span><span><b>Proses teratur</b><small>Status pesanan mudah dicek</small></span></div>
 67 |     <div class="trust-item"><span class="trust-icon">✧</span><span><b>Hasil terawat</b><small>Bersih dan rapi</small></span></div>
 68 |   </div>
 69 | </section>
 70 | 
 71 | <!-- LAYANAN -->
 72 | <section class="wrap sect sect-modern" id="layanan">
 73 |   <div class="section-heading">
 74 |     <div><p class="section-kicker">PILIHAN LAYANAN</p><h2>Layanan kami</h2><p class="muted">Pilih layanan sesuai kebutuhan pakaian dan perlengkapan rumahmu.</p></div>
 75 |     <a class="text-link" href="<?= e(url('pesan.php')) ?>">Lihat cara pemesanan <span>→</span></a>
 76 |   </div>
 77 |   <div class="cards cards-modern">
 78 |     <?php foreach ($layanan as $l): ?>
 79 |       <?php $gambar = gambar_layanan((string)$l['nama_layanan']); ?>
 80 |       <article class="svc svc-modern">
 81 |         <div class="svc-photo-wrap">
 82 |           <img src="<?= e(asset('images/' . $gambar)) ?>" alt="<?= e($l['nama_layanan']) ?>" class="svc-photo"
 83 |                onerror="this.style.display='none';this.nextElementSibling.style.display='grid';">
 84 |           <div class="svc-photo-fallback" aria-hidden="true"><span>✦</span><small>Foto layanan</small></div>
 85 |         </div>
 86 |         <div class="svc-content"><small class="svc-label">ATING LAUNDRY</small>
 87 |           <h3><?= e($l['nama_layanan']) ?></h3>
 88 |           <strong><?= e(rupiah($l['harga'])) ?> <span>/ <?= e($l['satuan']) ?></span></strong>
 89 |           <p class="muted"><?= e($deskripsi[$l['nama_layanan']] ?? 'Estimasi ' . $l['estimasi_durasi_jam'] . ' jam.') ?></p>
 90 |         </div>
 91 |       </article>
 92 |     <?php endforeach; ?>
 93 |     <?php if (!$layanan): ?><p class="muted">Daftar layanan belum tersedia.</p><?php endif; ?>
 94 |   </div>
 95 | </section>
 96 | 
 97 | <!-- CARA KERJA -->
 98 | <section class="wrap sect sect-modern" id="cara-kerja">
 99 |   <div class="section-heading"><div><p class="section-kicker">LANGKAH MUDAH</p><h2>Mudah dalam tiga langkah</h2><p class="muted">Pemesanan sederhana tanpa perlu membuat akun.</p></div></div>
100 |   <div class="steps steps-modern">
101 |     <div><span class="step-icon">01</span><h3>Isi data pesanan</h3><p class="muted">Pilih layanan dan masukkan kontak.</p></div>
102 |     <div><span class="step-icon">02</span><h3>Kami proses cucian</h3><p class="muted">Pantau status pesanan melalui nomor nota.</p></div>
103 |     <div><span class="step-icon">03</span><h3>Ambil pakaian bersih</h3><p class="muted">Pakaian siap diambil sesuai estimasi.</p></div>
104 |   </div>
105 | </section>
106 | 
107 | <!-- CEK PESANAN CTA -->
108 | <section class="wrap"><div class="cta cta-modern"><div><small>SUDAH MEMESAN?</small><h2>Cek status laundry kamu.</h2><p>Masukkan nomor nota dan nomor HP yang terdaftar.</p></div><a class="btn btn-light" href="<?= e(url('cek.php')) ?>">Cek Pesanan <span>→</span></a></div></section>
109 | 
110 | <!-- LOKASI OUTLET -->
111 | <section class="wrap sect loc loc-modern" id="lokasi">
112 |   <div><p class="section-kicker">KUNJUNGI KAMI</p><h2>Kunjungi Ating Laundry</h2><p class="muted">Antar dan ambil cucian langsung di outlet kami.</p>
113 |     <div class="outlet-info"><span class="outlet-icon">⌖</span><div><h4>Alamat outlet</h4><p><?= e(OUTLET_ALAMAT) ?></p></div></div>
114 |     <div class="outlet-info"><span class="outlet-icon">◷</span><div><h4>Jam operasional</h4><p><?= e(OUTLET_JAM) ?></p></div></div>
115 |     <?php if (MAPS_LINK): ?><a class="btn btn-line" href="<?= e(MAPS_LINK) ?>" target="_blank" rel="noopener">Buka di Google Maps</a><?php endif; ?></div>
116 |   <div class="map map-modern"><div class="map-pin"><span class="map-pin-icon">⌖</span><b>ating laundry</b><span class="muted"><?= e(MAPS_LINK ? 'Lokasi outlet' : 'Tambahkan tautan Google Maps pada konfigurasi') ?></span></div></div>
117 | </section>
118 | <?php public_footer(); ?>
```

## `pesan.php`

```php
 1 | <?php
 2 | require_once __DIR__ . '/includes/bootstrap.php';
 3 | $layanan = Database::all('SELECT * FROM layanan WHERE status_aktif = 1 ORDER BY id_layanan');
 4 | $err = []; $v = ['nama' => '', 'no_hp' => '', 'alamat' => '', 'catatan' => '', 'layanan' => []];
 5 | 
 6 | if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 7 |     csrf_check();
 8 |     $v = [
 9 |         'nama' => trim((string)($_POST['nama'] ?? '')), 'no_hp' => trim((string)($_POST['no_hp'] ?? '')),
10 |         'alamat' => trim((string)($_POST['alamat'] ?? '')), 'catatan' => trim((string)($_POST['catatan'] ?? '')),
11 |         'layanan' => array_values(array_filter((array)($_POST['layanan'] ?? []), 'is_string')),
12 |     ];
13 |     if (!empty($_POST['website'])) { redirect('index.php'); }          // honeypot anti-bot
14 |     $hp = normalize_hp($v['no_hp']);
15 |     if ($v['nama'] === '' || mb_strlen($v['nama']) > 100) $err[] = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
16 |     if ($hp === null) $err[] = 'Nomor HP tidak valid. Contoh: 081234567890.';
17 |     if (!$v['layanan']) $err[] = 'Pilih minimal satu layanan.';
18 |     if (mb_strlen($v['alamat']) > 500 || mb_strlen($v['catatan']) > 500) $err[] = 'Alamat dan catatan maksimal 500 karakter.';
19 |     if (($_SESSION['last_post'] ?? 0) > time() - 5) $err[] = 'Mohon tunggu beberapa detik sebelum mengirim lagi.';
20 | 
21 |     if (!$err) {
22 |         try {
23 |             $items = array_map(fn($id) => ['id_layanan' => $id, 'jumlah' => 0], $v['layanan']);
24 |             $r = Pesanan::create([
25 |                 'nama' => $v['nama'], 'no_hp' => $hp, 'alamat' => $v['alamat'], 'catatan' => $v['catatan'],
26 |                 'sumber' => 'public', 'id_petugas' => null, 'items' => $items,
27 |             ]);
28 |             $_SESSION['last_post'] = time();
29 |             $_SESSION['last_order'] = ['nota' => $r['nota']];
30 |             redirect('sukses.php');
31 |         } catch (RuntimeException $e) { $err[] = $e->getMessage(); }
32 |     }
33 | }
34 | public_header('Buat pesanan', '');
35 | ?>
36 | <section class="wrap narrow-top">
37 |   <p class="crumb"><a href="<?= e(url('index.php')) ?>">Beranda</a> / Pemesanan</p>
38 |   <h1 class="h1s">Buat pesanan laundry</h1><p class="muted">Isi data berikut. Tidak perlu membuat akun untuk memesan.</p>
39 |   <div class="order-grid">
40 |     <form method="post" class="card form" novalidate><?= csrf_field() ?>
41 |       <?php foreach ($err as $m): ?><div class="alert alert-err" role="alert"><?= e($m) ?></div><?php endforeach; ?>
42 |       <h2>1. Data pelanggan</h2>
43 |       <div class="grid2">
44 |         <label class="field"><span>Nama lengkap *</span><input name="nama" value="<?= e($v['nama']) ?>" maxlength="100" placeholder="Masukkan nama lengkap" required></label>
45 |         <label class="field"><span>Nomor HP *</span><input name="no_hp" type="tel" value="<?= e($v['no_hp']) ?>" maxlength="20" placeholder="Masukkan nomor HP" required></label>
46 |         <label class="field wide"><span>Alamat penjemputan (kosongkan jika antar sendiri)</span><textarea name="alamat" rows="2" maxlength="500" placeholder="Masukkan alamat penjemputan"><?= e($v['alamat']) ?></textarea></label>
47 |       </div>
48 |       <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
49 |       <h2>2. Pilih layanan</h2><p class="muted">Boleh memilih lebih dari satu layanan.</p>
50 |       <div class="pick">
51 |         <?php foreach ($layanan as $l): ?>
52 |           <label class="pick-row"><input type="checkbox" name="layanan[]" value="<?= e($l['id_layanan']) ?>" <?= in_array($l['id_layanan'], $v['layanan'], true) ? 'checked' : '' ?>>
53 |             <span class="pick-body"><span><?= e($l['nama_layanan']) ?> &bull; <?= e(rupiah($l['harga'])) ?>/<?= e($l['satuan']) ?></span>
54 |             <em class="off">Pilih</em><em class="on">Terpilih</em></span></label>
55 |         <?php endforeach; ?>
56 |       </div>
57 |       <label class="field"><span>Catatan pesanan (opsional)</span><textarea name="catatan" rows="2" maxlength="500" placeholder="Contoh: pisahkan pakaian putih dan berwarna"><?= e($v['catatan']) ?></textarea></label>
58 |       <div class="row-between"><small class="muted">Dengan mengirim pesanan, data digunakan untuk proses laundry.</small><button class="btn">Kirim Pesanan</button></div>
59 |     </form>
60 |     <aside class="card side-note"><h2>Ringkasan pesanan</h2><p class="muted">Estimasi biaya</p><strong>Dihitung setelah berat/jumlah dikonfirmasi</strong><hr>
61 |       <h4>Informasi penting</h4>
62 |       <p class="muted small">Simpan nomor nota setelah pesanan berhasil dibuat. Gunakan nomor nota dan nomor HP untuk mengecek status.</p>
63 |       <p class="muted small">Pembayaran dilakukan sesuai konfirmasi petugas.</p></aside>
64 |   </div>
65 |   <p><a class="back" href="<?= e(url('index.php')) ?>">&larr; Kembali ke Beranda</a></p>
66 | </section>
67 | <?php public_footer();
```

## `sukses.php`

```php
 1 | <?php
 2 | require_once __DIR__ . '/includes/bootstrap.php';
 3 | $o = $_SESSION['last_order'] ?? null;
 4 | if (!$o) redirect('pesan.php');
 5 | public_header('Pesanan diterima', '');
 6 | ?>
 7 | <section class="wrap narrow-top"><div class="card done">
 8 |   <h1 class="h1s">Pesanan kamu sudah kami terima</h1>
 9 |   <p class="muted">Simpan nomor nota ini. Nomor nota hanya ditampilkan di halaman ini.</p>
10 |   <div class="nota"><?= e($o['nota']) ?></div>
11 |   <p>Petugas akan mengonfirmasi berat/jumlah cucian dan total biaya. Pantau status pesanan kapan saja dengan nomor nota dan nomor HP yang kamu isi.</p>
12 |   <div class="btn-row"><a class="btn" href="<?= e(url('cek.php')) ?>">Cek Status Pesanan</a><a class="btn btn-line" href="<?= e(url('index.php')) ?>">Kembali ke Beranda</a></div>
13 | </div></section>
14 | <?php public_footer();
```
