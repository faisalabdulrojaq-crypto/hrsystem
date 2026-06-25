-- ============================================================
--  SISTEM HR - DATABASE SETUP
--  MySQL 8.0 | Gunakan PHP password_hash() untuk password
--  Jalankan file ini di MySQL Workbench atau phpMyAdmin
-- ============================================================

CREATE DATABASE IF NOT EXISTS db_hr
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_hr;

-- ============================================================
-- 1. DEPARTEMEN
-- ============================================================
CREATE TABLE IF NOT EXISTS departemen (
  id_departemen INT AUTO_INCREMENT PRIMARY KEY,
  nama_departemen VARCHAR(100) NOT NULL,
  nama_manajer    VARCHAR(100)
) ENGINE=InnoDB;

-- ============================================================
-- 2. JOB TITLES
-- ============================================================
CREATE TABLE IF NOT EXISTS job_titles (
  id_jabatan   INT AUTO_INCREMENT PRIMARY KEY,
  nama_jabatan VARCHAR(100) NOT NULL,
  golongan     VARCHAR(10)
) ENGINE=InnoDB;

-- ============================================================
-- 3. KARYAWAN (EMPLOYEES)
-- ============================================================
CREATE TABLE IF NOT EXISTS employees (
  NIK              INT AUTO_INCREMENT PRIMARY KEY,
  nama_lengkap     VARCHAR(150) NOT NULL,
  jenis_kelamin    ENUM('L','P') NOT NULL,
  tanggal_lahir    DATE,
  alamat           TEXT,
  email            VARCHAR(100) UNIQUE,
  no_hp            VARCHAR(20),
  tgl_gabung       DATE,
  status_karyawan  ENUM('Tetap','Kontrak','Magang') DEFAULT 'Kontrak',
  id_jabatan       INT,
  id_departemen    INT,
  FOREIGN KEY (id_jabatan)    REFERENCES job_titles(id_jabatan),
  FOREIGN KEY (id_departemen) REFERENCES departemen(id_departemen)
) ENGINE=InnoDB;

-- ============================================================
-- 4. DOKUMEN KARYAWAN
-- ============================================================
CREATE TABLE IF NOT EXISTS employee_documents (
  id_dokumen   INT AUTO_INCREMENT PRIMARY KEY,
  NIK          INT NOT NULL UNIQUE,
  no_ktp       VARCHAR(20),
  kartu_keluarga VARCHAR(20),
  ijazah       VARCHAR(255),   -- path/nama file
  kontrak      VARCHAR(255),   -- path/nama file
  NPWP         VARCHAR(20),
  no_rek       VARCHAR(30),
  FOREIGN KEY (NIK) REFERENCES employees(NIK) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 5. JADWAL SHIFT
-- ============================================================
CREATE TABLE IF NOT EXISTS jadwal_shift (
  id_shift   INT AUTO_INCREMENT PRIMARY KEY,
  nama_shift VARCHAR(50) NOT NULL,  -- Pagi / Siang / Malam
  jam_masuk  TIME NOT NULL,
  jam_keluar TIME NOT NULL
) ENGINE=InnoDB;

-- ============================================================
-- 6. ABSENSI
-- ============================================================
CREATE TABLE IF NOT EXISTS absensi (
  id_absensi      INT AUTO_INCREMENT PRIMARY KEY,
  NIK             INT NOT NULL,
  id_shift        INT,
  tanggal         DATE NOT NULL,
  jam_masuk       TIME,
  jam_keluar      TIME,
  lokasi_GPS      VARCHAR(100),
  status_kehadiran ENUM('Hadir','Izin','Cuti','Sakit','Alfa') DEFAULT 'Hadir',
  FOREIGN KEY (NIK)      REFERENCES employees(NIK) ON DELETE CASCADE,
  FOREIGN KEY (id_shift) REFERENCES jadwal_shift(id_shift),
  UNIQUE KEY unik_absensi_harian (NIK, tanggal)
) ENGINE=InnoDB;

-- ============================================================
-- 7. SALDO CUTI
-- ============================================================
CREATE TABLE IF NOT EXISTS saldo_cuti (
  id_saldo   INT AUTO_INCREMENT PRIMARY KEY,
  NIK        INT NOT NULL UNIQUE,
  jml_cuti   INT DEFAULT 12,
  jml_izin   INT DEFAULT 6,
  tahun      YEAR NOT NULL DEFAULT (YEAR(NOW())),
  FOREIGN KEY (NIK) REFERENCES employees(NIK) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 8. CUTI / IZIN
-- ============================================================
CREATE TABLE IF NOT EXISTS cuti_izin (
  id_cuti         INT AUTO_INCREMENT PRIMARY KEY,
  NIK             INT NOT NULL,
  jenis_cuti_izin ENUM('Cuti Tahunan','Cuti Sakit','Izin','Cuti Melahirkan','Cuti Darurat'),
  tanggal_mulai   DATE NOT NULL,
  tanggal_selesai DATE NOT NULL,
  alasan          TEXT,
  status_approval ENUM('Menunggu','Disetujui','Ditolak') DEFAULT 'Menunggu',
  tgl_pengajuan   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (NIK) REFERENCES employees(NIK) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 9. GAJI POKOK
-- ============================================================
CREATE TABLE IF NOT EXISTS gaji_pokok (
  id_gaji            INT AUTO_INCREMENT PRIMARY KEY,
  NIK                INT NOT NULL UNIQUE,
  gaji_pokok         DECIMAL(15,2) NOT NULL DEFAULT 0,
  tunjangan_tetap    DECIMAL(15,2) DEFAULT 0,
  tunjangan_jabatan  DECIMAL(15,2) DEFAULT 0,
  FOREIGN KEY (NIK) REFERENCES employees(NIK) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 10. POTONGAN (DEDUCTIONS)
-- ============================================================
CREATE TABLE IF NOT EXISTS deductions (
  id_deduction          INT AUTO_INCREMENT PRIMARY KEY,
  NIK                   INT NOT NULL UNIQUE,
  cicilan_pinjaman      DECIMAL(15,2) DEFAULT 0,
  bpjs_kesehatan        DECIMAL(15,2) DEFAULT 0,
  bpjs_ketenagakerjaan  DECIMAL(15,2) DEFAULT 0,
  FOREIGN KEY (NIK) REFERENCES employees(NIK) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 11. SLIP GAJI (PAYSLIPS)
-- ============================================================
CREATE TABLE IF NOT EXISTS payslips (
  id_payslip  INT AUTO_INCREMENT PRIMARY KEY,
  NIK         INT NOT NULL,
  bulan       TINYINT NOT NULL,   -- 1-12
  tahun       YEAR NOT NULL,
  gaji_pokok  DECIMAL(15,2),
  tunjangan   DECIMAL(15,2),
  total_potongan DECIMAL(15,2),
  gaji_bersih DECIMAL(15,2) GENERATED ALWAYS AS
              (gaji_pokok + tunjangan - total_potongan) STORED,
  tgl_dibuat  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (NIK) REFERENCES employees(NIK) ON DELETE CASCADE,
  UNIQUE KEY unik_payslip (NIK, bulan, tahun)
) ENGINE=InnoDB;

-- ============================================================
-- 12. USER AKUN
--     Password disimpan dengan PHP password_hash()
--     Contoh: password_hash('rahasia123', PASSWORD_BCRYPT)
-- ============================================================
CREATE TABLE IF NOT EXISTS user (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  NIK       INT UNIQUE,                   -- terhubung ke karyawan (NULL jika super_admin)
  username  VARCHAR(80) NOT NULL UNIQUE,
  password  VARCHAR(255) NOT NULL,        -- BCRYPT hash, bukan MD5!
  role      ENUM('super_admin','HR_manager','finance','karyawan') DEFAULT 'karyawan',
  aktif     TINYINT(1) DEFAULT 1,
  tgl_buat  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (NIK) REFERENCES employees(NIK) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- 13. HAK AKSES (mapping izin per role)
-- ============================================================
CREATE TABLE IF NOT EXISTS hak_akses (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  role        ENUM('super_admin','HR_manager','finance','karyawan') UNIQUE,
  bisa_lihat_karyawan   TINYINT(1) DEFAULT 0,
  bisa_edit_karyawan    TINYINT(1) DEFAULT 0,
  bisa_tambah_karyawan  TINYINT(1) DEFAULT 0,
  bisa_hapus_karyawan   TINYINT(1) DEFAULT 0,
  bisa_lihat_gaji       TINYINT(1) DEFAULT 0,
  bisa_edit_gaji        TINYINT(1) DEFAULT 0,
  bisa_approve_cuti     TINYINT(1) DEFAULT 0,
  bisa_ajukan_cuti      TINYINT(1) DEFAULT 0,
  bisa_absen_harian     TINYINT(1) DEFAULT 0,
  bisa_lihat_laporan    TINYINT(1) DEFAULT 0
) ENGINE=InnoDB;

-- ============================================================
-- DATA AWAL (SEED DATA)
-- ============================================================

-- Hak Akses per Role
INSERT INTO hak_akses (role, bisa_lihat_karyawan, bisa_edit_karyawan, bisa_tambah_karyawan, bisa_hapus_karyawan, bisa_lihat_gaji, bisa_edit_gaji, bisa_approve_cuti, bisa_ajukan_cuti, bisa_absen_harian, bisa_lihat_laporan)
VALUES
  ('super_admin',  1, 1, 1, 1, 1, 1, 1, 0, 0, 1),
  ('HR_manager',   1, 1, 1, 1, 1, 1, 1, 1, 1, 1),
  ('finance',      1, 0, 0, 0, 1, 1, 0, 1, 1, 1),
  ('karyawan',     0, 0, 0, 0, 0, 0, 0, 1, 1, 0);

-- Departemen contoh
INSERT INTO departemen (nama_departemen, nama_manajer) VALUES
  ('Human Resource',  'Budi Santoso'),
  ('Finance',         'Siti Rahayu'),
  ('IT',              'Agus Wijaya'),
  ('Marketing',       'Dewi Kusuma');

-- Jabatan contoh
INSERT INTO job_titles (nama_jabatan, golongan) VALUES
  ('Staff HR',        'III-A'),
  ('Manager HR',      'IV-A'),
  ('Staff Finance',   'III-A'),
  ('Staff IT',        'III-B'),
  ('Direktur',        'V-A');

-- Shift contoh
INSERT INTO jadwal_shift (nama_shift, jam_masuk, jam_keluar) VALUES
  ('Pagi',  '08:00:00', '17:00:00'),
  ('Siang', '12:00:00', '21:00:00'),
  ('Malam', '21:00:00', '06:00:00');

-- Karyawan contoh
INSERT INTO employees (nama_lengkap, jenis_kelamin, tanggal_lahir, email, no_hp, tgl_gabung, status_karyawan, id_jabatan, id_departemen)
VALUES
  ('Admin Sistem',  'L', '1990-01-01', 'admin@perusahaan.com',    '081200000001', '2020-01-01', 'Tetap', 2, 1),
  ('Budi Santoso',  'L', '1985-05-12', 'budi@perusahaan.com',     '081200000002', '2018-03-01', 'Tetap', 2, 1),
  ('Siti Rahayu',   'P', '1992-08-20', 'siti@perusahaan.com',     '081200000003', '2019-06-15', 'Tetap', 3, 2),
  ('Agus Wijaya',   'L', '1995-11-05', 'agus@perusahaan.com',     '081200000004', '2021-01-10', 'Kontrak', 4, 3);

-- Saldo Cuti awal
INSERT INTO saldo_cuti (NIK, jml_cuti, jml_izin) VALUES
  (1, 12, 6),
  (2, 12, 6),
  (3, 12, 6),
  (4, 12, 6);

-- Gaji Pokok contoh
INSERT INTO gaji_pokok (NIK, gaji_pokok, tunjangan_tetap, tunjangan_jabatan) VALUES
  (1, 8000000, 500000, 1000000),
  (2, 7500000, 500000,  800000),
  (3, 6000000, 400000,  500000),
  (4, 5000000, 300000,  300000);

-- Potongan contoh
INSERT INTO deductions (NIK, cicilan_pinjaman, bpjs_kesehatan, bpjs_ketenagakerjaan) VALUES
  (1, 0,       320000, 240000),
  (2, 500000,  300000, 225000),
  (3, 0,       240000, 180000),
  (4, 200000,  200000, 150000);

-- ============================================================
-- User Akun
-- Password default:
--   admin = Admin@2024
--   budi  = Budi@2024
--   siti  = Siti@2024
--   agus  = Agus@2024
-- ============================================================
INSERT INTO user (NIK, username, password, role) VALUES
  (1, 'admin', '$2y$10$H9/LN6ci9deGbtB6wRnrPOYV3lwZ6WtKrj2esnWEGwRXyyKBEuACS', 'super_admin'),
  (2, 'budi',  '$2y$10$Z3VAN/2/bkUdqH/wSiJ95eMIOgqI6g2NI3F/UwCJmDDI8bTO/ki2m', 'HR_manager'),
  (3, 'siti',  '$2y$10$1XxgeZtAzISdAVCM/rK/FO3Q71NM.ADzMvKvPaB0hDIayeMT66bnC', 'finance'),
  (4, 'agus',  '$2y$10$6jZiJtOA.gindwXRu6XOKuUokd5lu1yUELEmKJY9QpjqIKm3EDdwi', 'karyawan');

-- ============================================================
-- VIEWS (tampilan ringkasan, berguna untuk dashboard)
-- ============================================================

-- View: ringkasan karyawan lengkap
CREATE OR REPLACE VIEW v_karyawan_lengkap AS
SELECT
  e.NIK,
  e.nama_lengkap,
  e.jenis_kelamin,
  e.email,
  e.no_hp,
  e.status_karyawan,
  j.nama_jabatan,
  j.golongan,
  d.nama_departemen,
  e.tgl_gabung
FROM employees e
LEFT JOIN job_titles j  ON e.id_jabatan    = j.id_jabatan
LEFT JOIN departemen d  ON e.id_departemen = d.id_departemen;

-- View: ringkasan gaji bersih karyawan
CREATE OR REPLACE VIEW v_gaji_bersih AS
SELECT
  e.NIK,
  e.nama_lengkap,
  g.gaji_pokok,
  g.tunjangan_tetap,
  g.tunjangan_jabatan,
  COALESCE(dc.cicilan_pinjaman, 0)         AS cicilan_pinjaman,
  COALESCE(dc.bpjs_kesehatan, 0)           AS bpjs_kesehatan,
  COALESCE(dc.bpjs_ketenagakerjaan, 0)     AS bpjs_ketenagakerjaan,
  (g.gaji_pokok + g.tunjangan_tetap + g.tunjangan_jabatan
   - COALESCE(dc.cicilan_pinjaman, 0)
   - COALESCE(dc.bpjs_kesehatan, 0)
   - COALESCE(dc.bpjs_ketenagakerjaan, 0)) AS gaji_bersih
FROM employees e
JOIN gaji_pokok g  ON e.NIK = g.NIK
LEFT JOIN deductions dc ON e.NIK = dc.NIK;

-- View: rekap absensi bulan ini
CREATE OR REPLACE VIEW v_absensi_bulan_ini AS
SELECT
  e.NIK,
  e.nama_lengkap,
  COUNT(*) AS total_hari,
  SUM(a.status_kehadiran = 'Hadir') AS hadir,
  SUM(a.status_kehadiran = 'Alfa')  AS alfa,
  SUM(a.status_kehadiran = 'Cuti')  AS cuti,
  SUM(a.status_kehadiran = 'Izin')  AS izin
FROM absensi a
JOIN employees e ON a.NIK = e.NIK
WHERE MONTH(a.tanggal) = MONTH(NOW())
  AND YEAR(a.tanggal)  = YEAR(NOW())
GROUP BY e.NIK, e.nama_lengkap;

-- ============================================================
-- STORED PROCEDURE: generate slip gaji otomatis
-- ============================================================
DROP PROCEDURE IF EXISTS sp_buat_payslip;
DELIMITER $$
CREATE PROCEDURE sp_buat_payslip(
  IN p_nik   INT,
  IN p_bulan TINYINT,
  IN p_tahun YEAR
)
BEGIN
  DECLARE v_gaji       DECIMAL(15,2);
  DECLARE v_tunjangan  DECIMAL(15,2);
  DECLARE v_potongan   DECIMAL(15,2);

  SELECT
    g.gaji_pokok,
    (g.tunjangan_tetap + g.tunjangan_jabatan),
    (COALESCE(d.cicilan_pinjaman,0) + COALESCE(d.bpjs_kesehatan,0) + COALESCE(d.bpjs_ketenagakerjaan,0))
  INTO v_gaji, v_tunjangan, v_potongan
  FROM gaji_pokok g
  LEFT JOIN deductions d ON g.NIK = d.NIK
  WHERE g.NIK = p_nik;

  INSERT INTO payslips (NIK, bulan, tahun, gaji_pokok, tunjangan, total_potongan)
  VALUES (p_nik, p_bulan, p_tahun, v_gaji, v_tunjangan, v_potongan)
  ON DUPLICATE KEY UPDATE
    gaji_pokok     = v_gaji,
    tunjangan      = v_tunjangan,
    total_potongan = v_potongan;
END$$
DELIMITER ;
