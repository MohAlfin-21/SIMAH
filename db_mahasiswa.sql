-- ============================================================
-- FILE    : db_mahasiswa.sql
-- PROJECT : Sistem Pendataan Mahasiswa (PKL) 2026
-- AUTHOR  : Admin PKL
-- DESC    : Script DDL + DML untuk setup database lengkap
-- ENGINE  : InnoDB (mendukung Foreign Key & ACID transaction)
-- CHARSET : utf8mb4 (mendukung karakter Unicode penuh, termasuk emoji)
-- ============================================================

-- Hapus dan buat ulang database (idempotent — aman dijalankan berulang)
DROP DATABASE IF EXISTS db_mahasiswa;
CREATE DATABASE db_mahasiswa
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_mahasiswa;

-- ============================================================
-- TABEL 1: tbl_admin
-- Menyimpan akun administrator yang berhak login ke sistem.
-- password di-hash dengan bcrypt melalui password_hash() PHP,
-- BUKAN disimpan plaintext — ini praktik keamanan standar industri.
-- ============================================================
CREATE TABLE tbl_admin (
  id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  username    VARCHAR(50)     NOT NULL,
  password    VARCHAR(255)    NOT NULL COMMENT 'Bcrypt hash via password_hash()',
  created_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Tabel akun admin sistem';

-- ============================================================
-- TABEL 2: tbl_jurusan
-- Master data jurusan — dipakai sebagai lookup/FK oleh tbl_mahasiswa.
-- Dipisah dari tbl_mahasiswa agar normalisasi 3NF terpenuhi
-- dan jurusan bisa diubah/ditambah tanpa mengubah data mahasiswa.
-- ============================================================
CREATE TABLE tbl_jurusan (
  id            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  kode_jurusan  VARCHAR(10)     NOT NULL,
  nama_jurusan  VARCHAR(100)    NOT NULL,
  created_at    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_jurusan_kode  (kode_jurusan),
  UNIQUE KEY uq_jurusan_nama  (nama_jurusan)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Tabel master jurusan';

-- ============================================================
-- TABEL 3: tbl_mahasiswa
-- Tabel utama data mahasiswa.
-- - NIM bersifat UNIQUE karena merupakan identifier unik per mahasiswa.
-- - id_jurusan FK ke tbl_jurusan: ON DELETE RESTRICT mencegah
--   penghapusan jurusan yang masih dirujuk mahasiswa.
-- - ON UPDATE CASCADE: jika id jurusan berubah, FK ikut terupdate.
-- - updated_at: diisi otomatis MariaDB setiap kali row di-UPDATE.
-- ============================================================
CREATE TABLE tbl_mahasiswa (
  id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  nama        VARCHAR(100)    NOT NULL,
  nim         VARCHAR(20)     NOT NULL,
  id_jurusan  INT UNSIGNED    NOT NULL,
  semester    TINYINT UNSIGNED NOT NULL,
  email       VARCHAR(100)    NOT NULL,
  no_hp       VARCHAR(20)              DEFAULT NULL,
  created_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_mahasiswa_nim   (nim),
  UNIQUE KEY uq_mahasiswa_email (email),
  INDEX       idx_mahasiswa_nama (nama),
  CONSTRAINT  fk_mahasiswa_jurusan
    FOREIGN KEY (id_jurusan) REFERENCES tbl_jurusan(id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
  CONSTRAINT  chk_semester CHECK (semester BETWEEN 1 AND 8)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Tabel data mahasiswa (relasi ke tbl_jurusan)';

-- ============================================================
-- SEED DATA: tbl_admin
-- Password plaintext: "admin"
-- Hash dibuat dengan: password_hash('admin', PASSWORD_BCRYPT)
-- ============================================================
INSERT INTO tbl_admin (username, password) VALUES
('admin', '$2y$10$IzdeDwxFAs5AJ8OXkA0EXOGKZmw8LW0anVISPpX8qI/ubfv20xpS.');

-- ============================================================
-- SEED DATA: tbl_jurusan (5 jurusan)
-- ============================================================
INSERT INTO tbl_jurusan (kode_jurusan, nama_jurusan) VALUES
('TI',   'Teknik Informatika'),
('SI',   'Sistem Informasi'),
('TK',   'Teknik Komputer'),
('MI',   'Manajemen Informatika'),
('RPL',  'Rekayasa Perangkat Lunak');

-- ============================================================
-- SEED DATA: tbl_mahasiswa (10 mahasiswa dummy)
-- ============================================================
INSERT INTO tbl_mahasiswa (nama, nim, id_jurusan, semester, email, no_hp) VALUES
('Andi Firmansyah',    '2021010001', 1, 7, 'andi.firmansyah@email.com',   '081234567890'),
('Budi Santoso',       '2021010002', 2, 7, 'budi.santoso@email.com',      '081234567891'),
('Citra Dewi',         '2022020001', 1, 5, 'citra.dewi@email.com',        '081234567892'),
('Dimas Prasetyo',     '2022020002', 3, 5, 'dimas.prasetyo@email.com',    '081234567893'),
('Eka Putri',          '2022020003', 4, 5, 'eka.putri@email.com',         '081234567894'),
('Fajar Nugraha',      '2023030001', 5, 3, 'fajar.nugraha@email.com',     '081234567895'),
('Gita Maharani',      '2023030002', 1, 3, 'gita.maharani@email.com',     '081234567896'),
('Hendra Wijaya',      '2023030003', 2, 3, 'hendra.wijaya@email.com',     '081234567897'),
('Indah Lestari',      '2024040001', 3, 1, 'indah.lestari@email.com',     '081234567898'),
('Joko Susilo',        '2024040002', 4, 1, 'joko.susilo@email.com',       '081234567899');

-- Verifikasi insert berhasil
SELECT 'Database db_mahasiswa berhasil dibuat!' AS status;
SELECT COUNT(*) AS total_admin     FROM tbl_admin;
SELECT COUNT(*) AS total_jurusan   FROM tbl_jurusan;
SELECT COUNT(*) AS total_mahasiswa FROM tbl_mahasiswa;
