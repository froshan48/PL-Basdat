# 07 — Halaman Admin

[← Halaman pelanggan](06-halaman-pelanggan.md) | [Berikutnya: Kamus tampilan →](08-kamus-tampilan.md)

Semua halaman di folder `admin/` **wajib login**. Kalau belum login, otomatis dilempar ke halaman login.

---

## 0. Kerangka Tampilan Admin

```
┌──────────────┬────────────────────────────────────────────────┐
│ MENU KIRI    │  Judul halaman · nama user · tombol [Keluar]    │
│              ├────────────────────────────────────────────────┤
│ Dashboard    │                                                │
│ Pesanan      │  (pesan hijau / merah / kuning)                │
│ Pelanggan    │                                                │
│ Layanan      │  ISI HALAMAN                                   │
│ Petugas      │                                                │
│ Proses Cucian│                                                │
│ Mesin        │                                                │
│ Pembayaran   │                                                │
│ Stok Bahan   │                                                │
│ Pemakaian B. │                                                │
│ Laporan      │                                                │
│ Pengguna *   │   * hanya tampil untuk admin                   │
└──────────────┴────────────────────────────────────────────────┘
```

- Menu yang sedang dibuka **disorot**.
- **Dialog hapus:** tombol Hapus tidak langsung menghapus. Muncul kotak *"Hapus data ini?"* dengan tombol **Batal** dan **Ya, hapus**. Ini dibuat dengan JavaScript kecil di `admin_footer()` yang membaca atribut `data-confirm`.

---

## 1. `login.php` — Masuk

| Hal | Penjelasan |
|---|---|
| Isi | Username + password |
| Sudah login | Langsung ke dashboard |
| Batas percobaan | **6 kali per 10 menit** → "Terlalu banyak percobaan masuk. Coba lagi dalam beberapa menit." |
| Salah | *"Username atau password salah, atau akun tidak aktif."* (satu pesan umum, tidak membocorkan mana yang salah) |
| Berhasil | Ke dashboard |

**Kenapa `logout.php` pakai tombol (POST), bukan link biasa?** Supaya orang jahat tidak bisa memaksa kamu keluar hanya dengan menyisipkan link atau gambar tersembunyi di halaman lain.

---

## 2. `index.php` — Dashboard

### Empat kartu angka

| Kartu | Artinya | Teks kecil di bawahnya |
|---|---|---|
| **Pesanan hari ini** | Nota yang **dibuat** hari ini | Perbandingan dengan kemarin |
| **Sedang diproses** | **Semua** pesanan berstatus Diproses (kapan pun dibuat) | "N menunggu diproses" = jumlah berstatus Menunggu |
| **Siap diambil** | Pesanan berstatus Siap Diambil | "Menunggu pelanggan" |
| **Pendapatan hari ini** | Uang yang **diterima** hari ini | Perbandingan dengan kemarin |

> ⚠️ **Pendapatan hari ini ≠ nilai pesanan baru.** Angka ini dari tabel pembayaran. Pesanan besar yang belum dibayar menambah "Pesanan hari ini", tapi tidak menambah "Pendapatan hari ini". DP ikut terhitung.

### Cara membaca teks "dari kemarin"

| Keadaan | Tulisan |
|---|---|
| Kemarin 0, hari ini lebih dari 0 | "Naik dari kemarin" (menghindari pembagian dengan nol) |
| Kemarin 0, hari ini 0 | "Sama seperti kemarin" |
| Selain itu | Persen perubahan, contoh `+25%` |

### Bagian lain
- **Kotak kuning:** *"N pesanan dari halaman public menunggu konfirmasi berat/jumlah."* Muncul kalau ada pesanan `public` berstatus Menunggu. Tautannya langsung menyaring daftar ke status itu.
- **Pesanan terbaru:** 6 terakhir. Beberapa layanan digabung jadi satu sel (contoh "Bedcover, Cuci Kering Lipat"). Total 0 tampil **"Menunggu berat"**.
- **Aktivitas hari ini:** pesanan baru, proses selesai, pembayaran masuk.
- **Stok bahan:** stok ≤ minimum → oranye **"Perlu dipantau"**; selain itu hijau **"Aman"**.

---

## 3. `pesanan.php` — Daftar Pesanan

| Fitur | Cara kerja |
|---|---|
| **Cari** | Di nota, nama, atau no HP (pakai `LIKE`) |
| **Filter status** | Dropdown; digabung dengan pencarian |
| **Halaman** | 15 baris per halaman |
| **Kolom Sumber** | Badge `Public` atau `Admin` |
| **Tombol** | Detail, Edit, Hapus |
| **Kosong** | "Belum ada pesanan…" atau "Tidak ada pesanan yang cocok dengan pencarian." |

---

## 4. `pesanan_form.php` — Tambah / Edit Pesanan

### Bagian formulir
1. **Pelanggan:** pilih yang sudah ada, atau pilih "+ Pelanggan baru" lalu isi nama/HP/alamat. Kalau nama + HP sudah ada, tidak dibuat dobel.
2. **Layanan (baris yang bisa ditambah):** pilih layanan + isi berat/jumlah. **+ Tambah layanan** menyalin baris baru, **Hapus** membuang baris (minimal sisa 1).
3. **Petugas penerima** (wajib untuk pesanan admin), **status**, **biaya antar jemput**, **catatan**.

### "Estimasi total: Rp…"
Dihitung oleh **JavaScript di browser** hanya sebagai bantuan: jumlah × harga di tiap baris. Angka **resmi** dihitung ulang oleh server saat disimpan.

> Nuansa: saat edit, server mempertahankan **harga lama** untuk layanan yang sama, sedangkan estimasi di layar memakai harga **sekarang**. Kalau harga sempat naik, dua angka itu bisa berbeda.

### Saat disimpan
Diperiksa: status valid, antar jemput angka ≥ 0, semua jumlah angka ≥ 0, pelanggan valid. Lalu `Pesanan::create()` atau `update()`.

**Mengisi berat pesanan online:** setelah ditimbang, petugas edit pesanan → isi berat → total dan estimasi dihitung ulang → kotak "Berat belum diisi" hilang.

---

## 5. `pesanan_detail.php` — Detail Pesanan

| Blok | Isinya |
|---|---|
| Kepala | Nota, waktu masuk, asal ("Dibuat pelanggan (public)" / "Dibuat petugas"), badge status |
| Data | Nama, WhatsApp, alamat, petugas penerima, estimasi, tanggal diambil, catatan |
| Rincian layanan | Layanan, jumlah, harga satuan (snapshot), subtotal |
| Kotak kuning | Muncul kalau total = 0: *"Berat/jumlah belum diisi…"* |
| Ringkasan uang | Biaya layanan, antar jemput, **Total tagihan**, Sudah dibayar, **Sisa tagihan** |
| Ubah status | Dropdown + "Simpan status" |
| Tombol | Edit pesanan · Catat pembayaran · Catat proses cucian · Hapus |
| Dua kartu bawah | Riwayat pembayaran · Proses cucian |

**Sisa tagihan:** oranye bila masih ada sisa, hijau bila sudah 0.

### Kenapa tombol "Catat pembayaran" langsung terisi nota yang benar?
Link-nya membawa ID pesanan: `master.php?t=pembayaran&a=new&id_pesanan=P007`. Mesin CRUD membaca `id_pesanan` dari alamat itu dan memilihkannya di dropdown. Jadi petugas tidak perlu memilih ulang.

### Peringatan "Pesanan ditandai sudah diambil, tetapi masih ada sisa tagihan."
Muncul kalau status diubah ke **Sudah Diambil** padahal pembayaran belum lunas. Status **tetap tersimpan** (tidak diblokir). Ini hanya pengingat, karena kadang pelanggan mengambil dulu dan membayar belakangan.

---

## 6. `master.php` — 9 Menu Data

Isinya hanya 3 baris. Semua pekerjaan diserahkan ke `crud_run()`.

| Menu | Kolom di tabel | Catatan |
|---|---|---|
| Pelanggan | ID, Nama, No. HP, Alamat, Terdaftar | HP otomatis disamakan formatnya |
| Layanan | ID, Layanan, Satuan, Harga, Estimasi (jam), Status | Status: badge **Aktif / Nonaktif** |
| Petugas | ID, Nama, No. HP | — |
| Mesin | ID, Nama, Jenis, Kapasitas, Status | Status (tersedia/dipakai/rusak) diatur manual |
| Stok Bahan | ID, Bahan, Stok, Satuan, Stok minimum | Badge **"Menipis"** bila stok ≤ minimum |
| Proses Cucian | ID, **Nota**, Tahap, Mesin, Petugas, Berat, Mulai, Selesai | Kolom "Nota" menampilkan nomor nota (bukan ID pesanan) |
| Pembayaran | ID, Nota, Tanggal, Jumlah, Metode, Jenis | Tidak boleh melebihi tagihan |
| Pemakaian Bahan | ID, Proses, Bahan, Jumlah dipakai | Stok berubah otomatis |
| Pengguna | ID, Username, Peran, Petugas, Status | **Khusus admin** |

Semua daftar punya: kotak cari, tombol **+ Tambah**, **Edit/Hapus**, 15 baris per halaman. Kalau kosong: *"Belum ada data. Klik "Tambah" untuk membuat data pertama."*

---

## 7. `laporan.php` — 5 Laporan

**Filter:** Dari tanggal / Sampai tanggal. Bawaan: tanggal 1 bulan ini sampai hari ini.

| Laporan | Ikut filter tanggal? | Cara kerja | Gunanya |
|---|:---:|---|---|
| **Rekap pembayaran per hari** | ✅ | Kelompokkan pembayaran per tanggal; ada baris "Total periode" | Uang masuk harian |
| **Layanan paling banyak dipesan** | ✅ (tanggal pesanan masuk) | Hitung jumlah transaksi dan jumlah per layanan | Layanan terlaris |
| **Cucian selesai, belum diambil** | ❌ selalu terkini | Status Siap Diambil | Daftar yang perlu dihubungi |
| **Pesanan belum lunas** | ❌ selalu terkini | Tagihan lebih besar dari total pembayaran; hanya total > 0 | Daftar utang pelanggan |
| **Stok bahan menipis** | ❌ selalu terkini | Stok ≤ minimum | Daftar belanja |

**Catatan di rekap:** *"Penerimaan pembayaran yang tercatat, bukan nilai seluruh pesanan masuk."* Jadi ini laporan **kas masuk**, bukan omzet.

**Kenapa pesanan online yang belum ditimbang tidak ada di "belum lunas"?** Karena syaratnya total lebih dari 0. Tagihan Rp0 belum dianggap utang.

**Kenapa dua laporan pakai tanggal berbeda?** Rekap pembayaran memakai tanggal **bayar**. Layanan terlaris memakai tanggal pesanan **masuk**.

---

## ✅ Cek Pemahaman

1. Apa beda "Pesanan hari ini" dan "Pendapatan hari ini"?
2. Apa yang terjadi kalau kamu klik "Catat pembayaran" dari halaman detail?
3. Laporan mana yang tidak ikut filter tanggal, dan kenapa?
4. Kenapa tombol Hapus memakai dialog konfirmasi?

Lanjut: **[08 — Kamus tampilan →](08-kamus-tampilan.md)**
