# 03 — Peta File

[← Alur penggunaan](02-alur-penggunaan.md) | [Berikutnya: Database →](04-database.md)

Proyek ini punya **36 file**. Jangan takut: kamu cukup paham **fungsi tiap folder**.

---

## 1. Perumpamaan: Sebuah Restoran

| Bagian restoran | Folder / file | Tugas |
|---|---|---|
| Ruang makan (tempat tamu) | `index.php`, `pesan.php`, `sukses.php`, `cek.php` | Dilihat pelanggan |
| Ruang staf | folder `admin/` | Hanya untuk pegawai |
| **Dapur** (tempat memasak) | folder `includes/` | Logika dan aturan |
| Brankas / catatan rahasia | folder `config/` | Password database, info usaha |
| Gudang bahan | `database/db_laundry.sql` | Isi database |
| Dekorasi | folder `assets/` | Warna, gambar |

---

## 2. Pohon Folder

```
ating-laundry/
├── .htaccess                  ← penjaga: blok akses ke file .sql .md .txt
├── index.php                  ← beranda
├── pesan.php                  ← form pesan
├── sukses.php                 ← tampil nomor nota
├── cek.php                    ← cek status pesanan
├── README.txt
├── README-GAMBAR.txt
│
├── admin/                     ← semua WAJIB login
│   ├── login.php
│   ├── logout.php
│   ├── index.php              ← dashboard
│   ├── pesanan.php            ← daftar pesanan
│   ├── pesanan_form.php       ← tambah / edit pesanan
│   ├── pesanan_detail.php     ← detail satu pesanan
│   ├── master.php             ← pintu masuk 9 menu data
│   └── laporan.php
│
├── includes/                  ← "dapur" aplikasi
│   ├── bootstrap.php
│   ├── Database.php
│   ├── Auth.php
│   ├── helpers.php
│   ├── Pesanan.php
│   ├── layout.php
│   ├── tables.php
│   └── crud.php
│
├── config/
│   ├── config.php
│   └── .htaccess
├── database/db_laundry.sql
└── assets/
    ├── style.css
    └── images/README-GAMBAR.txt
```

---

## 3. Fungsi File Penting

### 🌐 Halaman pelanggan

| File | Fungsi satu kalimat |
|---|---|
| `index.php` | Beranda: layanan, langkah pesan, lokasi |
| `pesan.php` | Form pesan + pemeriksaan data + simpan |
| `sukses.php` | Menampilkan nomor nota sekali saja |
| `cek.php` | Mencari pesanan dari nota + HP, lalu menggambar garis waktu |

### 🔐 Halaman admin

| File | Fungsi satu kalimat |
|---|---|
| `login.php` / `logout.php` | Masuk dan keluar |
| `index.php` | Dashboard ringkasan |
| `pesanan.php` | Daftar pesanan, pencarian, filter, hapus |
| `pesanan_form.php` | Tambah dan edit pesanan (banyak layanan) |
| `pesanan_detail.php` | Rincian, ubah status, riwayat bayar dan proses |
| `master.php` | Hanya 3 baris; menyerahkan semuanya ke `crud.php` |
| `laporan.php` | 5 laporan dengan filter tanggal |

### ⚙️ Folder `includes/` (dapur)

| File | Fungsi | Perumpamaan |
|---|---|---|
| `bootstrap.php` | Disiapkan paling awal di **setiap** halaman | "Menyalakan lampu dan kompor" |
| `Database.php` | Satu pintu untuk bicara dengan database | "Kurir ke gudang" |
| `Auth.php` | Login, logout, cek peran | "Satpam" |
| `helpers.php` | Alat kecil: format rupiah, tanggal, token, nota | "Peralatan dapur" |
| `Pesanan.php` | Membuat, mengubah, menghapus pesanan | "Koki utama" |
| `layout.php` | Kerangka halaman (kepala, menu, kaki) | "Bingkai foto" |
| `tables.php` | **Daftar pengaturan** 9 tabel | "Buku resep" |
| `crud.php` | **Mesin** yang membaca resep dan membuat daftar/form | "Mesin serbaguna" |

### 🔧 Lainnya

| File | Fungsi |
|---|---|
| `config/config.php` | Password database, nama usaha, alamat, WhatsApp |
| `database/db_laundry.sql` | Membuat tabel dan mengisi data contoh |
| `assets/style.css` | Seluruh warna, ukuran, tata letak |

---

## 4. Kenapa `includes/` dan `config/` Dikunci?

Di dalamnya ada **password database** dan **logika internal**. Kalau seseorang mengetik langsung `.../config/config.php` di browser, hasilnya **403 Forbidden** (ditolak).

Hal ini diatur oleh file `.htaccess` berisi `Require all denied`. File `.htaccess` di folder utama juga memblokir unduhan `.sql`, `.md`, dan `.txt`, supaya struktur database tidak bisa diunduh orang asing.

> ⚠️ Karena itu, file `.md` (termasuk panduan ini) **tidak bisa dibuka lewat browser** bila ditaruh di folder proyek. Buka lewat VS Code atau GitHub.

---

## 5. Aturan Pembagian Tugas Kode

```
 File halaman  ───►  memakai  ───►  includes/  ───►  bicara ke  ───►  Database
 (tampilan)                         (logika)                          (data)
```

- **Halaman** (`pesan.php`, dll.) mengatur: baca input, panggil logika, tampilkan hasil.
- **`includes/`** mengatur: aturan bisnis dan perhitungan.
- **Database** menyimpan data.

Dengan pembagian ini, mengubah aturan (misal batas jeda form) cukup di satu tempat.

---

## ✅ Cek Pemahaman

1. File mana yang dibuka lebih dulu pada **setiap** halaman?
2. Di file mana semua pengaturan 9 tabel master disimpan?
3. Kenapa folder `config/` tidak boleh dibuka lewat browser?

Lanjut: **[04 — Database →](04-database.md)**
