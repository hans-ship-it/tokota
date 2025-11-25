CREATE DATABASE IF NOT EXISTS kasir_db;
USE kasir_db;

-- Tabel produk
CREATE TABLE IF NOT EXISTS produk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_produk VARCHAR(50) UNIQUE NOT NULL,
    nama_produk VARCHAR(255) NOT NULL,
    harga DECIMAL(10,2) NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel transaksi
CREATE TABLE IF NOT EXISTS transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice VARCHAR(100) UNIQUE NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    pembayaran ENUM('Cash', 'Transfer') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel transaksi_detail
CREATE TABLE IF NOT EXISTS transaksi_detail (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaksi_id INT,
    produk_id INT,
    qty INT NOT NULL,
    harga DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (transaksi_id) REFERENCES transaksi(id) ON DELETE CASCADE,
    FOREIGN KEY (produk_id) REFERENCES produk(id) ON DELETE CASCADE
);

-- Insert sample data
INSERT INTO produk (kode_produk, nama_produk, harga, stok) VALUES
('PRD001', 'Indomie Goreng', 3000, 100),
('PRD002', 'Aqua 600ml', 5000, 50),
('PRD003', 'Roti Tawar', 12000, 20),
('PRD004', 'Kopi Sachet', 2000, 80),
('PRD005', 'Teh Botol', 6000, 30);

-- Insert sample transaksi
INSERT INTO transaksi (invoice, total, pembayaran) VALUES
('BRG-1710000000', 30000, 'Cash');

INSERT INTO transaksi_detail (transaksi_id, produk_id, qty, harga) VALUES
(1, 1, 10, 3000);