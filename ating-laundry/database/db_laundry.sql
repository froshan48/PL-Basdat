DROP DATABASE IF EXISTS db_laundry;
CREATE DATABASE db_laundry CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_laundry;

CREATE TABLE pelanggan (
  id_pelanggan VARCHAR(10) PRIMARY KEY,
  nama_pelanggan VARCHAR(100) NOT NULL,
  no_hp VARCHAR(20) NOT NULL,
  alamat TEXT,
  catatan TEXT,
  tanggal_daftar DATE NOT NULL,
  INDEX idx_pelanggan_hp (no_hp)
);

CREATE TABLE petugas (
  id_petugas VARCHAR(10) PRIMARY KEY,
  nama_petugas VARCHAR(100) NOT NULL,
  no_hp VARCHAR(20)
);

CREATE TABLE pengguna (
  id_pengguna INT AUTO_INCREMENT PRIMARY KEY,
  id_petugas VARCHAR(10) NULL UNIQUE,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','petugas') NOT NULL,
  status_aktif BOOLEAN NOT NULL DEFAULT TRUE,
  FOREIGN KEY (id_petugas) REFERENCES petugas(id_petugas)
);

CREATE TABLE layanan (
  id_layanan VARCHAR(10) PRIMARY KEY,
  nama_layanan VARCHAR(100) NOT NULL,
  satuan ENUM('kg','pcs') NOT NULL,
  harga DECIMAL(12,2) NOT NULL,
  estimasi_durasi_jam INT NOT NULL,
  status_aktif BOOLEAN NOT NULL DEFAULT TRUE
);

CREATE TABLE mesin (
  id_mesin VARCHAR(10) PRIMARY KEY,
  nama_mesin VARCHAR(100) NOT NULL,
  jenis_mesin ENUM('cuci','pengering') NOT NULL,
  kapasitas_kg DECIMAL(6,2) NOT NULL,
  status_mesin ENUM('tersedia','dipakai','rusak') NOT NULL DEFAULT 'tersedia'
);

CREATE TABLE bahan (
  id_bahan VARCHAR(10) PRIMARY KEY,
  nama_bahan VARCHAR(100) NOT NULL,
  satuan VARCHAR(20) NOT NULL,
  stok DECIMAL(10,2) NOT NULL DEFAULT 0,
  stok_minimum DECIMAL(10,2) NOT NULL DEFAULT 0
);

CREATE TABLE pesanan (
  id_pesanan VARCHAR(10) PRIMARY KEY,
  no_nota VARCHAR(30) NOT NULL UNIQUE,
  id_pelanggan VARCHAR(10) NOT NULL,
  id_petugas VARCHAR(10) NULL,
  sumber_pesanan ENUM('public','admin') NOT NULL DEFAULT 'admin',
  tanggal_masuk DATETIME NOT NULL,
  estimasi_selesai DATETIME,
  tanggal_diambil DATETIME,
  status_pesanan ENUM('diterima','diproses','selesai','diambil') NOT NULL DEFAULT 'diterima',
  total_biaya DECIMAL(12,2) NOT NULL DEFAULT 0,
  biaya_antar_jemput DECIMAL(12,2) NOT NULL DEFAULT 0,
  catatan TEXT,
  FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan),
  FOREIGN KEY (id_petugas) REFERENCES petugas(id_petugas)
);

CREATE TABLE detail_pesanan (
  id_detail VARCHAR(10) PRIMARY KEY,
  id_pesanan VARCHAR(10) NOT NULL,
  id_layanan VARCHAR(10) NOT NULL,
  jumlah DECIMAL(10,2) NOT NULL,
  harga_satuan DECIMAL(12,2) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE,
  FOREIGN KEY (id_layanan) REFERENCES layanan(id_layanan)
);

CREATE TABLE proses_cucian (
  id_proses VARCHAR(10) PRIMARY KEY,
  id_pesanan VARCHAR(10) NOT NULL,
  id_mesin VARCHAR(10) NOT NULL,
  id_petugas VARCHAR(10) NOT NULL,
  tahap ENUM('cuci','kering') NOT NULL,
  berat_dimuat_kg DECIMAL(6,2),
  waktu_mulai DATETIME,
  waktu_selesai DATETIME,
  FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan),
  FOREIGN KEY (id_mesin) REFERENCES mesin(id_mesin),
  FOREIGN KEY (id_petugas) REFERENCES petugas(id_petugas)
);

CREATE TABLE pembayaran (
  id_pembayaran VARCHAR(10) PRIMARY KEY,
  id_pesanan VARCHAR(10) NOT NULL,
  tanggal_bayar DATETIME NOT NULL,
  jumlah_bayar DECIMAL(12,2) NOT NULL,
  metode_bayar ENUM('tunai','transfer','QRIS') NOT NULL,
  jenis_bayar ENUM('DP','cicilan','pelunasan') NOT NULL,
  FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan)
);

CREATE TABLE pemakaian_bahan (
  id_pemakaian VARCHAR(10) PRIMARY KEY,
  id_proses VARCHAR(10) NOT NULL,
  id_bahan VARCHAR(10) NOT NULL,
  jumlah_dipakai DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (id_proses) REFERENCES proses_cucian(id_proses),
  FOREIGN KEY (id_bahan) REFERENCES bahan(id_bahan)
);

-- ================= DATA AWAL =================
INSERT INTO layanan VALUES
('L01','Cuci Kering Lipat','kg',6000,48,TRUE),
('L02','Cuci Setrika','kg',8000,48,TRUE),
('L03','Setrika Saja','kg',5000,24,TRUE),
('L04','Express Cuci Setrika','kg',11000,6,TRUE),
('L05','Bedcover','pcs',25000,72,TRUE),
('L06','Selimut','pcs',20000,72,TRUE);

INSERT INTO bahan VALUES
('B01','Deterjen cair','liter',12,3),
('B02','Pewangi/pelembut','liter',8,2),
('B03','Plastik kemasan','pack',5,1);

INSERT INTO pelanggan VALUES
('C001','Andi Pratama','081234560001','Balikpapan',NULL,'2026-10-01'),
('C002','Siti Amelia','081234560002','Baru Ulu',NULL,'2026-10-02'),
('C003','Budi Santoso','081234560003','Balikpapan Barat',NULL,'2026-10-03'),
('C004','Nanda Putri','081234560004','Baru Ulu',NULL,'2026-10-04'),
('C005','Dimas Saputra','081234560005','Balikpapan',NULL,'2026-10-05'),
('C006','Rina Wulandari','081234560006','Baru Ulu, Balikpapan Barat',NULL,CURDATE());

INSERT INTO petugas VALUES
('PT01','Marlina','081200000001'),
('PT02','Petugas Simulasi 1','081200000002'),
('PT03','Petugas Simulasi 2','081200000003');

INSERT INTO mesin VALUES
('M001','Mesin Cuci 1','cuci',8,'tersedia'),
('M002','Mesin Cuci 2','cuci',8,'tersedia'),
('M003','Mesin Pengering 1','pengering',8,'tersedia'),
('M004','Mesin Pengering 2','pengering',8,'tersedia');

-- Akun awal (GANTI PASSWORD setelah login pertama):
--   admin   / admin123
--   marlina / petugas123  (terhubung ke petugas PT01)
INSERT INTO pengguna (id_petugas, username, password, role, status_aktif) VALUES
(NULL,'admin','$2y$12$Y7rDDvJoW/JbkAqQxIeke.axqkyZj88vW72KFtwMolhPm.0FDIqDi','admin',TRUE),
('PT01','marlina','$2y$12$hNbaLdsgMJlGQA0LAPEOsOdqZiuqbiCwJB6Fh2uzx5mnT6OwvTpHC','petugas',TRUE);

INSERT INTO pesanan (id_pesanan,no_nota,id_pelanggan,id_petugas,sumber_pesanan,tanggal_masuk,estimasi_selesai,tanggal_diambil,status_pesanan,total_biaya,biaya_antar_jemput,catatan) VALUES
('P001','AT-20261025-001','C001','PT01','admin','2026-10-25 08:00:00','2026-10-27 08:00:00',NULL,'diproses',30000,0,'Data contoh'),
('P002','AT-20261025-002','C002','PT01','admin','2026-10-25 09:00:00','2026-10-27 09:00:00',NULL,'diproses',40000,0,'Pembayaran DP'),
('P003','AT-20261026-001','C003','PT02','admin','2026-10-26 10:00:00','2026-10-27 10:00:00',NULL,'selesai',31000,0,'Belum diambil dan belum dibayar'),
('P004','AT-20261026-002','C004','PT01','admin','2026-10-26 11:00:00','2026-10-26 17:00:00','2026-10-26 18:00:00','diambil',33000,0,'Pesanan sudah diambil'),
('P005','AT-20261027-001','C005','PT02','admin','2026-10-27 08:30:00','2026-10-27 17:00:00','2026-10-27 18:00:00','diambil',40000,0,'Pembayaran DP dan pelunasan'),
('P006','AT-DEMO-K7M2','C006',NULL,'public',NOW(),DATE_ADD(NOW(),INTERVAL 48 HOUR),NULL,'diterima',0,0,'Pesanan dari halaman public (berat belum dikonfirmasi)'),
('P007','AT-DEMO-HARI1','C001','PT01','admin',NOW(),DATE_ADD(NOW(),INTERVAL 48 HOUR),NULL,'diproses',32000,0,'Pisahkan pakaian putih dan berwarna');

INSERT INTO detail_pesanan VALUES
('D001','P001','L01',5,6000,30000),
('D002','P002','L02',5,8000,40000),
('D003','P003','L05',1,25000,25000),
('D004','P003','L01',1,6000,6000),
('D005','P004','L04',3,11000,33000),
('D006','P005','L06',2,20000,40000),
('D007','P006','L02',0,8000,0),
('D008','P007','L02',4,8000,32000);

INSERT INTO pembayaran VALUES
('BY001','P001','2026-10-25 08:10:00',30000,'tunai','pelunasan'),
('BY002','P002','2026-10-25 09:10:00',20000,'transfer','DP'),
('BY003','P004','2026-10-26 18:00:00',33000,'QRIS','pelunasan'),
('BY004','P005','2026-10-27 08:35:00',10000,'tunai','DP'),
('BY005','P005','2026-10-27 18:00:00',30000,'tunai','pelunasan'),
('BY006','P007',NOW(),15000,'tunai','DP');

INSERT INTO proses_cucian VALUES
('PR001','P001','M001','PT02','cuci',5,'2026-10-25 09:00:00','2026-10-25 09:45:00'),
('PR002','P001','M003','PT03','kering',5,'2026-10-25 10:00:00','2026-10-25 11:00:00'),
('PR003','P002','M002','PT02','cuci',5,'2026-10-25 10:00:00','2026-10-25 10:45:00'),
('PR004','P003','M001','PT02','cuci',1,'2026-10-26 11:00:00','2026-10-26 11:45:00'),
('PR005','P004','M002','PT03','cuci',3,'2026-10-26 12:00:00','2026-10-26 12:45:00'),
('PR006','P005','M001','PT02','cuci',NULL,'2026-10-27 09:00:00','2026-10-27 09:45:00');

INSERT INTO pemakaian_bahan VALUES
('PB001','PR001','B01',0.25),
('PB002','PR001','B02',0.10),
('PB003','PR002','B03',1),
('PB004','PR003','B01',0.25),
('PB005','PR004','B01',0.10),
('PB006','PR005','B01',0.15);
