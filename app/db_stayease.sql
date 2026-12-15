-- =====================================================================
-- StayEase Hotel - Database db_stayease
-- Final Project Pemrograman Web 2026 - Tim Radiant
--
-- Cara impor: phpMyAdmin > Import > pilih file ini, atau
--   mysql -u root < db_stayease.sql
--
-- Tanggal reservasi contoh dibuat relatif terhadap CURDATE() agar data
-- demo (check-in hari ini, check-out hari ini, dst.) selalu relevan
-- kapan pun file ini diimpor.
--
-- Akun contoh:
--   Admin : admin@example.com        / admin123
--   Tamu  : andi.pratama@example.com / tamu1234  (semua tamu contoh sama)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS db_stayease
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_stayease;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS reservasi_kamar;
DROP TABLE IF EXISTS reservasi;
DROP TABLE IF EXISTS kamar;
DROP TABLE IF EXISTS tipe_kamar;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- users : akun admin dan tamu (password disimpan dengan password_hash)
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama        VARCHAR(100) NOT NULL,
  email       VARCHAR(100) NOT NULL UNIQUE,
  no_hp       VARCHAR(20)  NOT NULL,
  password    VARCHAR(255) NOT NULL,
  role        ENUM('admin','tamu') NOT NULL DEFAULT 'tamu',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- tipe_kamar : kategori kamar yang dipilih tamu saat reservasi
-- ---------------------------------------------------------------------
CREATE TABLE tipe_kamar (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama             VARCHAR(50)  NOT NULL UNIQUE,
  deskripsi        TEXT         NOT NULL,
  harga_per_malam  INT UNSIGNED NOT NULL,
  kapasitas        TINYINT UNSIGNED NOT NULL,
  fasilitas        VARCHAR(255) NOT NULL,
  foto             VARCHAR(100) NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- kamar : kamar fisik bernomor. "Terisi" tidak disimpan, dihitung dari
--         reservasi berstatus checkin.
-- ---------------------------------------------------------------------
CREATE TABLE kamar (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nomor          VARCHAR(10) NOT NULL UNIQUE,
  lantai         TINYINT UNSIGNED NOT NULL,
  tipe_kamar_id  INT UNSIGNED NOT NULL,
  status         ENUM('aktif','perbaikan') NOT NULL DEFAULT 'aktif',
  CONSTRAINT fk_kamar_tipe FOREIGN KEY (tipe_kamar_id)
    REFERENCES tipe_kamar(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- reservasi : satu pemesanan oleh tamu (bisa berisi beberapa kamar)
-- ---------------------------------------------------------------------
CREATE TABLE reservasi (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode              VARCHAR(20)  NOT NULL UNIQUE,
  user_id           INT UNSIGNED NOT NULL,
  tanggal_checkin   DATE NOT NULL,
  tanggal_checkout  DATE NOT NULL,
  total_harga       INT UNSIGNED NOT NULL,
  status            ENUM('dipesan','checkin','selesai','dibatalkan') NOT NULL DEFAULT 'dipesan',
  waktu_checkin     DATETIME NULL,
  waktu_checkout    DATETIME NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reservasi_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_tanggal CHECK (tanggal_checkout > tanggal_checkin),
  INDEX idx_reservasi_tanggal (tanggal_checkin, tanggal_checkout),
  INDEX idx_reservasi_status (status)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- reservasi_kamar : satu baris per kamar yang dipesan.
--   kamar_id NULL sampai admin menentukan nomor kamar saat check-in.
--   harga_per_malam = snapshot harga saat reservasi dibuat.
-- ---------------------------------------------------------------------
CREATE TABLE reservasi_kamar (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reservasi_id     INT UNSIGNED NOT NULL,
  tipe_kamar_id    INT UNSIGNED NOT NULL,
  kamar_id         INT UNSIGNED NULL,
  harga_per_malam  INT UNSIGNED NOT NULL,
  CONSTRAINT fk_rk_reservasi FOREIGN KEY (reservasi_id)
    REFERENCES reservasi(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_rk_tipe FOREIGN KEY (tipe_kamar_id)
    REFERENCES tipe_kamar(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_rk_kamar FOREIGN KEY (kamar_id)
    REFERENCES kamar(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================================================
-- DATA CONTOH
-- =====================================================================

INSERT INTO users (id, nama, email, no_hp, password, role, created_at) VALUES
(1, 'Rina Wulandari', 'admin@example.com',          '0812-0000-0001', '$2y$10$/furHN4Lt9t4RHPeAC3ad.3P5ZqBjXyU9GGP/7COZJYLcRqUEdoXC', 'admin', NOW() - INTERVAL 90 DAY),
(2, 'Andi Pratama',   'andi.pratama@example.com',   '0812-3456-7890', '$2y$10$JwWBSrQlFDrH66W7EyuBjespmqCNrP6im6uY69rMxOmzMVEFq5ycO', 'tamu',  NOW() - INTERVAL 60 DAY),
(3, 'Budi Santoso',   'budi.santoso@example.com',   '0813-2222-3344', '$2y$10$JwWBSrQlFDrH66W7EyuBjespmqCNrP6im6uY69rMxOmzMVEFq5ycO', 'tamu',  NOW() - INTERVAL 55 DAY),
(4, 'Dewi Lestari',   'dewi.lestari@example.com',   '0857-1111-2233', '$2y$10$JwWBSrQlFDrH66W7EyuBjespmqCNrP6im6uY69rMxOmzMVEFq5ycO', 'tamu',  NOW() - INTERVAL 50 DAY),
(5, 'Siti Aminah',    'siti.aminah@example.com',    '0821-4444-5566', '$2y$10$JwWBSrQlFDrH66W7EyuBjespmqCNrP6im6uY69rMxOmzMVEFq5ycO', 'tamu',  NOW() - INTERVAL 30 DAY),
(6, 'Rizky Ramadhan', 'rizky.ramadhan@example.com', '0878-7777-8899', '$2y$10$JwWBSrQlFDrH66W7EyuBjespmqCNrP6im6uY69rMxOmzMVEFq5ycO', 'tamu',  NOW() - INTERVAL 20 DAY),
(7, 'Putri Maharani', 'putri.maharani@example.com', '0819-5555-6677', '$2y$10$JwWBSrQlFDrH66W7EyuBjespmqCNrP6im6uY69rMxOmzMVEFq5ycO', 'tamu',  NOW() - INTERVAL 10 DAY);

INSERT INTO tipe_kamar (id, nama, deskripsi, harga_per_malam, kapasitas, fasilitas, foto) VALUES
(1, 'Standard Room', '1 Queen bed, 24 m². Kamar nyaman untuk perjalanan bisnis atau berdua.', 450000, 2, 'Wi-Fi, AC, TV, Sarapan', 'standard.jpg'),
(2, 'Deluxe Room',   '1 King bed, 32 m². Lebih lega dengan meja kerja dan pemandangan kota.', 750000, 2, 'Wi-Fi, AC, TV, Sarapan, Brankas', 'deluxe.jpg'),
(3, 'Family Room',   '2 Queen bed, 40 m². Pas untuk keluarga kecil hingga 4 orang.', 1100000, 4, 'Wi-Fi, AC, TV, Sarapan, Kulkas mini', 'family.jpg'),
(4, 'Suite Room',    '1 King bed + ruang tamu, 56 m². Kamar terluas dengan bathtub.', 1650000, 2, 'Wi-Fi, AC, TV, Sarapan, Bathtub', 'suite.jpg');

INSERT INTO kamar (id, nomor, lantai, tipe_kamar_id, status) VALUES
(1,  '101', 1, 1, 'aktif'), (2,  '102', 1, 1, 'aktif'), (3,  '103', 1, 1, 'aktif'),
(4,  '104', 1, 1, 'aktif'), (5,  '105', 1, 1, 'aktif'), (6,  '106', 1, 1, 'aktif'),
(7,  '107', 1, 1, 'aktif'), (8,  '108', 1, 1, 'perbaikan'), (9,  '109', 1, 1, 'aktif'),
(10, '110', 1, 1, 'aktif'),
(11, '201', 2, 2, 'aktif'), (12, '202', 2, 2, 'aktif'), (13, '203', 2, 2, 'aktif'),
(14, '204', 2, 2, 'aktif'), (15, '205', 2, 2, 'aktif'), (16, '206', 2, 2, 'aktif'),
(17, '207', 2, 2, 'aktif'), (18, '208', 2, 2, 'aktif'),
(19, '301', 3, 3, 'aktif'), (20, '302', 3, 3, 'aktif'), (21, '303', 3, 3, 'aktif'),
(22, '304', 3, 3, 'aktif'),
(23, '401', 4, 4, 'aktif'), (24, '402', 4, 4, 'aktif');

INSERT INTO reservasi (id, kode, user_id, tanggal_checkin, tanggal_checkout, total_harga, status, waktu_checkin, waktu_checkout, created_at) VALUES
(1,  'RSV-0001', 3, CURDATE() - INTERVAL 40 DAY, CURDATE() - INTERVAL 38 DAY, 1500000, 'selesai',    CURDATE() - INTERVAL 40 DAY + INTERVAL 14 HOUR, CURDATE() - INTERVAL 38 DAY + INTERVAL 11 HOUR, NOW() - INTERVAL 45 DAY),
(2,  'RSV-0002', 4, CURDATE() - INTERVAL 35 DAY, CURDATE() - INTERVAL 33 DAY, 2200000, 'selesai',    CURDATE() - INTERVAL 35 DAY + INTERVAL 15 HOUR, CURDATE() - INTERVAL 33 DAY + INTERVAL 10 HOUR, NOW() - INTERVAL 41 DAY),
(3,  'RSV-0003', 2, CURDATE() - INTERVAL 44 DAY, CURDATE() - INTERVAL 42 DAY, 3300000, 'dibatalkan', NULL, NULL, NOW() - INTERVAL 50 DAY),
(4,  'RSV-0004', 5, CURDATE() - INTERVAL 20 DAY, CURDATE() - INTERVAL 19 DAY,  900000, 'selesai',    CURDATE() - INTERVAL 20 DAY + INTERVAL 14 HOUR, CURDATE() - INTERVAL 19 DAY + INTERVAL 11 HOUR, NOW() - INTERVAL 25 DAY),
(5,  'RSV-0005', 6, CURDATE() - INTERVAL 3 DAY,  CURDATE(),                   2250000, 'checkin',    CURDATE() - INTERVAL 3 DAY + INTERVAL 14 HOUR, NULL, NOW() - INTERVAL 8 DAY),
(6,  'RSV-0006', 7, CURDATE() - INTERVAL 2 DAY,  CURDATE(),                   4400000, 'checkin',    CURDATE() - INTERVAL 2 DAY + INTERVAL 16 HOUR, NULL, NOW() - INTERVAL 7 DAY),
(7,  'RSV-0007', 2, CURDATE() - INTERVAL 25 DAY, CURDATE() - INTERVAL 24 DAY,  450000, 'selesai',    CURDATE() - INTERVAL 25 DAY + INTERVAL 14 HOUR, CURDATE() - INTERVAL 24 DAY + INTERVAL 9 HOUR, NOW() - INTERVAL 28 DAY),
(8,  'RSV-0008', 3, CURDATE() + INTERVAL 5 DAY,  CURDATE() + INTERVAL 7 DAY,  3300000, 'dipesan',    NULL, NULL, NOW() - INTERVAL 6 DAY),
(9,  'RSV-0009', 5, CURDATE(),                   CURDATE() + INTERVAL 2 DAY,  1800000, 'checkin',    CURDATE() + INTERVAL 8 HOUR, NULL, NOW() - INTERVAL 5 DAY),
(10, 'RSV-0010', 4, CURDATE(),                   CURDATE() + INTERVAL 3 DAY,  4950000, 'dipesan',    NULL, NULL, NOW() - INTERVAL 4 DAY),
(11, 'RSV-0011', 3, CURDATE(),                   CURDATE() + INTERVAL 1 DAY,   450000, 'dipesan',    NULL, NULL, NOW() - INTERVAL 3 DAY),
(12, 'RSV-0012', 2, CURDATE(),                   CURDATE() + INTERVAL 2 DAY,  5200000, 'dipesan',    NULL, NULL, NOW() - INTERVAL 6 DAY);

INSERT INTO reservasi_kamar (reservasi_id, tipe_kamar_id, kamar_id, harga_per_malam) VALUES
(1,  2, 12,   750000),
(2,  3, 19,  1100000),
(3,  4, NULL, 1650000),
(4,  1, 1,    450000), (4, 1, 2, 450000),
(5,  2, 11,   750000),
(6,  3, 19,  1100000), (6, 3, 20, 1100000),
(7,  1, 4,    450000),
(8,  4, NULL, 1650000),
(9,  1, 2,    450000), (9, 1, 3, 450000),
(10, 4, NULL, 1650000),
(11, 1, NULL,  450000),
(12, 2, NULL,  750000), (12, 2, NULL, 750000), (12, 3, NULL, 1100000);
