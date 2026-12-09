# 06 — Halaman Pelanggan

[← Cara kode bekerja](05-cara-kode-bekerja.md) | [Berikutnya: Halaman admin →](07-halaman-admin.md)

Ada **4 halaman** untuk pelanggan, semuanya **tanpa login**:

```
index.php ──► pesan.php ──► sukses.php
    │
    └────────► cek.php
```

---

## 1. `index.php` — Beranda

### Isi layar

| Bagian | Isinya | Datanya dari mana |
|---|---|---|
| **Hero** (bagian atas) | Judul "Pakaian bersih, waktu lebih lega." + tombol *Pesan Sekarang* dan *Cek Status Pesanan* | Tulisan tetap; foto `hero-laundry.jpg` |
| **Strip keunggulan** | Harga transparan / Proses teratur / Hasil terawat | Tulisan tetap |
| **Layanan kami** | Kartu: nama, harga per kg atau pcs, deskripsi | **Database** (hanya layanan aktif) |
| **Tiga langkah** | 01 Isi data → 02 Kami proses → 03 Ambil | Tulisan tetap |
| **Cek status** | Tombol ke `cek.php` | Tetap |
| **Kunjungi kami** | Alamat, jam buka, peta | `config.php` |

### Hal yang sering ditanyakan

- **Kartu layanan muncul sendiri.** Tambah layanan di admin → langsung tampil di beranda (kalau aktif).
- **Foto dipilih dari nama layanan.** Fungsi `gambar_layanan()` mencari kata di nama layanan: `express` → `service-express.jpg`, `bedcover`, `selimut`, `setrika`; selain itu → `service-cuci.jpg`.
- **Kalau foto belum ada:** halaman tidak rusak. Atribut `onerror` pada gambar menyembunyikan gambar yang gagal dan menampilkan kotak placeholder ("Foto layanan").
- **Deskripsi layanan** diambil dari daftar di kode; kalau layanan baru belum ada di daftar, tampil `Estimasi N jam.`
- **Kotak peta** hanya placeholder. Kalau `MAPS_LINK` kosong, tertulis *"Tambahkan tautan Google Maps pada konfigurasi"*.

---

## 2. `pesan.php` — Form Pesanan

### Isi layar
- **Kiri:** form (nama, HP, alamat, **centang layanan** berbentuk tombol, catatan).
- **Kanan:** "Ringkasan pesanan" berisi *"Dihitung setelah berat/jumlah dikonfirmasi"*.

### Kenapa biaya tidak dihitung?
Pelanggan tidak menimbang cucian. Sistem menyimpan `jumlah = 0` dan menunggu petugas menimbang.

### Pemeriksaan saat tombol "Kirim Pesanan" ditekan

Diperiksa **berurutan**. Gagal di salah satu → berhenti dan muncul pesan.

| # | Pemeriksaan | Kalau gagal |
|---|---|---|
| 1 | Token CSRF cocok? | Error 419 "Sesi formulir kedaluwarsa…" |
| 2 | Kolom jebakan `website` terisi? | Diam-diam dikembalikan ke beranda (dianggap bot) |
| 3 | Nama kosong atau lebih dari 100 karakter | "Nama lengkap wajib diisi (maksimal 100 karakter)." |
| 4 | Nomor HP tidak valid | "Nomor HP tidak valid. Contoh: 081234567890." |
| 5 | Tidak ada layanan dicentang | "Pilih minimal satu layanan." |
| 6 | Alamat atau catatan lebih dari 500 karakter | "Alamat dan catatan maksimal 500 karakter." |
| 7 | Mengirim lagi kurang dari 5 detik | "Mohon tunggu beberapa detik sebelum mengirim lagi." |

Lolos semua → pesanan dibuat dengan:
- `sumber = public`
- tanpa petugas penerima
- setiap layanan `jumlah = 0`

Lalu nomor nota disimpan di session dan pelanggan diarahkan ke `sukses.php`.

### Apa itu "honeypot"?
Honeypot = **jebakan untuk robot**. Ada kolom `website` yang **disembunyikan** dengan CSS (digeser jauh keluar layar). Manusia tidak melihatnya, jadi tidak mengisinya. Robot spam biasanya mengisi **semua** kolom, jadi ketahuan.

---

## 3. `sukses.php` — Nomor Nota

- Nomor nota dibaca dari session (`last_order`).
- Kalau session kosong (misal seseorang membuka alamatnya langsung) → dikembalikan ke `pesan.php`.
- Tertulis: **"Nomor nota hanya ditampilkan di halaman ini."**

**Kenapa hanya sekali?** Nota hanya disimpan sementara di session browser. Kalau halaman ditutup, nota hilang dari layar. Pelanggan harus mencatatnya, atau bertanya ke admin.

---

## 4. `cek.php` — Cek Status

### Yang diisi
**Nomor nota + nomor HP.**

**Kenapa harus dua-duanya?** Nota saja bisa dilihat orang lain. HP saja terlalu umum. Kalau digabung, seperti tiket dan KTP: sulit ditebak.

### Langkah di belakang layar

| # | Proses |
|---|---|
| 1 | Cek batas percobaan: **maksimal 8 kali per 10 menit** per sesi. Kelebihan → "Terlalu banyak percobaan. Coba lagi dalam beberapa menit." |
| 2 | Nota diubah jadi huruf besar (jadi `at-…` tetap diterima), HP disamakan formatnya |
| 3 | Cari pesanan yang nota **dan** HP-nya cocok |
| 4 | Tidak cocok → satu pesan: *"Pesanan tidak ditemukan. Periksa kembali nomor nota dan nomor HP."* |

> Pesan salah sengaja **satu jenis** supaya penyerang tidak tahu mana yang salah (nota atau HP).

### Yang ditampilkan dan yang disembunyikan

| ✅ Ditampilkan | ❌ Tidak ditampilkan |
|---|---|
| Nota dan badge status | Harga dan total |
| **Garis waktu 4 tahap** | Pembayaran |
| Nama layanan, tanggal masuk, estimasi selesai | Alamat dan data pribadi |

Tertulis di bawahnya: *"Untuk rincian biaya dan pembayaran, hubungi admin."*

### Cara membaca garis waktu

`Menunggu → Diproses → Siap Diambil → Sudah Diambil`

| Posisi tahap | Tampilan |
|---|---|
| Sebelum status sekarang | Warna teal = **sudah lewat** |
| **Status sekarang** | Lebih tebal/gelap = **sedang di sini** |
| Sesudah status sekarang | Abu-abu = **belum** |

**Contoh:** status "Diproses" → tahap *Menunggu* sudah lewat, *Diproses* sedang berjalan, dua tahap terakhir abu-abu.

---

## ✅ Cek Pemahaman

1. Kenapa form pesan tidak menampilkan total harga?
2. Apa fungsi kolom `website` yang tersembunyi?
3. Kenapa halaman cek status tidak menampilkan harga?
4. Kenapa pesan error di cek status hanya satu jenis?

Lanjut: **[07 — Halaman admin →](07-halaman-admin.md)**
