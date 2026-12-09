# 08 — Kamus Tampilan ⭐

[← Halaman admin](07-halaman-admin.md) | [Berikutnya: Keamanan →](09-keamanan.md)

File ini untuk menjawab pertanyaan dosen: **"Maksud tampilan ini apa, dan kenapa ini bisa terjadi?"**

Cara pakai: cari tampilan yang ditunjuk dosen di kolom pertama, lalu baca arti dan penyebabnya.

---

## 1. Badge, Label, dan Warna

| Yang terlihat | Artinya | Kenapa muncul |
|---|---|---|
| Badge **kuning "Menunggu"** | Status pesanan `diterima` | Fungsi `badge()` mengubah nilai database jadi label lewat `STATUS_LABEL` |
| Badge **biru "Diproses"** | Status `diproses` | Sama |
| Badge **hijau "Siap Diambil"** | Status `selesai` (cucian beres) | Nilai database `selesai`, label dibuat ramah pelanggan |
| Badge **abu "Sudah Diambil"** | Status `diambil` | Sama |
| Badge **"Public" / "Admin"** di daftar pesanan | Pesanan dibuat oleh siapa | Kolom `sumber_pesanan` |
| Badge **"Aktif" / "Nonaktif"** | Layanan/akun dipakai atau tidak | Kolom bertipe ya/tidak |
| Badge **"Menipis"** di Stok Bahan | Stok ≤ batas minimum | Perbandingan `stok <= stok_minimum` |
| **"Perlu dipantau"** (oranye) vs **"Aman"** (hijau) di dashboard | Sama seperti di atas | Perbandingan stok dan minimum |
| **Sisa tagihan** oranye / hijau | Masih utang / sudah lunas | `sisa > 0 ? oranye : hijau` |
| Garis **timeline** tebal di cek status | Tahap yang sudah lewat / sedang berjalan | Indeks tahap dibandingkan dengan status sekarang |

---

## 2. Teks Pengganti dan Tampilan Kosong

| Yang terlihat | Artinya | Kenapa muncul |
|---|---|---|
| Total **"Menunggu berat"** | Total biaya masih Rp0 | Pesanan online: jumlah = 0, petugas belum menimbang |
| **"Belum ada (pesanan public)"** di petugas penerima | Belum ada petugas | `id_petugas` kosong (NULL) |
| Tanda **"-"** | Data kosong | `tgl()` dan tabel mengganti data kosong dengan strip |
| Kotak **"Foto layanan"** | File foto belum ada | `onerror` menyembunyikan gambar rusak, placeholder tampil |
| Kotak putus-putus **"Foto hero belum ditambahkan"** | `hero-laundry.jpg` belum ada | Mekanisme `onerror` yang sama |
| WhatsApp tertulis **"08xx-xxxx-xxxx"** | Nomor belum diatur | Nilai awal `WA_ADMIN` di `config.php` |
| Peta: **"Tambahkan tautan Google Maps pada konfigurasi"** | `MAPS_LINK` kosong | Kondisi `MAPS_LINK ? … : …` |
| **"Daftar layanan belum tersedia."** | Tidak ada layanan aktif | Query `status_aktif = 1` mengembalikan 0 baris |
| **"Belum ada data. Klik "Tambah"…"** | Tabel kosong | `if (!$rows)` di `crud_run()` |
| **"Semua pesanan sudah lunas."** / **"Semua stok aman."** / **"Tidak ada cucian yang menunggu diambil."** | Laporan kosong | Query laporan tidak menemukan baris |
| Logo hanya simbol **✦** | `logo.png` belum ada | Gambar disembunyikan, simbol jadi pengganti |

---

## 3. Kotak Kuning (Peringatan) dan Hijau (Sukses)

| Yang terlihat | Artinya | Kenapa muncul |
|---|---|---|
| *"N pesanan dari halaman public menunggu konfirmasi berat/jumlah."* | Ada pesanan pelanggan belum ditimbang | `sumber_pesanan='public' AND status='diterima'` |
| *"Berat/jumlah belum diisi. Klik "Edit pesanan"…"* | Total pesanan itu Rp0 | `total_biaya == 0` |
| *"Pesanan ditandai sudah diambil, tetapi masih ada sisa tagihan."* | Status Sudah Diambil tapi belum lunas | `dibayar < tagihan` saat status jadi `diambil`. **Hanya peringatan, tidak memblokir** |
| *"Data berhasil disimpan."* / *"Data berhasil dihapus."* | CRUD sukses | `flash('ok', …)` setelah commit |
| *"Status pesanan diperbarui."* | Status berhasil diubah | `setStatus()` sukses |

---

## 4. Pesan Error (Kotak Merah)

### A. Akses dan sesi

| Pesan | Penyebab | Alasan dibuat begitu |
|---|---|---|
| *Tiba-tiba muncul halaman login* | Belum login atau sesi habis | `Auth::require()` di setiap halaman admin |
| *"Menu ini hanya dapat diakses oleh admin."* | Petugas membuka menu Pengguna (misal lewat mengetik alamat) | `Auth::requireAdmin()`; menu juga disembunyikan dari petugas |
| *"Username atau password salah, atau akun tidak aktif."* | Salah login **atau** akun nonaktif | Satu pesan umum agar tidak membocorkan info |
| *"Terlalu banyak percobaan masuk…"* | 6 kali gagal dalam 10 menit | Mencegah tebak password berulang |
| *"Terlalu banyak percobaan. Coba lagi…"* (cek status) | 8 kali cek dalam 10 menit | Mencegah menebak nota |
| **Error 419** "Sesi formulir kedaluwarsa. Kembali dan muat ulang halaman." | Token CSRF tidak cocok: form terlalu lama dibuka, cookie hilang, atau form dikirim dari situs lain | `csrf_check()` |
| *"Mohon tunggu beberapa detik sebelum mengirim lagi."* | Kirim pesanan dua kali kurang dari 5 detik | Mencegah klik ganda dan spam |
| Setelah kirim form, **tiba-tiba kembali ke beranda** | Kolom jebakan `website` terisi | Honeypot |
| **"Koneksi database gagal…"** | MySQL mati, config salah, atau database belum diimpor | `catch` di `Database::pdo()` |

### B. Kesalahan isian

| Pesan | Penyebab |
|---|---|
| *"Nomor HP tidak valid. Contoh: 081234567890."* | `normalize_hp()` gagal (bukan 9–15 digit berawalan 0) |
| *"Nama lengkap wajib diisi (maksimal 100 karakter)."* | Nama kosong atau terlalu panjang |
| *"Pilih minimal satu layanan."* | Tidak ada layanan yang dipilih |
| *"Layanan "X" sedang tidak aktif."* | Menambah layanan nonaktif ke pesanan baru |
| *"… wajib diisi."* / *"… maksimal N karakter."* / *"… harus berupa angka (tidak negatif)."* | Pemeriksaan umum di `crud_collect()` |
| *"Password minimal 6 karakter."* / *"Password wajib diisi untuk akun baru."* | Aturan tabel pengguna |
| *"Username 3-50 karakter: huruf, angka, titik, atau garis bawah."* | Aturan format username |

### C. Aturan bisnis

| Pesan | Penyebab | Alasan bisnis |
|---|---|---|
| *"Pesanan dari dashboard wajib memiliki petugas penerima."* | Simpan pesanan admin tanpa petugas | Ada yang bertanggung jawab |
| *"Pembayaran melebihi tagihan. Sisa tagihan pesanan ini Rp…"* | Bayar lebih dari sisa | Cegah salah ketik nominal |
| *"…Sisa tagihan pesanan ini **Rp0**."* | Catat bayar untuk pesanan yang totalnya masih 0 | Pesanan online belum ditimbang, belum ada tagihan |
| *"Jumlah bayar harus lebih dari 0."* | Nominal 0 | — |
| *"Stok bahan tidak cukup untuk pemakaian ini."* | Pemakaian lebih dari stok | `stok_ubah()` menolak stok minus |
| *"Tahap cuci harus memakai mesin cuci."* / *"Tahap kering harus memakai mesin pengering."* | Salah jenis mesin | Tidak masuk akal secara fisik |
| *"Berat melebihi kapasitas mesin (8 kg)."* | Berat melebihi kapasitas | Mesin tidak boleh kelebihan muatan |
| *"Waktu selesai tidak boleh sebelum waktu mulai."* | Selesai lebih awal dari mulai | Konsistensi waktu |
| *"Pesanan tidak dapat dihapus karena sudah memiliki pembayaran atau proses cucian. Ubah statusnya saja."* | Hapus pesanan yang punya riwayat | Catatan keuangan dan produksi harus aman |
| *"Data tidak dapat dihapus karena masih dipakai oleh data lain."* | Hapus data master yang dipakai | Batasan *foreign key* database |
| *"Anda tidak dapat menonaktifkan atau menurunkan akun admin yang sedang dipakai."* | Admin mengedit akunnya sendiri | Mencegah mengunci diri |
| *"Akun yang sedang dipakai tidak dapat dihapus."* | Admin menghapus akunnya sendiri | Sama |
| *"Akun petugas harus terhubung ke data petugas."* | Peran petugas tanpa data petugas | Akun petugas butuh identitas pegawai |
| *"Username sudah dipakai."* / *"Petugas tersebut sudah memiliki akun."* | Melanggar aturan unik di database | Ditangkap dari pesan error database |
| *"Pesanan tidak ditemukan."* / *"Data tidak ditemukan."* | ID di alamat tidak ada | Dicek sebelum ubah/hapus |

---

## 5. Angka yang Sering Bikin Bingung

| Pertanyaan | Jawaban |
|---|---|
| "Kenapa **Pendapatan hari ini** Rp0 padahal ada pesanan masuk?" | Angka itu uang yang **dicatat diterima hari ini**, bukan nilai pesanan. Pesanan baru yang belum dibayar = Rp0. |
| "Kenapa **Sedang diproses** tidak sama dengan pesanan hari ini?" | Menghitung **semua** pesanan berstatus Diproses, dari tanggal kapan pun. |
| "Kenapa total Rp0 padahal layanan sudah dipilih?" | Pesanan online: jumlah belum diisi (lihat bagian 2). |
| "Kenapa pesanan tidak muncul di **belum lunas**?" | Totalnya masih Rp0, atau sudah lunas. |
| "Kenapa rekap pembayaran kosong?" | Filter bawaan: tanggal 1 bulan ini sampai hari ini. Kalau tidak ada pembayaran di rentang itu, kosong. Atur *Dari/Sampai*. |
| "Kenapa dashboard beda kalau database diimpor lagi besok?" | Data contoh P006, P007, BY006 memakai `NOW()`, jadi "hari ini" mengikuti waktu impor. |
| "Kenapa harga di nota lama tidak berubah saat harga layanan naik?" | *Snapshot* harga di `detail_pesanan.harga_satuan`. |
| "Kenapa estimasi selesai beda-beda?" | Waktu masuk + durasi **terlama** layanan di pesanan (Express 6 jam, Cuci 48 jam, Bedcover 72 jam). |
| "Kenapa nomor nota tidak muncul lagi setelah ditutup?" | Hanya disimpan di session browser saat itu. |

---

## ✅ Cek Pemahaman

Tutup file ini, lalu jelaskan dengan rumus 3 langkah (apa, kenapa, tujuan):

1. Tulisan "Menunggu berat"
2. Kotak kuning di dashboard
3. Error "Pembayaran melebihi tagihan"
4. Badge hijau "Siap Diambil"

Lanjut: **[09 — Keamanan →](09-keamanan.md)**
