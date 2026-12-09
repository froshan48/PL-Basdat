# 05 — Cara Kode Bekerja (di Balik Layar)

[← Database](04-database.md) | [Berikutnya: Halaman pelanggan →](06-halaman-pelanggan.md)

File ini menjawab: **"Waktu saya klik tombol, apa yang terjadi di kode?"**

---

## 1. Apa yang Terjadi Saat Halaman Dibuka?

Contoh: pelanggan membuka `cek.php`.

```
Browser minta cek.php
      │
      ▼
① cek.php memanggil includes/bootstrap.php
      │
      ├─ a. Nyalakan session (memori sementara per pengunjung)
      ├─ b. Baca config/config.php (password DB, nama usaha, zona waktu)
      ├─ c. Hitung alamat dasar (BASE_URL) otomatis
      └─ d. Muat semua alat: Database, helpers, Auth, Pesanan, layout
      │
      ▼
② Kode halaman jalan: baca input → periksa → ambil data dari database
      │
      ▼
③ Cetak kepala halaman + menu  (public_header / admin_header)
      │
      ▼
④ Cetak isi halaman (HTML bercampur PHP)
      │
      ▼
⑤ Cetak kaki halaman (footer)
```

**Kenapa alamat dasar dihitung otomatis?** Supaya aplikasi bisa ditaruh di folder apa saja tanpa mengubah link satu per satu.

---

## 2. `Database.php` — Satu Pintu ke Database

Semua pertanyaan ke database lewat 4 jalan pintas:

| Fungsi | Hasilnya | Dipakai untuk |
|---|---|---|
| `Database::run()` | Menjalankan perintah | Simpan, ubah, hapus |
| `Database::all()` | Banyak baris | Tabel daftar |
| `Database::one()` | Satu baris | Detail satu data |
| `Database::val()` | Satu angka/nilai | Menghitung jumlah, total |

**Pengaturan penting dan alasannya:**

| Pengaturan | Efek | Alasan |
|---|---|---|
| Error jadi "exception" | Error SQL bisa ditangkap `try/catch` | Memicu pembatalan (rollback) |
| *Prepared statement* asli | Input tidak pernah disambung ke SQL | **Anti SQL injection** |
| Zona waktu MySQL = PHP (WITA) | Jam database dan PHP sama | `NOW()` dan `date()` konsisten |

Kalau koneksi gagal, muncul pesan: *"Koneksi database gagal. Periksa config/config.php dan pastikan db_laundry sudah diimpor."*

> **Prepared statement, perumpamaannya:** seperti formulir dengan kotak kosong. Orang hanya boleh menulis **isi kotak**, tidak bisa mengubah kalimat formulirnya.

---

## 3. `Auth.php` — Login dan Hak Akses

**Langkah login:**
1. Cari user dengan username itu **dan** akun aktif.
2. Bandingkan password yang diketik dengan password acak di database (`password_verify`).
3. Cocok → **ganti nomor session** (`session_regenerate_id`) supaya sesi lama tidak bisa dicuri → simpan data user di session.

| Fungsi | Tugas |
|---|---|
| `Auth::check()` | Sudah login? |
| `Auth::require()` | Belum login → lempar ke halaman login |
| `Auth::isAdmin()` | Apakah admin? |
| `Auth::requireAdmin()` | Bukan admin → pesan *"Menu ini hanya dapat diakses oleh admin."* |
| `Auth::logout()` | Hapus session |

---

## 4. `helpers.php` — Kotak Peralatan

| Fungsi | Tugasnya | Contoh |
|---|---|---|
| `e()` | Membuat teks aman ditampilkan (**anti XSS**) | `<script>` → tampil sebagai teks biasa |
| `url()` / `asset()` | Membuat link dari alamat dasar | `/ating-laundry/cek.php` |
| `redirect()` | Pindah halaman | — |
| `flash()` | Pesan yang tampil **sekali** setelah pindah halaman | "Data berhasil disimpan." |
| `csrf_*` | Token rahasia di setiap form | Gagal → HTTP 419 |
| `rupiah()` | Format uang | `30000` → `Rp30.000` |
| `tgl()` | Format tanggal Indonesia | `25 Okt 2026, 08.00` |
| `badge()` | Label status berwarna | `selesai` → "Siap Diambil" hijau |
| `normalize_hp()` | Menyeragamkan nomor HP | `+62 812-3456-0001` → `081234560001` |
| `next_id()` | ID berikutnya | `P007` → `P008` |
| `new_nota()` | Membuat nota acak unik | `AT-261208-K7M2` |
| `stok_ubah()` | Tambah/kurangi stok, tolak bila minus | — |
| `paginate()` | Membagi data jadi halaman (15 baris) | — |

### Kenapa nomor HP "disamakan formatnya"?
Orang menulis `0812…`, `+62812…`, atau `812…`. Semuanya nomor yang sama. Karena HP dipakai untuk **mencari pesanan**, formatnya harus seragam. Aturannya: buang semua selain angka, awalan `62` jadi `0`, awalan `8` jadi `08`. Hasilnya harus berawalan `0` dan 9 sampai 15 digit; kalau tidak, dianggap tidak valid.

### Cara `new_nota()` bekerja
- Bentuk: `AT-` + tanggal (`yymmdd`) + `-` + 4 karakter acak.
- Karakter acak **tidak memakai I, O, 0, 1** supaya tidak tertukar saat dibaca.
- Kalau nota yang terbentuk ternyata sudah ada, diacak lagi sampai unik.

---

## 5. Kenapa Stok Tidak Mungkin Minus?

Fungsi `stok_ubah()` menjalankan satu perintah SQL ini:

```sql
UPDATE bahan SET stok = stok + ?  WHERE id_bahan = ?  AND stok + ? >= 0
```

Arti sederhananya: *"Ubah stok, **tapi hanya kalau hasilnya tidak di bawah nol**."*

- Kalau stok cukup → berhasil.
- Kalau tidak cukup → tidak ada baris yang diubah → kode melempar pesan *"Stok bahan tidak cukup untuk pemakaian ini."*
- Pengecekan dan perubahan terjadi **dalam satu perintah**, jadi dua orang yang mengurangi bersamaan tidak bisa membuat stok minus.

**Efek di menu Pemakaian Bahan:**

| Kamu | Stok |
|---|---|
| Catat pakai 0,25 liter | turun 0,25 |
| Ubah dari 0,25 jadi 0,40 | turun tambahan 0,15 |
| Hapus catatan pemakaian | naik 0,25 (kembali) |
| Pakai lebih dari stok | **ditolak**, tidak ada yang berubah |

---

## 6. `Pesanan.php` — Otak Pesanan

### a) Mencari atau membuat pelanggan
`Pelanggan::findOrCreate()` mencari pelanggan dengan **nama + nomor HP** sama. Ketemu → pakai data lama. Tidak ketemu → buat baru. Jadi pelanggan yang sama tidak terdaftar dua kali.

### b) Membuat pesanan (`Pesanan::create`) — pakai TRANSAKSI

```
Mulai transaksi
   ├─ tentukan pelanggan
   ├─ buat ID pesanan (P008) dan nota
   ├─ simpan pesanan (status "diterima")
   ├─ simpan setiap layanan, hitung total dan lama pengerjaan
   └─ perbarui total dan estimasi selesai
Selesai (commit)

Kalau ada error di mana pun → BATALKAN SEMUA (rollback)
```

> **Transaksi, perumpamaannya:** seperti transfer uang. Uang keluar dari rekeningmu **dan** masuk ke rekening tujuan harus terjadi bersamaan. Kalau yang kedua gagal, yang pertama dibatalkan.

**Pemeriksaan awal:**
- Pesanan dari admin **wajib** punya petugas penerima.
- Minimal satu layanan.

### c) Menghitung layanan (`saveItems`)
Untuk setiap layanan yang dipilih:
1. Lewati baris kosong dan layanan yang dipilih **dua kali** (yang kedua diabaikan).
2. Layanan nonaktif → ditolak (kecuali sudah ada di pesanan itu).
3. Ambil harga: **harga lama** jika layanan sudah ada di pesanan itu, kalau baru pakai **harga sekarang**.
4. `subtotal = jumlah × harga`, lalu ditambahkan ke total.
5. Catat durasi terlama untuk estimasi selesai.

### d) Mengubah pesanan (`update`)
Hapus detail lama → simpan ulang → hitung ulang total dan estimasi. Jika status jadi `diambil`, tanggal diambil diisi sekarang; jika status bukan `diambil`, tanggal itu dikosongkan.

### e) Mengubah status saja (`setStatus`)
Hanya menerima 4 status resmi. `diambil` mengisi tanggal diambil otomatis.

### f) Menghapus (`delete`)
Ditolak jika sudah ada pembayaran atau proses cucian: *"Pesanan tidak dapat dihapus karena sudah memiliki pembayaran atau proses cucian. Ubah statusnya saja."* Alasannya: catatan keuangan tidak boleh hilang.

---

## 7. CRUD Generik — "Satu Mesin untuk 9 Tabel"

**CRUD** = Create, Read, Update, Delete (tambah, lihat, ubah, hapus).

Daripada menulis 9 halaman hampir sama, proyek ini punya:
- **`tables.php`** = *buku resep* (tabel apa, kolom apa, aturan apa)
- **`crud.php`** = *mesin* yang membaca resep lalu membuat daftar, form, simpan, dan hapus

```
admin/master.php?t=layanan
        │
        ▼
 crud_run('layanan')
        │
        ├─ Tabel ada di resep? (tidak → 404)
        ├─ Khusus admin? (tabel pengguna) → cek peran
        ├─ Mau apa?  daftar │ tambah │ ubah
        ├─ POST hapus  → crud_delete()
        └─ POST simpan → periksa isian → simpan
```

### Isi satu resep di `tables.php`

| Kunci | Arti |
|---|---|
| `title` | Judul halaman |
| `pk`, `prefix`, `pad` | Kolom kunci dan format ID baru (`L` + 2 angka → `L07`) |
| `list` | Kolom yang ditampilkan di tabel |
| `search` | Kolom yang dicari di kotak pencarian |
| `fields` | Kolom form: label, tipe, wajib, panjang maksimal |
| `validate` | (opsional) aturan bisnis khusus |
| `on_save` | (opsional) tindakan tambahan, contoh ubah stok |
| `can_delete` | (opsional) larangan hapus |
| `admin_only` | (opsional) hanya admin |

### Aturan bisnis yang ditempel lewat resep

| Tabel | Aturan | Pesan jika dilanggar |
|---|---|---|
| Proses cucian | Cuci → mesin cuci; kering → pengering | "Tahap cuci harus memakai mesin cuci." |
| Proses cucian | Berat ≤ kapasitas mesin | "Berat melebihi kapasitas mesin (8 kg)." |
| Proses cucian | Selesai tidak boleh sebelum mulai | "Waktu selesai tidak boleh sebelum waktu mulai." |
| Pembayaran | Lebih dari 0 dan ≤ sisa tagihan | "Pembayaran melebihi tagihan. Sisa tagihan…" |
| Pemakaian bahan | Lebih dari 0; stok ikut berubah | "Stok bahan tidak cukup…" |
| Pengguna | Username 3–50 karakter, password min. 6, akun petugas harus terhubung ke petugas, admin tidak boleh mematikan dirinya sendiri | Pesan sesuai aturan |

---

## ✅ Cek Pemahaman

1. Apa yang dilakukan `bootstrap.php`?
2. Apa itu transaksi, dan kenapa dipakai saat membuat pesanan?
3. Bagaimana `stok_ubah()` mencegah stok minus?
4. Apa bedanya `tables.php` dan `crud.php`?

Lanjut: **[06 — Halaman pelanggan →](06-halaman-pelanggan.md)**
