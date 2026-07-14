-- ============================================
-- Perpus-App Database Schema
-- Library Management System
-- ============================================

CREATE DATABASE IF NOT EXISTS perpus_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE perpus_db;

-- ============================================
-- USERS TABLE
-- ============================================
DROP TABLE IF EXISTS fines;
DROP TABLE IF EXISTS transactions;
DROP TABLE IF EXISTS books;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id VARCHAR(20) UNIQUE,
    nama_lengkap VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    no_telepon VARCHAR(20),
    alamat TEXT,
    role ENUM('Admin', 'Member') NOT NULL DEFAULT 'Member',
    foto_profil VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- BOOKS TABLE
-- ============================================
CREATE TABLE books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_buku VARCHAR(20) UNIQUE NOT NULL,
    judul VARCHAR(255) NOT NULL,
    pengarang VARCHAR(150) NOT NULL,
    penerbit VARCHAR(150) NOT NULL,
    cover_image VARCHAR(255) DEFAULT NULL,
    stok INT NOT NULL DEFAULT 0,
    tahun_terbit YEAR,
    kategori VARCHAR(50) DEFAULT 'Umum',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- TRANSACTIONS TABLE
-- ============================================
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    tanggal_pinjam DATE DEFAULT NULL,
    tanggal_tempo DATE DEFAULT NULL,
    tanggal_kembali DATE DEFAULT NULL,
    status ENUM('Pending', 'Dipinjam', 'Kembali', 'Ditolak') NOT NULL DEFAULT 'Pending',
    denda DECIMAL(12, 2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- FINES TABLE
-- ============================================
CREATE TABLE fines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    jumlah DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    status_bayar ENUM('Belum', 'Lunas') NOT NULL DEFAULT 'Belum',
    tanggal_bayar DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- SEED DATA
-- ============================================

-- Admin user (password: admin123)
INSERT INTO users (member_id, nama_lengkap, email, password, no_telepon, alamat, role) VALUES
('ADM-2023-001', 'Administrator', 'admin@perpus.com', '$2y$10$d1DRE0TcpaoBUE4oOhSDMeXhcTFa9DF7uBGpdBQFL9TPG9HiRR9AO', '0812-0000-0001', 'Jl. Perpustakaan No. 1', 'Admin');

-- Member users (password: member123 for all)
INSERT INTO users (member_id, nama_lengkap, email, password, no_telepon, alamat, role) VALUES
('MBR-2023-001', 'Budi Santoso', 'budi.s@example.com', '$2y$10$YIQZxHgdTmc9wLtqRyb6weyplkBDiUiyTKeLQTvTbswjlJ7pdaSyO', '0812-3456-7890', 'Jl. Merdeka No. 10, Jakarta', 'Member'),
('MBR-2023-042', 'Siti Rahmawati', 'siti.r@example.com', '$2y$10$YIQZxHgdTmc9wLtqRyb6weyplkBDiUiyTKeLQTvTbswjlJ7pdaSyO', '0856-7890-1234', 'Jl. Sudirman No. 25, Bandung', 'Member'),
('MBR-2023-087', 'Andi Wijaya', 'andi.w@example.com', '$2y$10$YIQZxHgdTmc9wLtqRyb6weyplkBDiUiyTKeLQTvTbswjlJ7pdaSyO', '0811-2233-4455', 'Jl. Pahlawan No. 5, Surabaya', 'Member'),
('MBR-2023-112', 'Diana Putri', 'diana.p@example.com', '$2y$10$YIQZxHgdTmc9wLtqRyb6weyplkBDiUiyTKeLQTvTbswjlJ7pdaSyO', '0877-6655-4433', 'Jl. Gatot Subroto No. 8, Semarang', 'Member'),
('MBR-2023-156', 'Reza Pratama', 'reza.p@example.com', '$2y$10$YIQZxHgdTmc9wLtqRyb6weyplkBDiUiyTKeLQTvTbswjlJ7pdaSyO', '0822-9988-7766', 'Jl. Diponegoro No. 12, Yogyakarta', 'Member');

-- Books
INSERT INTO books (kode_buku, judul, pengarang, penerbit, stok, tahun_terbit, kategori) VALUES
('BK-2023-001', 'Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 12, 2005, 'Fiksi'),
('BK-2023-045', 'Bumi Manusia', 'Pramoedya Ananta Toer', 'Hasta Mitra', 5, 1980, 'Fiksi'),
('BK-2023-112', 'Sapiens: Riwayat Singkat Umat Manusia', 'Yuval Noah Harari', 'KPG', 0, 2011, 'Non-Fiksi'),
('BK-2023-221', 'Filosofi Teras', 'Henry Manampiring', 'Penerbit Buku Kompas', 24, 2018, 'Non-Fiksi'),
('BK-2023-305', 'Clean Code', 'Robert C. Martin', 'Prentice Hall', 8, 2008, 'Teknologi'),
('BK-2023-410', 'The Pragmatic Programmer', 'David Thomas & Andrew Hunt', 'Addison-Wesley', 3, 2019, 'Teknologi'),
('BK-2023-502', 'Design Patterns', 'Gang of Four', 'Addison-Wesley', 6, 1994, 'Teknologi'),
('BK-2023-618', 'Introduction to Algorithms', 'Thomas H. Cormen', 'MIT Press', 10, 2009, 'Teknologi');

-- Sample transactions
INSERT INTO transactions (user_id, book_id, tanggal_pinjam, tanggal_tempo, tanggal_kembali, status, denda) VALUES
(2, 1, '2023-10-10', '2023-10-17', NULL, 'Dipinjam', 0),
(3, 6, '2023-10-10', '2023-10-17', '2023-10-15', 'Kembali', 0),
(4, 5, '2023-10-08', '2023-10-15', '2023-10-18', 'Kembali', 15000),
(5, 8, '2023-10-05', '2023-10-12', '2023-10-10', 'Kembali', 0),
(2, 2, NULL, NULL, NULL, 'Pending', 0);

-- Sample fine for late return
INSERT INTO fines (transaction_id, jumlah, status_bayar) VALUES
(3, 15000, 'Belum');
