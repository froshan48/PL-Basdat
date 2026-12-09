# 10 — Skenario Demo (Naskah Presentasi ±10 Menit)

[← Keamanan](09-keamanan.md) | [Berikutnya: Tanya jawab dosen →](11-tanya-jawab-dosen.md)

Latih naskah ini **minimal sekali** di komputermu sebelum presentasi.

---

## 🔧 Persiapan (lakukan 15 menit sebelum mulai)

1. Nyalakan **Apache** dan **MySQL** di XAMPP.
2. phpMyAdmin → **Import** → `database/db_laundry.sql`.
3. Buka `http://localhost/ating-laundry/`.
4. Siapkan dua tab: satu untuk pelanggan, satu untuk admin (`/admin/login.php`).

> ⚠️ Angka di bawah berlaku bila database **baru diimpor hari ini**. Data contoh P006, P007, dan BY006 memakai `NOW()`.

---

## 🎬 Demo A — Dari Pelanggan sampai Petugas

| # | Aksi | Yang akan terlihat | Yang kamu katakan |
|---|---|---|---|
| 1 | Buka beranda | 6 kartu layanan dengan harga | "Kartu ini diambil langsung dari tabel `layanan` yang aktif." |
| 2 | Klik **Pesan Sekarang**, isi nama, HP `0812…`, centang *Cuci Setrika*, kirim | Halaman sukses dengan nota `AT-261208-XXXX` | "Nota acak dan hanya tampil sekali. **Catat nomor ini.**" |
| 3 | Buka **Cek Status**, isi nota + HP yang sama | Badge **Menunggu**, timeline, estimasi +48 jam | "Estimasi = waktu masuk + durasi layanan terlama. Harga sengaja disembunyikan." |
| 4 | Coba nota benar + HP salah | *"Pesanan tidak ditemukan…"* | "Satu pesan untuk dua kemungkinan salah, supaya tidak bisa ditebak." |
| 5 | Di tab admin, login `admin` / `admin123` | Dashboard | — |
| 6 | Lihat dashboard | **Kotak kuning**: pesanan public menunggu konfirmasi | "Muncul karena `sumber='public'` dan status `diterima`." |
| 7 | **Pesanan** → pesanan baru → **Edit** → isi berat 3 kg → simpan | Total **Rp24.000** (3 × 8.000), kotak "Berat belum diisi" hilang | "Server menghitung subtotal dan total di `saveItems()`." |
| 8 | **Catat pembayaran** → 10.000, jenis *DP* | Pesanan sudah terpilih sendiri, berhasil | "Nilai awal form dibaca dari alamat `id_pesanan`." |
| 9 | Catat lagi pembayaran **20.000** | Error: *"Pembayaran melebihi tagihan. Sisa tagihan pesanan ini Rp14.000."* | "Aturan bisnis dijaga di server lewat `validate` di `tables.php`." |
| 10 | **Catat proses cucian**: tahap *cuci*, **Mesin Cuci 1**, berat 3 | Tersimpan | — |
| 11 | Ubah status → **Siap Diambil** | Badge hijau | — |
| 12 | Kembali ke tab pelanggan, **Cek Status** lagi | Timeline maju ke tahap 3 | "Pelanggan melihat perubahan karena membaca tabel yang sama." |
| 13 | Ubah status → **Sudah Diambil** | Peringatan kuning "…masih ada sisa tagihan." | "Ini hanya pengingat, tidak memblokir." |

---

## 🎬 Demo B — Uji Aturan Bisnis

Tunjukkan bahwa sistem "pintar" menolak kesalahan.

| Percobaan | Hasil yang diharapkan |
|---|---|
| Proses cucian: tahap **cuci** + **Mesin Pengering 1** | *"Tahap cuci harus memakai mesin cuci."* |
| Proses cucian: berat **9 kg** di mesin 8 kg | *"Berat melebihi kapasitas mesin (8 kg)."* |
| Pemakaian bahan: **Plastik kemasan 6** (stok 5 pack) | *"Stok bahan tidak cukup untuk pemakaian ini."* |
| Pemakaian bahan: Deterjen cair 0,5, lalu buka **Stok Bahan** | Stok turun 12 → 11,5. Hapus pemakaian itu → naik lagi |
| Hapus pesanan **P004** (sudah ada pembayaran) | *"Pesanan tidak dapat dihapus karena sudah memiliki pembayaran…"* |
| Hapus layanan **L01** (sudah dipakai di nota) | *"Data tidak dapat dihapus karena masih dipakai oleh data lain."* |
| Catat pembayaran untuk **P006** (total Rp0) | *"…Sisa tagihan pesanan ini Rp0."* |
| Hapus akun `admin` saat login sebagai admin | *"Akun yang sedang dipakai tidak dapat dihapus."* |
| Login sebagai `marlina`, buka `admin/master.php?t=pengguna` | *"Menu ini hanya dapat diakses oleh admin."* (menu Pengguna juga tidak ada di menu kiri) |

---

## 🎬 Demo C — Keamanan Singkat

- Login salah **7 kali** → *"Terlalu banyak percobaan masuk…"*
- Buka `…/config/config.php` lewat browser → **403 Forbidden**
- Klik kanan → *View Source* di sebuah form → tunjukkan `<input type="hidden" name="_csrf" …>`
- Ketik `<b>tes</b>` di nama pelanggan → tampil apa adanya (tidak menjadi tebal)

---

## 🔢 Angka yang Akan Kamu Lihat (Data Contoh)

### Dashboard (database diimpor hari ini)

| Kartu | Nilai | Alasan |
|---|---|---|
| Pesanan hari ini | **2** · "Naik dari kemarin" | P006 dan P007 memakai `NOW()`; kemarin 0 |
| Sedang diproses | **3** · "1 menunggu diproses" | P001, P002, P007 berstatus Diproses; P006 Menunggu |
| Siap diambil | **1** | P003 |
| Pendapatan hari ini | **Rp15.000** · "Naik dari kemarin" | Hanya pembayaran BY006 yang bertanggal hari ini |
| Stok bahan | Deterjen 12 liter, Pewangi 8 liter, Plastik 5 pack: semua **Aman** | Belum ada yang ≤ minimum |

### Laporan, filter Dari `2026-10-25` Sampai `2026-10-27`

| Laporan | Hasil |
|---|---|
| Rekap pembayaran | 27 Okt: 2 transaksi Rp40.000 · 26 Okt: 1 transaksi Rp33.000 · 25 Okt: 2 transaksi Rp50.000 · **Total Rp123.000** |
| Layanan terlaris | Cuci Kering Lipat (2 transaksi, 6 kg) · Cuci Setrika (1, 5 kg) · Express (1, 3 kg) · Selimut (1, 2 pcs) · Bedcover (1, 1 pcs) |
| Selesai belum diambil | P003, Budi Santoso, Rp31.000 |
| Belum lunas | P002 sisa **Rp20.000** · P003 sisa **Rp31.000** · P007 sisa **Rp17.000** |
| Stok menipis | "Semua stok aman." |

> 🧮 **Cek cepat P005:** DP 10.000 + pelunasan 30.000 = 40.000 = tagihan, jadi **lunas** dan tidak muncul di "belum lunas".

---

## 🧯 Kalau Demo Bermasalah

| Masalah | Penyebab umum | Solusi |
|---|---|---|
| "Koneksi database gagal" | MySQL belum jalan / database belum diimpor / password DB salah | Nyalakan MySQL, impor SQL, cek `config/config.php` |
| Halaman putih / error 404 | Folder salah tempat | Pastikan folder ada di `htdocs/ating-laundry` |
| Gambar tidak muncul | Foto belum ditambahkan | Tidak masalah, itu placeholder bawaan |
| Login `admin123` gagal | Database lama/tidak terimpor penuh | Impor ulang SQL |
| Angka dashboard beda dari tabel ini | Database tidak diimpor hari ini | Jelaskan: data contoh memakai `NOW()` |

---

Lanjut: **[11 — Tanya jawab dosen →](11-tanya-jawab-dosen.md)**
