# Panduan Belajar Coding Ating Laundry
## Dari Nol sampai Memahami Seluruh Alur Aplikasi

**Proyek:** Ating Laundry  
**Teknologi:** PHP 8+, MySQL/MariaDB, PDO, HTML, CSS, sedikit JavaScript  
**Lingkungan:** Laragon  
**Sumber materi:** Kode proyek `ating-laundry-fix.zip`

---

## Cara Menggunakan Panduan Ini

Panduan ini disusun untuk mempelajari kode proyek yang sudah tersedia dan berjalan. Fokusnya adalah memahami **apa arti kode, mengapa kode ditulis seperti itu, bagaimana kode dijalankan, dan bagaimana satu file berhubungan dengan file lainnya**.

Kamu tidak diwajibkan membuat file, mengetik ulang kode, mengubah konfigurasi, atau mengerjakan latihan manual. Contoh dan simulasi di dalam materi hanya untuk membantu memahami cara kerja program.

### Pola pembelajaran setiap tahap

1. **Tujuan:** kemampuan yang akan dipahami.
2. **Konsep:** istilah pemrograman yang perlu diketahui.
3. **Kode proyek:** bagian kode asli yang menjadi bahan pembahasan.
4. **Pembacaan kode:** arti setiap instruksi dan alasan penggunaannya.
5. **Alur eksekusi:** urutan kejadian saat kode dijalankan.
6. **Hubungan file:** bagian lain yang terlibat.
7. **Ringkasan pemahaman:** hal penting yang perlu melekat sebelum lanjut.

### Peta besar aplikasi

Ating Laundry mempunyai dua sisi utama:

- **Halaman publik:** pelanggan dapat melihat layanan, membuat pesanan, melihat halaman sukses, dan mengecek pesanan.
- **Halaman admin:** admin atau petugas dapat masuk, melihat dashboard, mengelola pesanan, mengubah data master, mencatat proses cucian, pembayaran, dan melihat laporan.

Gambaran sederhananya:

```text
Pengguna
   |
   v
Browser
   |
   v
File halaman PHP
   |
   +----> includes/init.php
   |          |
   |          +----> config/config.php
   |          +----> helpers.php
   |          +----> layout.php
   |          +----> pemuatan class otomatis
   |
   +----> Class / aturan bisnis
   |
   +----> Database.php
                |
                v
           PDO + MySQL
                |
                v
          Hasil query SQL
                |
                v
       PHP menyusun HTML
                |
                v
       Browser menampilkan halaman
```

---

# Tahap 0 — Mengenal Proyek dan Lingkungan Laragon

## Tujuan

Memahami apa yang sedang dibangun, fungsi setiap teknologi, dan bagaimana aplikasi berjalan di komputer lokal.

## 0.1 Apa itu aplikasi web?

Aplikasi web adalah program yang diakses melalui browser. Pada Ating Laundry, browser menampilkan halaman, sedangkan PHP memproses permintaan di server dan MySQL menyimpan data.

Contohnya, saat pelanggan membuka halaman layanan:

1. Browser meminta halaman ke server lokal.
2. Server menjalankan file PHP.
3. PHP meminta daftar layanan dari MySQL.
4. MySQL mengembalikan data layanan.
5. PHP menyusun HTML dari data tersebut.
6. Browser menampilkan daftar layanan kepada pelanggan.

## 0.2 Fungsi teknologi

| Teknologi | Fungsi dalam Ating Laundry |
|---|---|
| HTML | Menyusun struktur halaman, judul, formulir, tabel, tombol, dan konten. |
| CSS | Mengatur warna, ukuran, jarak, tata letak, dan tampilan responsif. |
| PHP | Menjalankan logika aplikasi di sisi server. |
| MySQL/MariaDB | Menyimpan pelanggan, pesanan, layanan, pembayaran, dan data lainnya. |
| SQL | Bahasa untuk membaca dan mengubah data dalam database. |
| PDO | Fasilitas PHP untuk berkomunikasi dengan database. |
| JavaScript | Menangani interaksi kecil di browser, misalnya perkiraan total pada formulir pesanan. |
| Laragon | Menyediakan lingkungan server lokal untuk menjalankan aplikasi. |

## 0.3 Perbedaan browser, server, dan database

- **Browser** adalah tempat pengguna melihat halaman.
- **Server web** menerima permintaan browser dan menjalankan PHP.
- **PHP** memproses logika aplikasi.
- **Database** menyimpan data secara permanen.

PHP tidak berjalan seperti HTML biasa di browser. PHP dijalankan oleh server terlebih dahulu. Browser menerima hasil akhirnya, umumnya berupa HTML, CSS, dan JavaScript.

## 0.4 Struktur folder proyek

```text
ating-laundry/
├── admin/
│   ├── index.php
│   ├── login.php
│   ├── logout.php
│   ├── pesanan.php
│   ├── pesanan_detail.php
│   ├── pesanan_form.php
│   ├── master.php
│   └── laporan.php
├── assets/
│   ├── images/
│   └── style.css
├── config/
│   └── config.php
├── database/
│   └── db_laundry.sql
├── includes/
│   ├── master/
│   ├── AplikasiException.php
│   ├── Auth.php
│   ├── Database.php
│   ├── Input.php
│   ├── Validate.php
│   ├── Pesanan.php
│   ├── Pelanggan.php
│   ├── helpers.php
│   ├── init.php
│   └── layout.php
├── index.php
├── pesan.php
├── cek.php
├── sukses.php
└── .htaccess
```

### Cara membaca struktur tersebut

- `admin/` berisi halaman khusus pengelola.
- `assets/` berisi file tampilan dan gambar.
- `config/` berisi pengaturan aplikasi.
- `database/` berisi struktur tabel dan data awal.
- `includes/` berisi kode pendukung yang digunakan banyak halaman.
- File PHP di folder utama menangani halaman publik.

**Catatan:** proyek sudah berjalan di Laragon. Dokumentasi proyek menyebut XAMPP sebagai salah satu contoh lingkungan server, tetapi konsep dan kode PHP/MySQL yang dipelajari tetap sama pada Laragon.

## Ringkasan tahap 0

Aplikasi bukan sekadar kumpulan halaman. Setiap halaman menggunakan kode pendukung, aturan bisnis, dan database. Kita akan mempelajari bagian-bagian tersebut dari fondasi paling dasar.

---

# Tahap 1 — Fondasi HTML: Struktur Halaman Web

## Tujuan

Memahami bagaimana halaman Ating Laundry disusun sebelum PHP memasukkan data dinamis.

## 1.1 Apa itu HTML?

HTML (*HyperText Markup Language*) adalah bahasa markup untuk menentukan struktur konten halaman web.

HTML bukan bahasa pemrograman untuk menghitung atau mengambil keputusan. HTML memberi tahu browser bahwa suatu bagian adalah judul, paragraf, gambar, formulir, tautan, atau tabel.

Contoh sederhana:

```html
<h1>Ating Laundry</h1>
<p>Layanan laundry untuk kebutuhan sehari-hari.</p>
<a href="pesan.php">Buat Pesanan</a>
```

Penjelasan:

- `<h1>` menandai judul utama.
- `<p>` menandai paragraf.
- `<a>` membuat tautan.
- `href` menentukan alamat tujuan tautan.
- `</h1>`, `</p>`, dan `</a>` menutup elemen.

## 1.2 Elemen dan atribut

Elemen adalah satu kesatuan tag dan kontennya. Atribut memberi informasi tambahan.

```html
<img src="assets/images/contoh.jpg" alt="Pakaian bersih">
```

- `img` menampilkan gambar.
- `src` menunjukkan lokasi file gambar.
- `alt` memberi teks alternatif jika gambar tidak dapat ditampilkan dan membantu aksesibilitas.

## 1.3 Formulir HTML

Formulir digunakan untuk mengirim data dari browser ke server.

```html
<form method="post" action="pesan.php">
    <input type="text" name="nama_pelanggan">
    <button type="submit">Kirim</button>
</form>
```

Arti bagian penting:

- `form` membungkus input yang akan dikirim.
- `method="post"` mengirim data melalui metode POST.
- `action="pesan.php"` menentukan file tujuan pemrosesan.
- `name="nama_pelanggan"` menjadi nama kunci data yang diterima PHP.
- `submit` mengirim formulir.

Ketika formulir dikirim, PHP dapat membaca nilainya melalui `$_POST`.

## 1.4 HTML di dalam proyek

Halaman `index.php`, `pesan.php`, `cek.php`, dan halaman admin menghasilkan HTML. Struktur HTML halaman publik juga dibantu oleh fungsi `public_header()` dan `public_footer()` yang berada di `includes/layout.php`.

## Alur

```text
Browser meminta halaman
       |
       v
PHP menjalankan file halaman
       |
       v
HTML disusun oleh PHP
       |
       v
Browser menerima dan menampilkan HTML
```

## Ringkasan tahap 1

HTML membentuk struktur. HTML tidak mengambil data database dengan sendirinya. Untuk Ating Laundry, PHP akan mengolah data dan memasukkannya ke dalam struktur HTML.

---

# Tahap 2 — Fondasi CSS: Mengatur Tampilan

## Tujuan

Memahami cara tampilan Ating Laundry diatur dan bagaimana CSS terhubung dengan HTML.

## 2.1 Apa itu CSS?

CSS (*Cascading Style Sheets*) mengatur penampilan elemen HTML, seperti warna, ukuran huruf, jarak, posisi, dan tata letak.

Contoh:

```css
body {
    font-family: Arial, sans-serif;
}

h1 {
    color: #222;
}
```

- `body` dan `h1` adalah selector.
- `font-family` dan `color` adalah properti.
- Nilai setelah titik dua adalah nilai properti.
- Kurung kurawal membatasi aturan untuk selector tersebut.

## 2.2 Class dan ID

HTML:

```html
<article class="svc">
    <h3>Cuci Setrika</h3>
</article>
```

CSS:

```css
.svc {
    padding: 16px;
    border-radius: 12px;
}
```

Tanda titik (`.`) memilih class. Tanda pagar (`#`) memilih ID.

Class dapat digunakan oleh banyak elemen. ID umumnya dipakai untuk satu elemen yang identitasnya unik di halaman.

## 2.3 CSS proyek

File tampilan utama adalah:

```text
assets/style.css
```

Halaman menggunakan class seperti `svc`, `muted`, dan class lain untuk mengatur tampilan komponen. Proyek menerapkan pendekatan *mobile-first*: aturan dasar disusun agar nyaman di layar kecil, lalu tampilan diperluas untuk layar yang lebih besar.

## 2.4 Responsif

Tampilan responsif menyesuaikan ukuran layar. CSS dapat menggunakan media query:

```css
@media (min-width: 768px) {
    /* aturan untuk layar yang lebih lebar */
}
```

Pada proyek, tabel admin dapat berubah menjadi tampilan kartu di layar sempit. Tujuannya agar informasi tetap mudah dibaca melalui ponsel.

## Alur hubungan HTML dan CSS

```text
PHP menghasilkan HTML
       |
       v
HTML memuat class atau ID
       |
       v
Browser membaca assets/style.css
       |
       v
Browser menerapkan aturan CSS
       |
       v
Halaman tampil dengan desain
```

## Ringkasan tahap 2

HTML menentukan struktur, CSS menentukan tampilan. CSS tidak bertanggung jawab mengambil atau menyimpan data pesanan.

---

# Tahap 3 — Dasar PHP: Sintaks, Variabel, Tipe Data, dan Output

## Tujuan

Memahami bahasa utama yang menjalankan logika Ating Laundry.

## 3.1 Apa itu PHP?

PHP adalah bahasa pemrograman sisi server (*server-side*). PHP dapat membaca input, menjalankan kondisi, memanggil fungsi, mengakses database, dan menghasilkan HTML.

Kode PHP ditulis di antara:

```php
<?php
// kode PHP
?>
```

Jika satu file berisi PHP dan HTML, keduanya dapat digunakan bergantian.

## 3.2 Variabel

Variabel adalah tempat menyimpan nilai sementara selama program berjalan. Dalam PHP, nama variabel diawali tanda `$`.

```php
$nama = 'Andi';
$harga = 8000;
$berat = 3;
$total = $harga * $berat;
```

Penjelasan:

- `$nama` menyimpan teks.
- `$harga` menyimpan angka.
- `$berat` menyimpan angka.
- `$total` menyimpan hasil perkalian.

Tanda `=` berarti memberikan nilai, bukan membandingkan dua nilai.

## 3.3 Tipe data dasar

| Tipe | Contoh | Makna |
|---|---|---|
| String | `'Andi'` | Teks |
| Integer | `3` | Bilangan bulat |
| Float | `2.5` | Bilangan desimal |
| Boolean | `true` / `false` | Benar atau salah |
| Array | `['cuci', 'setrika']` | Kumpulan nilai |
| `null` | `null` | Tidak memiliki nilai |

PHP dapat mengubah tipe data dalam situasi tertentu. Karena itu, kode proyek terkadang melakukan konversi secara eksplisit, misalnya `(int)` atau `(float)`.

## 3.4 Menampilkan nilai

```php
echo 'Selamat datang';
echo $nama;
```

`echo` mengirim teks atau hasil ekspresi ke keluaran halaman.

Contoh PHP yang disisipkan ke HTML:

```php
<h1><?= e($nama) ?></h1>
```

`<?= ... ?>` adalah bentuk singkat untuk menampilkan hasil ekspresi PHP. Fungsi `e()` pada proyek digunakan untuk mengamankan teks sebelum ditampilkan sebagai HTML. Fungsi tersebut akan dibahas lebih lanjut pada tahap keamanan.

## 3.5 Operator

```php
$total = $harga * $berat;
$sisa = $total - $dibayar;
```

Operator yang umum:

| Operator | Fungsi |
|---|---|
| `+` | Penjumlahan |
| `-` | Pengurangan |
| `*` | Perkalian |
| `/` | Pembagian |
| `%` | Sisa pembagian |
| `.` | Menggabungkan string |
| `===` | Membandingkan nilai dan tipe secara ketat |
| `!==` | Tidak sama secara ketat |
| `>` / `<` | Lebih besar / lebih kecil |
| `&&` | DAN |
| `||` | ATAU |
| `??` | Mengambil nilai cadangan jika nilai sebelumnya null atau tidak tersedia |

## 3.6 Contoh yang berkaitan dengan laundry

```php
$harga = 8000;
$berat = 3;
$total = $harga * $berat;

echo $total;
```

Alurnya:

1. PHP menyimpan `8000` ke `$harga`.
2. PHP menyimpan `3` ke `$berat`.
3. PHP mengalikan keduanya.
4. Hasil `24000` disimpan di `$total`.
5. `echo` menampilkan hasilnya.

## Ringkasan tahap 3

Variabel menyimpan data, tipe data menjelaskan jenis nilai, operator mengolah nilai, dan `echo` menampilkan hasil. Konsep ini muncul hampir di setiap file PHP proyek.

---

# Tahap 4 — Logika PHP: Kondisi, Perulangan, Array, dan Fungsi

## Tujuan

Memahami bagaimana program mengambil keputusan, mengolah banyak data, dan menggunakan kembali kode.

## 4.1 Percabangan `if`

Percabangan menjalankan kode berdasarkan kondisi.

```php
if ($total > 0) {
    echo 'Ada tagihan';
} else {
    echo 'Tidak ada tagihan';
}
```

PHP memeriksa kondisi. Jika benar, blok `if` dijalankan. Jika salah, blok `else` dijalankan.

## 4.2 `elseif`

```php
if ($status === 'diterima') {
    echo 'Pesanan baru diterima';
} elseif ($status === 'diproses') {
    echo 'Pesanan sedang dicuci';
} else {
    echo 'Status lainnya';
}
```

Kondisi diperiksa dari atas ke bawah. Blok pertama yang kondisinya benar akan dijalankan.

## 4.3 Perulangan `foreach`

Perulangan dipakai ketika program perlu memproses banyak data.

```php
$layanan = ['Cuci Kering Lipat', 'Cuci Setrika'];

foreach ($layanan as $namaLayanan) {
    echo $namaLayanan;
}
```

- `$layanan` adalah array sumber.
- `$namaLayanan` menerima satu elemen pada setiap putaran.
- `foreach` berhenti setelah semua elemen diproses.

Di proyek, `foreach` digunakan untuk menampilkan daftar layanan dan data lain dari database.

## 4.4 Array

Array menyimpan beberapa nilai dalam satu variabel.

Array numerik:

```php
$buah = ['apel', 'jeruk', 'mangga'];
```

Array asosiatif:

```php
$deskripsi = [
    'Cuci Setrika' => 'Pakaian bersih dan siap digunakan.',
    'Setrika Saja' => 'Rapikan pakaian tanpa proses cuci.',
];
```

Array asosiatif memakai pasangan kunci dan nilai. Kunci `'Cuci Setrika'` digunakan untuk memperoleh deskripsinya.

## 4.5 Fungsi

Fungsi adalah blok kode yang memiliki nama dan dapat dipanggil ketika diperlukan.

```php
function hitungTotal($harga, $jumlah)
{
    return $harga * $jumlah;
}
```

- `function` mendefinisikan fungsi.
- `hitungTotal` adalah nama fungsi.
- `$harga` dan `$jumlah` adalah parameter.
- `return` mengembalikan hasil kepada pemanggil.

Perbedaan penting:

- `echo` menampilkan sesuatu.
- `return` mengembalikan nilai agar dapat digunakan bagian program lain.

## 4.6 Fungsi asli proyek: `gambar_layanan()`

Pada `index.php`, proyek memiliki fungsi:

```php
function gambar_layanan($nama)
{
    $nama = strtolower($nama);

    if (str_contains($nama, 'express')) {
        $file = 'service-express.jpg';
    } elseif (str_contains($nama, 'bedcover')) {
        $file = 'service-bedcover.jpg';
    } elseif (str_contains($nama, 'selimut')) {
        $file = 'service-selimut.jpg';
    } elseif (str_contains($nama, 'setrika')) {
        $file = 'service-setrika.jpg';
    } else {
        $file = 'service-cuci.jpg';
    }

    return file_exists(__DIR__ . '/assets/images/' . $file) ? $file : '';
}
```

Pembacaan kode:

1. Fungsi menerima nama layanan.
2. `strtolower()` mengubah teks menjadi huruf kecil agar pencarian kata tidak bergantung pada kapitalisasi.
3. `str_contains()` memeriksa apakah teks mengandung kata tertentu.
4. Percabangan memilih nama file gambar.
5. `file_exists()` memeriksa apakah file benar-benar tersedia.
6. Operator ternary `? :` memilih hasil berdasarkan kondisi.
7. Fungsi mengembalikan nama file jika tersedia, atau string kosong jika tidak tersedia.

Contoh alur: nama layanan yang mengandung kata `express` akan diarahkan ke `service-express.jpg`. Jika file itu tidak ditemukan, fungsi mengembalikan string kosong.

## Ringkasan tahap 4

Kondisi membuat keputusan, perulangan mengolah kumpulan data, array menyimpan banyak nilai, dan fungsi mengemas proses agar dapat digunakan kembali.

---

# Tahap 5 — Memahami Request, Form, GET, POST, dan Session

## Tujuan

Memahami bagaimana data bergerak dari browser menuju PHP dan bagaimana aplikasi mengingat status pengguna.

## 5.1 Request dan response

- **Request** adalah permintaan yang dikirim browser ke server.
- **Response** adalah jawaban server kepada browser.

Saat pengguna membuka `pesan.php`, browser mengirim request. PHP menjalankan halaman tersebut dan mengirim response.

## 5.2 GET

GET biasanya digunakan untuk meminta atau mencari informasi. Nilai dapat terlihat di URL.

Contoh:

```text
cek.php?no_nota=AT-20261214-0001
```

PHP membaca nilai tersebut melalui:

```php
$noNota = $_GET['no_nota'] ?? '';
```

`$_GET` adalah variabel bawaan PHP yang berisi data dari parameter URL.

## 5.3 POST

POST biasanya digunakan untuk mengirim data formulir.

PHP membaca data POST melalui:

```php
$nama = $_POST['nama_pelanggan'] ?? '';
```

`$_POST` adalah variabel bawaan PHP yang berisi data formulir dengan metode POST.

## 5.4 Mengapa menggunakan `??`?

```php
$nama = $_POST['nama_pelanggan'] ?? '';
```

Jika `nama_pelanggan` tersedia, nilainya digunakan. Jika tidak tersedia atau bernilai `null`, PHP menggunakan string kosong.

Ini mencegah kode langsung mengakses kunci array yang belum tersedia.

## 5.5 Session

Session menyimpan informasi antarpermintaan halaman untuk satu sesi pengguna. Aplikasi menggunakannya untuk mempertahankan status login dan menyimpan token atau pesan sementara.

Contoh konsep:

```php
$_SESSION['contoh'] = 'nilai';
```

Pada Ating Laundry, session dimulai di `includes/init.php`. Data pengguna yang berhasil login disimpan oleh `Auth::login()` ke `$_SESSION['user']`.

## 5.6 Alur pengiriman formulir

```text
Pengguna mengisi formulir
          |
          v
Browser mengirim POST
          |
          v
File PHP menerima $_POST
          |
          v
PHP memeriksa dan memvalidasi data
          |
          v
PHP menjalankan aturan bisnis
          |
          v
Database menyimpan data jika valid
          |
          v
PHP mengarahkan atau menampilkan response
```

## Ringkasan tahap 5

GET dan POST adalah cara pengiriman data. Session digunakan untuk mempertahankan informasi antarhalaman. Data yang diterima dari browser tetap harus divalidasi dan tidak boleh langsung dipercaya.

---

# Tahap 6 — Database dan SQL: Tempat Data Aplikasi Disimpan

## Tujuan

Memahami struktur database Ating Laundry dan perintah SQL yang digunakan aplikasi.

## 6.1 Apa itu database?

Database adalah tempat penyimpanan data yang terstruktur. Ating Laundry menggunakan database bernama `db_laundry`.

File sumber struktur database:

```text
database/db_laundry.sql
```

File tersebut membuat database, tabel, relasi, indeks, dan data contoh.

## 6.2 Tabel dalam Ating Laundry

| Tabel | Fungsi |
|---|---|
| `pelanggan` | Menyimpan identitas pelanggan. |
| `petugas` | Menyimpan data petugas laundry. |
| `pengguna` | Menyimpan akun login dan peran pengguna. |
| `layanan` | Menyimpan jenis layanan dan harga. |
| `mesin` | Menyimpan data mesin cuci dan pengering. |
| `bahan` | Menyimpan stok bahan laundry. |
| `pesanan` | Menyimpan informasi utama pesanan. |
| `detail_pesanan` | Menyimpan rincian layanan dalam suatu pesanan. |
| `proses_cucian` | Menyimpan tahap proses cuci atau kering. |
| `pembayaran` | Menyimpan transaksi pembayaran. |
| `pemakaian_bahan` | Menyimpan bahan yang digunakan dalam proses cucian. |

## 6.3 Primary key

Primary key adalah kolom yang mengidentifikasi satu baris secara unik.

Contoh pada tabel pelanggan:

```sql
CREATE TABLE pelanggan (
    id_pelanggan VARCHAR(10) PRIMARY KEY,
    nama_pelanggan VARCHAR(100) NOT NULL,
    no_hp VARCHAR(20) NOT NULL
);
```

`id_pelanggan` menjadi identitas unik pelanggan.

## 6.4 Foreign key

Foreign key menghubungkan satu tabel dengan tabel lain.

Contoh:

```sql
FOREIGN KEY (id_pelanggan)
REFERENCES pelanggan(id_pelanggan)
```

Artinya nilai `id_pelanggan` pada tabel yang memiliki foreign key harus merujuk pada pelanggan yang tersedia di tabel `pelanggan`.

## 6.5 Relasi utama

```text
pelanggan
   |
   | satu pelanggan dapat memiliki banyak pesanan
   v
pesanan
   |
   +---- detail_pesanan ---- layanan
   |
   +---- pembayaran
   |
   +---- proses_cucian ---- mesin
                  |
                  +-------- petugas
                  |
                  +---- pemakaian_bahan ---- bahan

petugas
   |
   +---- pengguna
```

Relasi sebenarnya mengikuti foreign key yang ditentukan di `db_laundry.sql`. Satu pesanan dapat memiliki beberapa rincian layanan, pembayaran, dan proses cucian.

## 6.6 SQL yang perlu dipahami

### Membaca data — SELECT

```sql
SELECT * FROM layanan;
```

Mengambil semua kolom dari tabel `layanan`.

### Menyaring data — WHERE

```sql
SELECT * FROM layanan
WHERE status_aktif = 1;
```

Mengambil layanan yang aktif.

### Mengurutkan — ORDER BY

```sql
SELECT * FROM layanan
ORDER BY id_layanan;
```

Mengurutkan hasil berdasarkan ID layanan.

### Menambah data — INSERT

```sql
INSERT INTO pelanggan
(id_pelanggan, nama_pelanggan, no_hp, tanggal_daftar)
VALUES ('C010', 'Contoh Pelanggan', '081234567890', CURDATE());
```

### Mengubah data — UPDATE

```sql
UPDATE layanan
SET harga = 8500
WHERE id_layanan = 'L02';
```

### Menghapus data — DELETE

```sql
DELETE FROM pelanggan
WHERE id_pelanggan = 'C010';
```

Perintah UPDATE dan DELETE harus memiliki kondisi yang tepat. Tanpa `WHERE`, banyak atau seluruh baris dapat terkena perubahan.

## 6.7 JOIN

JOIN menggabungkan data dari beberapa tabel yang saling berhubungan.

Contoh konseptual:

```sql
SELECT pesanan.no_nota, pelanggan.nama_pelanggan
FROM pesanan
JOIN pelanggan
    ON pesanan.id_pelanggan = pelanggan.id_pelanggan;
```

Hasilnya menggabungkan nomor nota dari pesanan dan nama dari pelanggan.

## Ringkasan tahap 6

Database menyimpan data. SQL mengambil dan mengubah data. Primary key mengidentifikasi baris, sedangkan foreign key menjaga hubungan antar tabel.

---

# Tahap 7 — Koneksi PHP ke MySQL dengan PDO

## Tujuan

Memahami bagaimana PHP berbicara dengan database dan bagaimana proyek mencegah query yang tidak aman.

## 7.1 Apa itu PDO?

PDO (*PHP Data Objects*) adalah fasilitas PHP untuk mengakses database. Proyek menggunakan PDO agar query dapat disiapkan dan parameter dapat diikat dengan aman.

File utama:

```text
includes/Database.php
```

## 7.2 Konfigurasi database

Pada `config/config.php`, proyek menetapkan:

```php
const DB_HOST = 'localhost';
const DB_NAME = 'db_laundry';
const DB_USER = 'root';
const DB_PASS = '';
```

Arti konstanta:

- `DB_HOST`: alamat server database.
- `DB_NAME`: nama database.
- `DB_USER`: akun database.
- `DB_PASS`: kata sandi akun database.

Nilai tersebut adalah konfigurasi proyek yang saat ini digunakan. Jangan mengubahnya tanpa alasan jika aplikasi sudah berjalan.

## 7.3 Membuat koneksi PDO

Bagian inti pada `Database.php`:

```php
$this->_pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS
);
```

Penjelasan:

1. `new PDO(...)` membuat objek koneksi database.
2. `mysql:` menunjukkan driver database MySQL.
3. `host` mengambil alamat dari `DB_HOST`.
4. `dbname` mengambil nama database dari `DB_NAME`.
5. `charset=utf8mb4` menentukan encoding agar teks Unicode dapat disimpan dengan baik.
6. Argumen kedua dan ketiga adalah username dan password database.

## 7.4 Prepared statement

Contoh pola query pada proyek:

```php
$pernyataan = $this->_pdo->prepare($perintahSql);
$pernyataan->execute($bindValue);
```

`prepare()` menyiapkan query. `execute()` menjalankannya dengan nilai parameter.

Contoh pemanggilan:

```php
$db->satu(
    'SELECT * FROM layanan WHERE id_layanan = ?',
    [$idLayanan]
);
```

Tanda `?` adalah tempat parameter. Nilai `$idLayanan` dikirim terpisah melalui array.

Pemisahan query dan nilai membantu mencegah SQL Injection ketika parameter digunakan dengan benar.

## 7.5 Method pembantu pada Database

| Method | Kegunaan |
|---|---|
| `getInstance()` | Mendapatkan satu objek koneksi Database. |
| `runQuery()` | Menyiapkan dan menjalankan query. |
| `semua()` | Mengambil semua baris hasil query. |
| `satu()` | Mengambil satu baris hasil query. |
| `nilai()` | Mengambil satu nilai dari kolom pertama hasil query. |
| `mulaiTransaksi()` | Memulai transaksi database. |
| `simpanTransaksi()` | Menyimpan transaksi dengan commit. |
| `batalTransaksi()` | Membatalkan transaksi dengan rollback. |
| `idTerakhir()` | Mengambil ID auto-increment terakhir. |
| `idBerikut()` | Membuat ID berikutnya berdasarkan awalan dan nomor terbesar. |

## 7.6 Singleton

Pada proyek, constructor `Database` dibuat `private` dan objek disimpan dalam properti static `$_instance`.

Konsep ini disebut Singleton: aplikasi menggunakan satu instance objek Database yang sama ketika memanggil `Database::getInstance()`.

Alur:

```text
Database::getInstance()
        |
        v
Apakah instance sudah ada?
        |
   +----+----+
   |         |
  Tidak     Ya
   |         |
buat objek  gunakan objek
   |         |
   +----+----+
        |
        v
 kembalikan instance
```

## Ringkasan tahap 7

PDO menjadi penghubung PHP dan MySQL. `prepare()` dan `execute()` digunakan untuk menjalankan query dengan parameter. Kelas `Database` mengumpulkan proses database agar halaman lain tidak perlu membuat koneksi sendiri.

---

# Tahap 8 — Memahami `init.php`, Konfigurasi, Autoload, dan Layout

## Tujuan

Memahami file yang disiapkan lebih dahulu sebelum halaman aplikasi menjalankan logika utamanya.

## 8.1 `config/config.php`

File ini menyimpan konstanta konfigurasi aplikasi, seperti koneksi database, nama aplikasi, alamat outlet, jam operasional, dan zona waktu.

Contoh:

```php
const APP_NAME = 'Ating Laundry';
date_default_timezone_set('Asia/Makassar');
```

`const` membuat konstanta. Zona waktu mengatur acuan waktu yang digunakan fungsi tanggal dan waktu PHP.

## 8.2 `includes/init.php`

Hampir semua halaman memerlukan file inisialisasi ini. Di dalamnya terdapat beberapa proses penting:

1. Memulai session jika belum aktif.
2. Mengatur cookie session.
3. Memuat konfigurasi.
4. Menentukan `BASE_URL`.
5. Mendaftarkan autoloader class.
6. Menentukan penanganan exception.
7. Memuat helpers dan layout.

## 8.3 `require_once`

Contoh:

```php
require_once __DIR__ . '/../config/config.php';
```

- `require_once` memuat file yang dibutuhkan dan mencegah file yang sama dimuat berulang.
- `__DIR__` adalah konstanta PHP yang berisi direktori file saat ini.
- `../` berarti naik satu tingkat folder.

## 8.4 Session pada init

Proyek memeriksa:

```php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
```

Session hanya dimulai jika belum aktif. Sebelum itu, proyek mengatur opsi cookie seperti `httponly` dan `samesite`.

## 8.5 Autoload class

Proyek mendaftarkan fungsi autoload menggunakan `spl_autoload_register()`.

Tujuannya: ketika PHP membutuhkan class, sistem mencoba menemukan file class tersebut di folder yang telah ditentukan. Dengan begitu, halaman tidak perlu menulis `require` satu per satu untuk setiap class.

Folder pencarian proyek mencakup:

- `includes/`
- `includes/master/`

## 8.6 Exception handler

Exception adalah kondisi kesalahan yang dilempar oleh program. `set_exception_handler()` memasang penanganan untuk exception yang tidak ditangani di tempat lain.

Pada proyek:

- Pesan kesalahan dicatat ke log.
- Status HTTP diatur menjadi 500.
- `AplikasiException` dapat menampilkan pesan yang memang disiapkan untuk pengguna.
- Kesalahan umum menampilkan pesan umum agar detail internal tidak dibocorkan.

## 8.7 `helpers.php`

File ini berisi fungsi umum yang dipakai berulang, misalnya:

- `e()` untuk mengamankan output HTML.
- `url()` untuk membentuk URL aplikasi.
- `asset()` untuk alamat file asset.
- `redirect()` untuk mengarahkan halaman.
- `flash()` dan `flash_show()` untuk pesan sementara.
- `csrf_token()`, `csrf_field()`, dan `csrf_check()` untuk perlindungan CSRF.
- `rupiah()` untuk format uang.
- `tgl()` untuk format tanggal.
- `normalize_hp()` untuk normalisasi nomor telepon.

## 8.8 `layout.php`

File ini menyediakan kerangka tampilan yang digunakan ulang, termasuk fungsi header dan footer untuk halaman publik serta bagian layout admin.

## Alur saat halaman memanggil init

```text
Halaman PHP dibuka
       |
       v
require_once includes/init.php
       |
       +--> session disiapkan
       +--> config dimuat
       +--> BASE_URL ditentukan
       +--> autoload class disiapkan
       +--> exception handler dipasang
       +--> helpers dimuat
       +--> layout dimuat
       |
       v
Halaman melanjutkan prosesnya
```

## Ringkasan tahap 8

`init.php` adalah gerbang persiapan aplikasi. File konfigurasi, helper, layout, dan autoload membuat halaman-halaman dapat menggunakan fasilitas bersama dengan konsisten.

---

# Tahap 9 — Pemrograman Berorientasi Objek (OOP)

## Tujuan

Memahami class, object, property, method, constructor, visibility, static, inheritance, abstract class, dan polymorphism yang digunakan proyek.

## 9.1 Class dan object

Class adalah cetak biru. Object adalah hasil nyata yang dibuat berdasarkan class.

Contoh sederhana:

```php
class Pelanggan
{
    public $nama;

    public function sapa()
    {
        return 'Halo, ' . $this->nama;
    }
}
```

Object:

```php
$pelanggan = new Pelanggan();
$pelanggan->nama = 'Andi';
```

`new` membuat object. `->` mengakses property atau method dari object.

## 9.2 Property dan method

- Property adalah data yang dimiliki object.
- Method adalah fungsi yang dimiliki class.

Dalam konteks laundry, object pesanan dapat memiliki nomor nota dan total biaya, serta method untuk menghitung atau mengelola proses pesanan.

## 9.3 Visibility

| Kata kunci | Arti |
|---|---|
| `public` | Dapat diakses dari luar class. |
| `protected` | Dapat diakses class itu dan class turunannya. |
| `private` | Hanya dapat diakses dari dalam class yang mendefinisikannya. |

Visibility membantu menjaga agar data internal tidak diubah sembarangan.

## 9.4 `$this`

`$this` merujuk pada object yang sedang menjalankan method.

```php
$this->nama
```

Artinya property `nama` milik object saat ini.

## 9.5 Constructor

Constructor adalah method khusus `__construct()` yang dijalankan ketika object dibuat.

Pada `Database.php`, constructor digunakan untuk membuat koneksi PDO.

## 9.6 Static

Anggota `static` dimiliki class, bukan satu object tertentu.

Contoh proyek:

```php
Database::getInstance();
```

Operator `::` digunakan untuk mengakses anggota static atau konstanta class.

## 9.7 Inheritance

Inheritance adalah pewarisan. Class turunan dapat mewarisi property dan method dari class induk.

Pada proyek, `includes/master/Master.php` menjadi abstract class induk bagi class master seperti:

- `PelangganMaster`
- `LayananMaster`
- `PetugasMaster`
- `MesinMaster`
- `BahanMaster`
- `ProsesCucianMaster`
- `PembayaranMaster`
- `PemakaianBahanMaster`
- `PenggunaMaster`

## 9.8 Abstract class

Abstract class adalah class dasar yang tidak dibuat menjadi object secara langsung. Class ini menyediakan struktur atau aturan bagi class turunannya.

## 9.9 Polymorphism dan overriding

Overriding terjadi ketika class turunan menyediakan implementasi method yang diwarisi dengan perilaku yang disesuaikan.

Polymorphism memungkinkan kode menggunakan tipe dasar atau pola method yang sama, sementara class turunan dapat memiliki perilaku khusus.

## 9.10 Mengapa proyek menggunakan OOP?

Karena sistem memiliki banyak bagian dengan tanggung jawab berbeda. Class `Pesanan` mengurus aturan pesanan, `Auth` mengurus autentikasi, `Database` mengurus akses database, dan class master mengurus jenis data tertentu.

## Ringkasan tahap 9

OOP membantu memisahkan tanggung jawab. Class menjadi cetak biru, object menjadi wujudnya, method menjalankan perilaku, dan inheritance membantu menggunakan kembali struktur kode.

---

# Tahap 10 — Class Bisnis: Pesanan dan Pelanggan

## Tujuan

Memahami pemisahan antara halaman yang menerima permintaan dan class yang menjalankan aturan bisnis.

## 10.1 Apa itu aturan bisnis?

Aturan bisnis adalah ketentuan yang harus dipatuhi aplikasi. Contohnya:

- Pelanggan publik tidak harus memiliki akun.
- Pesanan publik memiliki `id_petugas` bernilai `NULL`.
- Nomor nota dibuat dengan format tertentu.
- Harga pada detail pesanan disimpan sebagai snapshot ketika pesanan dibuat.
- Pesanan yang sudah memiliki pembayaran atau proses cucian tidak boleh dihapus.

Aturan ini lebih dari sekadar tampilan. Aturan harus dijalankan oleh logika aplikasi.

## 10.2 `includes/Pesanan.php`

Class `Pesanan` menangani logika terkait pesanan. Di dalamnya terdapat konstanta status dan proses bisnis pesanan.

Status yang digunakan:

```text
diterima
diproses
selesai
diambil
```

Class ini menjadi salah satu pusat penting untuk memahami bagaimana pesanan dibuat, dihitung, diperbarui, dan diperiksa.

## 10.3 `includes/Pelanggan.php`

Class `Pelanggan` menangani logika data pelanggan, terpisah dari kode tampilan halaman.

## 10.4 Kenapa tidak semua kode ditulis di `pesan.php`?

Jika seluruh kode ditumpuk dalam satu file, halaman menjadi sulit dibaca dan dipelihara. Dengan class bisnis:

- Halaman menangani request dan tampilan.
- Class bisnis menangani aturan aplikasi.
- Class Database menangani komunikasi SQL.

## 10.5 Alur umum pembuatan pesanan

```text
Pelanggan mengirim formulir
          |
          v
pesan.php menerima data
          |
          v
Input dibaca dan divalidasi
          |
          v
Aturan bisnis pesanan dijalankan
          |
          v
Class Pesanan / Pelanggan digunakan
          |
          v
Database menyimpan data
          |
          v
Pengguna diarahkan ke halaman hasil
```

Rincian urutan dan method yang tepat akan dibedah saat membaca isi file `Pesanan.php` dan `pesan.php` baris demi baris.

## Ringkasan tahap 10

Halaman dan aturan bisnis adalah dua tanggung jawab berbeda. Pemisahan ini membuat aplikasi lebih teratur dan aturan dapat digunakan dari lebih dari satu halaman.

---

# Tahap 11 — Membaca Alur Halaman Publik

## Tujuan

Memahami perjalanan pelanggan dari membuka halaman utama sampai membuat dan mengecek pesanan.

## 11.1 `index.php` — Beranda

File ini melakukan beberapa hal:

1. Memuat `includes/init.php`.
2. Mendapatkan koneksi melalui `Database::getInstance()`.
3. Mengambil layanan aktif dari tabel `layanan`.
4. Menyiapkan deskripsi layanan.
5. Memilih gambar layanan melalui `gambar_layanan()`.
6. Memanggil `public_header()`.
7. Menampilkan bagian-bagian halaman.
8. Menutup halaman dengan `public_footer()`.

Query layanan pada sumber proyek:

```php
$layanan = $db->semua(
    'SELECT * FROM layanan WHERE status_aktif = 1 ORDER BY id_layanan'
);
```

Penjelasan:

- `SELECT *` meminta seluruh kolom.
- `FROM layanan` mengambil dari tabel layanan.
- `WHERE status_aktif = 1` hanya mengambil layanan aktif.
- `ORDER BY id_layanan` mengurutkan hasil.
- `semua()` mengambil semua baris hasil query.

## 11.2 Menampilkan data dengan `foreach`

Pada beranda, data layanan diulang:

```php
foreach ($layanan as $l):
```

Setiap putaran mewakili satu layanan. Data seperti nama, harga, satuan, dan estimasi diambil dari elemen array `$l`.

Contoh akses array:

```php
$l['nama_layanan']
$l['harga']
$l['satuan']
```

Nama di dalam tanda kurung siku adalah kunci kolom hasil query.

## 11.3 Operator null coalescing

Kode proyek menggunakan pola:

```php
$ket = $deskripsi[$l['nama_layanan']]
    ?? 'Estimasi ' . $l['estimasi_durasi_jam'] . ' jam.';
```

Jika deskripsi untuk nama layanan ditemukan, deskripsi tersebut dipakai. Jika tidak, PHP menggunakan teks estimasi sebagai nilai cadangan.

## 11.4 `pesan.php` — Formulir pesanan

File ini menjadi bagian alur pemesanan publik. Materi yang akan dibedah mencakup:

- Cara halaman menerima request.
- Cara layanan dibaca dari database.
- Cara formulir mengirim data.
- Cara PHP membaca input.
- Cara data diperiksa.
- Cara pesanan diproses dan disimpan.

## 11.5 `sukses.php` — Hasil pemesanan

Halaman ini menampilkan hasil setelah proses pemesanan. Halaman hasil membantu pelanggan mengetahui informasi pesanan yang berhasil dibuat.

## 11.6 `cek.php` — Pengecekan pesanan

README proyek menyatakan pengecekan dilakukan menggunakan nomor nota dan nomor HP. Informasi yang ditampilkan dibatasi pada status dan estimasi pesanan.

## Alur pelanggan

```text
index.php
   |
   v
Melihat layanan
   |
   v
pesan.php
   |
   v
Mengirim data pesanan
   |
   v
PHP memproses dan menyimpan
   |
   v
sukses.php
   |
   v
cek.php
   |
   v
Melihat status dan estimasi
```

## Ringkasan tahap 11

Halaman publik membentuk perjalanan pelanggan. Beranda membaca layanan, formulir menerima data pesanan, halaman sukses memberi konfirmasi, dan halaman cek menampilkan perkembangan pesanan.

---

# Tahap 12 — Login, Session, dan Hak Akses

## Tujuan

Memahami bagaimana admin dan petugas masuk serta bagaimana aplikasi membedakan hak akses.

## 12.1 File yang terlibat

- `admin/login.php`
- `admin/logout.php`
- `includes/Auth.php`
- `includes/init.php`
- `includes/helpers.php`

## 12.2 Password hash

Password tidak seharusnya disimpan sebagai teks biasa. Proyek menggunakan `password_hash()` untuk menghasilkan hash dan `password_verify()` untuk memeriksa password saat login.

Hash bukan password asli yang dapat ditampilkan kembali. Saat login, aplikasi membandingkan password yang dimasukkan dengan hash tersimpan menggunakan fungsi verifikasi.

## 12.3 Alur login pada `Auth::login()`

Secara umum:

1. Mengambil objek Database.
2. Mencari akun aktif berdasarkan username.
3. Mengambil informasi petugas melalui `LEFT JOIN`.
4. Memeriksa apakah akun ditemukan.
5. Memverifikasi password.
6. Jika gagal, mengembalikan `false`.
7. Jika berhasil, mengganti ID session.
8. Menyimpan informasi akun ke `$_SESSION['user']`.
9. Mengembalikan `true`.

## 12.4 Mengapa `session_regenerate_id(true)`?

Fungsi ini mengganti ID session setelah autentikasi berhasil. Tujuannya membantu mengurangi risiko session fixation.

## 12.5 Role

Proyek memiliki dua role:

- `admin`
- `petugas`

`Auth::isAdmin()` memeriksa role akun yang sedang login. `Auth::require()` memastikan pengguna sudah login. `Auth::requireAdmin()` memastikan pengguna login dan memiliki role admin.

## 12.6 Logout

`Auth::logout()` mengosongkan data session dan menghancurkan session.

## Alur login

```text
Pengguna membuka login.php
          |
          v
Mengirim username + password
          |
          v
Auth::login()
          |
          v
Cari akun aktif di database
          |
          v
password_verify()
          |
     +----+----+
     |         |
   Gagal     Berhasil
     |         |
 login gagal  session disiapkan
               |
               v
          masuk dashboard
```

## Ringkasan tahap 12

Autentikasi memastikan siapa pengguna. Otorisasi menentukan apa yang boleh dilakukan pengguna tersebut. Keduanya berbeda: sudah login belum tentu memiliki hak admin.

---

# Tahap 13 — CRUD dan Data Master dengan Inheritance

## Tujuan

Memahami proses Create, Read, Update, Delete serta bagaimana modul data master dibangun.

## 13.1 Arti CRUD

| Operasi | Arti | Contoh di Ating Laundry |
|---|---|---|
| Create | Membuat data | Menambah layanan atau pelanggan |
| Read | Membaca data | Menampilkan daftar layanan |
| Update | Mengubah data | Mengubah harga layanan |
| Delete | Menghapus data | Menghapus data yang memenuhi aturan |

CRUD merupakan pola dasar pengelolaan data aplikasi.

## 13.2 File pengelolaan master

Halaman utama:

```text
admin/master.php
```

Class pendukung berada di:

```text
includes/master/
```

Class induk:

```text
Master.php
```

Class turunan antara lain `LayananMaster.php`, `PelangganMaster.php`, `PetugasMaster.php`, `MesinMaster.php`, `BahanMaster.php`, dan class master lainnya.

## 13.3 Mengapa ada class induk?

Banyak tabel master memiliki pola pengelolaan yang mirip. Class induk dapat menyediakan perilaku umum, sedangkan class turunan menetapkan detail sesuai jenis data.

Contoh konseptual:

```text
             Master (induk)
                  |
       +----------+----------+
       |          |          |
 LayananMaster PelangganMaster BahanMaster
```

Diagram ini menunjukkan pewarisan class, bukan hubungan tabel database.

## 13.4 Alur CRUD secara umum

```text
Halaman admin/master.php
          |
          v
Menentukan jenis master
          |
          v
Menggunakan class master terkait
          |
          v
Membaca / memvalidasi input
          |
          v
Menjalankan query database
          |
          v
Menampilkan hasil atau pesan
```

## Ringkasan tahap 13

CRUD adalah pola pengelolaan data. Class master memisahkan aturan masing-masing jenis data, sedangkan halaman admin mengatur interaksi pengguna.

---

# Tahap 14 — Validasi Input dan Keamanan Aplikasi

## Tujuan

Memahami bagaimana aplikasi melindungi data, memeriksa input, dan mengurangi risiko serangan umum.

## 14.1 Mengapa input harus divalidasi?

Data dari browser dapat salah, kosong, tidak sesuai format, atau sengaja dimanipulasi. Karena itu, server harus memeriksa data sebelum memprosesnya.

Validasi di browser saja tidak cukup karena request dapat dikirim tanpa melalui tampilan formulir.

## 14.2 `Input.php`

File ini membantu membaca input formulir dengan cara yang terpusat.

## 14.3 `Validate.php`

File ini berisi aturan validasi per field. Aturan yang tersedia di kode mencakup pemeriksaan seperti:

- `required`
- `min`
- `max`
- `numeric`
- `min_value`
- `max_value`
- `in`
- `matches`
- `regexp`
- `date`
- `datetime`
- `hp`
- `unique`

Nama aturan menjelaskan jenis pemeriksaan. Misalnya `numeric` memeriksa apakah nilai berupa angka, sedangkan `hp` memeriksa format nomor telepon melalui fungsi normalisasi.

## 14.4 Escape output dengan `e()`

Fungsi proyek:

```php
function e($nilai)
{
    return htmlspecialchars(
        (string) $nilai,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}
```

Tujuannya mengubah karakter khusus agar data yang ditampilkan tidak diperlakukan browser sebagai markup atau script HTML.

Contoh pemakaian:

```php
<?= e($namaPelanggan) ?>
```

Data dari pengguna sebaiknya di-escape saat dimasukkan ke konteks HTML.

## 14.5 SQL Injection

SQL Injection terjadi ketika input tidak tepercaya memengaruhi struktur query SQL.

Pola prepared statement proyek memisahkan query dari nilai parameter:

```php
$db->satu(
    'SELECT * FROM pelanggan WHERE no_hp = ?',
    [$nomorHp]
);
```

Nilai nomor HP dikirim sebagai parameter, bukan ditempel langsung ke teks query.

## 14.6 CSRF

CSRF (*Cross-Site Request Forgery*) adalah serangan yang mencoba membuat browser pengguna mengirim permintaan tanpa persetujuan yang semestinya.

Proyek menyediakan:

- `csrf_token()` untuk membuat token.
- `csrf_field()` untuk memasukkan token ke formulir.
- `csrf_check()` untuk memeriksa token saat request diproses.

## 14.7 Pembatasan percobaan

Proyek memiliki fungsi `percobaan_penuh()`, `percobaan_catat()`, dan `percobaan_reset()` untuk membatasi percobaan login atau pengecekan pesanan.

## 14.8 Validasi bukan sanitasi, dan keduanya bukan otorisasi

- **Validasi:** memeriksa apakah data sesuai aturan.
- **Escape output:** membuat data aman ketika ditampilkan dalam konteks tertentu.
- **Prepared statement:** memisahkan nilai dari struktur query SQL.
- **Otorisasi:** memeriksa apakah pengguna berhak melakukan tindakan.

Keempatnya menyelesaikan masalah yang berbeda dan tidak saling menggantikan.

## Ringkasan tahap 14

Keamanan harus diterapkan pada beberapa lapisan. Aplikasi memeriksa input, mengamankan query, meng-escape output, melindungi formulir, dan memeriksa hak akses.

---

# Tahap 15 — Transaksi Database dan Aturan Bisnis Lanjutan

## Tujuan

Memahami operasi yang melibatkan beberapa perubahan data dan harus tetap konsisten.

## 15.1 Apa itu transaksi?

Transaksi adalah sekumpulan operasi database yang diperlakukan sebagai satu kesatuan.

Contoh konsep: pencatatan pemakaian bahan dapat melibatkan penyimpanan data pemakaian dan pengurangan stok bahan. Jika salah satu langkah gagal, aplikasi perlu membatalkan perubahan terkait agar data tidak menjadi tidak konsisten.

## 15.2 Method transaksi pada Database

```php
$db->mulaiTransaksi();
// beberapa operasi database
$db->simpanTransaksi();
```

Jika terjadi kegagalan sebelum transaksi disimpan:

```php
$db->batalTransaksi();
```

- `beginTransaction()` memulai transaksi.
- `commit()` menyimpan perubahan.
- `rollBack()` membatalkan perubahan yang belum di-commit.

## 15.3 Aturan bisnis penting dalam proyek

Menurut dokumentasi proyek:

1. Pembayaran tidak boleh melebihi tagihan.
2. Stok bahan otomatis berkurang atau dikembalikan ketika pemakaian dicatat, diubah, atau dihapus.
3. Pesanan yang sudah memiliki pembayaran atau proses cucian tidak dapat dihapus; statusnya perlu diubah.
4. Harga pada `detail_pesanan` merupakan snapshot harga ketika pesanan dibuat.
5. Pesanan publik dapat memiliki `id_petugas = NULL`, sedangkan pesanan dari admin wajib memiliki petugas.

## 15.4 Mengapa snapshot harga diperlukan?

Misalnya harga layanan berubah setelah pesanan dibuat. Tagihan pesanan lama seharusnya tetap mengacu pada harga saat transaksi dibuat, bukan otomatis berubah mengikuti harga terbaru. Karena itu, harga satuan disimpan pada detail pesanan.

## Ringkasan tahap 15

Transaksi menjaga konsistensi beberapa operasi. Aturan bisnis menjaga agar data laundry tetap masuk akal, bukan sekadar lolos dari kesalahan sintaks.

---

# Tahap 16 — Memahami Modul Pesanan Admin

## Tujuan

Memahami alur pengelolaan pesanan oleh admin dan petugas.

## File utama

- `admin/pesanan.php`
- `admin/pesanan_detail.php`
- `admin/pesanan_form.php`
- `includes/Pesanan.php`
- `includes/Database.php`
- `includes/Validate.php`
- `includes/Auth.php`

## 16.1 Daftar pesanan

`admin/pesanan.php` berfungsi sebagai halaman daftar pesanan. Materi pembacaan akan membahas query daftar, filter, status, dan tautan menuju detail.

## 16.2 Detail pesanan

`admin/pesanan_detail.php` menampilkan informasi lebih lengkap tentang satu pesanan. Konsep pentingnya adalah mengambil satu pesanan berdasarkan identitasnya dan menghubungkannya dengan data pelanggan, rincian layanan, pembayaran, dan proses.

## 16.3 Form pesanan

`admin/pesanan_form.php` digunakan untuk proses tambah atau edit pesanan. File ini juga memuat satu-satunya JavaScript yang disebut README proyek, yaitu untuk tombol tambah layanan dan perkiraan total.

## 16.4 Status pesanan

Status pada sistem:

```text
diterima -> diproses -> selesai -> diambil
```

Status merepresentasikan tahapan operasional. Perubahan status harus mengikuti aturan aplikasi.

## Ringkasan tahap 16

Modul pesanan admin adalah pusat operasional transaksi. Daftar menampilkan banyak pesanan, detail menampilkan satu pesanan secara lengkap, dan form menangani input atau perubahan data.

---

# Tahap 17 — Pembayaran, Proses Cucian, Mesin, dan Stok Bahan

## Tujuan

Memahami hubungan antara pesanan dan kegiatan operasional laundry.

## 17.1 Pembayaran

Tabel `pembayaran` menyimpan:

- ID pembayaran.
- ID pesanan.
- Tanggal pembayaran.
- Jumlah pembayaran.
- Metode pembayaran.
- Jenis pembayaran.

Metode pembayaran yang didefinisikan pada database adalah `tunai`, `transfer`, dan `QRIS`. Jenis pembayaran yang didefinisikan adalah `DP`, `cicilan`, dan `pelunasan`.

## 17.2 Proses cucian

Tabel `proses_cucian` menghubungkan pesanan, mesin, dan petugas. Tahap yang didefinisikan adalah `cuci` dan `kering`.

Data dapat mencatat berat yang dimuat, waktu mulai, dan waktu selesai.

## 17.3 Mesin

Tabel `mesin` menyimpan nama mesin, jenis mesin, kapasitas, dan status mesin. Status yang didefinisikan adalah `tersedia`, `dipakai`, dan `rusak`.

## 17.4 Bahan dan pemakaian bahan

- `bahan` menyimpan stok bahan.
- `pemakaian_bahan` menghubungkan proses cucian dengan bahan yang digunakan.

Ketika pemakaian dicatat, diubah, atau dihapus, aturan aplikasi menyesuaikan stok. Bagian ini penting untuk memahami konsistensi data.

## Hubungan operasional

```text
Pesanan
   |
   v
Proses cucian
   |
   +---- Mesin
   |
   +---- Petugas
   |
   +---- Pemakaian bahan
              |
              v
            Bahan
```

Pembayaran berhubungan langsung dengan pesanan, tetapi bukan bagian dari alur fisik mesin.

## Ringkasan tahap 17

Sistem tidak hanya mencatat pesanan. Sistem juga mencatat pembayaran dan proses operasional yang terjadi untuk menyelesaikan pesanan tersebut.

---

# Tahap 18 — Dashboard, Laporan, dan Pengolahan Data

## Tujuan

Memahami bagaimana data transaksi diubah menjadi informasi yang membantu pengelola.

## File utama

- `admin/index.php`
- `admin/laporan.php`

## 18.1 Dashboard

Dashboard menampilkan ringkasan informasi. Umumnya, halaman ringkasan menggunakan query agregasi atau query yang menghitung jumlah dan total tertentu.

## 18.2 Laporan

README proyek menyebut laporan mencakup:

- Rekap pembayaran.
- Layanan terlaris.
- Pesanan yang belum diambil.
- Pesanan yang belum lunas.
- Stok yang menipis.

## 18.3 Konsep SQL yang perlu dipahami

| Konsep | Kegunaan |
|---|---|
| `COUNT()` | Menghitung jumlah baris. |
| `SUM()` | Menjumlahkan nilai. |
| `AVG()` | Menghitung rata-rata. |
| `GROUP BY` | Mengelompokkan hasil. |
| `HAVING` | Menyaring hasil pengelompokan. |
| `JOIN` | Menggabungkan tabel terkait. |
| `ORDER BY` | Mengurutkan hasil. |
| `LIMIT` | Membatasi jumlah hasil. |

## 18.4 Contoh konseptual

```sql
SELECT metode_bayar, SUM(jumlah_bayar) AS total
FROM pembayaran
GROUP BY metode_bayar;
```

Query tersebut mengelompokkan pembayaran berdasarkan metode dan menjumlahkan pembayaran di setiap kelompok.

## Ringkasan tahap 18

Dashboard dan laporan mengubah data mentah menjadi informasi. Untuk memahami modul ini, perlu memahami SELECT, JOIN, fungsi agregat, dan GROUP BY.

---

# Tahap 19 — JavaScript dalam Proyek

## Tujuan

Memahami batas penggunaan JavaScript di Ating Laundry dan perbedaannya dengan PHP.

## 19.1 JavaScript berjalan di mana?

JavaScript pada halaman web umumnya berjalan di browser. PHP berjalan di server. Keduanya dapat bekerja sama, tetapi tempat eksekusinya berbeda.

## 19.2 Penggunaan di proyek

README proyek menyatakan JavaScript digunakan secara terbatas pada `admin/pesanan_form.php`, untuk:

- Tombol `+ Tambah layanan`.
- Perkiraan total pesanan.

Artinya, JavaScript membantu interaksi tampilan formulir. Perhitungan yang tampil di browser tidak boleh dianggap sebagai pengganti validasi dan perhitungan akhir di server.

## 19.3 Alur interaksi

```text
Admin mengubah pilihan layanan atau jumlah
              |
              v
JavaScript membaca nilai form
              |
              v
JavaScript memperbarui perkiraan tampilan
              |
              v
Admin mengirim form
              |
              v
PHP memvalidasi dan memproses data di server
```

## Ringkasan tahap 19

JavaScript memperkaya interaksi browser. PHP tetap bertanggung jawab memproses data di server dan database menjadi sumber penyimpanan.

---

# Tahap 20 — Menelusuri Satu Fitur dari Awal sampai Akhir

## Tujuan

Menggabungkan semua pengetahuan dengan menelusuri satu fitur secara menyeluruh.

Fitur yang paling baik untuk memahami keseluruhan sistem adalah **pembuatan pesanan publik**.

## 20.1 Urutan penelusuran

1. Browser membuka halaman beranda.
2. `index.php` memuat `includes/init.php`.
3. `init.php` memuat konfigurasi, helper, layout, dan autoload.
4. `index.php` meminta layanan aktif melalui `Database`.
5. `Database` menjalankan query menggunakan PDO.
6. PHP menampilkan layanan sebagai HTML.
7. Pelanggan membuka `pesan.php`.
8. Browser mengirim formulir.
9. PHP membaca input.
10. Input diperiksa melalui aturan validasi.
11. Aturan bisnis pelanggan dan pesanan dijalankan.
12. Database menyimpan data pesanan dan detailnya.
13. Aplikasi mengarahkan pelanggan ke halaman hasil.
14. Pelanggan dapat menggunakan `cek.php` untuk melihat status dan estimasi.

## 20.2 Cara berpikir ketika membaca kode

Saat menemukan satu baris kode, tanyakan:

- File ini sedang menjalankan tanggung jawab apa?
- Nilai ini berasal dari mana?
- Tipe data variabel ini apa?
- Fungsi atau method ini menerima parameter apa?
- Nilai apa yang dikembalikan?
- Apakah kode ini mengubah database?
- Apakah kode ini hanya menampilkan HTML?
- File atau class mana yang dipanggil berikutnya?
- Apa yang terjadi jika kondisi benar?
- Apa yang terjadi jika kondisi salah atau data tidak ditemukan?

## Ringkasan tahap 20

Memahami satu fitur dari awal sampai akhir adalah cara terbaik untuk melihat hubungan HTML, PHP, class, SQL, database, session, dan browser sebagai satu sistem.

---

# Tahap 21 — Peta Pembacaan File Secara Berurutan

Urutan berikut disarankan agar materi tidak meloncat-loncat.

| Urutan | File | Fokus pembelajaran |
|---:|---|---|
| 1 | `config/config.php` | Konstanta dan konfigurasi |
| 2 | `includes/init.php` | Session, require, autoload, exception |
| 3 | `includes/helpers.php` | Function, string, array, keamanan output |
| 4 | `includes/layout.php` | Function dan struktur HTML berulang |
| 5 | `includes/Database.php` | Class, PDO, Singleton, prepared statement |
| 6 | `index.php` | PHP + HTML, query, array, foreach, function |
| 7 | `includes/Input.php` | Membaca input |
| 8 | `includes/Validate.php` | Validasi dan percabangan |
| 9 | `includes/Pelanggan.php` | Class dan aturan pelanggan |
| 10 | `includes/Pesanan.php` | Aturan bisnis pesanan |
| 11 | `pesan.php` | Alur pembuatan pesanan publik |
| 12 | `sukses.php` | Hasil pemesanan |
| 13 | `cek.php` | Pengecekan pesanan |
| 14 | `includes/Auth.php` | Login, password hash, session, role |
| 15 | `admin/login.php` | Form login |
| 16 | `admin/index.php` | Dashboard admin |
| 17 | `includes/master/Master.php` | Abstract class dan inheritance |
| 18 | `includes/master/*Master.php` | Class turunan dan overriding |
| 19 | `admin/master.php` | Pengelolaan data master |
| 20 | `admin/pesanan.php` | Daftar pesanan |
| 21 | `admin/pesanan_detail.php` | Detail transaksi |
| 22 | `admin/pesanan_form.php` | Form, validasi, JavaScript |
| 23 | `admin/laporan.php` | Query laporan dan agregasi |
| 24 | `admin/logout.php` | Pengakhiran session |
| 25 | `database/db_laundry.sql` | Tabel, relasi, constraint, dan data awal |
| 26 | `assets/style.css` | Selector, layout, responsif |
| 27 | `.htaccess` | Aturan akses server web |

`database/db_laundry.sql` dapat dipelajari lebih awal ketika masuk tahap database. Urutan tabel di atas adalah urutan pembelajaran kode aplikasi, bukan urutan wajib file dijalankan.

---

# Tahap 22 — Glosarium Istilah Pemrograman

| Istilah | Arti sederhana |
|---|---|
| Syntax | Aturan penulisan bahasa pemrograman |
| Variable | Tempat menyimpan nilai |
| Constant | Nilai yang ditetapkan dan tidak dimaksudkan untuk berubah |
| Data type | Jenis suatu nilai |
| Operator | Simbol untuk operasi atau perbandingan |
| Condition | Kondisi yang diperiksa program |
| Loop | Perulangan |
| Array | Kumpulan nilai |
| Function | Kumpulan instruksi yang dapat dipanggil |
| Parameter | Variabel penerima nilai pada definisi fungsi |
| Argument | Nilai yang dikirim ketika fungsi dipanggil |
| Return | Nilai yang dikembalikan fungsi |
| Class | Cetak biru object |
| Object | Hasil pembuatan class |
| Property | Data milik object |
| Method | Fungsi milik class |
| Constructor | Method yang berjalan saat object dibuat |
| Inheritance | Pewarisan class |
| Encapsulation | Pembatasan akses terhadap bagian internal object |
| Polymorphism | Satu pola pemanggilan dapat memiliki perilaku berbeda |
| Request | Permintaan browser ke server |
| Response | Jawaban server ke browser |
| Session | Penyimpanan status sementara antar-request |
| Query | Perintah ke database |
| Primary key | Identitas unik baris tabel |
| Foreign key | Kolom penghubung antar tabel |
| CRUD | Create, Read, Update, Delete |
| Validation | Pemeriksaan kesesuaian data |
| Authentication | Pemeriksaan identitas pengguna |
| Authorization | Pemeriksaan hak akses |
| Hashing | Mengubah data menjadi representasi hash |
| Transaction | Sekumpulan operasi database yang dikelola sebagai satu kesatuan |
| Exception | Kondisi kesalahan yang dapat dilempar dan ditangani |
| Autoload | Memuat file class secara otomatis ketika diperlukan |

---

# Tahap 23 — Target Akhir Pembelajaran

Setelah seluruh tahapan dipahami, target kemampuanmu adalah:

1. Menjelaskan perbedaan HTML, CSS, PHP, JavaScript, SQL, dan database.
2. Membaca variabel, tipe data, operator, kondisi, perulangan, array, dan fungsi PHP.
3. Memahami request GET/POST dan penggunaan session.
4. Menjelaskan struktur database dan hubungan antar tabel.
5. Memahami koneksi PDO, prepared statement, dan pola Singleton.
6. Membaca class, object, constructor, visibility, static, inheritance, dan polymorphism.
7. Menjelaskan alur halaman publik dari beranda sampai pengecekan pesanan.
8. Menjelaskan login, password hash, session, dan role.
9. Memahami CRUD data master dan pengelolaan pesanan.
10. Memahami validasi, escape output, CSRF, pembatasan percobaan, dan transaksi database.
11. Menjelaskan pembayaran, proses cucian, mesin, dan stok bahan.
12. Memahami dashboard, laporan, dan JavaScript yang digunakan proyek.
13. Menelusuri satu fitur dari browser sampai database dan kembali menjadi tampilan.

---

## Catatan Akurasi Materi

- Nama file, tabel, status, dan struktur folder dalam panduan ini mengikuti proyek Ating Laundry yang diberikan.
- Potongan kode yang disebut sebagai **kode proyek** diambil dari struktur atau bagian kode proyek. Contoh yang diberi label **konseptual** hanya untuk menerangkan konsep, bukan klaim bahwa potongan tersebut persis ada di proyek.
- Tidak semua isi setiap file dibedah baris demi baris di dalam peta kurikulum ini. Pembelajaran rinci dilakukan berurutan, satu file dan satu bagian kode pada satu waktu.
- Panduan ini tidak meminta perubahan terhadap proyek yang sudah berjalan di Laragon.
- Untuk keamanan, kredensial awal yang tercantum dalam dokumentasi proyek harus diganti sebelum aplikasi digunakan secara nyata.

**Prinsip utama:** jangan hanya menghafal arti sintaks. Pahami dari mana data berasal, bagian mana yang memprosesnya, ke mana data dikirim, dan apa hasil akhirnya.
