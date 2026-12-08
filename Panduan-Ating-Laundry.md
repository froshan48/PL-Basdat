# 📘 Panduan Lengkap Ating Laundry
### Memahami alur kerja, kode, dan tampilan — siap untuk presentasi dan tanya-jawab dosen

> **Aplikasi:** Ating Laundry — sistem pemesanan & pengelolaan laundry berbasis web
> **Teknologi:** PHP 8 (tanpa framework) + MySQL/MariaDB (PDO) + HTML/CSS + sedikit JavaScript
> **Jumlah file:** 36 file (±1.600 baris PHP, 11 tabel)
> **Catatan:** Dokumen ini disusun dengan membaca seluruh kode sumber. Sebelum presentasi, sebaiknya jalankan sekali di XAMPP supaya angka/tampilan pada bagian demo cocok dengan yang kamu lihat sendiri.

---

## 0. Cara memakai dokumen ini

| Kalau kamu ingin... | Buka bagian |
|---|---|
| Paham gambaran besar dalam 5 menit | **1, 3** |
| Tahu fungsi setiap file | **2** |
| Menjelaskan database & relasinya | **4** |
| Menjelaskan "kode ini jalannya bagaimana" | **5, 6, 7** |
| Dosen tanya **"ini tampilan apa & kenapa muncul?"** | **8** ⭐ (paling penting) |
| Latihan demo live | **10** |
| Antisipasi pertanyaan dosen | **11** |
| Jujur soal kekurangan sistem | **12** |

**Pola jawaban yang aman saat ditanya dosen (rumus 3 langkah):**
1. **Apa** → "Tampilan ini menunjukkan …"
2. **Kenapa** → "Muncul karena di kode … kondisi … terpenuhi (sebut file-nya)"
3. **Tujuan bisnis** → "Dibuat begitu supaya …"

---

## 1. Gambaran Umum

### 1.1 Apa itu Ating Laundry?
Aplikasi web untuk sebuah outlet laundry di Balikpapan. Ada **dua "sisi"** dalam satu proyek:

| | 🌐 Sisi **Public** (pelanggan) | 🔐 Sisi **Admin** (petugas/admin) |
|---|---|---|
| Perlu login? | **Tidak** | **Ya** |
| Lokasi file | folder utama (`index.php`, `pesan.php`, `sukses.php`, `cek.php`) | folder `admin/` |
| Tujuan | Lihat layanan, buat pesanan, cek status | Kelola pesanan, pembayaran, proses cuci, stok, laporan |

### 1.2 Dua peran pengguna di sisi admin
| Peran | Hak akses |
|---|---|
| `admin` | Semua menu, **termasuk** menu **Pengguna** (kelola akun login) |
| `petugas` | Semua menu **kecuali** Pengguna |

### 1.3 Ide desain yang perlu kamu hafal (sering ditanyakan)
1. **Tanpa framework** → semua ditulis manual, jadi mudah dijelaskan baris per baris.
2. **Pelanggan tidak punya akun** → cukup nama + nomor HP; pesanan dilacak dengan **nomor nota + nomor HP**.
3. **Pesanan public belum ada harga** → pelanggan tidak tahu berat cucian, jadi `jumlah = 0` dan `total_biaya = 0`; petugas yang menimbang lalu mengisi.
4. **Harga di-"snapshot"** → harga disalin ke `detail_pesanan.harga_satuan` saat pesanan dibuat, jadi kalau harga layanan naik nanti, nota lama tidak berubah.
5. **CRUD generik** → 9 tabel master dikelola oleh **satu** mesin (`crud.php`) yang dikonfigurasi lewat `tables.php`. Tidak perlu 9 file terpisah.
6. **Aturan bisnis dijaga di kode** (bukan hanya di tampilan): pembayaran tak boleh melebihi tagihan, stok tak boleh minus, dll.

---

## 2. Peta File (36 file)

```
ating-laundry/
├── .htaccess                  ← blok akses web ke file .sql .md .txt
├── index.php                  ← PUBLIC: beranda (hero, layanan, cara kerja, lokasi)
├── pesan.php                  ← PUBLIC: form buat pesanan
├── sukses.php                 ← PUBLIC: tampilkan nomor nota setelah berhasil
├── cek.php                    ← PUBLIC: cek status (nota + no HP)
├── README.txt                 ← cara pasang & aturan bisnis
├── README-GAMBAR.txt          ← panduan menambah gambar
│
├── admin/                     ← semua WAJIB login
│   ├── login.php              ← form masuk
│   ├── logout.php             ← keluar (POST + CSRF)
│   ├── index.php              ← dashboard ringkasan
│   ├── pesanan.php            ← daftar pesanan + cari + filter + hapus
│   ├── pesanan_form.php       ← tambah / edit pesanan (multi layanan)
│   ├── pesanan_detail.php     ← detail, ubah status, riwayat bayar & proses
│   ├── master.php             ← pintu masuk CRUD generik (3 baris!)
│   └── laporan.php            ← 5 laporan
│
├── includes/                  ← "otak" aplikasi (diblok dari akses web)
│   ├── bootstrap.php          ← dipanggil di awal SETIAP halaman
│   ├── Database.php           ← pembungkus PDO (run/all/one/val)
│   ├── Auth.php               ← login, logout, cek peran
│   ├── helpers.php            ← fungsi bantu (e, rupiah, tgl, csrf, nota, stok…)
│   ├── Pesanan.php            ← class Pelanggan & Pesanan (logika bisnis inti)
│   ├── layout.php             ← kerangka HTML (header/footer public & admin)
│   ├── tables.php             ← KONFIGURASI 9 tabel master
│   └── crud.php               ← mesin CRUD generik (baca tables.php)
│
├── config/
│   ├── config.php             ← koneksi DB + info usaha
│   └── .htaccess              ← "Require all denied"
├── database/db_laundry.sql    ← skema + data contoh
└── assets/
    ├── style.css              ← seluruh tampilan (±22 KB)
    └── images/README-GAMBAR.txt
```

### 2.1 Fungsi tiap file inti (ringkas)

| File | Peran satu kalimat | Dipanggil oleh |
|---|---|---|
| `bootstrap.php` | Start session, muat config, hitung `BASE_URL`, muat semua class/helper | **Semua** halaman |
| `Database.php` | Satu koneksi PDO + 4 jalan pintas query | Semua yang butuh data |
| `Auth.php` | Verifikasi password, simpan `$_SESSION['user']`, batasi akses | Halaman admin |
| `helpers.php` | Alat kecil dipakai di mana-mana | Semua |
| `Pesanan.php` | Buat/ubah/hapus pesanan **dalam transaksi** | `pesan.php`, `pesanan_form.php`, `pesanan_detail.php` |
| `layout.php` | Cetak `<head>`, menu, footer | Semua halaman |
| `tables.php` | Kamus: tabel apa, kolom apa, validasi apa | `crud.php` |
| `crud.php` | Daftar + form + simpan + hapus untuk tabel apa pun | `admin/master.php` |

### 2.2 Kenapa `includes/` dan `config/` ada `.htaccess` "Require all denied"?
Supaya file PHP internal (berisi kredensial DB & logika) **tidak bisa dibuka langsung lewat URL**. Contoh: `http://localhost/ating-laundry/config/config.php` akan ditolak (403). `.htaccess` di root juga memblokir `.sql`, `.md`, `.txt` agar skema database & README tidak bisa diunduh orang luar.

> ⚠️ Karena aturan itu, file dokumen `.md` ini **tidak bisa dibuka lewat browser** kalau ditaruh di folder proyek — buka lewat editor (VS Code) atau GitHub saja.

---

## 3. Alur Kerja Bisnis End-to-End

### 3.1 Siklus hidup satu pesanan (versi pelanggan public)

```
 PELANGGAN                                  SISTEM / PETUGAS
 ─────────                                  ─────────────────
 1. Buka index.php
    lihat layanan & harga
          │
 2. Klik "Pesan Sekarang"
    → pesan.php: isi nama, HP,
      alamat (opsional), centang layanan
          │
          ▼ kirim form (POST)
                                      3. Validasi + anti-bot + CSRF
                                      4. Pesanan::create()  [TRANSAKSI]
                                         ├─ cari/buat pelanggan
                                         ├─ buat id (P008) & nota (AT-261208-K7M2)
                                         ├─ simpan detail (jumlah=0, subtotal=0)
                                         └─ estimasi_selesai = masuk + durasi terlama
          │
 5. sukses.php: tampil NOTA
    (hanya sekali, dari session)
          │
 6. cek.php: nota + HP  ──────────►   Tampilkan status + estimasi
                                      (TIDAK tampilkan harga)
                                                │
                                      7. Petugas lihat alert di dashboard:
                                         "N pesanan public menunggu konfirmasi berat"
                                      8. Petugas timbang → Edit pesanan → isi berat
                                         → total_biaya terhitung
                                      9. Catat Proses Cucian (cuci → kering)
                                         + Pemakaian Bahan (stok berkurang otomatis)
                                      10. Pelanggan bayar → Catat Pembayaran
                                          (DP / cicilan / pelunasan)
                                      11. Ubah status: Diproses → Siap Diambil
          │
 12. Cek status: "Siap Diambil"
 13. Datang ambil ───────────────►    Ubah status: Sudah Diambil
                                      (tanggal_diambil terisi otomatis)
```

### 3.2 Versi petugas (pesanan dibuat dari dashboard)
Sama seperti di atas, tetapi **langkah 2–5 diganti**: petugas klik **+ Buat Pesanan** → pilih/ketik pelanggan → pilih layanan **beserta berat** → total langsung terhitung. Bedanya: **petugas penerima wajib diisi** dan `sumber_pesanan = 'admin'`.

### 3.3 Empat status pesanan

```
 diterima ───► diproses ───► selesai ───► diambil
 "Menunggu"    "Diproses"    "Siap Diambil"  "Sudah Diambil"
  (kuning)       (biru)        (hijau)         (abu-abu)
```

| Nilai di database | Label di layar | Arti dalam praktik | Warna badge (`style.css`) |
|---|---|---|---|
| `diterima` | **Menunggu** | Pesanan masuk, belum dikerjakan | Kuning |
| `diproses` | **Diproses** | Sedang dicuci/dikeringkan/disetrika | Biru |
| `selesai` | **Siap Diambil** | Cucian beres, menunggu pelanggan | Hijau mint |
| `diambil` | **Sudah Diambil** | Selesai total | Abu-abu |

> 💡 **Kenapa label berbeda dari nilai database?** Nilai database singkat & stabil (dipakai di kode), label dibuat ramah pelanggan. Pemetaannya ada di satu tempat: konstanta `STATUS_LABEL` di `helpers.php`. Kalau mau ganti kata, cukup ubah di sana.

> ⚠️ **Status diubah manual** (lewat dropdown di halaman detail). Mencatat "Proses Cucian" **tidak** otomatis mengubah status pesanan. Lihat bagian 12.

---

## 4. Database `db_laundry`

### 4.1 Diagram relasi (ERD sederhana)

```
                    ┌─────────────┐
                    │  pelanggan  │
                    └──────┬──────┘
                           │ 1
                           │
                           │ N
 ┌─────────┐ 0..1    N ┌───┴────────┐ 1      N ┌─────────────────┐ N      1 ┌──────────┐
 │ petugas │───────────│  PESANAN   │──────────│ detail_pesanan  │──────────│ layanan  │
 └───┬─────┘ (penerima)└─┬────────┬─┘          └─────────────────┘          └──────────┘
     │ 0..1              │ 1      │ 1
     │ 1                 │ N      │ N
 ┌───┴─────┐      ┌──────┴───┐ ┌──┴──────────┐ N     1 ┌─────────┐
 │pengguna │      │pembayaran│ │proses_cucian│─────────│  mesin  │
 │ (login) │      └──────────┘ └──┬──────┬───┘         └─────────┘
 └─────────┘                      │ 1    │ N → petugas (pelaksana)
                                  │ N
                          ┌───────┴────────┐ N     1 ┌─────────┐
                          │pemakaian_bahan │─────────│  bahan  │
                          └────────────────┘         └─────────┘
```

**Cara membaca (kalimat siap pakai):**
- Satu **pelanggan** bisa punya banyak **pesanan**.
- Satu **pesanan** punya banyak **detail** (karena boleh pilih beberapa layanan), banyak **pembayaran** (DP lalu pelunasan), dan banyak **proses cucian** (tahap cuci, lalu kering).
- Satu **proses cucian** memakai satu **mesin**, dikerjakan satu **petugas**, dan memakai banyak **bahan** (lewat `pemakaian_bahan`).
- `pengguna` (akun login) menempel ke `petugas` secara opsional — admin murni tidak perlu data petugas.

### 4.2 Kamus tabel

| Tabel | Kunci utama (PK) | Isi pokok | Format ID |
|---|---|---|---|
| `pelanggan` | `id_pelanggan` | nama, no_hp, alamat, catatan, tanggal_daftar | `C001` |
| `petugas` | `id_petugas` | nama, no_hp (pegawai laundry) | `PT01` |
| `pengguna` | `id_pengguna` (auto) | username, password (hash), role, status_aktif, id_petugas | angka 1,2,3… |
| `layanan` | `id_layanan` | nama, satuan (kg/pcs), harga, estimasi_durasi_jam, status_aktif | `L01` |
| `mesin` | `id_mesin` | nama, jenis (cuci/pengering), kapasitas_kg, status | `M001` |
| `bahan` | `id_bahan` | nama, satuan, stok, stok_minimum | `B01` |
| `pesanan` | `id_pesanan` | no_nota, pelanggan, petugas, sumber, tanggal, status, total_biaya, biaya_antar_jemput | `P001` |
| `detail_pesanan` | `id_detail` | pesanan, layanan, jumlah, harga_satuan, subtotal | `D001` |
| `proses_cucian` | `id_proses` | pesanan, mesin, petugas, tahap, berat, waktu mulai/selesai | `PR001` |
| `pembayaran` | `id_pembayaran` | pesanan, tanggal, jumlah, metode, jenis | `BY001` |
| `pemakaian_bahan` | `id_pemakaian` | proses, bahan, jumlah_dipakai | `PB001` |

### 4.3 Kolom penting & alasan desainnya

| Kolom | Keterangan | Kenapa begitu? |
|---|---|---|
| `pesanan.no_nota` **UNIQUE** | Nomor nota yang dilihat pelanggan | Dipisah dari `id_pesanan` (P001, berurutan & mudah ditebak). Nota dibuat **acak** supaya orang lain sulit menebak nota milik pelanggan lain |
| `pesanan.id_petugas` **NULL** boleh | Petugas penerima | Pesanan dari halaman public belum punya petugas |
| `pesanan.sumber_pesanan` ENUM `public`/`admin` | Asal pesanan | Untuk badge "Public/Admin" dan alert dashboard |
| `pesanan.total_biaya` default 0 | Biaya layanan | Pesanan public = 0 sampai berat dikonfirmasi → tampil **"Menunggu berat"** |
| `pesanan.biaya_antar_jemput` | Ongkos antar jemput | Tagihan = `total_biaya + biaya_antar_jemput` |
| `pesanan.estimasi_selesai` | Perkiraan selesai | `tanggal_masuk` + **durasi terlama** dari layanan yang dipilih |
| `detail_pesanan.harga_satuan` | **Salinan** harga saat pesan | *Snapshot* — nota lama tidak ikut berubah bila harga layanan diubah |
| `detail_pesanan` `ON DELETE CASCADE` | Hapus pesanan → detail ikut terhapus | Detail tak berguna tanpa pesanan |
| `pengguna.id_petugas` **UNIQUE + NULL** | Satu petugas maksimal satu akun | Admin boleh `NULL` (banyak NULL tetap lolos UNIQUE) |
| `layanan.status_aktif` | Layanan ditampilkan atau tidak | Layanan lama **dinonaktifkan, bukan dihapus**, agar riwayat nota tetap utuh |
| `pembayaran.jenis_bayar` ENUM `DP/cicilan/pelunasan` | Jenis setoran | Mendukung bayar bertahap |
| `proses_cucian.tahap` ENUM `cuci/kering` | Tahap mesin | Dipakai validasi: tahap cuci harus mesin cuci |
| `bahan.stok_minimum` | Batas peringatan | Memicu label **"Menipis" / "Perlu dipantau"** |

### 4.4 Aturan integritas (FOREIGN KEY)
Semua relasi memakai `FOREIGN KEY`. Akibat nyata di layar:
- Menghapus **pelanggan/layanan/mesin/petugas/bahan** yang masih dipakai data lain → MySQL menolak → muncul pesan **"Data tidak dapat dihapus karena masih dipakai oleh data lain."** (ditangkap di `crud_delete`).
- Menghapus **pesanan** yang sudah punya pembayaran/proses → ditolak oleh kode `Pesanan::delete` dengan pesan yang lebih ramah (lihat bagian 8).

### 4.5 Data contoh (seed) — hafalkan ini untuk demo

**Layanan**

| ID | Nama | Satuan | Harga | Estimasi |
|---|---|---|---|---|
| L01 | Cuci Kering Lipat | kg | Rp6.000 | 48 jam |
| L02 | Cuci Setrika | kg | Rp8.000 | 48 jam |
| L03 | Setrika Saja | kg | Rp5.000 | 24 jam |
| L04 | Express Cuci Setrika | kg | Rp11.000 | 6 jam |
| L05 | Bedcover | pcs | Rp25.000 | 72 jam |
| L06 | Selimut | pcs | Rp20.000 | 72 jam |

**Akun login awal** (menurut `README.txt` & komentar di SQL — ganti setelah dipakai)

| Username | Password | Peran |
|---|---|---|
| `admin` | `admin123` | admin |
| `marlina` | `petugas123` | petugas (terhubung ke PT01) |

> Password di database tersimpan sebagai **hash bcrypt** (`$2y$12$…`), bukan teks asli.

**Pesanan contoh**

| ID | Nota | Pelanggan | Status | Total | Dibayar | Cerita singkat |
|---|---|---|---|---|---|---|
| P001 | AT-20261025-001 | Andi (C001) | diproses | 30.000 | 30.000 | 5 kg Cuci Kering Lipat, **lunas** |
| P002 | AT-20261025-002 | Siti (C002) | diproses | 40.000 | 20.000 | 5 kg Cuci Setrika, **DP** → sisa 20.000 |
| P003 | AT-20261026-001 | Budi (C003) | selesai | 31.000 | 0 | Bedcover + 1 kg; **belum diambil & belum dibayar** |
| P004 | AT-20261026-002 | Nanda (C004) | diambil | 33.000 | 33.000 | Express 3 kg, lunas QRIS |
| P005 | AT-20261027-001 | Dimas (C005) | diambil | 40.000 | 40.000 | 2 selimut, **DP 10.000 + pelunasan 30.000** |
| P006 | AT-DEMO-K7M2 | Rina (C006) | diterima | **0** | 0 | **Pesanan public**, berat belum dikonfirmasi |
| P007 | AT-DEMO-HARI1 | Andi (C001) | diproses | 32.000 | 15.000 | Dibuat "hari ini", DP 15.000 → sisa 17.000 |

> 💡 P001–P005 sengaja dibuat mewakili **setiap kondisi** (lunas, DP, belum bayar, belum diambil, sudah diambil) supaya setiap laporan punya isi saat didemokan. P006 mewakili pesanan public, P007 membuat dashboard "hari ini" tidak kosong (memakai `NOW()` saat database diimpor).

> ⚠️ Nomor nota data contoh (`AT-20261025-001`) **formatnya berbeda** dari nota yang dibuat aplikasi (`AT-yymmdd-XXXX`, contoh `AT-261208-K7M2`). Itu wajar — data contoh dibuat manual. Kalau dosen bertanya, jawab: generator nota ada di fungsi `new_nota()` di `helpers.php`.

### 4.6 Rumus hitungan (menjelaskan angka di layar)

```
subtotal          = jumlah × harga_satuan
total_biaya       = Σ subtotal semua detail
total tagihan     = total_biaya + biaya_antar_jemput
sisa tagihan      = total tagihan − Σ pembayaran      (tidak pernah di bawah 0 di tampilan)
estimasi_selesai  = tanggal_masuk + MAX(estimasi_durasi_jam layanan yang dipilih)
```
Contoh P007: 4 kg × Rp8.000 = **32.000** → bayar DP 15.000 → sisa **17.000**.

---

## 5. Alur Kode Inti (di balik layar)

### 5.1 Apa yang terjadi saat SATU halaman dibuka?

```
Browser minta  /ating-laundry/cek.php
        │
        ▼
 cek.php  →  require includes/bootstrap.php
                │
                ├─ 1. session_start()  (cookie httponly + SameSite=Lax)
                ├─ 2. muat config/config.php  (DB_*, APP_NAME, OUTLET_*, zona waktu Asia/Makassar)
                ├─ 3. hitung BASE_URL  (otomatis; buang "/admin" bila di folder admin)
                └─ 4. muat Database, helpers, Auth, Pesanan, layout
        │
        ▼
 Kode halaman: baca $_POST/$_GET → validasi → query → siapkan data
        │
        ▼
 public_header() / admin_header()  → cetak <head> + menu
        │
        ▼
 HTML isi halaman (campur PHP: e($x), foreach, if)
        │
        ▼
 public_footer() / admin_footer()
```

**Kenapa `BASE_URL` dihitung otomatis?** Supaya aplikasi bisa ditaruh di folder mana saja (`/ating-laundry/`, root, atau subfolder lain) tanpa mengubah link satu per satu. Semua link dibuat lewat `url('...')`.

### 5.2 `Database.php` — satu pintu ke MySQL

| Method | Mengembalikan | Dipakai untuk |
|---|---|---|
| `Database::pdo()` | objek PDO (dibuat sekali — *singleton*) | transaksi (`beginTransaction`) |
| `Database::run($sql,$params)` | statement | INSERT / UPDATE / DELETE |
| `Database::all(...)` | semua baris (array) | daftar/tabel |
| `Database::one(...)` | satu baris atau `null` | detail satu data |
| `Database::val(...)` | satu nilai | `COUNT(*)`, `SUM(...)`, `MAX(...)` |

Opsi PDO yang penting dijelaskan:

| Opsi | Efek | Alasan |
|---|---|---|
| `ERRMODE_EXCEPTION` | Error SQL jadi *exception* | Bisa ditangkap `try/catch` & memicu rollback |
| `FETCH_ASSOC` | Hasil berupa `['kolom'=>nilai]` | Kode lebih mudah dibaca |
| `EMULATE_PREPARES = false` | Prepared statement asli di server | Perlindungan SQL injection lebih kuat |
| `MYSQL_ATTR_FOUND_ROWS = true` | `rowCount()` menghitung baris yang **cocok**, bukan yang berubah | Penting untuk logika stok (5.5) |
| `SET time_zone = date('P')` | Jam MySQL disamakan dengan PHP (WITA, +08:00) | `NOW()` di SQL dan `date()` di PHP konsisten |

Kalau koneksi gagal → HTTP 500 dengan pesan **"Koneksi database gagal. Periksa config/config.php dan pastikan db_laundry sudah diimpor."**

### 5.3 `Auth.php` — login & hak akses

**Alur `Auth::login()`**
1. Cari user: `username = ?` **dan** `status_aktif = 1` (di-JOIN ke `petugas` untuk nama).
2. `password_verify()` membandingkan password yang diketik dengan hash di database. (Kode tetap menjalankan verifikasi walau user tidak ada — sesuai komentar kode, supaya waktu respons seragam dan penyerang sulit membedakan "username salah" vs "password salah".)
3. Jika cocok → `session_regenerate_id(true)` (ganti ID sesi, **mencegah *session fixation***) → simpan `$_SESSION['user']` = id, username, role, id_petugas, nama.

| Method | Fungsi |
|---|---|
| `Auth::check()` | Sudah login? |
| `Auth::require()` | Belum login → redirect ke `admin/login.php` |
| `Auth::isAdmin()` | Peran = admin? |
| `Auth::requireAdmin()` | Bukan admin → flash **"Menu ini hanya dapat diakses oleh admin."** lalu ke dashboard |
| `Auth::logout()` | Kosongkan & hancurkan sesi |

### 5.4 `helpers.php` — kotak peralatan

| Fungsi | Fungsi singkat | Contoh hasil |
|---|---|---|
| `e($v)` | Escape HTML (`htmlspecialchars`) — **cegah XSS** | `<script>` → `&lt;script&gt;` |
| `url('x')` / `asset('x')` | Bangun link dari `BASE_URL` | `/ating-laundry/cek.php` |
| `redirect($path)` | Pindah halaman + `exit` | — |
| `flash($tipe,$pesan)` / `flash_show()` | Pesan sekali tampil (hijau/merah/kuning) setelah redirect | "Data berhasil disimpan." |
| `csrf_token/field/check` | Token anti-CSRF di setiap form POST | gagal → HTTP 419 |
| `rupiah($n)` | Format uang | `30000` → `Rp30.000` |
| `tgl($dt,$jam)` | Format tanggal Indonesia | `2026-10-25 08:00` → `25 Okt 2026, 08.00` |
| `badge($status)` | Label berwarna dari status | `selesai` → "Siap Diambil" hijau |
| `normalize_hp($hp)` | Samakan format HP | `+62 812-3456-0001` → `081234560001`* |
| `next_id($tbl,$kol,$prefix,$pad)` | ID berurutan: ambil angka terbesar + 1 | `P007` → `P008` |
| `new_nota()` | Nota acak unik | `AT-261208-K7M2` |
| `stok_ubah($id,$delta)` | Tambah/kurangi stok, **tolak jika jadi minus** | — |
| `paginate()` / `pager()` | Halaman 1,2,3… (15 baris per halaman) | — |

\* Aturan `normalize_hp`: buang semua non-angka; awalan `62` → `0`; awalan `8` → `08`; hasil harus cocok `^0\d{8,14}$`, kalau tidak → `null` (dianggap tidak valid). **Kenapa dinormalisasi?** Agar pelanggan yang menulis `0812…`, `+62812…`, atau `812…` tetap dikenali sebagai nomor yang sama — penting karena nomor HP dipakai sebagai "kunci" pengecekan pesanan.

**`new_nota()` — detail yang bisa ditanyakan**
- Format: `AT-` + tanggal `yymmdd` + `-` + 4 karakter acak.
- Alfabet acak: `ABCDEFGHJKLMNPQRSTUVWXYZ23456789` → **tidak memuat I, O, 0, 1** supaya tidak tertukar saat dibaca/ditulis.
- `random_int()` = pengacak aman secara kriptografis.
- Ada loop `do…while`: kalau nota yang terbentuk sudah ada di database, diacak ulang sampai unik.

### 5.5 `stok_ubah()` — kenapa stok tidak mungkin minus?

```php
UPDATE bahan SET stok = stok + ?  WHERE id_bahan = ?  AND stok + ? >= 0
```
- Kondisi `stok + delta >= 0` ada **di dalam SQL**. Kalau stok tidak cukup, tidak ada baris yang cocok → `rowCount() === 0` → kode melempar `RuntimeException('Stok bahan tidak cukup untuk pemakaian ini.')`.
- Karena `FOUND_ROWS=true`, `rowCount()` menghitung baris *cocok*; jadi 0 **hanya** berarti "syarat stok gagal", bukan "nilai tidak berubah".
- Cek dan ubah terjadi dalam **satu perintah** → tidak ada celah dua orang mengurangi stok bersamaan hingga minus.

### 5.6 `Pesanan.php` — logika bisnis inti

#### a) `Pelanggan::findOrCreate(nama, hp, alamat)`
- Cari pelanggan dengan **nama (tanpa peduli huruf besar/kecil) + no HP** yang sama.
- Ketemu → pakai ID lama (dan isi alamat kalau sebelumnya kosong).
- Tidak ketemu → buat `C00x` baru.
- *Dampak:* pelanggan yang sama memesan lagi **tidak** membuat data ganda.

#### b) `Pesanan::create($in)` — dibungkus **transaksi**

```
validasi ─► beginTransaction
              ├─ tentukan id pelanggan (findOrCreate bila perlu)
              ├─ id = next_id('P')     nota = new_nota()
              ├─ INSERT pesanan  (status 'diterima', tanggal_masuk NOW())
              ├─ saveItems()  → INSERT tiap detail, hitung total & durasi terlama
              ├─ UPDATE pesanan: total_biaya, estimasi_selesai
            commit
          (error apa pun → rollBack → tidak ada data setengah jadi)
```
Validasi awal: pesanan sumber `admin` **wajib** punya petugas ("Pesanan dari dashboard wajib memiliki petugas penerima."); item tidak boleh kosong ("Pilih minimal satu layanan.").

**Kenapa pakai transaksi?** Pesanan melibatkan 3 tabel (pelanggan, pesanan, detail). Tanpa transaksi, kalau gagal di tengah akan tersisa pesanan tanpa detail. Dengan transaksi: **semua berhasil atau semua dibatalkan** (atomicity).

#### c) `saveItems()` — dari item menjadi angka
Untuk tiap layanan yang dipilih:
1. Lewati baris kosong atau layanan yang **sudah muncul** (duplikat diabaikan diam-diam).
2. Layanan tidak ada → "Layanan tidak valid."; layanan nonaktif → `Layanan "…" sedang tidak aktif.` (kecuali memang sudah ada di pesanan lama).
3. `jumlah` dibersihkan: koma → titik, minimal 0.
4. Harga = **harga lama (snapshot) bila layanan sudah ada di pesanan itu**, kalau baru pakai harga layanan saat ini.
5. `subtotal = round(jumlah × harga, 2)`; `total += subtotal`; `jam = max(jam, durasi layanan)`.

#### d) `update()`
Hapus semua detail lama → simpan ulang (dengan harga lama dipertahankan untuk layanan yang sama) → hitung ulang total & estimasi. Kalau status menjadi `diambil` dan `tanggal_diambil` masih kosong → diisi `sekarang`; kalau status bukan `diambil` → `tanggal_diambil` dikosongkan.

#### e) `setStatus()` — ubah status saja
Hanya menerima 4 nilai di `STATUS_LABEL` ("Status tidak valid." jika di luar itu). `tanggal_diambil` = sekarang jika `diambil`, selain itu `NULL`.

#### f) `delete()` — penjaga data keuangan
Menghitung jumlah baris di `pembayaran` + `proses_cucian` untuk pesanan itu. Kalau > 0 → ditolak dengan pesan **"Pesanan tidak dapat dihapus karena sudah memiliki pembayaran atau proses cucian. Ubah statusnya saja."** *Alasan:* riwayat uang & produksi tidak boleh hilang.

### 5.7 CRUD generik: `tables.php` + `crud.php`

**Ide:** daripada membuat 9 halaman (pelanggan, layanan, petugas, mesin, bahan, proses, pembayaran, pemakaian, pengguna) yang hampir sama, dibuat **satu mesin** yang membaca "resep" dari `tables.php`.

```
Menu:  admin/master.php?t=layanan
              │
              ▼
 master.php  →  crud_run('layanan')
              │
              ├─ cek tabel ada di tables.php? (tidak → 404)
              ├─ tabel admin_only? → Auth::requireAdmin() ; selain itu Auth::require()
              ├─ aksi ?a=  list (default) | new | edit
              ├─ POST do=delete → crud_delete()
              └─ POST do=save   → crud_collect() → crud_save()
```

**Isi "resep" satu tabel (contoh `layanan`)**

| Kunci | Arti |
|---|---|
| `title` | Judul halaman |
| `pk`, `prefix`, `pad` | Kolom kunci & format ID baru (`L` + 2 digit → `L07`) |
| `list` | Kolom apa saja yang tampil di tabel + judul kolomnya |
| `search` | Kolom yang dicari saat mengetik di kotak pencarian |
| `fields` | Daftar kolom form: label, `type`, `required`, `max`, `default`… |
| `validate` *(opsional)* | Aturan bisnis khusus tabel itu |
| `on_save` *(opsional)* | Efek samping (contoh: ubah stok) |
| `can_delete` *(opsional)* | Larangan hapus khusus |
| `admin_only` *(opsional)* | Hanya admin |

**Tipe field** yang dikenali: `text, tel, textarea, date, datetime, number, money, select, fk, bool, password`. Tipe `fk` otomatis jadi dropdown dari tabel lain (label dari kolom tertentu).

**Alur simpan:**
1. `crud_collect()` — baca `$_POST` per field, `trim`, cek wajib-isi, panjang maksimal, angka tidak negatif, format tanggal, pilihan `select` valid, `fk` memang ada di tabel tujuan, normalisasi HP; password di-*hash*.
2. `crud_save()` — **transaksi**: jalankan `validate` → INSERT/UPDATE → jalankan `on_save` → commit.
3. Gagal → pesan error ditampilkan di atas form; berhasil → flash **"Data berhasil disimpan."**

**Aturan bisnis yang ditempel lewat konfigurasi**

| Tabel | Aturan | Pesan jika dilanggar |
|---|---|---|
| `proses_cucian` | Tahap `cuci` harus pakai mesin **cuci**; tahap `kering` harus pakai **pengering** | "Tahap cuci harus memakai mesin cuci." / "Tahap kering harus memakai mesin pengering." |
| `proses_cucian` | Berat ≤ kapasitas mesin | "Berat melebihi kapasitas mesin (8 kg)." |
| `proses_cucian` | Selesai tidak boleh sebelum mulai | "Waktu selesai tidak boleh sebelum waktu mulai." |
| `pembayaran` | Jumlah > 0 dan tidak melebihi sisa tagihan | "Pembayaran melebihi tagihan. Sisa tagihan pesanan ini Rp…" |
| `pemakaian_bahan` | Jumlah > 0; stok ikut berubah | "Stok bahan tidak cukup untuk pemakaian ini." |
| `pengguna` | Username 3–50 karakter (huruf/angka/titik/garis bawah); akun petugas harus terhubung ke petugas; password wajib untuk akun baru; admin tak boleh menonaktifkan/menurunkan dirinya sendiri; akun yang sedang dipakai tak bisa dihapus | pesan sesuai aturan |

**Cara stok bekerja di `pemakaian_bahan` (`on_save`):**
| Aksi | Efek stok |
|---|---|
| Catat pemakaian 0,25 liter | stok **−0,25** |
| Ubah 0,25 → 0,40 | kembalikan +0,25 lalu kurangi −0,40 (jadi −0,15 bersih) |
| Hapus pemakaian | stok **+0,25** kembali |
| Stok tidak cukup | transaksi **dibatalkan** (rollback), muncul pesan error |

---

## 6. Halaman Public — satu per satu

### 6.1 `index.php` — Beranda

| Bagian layar | Apa isinya | Dari mana datanya |
|---|---|---|
| **Hero** (judul "Pakaian bersih, waktu lebih lega.") | Ajakan + tombol *Pesan Sekarang* & *Cek Status Pesanan* | Teks statis; foto `hero-laundry.jpg` |
| **Strip keunggulan** | Harga transparan / Proses teratur / Hasil terawat | Teks statis |
| **Layanan kami** (kartu-kartu) | Nama, harga `/kg` atau `/pcs`, deskripsi | `SELECT * FROM layanan WHERE status_aktif = 1` |
| **Mudah dalam tiga langkah** | 01 Isi data → 02 Kami proses → 03 Ambil | Teks statis |
| **CTA "Cek status laundry kamu"** | Tombol ke `cek.php` | Statis |
| **Kunjungi Ating Laundry** | Alamat, jam buka, peta | Konstanta di `config.php` |

**Detail yang sering ditanyakan:**
- **Kartu layanan otomatis** — tambah layanan di admin → langsung muncul di beranda (hanya yang *aktif*).
- **Pemilihan foto** — fungsi `gambar_layanan()` mencocokkan kata di nama layanan: `express`→`service-express.jpg`, `bedcover`, `selimut`, `setrika`; selain itu `service-cuci.jpg`.
- **Foto belum ada?** Atribut `onerror` di `<img>` menyembunyikan gambar rusak dan menampilkan kotak placeholder ("Foto layanan"/"Foto hero belum ditambahkan"). Jadi tampilan tidak pernah "pecah".
- **Deskripsi layanan** diambil dari array `$deskripsi`; kalau nama layanan baru belum ada di array → tampil `Estimasi N jam.`
- **Kotak peta** hanyalah placeholder. Kalau `MAPS_LINK` kosong tertulis *"Tambahkan tautan Google Maps pada konfigurasi"*.

### 6.2 `pesan.php` — Form Pesanan

**Tampilan:** kartu kiri = form (data pelanggan, pilih layanan dengan *checkbox* bergaya tombol, catatan); kartu kanan = **Ringkasan pesanan** yang berisi *"Dihitung setelah berat/jumlah dikonfirmasi"*.

**Kenapa estimasi biaya tidak dihitung?** Pelanggan tidak menimbang cucian. Itu sebabnya sistem menyimpan `jumlah = 0` dan menunggu petugas menimbang.

**Urutan pemeriksaan saat tombol "Kirim Pesanan" ditekan (POST):**

| # | Pemeriksaan | Jika gagal |
|---|---|---|
| 1 | `csrf_check()` — token cocok? | HTTP 419 "Sesi formulir kedaluwarsa…" |
| 2 | **Honeypot** — kolom tersembunyi `website` terisi? | Diam-diam dialihkan ke beranda (dianggap bot) |
| 3 | Nama kosong / > 100 karakter | "Nama lengkap wajib diisi (maksimal 100 karakter)." |
| 4 | `normalize_hp()` gagal | "Nomor HP tidak valid. Contoh: 081234567890." |
| 5 | Tidak ada layanan dicentang | "Pilih minimal satu layanan." |
| 6 | Alamat/catatan > 500 karakter | "Alamat dan catatan maksimal 500 karakter." |
| 7 | Kirim lagi < 5 detik dari sebelumnya (`$_SESSION['last_post']`) | "Mohon tunggu beberapa detik sebelum mengirim lagi." |

Semua lolos → `Pesanan::create()` dengan `sumber='public'`, `id_petugas=null`, tiap layanan `jumlah=0` → simpan nota ke `$_SESSION['last_order']` → redirect ke `sukses.php`.

**Honeypot** = jebakan bot: kolom `website` disembunyikan lewat CSS (class `.hp`, digeser jauh keluar layar). Manusia tidak melihatnya (kosong), bot yang mengisi semua kolom akan terjebak.

### 6.3 `sukses.php` — Nomor Nota
- Membaca `$_SESSION['last_order']`; kalau kosong (orang membuka URL langsung) → dialihkan ke `pesan.php`.
- Menampilkan nota besar (`AT-xxxxxx-XXXX`, bisa di-*select all* sekali klik).
- Tertulis **"Nomor nota hanya ditampilkan di halaman ini."** → karena nota hanya hidup di *session*; kalau halaman ditutup/sesi hilang, pelanggan tidak bisa melihat lagi (harus tanya admin).

### 6.4 `cek.php` — Cek Status

**Input:** nomor nota + nomor HP. **Kenapa dua-duanya?** Nota saja bisa diketahui orang lain; HP saja terlalu umum. Pasangan keduanya = "kunci ganda".

**Proses:**
1. Pembatasan: maksimal **8 percobaan per 10 menit per sesi** → "Terlalu banyak percobaan. Coba lagi dalam beberapa menit."
2. Nota di-`strtoupper(trim())` (huruf kecil tetap diterima); HP dinormalisasi.
3. Query `pesanan JOIN pelanggan WHERE no_nota=? AND pelanggan.no_hp=?`.
4. Tidak cocok → **satu pesan yang sama** "Pesanan tidak ditemukan. Periksa kembali nomor nota dan nomor HP." (sengaja tidak memberi tahu mana yang salah, supaya tidak bisa dipakai menebak).

**Yang ditampilkan (dan yang sengaja TIDAK):**

| Ditampilkan | Tidak ditampilkan |
|---|---|
| Nota + badge status | Harga / total biaya |
| **Timeline 4 tahap** | Pembayaran |
| Nama layanan, tanggal masuk, estimasi selesai | Alamat / data pribadi |

Teks bawah: *"Untuk rincian biaya dan pembayaran, hubungi admin."* → privasi keuangan dijaga.

**Cara membaca timeline** (`Menunggu → Diproses → Siap Diambil → Sudah Diambil`):
- Tahap sebelum status sekarang → class `done` (garis teal, selesai)
- Tahap status sekarang → class `now` (tebal, warna lebih gelap)
- Tahap setelahnya → abu-abu (belum)

---

## 7. Halaman Admin — satu per satu

### 7.0 Kerangka admin (`layout.php`)

```
┌──────────────┬──────────────────────────────────────────────────┐
│ SIDEBAR      │  HEADER: breadcrumb · judul · nama user · [Keluar] │
│ (menu)       ├──────────────────────────────────────────────────┤
│ Dashboard    │                                                  │
│ Pesanan      │   (pesan flash hijau/merah/kuning)               │
│ Pelanggan    │   ISI HALAMAN                                    │
│ Layanan      │                                                  │
│ Petugas      │                                                  │
│ Proses Cucian│                                                  │
│ Mesin        │                                                  │
│ Pembayaran   │                                                  │
│ Stok Bahan   │                                                  │
│ Pemakaian B. │                                                  │
│ Laporan      │                                                  │
│ Pengguna *   │   * hanya tampil untuk admin                     │
└──────────────┴──────────────────────────────────────────────────┘
```
- Setiap halaman admin memanggil `admin_header()` → otomatis `Auth::require()` → **tanpa login = dilempar ke halaman login**.
- Item menu yang aktif disorot (parameter `$active`).
- **Dialog konfirmasi hapus**: semua form yang punya atribut `data-confirm` dicegat oleh JavaScript kecil di `admin_footer()` dan menampilkan `<dialog>` "Hapus data ini? … [Batal] [Ya, hapus]". Penghapusan baru terkirim kalau user menekan **Ya**.

### 7.1 `login.php`
- Form username + password (+ token CSRF). Sudah login → langsung ke dashboard.
- Batas percobaan: **6 kali per 10 menit per sesi** → "Terlalu banyak percobaan masuk. Coba lagi dalam beberapa menit."
- Gagal → **"Username atau password salah, atau akun tidak aktif."** (satu pesan umum, tidak membocorkan mana yang salah).
- Berhasil → hapus catatan percobaan → redirect ke `admin/index.php`.
- `logout.php` memakai **POST + CSRF** (bukan link biasa) supaya orang tidak bisa memaksa kamu logout lewat gambar/link tersembunyi.

### 7.2 `index.php` — Dashboard

**Empat kartu statistik:**

| Kartu | Query (inti) | Teks kecil di bawah angka |
|---|---|---|
| **Pesanan hari ini** | `COUNT(*) WHERE DATE(tanggal_masuk)=CURDATE()` | `delta()` vs kemarin |
| **Sedang diproses** | `COUNT(*) WHERE status='diproses'` | "N menunggu diproses" (= jumlah status `diterima`) |
| **Siap diambil** | `COUNT(*) WHERE status='selesai'` | "Menunggu pelanggan" |
| **Pendapatan hari ini** | `SUM(jumlah_bayar) WHERE DATE(tanggal_bayar)=CURDATE()` | `delta()` vs kemarin |

**Fungsi `delta()` — arti teks "+25% dari kemarin"**
| Kondisi | Teks |
|---|---|
| Kemarin 0, hari ini > 0 | "Naik dari kemarin" (menghindari bagi-nol) |
| Kemarin 0, hari ini 0 | "Sama seperti kemarin" |
| Lainnya | `(sekarang−kemarin)/kemarin × 100`, dibulatkan, diberi tanda `+` bila ≥ 0 |

> ⚠️ "Pendapatan hari ini" = **uang yang diterima hari ini** (dari tabel `pembayaran`), **bukan** nilai pesanan baru. Jadi DP juga terhitung, dan pesanan besar yang belum dibayar tidak terhitung.

**Alert kuning** *"N pesanan dari halaman public menunggu konfirmasi berat/jumlah. Lihat pesanan"* → muncul bila ada pesanan `sumber='public'` **dan** status `diterima`. Tautannya langsung memfilter `pesanan.php?status=diterima`.

**Tabel "Pesanan terbaru"** (6 terakhir): `GROUP_CONCAT` menggabungkan nama beberapa layanan jadi satu sel (mis. "Bedcover, Cuci Kering Lipat"). Total `0` tampil **"Menunggu berat"**.

**Panel kanan:** aktivitas hari ini (pesanan baru, proses cucian yang `waktu_selesai`-nya hari ini, pembayaran masuk) + **Stok bahan**:
- `stok ≤ stok_minimum` → teks oranye **"Perlu dipantau"**
- selain itu → hijau **"Aman"**

### 7.3 `pesanan.php` — Daftar Pesanan
- **Cari** di nota / nama / no HP (`LIKE %kata%`, digabung `OR`) dan **filter status**; keduanya digabung dengan `AND`.
- 15 baris per halaman + penomoran halaman (pager).
- Kolom **Sumber**: badge `Public` atau `Admin`.
- Tombol per baris: **Detail**, **Edit**, **Hapus** (pakai dialog konfirmasi; ditolak bila sudah ada pembayaran/proses).
- Kosong: *"Belum ada pesanan. Klik "Tambah pesanan" untuk memulai."* atau, saat mencari, *"Tidak ada pesanan yang cocok dengan pencarian."*

### 7.4 `pesanan_form.php` — Tambah / Edit Pesanan

**Bagian formulir**
1. **Pelanggan:** pilih yang ada **atau** biarkan "+ Pelanggan baru" lalu isi nama/HP/alamat. (Pelanggan baru lewat `findOrCreate` → bila nama+HP sudah ada, tidak dibuat ganda.)
2. **Layanan (baris dinamis):** pilih layanan + isi berat/jumlah. Tombol **+ Tambah layanan** menyalin `<template>`; **Hapus** menghapus baris (minimal sisa 1).
3. **Petugas penerima** (wajib untuk pesanan admin), **Status**, **Biaya antar jemput**, **Catatan**.

**"Estimasi total: Rp…"** dihitung oleh JavaScript di browser (baris ±107–123): untuk tiap baris → `jumlah × data-harga` dari opsi layanan. Hanya **tampilan bantu**; angka resmi dihitung ulang server di `saveItems()`.
> Nuansa: estimasi ini memakai harga layanan **saat ini**, sedangkan saat edit server mempertahankan **harga lama** untuk layanan yang sama. Jadi bila harga layanan sempat naik, angka estimasi di layar bisa beda dengan total yang tersimpan.

**Saat simpan:** validasi status, biaya antar jemput (angka ≥ 0), semua jumlah (angka ≥ 0), pelanggan (pilih atau data baru valid) → `Pesanan::create()` atau `update()`. Pesanan baru dengan status selain "Menunggu" → `setStatus()` dipanggil setelah dibuat.

**Mengedit pesanan public:** petugas mengisi berat → total & estimasi terhitung ulang → alert "Berat/jumlah belum diisi" di halaman detail hilang.

### 7.5 `pesanan_detail.php` — Detail Pesanan

| Blok | Isi |
|---|---|
| Kepala | Nota, waktu masuk, asal pesanan ("Dibuat pelanggan (public)" / "Dibuat petugas"), badge status |
| Data | Nama, WhatsApp, alamat, petugas penerima ("Belum ada (pesanan public)" bila NULL), estimasi, tanggal diambil, catatan |
| Rincian layanan | Layanan, jumlah, **harga satuan (snapshot)**, subtotal |
| Alert kuning | Muncul bila `total_biaya = 0`: *"Berat/jumlah belum diisi…"* |
| Ringkasan uang | Biaya layanan, antar jemput, **Total tagihan**, Sudah dibayar, **Sisa tagihan** (oranye bila > 0, hijau bila 0) |
| Ubah status | Dropdown + "Simpan status" |
| Tombol | Edit pesanan · **Catat pembayaran** · **Catat proses cucian** · Hapus pesanan |
| Dua kartu bawah | **Riwayat pembayaran** & **Proses cucian** |

**Cara kerja tombol "Catat pembayaran / proses cucian":** tautannya `master.php?t=pembayaran&a=new&id_pesanan=P007`. Di `crud_run`, nilai awal form diambil dari `$_GET[...]` → dropdown **Pesanan** langsung terisi nota yang benar (tidak perlu dipilih ulang).

**Peringatan "Pesanan ditandai sudah diambil, tetapi masih ada sisa tagihan."** → muncul bila status diubah ke `diambil` padahal `dibayar < total + antar jemput`. Status **tetap tersimpan** (tidak diblokir) — hanya mengingatkan petugas. Alasan bisnis: kadang pelanggan mengambil dulu dan bayar menyusul.

### 7.6 `master.php` — 9 menu master
Hanya 3 baris kode — semuanya didelegasikan ke `crud_run($_GET['t'])`. Isi tampilan tiap menu:

| Menu | Kolom tabel | Catatan khusus |
|---|---|---|
| Pelanggan | ID, Nama, No. HP, Alamat, Terdaftar | HP dinormalisasi |
| Layanan | ID, Layanan, Satuan, Harga, Estimasi (jam), Status | Status = badge **Aktif/Nonaktif** |
| Petugas | ID, Nama, No. HP | — |
| Mesin | ID, Nama, Jenis, Kapasitas, Status | Status: tersedia / dipakai / rusak (diatur manual) |
| Stok Bahan | ID, Bahan, Stok, Satuan, Stok minimum | Badge **"Menipis"** bila stok ≤ minimum |
| Proses Cucian | ID, **Nota**, Tahap, Mesin, Petugas, Berat, Mulai, Selesai | Kolom "Nota" menampilkan `no_nota` (hasil pencarian dari kunci `id_pesanan`) |
| Pembayaran | ID, Nota, Tanggal, Jumlah, Metode, Jenis | Validasi tak melebihi tagihan |
| Pemakaian Bahan | ID, Proses, Bahan, Jumlah dipakai | Stok otomatis berubah |
| Pengguna | ID, Username, Peran, Petugas, Status | **Khusus admin** |

Semua daftar: kotak cari, tombol **+ Tambah**, aksi **Edit/Hapus**, 15 baris per halaman, penghitung "N data". Data kosong: *"Belum ada data. Klik "Tambah" untuk membuat data pertama."*

### 7.7 `laporan.php` — 5 Laporan

Filter tanggal **Dari / Sampai** (default: tanggal 1 bulan ini s.d. hari ini; format divalidasi regex `YYYY-MM-DD`).

| Laporan | Mengikuti filter? | Logika SQL | Gunanya |
|---|---|---|---|
| **Rekap pembayaran per hari** | ✅ ya | `GROUP BY DATE(tanggal_bayar)` → jumlah transaksi & total; baris "Total periode" | Uang masuk harian |
| **Layanan paling banyak dipesan** | ✅ ya (pakai `tanggal_masuk`) | `COUNT(detail)` & `SUM(jumlah)` per layanan, urut transaksi lalu jumlah | Layanan terlaris |
| **Cucian selesai, belum diambil** | ❌ selalu terkini | `status = 'selesai'` | Daftar yang harus dihubungi (lengkap dengan no HP) |
| **Pesanan belum lunas** | ❌ selalu terkini | Subquery: total+antar jemput **>** Σ pembayaran, hanya `total_biaya > 0` | Piutang |
| **Stok bahan menipis** | ❌ selalu terkini | `stok <= stok_minimum` | Daftar belanja |

Catatan di bawah judul rekap: *"Penerimaan pembayaran yang tercatat, bukan nilai seluruh pesanan masuk."* → laporan ini **kas masuk**, bukan omzet.

**Kenapa pesanan public yang belum ditimbang tidak muncul di "belum lunas"?** Karena syaratnya `total_biaya > 0`; tagihan Rp0 belum bisa dianggap utang.

**Kenapa dua laporan memakai tanggal berbeda?** Rekap pembayaran memakai `tanggal_bayar` (kapan uang masuk), layanan terlaris memakai `tanggal_masuk` pesanan (kapan dipesan).

---

## 8. ⭐ Kamus "Tampilan → Artinya → Kenapa Bisa Terjadi"

> Bagian ini untuk menjawab: **"Maksud tampilan ini apa, dan kenapa ini bisa terjadi?"**
> Kolom *Kenapa terjadi* menyebut kondisi di kode, jadi kamu bisa menunjuk file-nya.

### 8.1 Badge, label, dan warna

| Yang terlihat | Artinya | Kenapa terjadi (sumber di kode) |
|---|---|---|
| Badge **kuning "Menunggu"** | Status pesanan `diterima` | `badge()` memetakan lewat `STATUS_LABEL`; kelas CSS `.b-diterima` |
| Badge **biru "Diproses"** | Status `diproses` | `.b-diproses` |
| Badge **hijau "Siap Diambil"** | Status `selesai` (cucian beres) | `.b-selesai` — nilai DB `selesai`, label dibuat ramah pelanggan |
| Badge **abu "Sudah Diambil"** | Status `diambil` | `.b-diambil` |
| Badge abu **"Public" / "Admin"** di daftar pesanan | Asal pesanan dibuat | Kolom `sumber_pesanan` |
| Badge hijau **"Aktif"** / abu **"Nonaktif"** | Status layanan/akun | Tipe field `bool` di `crud_cell()` |
| Badge kuning **"Menipis"** di Stok Bahan | Stok ≤ batas minimum | Kondisi khusus tabel `bahan` di `crud_run()` |
| Teks oranye **"Perlu dipantau"** vs hijau **"Aman"** (dashboard) | Stok ≤ minimum vs di atasnya | `$low = stok <= stok_minimum` |
| **Sisa tagihan** oranye / hijau | Masih ada utang / sudah lunas | `$sisa > 0 ? 'warn' : 'ok'` |
| Garis **timeline** teal tebal di `cek.php` | Tahap yang sudah lewat / sedang berjalan | `$i < $idx` → `done`; `$i === $idx` → `now` |

### 8.2 Teks pengganti & kondisi kosong

| Yang terlihat | Artinya | Kenapa terjadi |
|---|---|---|
| Total **"Menunggu berat"** (dashboard & daftar pesanan) | Total biaya masih Rp0 | Pesanan dari halaman public: `jumlah=0` → `total_biaya=0`; petugas belum menimbang |
| **"Belum ada (pesanan public)"** di kolom petugas penerima | Belum ada petugas | `id_petugas = NULL` pada pesanan public |
| Tanggal **"-"** atau teks "-" | Data kosong (NULL) | `tgl()` dan `crud_cell()` mengganti NULL/kosong dengan tanda strip |
| Kartu layanan menampilkan kotak **"Foto layanan"** | File foto belum ada | `onerror` pada `<img>` menyembunyikan gambar rusak & memunculkan placeholder |
| Kotak putus-putus **"Foto hero belum ditambahkan"** | `hero-laundry.jpg` belum ada | Mekanisme `onerror` yang sama |
| WhatsApp admin tertulis **"08xx-xxxx-xxxx"** | Nomor belum diatur | Nilai awal `WA_ADMIN` di `config.php` |
| Peta: **"Tambahkan tautan Google Maps pada konfigurasi"** | `MAPS_LINK` kosong | Kondisi `MAPS_LINK ? … : …` di `index.php` |
| **"Daftar layanan belum tersedia."** | Tidak ada layanan aktif | `SELECT … WHERE status_aktif = 1` mengembalikan 0 baris |
| **"Belum ada data. Klik "Tambah"…"** | Tabel kosong | `if (!$rows)` di `crud_run()` |
| **"Semua pesanan sudah lunas."** / **"Semua stok aman."** / **"Tidak ada cucian yang menunggu diambil."** | Laporan tidak punya baris | Hasil query laporan kosong |
| Logo hanya simbol **✦** | `logo.png` belum ada | `onerror` menyembunyikan gambar; simbol adalah fallback |

### 8.3 Peringatan (kotak kuning) & pesan sukses (hijau)

| Yang terlihat | Artinya | Kenapa terjadi |
|---|---|---|
| *"N pesanan dari halaman public menunggu konfirmasi berat/jumlah."* | Ada pesanan pelanggan yang belum ditimbang | `sumber_pesanan='public' AND status='diterima'` (`admin/index.php`) |
| *"Berat/jumlah belum diisi. Klik "Edit pesanan"…"* | Pesanan itu totalnya Rp0 | `total_biaya == 0` (`pesanan_detail.php`) |
| *"Pesanan ditandai sudah diambil, tetapi masih ada sisa tagihan."* | Status `diambil` tapi uang belum lunas | `dibayar < total + antar jemput` saat status diubah ke `diambil` — **hanya peringatan, tidak memblokir** |
| *"Data berhasil disimpan."* / *"Data berhasil dihapus."* | CRUD sukses | `flash('ok', …)` setelah transaksi commit |
| *"Status pesanan diperbarui."* | Status berhasil diubah | `Pesanan::setStatus()` sukses |

### 8.4 Pesan kesalahan (kotak merah) — alasan lengkapnya

**A. Akses & sesi**

| Pesan | Penyebab | Alasan dibuat begitu |
|---|---|---|
| *Halaman login muncul padahal tadi membuka menu admin* | Belum login / sesi habis | `Auth::require()` di setiap halaman admin |
| *"Menu ini hanya dapat diakses oleh admin."* | Petugas membuka menu **Pengguna** (mis. lewat mengetik URL) | `Auth::requireAdmin()`; menu juga disembunyikan dari sidebar petugas |
| *"Username atau password salah, atau akun tidak aktif."* | Salah kredensial, **atau** `status_aktif = 0` | Satu pesan umum agar tidak membocorkan info |
| *"Terlalu banyak percobaan masuk…"* | ≥ 6 percobaan gagal dalam 10 menit | Anti *brute force* |
| *"Terlalu banyak percobaan. Coba lagi…"* (cek pesanan) | ≥ 8 pengecekan dalam 10 menit | Anti penebakan nota |
| **HTTP 419 "Sesi formulir kedaluwarsa. Kembali dan muat ulang halaman."** | Token CSRF tidak cocok: form dibuka terlalu lama, sesi/cookie hilang, atau form dikirim dari situs lain | `csrf_check()` — perlindungan CSRF |
| *"Mohon tunggu beberapa detik sebelum mengirim lagi."* | Mengirim pesanan 2× dalam < 5 detik | Cegah *double click* / spam |
| Kirim form pesan lalu tiba-tiba kembali ke beranda | Kolom jebakan `website` terisi | Honeypot (bot dianggap) |
| **"Koneksi database gagal…"** (HTTP 500) | MySQL mati / config salah / database belum diimpor | `catch (PDOException)` di `Database::pdo()` |

**B. Validasi input**

| Pesan | Penyebab |
|---|---|
| *"Nomor HP tidak valid. Contoh: 081234567890."* | `normalize_hp()` mengembalikan null (bukan 9–15 digit berawalan 0 setelah dinormalisasi) |
| *"Nama lengkap wajib diisi (maksimal 100 karakter)."* | Nama kosong/terlalu panjang |
| *"Pilih minimal satu layanan."* | Tidak ada layanan dipilih / semua baris kosong |
| *"Layanan "X" sedang tidak aktif."* | Menambahkan layanan nonaktif ke pesanan baru |
| *"… wajib diisi."* / *"… maksimal N karakter."* / *"… harus berupa angka (tidak negatif)."* / *"… tidak valid."* | Validasi generik `crud_collect()` |
| *"Password minimal 6 karakter."* / *"Password wajib diisi untuk akun baru."* | Aturan tabel `pengguna` |
| *"Username 3-50 karakter: huruf, angka, titik, atau garis bawah."* | Regex username |

**C. Aturan bisnis**

| Pesan | Penyebab | Alasan bisnis |
|---|---|---|
| *"Pesanan dari dashboard wajib memiliki petugas penerima."* | Menyimpan pesanan admin tanpa petugas | Pertanggungjawaban penerima pesanan |
| *"Pembayaran melebihi tagihan. Sisa tagihan pesanan ini Rp…"* | Jumlah bayar > (tagihan − yang sudah dibayar) | Cegah salah ketik nominal / kelebihan bayar |
| *…Sisa tagihan pesanan ini **Rp0**.* | Mencatat bayar pada pesanan yang totalnya masih 0 | Pesanan public belum ditimbang → belum ada tagihan |
| *"Jumlah bayar harus lebih dari 0."* | Nominal 0 | — |
| *"Stok bahan tidak cukup untuk pemakaian ini."* | Pemakaian > stok tersedia | `stok_ubah()` menolak stok minus |
| *"Tahap cuci harus memakai mesin cuci."* / *"Tahap kering harus memakai mesin pengering."* | Salah jenis mesin | Proses fisik tidak masuk akal |
| *"Berat melebihi kapasitas mesin (8 kg)."* | Berat dimuat > kapasitas | Mesin tidak boleh kelebihan muatan |
| *"Waktu selesai tidak boleh sebelum waktu mulai."* | Selesai < mulai | Konsistensi waktu |
| *"Pesanan tidak dapat dihapus karena sudah memiliki pembayaran atau proses cucian. Ubah statusnya saja."* | Menghapus pesanan yang punya riwayat | Jaga rekaman keuangan & produksi |
| *"Data tidak dapat dihapus karena masih dipakai oleh data lain."* | Menghapus master yang direferensikan (mis. layanan yang sudah ada di nota) | Batasan `FOREIGN KEY` |
| *"Anda tidak dapat menonaktifkan atau menurunkan akun admin yang sedang dipakai."* | Admin mengedit dirinya jadi nonaktif/petugas | Cegah mengunci diri sendiri |
| *"Akun yang sedang dipakai tidak dapat dihapus."* | Admin menghapus akunnya sendiri | Idem |
| *"Akun petugas harus terhubung ke data petugas."* | Peran petugas tanpa `id_petugas` | Akun petugas perlu identitas pegawai |
| *"Username sudah dipakai."* / *"Petugas tersebut sudah memiliki akun."* | Pelanggaran `UNIQUE` di database | Ditangkap dari pesan `PDOException` |
| *"Pesanan tidak ditemukan."* / *"Data tidak ditemukan."* | ID di URL tidak ada | Pengecekan sebelum edit/hapus |

### 8.5 Angka yang sering membingungkan

| Pertanyaan | Jawaban |
|---|---|
| "Kenapa **Pendapatan hari ini** Rp0 padahal ada pesanan masuk?" | Angka itu = pembayaran yang **dicatat hari ini**, bukan nilai pesanan. Pesanan baru belum dibayar → Rp0. |
| "Kenapa **Sedang diproses** tidak sama dengan jumlah pesanan hari ini?" | Menghitung **semua** pesanan berstatus `diproses` dari kapan pun, bukan hanya hari ini. |
| "Kenapa total Rp0 tapi layanan sudah dipilih?" | Pesanan public: jumlah belum diisi (lihat 8.2). |
| "Kenapa pesanan tidak muncul di laporan **belum lunas**?" | Total masih Rp0 (`total_biaya > 0` adalah syarat) atau sudah lunas. |
| "Kenapa rekap pembayaran kosong untuk periode ini?" | Filter default = tanggal 1 bulan berjalan s.d. hari ini; jika tidak ada pembayaran di rentang itu, tabel kosong. Atur *Dari/Sampai*. |
| "Kenapa Dashboard berbeda setelah database diimpor ulang besok?" | Data contoh P006, P007, BY006 memakai `NOW()` → "hari ini" selalu relatif terhadap waktu impor. |
| "Kenapa harga di nota lama tidak berubah saat harga layanan naik?" | *Snapshot* di `detail_pesanan.harga_satuan`. |
| "Kenapa estimasi selesai tidak sama antar pesanan?" | Estimasi = waktu masuk + durasi **terlama** dari layanan yang dipilih (Express 6 jam, Cuci 48 jam, Bedcover 72 jam). |
| "Kenapa nota di `sukses.php` tidak muncul lagi saat di-refresh dari tab baru?" | Hanya disimpan di sesi browser itu. |

---

## 9. Keamanan — Apa, Bagaimana, Kenapa

| Ancaman | Perlindungan | Di mana |
|---|---|---|
| **SQL Injection** (menyisipkan SQL lewat input) | *Prepared statement* PDO dengan parameter `?`; `EMULATE_PREPARES=false`. Nama tabel/kolom dinamis hanya dari `tables.php` (daftar tetap), bukan dari input | `Database.php`, semua query |
| **XSS** (menyisipkan skrip lewat teks) | Semua keluaran lewat `e()` = `htmlspecialchars` | `helpers.php`, seluruh view |
| **CSRF** (memaksa user mengirim form tanpa sadar) | Token acak 64 hex per sesi di setiap form POST, dibandingkan dengan `hash_equals` (tahan serangan waktu) | `csrf_*` di `helpers.php` |
| **Password bocor** | `password_hash` / `password_verify` (bcrypt, bukan teks asli) | `Auth.php`, `crud_collect` |
| **Session fixation** | `session_regenerate_id(true)` saat login; cookie `httponly` + `SameSite=Lax` | `Auth.php`, `bootstrap.php` |
| **Brute force login / tebak nota** | Pembatasan percobaan (6 / 8 per 10 menit per sesi) | `login.php`, `cek.php` |
| **Bot spam form** | Honeypot + jeda 5 detik | `pesan.php` |
| **Penebakan nota** | Nota acak + wajib cocok nomor HP + pesan error tunggal | `new_nota()`, `cek.php` |
| **Akses langsung ke file internal** | `.htaccess` "Require all denied" pada `config/` & `includes/`; blok `.sql/.md/.txt` | `.htaccess` |
| **Kebocoran data pribadi** | Halaman publik hanya menampilkan status & estimasi, tanpa harga/alamat | `cek.php` |
| **Hak akses** | Peran admin/petugas; menu Pengguna khusus admin | `Auth.php`, `tables.php` |
| **Data setengah jadi** | Transaksi `beginTransaction`/`commit`/`rollBack` | `Pesanan.php`, `crud_save` |
| **Stok minus / kelebihan bayar** | Validasi di server (bukan sekadar di tampilan) | `stok_ubah`, `validate` |

> 💬 **Kalimat kunci:** "Validasi di browser (atribut `required`, `min`) hanya kenyamanan. Yang menjadi penjaga sebenarnya adalah validasi di server, karena data dari browser bisa dimanipulasi."

---

## 10. Skenario Demo (naskah presentasi ±10 menit)

> **Persiapan:** XAMPP aktif (Apache + MySQL) → impor `database/db_laundry.sql` lewat phpMyAdmin → buka `http://localhost/ating-laundry/`.
> Angka di bawah berlaku bila database **baru diimpor hari yang sama** (karena P006/P007/BY006 memakai `NOW()`).

### Demo A — Alur pelanggan (public) ➜ petugas

| # | Aksi | Yang akan terlihat | Penjelasan untuk dosen |
|---|---|---|---|
| 1 | Buka beranda | 6 kartu layanan dengan harga | "Data kartu diambil langsung dari tabel `layanan` yang aktif." |
| 2 | **Pesan Sekarang** → isi nama, HP `0812…`, centang *Cuci Setrika* → Kirim | Halaman sukses dengan nota `AT-261208-XXXX` | "Nota acak; hanya tampil sekali karena disimpan di session." **Catat nota ini.** |
| 3 | **Cek Status** → nota + HP yang sama | Badge **Menunggu**, timeline tahap 1 aktif, estimasi +48 jam | "Estimasi = waktu masuk + durasi layanan terlama. Harga sengaja tidak tampil." |
| 4 | Coba nota benar + HP salah | "Pesanan tidak ditemukan…" | "Satu pesan untuk dua kemungkinan salah, agar tidak bisa ditebak." |
| 5 | Buka `admin/login.php` → `admin` / `admin123` | Dashboard | — |
| 6 | Lihat dashboard | Alert kuning: pesanan public menunggu konfirmasi | "Kondisi `sumber='public' AND status='diterima'`." |
| 7 | **Pesanan** → klik pesanan baru → **Edit** → isi berat, mis. 3 kg | Total terhitung (3 × 8.000 = **Rp24.000**), alert "Berat belum diisi" hilang | "`saveItems()` menghitung subtotal & total di server." |
| 8 | **Catat pembayaran** → jumlah 10.000, *DP* | Pesanan sudah terpilih otomatis; sukses | "Nilai awal form diisi dari parameter URL `id_pesanan`." |
| 9 | Catat lagi pembayaran **20.000** | Error: *"Pembayaran melebihi tagihan. Sisa tagihan pesanan ini Rp14.000."* | "Aturan bisnis `validate` di `tables.php`." |
| 10 | **Catat proses cucian** → tahap *cuci*, **Mesin Cuci 1**, berat 3 | Tersimpan | — |
| 11 | Ubah status → **Siap Diambil** | Badge hijau | — |
| 12 | Kembali ke `cek.php` | Timeline maju ke tahap 3 | "Sisi pelanggan langsung ikut berubah karena membaca tabel yang sama." |
| 13 | Ubah status → **Sudah Diambil** | Peringatan kuning "…masih ada sisa tagihan." | "Hanya mengingatkan; tidak memblokir." |

### Demo B — Uji aturan bisnis (menunjukkan sistem "pintar")

| Percobaan | Hasil yang diharapkan |
|---|---|
| Proses cucian: tahap **cuci** + **Mesin Pengering 1** | *"Tahap cuci harus memakai mesin cuci."* |
| Proses cucian: berat **9** kg di mesin 8 kg | *"Berat melebihi kapasitas mesin (8 kg)."* |
| Pemakaian bahan: **Plastik kemasan 6** (stok 5 pack) | *"Stok bahan tidak cukup untuk pemakaian ini."* |
| Pemakaian bahan: Deterjen cair 0,5 → cek **Stok Bahan** | Stok turun 12 → 11,5. Hapus pemakaian itu → naik lagi |
| Hapus pesanan **P004** (sudah ada pembayaran) | *"Pesanan tidak dapat dihapus karena sudah memiliki pembayaran atau proses cucian…"* |
| Hapus layanan **L01** (sudah dipakai nota) | *"Data tidak dapat dihapus karena masih dipakai oleh data lain."* |
| Catat pembayaran untuk **P006** (total Rp0) | *"…Sisa tagihan pesanan ini Rp0."* |
| Pengguna: hapus akun `admin` saat login sebagai admin | *"Akun yang sedang dipakai tidak dapat dihapus."* |
| Login `marlina` → coba buka `admin/master.php?t=pengguna` | *"Menu ini hanya dapat diakses oleh admin."*; menu Pengguna tak ada di sidebar |

### Demo C — Keamanan singkat
- Login salah 7× → *"Terlalu banyak percobaan masuk…"*
- Buka `…/config/config.php` lewat URL → **403 Forbidden**
- Tampilkan *View Source* pada form → ada `<input type="hidden" name="_csrf" …>` (token CSRF)
- Ketik `<b>tes</b>` di nama pelanggan → tampil apa adanya (di-*escape*), tidak menjadi huruf tebal

### Angka yang akan kamu lihat dengan data contoh

**Dashboard (database diimpor hari ini)**

| Kartu | Nilai | Alasan |
|---|---|---|
| Pesanan hari ini | **2** · "Naik dari kemarin" | P006 & P007 (`NOW()`), kemarin 0 |
| Sedang diproses | **3** · "1 menunggu diproses" | P001, P002, P007 berstatus `diproses`; P006 `diterima` |
| Siap diambil | **1** | P003 |
| Pendapatan hari ini | **Rp15.000** · "Naik dari kemarin" | Hanya BY006 yang bertanggal hari ini |
| Stok bahan | Deterjen 12 liter, Pewangi 8 liter, Plastik 5 pack — semua **Aman** | Belum ada yang ≤ minimum |

**Laporan, filter Dari `2026-10-25` Sampai `2026-10-27`**

| Laporan | Hasil |
|---|---|
| Rekap pembayaran | 27 Okt: 2 transaksi Rp40.000 · 26 Okt: 1 transaksi Rp33.000 · 25 Okt: 2 transaksi Rp50.000 · **Total Rp123.000** |
| Layanan terlaris | Cuci Kering Lipat (2 transaksi, 6 kg) · Cuci Setrika (1, 5 kg) · Express (1, 3 kg) · Selimut (1, 2 pcs) · Bedcover (1, 1 pcs) |
| Selesai belum diambil | P003 — Budi Santoso, estimasi 27 Okt 2026 10.00, Rp31.000 |
| Belum lunas | P002 sisa **Rp20.000** · P003 sisa **Rp31.000** · P007 sisa **Rp17.000** |
| Stok menipis | "Semua stok aman." |

> 🧮 Cara cek cepat P005: DP 10.000 + pelunasan 30.000 = 40.000 = tagihan → **lunas**, jadi tidak ada di "belum lunas".

---

## 11. Antisipasi Pertanyaan Dosen

**1. Kenapa tidak memakai framework (Laravel/CodeIgniter)?**
Supaya setiap baris bisa dijelaskan dan dipahami alurnya dari nol (bootstrap → halaman → class → query). Struktur tetap rapi: `includes/` = logika, halaman = tampilan, `config/` = pengaturan.

**2. Apa itu CRUD generik dan apa untungnya?**
Satu mesin (`crud.php`) melayani 9 tabel berdasarkan konfigurasi di `tables.php`. Menambah tabel baru cukup menambah satu blok konfigurasi; tidak ada kode form/validasi yang disalin-tempel 9 kali.

**3. Kenapa pelanggan tidak perlu akun?**
Tujuannya menurunkan hambatan memesan. Identitas dilacak dengan pasangan **nomor nota + nomor HP**. Konsekuensinya, halaman publik hanya menampilkan data non-sensitif (status & estimasi).

**4. Kenapa harga pesanan public Rp0?**
Pelanggan tidak mengetahui berat cucian. Berat ditimbang petugas, lalu harga dihitung. Sampai saat itu tampil "Menunggu berat".

**5. Kenapa harga disalin ke `detail_pesanan.harga_satuan` (redundan)?**
Redundansi yang disengaja (*snapshot*). Tanpa itu, menaikkan harga layanan akan mengubah nilai seluruh nota lama dan merusak laporan keuangan.

**6. Kenapa pakai transaksi database?**
Membuat pesanan menulis ke beberapa tabel. Transaksi menjamin *all-or-nothing*; bila satu langkah gagal, semuanya dibatalkan (`rollBack`).

**7. Bagaimana mencegah SQL injection?**
Seluruh query memakai *prepared statement* (`?` + array parameter) dan `EMULATE_PREPARES=false`. Input pengguna tidak pernah disambung langsung ke string SQL. Nama tabel/kolom dinamis hanya dari konfigurasi tetap.

**8. Apa bedanya XSS dan CSRF, dan di mana pertahanannya?**
XSS = penyerang menyisipkan skrip ke halaman → dicegah `e()` (escape output). CSRF = penyerang membuat browser korban mengirim permintaan tanpa sadar → dicegah token CSRF per form + cookie `SameSite=Lax`.

**9. Kenapa password tidak bisa "dilihat" di database?**
Disimpan sebagai hash bcrypt (`password_hash`). Hash tidak bisa dibalik; login memakai `password_verify`.

**10. Kenapa nomor nota acak, bukan urut?**
Nota berurutan mudah ditebak (001, 002, 003…) sehingga orang bisa mengintip pesanan lain. Nota acak + wajib cocok nomor HP + pembatasan percobaan mempersulit hal itu.

**11. Kenapa ID tabel berformat `P001`, `C001` dan bukan auto-increment?**
Mudah dibaca manusia (prefix menunjukkan jenis data). Dibuat oleh `next_id()`. Pengecualian: `pengguna` memakai auto-increment.

**12. Bagaimana stok bahan berkurang otomatis?**
Setiap pemakaian bahan memicu `on_save` yang memanggil `stok_ubah()`. Kondisi `stok + delta >= 0` ada di dalam perintah `UPDATE`, sehingga stok tidak mungkin menjadi minus. Ubah/hapus pemakaian mengembalikan stok.

**13. Kenapa pesanan yang sudah dibayar tidak boleh dihapus?**
Itu jejak audit keuangan & produksi. Solusinya mengubah status, bukan menghapus.

**14. Bedakan "Pendapatan hari ini" dan "Pesanan hari ini".**
Pendapatan = uang **diterima** hari ini (tabel `pembayaran`). Pesanan = jumlah nota **dibuat** hari ini. Pesanan besar yang belum dibayar menambah yang kedua, tidak menambah yang pertama.

**15. Apa yang terjadi bila dua petugas menyimpan data di waktu yang sama?**
Pembaruan stok aman (satu perintah SQL atomik). Pembuatan ID memakai `MAX()+1`; dalam kasus sangat jarang bisa bentrok, tetapi kunci utama (PK) menolak duplikat sehingga transaksi dibatalkan dan tidak merusak data (lihat keterbatasan).

**16. Kenapa label status berbeda dengan nilai di database?**
Nilai DB singkat & stabil untuk logika (`selesai`), label dibuat bagi manusia ("Siap Diambil"). Pemetaan di satu konstanta `STATUS_LABEL`.

**17. Bagaimana aplikasi tetap berjalan bila foto belum diunggah?**
Atribut `onerror` pada `<img>` menyembunyikan gambar rusak dan menampilkan placeholder; CSS memberi ukuran tetap sehingga tata letak tidak bergeser.

**18. Kenapa hapus data memakai dialog konfirmasi?**
Mencegah salah klik. Skrip kecil di `admin_footer()` menahan pengiriman form yang punya `data-confirm` sampai user memilih "Ya, hapus".

---

## 12. Keterbatasan Sistem (jujur lebih baik daripada ketahuan)

Menyebutkan kekurangan sendiri dengan solusinya menunjukkan pemahaman. Berikut hal yang terbaca dari kode:

| # | Keterbatasan | Dampak | Ide perbaikan |
|---|---|---|---|
| 1 | **Status pesanan manual**; mencatat "Proses Cucian" tidak mengubah status otomatis. Status mesin (tersedia/dipakai/rusak) juga manual | Data bisa tidak sinkron | Ubah status otomatis saat proses dimulai/selesai |
| 2 | Perubahan status **tidak divalidasi urutannya** (bisa dari "Sudah Diambil" mundur ke "Menunggu") | Riwayat bisa janggal | Matriks transisi + log perubahan status |
| 3 | Pembatasan percobaan **berbasis session** | Bisa dilewati dengan menghapus cookie | Simpan hitungan per IP/akun di database |
| 4 | `next_id()` = `MAX()+1` | Dua simpan bersamaan berpotensi bentrok ID (ditolak PK → gagal simpan, bukan data rusak) | `AUTO_INCREMENT` atau tabel penghitung dengan kunci |
| 5 | Nomor nota hanya tampil sekali di sesi | Pelanggan yang menutup halaman kehilangan nota | Kirim via WhatsApp/ tampilkan ulang lewat verifikasi HP |
| 6 | Pelanggan dikenali dari **nama + HP** | Nomor sama dengan penulisan nama beda → dibuat pelanggan baru | Kunci utama pada HP / fitur gabung pelanggan |
| 7 | Layanan yang dipilih **dua kali** pada satu pesanan | Baris kedua **diabaikan diam-diam** | Tampilkan peringatan / gabungkan jumlah |
| 8 | Estimasi total di form (JS) memakai harga terkini | Bisa beda dari total tersimpan (harga snapshot) saat edit | Ambil harga snapshot untuk baris lama |
| 9 | Data contoh `pemakaian_bahan` dimasukkan **langsung tanpa mengurangi stok** | Stok awal (12/8/5) tidak mencerminkan pemakaian contoh; bila pemakaian contoh dihapus/diubah, stok bergeser dari angka awal | Hitung ulang stok awal atau jalankan pemakaian lewat aplikasi |
| 10 | Cookie sesi belum bertanda `Secure` | Pada HTTPS produksi sebaiknya ditambahkan | `'secure' => true` di `session_set_cookie_params` |
| 11 | Akun & password bawaan (`admin123`, `petugas123`) | Risiko bila lupa diganti | Paksa ganti password saat login pertama |
| 12 | Tidak ada pengujian otomatis | Perubahan kode berisiko regresi | Unit test untuk `saveItems`, `stok_ubah`, validasi pembayaran |
| 13 | Tidak ada notifikasi (WhatsApp/email) ke pelanggan | Pelanggan harus aktif mengecek | Integrasi WhatsApp API |
| 14 | Nota data contoh formatnya beda dengan nota buatan aplikasi | Hanya kosmetik | Samakan format di SQL |

---

## 13. Cheat Sheet & Glosarium

### 13.1 Istilah teknis dalam bahasa sederhana

| Istilah | Arti singkat | Di proyek ini |
|---|---|---|
| **CRUD** | Create, Read, Update, Delete | Semua menu admin |
| **PDO** | Cara PHP berbicara dengan database | `Database.php` |
| **Prepared statement** | Query dengan "lubang" `?` yang diisi terpisah → aman dari injeksi | Semua query |
| **Transaksi** | Beberapa langkah dianggap satu kesatuan | `create()`, `crud_save()` |
| **Rollback** | Membatalkan semua langkah transaksi | Blok `catch` |
| **Foreign Key** | Kolom yang menunjuk ke kunci tabel lain | Semua relasi |
| **ON DELETE CASCADE** | Hapus induk → anak ikut terhapus | `detail_pesanan` |
| **Snapshot** | Menyalin nilai saat itu agar tidak ikut berubah | `harga_satuan` |
| **Singleton** | Hanya satu objek yang dipakai bersama | `Database::pdo()` |
| **Hash** | Pengacakan satu arah | Password |
| **Session** | Memori sementara di server per pengunjung | Login, flash, nota terakhir |
| **Flash message** | Pesan yang tampil sekali setelah redirect | `flash()` |
| **CSRF token** | Kode rahasia di form untuk membuktikan form asli | `csrf_field()` |
| **XSS** | Penyisipan skrip lewat teks | `e()` |
| **Honeypot** | Kolom jebakan untuk bot | `name="website"` |
| **Escape** | Mengubah karakter berbahaya jadi aman ditampilkan | `htmlspecialchars` |
| **Normalisasi** | Menyeragamkan format data | `normalize_hp()` |
| **Pagination** | Membagi data jadi halaman | `paginate()`, `pager()` |
| **Redirect** | Memindahkan browser ke halaman lain | `redirect()` |

### 13.2 Satu halaman ringkasan "kalau ditanya cepat"

- **Apa ini?** Aplikasi laundry dua sisi: pelanggan (tanpa login) & petugas/admin (login).
- **Alur inti:** Pesan → nota → petugas timbang & hitung → proses cuci (mesin + bahan) → bayar (DP/cicil/lunas) → siap diambil → diambil.
- **4 status:** Menunggu → Diproses → Siap Diambil → Sudah Diambil.
- **Rumus:** tagihan = Σ(jumlah × harga snapshot) + antar jemput; sisa = tagihan − pembayaran.
- **Dua file paling penting:** `includes/Pesanan.php` (logika pesanan) dan `includes/crud.php` + `tables.php` (CRUD generik).
- **Keamanan inti:** prepared statement, `e()`, token CSRF, bcrypt, rate limit, `.htaccess`, transaksi.
- **Aturan bisnis inti:** bayar ≤ tagihan · stok ≥ 0 · jenis mesin sesuai tahap · berat ≤ kapasitas · pesanan berbayar tak boleh dihapus.
- **Kelemahan yang diakui:** status manual, rate limit per sesi, ID `MAX()+1`, belum ada notifikasi.

### 13.3 Cara menjalankan (ulang)

1. Salin folder `ating-laundry` ke `htdocs` (XAMPP).
2. phpMyAdmin → **Import** → `database/db_laundry.sql` (membuat ulang database `db_laundry` beserta data contoh).
3. Cek `config/config.php` (user `root`, password kosong untuk XAMPP; isi nomor WhatsApp & tautan Maps).
4. Buka `http://localhost/ating-laundry/` (public) dan `http://localhost/ating-laundry/admin/login.php` (admin).

---

*Dokumen ini dibuat dari pembacaan seluruh 36 file proyek. Rujukan baris kode dan perilaku mengacu pada versi yang ada di `ating-laundry.zip`.*
