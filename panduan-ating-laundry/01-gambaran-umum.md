# 01 — Gambaran Umum

[← Daftar isi](00-mulai-di-sini.md) | [Berikutnya: Alur penggunaan →](02-alur-penggunaan.md)

---

## 1. Aplikasi ini untuk apa?

**Ating Laundry** adalah aplikasi web untuk sebuah usaha laundry di Balikpapan.

Bayangkan laundry tanpa aplikasi: nota ditulis tangan, stok sabun dicatat di buku, utang pelanggan sering lupa. Aplikasi ini memindahkan semua itu ke komputer.

Aplikasi ini bisa:

- ✅ Menerima pesanan dari pelanggan lewat internet
- ✅ Membantu pelanggan mengecek cucian sudah sampai mana
- ✅ Mencatat pembayaran (bayar di muka, nyicil, atau lunas)
- ✅ Mencatat proses cuci dan pemakaian sabun/pewangi
- ✅ Memberi laporan untuk pemilik

---

## 2. Dua "Sisi" Aplikasi

Aplikasi ini seperti toko yang punya **etalase depan** dan **ruang belakang**.

| | 🌐 **Etalase** (sisi pelanggan) | 🔐 **Ruang belakang** (sisi admin) |
|---|---|---|
| Untuk siapa | Pelanggan | Petugas dan admin |
| Perlu login? | **Tidak** | **Ya** |
| Di folder | folder utama | folder `admin/` |
| Bisa apa | Lihat layanan, memesan, cek status | Kelola semuanya |

---

## 3. Siapa yang Memakai?

| Pemakai | Perlu akun? | Boleh apa |
|---|---|---|
| **Pelanggan** | Tidak | Lihat layanan, pesan, cek status |
| **Petugas** | Ya (`petugas`) | Semua menu **kecuali** menu Pengguna |
| **Admin** | Ya (`admin`) | **Semua menu**, termasuk membuat akun orang lain |

---

## 4. Lima Ide Utama (hafalkan!)

Kalau kamu hanya sempat mengingat lima hal, ingat ini:

### ① Pelanggan tidak perlu akun
Pelanggan cukup isi **nama dan nomor HP**. Untuk cek pesanan, mereka memakai **nomor nota + nomor HP** (seperti tiket + KTP).

### ② Pesanan dari pelanggan belum punya harga
Pelanggan tidak tahu berat cuciannya. Jadi pesanan masuk dengan total **Rp0**, lalu petugas **menimbang** dan mengisi berat. Setelah itu harga muncul.

### ③ Harga "difoto" saat pesanan dibuat
Harga layanan disalin ke nota. Kalau besok harga naik, **nota lama tidak ikut berubah**. Ini disebut *snapshot*.

### ④ Satu mesin untuk banyak tabel
Ada 9 menu pengelolaan data (pelanggan, layanan, mesin, dll). Semuanya dikerjakan oleh **satu kode yang sama** (`crud.php`) yang dibaca dari daftar pengaturan (`tables.php`). Jadi tidak perlu menulis kode berulang-ulang.

### ⑤ Aturan dijaga oleh server
Contoh: pembayaran tidak boleh melebihi tagihan, stok tidak boleh minus. Aturan ini diperiksa di **kode server**, bukan cuma di tampilan, karena tampilan di browser bisa diakali.

---

## 5. Teknologi yang Dipakai

| Bagian | Teknologi | Peran sederhananya |
|---|---|---|
| Otak aplikasi | **PHP 8** (tanpa framework) | Mengolah data dan aturan |
| Penyimpanan | **MySQL / MariaDB** | Menyimpan semua data |
| Penghubung | **PDO** | Jembatan PHP ke database |
| Tampilan | **HTML + CSS** | Bentuk dan warna halaman |
| Interaksi kecil | **JavaScript** | Tambah baris layanan, dialog hapus |
| Server | **Apache (XAMPP)** | Menjalankan aplikasi di komputermu |

> **Kenapa tanpa framework?** Supaya setiap baris kode bisa kamu jelaskan sendiri, tanpa bergantung pada "sihir" framework.

---

## 6. Ukuran Proyek

- **36 file**, sekitar **1.600 baris** PHP
- **11 tabel** database
- **4 halaman** untuk pelanggan
- **8 halaman** untuk admin (dengan 9 menu data lewat satu halaman `master.php`)

---

## ✅ Cek Pemahaman

Coba jawab dalam hati:

1. Apa bedanya sisi pelanggan dan sisi admin?
2. Kenapa pesanan dari pelanggan awalnya Rp0?
3. Apa itu snapshot harga dan kenapa penting?

Kalau bisa, lanjut ke **[02 — Alur penggunaan →](02-alur-penggunaan.md)**
