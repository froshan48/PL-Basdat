[README.md](https://github.com/user-attachments/files/36034137/README.md)
# 🧺 Ating Laundry

Aplikasi web pemesanan dan pengelolaan laundry untuk outlet di Balikpapan. Ditulis dengan **PHP 8 murni (tanpa framework)** dan **MySQL/MariaDB**.

Pelanggan dapat memesan dan memantau status cucian **tanpa membuat akun**, sedangkan admin dan petugas mengelola pesanan, pembayaran, proses cuci, stok bahan, dan laporan lewat dashboard.

---

## ✨ Fitur

### 🌐 Halaman Pelanggan (tanpa login)
- Beranda berisi daftar layanan dan harga, diambil langsung dari database
- Form pemesanan dengan beberapa layanan sekaligus
- Nomor nota acak (`AT-yymmdd-XXXX`) setelah pesanan berhasil
- Cek status pesanan dengan **nomor nota + nomor HP**, lengkap dengan timeline 4 tahap

### 🔐 Dashboard Admin & Petugas
- **Dashboard**: pesanan hari ini, sedang diproses, siap diambil, pendapatan hari ini, dan stok bahan
- **Pesanan**: tambah, edit, hapus, cari, filter status, ubah status, rincian pembayaran
- **Master data (CRUD)**: pelanggan, layanan, petugas, mesin, stok bahan, proses cucian, pembayaran, pemakaian bahan, pengguna
- **Laporan**: rekap pembayaran harian, layanan terlaris, cucian belum diambil, pesanan belum lunas, stok menipis
- Dua peran: `admin` (semua menu) dan `petugas` (tanpa menu Pengguna)

---

## 🧰 Teknologi

| Komponen | Keterangan |
|---|---|
| Bahasa | PHP 8.0+ |
| Database | MySQL 8 / MariaDB 10.4+ (akses lewat PDO) |
| Tampilan | HTML + CSS buatan sendiri, sedikit JavaScript |
| Server | Apache (contoh: XAMPP) |

---

## 🚀 Cara Pasang

1. Salin folder `ating-laundry` ke `htdocs` (XAMPP) atau root web server.
2. Buka **phpMyAdmin → Import** → pilih `database/db_laundry.sql` → **Go**.
   Script ini membuat ulang database `db_laundry` beserta data contoh.
3. Sesuaikan `config/config.php`:
   ```php
   const DB_USER = 'root';
   const DB_PASS = '';                       // kosong untuk XAMPP bawaan
   const WA_ADMIN = '08xx-xxxx-xxxx';        // nomor WhatsApp admin
   const WA_LINK  = 'https://wa.me/628...';  // tautan WhatsApp
   const MAPS_LINK = '';                     // tautan Google Maps outlet
   ```
4. Buka di browser:
   - Halaman pelanggan: `http://localhost/ating-laundry/`
   - Login admin: `http://localhost/ating-laundry/admin/login.php`

### Akun awal

| Username | Password | Peran |
|---|---|---|
| `admin` | `admin123` | Admin |
| `marlina` | `petugas123` | Petugas |

> ⚠️ **Segera ganti password** lewat menu **Pengguna** setelah login pertama.

### Menambah gambar (opsional)
Letakkan foto di `assets/images/` dengan nama `logo.png`, `hero-laundry.jpg`, dan `service-*.jpg`. Panduan lengkap ada di `assets/images/README-GAMBAR.txt`. Jika gambar belum ada, tampilan memakai placeholder otomatis.

---

## 📁 Struktur Proyek

```
ating-laundry/
├── index.php  pesan.php  sukses.php  cek.php   # halaman pelanggan
├── admin/                                      # dashboard (wajib login)
│   ├── login.php  logout.php  index.php
│   ├── pesanan.php  pesanan_form.php  pesanan_detail.php
│   ├── master.php                              # pintu masuk CRUD generik
│   └── laporan.php
├── includes/                                   # logika aplikasi (diblok dari web)
│   ├── bootstrap.php  Database.php  Auth.php
│   ├── helpers.php  Pesanan.php  layout.php
│   └── tables.php  crud.php                    # konfigurasi + mesin CRUD generik
├── config/config.php                           # koneksi DB & info usaha
├── database/db_laundry.sql                     # skema + data contoh
└── assets/                                     # style.css & gambar
```

---

## 🔄 Alur Pesanan

```
Pelanggan pesan ──► nota terbit ──► petugas timbang & hitung biaya
        │                                      │
        ▼                                      ▼
  cek status (nota + HP)        proses cuci ► pembayaran (DP/cicilan/lunas)
                                               │
        Menunggu ► Diproses ► Siap Diambil ► Sudah Diambil
```

Pesanan dari halaman pelanggan masuk dengan total **Rp0 ("Menunggu berat")** karena berat cucian baru diketahui setelah ditimbang petugas.

---

## 📏 Aturan Bisnis

- Pelanggan tidak punya akun; pesanan publik tidak memiliki petugas penerima, pesanan dari dashboard **wajib** memilih petugas.
- Cek pesanan hanya menampilkan **status dan estimasi**, tanpa harga atau data pribadi.
- Harga di `detail_pesanan` adalah **snapshot** saat pesanan dibuat, jadi perubahan harga layanan tidak mengubah nota lama.
- Estimasi selesai = waktu masuk + durasi layanan terlama pada pesanan.
- Pembayaran tidak boleh melebihi sisa tagihan.
- Stok bahan berkurang otomatis saat pemakaian dicatat dan kembali saat diubah atau dihapus; stok tidak boleh minus.
- Tahap cuci harus memakai mesin cuci, tahap kering memakai pengering, dan berat tidak boleh melebihi kapasitas mesin.
- Pesanan yang sudah punya pembayaran atau proses cucian tidak dapat dihapus (ubah statusnya).

---

## 🔒 Keamanan

- Prepared statement PDO (anti SQL injection)
- Escape seluruh output dengan `htmlspecialchars` (anti XSS)
- Token CSRF pada setiap form POST
- Password disimpan dengan `password_hash` (bcrypt) dan `session_regenerate_id` saat login
- Pembatasan percobaan login dan cek pesanan, honeypot dan jeda pada form pesan
- `.htaccess` memblokir akses web ke `config/`, `includes/`, serta file `.sql`, `.md`, `.txt`
- Operasi multi-tabel memakai transaksi database

---

## ⚠️ Keterbatasan yang Diketahui

- Status pesanan diubah manual, tidak otomatis mengikuti proses cucian.
- Pembatasan percobaan berbasis sesi, sehingga dapat dilewati dengan menghapus cookie.
- ID dibuat dengan `MAX()+1`, jadi dua penyimpanan bersamaan berpotensi bentrok (ditolak oleh primary key).
- Belum ada notifikasi WhatsApp/email dan belum ada pengujian otomatis.
- Untuk produksi dengan HTTPS, tambahkan flag `secure` pada cookie sesi.

---

## 📝 Lisensi

Ditulis untuk keperluan pembelajaran / tugas. Tambahkan lisensi sesuai kebutuhanmu.
