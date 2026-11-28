CREATE DATABASE IF NOT EXISTS museum_penataran
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE museum_penataran;

DROP TABLE IF EXISTS pengguna;
CREATE TABLE pengguna (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama          VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  kategori      ENUM('mahasiswa','peneliti','umum') NOT NULL,
  jk            ENUM('L','P') NOT NULL,
  minat         VARCHAR(100) NOT NULL DEFAULT '',
  peran         ENUM('user','admin') NOT NULL DEFAULT 'user',
  dibuat        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pengguna_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS koleksi;
CREATE TABLE koleksi (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama      VARCHAR(150) NOT NULL,
  kategori  VARCHAR(80)  NOT NULL,
  era       VARCHAR(100) NOT NULL,   -- tampil di kartu
  era_modal VARCHAR(150) NOT NULL,   -- tampil di popup detail
  gambar    VARCHAR(500) NOT NULL,   -- URL gambar
  ringkas   TEXT NOT NULL,
  detail    TEXT NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Akun pengunjung (user biasa)
INSERT INTO pengguna (nama, email, password_hash, kategori, jk, minat, peran, dibuat) VALUES
('axeljawa', 'axel.ulung.2509117@students.um.ac.id',
 '$2y$10$1dxQm717rtGPehF1d96ppu.CgJJyeOjqZO0DGTNiqwfc9YsH8GCmu',
 'mahasiswa', 'L', 'naskah,foto', 'user', '2026-11-15 15:26:31');

-- Akun admin bawaan -> email: admin@museum.com | kata sandi: admin123
-- (segera ganti kata sandinya lewat menu Anggota > Ubah setelah login pertama)
INSERT INTO pengguna (nama, email, password_hash, kategori, jk, minat, peran, dibuat) VALUES
('Admin Museum', 'admin@museum.com',
 '$2y$10$.spanmGsl1oatqzlnF1n8OpSe1BRfvpdfHGt3WzJygCKVDLBz73Gu',
 'peneliti', 'L', '', 'admin', NOW());

INSERT INTO koleksi (nama, kategori, era, era_modal, gambar, ringkas, detail) VALUES
('Arca Ganesha', 'Arca & Patung', 'Abad ke-12 Masehi', 'Abad ke-12 Masehi (Kerajaan Kadiri)',
 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=600&q=80',
 'Arca batu andesit melambangkan dewa ilmu pengetahuan dan penghalang rintangan.',
 'Ditemukan di Kompleks Candi Penataran. Arca batu andesit melambangkan dewa ilmu pengetahuan dan penghalang rintangan.'),
('Prasasti Palah', 'Prasasti & Relief', '1197 Masehi (Kadiri)', 'Tahun 1119 Saka (1197 Masehi)',
 'https://images.unsplash.com/photo-1544717305-2782549b5136?auto=format&fit=crop&w=600&q=80',
 'Prasasti batu peninggalan Raja Kertajaya menandai peresmian tempat suci Palah.',
 'Prasasti batu peninggalan Raja Kertajaya dari Kerajaan Kadiri yang menandai peresmian Candi Penataran sebagai tempat suci keagamaan.'),
('Arca Dwarapala', 'Arca & Patung', 'Abad ke-14 Masehi', 'Abad ke-14 Masehi (Majapahit)',
 'https://images.unsplash.com/photo-1565008447742-97f6f38c985c?auto=format&fit=crop&w=600&q=80',
 'Patung raksasa penjaga pintu gerbang kompleks candi dengan gada di tangan kanan.',
 'Patung penjaga gerbang berukuran besar dan pahatan relief cerita epos Ramayana pada dinding candi utama Penataran.'),
('Keramik Dinasti Song', 'Keramik & Gerabah', 'Abad ke-13 Masehi', 'Abad ke-12 - 14 Masehi',
 'https://images.unsplash.com/photo-1578749556568-bc2c40e68b61?auto=format&fit=crop&w=600&q=80',
 'Keramik porselen Tiongkok bukti hubungan perdagangan luar negeri pada zaman kerajaan.',
 'Temuan mangkuk dan vas keramik Tiongkok antik bukti jalur perdagangan internasional Majapahit dengan kawasan Asia Timur.'),
('Relief Cerita Panji', 'Prasasti & Relief', 'Era Majapahit', 'Abad ke-14 Masehi (Majapahit)',
 'https://images.unsplash.com/photo-1599707367072-cd6ada2bc375?auto=format&fit=crop&w=600&q=80',
 'Ukiran batu bertema romansa dan petualangan Raden Panji gaya relief wayang.',
 'Relief khas gaya Jawa Timuran yang menggambarkan kisah sastra lokal Raden Panji dan Dewi Sekartaji pada dinding Candi Penataran.'),
('Gerabah Kuno Penataran', 'Keramik & Gerabah', 'Era Majapahit', 'Abad ke-14 Masehi',
 'https://images.unsplash.com/photo-1565193566173-7a0ee3dbe261?auto=format&fit=crop&w=600&q=80',
 'Wadah air dan perlengkapan domestik berbahan tanah liat bakar hasil ekskavasi.',
 'Peralatan rumah tangga dari tanah liat yang digunakan masyarakat pemukiman kuno di sekitar kompleks Candi Penataran.');
