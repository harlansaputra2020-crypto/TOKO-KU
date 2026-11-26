USE db_tokoku;

-- Tambahan tabel untuk proyek BAB 6.
-- Tidak menghapus tabel atau data BAB 1-5.

CREATE TABLE IF NOT EXISTS tbl_kategori (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL,
    deskripsi TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_produk (
    id_produk INT AUTO_INCREMENT PRIMARY KEY,
    id_kategori INT NULL,
    nama_produk VARCHAR(150) NOT NULL,
    harga DECIMAL(12,2) NOT NULL DEFAULT 0,
    stok INT NOT NULL DEFAULT 0,
    deskripsi TEXT NULL,
    dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_produk_kategori
      FOREIGN KEY (id_kategori) REFERENCES tbl_kategori(id_kategori)
      ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbl_log (
    id_log INT AUTO_INCREMENT PRIMARY KEY,
    aktivitas VARCHAR(255) NOT NULL,
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Index untuk membantu pencarian dan JOIN.
CREATE INDEX idx_transaksi_tanggal ON tbl_transaksi(tanggal);
CREATE INDEX idx_transaksi_pelanggan ON tbl_transaksi(id_pelanggan);
CREATE INDEX idx_detail_transaksi ON tbl_detail_transaksi(id_transaksi);
CREATE INDEX idx_produk_nama ON tbl_produk(nama_produk);

-- Contoh kategori awal (hanya jika tabel masih kosong).
INSERT INTO tbl_kategori (nama_kategori, deskripsi)
SELECT 'Elektronik', 'Perangkat elektronik dan aksesoris'
WHERE NOT EXISTS (SELECT 1 FROM tbl_kategori WHERE nama_kategori = 'Elektronik');

INSERT INTO tbl_kategori (nama_kategori, deskripsi)
SELECT 'Aksesoris', 'Aksesoris komputer dan perangkat'
WHERE NOT EXISTS (SELECT 1 FROM tbl_kategori WHERE nama_kategori = 'Aksesoris');

INSERT INTO tbl_kategori (nama_kategori, deskripsi)
SELECT 'Perlengkapan', 'Perlengkapan kebutuhan toko'
WHERE NOT EXISTS (SELECT 1 FROM tbl_kategori WHERE nama_kategori = 'Perlengkapan');

-- Contoh produk awal (hanya jika belum ada).
INSERT INTO tbl_produk (id_kategori, nama_produk, harga, stok, deskripsi)
SELECT (SELECT id_kategori FROM tbl_kategori WHERE nama_kategori='Elektronik' LIMIT 1),
       'Mouse Wireless', 85000, 25, 'Mouse wireless ergonomis'
WHERE NOT EXISTS (SELECT 1 FROM tbl_produk WHERE nama_produk='Mouse Wireless');

INSERT INTO tbl_produk (id_kategori, nama_produk, harga, stok, deskripsi)
SELECT (SELECT id_kategori FROM tbl_kategori WHERE nama_kategori='Aksesoris' LIMIT 1),
       'Keyboard Mechanical', 250000, 15, 'Keyboard mechanical'
WHERE NOT EXISTS (SELECT 1 FROM tbl_produk WHERE nama_produk='Keyboard Mechanical');

INSERT INTO tbl_produk (id_kategori, nama_produk, harga, stok, deskripsi)
SELECT (SELECT id_kategori FROM tbl_kategori WHERE nama_kategori='Elektronik' LIMIT 1),
       'Headset', 175000, 12, 'Headset untuk komputer'
WHERE NOT EXISTS (SELECT 1 FROM tbl_produk WHERE nama_produk='Headset');

ALTER TABLE tbl_produk ADD COLUMN gambar VARCHAR(255) NULL AFTER deskripsi;