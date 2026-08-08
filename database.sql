CREATE DATABASE IF NOT EXISTS restoran_unikom;
USE restoran_unikom;

-- ============================
-- TABEL USER (Pegawai)
-- ============================
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(100) NOT NULL,
    role ENUM('pelayan','koki','kasir','admin') NOT NULL
);

-- ============================
-- TABEL MEJA
-- ============================
CREATE TABLE meja (
    id_meja INT AUTO_INCREMENT PRIMARY KEY,
    nomor_meja VARCHAR(10) NOT NULL,
    kapasitas INT NOT NULL,
    status ENUM('kosong','terisi') DEFAULT 'kosong'
);

-- ============================
-- TABEL KATEGORI MENU
-- ============================
CREATE TABLE kategori_menu (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL
);

-- ============================
-- TABEL MENU
-- ============================
CREATE TABLE menu (
    id_menu INT AUTO_INCREMENT PRIMARY KEY,
    nama_menu VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    harga INT NOT NULL,
    id_kategori INT,
    status ENUM('tersedia','habis') DEFAULT 'tersedia',
    FOREIGN KEY (id_kategori) REFERENCES kategori_menu(id_kategori)
);

-- ============================
-- TABEL PESANAN (Header)
-- ============================
CREATE TABLE pesanan (
    id_pesanan INT AUTO_INCREMENT PRIMARY KEY,
    id_meja INT,
    id_pelayan INT,
    jumlah_pelanggan INT,
    status ENUM('berlangsung','siap_bayar','selesai') DEFAULT 'berlangsung',
    waktu_pesan TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_meja) REFERENCES meja(id_meja),
    FOREIGN KEY (id_pelayan) REFERENCES users(id_user)
);

-- ============================
-- TABEL DETAIL PESANAN (Items)
-- ============================
CREATE TABLE detail_pesanan (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT,
    id_menu INT,
    jumlah INT NOT NULL,
    catatan VARCHAR(255),
    subtotal INT NOT NULL,
    status_item ENUM('menunggu','dimasak','siap','disajikan') DEFAULT 'menunggu',
    FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan),
    FOREIGN KEY (id_menu) REFERENCES menu(id_menu)
);

-- ============================
-- TABEL PEMBAYARAN
-- ============================
CREATE TABLE pembayaran (
    id_pembayaran INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT,
    id_kasir INT,
    total_harga INT NOT NULL,
    metode_bayar VARCHAR(20) DEFAULT 'Tunai',
    waktu_bayar TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan),
    FOREIGN KEY (id_kasir) REFERENCES users(id_user)
);

-- ============================
-- TABEL SUPPLIER
-- ============================
CREATE TABLE supplier (
    id_supplier INT AUTO_INCREMENT PRIMARY KEY,
    nama_supplier VARCHAR(100) NOT NULL,
    kategori VARCHAR(50),
    telepon VARCHAR(20),
    alamat VARCHAR(255),
    nama_kontak VARCHAR(100)
);

-- ============================
-- TABEL STOK (Bahan Baku)
-- ============================
CREATE TABLE stok (
    id_stok INT AUTO_INCREMENT PRIMARY KEY,
    nama_bahan VARCHAR(100) NOT NULL,
    satuan VARCHAR(20) NOT NULL,
    jumlah_tersedia DECIMAL(10,2) NOT NULL DEFAULT 0,
    batas_minimum DECIMAL(10,2) NOT NULL DEFAULT 0,
    foto VARCHAR(255)
);

-- ============================
-- TABEL BARANG MASUK (Header transaksi pembelian ke supplier)
-- ============================
CREATE TABLE barang_masuk (
    id_barang_masuk INT AUTO_INCREMENT PRIMARY KEY,
    id_supplier INT,
    kode_transaksi VARCHAR(50) NOT NULL,
    total INT NOT NULL DEFAULT 0,
    catatan VARCHAR(255),
    waktu_masuk TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_supplier) REFERENCES supplier(id_supplier)
);

-- ============================
-- TABEL DETAIL BARANG MASUK (relasi M:N barang_masuk <-> stok, sesuai relasi MENERIMA di ERD)
-- ============================
CREATE TABLE detail_barang_masuk (
    id_detail_bm INT AUTO_INCREMENT PRIMARY KEY,
    id_barang_masuk INT,
    id_stok INT,
    jumlah DECIMAL(10,2) NOT NULL,
    harga_satuan INT NOT NULL,
    subtotal INT NOT NULL,
    FOREIGN KEY (id_barang_masuk) REFERENCES barang_masuk(id_barang_masuk),
    FOREIGN KEY (id_stok) REFERENCES stok(id_stok)
);

-- ============================
-- TABEL KELUHAN
-- ============================
CREATE TABLE keluhan (
    id_keluhan INT AUTO_INCREMENT PRIMARY KEY,
    kode_keluhan VARCHAR(50) NOT NULL,
    nama_pelanggan VARCHAR(100) NOT NULL,
    isi_keluhan TEXT NOT NULL,
    status ENUM('baru','diproses','selesai') DEFAULT 'baru',
    tindak_lanjut TEXT,
    id_user INT,
    waktu_keluhan TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    waktu_penyelesaian TIMESTAMP NULL,
    FOREIGN KEY (id_user) REFERENCES users(id_user)
);

-- ============================
-- DATA CONTOH: Users
-- ============================
INSERT INTO users (nama, username, password, role) VALUES
('Dedi Pelayan', 'pelayan1', 'pelayan123', 'pelayan'),
('Rina Koki', 'koki1', 'koki123', 'koki'),
('Andi Kasir', 'kasir1', 'kasir123', 'kasir'),
('Admin Gudang', 'admin1', 'admin123', 'admin');

-- ============================
-- DATA CONTOH: Meja
-- ============================
INSERT INTO meja (nomor_meja, kapasitas, status) VALUES
('Meja 1', 2, 'kosong'),
('Meja 2', 4, 'kosong'),
('Meja 3', 4, 'kosong'),
('Meja 4', 6, 'kosong'),
('Meja 5', 2, 'kosong'),
('Meja 6', 8, 'kosong');

-- ============================
-- DATA CONTOH: Kategori
-- ============================
INSERT INTO kategori_menu (nama_kategori) VALUES
('Makanan Utama'),
('Minuman'),
('Appetizer'),
('Dessert');

-- ============================
-- DATA CONTOH: Menu
-- ============================
INSERT INTO menu (nama_menu, deskripsi, harga, id_kategori, status) VALUES
('Nasi Goreng Spesial', 'Nasi goreng dengan ayam, telur, dan sosis', 28000, 1, 'tersedia'),
('Ayam Bakar Madu', 'Ayam bakar dengan saus madu spesial', 35000, 1, 'tersedia'),
('Sate Ayam', 'Sate ayam 10 tusuk dengan bumbu kacang', 30000, 1, 'tersedia'),
('Es Teh Manis', 'Teh manis dingin segar', 8000, 2, 'tersedia'),
('Jus Jeruk', 'Jus jeruk segar tanpa pengawet', 12000, 2, 'tersedia'),
('Kopi Susu', 'Kopi susu gula aren', 15000, 2, 'tersedia'),
('Tahu Crispy', 'Tahu goreng crispy dengan saus sambal', 15000, 3, 'tersedia'),
('Pisang Goreng Keju', 'Pisang goreng dengan topping keju dan coklat', 18000, 4, 'tersedia');

-- ============================
-- DATA CONTOH: Supplier
-- ============================
INSERT INTO supplier (nama_supplier, kategori, telepon, alamat, nama_kontak) VALUES
('CV Sumber Rejeki', 'Sayur & Bumbu', '081234567890', 'Jl. Soekarno Hatta No. 10, Bandung', 'Pak Joko'),
('UD Ayam Segar', 'Daging & Ayam', '081298765432', 'Jl. Terusan Buah Batu No. 5, Bandung', 'Bu Rina'),
('Toko Sembako Makmur', 'Sembako', '081211223344', 'Jl. Dipatiukur No. 22, Bandung', 'Pak Asep');

-- ============================
-- DATA CONTOH: Stok Bahan
-- ============================
INSERT INTO stok (nama_bahan, satuan, jumlah_tersedia, batas_minimum) VALUES
('Beras', 'kg', 25, 10),
('Ayam Fillet', 'kg', 8, 5),
('Telur', 'kg', 12, 5),
('Minyak Goreng', 'liter', 15, 8),
('Bawang Merah', 'kg', 3, 5),
('Bawang Putih', 'kg', 2, 5),
('Gula Pasir', 'kg', 10, 5),
('Kopi Bubuk', 'kg', 4, 2);

-- ============================
-- DATA CONTOH: Keluhan
-- ============================
INSERT INTO keluhan (kode_keluhan, nama_pelanggan, isi_keluhan, status, tindak_lanjut) VALUES
('KLH-0001', 'Budi Santoso', 'Makanan datang terlalu lama, sudah menunggu 40 menit.', 'selesai', 'Sudah diberi diskon 10% dan permintaan maaf dari manajer.'),
('KLH-0002', 'Siti Aminah', 'Pesanan Es Teh Manis rasanya kurang manis.', 'baru', NULL);

-- ============================
-- MIGRASI UNTUK DATABASE LAMA (jika restoran_unikom sudah ada sebelumnya)
-- Jalankan blok ini kalau kamu tidak menjalankan ulang CREATE TABLE di atas.
-- ============================
-- ALTER TABLE users MODIFY role ENUM('pelayan','koki','kasir','admin') NOT NULL;
-- INSERT INTO users (nama, username, password, role) VALUES ('Admin Gudang', 'admin1', 'admin123', 'admin');