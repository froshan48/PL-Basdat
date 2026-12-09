# 📘 Panduan Belajar Ating Laundry

Panduan ini membantu kamu **mengerti** aplikasi Ating Laundry dan **menjelaskannya** saat presentasi atau ditanya dosen.

Bahasanya dibuat sederhana. Setiap file membahas **satu topik saja**, jadi bisa dibaca sedikit-sedikit.

---

## 🗺️ Urutan Baca

| No | File | Isinya | Waktu baca |
|---|---|---|---|
| 01 | [Gambaran umum](01-gambaran-umum.md) | Aplikasi ini apa, siapa yang memakai | 5 menit |
| 02 | [**Alur penggunaan** ⭐](02-alur-penggunaan.md) | Langkah demi langkah cara memakai aplikasi | 10 menit |
| 03 | [Peta file](03-peta-file.md) | Fungsi setiap file dan folder | 5 menit |
| 04 | [Database](04-database.md) | Tabel, hubungan antar tabel, data contoh | 10 menit |
| 05 | [Cara kode bekerja](05-cara-kode-bekerja.md) | Apa yang terjadi di belakang layar | 15 menit |
| 06 | [Halaman pelanggan](06-halaman-pelanggan.md) | Penjelasan 4 halaman publik | 8 menit |
| 07 | [Halaman admin](07-halaman-admin.md) | Penjelasan halaman petugas dan admin | 12 menit |
| 08 | [**Kamus tampilan** ⭐](08-kamus-tampilan.md) | "Tampilan ini artinya apa dan kenapa muncul?" | 10 menit |
| 09 | [Keamanan](09-keamanan.md) | Cara aplikasi melindungi data | 5 menit |
| 10 | [Skenario demo](10-skenario-demo.md) | Naskah latihan presentasi | 10 menit |
| 11 | [Tanya jawab dosen](11-tanya-jawab-dosen.md) | 18 pertanyaan dan jawabannya | 10 menit |
| 12 | [Kekurangan & istilah](12-kekurangan-dan-istilah.md) | Kelemahan sistem dan kamus istilah | 8 menit |

---

## ⚡ Jalur Cepat (kalau waktu mepet)

| Kondisi | Baca file |
|---|---|
| Presentasi **besok** | 01 → 02 → 10 → 11 |
| Takut ditanya "kenapa tampilan ini muncul?" | 08 |
| Ditanya soal database | 04 |
| Ditanya soal kode | 05 |
| Ditanya "apa kelemahan sistemmu?" | 12 |

---

## 🎤 Rumus Menjawab Dosen (3 langkah)

Kalau dosen menunjuk satu tampilan dan bertanya, jawab dengan urutan ini:

1. **APA** → "Tampilan ini menunjukkan …"
2. **KENAPA** → "Muncul karena di kode ada kondisi … (sebut nama file)"
3. **TUJUAN** → "Dibuat begini supaya …"

**Contoh:** dosen menunjuk tulisan *"Menunggu berat"* di daftar pesanan.

> 1. **Apa:** itu artinya total biaya pesanan masih Rp0.
> 2. **Kenapa:** pesanan dari halaman pelanggan disimpan dengan jumlah 0, karena pelanggan belum menimbang cucian.
> 3. **Tujuan:** supaya petugas yang menimbang dan mengisi berat, sehingga harga akurat.

---

## 📌 Catatan Penting

- Panduan ini disusun dengan membaca **seluruh kode** proyek.
- Aplikasinya belum dijalankan saat panduan dibuat. Sebelum presentasi, **jalankan sekali di XAMPP** supaya angka di file 10 cocok dengan layarmu.
- Dalam panduan ini, **"pelanggan"** = orang yang menitip cucian. **"Petugas"** = pegawai laundry. **"Admin"** = pemilik/pengelola sistem.

---

Mulai: **[01 — Gambaran umum →](01-gambaran-umum.md)**
