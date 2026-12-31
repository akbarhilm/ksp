-- =====================================================================
-- Tahap 3B (transfer modal Pusat -> Cabang). Jalankan SETELAH tahap3a.sql
-- dan SEBELUM deploy kode Tahap 3B. Backup dulu. Aman dijalankan berulang.
-- =====================================================================

-- 1. Akun antar-kantor (nama boleh disesuaikan akuntan; JANGAN ubah kode 190 dan 290)
INSERT INTO `trakun` (`kode_akun`, `nama_akun`, `tipe_akun`, `status`, `id_entry`)
SELECT '190', 'Rekening Antar Kantor - Aktiva', 'Aset', 'aktif', 1
WHERE NOT EXISTS (SELECT 1 FROM `trakun` WHERE `kode_akun` = '190');

INSERT INTO `trakun` (`kode_akun`, `nama_akun`, `tipe_akun`, `status`, `id_entry`)
SELECT '290', 'Rekening Antar Kantor - Pasiva', 'Kewajiban', 'aktif', 1
WHERE NOT EXISTS (SELECT 1 FROM `trakun` WHERE `kode_akun` = '290');

-- 2. Catatan transfer modal (jurnalnya tersimpan di tmjurnal dengan nomor yang sama)
CREATE TABLE IF NOT EXISTS `tmtransfer_modal` (
  `id_transfer`      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_jurnal`        VARCHAR(25)  NOT NULL,
  `tanggal`          DATE         NOT NULL,
  `id_cabang_asal`   INT UNSIGNED NOT NULL,
  `id_cabang_tujuan` INT UNSIGNED NOT NULL,
  `jumlah`           DECIMAL(12,0) NOT NULL,
  `akun_asal`        INT          NOT NULL COMMENT 'id_akun kas/bank di cabang asal',
  `akun_tujuan`      INT          NOT NULL COMMENT 'id_akun kas/bank di cabang tujuan',
  `keterangan`       VARCHAR(255) DEFAULT NULL,
  `id_entry`         INT          NOT NULL,
  `created_at`       TIMESTAMP NULL DEFAULT current_timestamp(),
  `updated_at`       TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id_transfer`),
  UNIQUE KEY `uk_transfer_no_jurnal` (`no_jurnal`),
  KEY `idx_transfer_tanggal` (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
