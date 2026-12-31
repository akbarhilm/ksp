-- =====================================================================
-- Tahap 3A (multi cabang, fondasi). JALANKAN SEBELUM deploy kode Tahap 3A.
-- Backup database dulu. Aman dijalankan lebih dari sekali.
-- Semua data yang sudah ada otomatis menjadi cabang 1 (Pusat).
-- =====================================================================

-- 1. Referensi cabang (menambah cabang baru nanti cukup lewat menu Referensi > Cabang)
CREATE TABLE IF NOT EXISTS `trcabang` (
  `id_cabang`  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode`       VARCHAR(10)  NOT NULL,
  `nama`       VARCHAR(100) NOT NULL,
  `alamat`     VARCHAR(255) DEFAULT NULL,
  `jenis`      ENUM('pusat','cabang') NOT NULL DEFAULT 'cabang',
  `status`     ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP NULL DEFAULT current_timestamp(),
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id_cabang`),
  UNIQUE KEY `uk_trcabang_kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `trcabang` (`id_cabang`, `kode`, `nama`, `jenis`)
SELECT 1, 'PST', 'Pasar Kemis', 'pusat'
WHERE NOT EXISTS (SELECT 1 FROM `trcabang` WHERE `id_cabang` = 1);

INSERT INTO `trcabang` (`id_cabang`, `kode`, `nama`, `jenis`)
SELECT 2, 'CLG', 'Cilegon', 'cabang'
WHERE NOT EXISTS (SELECT 1 FROM `trcabang` WHERE `id_cabang` = 2);

-- 2. Kolom id_cabang pada tabel transaksi, user, dan nasabah (cabang asal)
DROP PROCEDURE IF EXISTS `tambah_kolom_cabang`;
DELIMITER $$
CREATE PROCEDURE `tambah_kolom_cabang`(IN tabel VARCHAR(64))
BEGIN
  IF (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tabel AND COLUMN_NAME = 'id_cabang') = 0 THEN
    SET @sql = CONCAT('ALTER TABLE `', tabel, '` ADD COLUMN `id_cabang` INT UNSIGNED NOT NULL DEFAULT 1, ',
                      'ADD KEY `idx_', tabel, '_cabang` (`id_cabang`)');
    PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
  END IF;
END$$
DELIMITER ;

CALL tambah_kolom_cabang('tmjurnal');
CALL tambah_kolom_cabang('tmpengajuan');
CALL tambah_kolom_cabang('tmpinjaman');
CALL tambah_kolom_cabang('tmpembayaran');
CALL tambah_kolom_cabang('tmsimpanan');
CALL tambah_kolom_cabang('users');
CALL tambah_kolom_cabang('trnasabah');

DROP PROCEDURE `tambah_kolom_cabang`;
