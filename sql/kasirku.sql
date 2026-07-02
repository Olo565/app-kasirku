-- =========================================================
--  KASIRKU — Aplikasi Kasir Minimarket
--  Skema database + data contoh
--  Import file ini lewat phpMyAdmin (Laragon) atau:
--  mysql -u root -p < kasirku.sql
-- =========================================================

CREATE DATABASE IF NOT EXISTS kasirku_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kasirku_db;

-- ---------------------------------------------------------
-- Tabel: users (kasir & admin)
-- ---------------------------------------------------------
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  nama VARCHAR(100) NOT NULL,
  role ENUM('admin','kasir') NOT NULL DEFAULT 'kasir',
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel: kategori
-- ---------------------------------------------------------
CREATE TABLE kategori (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel: supplier
-- ---------------------------------------------------------
CREATE TABLE supplier (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(150) NOT NULL,
  telepon VARCHAR(30),
  alamat VARCHAR(255)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel: barang
-- ---------------------------------------------------------
CREATE TABLE barang (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(50) NOT NULL UNIQUE,
  nama VARCHAR(150) NOT NULL,
  kategori_id INT,
  supplier_id INT,
  harga_beli DECIMAL(12,2) NOT NULL DEFAULT 0,
  harga_jual DECIMAL(12,2) NOT NULL DEFAULT 0,
  stok INT NOT NULL DEFAULT 0,
  stok_min INT NOT NULL DEFAULT 5,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE SET NULL,
  FOREIGN KEY (supplier_id) REFERENCES supplier(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel: stok_log (mutasi stok manual: masuk / keluar / retur / rusak)
-- ---------------------------------------------------------
CREATE TABLE stok_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  barang_id INT NOT NULL,
  tipe ENUM('masuk','keluar') NOT NULL,
  jumlah INT NOT NULL,
  keterangan VARCHAR(255),
  user_id INT,
  tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (barang_id) REFERENCES barang(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel: pelanggan (opsional)
-- ---------------------------------------------------------
CREATE TABLE pelanggan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  telepon VARCHAR(30)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel: transaksi
-- ---------------------------------------------------------
CREATE TABLE transaksi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode_transaksi VARCHAR(30) NOT NULL UNIQUE,
  user_id INT,
  pelanggan_id INT NULL,
  tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  diskon DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  bayar DECIMAL(12,2) NOT NULL DEFAULT 0,
  kembalian DECIMAL(12,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel: detail_transaksi (snapshot harga saat transaksi terjadi)
-- ---------------------------------------------------------
CREATE TABLE detail_transaksi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  transaksi_id INT NOT NULL,
  barang_id INT NULL,
  nama_barang VARCHAR(150) NOT NULL,
  harga_jual DECIMAL(12,2) NOT NULL,
  harga_beli DECIMAL(12,2) NOT NULL DEFAULT 0,
  qty INT NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (transaksi_id) REFERENCES transaksi(id) ON DELETE CASCADE,
  FOREIGN KEY (barang_id) REFERENCES barang(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =========================================================
-- DATA CONTOH
-- =========================================================

-- User demo — password sudah di-hash dengan bcrypt (password_hash PHP)
-- admin / admin123   |   kasir / kasir123
INSERT INTO users (username, password, nama, role) VALUES
('admin', '$2b$12$8ZHzlZoj2km4wF6soXBGL.9Yp40ltKnE2APbbpG/o.c80b0zBWkG2', 'Siti Admin', 'admin'),
('kasir', '$2b$12$l3DuwM.zwbNEK4VzA0Ivku99I636miK7.76.rR0AXyE0kWYxFUBri', 'Budi Kasir', 'kasir');

INSERT INTO kategori (nama) VALUES
('Minuman'), ('Makanan Ringan'), ('Sembako'), ('Kebersihan');

INSERT INTO supplier (nama, telepon, alamat) VALUES
('CV Sumber Rejeki', '0812-3456-7890', 'Jl. Industri No. 12, Semarang'),
('PT Indofood Distribusi', '021-5551234', 'Jakarta Barat'),
('UD Bersih Jaya', '0813-2211-9090', 'Jl. Kenanga No. 5, Solo');

INSERT INTO barang (kode, nama, kategori_id, supplier_id, harga_beli, harga_jual, stok, stok_min) VALUES
('8991001', 'Teh Botol 350ml', 1, 2, 3500, 5000, 42, 15),
('8991002', 'Kopi Sachet Renteng', 1, 2, 9500, 13000, 8, 10),
('8991003', 'Keripik Singkong 150g', 2, 1, 6000, 9000, 30, 10),
('8991004', 'Biskuit Coklat', 2, 1, 4200, 6500, 6, 12),
('8991005', 'Beras 5kg', 3, 1, 58000, 65000, 20, 5),
('8991006', 'Minyak Goreng 1L', 3, 2, 15500, 18500, 25, 8),
('8991007', 'Sabun Cuci Piring 800ml', 4, 3, 12000, 15500, 4, 10),
('8991008', 'Tisu Gulung 4pcs', 4, 3, 14000, 18000, 18, 8);

-- Contoh transaksi
INSERT INTO transaksi (kode_transaksi, user_id, tanggal, subtotal, diskon, total, bayar, kembalian) VALUES
('TRX-20260628-0001', 2, '2026-06-28 09:12:00', 24000, 0, 24000, 25000, 1000),
('TRX-20260629-0001', 2, '2026-06-29 14:40:00', 102000, 2000, 100000, 100000, 0),
('TRX-20260630-0001', 1, '2026-06-30 11:05:00', 45500, 0, 45500, 50000, 4500);

INSERT INTO detail_transaksi (transaksi_id, barang_id, nama_barang, harga_jual, harga_beli, qty, subtotal) VALUES
(1, 1, 'Teh Botol 350ml', 5000, 3500, 3, 15000),
(1, 3, 'Keripik Singkong 150g', 9000, 6000, 1, 9000),
(2, 5, 'Beras 5kg', 65000, 58000, 1, 65000),
(2, 6, 'Minyak Goreng 1L', 18500, 15500, 2, 37000),
(3, 2, 'Kopi Sachet Renteng', 13000, 9500, 2, 26000),
(3, 4, 'Biskuit Coklat', 6500, 4200, 3, 19500);
