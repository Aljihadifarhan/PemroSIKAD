-- SIKAD - Sistem Informasi Akademik
-- Database schema

CREATE DATABASE IF NOT EXISTS sikad CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sikad;

-- ==========================
-- Tabel Users (login)
-- ==========================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    role ENUM('admin', 'guru', 'siswa') NOT NULL DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ==========================
-- Tabel Guru
-- ==========================
CREATE TABLE IF NOT EXISTS guru (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nip VARCHAR(30) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    jenis_kelamin ENUM('L', 'P') NOT NULL,
    alamat TEXT,
    telepon VARCHAR(20),
    email VARCHAR(100),
    user_id INT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Migrasi untuk database yang sudah ada sebelum kolom user_id ditambahkan.
-- Jalankan SEKALI SAJA secara manual (lewati kalau kolom sudah ada).
-- ALTER TABLE guru ADD COLUMN user_id INT NULL UNIQUE AFTER email,
--     ADD FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;

-- ==========================
-- Tabel Kelas
-- ==========================
CREATE TABLE IF NOT EXISTS kelas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kelas VARCHAR(50) NOT NULL,
    tingkat VARCHAR(10),
    wali_kelas_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (wali_kelas_id) REFERENCES guru(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ==========================
-- Tabel Siswa
-- ==========================
CREATE TABLE IF NOT EXISTS siswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nis VARCHAR(30) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    jenis_kelamin ENUM('L', 'P') NOT NULL,
    kelas_id INT NULL,
    tempat_lahir VARCHAR(100),
    tanggal_lahir DATE,
    alamat TEXT,
    telepon VARCHAR(20),
    nama_wali VARCHAR(100),
    status ENUM('Aktif', 'Nonaktif') NOT NULL DEFAULT 'Aktif',
    user_id INT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Migrasi untuk database yang sudah ada sebelum kolom status ditambahkan.
-- Jalankan baris ALTER TABLE ini SEKALI SAJA secara manual (bukan lewat
-- CREATE TABLE IF NOT EXISTS di atas, karena MySQL tidak mendukung
-- "ADD COLUMN IF NOT EXISTS"). Lewati baris ini kalau kolom status sudah ada.
-- ALTER TABLE siswa ADD COLUMN status ENUM('Aktif', 'Nonaktif') NOT NULL DEFAULT 'Aktif' AFTER nama_wali;

-- Migrasi untuk database yang sudah ada sebelum kolom user_id ditambahkan.
-- Jalankan SEKALI SAJA secara manual (lewati kalau kolom sudah ada).
-- ALTER TABLE siswa ADD COLUMN user_id INT NULL UNIQUE AFTER status,
--     ADD FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;

-- ==========================
-- Tabel Mata Pelajaran
-- ==========================
CREATE TABLE IF NOT EXISTS mapel (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_mapel VARCHAR(20) NOT NULL UNIQUE,
    nama_mapel VARCHAR(100) NOT NULL,
    guru_id INT NULL,
    kkm INT DEFAULT 75,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (guru_id) REFERENCES guru(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ==========================
-- Tabel Nilai
-- ==========================
CREATE TABLE IF NOT EXISTS nilai (
    id INT AUTO_INCREMENT PRIMARY KEY,
    siswa_id INT NOT NULL,
    mapel_id INT NOT NULL,
    jenis_nilai ENUM('Tugas', 'UTS', 'UAS') NOT NULL,
    nilai DECIMAL(5,2) NOT NULL,
    semester ENUM('Ganjil', 'Genap') NOT NULL,
    tahun_ajaran VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
    FOREIGN KEY (mapel_id) REFERENCES mapel(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==========================
-- Tabel Absensi
-- ==========================
CREATE TABLE IF NOT EXISTS absensi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    siswa_id INT NOT NULL,
    mapel_id INT NULL,
    tanggal DATE NOT NULL,
    status ENUM('Hadir', 'Izin', 'Sakit', 'Alpa') NOT NULL,
    keterangan VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
    FOREIGN KEY (mapel_id) REFERENCES mapel(id) ON DELETE SET NULL,
    UNIQUE KEY unique_absen (siswa_id, tanggal, mapel_id)
) ENGINE=InnoDB;

-- Absensi dicatat per mata pelajaran (satu siswa bisa punya beberapa absen
-- per hari, sesuai jadwal). mapel_id NULL hanya untuk data lama sebelum
-- fitur ini. Database yang sudah ada: jalankan database/migrate_absensi_mapel.sql.

-- ==========================
-- Tabel Jadwal Pelajaran
-- ==========================
CREATE TABLE IF NOT EXISTS jadwal (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kelas_id INT NOT NULL,
    mapel_id INT NOT NULL,
    hari ENUM('Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu') NOT NULL,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
    FOREIGN KEY (mapel_id) REFERENCES mapel(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==========================
-- Tabel Hak Akses Menu+Aksi per Role
-- Hanya untuk role guru & siswa — admin SELALU akses penuh ke semua
-- menu+aksi (hardcoded di includes/access.php), tidak lewat tabel ini,
-- supaya admin tidak bisa mengunci dirinya sendiri lewat halaman akses/.
-- action: view (buka menu), tambah (create.php), edit (edit.php),
-- hapus (delete.php) — lihat MENU_ACTIONS di includes/access.php.
-- ==========================
CREATE TABLE IF NOT EXISTS role_menu_access (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role ENUM('guru', 'siswa') NOT NULL,
    menu_key VARCHAR(30) NOT NULL,
    action ENUM('view', 'tambah', 'edit', 'hapus') NOT NULL,
    is_allowed TINYINT(1) NOT NULL DEFAULT 0,
    UNIQUE KEY unique_role_menu_action (role, menu_key, action)
) ENGINE=InnoDB;

-- Seed: guru bisa akses semua menu domain + semua aksi; siswa hanya "view"
-- (tambah/edit/hapus = 0). Admin bisa membatasi guru lewat halaman Hak Akses.
-- Catatan: role siswa read-only di kode (includes/access.php::canAccessMenu)
-- apa pun isi tabel ini, dan hanya melihat data miliknya sendiri.
INSERT INTO role_menu_access (role, menu_key, action, is_allowed)
VALUES
    ('guru', 'siswa', 'view', 1), ('guru', 'siswa', 'tambah', 1), ('guru', 'siswa', 'edit', 1), ('guru', 'siswa', 'hapus', 1),
    ('guru', 'guru', 'view', 1), ('guru', 'guru', 'tambah', 1), ('guru', 'guru', 'edit', 1), ('guru', 'guru', 'hapus', 1),
    ('guru', 'kelas', 'view', 1), ('guru', 'kelas', 'tambah', 1), ('guru', 'kelas', 'edit', 1), ('guru', 'kelas', 'hapus', 1),
    ('guru', 'mapel', 'view', 1), ('guru', 'mapel', 'tambah', 1), ('guru', 'mapel', 'edit', 1), ('guru', 'mapel', 'hapus', 1),
    ('guru', 'jadwal', 'view', 1), ('guru', 'jadwal', 'tambah', 1), ('guru', 'jadwal', 'edit', 1), ('guru', 'jadwal', 'hapus', 1),
    ('guru', 'nilai', 'view', 1), ('guru', 'nilai', 'tambah', 1), ('guru', 'nilai', 'edit', 1), ('guru', 'nilai', 'hapus', 1),
    ('guru', 'absensi', 'view', 1), ('guru', 'absensi', 'tambah', 1), ('guru', 'absensi', 'edit', 1), ('guru', 'absensi', 'hapus', 1),
    ('siswa', 'siswa', 'view', 1), ('siswa', 'siswa', 'tambah', 0), ('siswa', 'siswa', 'edit', 0), ('siswa', 'siswa', 'hapus', 0),
    ('siswa', 'guru', 'view', 1), ('siswa', 'guru', 'tambah', 0), ('siswa', 'guru', 'edit', 0), ('siswa', 'guru', 'hapus', 0),
    ('siswa', 'kelas', 'view', 1), ('siswa', 'kelas', 'tambah', 0), ('siswa', 'kelas', 'edit', 0), ('siswa', 'kelas', 'hapus', 0),
    ('siswa', 'mapel', 'view', 1), ('siswa', 'mapel', 'tambah', 0), ('siswa', 'mapel', 'edit', 0), ('siswa', 'mapel', 'hapus', 0),
    ('siswa', 'jadwal', 'view', 1), ('siswa', 'jadwal', 'tambah', 0), ('siswa', 'jadwal', 'edit', 0), ('siswa', 'jadwal', 'hapus', 0),
    ('siswa', 'nilai', 'view', 1), ('siswa', 'nilai', 'tambah', 0), ('siswa', 'nilai', 'edit', 0), ('siswa', 'nilai', 'hapus', 0),
    ('siswa', 'absensi', 'view', 1), ('siswa', 'absensi', 'tambah', 0), ('siswa', 'absensi', 'edit', 0), ('siswa', 'absensi', 'hapus', 0)
ON DUPLICATE KEY UPDATE role = role;

-- ==========================
-- Data awal: user demo satu per role
-- password admin : admin123
-- password guru  : guru123
-- password siswa : siswa123
-- ==========================
INSERT INTO users (username, password, nama_lengkap, role)
VALUES ('admin', '$2y$12$1zCnRTS/cN1mXYWh6X2Sp.bgn6YeWrDVTYP6W1yFfwU3FFUB1XMpm', 'Administrator', 'admin')
ON DUPLICATE KEY UPDATE username = username;

INSERT INTO users (username, password, nama_lengkap, role)
VALUES ('guru1', '$2y$12$bHpzqq31kM9pFSgsUCnRXOKivglxWZqhJrYi6fZHdPn5DDz3ocmzK', 'Guru Demo', 'guru')
ON DUPLICATE KEY UPDATE username = username;

INSERT INTO users (username, password, nama_lengkap, role)
VALUES ('siswa1', '$2y$12$BriZAbmqp.EdNAs6RdRRGOv7Cs36w4bcUAROstUMyIxcFHkHA3Z3O', 'Siswa Demo', 'siswa')
ON DUPLICATE KEY UPDATE username = username;

-- Data contoh kelas
INSERT INTO kelas (nama_kelas, tingkat) VALUES
('X IPA 1', 'X'), ('XI IPA 1', 'XI'), ('XII IPA 1', 'XII')
ON DUPLICATE KEY UPDATE nama_kelas = nama_kelas;

-- ==========================
-- Data contoh guru & siswa, terhubung ke akun login demo di atas lewat
-- user_id — mencontohkan hasil akhir dari alur guru/create.php dan
-- siswa/create.php (akun login dibuat otomatis saat data guru/siswa
-- didaftarkan, lihat includes/functions.php::buatAkunLogin()). NIP/NIS
-- sengaja dibuat sama dengan username akun login ('guru1'/'siswa1') supaya
-- contoh ini konsisten dengan konvensi username = NIP/NIS yang dipakai
-- aplikasi untuk akun yang dibuat lewat form, bukan lewat SQL seed manual.
-- ==========================
INSERT INTO guru (nip, nama, jenis_kelamin, alamat, telepon, email, user_id)
SELECT 'guru1', 'Guru Demo', 'L', 'Jl. Pendidikan No. 1', '081234567890', 'guru.demo@sekolah.sch.id', id
FROM users WHERE username = 'guru1'
ON DUPLICATE KEY UPDATE nip = nip;

INSERT INTO siswa (nis, nama, jenis_kelamin, kelas_id, tempat_lahir, tanggal_lahir, alamat, telepon, nama_wali, status, user_id)
SELECT 'siswa1', 'Siswa Demo', 'L', (SELECT id FROM kelas WHERE nama_kelas = 'X IPA 1' LIMIT 1),
       'Jakarta', '2009-05-10', 'Jl. Pelajar No. 2', '081298765432', 'Bapak Demo', 'Aktif', id
FROM users WHERE username = 'siswa1'
ON DUPLICATE KEY UPDATE nis = nis;
