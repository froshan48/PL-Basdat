# 09 — Keamanan

[← Kamus tampilan](08-kamus-tampilan.md) | [Berikutnya: Skenario demo →](10-skenario-demo.md)

Keamanan adalah topik favorit dosen. Di sini tiap ancaman dijelaskan dengan perumpamaan, lalu dihubungkan ke kode.

---

## 1. Ringkasan Cepat

| Ancaman | Perumpamaan | Perlindungan | Di mana |
|---|---|---|---|
| **SQL Injection** | Menulis perintah jahat di kolom isian | *Prepared statement*: input hanya jadi isi, bukan perintah | `Database.php` |
| **XSS** | Menyelipkan skrip jahat di teks | `e()` mengubah karakter berbahaya jadi teks biasa | `helpers.php`, semua tampilan |
| **CSRF** | Dipaksa menekan tombol tanpa sadar | Token rahasia di setiap form | `csrf_*` di `helpers.php` |
| **Password bocor** | Buku catatan password dicuri | Password disimpan sebagai hash bcrypt | `Auth.php` |
| **Pencurian sesi** | Meminjam "karcis masuk" orang lain | Ganti nomor sesi saat login; cookie `httponly` + `SameSite` | `Auth.php`, `bootstrap.php` |
| **Tebak password / nota** | Mencoba kunci satu per satu | Batas percobaan 6 / 8 per 10 menit | `login.php`, `cek.php` |
| **Robot spam** | Robot mengisi semua form | Honeypot + jeda 5 detik | `pesan.php` |
| **Menebak nota orang** | Menebak nomor tiket | Nota acak + wajib cocok HP + pesan error tunggal | `new_nota()`, `cek.php` |
| **Membuka file internal** | Masuk lewat pintu belakang | `.htaccess` "Require all denied" | `config/`, `includes/` |
| **Data pribadi bocor** | Papan pengumuman terlalu detail | Halaman publik tanpa harga dan alamat | `cek.php` |
| **Hak akses** | Pegawai membuka ruang direktur | Peran admin/petugas | `Auth.php`, `tables.php` |
| **Data setengah jadi** | Transfer uang yang terputus | Transaksi dan rollback | `Pesanan.php`, `crud_save` |
| **Stok minus / kelebihan bayar** | Salah hitung | Validasi di server | `stok_ubah`, `validate` |

---

## 2. Penjelasan Tiap Ancaman

### 🛡️ SQL Injection
**Bahaya:** penyerang mengetik potongan SQL di kolom (misal username) untuk membaca atau merusak database.
**Pertahanan:** semua query memakai *prepared statement*: perintah SQL ditulis dulu dengan tanda `?`, lalu isinya dikirim **terpisah**. Isian apa pun hanya dianggap data.
**Tambahan:** nama tabel dan kolom yang dinamis (di CRUD generik) hanya berasal dari daftar tetap `tables.php`, bukan dari input pengguna.

### 🛡️ XSS (Cross-Site Scripting)
**Bahaya:** penyerang mengetik `<script>…</script>` di kolom nama. Kalau ditampilkan mentah, skrip itu jalan di browser orang lain.
**Pertahanan:** setiap teks dari pengguna ditampilkan lewat `e()` (memakai `htmlspecialchars`). `<b>tes</b>` akan tampil **apa adanya sebagai teks**, tidak menjadi huruf tebal.

### 🛡️ CSRF
**Bahaya:** kamu sedang login sebagai admin, lalu membuka situs jahat. Situs itu diam-diam mengirim form "hapus data" ke aplikasi kita memakai sesi loginmu.
**Pertahanan:** setiap form punya **token rahasia** acak per sesi. Server membandingkan token itu (dengan `hash_equals`). Form dari situs jahat tidak punya token yang benar → ditolak **Error 419**.

### 🛡️ Password
Password tidak pernah disimpan asli. Dipakai `password_hash` (bcrypt) saat menyimpan dan `password_verify` saat login. Hash tidak bisa dibalik, jadi walau database bocor, password asli tidak langsung terbaca.

### 🛡️ Sesi
- Saat login berhasil, nomor sesi **diganti** (`session_regenerate_id`) sehingga nomor sesi lama yang mungkin sudah diketahui orang lain tidak berguna (*session fixation*).
- Cookie sesi diberi `httponly` (tidak bisa dibaca JavaScript) dan `SameSite=Lax` (tidak ikut terkirim dari situs lain pada kebanyakan permintaan lintas situs).

### 🛡️ Pembatasan Percobaan
- Login: 6 kali per 10 menit.
- Cek status: 8 kali per 10 menit.
- Form pesan: jeda minimal 5 detik.

### 🛡️ Penjaga Pintu (`.htaccess`)
- `config/` dan `includes/` → `Require all denied` (403).
- Folder utama memblokir `.sql`, `.md`, `.txt`.

### 🛡️ Transaksi
Pembuatan pesanan menyentuh beberapa tabel. Transaksi memastikan **semua berhasil atau semua dibatalkan**. Tidak ada pesanan tanpa detail.

---

## 3. Kalimat Kunci untuk Presentasi

> "Pemeriksaan di browser, seperti atribut `required` atau `min`, hanya untuk kenyamanan pengguna. **Penjaga yang sebenarnya adalah pemeriksaan di server**, karena data dari browser bisa dimanipulasi."

---

## ✅ Cek Pemahaman

1. Apa bedanya XSS dan CSRF? Bagaimana pertahanan masing-masing?
2. Kenapa password disimpan dalam bentuk hash?
3. Kenapa pemeriksaan harus ada di server, bukan hanya di browser?

Lanjut: **[10 — Skenario demo →](10-skenario-demo.md)**
