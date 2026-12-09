# 04 — Database

[← Peta file](03-peta-file.md) | [Berikutnya: Cara kode bekerja →](05-cara-kode-bekerja.md)

Database bernama **`db_laundry`**, berisi **11 tabel**. Tabel itu seperti lembar Excel: ada kolom (judul) dan baris (data).

---

## 1. Hubungan Antar Tabel

Cara membaca: garis menunjukkan "punya". Satu pelanggan **punya banyak** pesanan.

```
                    ┌─────────────┐
                    │  pelanggan  │
                    └──────┬──────┘
                           │ punya banyak
                           ▼
 ┌─────────┐         ┌────────────┐        ┌─────────────────┐       ┌──────────┐
 │ petugas │◄────────│  PESANAN   │───────►│ detail_pesanan  │──────►│ layanan  │
 └───┬─────┘ penerima└─┬────────┬─┘        └─────────────────┘       └──────────┘
     │                 │        │
     │ punya akun      │        │
     ▼                 ▼        ▼
 ┌─────────┐   ┌───────────┐ ┌───────────────┐       ┌─────────┐
 │pengguna │   │pembayaran │ │ proses_cucian │──────►│  mesin  │
 │ (login) │   └───────────┘ └──────┬────────┘       └─────────┘
 └─────────┘                        │
                                    ▼
                           ┌─────────────────┐       ┌─────────┐
                           │ pemakaian_bahan │──────►│  bahan  │
                           └─────────────────┘       └─────────┘
```

**Kalimat siap pakai untuk presentasi:**

- Satu **pelanggan** bisa punya banyak **pesanan**.
- Satu **pesanan** punya banyak **detail** (karena boleh memilih beberapa layanan), banyak **pembayaran** (DP lalu pelunasan), dan banyak **proses cucian** (cuci, lalu kering).
- Satu **proses cucian** memakai satu **mesin**, dikerjakan satu **petugas**, dan memakai banyak **bahan**.
- Akun **pengguna** boleh dihubungkan ke **petugas**. Admin murni tidak wajib punya data petugas.

---

## 2. Daftar Tabel

| Tabel | Isinya | Contoh ID |
|---|---|---|
| `pelanggan` | Nama, no HP, alamat | `C001` |
| `petugas` | Pegawai laundry | `PT01` |
| `pengguna` | Akun login (username, password acak, peran) | 1, 2, 3 |
| `layanan` | Jenis layanan, harga, lama pengerjaan | `L01` |
| `mesin` | Mesin cuci dan pengering, kapasitas | `M001` |
| `bahan` | Deterjen, pewangi, plastik; stok | `B01` |
| **`pesanan`** | Nota, pelanggan, status, total biaya | `P001` |
| `detail_pesanan` | Layanan apa saja di tiap pesanan | `D001` |
| `proses_cucian` | Catatan cuci/kering di mesin | `PR001` |
| `pembayaran` | Setiap uang yang masuk | `BY001` |
| `pemakaian_bahan` | Bahan yang terpakai tiap proses | `PB001` |

Huruf depan ID memudahkan dibaca: `P` = pesanan, `C` = pelanggan, `L` = layanan, dan seterusnya.

---

## 3. Kolom Penting dan Alasannya

| Kolom | Penjelasan sederhana | Kenapa begitu |
|---|---|---|
| `pesanan.no_nota` (unik) | Nomor yang dilihat pelanggan | Dibuat **acak**, supaya tidak bisa ditebak seperti 001, 002, 003 |
| `pesanan.id_petugas` boleh kosong | Petugas penerima | Pesanan online belum punya petugas |
| `pesanan.sumber_pesanan` | `public` atau `admin` | Untuk badge dan kotak kuning dashboard |
| `pesanan.total_biaya` | Total harga layanan | Nilai awal 0 → tampil "Menunggu berat" |
| `pesanan.biaya_antar_jemput` | Ongkos antar jemput | Tagihan = total + antar jemput |
| `pesanan.estimasi_selesai` | Perkiraan selesai | Waktu masuk + durasi layanan **terlama** |
| `detail_pesanan.harga_satuan` | **Salinan** harga saat memesan | Biar nota lama tidak berubah (snapshot) |
| `layanan.status_aktif` | 1 = dijual, 0 = tidak | Dinonaktifkan, tidak dihapus, supaya nota lama utuh |
| `pembayaran.jenis_bayar` | DP / cicilan / pelunasan | Mendukung bayar bertahap |
| `proses_cucian.tahap` | cuci atau kering | Dipakai untuk mencocokkan jenis mesin |
| `bahan.stok_minimum` | Batas peringatan | Memicu "Menipis" / "Perlu dipantau" |
| `pengguna.password` | Teks acak hasil enkripsi satu arah (bcrypt) | Password asli tidak tersimpan |

### Aturan penghapusan (relasi dijaga database)

| Kamu coba | Hasilnya |
|---|---|
| Hapus pesanan → detailnya | Ikut terhapus otomatis (`CASCADE`) |
| Hapus layanan/pelanggan/mesin/petugas/bahan yang masih dipakai | **Ditolak**: "Data tidak dapat dihapus karena masih dipakai oleh data lain." |
| Hapus pesanan yang sudah ada pembayaran atau proses | **Ditolak** oleh kode: "…Ubah statusnya saja." |

---

## 4. Rumus Hitungan

```
subtotal       = jumlah × harga_satuan
total_biaya    = jumlah semua subtotal
total tagihan  = total_biaya + biaya_antar_jemput
sisa tagihan   = total tagihan − jumlah semua pembayaran
estimasi       = tanggal_masuk + durasi layanan terlama
```

**Contoh (pesanan P007):** 4 kg × Rp8.000 = **Rp32.000**. Sudah bayar DP Rp15.000, jadi sisa **Rp17.000**.

---

## 5. Data Contoh (hafalkan untuk demo)

### Layanan

| ID | Nama | Satuan | Harga | Estimasi |
|---|---|---|---|---|
| L01 | Cuci Kering Lipat | kg | Rp6.000 | 48 jam |
| L02 | Cuci Setrika | kg | Rp8.000 | 48 jam |
| L03 | Setrika Saja | kg | Rp5.000 | 24 jam |
| L04 | Express Cuci Setrika | kg | Rp11.000 | 6 jam |
| L05 | Bedcover | pcs | Rp25.000 | 72 jam |
| L06 | Selimut | pcs | Rp20.000 | 72 jam |

### Akun login awal

| Username | Password | Peran |
|---|---|---|
| `admin` | `admin123` | admin |
| `marlina` | `petugas123` | petugas |

> Di database, password tersimpan sebagai teks acak (`$2y$12$…`), bukan `admin123`.

### Pesanan contoh

| ID | Nota | Pelanggan | Status | Total | Dibayar | Keadaan |
|---|---|---|---|---|---|---|
| P001 | AT-20261025-001 | Andi | Diproses | 30.000 | 30.000 | **Lunas** |
| P002 | AT-20261025-002 | Siti | Diproses | 40.000 | 20.000 | **DP**, sisa 20.000 |
| P003 | AT-20261026-001 | Budi | Siap Diambil | 31.000 | 0 | **Belum bayar, belum diambil** |
| P004 | AT-20261026-002 | Nanda | Sudah Diambil | 33.000 | 33.000 | Lunas via QRIS |
| P005 | AT-20261027-001 | Dimas | Sudah Diambil | 40.000 | 40.000 | DP 10.000 + pelunasan 30.000 |
| P006 | AT-DEMO-K7M2 | Rina | Menunggu | **0** | 0 | **Pesanan online**, belum ditimbang |
| P007 | AT-DEMO-HARI1 | Andi | Diproses | 32.000 | 15.000 | Dibuat "hari ini", sisa 17.000 |

> 💡 P001–P005 sengaja mewakili **setiap keadaan** (lunas, DP, belum bayar, belum diambil, sudah diambil) supaya semua laporan ada isinya saat demo.

> ⚠️ Format nota contoh (`AT-20261025-001`) berbeda dari nota buatan aplikasi (`AT-261208-K7M2`) karena data contoh dibuat manual. Itu wajar.

---

## ✅ Cek Pemahaman

1. Kenapa `detail_pesanan` menyimpan `harga_satuan` padahal harga sudah ada di tabel `layanan`?
2. Bagaimana cara menghitung sisa tagihan?
3. Kenapa layanan tidak dihapus, tapi dinonaktifkan?
4. Kenapa nomor nota dibuat acak?

Lanjut: **[05 — Cara kode bekerja →](05-cara-kode-bekerja.md)**
