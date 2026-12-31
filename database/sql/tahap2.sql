-- =====================================================================
-- Tahap 2: perubahan database (JALANKAN SEBELUM deploy kode Tahap 2)
-- Backup database dulu. Aman dijalankan lebih dari sekali.
-- =====================================================================

-- 1. Penghitung nomor jurnal (menggantikan "ambil nomor terakhir lalu +1")
CREATE TABLE IF NOT EXISTS `tmjurnal_seq` (
  `tanggal`  CHAR(6)      NOT NULL COMMENT 'yymmdd',
  `terakhir` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 2. Akun Pendapatan Pembulatan (nama boleh disesuaikan akuntan; JANGAN ubah kode 425)
INSERT INTO `trakun` (`kode_akun`, `nama_akun`, `tipe_akun`, `status`, `id_entry`)
SELECT '425', 'Pendapatan Pembulatan', 'Pendapatan', 'aktif', 1
WHERE NOT EXISTS (SELECT 1 FROM `trakun` WHERE `kode_akun` = '425');

-- 3. Kolom pembulatan pada pembayaran angsuran
SET @ada := (SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tmpembayaran'
               AND COLUMN_NAME = 'bayar_pembulatan');
SET @sql := IF(@ada = 0,
  'ALTER TABLE `tmpembayaran` ADD COLUMN `bayar_pembulatan` DECIMAL(10,0) NOT NULL DEFAULT 0 AFTER `bayar_denda`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
