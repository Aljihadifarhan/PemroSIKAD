-- Absensi per mata pelajaran. Jalankan SEKALI SAJA pada database yang sudah ada
-- (schema.sql baru sudah memuat ini untuk instalasi baru).
-- Baris absensi lama tetap ada dengan mapel_id NULL (tampil sebagai "-").
USE sikad;

ALTER TABLE absensi
    ADD COLUMN mapel_id INT NULL AFTER siswa_id,
    ADD CONSTRAINT fk_absensi_mapel FOREIGN KEY (mapel_id) REFERENCES mapel(id) ON DELETE SET NULL,
    DROP INDEX unique_absen,
    ADD UNIQUE KEY unique_absen (siswa_id, tanggal, mapel_id);
