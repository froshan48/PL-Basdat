<?php
// ====== Pengaturan koneksi database ======
const DB_HOST = 'localhost';
const DB_NAME = 'db_laundry';
const DB_USER = 'root';
const DB_PASS = '';          // XAMPP default kosong

// ====== Informasi usaha (tampil di halaman public) ======
const APP_NAME     = 'Ating Laundry';
const OUTLET_ALAMAT = 'Jl. Letjen Suprapto 22-41, Baru Ulu, Kec. Balikpapan Barat, Kota Balikpapan';
const OUTLET_JAM    = 'Setiap hari, 07.30 - 20.00 WITA';
const WA_ADMIN      = '08xx-xxxx-xxxx';   // ganti dengan nomor WhatsApp admin
const WA_LINK       = '';                 // contoh: https://wa.me/628123456789
const MAPS_LINK     = '';                 // tautan Google Maps outlet

date_default_timezone_set('Asia/Makassar');
