# 12 — Kekurangan Sistem dan Kamus Istilah

[← Tanya jawab dosen](11-tanya-jawab-dosen.md) | [Kembali ke daftar isi](00-mulai-di-sini.md)

---

## 1. Kekurangan Sistem (Jujur Lebih Baik)

Menyebut kekurangan **sebelum ditanya**, lengkap dengan solusinya, menunjukkan kamu benar-benar paham. Semua poin berikut terbaca dari kode.

| # | Kekurangan | Dampaknya | Ide perbaikan |
|---|---|---|---|
| 1 | **Status pesanan manual.** Mencatat proses cucian tidak mengubah status otomatis. Status mesin (tersedia/dipakai/rusak) juga manual | Data bisa tidak sinkron | Ubah status otomatis saat proses dimulai atau selesai |
| 2 | Urutan status **tidak divalidasi** (bisa mundur dari "Sudah Diambil" ke "Menunggu") | Riwayat bisa janggal | Aturan perpindahan status + catatan perubahan |
| 3 | Batas percobaan login berbasis **session** | Bisa dilewati dengan menghapus cookie | Simpan hitungan per IP atau akun di database |
| 4 | ID dibuat dengan `MAX()+1` | Dua simpan bersamaan bisa bentrok (ditolak primary key, jadi gagal simpan, bukan data rusak) | `AUTO_INCREMENT` atau tabel penghitung |
| 5 | Nomor nota hanya tampil sekali | Pelanggan yang menutup halaman kehilangan nota | Kirim lewat WhatsApp atau tampilkan ulang setelah verifikasi HP |
| 6 | Pelanggan dikenali dari **nama + HP** | HP sama dengan penulisan nama beda → dibuat pelanggan baru | Kunci pada HP, atau fitur gabung pelanggan |
| 7 | Layanan yang sama dipilih **dua kali** | Baris kedua **diabaikan diam-diam** | Beri peringatan atau gabungkan jumlah |
| 8 | Estimasi total di form (JavaScript) memakai harga terkini | Saat edit bisa beda dari total tersimpan (harga snapshot) | Pakai harga snapshot untuk baris lama |
| 9 | Data contoh `pemakaian_bahan` dimasukkan **tanpa mengurangi stok** | Stok awal (12/8/5) tidak mencerminkan pemakaian contoh; menghapus/mengubah pemakaian contoh membuat stok bergeser dari angka awal | Hitung ulang stok awal |
| 10 | Cookie sesi belum bertanda `Secure` | Di HTTPS produksi sebaiknya ditambahkan | `'secure' => true` pada pengaturan cookie |
| 11 | Password bawaan (`admin123`, `petugas123`) | Berisiko jika lupa diganti | Paksa ganti password saat login pertama |
| 12 | Tidak ada pengujian otomatis | Perubahan kode berisiko merusak fitur lain | Unit test untuk `saveItems`, `stok_ubah`, validasi pembayaran |
| 13 | Tidak ada notifikasi WhatsApp/email | Pelanggan harus mengecek sendiri | Integrasi WhatsApp API |
| 14 | Format nota data contoh beda dari nota buatan aplikasi | Hanya kosmetik | Samakan format di file SQL |

### Cara menyampaikannya saat presentasi

> "Sistem ini sudah memenuhi alur utama. Ada beberapa batasan yang saya sadari, misalnya status pesanan masih manual dan pembatasan percobaan masih berbasis session. Rencana pengembangannya adalah …"

---

## 2. Kamus Istilah

| Istilah | Arti sederhana | Di proyek ini |
|---|---|---|
| **CRUD** | Create, Read, Update, Delete (tambah, lihat, ubah, hapus) | Semua menu data admin |
| **PDO** | Cara PHP berbicara dengan database | `Database.php` |
| **Prepared statement** | Perintah SQL dengan "kotak kosong" `?` yang diisi terpisah, aman dari injeksi | Semua query |
| **Transaksi** | Beberapa langkah dianggap satu kesatuan | `create()`, `crud_save()` |
| **Rollback** | Membatalkan semua langkah transaksi | Blok `catch` |
| **Commit** | Mengesahkan semua langkah transaksi | Akhir transaksi sukses |
| **Foreign key** | Kolom yang menunjuk ke data di tabel lain | Semua relasi |
| **ON DELETE CASCADE** | Hapus induk → anak ikut terhapus | `detail_pesanan` |
| **Snapshot** | Menyalin nilai saat itu agar tidak ikut berubah | `harga_satuan` |
| **Singleton** | Hanya satu objek yang dipakai bersama | `Database::pdo()` |
| **Hash** | Pengacakan satu arah, tidak bisa dibalik | Password |
| **bcrypt** | Jenis hash yang dirancang lambat agar sulit ditebak | `password_hash` |
| **Session** | Memori sementara di server untuk satu pengunjung | Login, flash, nota terakhir |
| **Flash message** | Pesan yang tampil sekali setelah pindah halaman | `flash()` |
| **CSRF token** | Kode rahasia di form untuk membuktikan form itu asli | `csrf_field()` |
| **XSS** | Penyisipan skrip lewat teks | `e()` |
| **SQL injection** | Penyisipan perintah SQL lewat input | Prepared statement |
| **Honeypot** | Kolom jebakan untuk robot | Kolom `website` |
| **Escape** | Mengubah karakter berbahaya agar aman ditampilkan | `htmlspecialchars` |
| **Normalisasi** | Menyeragamkan format data | `normalize_hp()` |
| **Pagination** | Membagi data menjadi halaman | `paginate()`, `pager()` |
| **Redirect** | Memindahkan browser ke halaman lain | `redirect()` |
| **Rate limit** | Pembatasan jumlah percobaan | Login, cek status |
| **Atomik** | Terjadi utuh dalam satu langkah, tidak bisa terpotong | Perintah `UPDATE` stok |
| **Seed data** | Data contoh bawaan | `db_laundry.sql` |
| **BASE_URL** | Alamat dasar aplikasi, dihitung otomatis | `bootstrap.php` |

---

## 3. Satu Halaman Rangkuman ("Kalau Ditanya Cepat")

- **Apa ini?** Aplikasi laundry dua sisi: pelanggan (tanpa login) dan petugas/admin (login).
- **Alur inti:** Pesan → nota → petugas timbang dan hitung → proses cuci (mesin + bahan) → bayar (DP/cicil/lunas) → siap diambil → diambil.
- **4 status:** Menunggu → Diproses → Siap Diambil → Sudah Diambil.
- **Rumus:** tagihan = Σ(jumlah × harga snapshot) + antar jemput; sisa = tagihan − pembayaran.
- **Dua bagian kode terpenting:** `includes/Pesanan.php` (logika pesanan) dan `includes/crud.php` + `tables.php` (CRUD generik).
- **Keamanan inti:** prepared statement, `e()`, token CSRF, bcrypt, batas percobaan, `.htaccess`, transaksi.
- **Aturan bisnis inti:** bayar ≤ tagihan · stok ≥ 0 · jenis mesin sesuai tahap · berat ≤ kapasitas · pesanan yang sudah dibayar tidak boleh dihapus.
- **Kelemahan yang diakui:** status manual, rate limit per session, ID `MAX()+1`, belum ada notifikasi.

---

## 4. Cara Menjalankan Aplikasi (Ulang)

1. Salin folder `ating-laundry` ke `htdocs` (XAMPP).
2. phpMyAdmin → **Import** → `database/db_laundry.sql`.
3. Cek `config/config.php` (user `root`, password kosong untuk XAMPP; isi nomor WhatsApp dan tautan Maps).
4. Buka `http://localhost/ating-laundry/` (pelanggan) dan `http://localhost/ating-laundry/admin/login.php` (admin).

---

*Panduan ini disusun dari pembacaan seluruh 36 file proyek `ating-laundry.zip`.*
