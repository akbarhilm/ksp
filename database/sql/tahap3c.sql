-- =====================================================================
-- Tahap 3C (tutup buku per cabang). Jalankan SETELAH tahap3a.sql dan tahap3b.sql,
-- SEBELUM deploy kode Tahap 3C. Backup dulu. Aman dijalankan berulang.
-- Baris tutup buku bulanan yang sudah ada otomatis menjadi milik cabang 1 (Pusat).
-- =====================================================================
SET @ada := (SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tmtutupbuku' AND COLUMN_NAME = 'id_cabang');
SET @sql := IF(@ada = 0,
  'ALTER TABLE `tmtutupbuku` ADD COLUMN `id_cabang` INT UNSIGNED NOT NULL DEFAULT 1, ADD KEY `idx_tmtutupbuku_cabang` (`id_cabang`, `tanggal`)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
