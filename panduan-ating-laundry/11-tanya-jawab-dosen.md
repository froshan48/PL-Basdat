# 11 — Tanya Jawab Dosen

[← Skenario demo](10-skenario-demo.md) | [Berikutnya: Kekurangan & istilah →](12-kekurangan-dan-istilah.md)

18 pertanyaan yang mungkin muncul, dengan jawaban singkat yang bisa kamu ucapkan langsung.

---

## 🧱 Tentang Rancangan

### 1. Kenapa tidak memakai framework (Laravel, CodeIgniter)?
Supaya setiap baris bisa dijelaskan dari nol: bootstrap → halaman → class → query. Struktur tetap rapi: `includes/` untuk logika, halaman untuk tampilan, `config/` untuk pengaturan.

### 2. Apa itu CRUD generik dan apa untungnya?
Satu mesin (`crud.php`) melayani 9 tabel berdasarkan "resep" di `tables.php`. Menambah tabel baru cukup menambah satu blok resep, tanpa menyalin kode form dan validasi 9 kali.

### 3. Kenapa pelanggan tidak perlu akun?
Supaya memesan semudah mungkin. Pesanan dilacak dengan pasangan **nomor nota + nomor HP**. Konsekuensinya, halaman publik hanya menampilkan data non-sensitif (status dan estimasi).

### 4. Kenapa harga pesanan online awalnya Rp0?
Pelanggan tidak tahu berat cuciannya. Berat ditimbang petugas, baru harga dihitung. Sebelum itu tampil "Menunggu berat".

### 5. Kenapa harga disalin ke `detail_pesanan.harga_satuan`? Bukankah itu data ganda?
Itu data ganda yang **disengaja** (*snapshot*). Tanpa itu, menaikkan harga layanan akan mengubah nilai semua nota lama dan merusak laporan keuangan.

### 6. Kenapa ID berbentuk `P001`, `C001`, bukan angka otomatis?
Mudah dibaca manusia karena huruf depan menunjukkan jenis data. Dibuat oleh `next_id()`. Pengecualian: tabel `pengguna` memakai angka otomatis.

### 7. Kenapa label status berbeda dari nilai di database?
Nilai database singkat dan stabil untuk logika (`selesai`). Label dibuat untuk manusia ("Siap Diambil"). Pemetaannya ada di satu konstanta `STATUS_LABEL`, jadi mengganti kata cukup di satu tempat.

---

## 🔐 Tentang Keamanan

### 8. Bagaimana mencegah SQL injection?
Semua query memakai *prepared statement* (tanda `?` + array parameter). Input pengguna tidak pernah disambung langsung ke teks SQL. Nama tabel/kolom dinamis hanya dari daftar tetap `tables.php`.

### 9. Apa bedanya XSS dan CSRF?
- **XSS:** penyerang menyelipkan skrip di halaman → dicegah `e()`.
- **CSRF:** penyerang membuat browser korban mengirim permintaan tanpa sadar → dicegah token CSRF per form dan cookie `SameSite=Lax`.

### 10. Kenapa password tidak bisa dilihat di database?
Disimpan sebagai hash bcrypt (`password_hash`). Hash tidak bisa dibalik. Login memakai `password_verify`.

### 11. Kenapa nomor nota acak, bukan berurutan?
Nomor berurutan (001, 002, 003) mudah ditebak sehingga orang bisa mengintip pesanan lain. Nota acak + wajib cocok nomor HP + batas percobaan mempersulit hal itu.

---

## ⚙️ Tentang Cara Kerja

### 12. Kenapa pakai transaksi database?
Membuat pesanan menulis ke beberapa tabel. Transaksi menjamin **semua berhasil atau semua dibatalkan** (`rollBack`), sehingga tidak ada pesanan tanpa detail.

### 13. Bagaimana stok bahan berkurang otomatis?
Setiap pemakaian bahan memicu `on_save` yang memanggil `stok_ubah()`. Syarat `stok + perubahan >= 0` ada di dalam perintah `UPDATE`, jadi stok tidak mungkin minus. Mengubah atau menghapus pemakaian mengembalikan stok.

### 14. Kenapa pesanan yang sudah dibayar tidak boleh dihapus?
Itu jejak keuangan dan produksi. Solusinya mengubah status, bukan menghapus.

### 15. Apa bedanya "Pendapatan hari ini" dan "Pesanan hari ini"?
- **Pendapatan** = uang yang **diterima** hari ini (tabel `pembayaran`).
- **Pesanan** = jumlah nota yang **dibuat** hari ini.
Pesanan besar yang belum dibayar menambah yang kedua, tidak menambah yang pertama.

### 16. Apa yang terjadi bila dua petugas menyimpan di waktu bersamaan?
Perubahan stok aman karena satu perintah SQL yang atomik. ID dibuat dengan `MAX()+1`, jadi dalam kasus yang sangat jarang bisa bentrok. Tapi primary key menolak duplikat, sehingga transaksi dibatalkan dan data tidak rusak. Ini saya akui sebagai keterbatasan (lihat file 12).

---

## 🎨 Tentang Tampilan

### 17. Bagaimana aplikasi tetap tampil rapi bila foto belum diunggah?
Atribut `onerror` pada `<img>` menyembunyikan gambar rusak dan memunculkan placeholder. CSS memberi ukuran tetap, sehingga tata letak tidak bergeser.

### 18. Kenapa hapus data memakai dialog konfirmasi?
Mencegah salah klik. Skrip kecil di `admin_footer()` menahan pengiriman form yang punya `data-confirm` sampai pengguna memilih "Ya, hapus".

---

## 🧠 Kalau Pertanyaannya Tidak Ada di Daftar

Pakai rumus tiga langkah dari [file 00](00-mulai-di-sini.md):

1. **Apa** → "Tampilan/fitur ini menunjukkan …"
2. **Kenapa** → "Terjadi karena kondisi … di file …"
3. **Tujuan** → "Dibuat begitu supaya …"

Kalau memang tidak tahu, jujur lebih baik: *"Saya belum menelusuri bagian itu secara detail, tetapi dugaan saya … dan akan saya periksa di file …"*

---

Lanjut: **[12 — Kekurangan & istilah →](12-kekurangan-dan-istilah.md)**
