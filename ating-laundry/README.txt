ATING LAUNDRY - Web CRUD (PHP + MySQL, tanpa framework)
========================================================
Kebutuhan: PHP 8.0+ (ekstensi PDO MySQL), MySQL 8 / MariaDB 10.4+. Contoh: XAMPP.

CARA PASANG
1. Salin folder "ating-laundry" ke htdocs (XAMPP) atau root web server.
2. Buka phpMyAdmin > tab Import > pilih database/db_laundry.sql > Go.
   (Script ini membuat ulang database db_laundry beserta data contoh.)
3. Sesuaikan config/config.php (user/password MySQL, alamat outlet, nomor WhatsApp).
4. Buka:
   - Halaman public : http://localhost/ating-laundry/
   - Login admin    : http://localhost/ating-laundry/admin/login.php

AKUN AWAL (ganti segera lewat menu Pengguna)
   admin   / admin123     (peran: admin)
   marlina / petugas123   (peran: petugas, terhubung ke PT01)

STRUKTUR
   index.php, pesan.php, sukses.php, cek.php   -> halaman PUBLIC (tanpa login)
   admin/                                      -> dashboard ADMIN (wajib login)
     index.php          dashboard ringkasan
     pesanan*.php       CRUD pesanan (daftar, detail, tambah/edit, hapus, ubah status)
     master.php?t=...   CRUD generik: pelanggan, layanan, petugas, mesin, bahan,
                        proses_cucian, pembayaran, pemakaian_bahan, pengguna
     laporan.php        rekap pembayaran, layanan terlaris, belum diambil, belum lunas, stok menipis
   includes/            Database, Auth, Pesanan/Pelanggan (class), helper, layout, mesin CRUD
   database/db_laundry.sql

ATURAN BISNIS YANG DITERAPKAN
   - Pelanggan tanpa akun; pesanan public punya id_petugas = NULL, pesanan admin wajib petugas.
   - Cek pesanan: nomor nota + nomor HP; hanya menampilkan status & estimasi.
   - Nomor nota acak (AT-yymmdd-XXXX), harga di detail_pesanan = snapshot saat pesanan dibuat.
   - Pembayaran tidak boleh melebihi tagihan; stok bahan otomatis berkurang/kembali saat pemakaian dicatat/diubah/dihapus.
   - Pesanan yang sudah punya pembayaran/proses cucian tidak bisa dihapus (ubah statusnya).
   - Keamanan: PDO prepared statement, password_hash, token CSRF, escape output, batas percobaan login/cek.
