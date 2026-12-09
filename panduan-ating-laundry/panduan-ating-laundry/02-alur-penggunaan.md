# 02 — Alur Penggunaan ⭐

[← Gambaran umum](01-gambaran-umum.md) | [Berikutnya: Peta file →](03-peta-file.md)

File ini menjelaskan **cara memakai aplikasi dari awal sampai akhir**, per peran. Kalau dosen bilang *"coba jelaskan alurnya"*, buka file ini.

---

## 🧭 Gambaran Besar: Perjalanan Satu Cucian

```
PELANGGAN                         PETUGAS
─────────                         ───────
① Lihat layanan
② Isi form pesanan
③ Dapat NOMOR NOTA
④ (menunggu)              ──►     ⑤ Lihat pesanan baru di dashboard
                                  ⑥ Timbang cucian, isi berat → harga muncul
                                  ⑦ Cuci & keringkan (catat mesin + bahan)
                                  ⑧ Terima pembayaran (DP / cicil / lunas)
                                  ⑨ Cucian selesai → status "Siap Diambil"
⑩ Cek status: "Siap Diambil" ◄──
⑪ Datang ambil cucian     ──►     ⑫ Ubah status "Sudah Diambil"
```

**Status pesanan** berjalan satu arah seperti ini:

```
 Menunggu  ──►  Diproses  ──►  Siap Diambil  ──►  Sudah Diambil
 (kuning)       (biru)         (hijau)            (abu-abu)
```

> 💡 Status diubah **manual oleh petugas** lewat dropdown di halaman detail pesanan. Aplikasi tidak mengubahnya sendiri.

---

## 👤 BAGIAN A — Alur Pelanggan (tanpa login)

### Langkah A1 — Buka beranda (`index.php`)
**Kamu lihat:** judul besar "Pakaian bersih, waktu lebih lega", kartu-kartu layanan beserta harga, dan tombol **Pesan Sekarang**.
**Di belakang layar:** daftar layanan diambil dari database (hanya layanan yang aktif).

### Langkah A2 — Isi form pesanan (`pesan.php`)
**Yang diisi:**
1. Nama lengkap
2. Nomor HP (contoh `081234567890`)
3. Alamat (boleh kosong)
4. **Centang layanan** yang diinginkan (boleh lebih dari satu)
5. Catatan (boleh kosong)

Lalu klik **Kirim Pesanan**.

**Di sisi kanan layar** ada "Ringkasan pesanan" yang bilang biaya *"dihitung setelah berat/jumlah dikonfirmasi"*. Artinya memang belum ada harga.

**Kalau salah isi,** muncul pesan merah, misalnya *"Nomor HP tidak valid"* atau *"Pilih minimal satu layanan"*.

### Langkah A3 — Terima nomor nota (`sukses.php`)
**Kamu lihat:** nomor nota besar seperti `AT-261208-K7M2`.

> ⚠️ **Catat atau foto nomor ini!** Nomor hanya tampil di halaman ini. Kalau halaman ditutup, nomor tidak bisa dilihat lagi (harus tanya admin).

### Langkah A4 — Cek status kapan saja (`cek.php`)
**Yang diisi:** nomor nota + nomor HP yang tadi dipakai.
**Kamu lihat:**
- Badge status (Menunggu / Diproses / Siap Diambil / Sudah Diambil)
- **Garis waktu 4 tahap** yang menunjukkan posisi cucianmu
- Layanan, tanggal masuk, dan estimasi selesai

**Yang TIDAK ditampilkan:** harga dan pembayaran. Untuk itu pelanggan diminta menghubungi admin.

**Kalau nota atau HP salah:** muncul *"Pesanan tidak ditemukan"*. Pesannya sengaja sama untuk dua kesalahan itu, supaya orang tidak bisa menebak-nebak.

### Langkah A5 — Ambil cucian
Saat status **Siap Diambil**, pelanggan datang ke outlet. Petugas mengubah status menjadi **Sudah Diambil**.

---

## 🧑‍🔧 BAGIAN B — Alur Petugas Harian

### Langkah B1 — Masuk (`admin/login.php`)
Isi username dan password, lalu klik masuk.
Akun contoh: `marlina` / `petugas123`.

### Langkah B2 — Lihat dashboard (`admin/index.php`)
**Kamu lihat:**
- 4 kartu angka: pesanan hari ini, sedang diproses, siap diambil, pendapatan hari ini
- **Kotak kuning** kalau ada pesanan pelanggan yang menunggu ditimbang
- Tabel 6 pesanan terbaru
- Daftar stok bahan (hijau "Aman" atau oranye "Perlu dipantau")

> 👉 **Kotak kuning adalah "tugas pertamamu"** hari itu. Klik **Lihat pesanan**.

### Langkah B3 — Timbang dan isi berat
Dua jalur, tergantung asal pesanan:

| Asal pesanan | Yang dilakukan petugas |
|---|---|
| **Dari pelanggan online** (total Rp0) | Buka **Pesanan → Edit** → isi berat/jumlah tiap layanan → simpan. Total dan estimasi selesai terhitung otomatis |
| **Pelanggan datang langsung** | Klik **+ Tambah pesanan** → pilih/isi pelanggan → pilih layanan **beserta berat** → pilih petugas penerima → simpan |

**Di belakang layar:** sistem menghitung `jumlah × harga` untuk tiap layanan, lalu menjumlahkannya jadi total.

### Langkah B4 — Catat proses cucian
Di halaman **detail pesanan**, klik **Catat proses cucian**. Isi:
- **Tahap**: cuci atau kering
- **Mesin**: harus cocok (tahap cuci = mesin cuci, tahap kering = pengering)
- **Berat**: tidak boleh melebihi kapasitas mesin
- **Petugas pelaksana**, waktu mulai, waktu selesai

Lalu ubah status pesanan menjadi **Diproses**.

### Langkah B5 — Catat pemakaian bahan (opsional tapi disarankan)
Buka menu **Pemakaian Bahan** → tambah → pilih proses cucian, bahan (misal deterjen), dan jumlah yang dipakai.

**Efeknya:** stok bahan **berkurang otomatis**. Kalau stok tidak cukup, ditolak.

### Langkah B6 — Catat pembayaran
Di halaman detail pesanan, klik **Catat pembayaran**. Pesanan sudah terpilih otomatis. Isi jumlah, metode, dan jenis (DP / cicilan / pelunasan).

**Aturan:** jumlah tidak boleh melebihi sisa tagihan. Kalau melebihi, muncul pesan merah yang menyebut sisa tagihan.

> 💡 Pembayaran bisa dicatat **kapan saja setelah total terisi**. Bisa DP dulu, pelunasan belakangan.

### Langkah B7 — Selesai dan serahkan
1. Cucian beres → ubah status ke **Siap Diambil**
2. Pelanggan datang → ubah status ke **Sudah Diambil** (tanggal diambil terisi otomatis)

**Peringatan kuning** muncul kalau status "Sudah Diambil" tapi masih ada sisa tagihan. Statusnya tetap tersimpan, ini hanya pengingat.

### Langkah B8 — Keluar
Klik tombol **Keluar** di pojok kanan atas.

---

## 🛠️ BAGIAN C — Alur Admin

Admin bisa semua yang dilakukan petugas, ditambah:

### C1 — Persiapan awal (dilakukan sekali di awal)
Isi data dasar **sebelum** dipakai harian, dengan urutan ini:

| Urutan | Menu | Kenapa harus dulu |
|---|---|---|
| 1 | **Petugas** | Pesanan admin dan proses cucian butuh nama petugas |
| 2 | **Pengguna** | Buat akun login; akun petugas harus dihubungkan ke data petugas |
| 3 | **Layanan** | Harga dan lama pengerjaan; tanpa layanan, pelanggan tidak bisa memesan |
| 4 | **Mesin** | Proses cucian butuh mesin |
| 5 | **Stok Bahan** | Isi stok awal dan batas minimum |

> 🔑 **Ganti password bawaan** (`admin123`, `petugas123`) di menu **Pengguna**.

### C2 — Mengatur harga atau layanan
Menu **Layanan** → Edit. Harga baru hanya berlaku untuk **pesanan baru**. Nota lama tetap memakai harga lamanya.
Layanan yang tidak dijual lagi sebaiknya **dinonaktifkan**, bukan dihapus (karena sudah tercatat di nota lama).

### C3 — Mengatur akun
Menu **Pengguna** (hanya admin). Buat akun, ubah peran, atau nonaktifkan.
Admin tidak boleh menonaktifkan atau menghapus **akunnya sendiri**.

### C4 — Membaca laporan (`admin/laporan.php`)
Pilih rentang tanggal, lalu lihat 5 laporan:

| Laporan | Dipakai untuk |
|---|---|
| Rekap pembayaran per hari | Berapa uang masuk |
| Layanan paling banyak dipesan | Layanan terlaris |
| Cucian selesai belum diambil | Siapa yang perlu dihubungi |
| Pesanan belum lunas | Siapa yang masih berutang |
| Stok bahan menipis | Apa yang perlu dibeli |

---

## 📋 BAGIAN D — Ringkasan "Siapa Mengerjakan Apa"

| Tugas | Pelanggan | Petugas | Admin |
|---|:---:|:---:|:---:|
| Lihat layanan | ✅ | ✅ | ✅ |
| Buat pesanan online | ✅ | | |
| Cek status pesanan | ✅ | ✅ | ✅ |
| Buat pesanan di kasir | | ✅ | ✅ |
| Timbang & isi berat | | ✅ | ✅ |
| Catat proses cucian & bahan | | ✅ | ✅ |
| Catat pembayaran | | ✅ | ✅ |
| Ubah status pesanan | | ✅ | ✅ |
| Kelola layanan, mesin, stok, petugas | | ✅ | ✅ |
| Lihat laporan | | ✅ | ✅ |
| **Kelola akun pengguna** | | ❌ | ✅ |

---

## 🧪 BAGIAN E — Dua Contoh Lengkap

### Contoh 1 — Pesanan online (Rina, 3 kg Cuci Setrika)

| # | Siapa | Aksi | Hasil |
|---|---|---|---|
| 1 | Rina | Isi form, pilih *Cuci Setrika* | Nota `AT-…` terbit, total **Rp0** |
| 2 | Rina | Cek status | **Menunggu** |
| 3 | Petugas | Lihat kotak kuning di dashboard | Tahu ada pesanan baru |
| 4 | Petugas | Edit pesanan, isi **3 kg** | Total = 3 × 8.000 = **Rp24.000** |
| 5 | Petugas | Catat proses: cuci, Mesin Cuci 1, 3 kg | Tersimpan |
| 6 | Petugas | Ubah status ke **Diproses** | Badge biru |
| 7 | Rina | Bayar DP Rp10.000 → petugas catat | Sisa tagihan **Rp14.000** |
| 8 | Petugas | Ubah status ke **Siap Diambil** | Badge hijau |
| 9 | Rina | Datang, bayar sisa Rp14.000 → catat *pelunasan* | Sisa **Rp0** |
| 10 | Petugas | Ubah status ke **Sudah Diambil** | Selesai ✅ |

### Contoh 2 — Pelanggan datang langsung (Budi, 1 bedcover)

| # | Siapa | Aksi | Hasil |
|---|---|---|---|
| 1 | Petugas | **+ Tambah pesanan**, pilih Budi, *Bedcover* jumlah 1, pilih petugas penerima | Total **Rp25.000** (1 × 25.000) |
| 2 | Petugas | Catat pembayaran lunas Rp25.000 | Sisa Rp0 |
| 3 | Petugas | Ubah status sesuai perkembangan | … |

---

## ✅ Cek Pemahaman

1. Siapa yang mengubah status pesanan, dan di mana?
2. Kenapa pelanggan tidak bisa melihat harga di halaman cek status?
3. Apa yang terjadi kalau petugas mencatat pembayaran melebihi tagihan?
4. Apa yang harus diisi admin lebih dulu sebelum aplikasi dipakai harian?

Lanjut: **[03 — Peta file →](03-peta-file.md)**
