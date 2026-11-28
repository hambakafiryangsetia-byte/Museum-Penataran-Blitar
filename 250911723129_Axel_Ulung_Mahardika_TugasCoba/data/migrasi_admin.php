-- Pakai file ini HANYA jika database museum_penataran sudah berisi data
-- dan Anda tidak ingin menimpanya dengan database.sql.
-- Cara: phpMyAdmin > pilih database museum_penataran > tab SQL > tempel > Go.

USE museum_penataran;

ALTER TABLE pengguna
  ADD COLUMN peran ENUM('user','admin') NOT NULL DEFAULT 'user' AFTER minat;

-- Akun admin -> email: admin@museum.com | kata sandi: admin123
INSERT INTO pengguna (nama, email, password_hash, kategori, jk, minat, peran, dibuat) VALUES
('Admin Museum', 'admin@museum.com',
 '$2y$10$.spanmGsl1oatqzlnF1n8OpSe1BRfvpdfHGt3WzJygCKVDLBz73Gu',
 'peneliti', 'L', '', 'admin', NOW());
