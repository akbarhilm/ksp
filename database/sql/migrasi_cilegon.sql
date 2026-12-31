-- =====================================================================
-- Pemindahan transaksi Cilegon yang terlanjur tercatat di Pusat -> cabang Cilegon
-- Jalankan SETELAH tahap3a.sql. Backup database dulu.
--
-- Aturan penentu: nasabah yang kode resort-nya = @resort (resort Cilegon) milik cabang @cab.
-- Semua transaksi nasabah itu ikut pindah: pengajuan, pinjaman, pembayaran, simpanan,
-- dan seluruh jurnal yang nomornya dipakai transaksi tersebut.
--
-- CARA PAKAI
--   1) Ubah dua baris SET di bawah bila perlu.
--   2) Jalankan BAGIAN A (pratinjau, hanya membaca). Periksa angkanya.
--   3) Jalankan BAGIAN B (pemindahan) sampai baris pemeriksaan. Periksa hasilnya.
--   4) Bila semua pemeriksaan benar ketik COMMIT; bila ada yang janggal ketik ROLLBACK;
-- =====================================================================
SET @cab    := 2;   -- id_cabang Cilegon (lihat tabel trcabang)
SET @resort := 4;   -- kode resort Nanda

-- ======================= BAGIAN A: PRATINJAU (hanya baca) =======================
SELECT 'nasabah (resort Cilegon)' AS objek, COUNT(*) AS jumlah FROM trnasabah WHERE kode_resort = @resort
UNION ALL SELECT 'pengajuan', COUNT(*) FROM tmpengajuan WHERE id_rekening IN
  (SELECT id_rekening FROM tmrekening WHERE id_nasabah IN (SELECT id_nasabah FROM trnasabah WHERE kode_resort = @resort))
UNION ALL SELECT 'pinjaman', COUNT(*) FROM tmpinjaman WHERE id_nasabah IN (SELECT id_nasabah FROM trnasabah WHERE kode_resort = @resort)
UNION ALL SELECT 'pembayaran angsuran', COUNT(*) FROM tmpembayaran WHERE id_pinjaman IN
  (SELECT id_pinjaman FROM tmpinjaman WHERE id_nasabah IN (SELECT id_nasabah FROM trnasabah WHERE kode_resort = @resort))
UNION ALL SELECT 'simpanan', COUNT(*) FROM tmsimpanan WHERE id_rekening IN
  (SELECT id_rekening FROM tmrekening WHERE id_nasabah IN (SELECT id_nasabah FROM trnasabah WHERE kode_resort = @resort));

-- Nomor jurnal yang akan ikut pindah, dan apakah ada yang juga dipakai transaksi NON-Cilegon (harus 0)
DROP TEMPORARY TABLE IF EXISTS tmp_no_jurnal_clg;
CREATE TEMPORARY TABLE tmp_no_jurnal_clg (no_jurnal VARCHAR(25) PRIMARY KEY);
INSERT IGNORE INTO tmp_no_jurnal_clg
  SELECT no_jurnal FROM tmpinjaman WHERE no_jurnal IS NOT NULL AND no_jurnal <> ''
    AND id_nasabah IN (SELECT id_nasabah FROM trnasabah WHERE kode_resort = @resort);
INSERT IGNORE INTO tmp_no_jurnal_clg
  SELECT no_jurnal FROM tmpembayaran WHERE no_jurnal IS NOT NULL AND no_jurnal <> ''
    AND id_pinjaman IN (SELECT id_pinjaman FROM tmpinjaman WHERE id_nasabah IN (SELECT id_nasabah FROM trnasabah WHERE kode_resort = @resort));
INSERT IGNORE INTO tmp_no_jurnal_clg
  SELECT no_jurnal FROM tmsimpanan WHERE no_jurnal IS NOT NULL AND no_jurnal <> ''
    AND id_rekening IN (SELECT id_rekening FROM tmrekening WHERE id_nasabah IN (SELECT id_nasabah FROM trnasabah WHERE kode_resort = @resort));

-- Nomor jurnal yang dipakai bersama transaksi NON-Cilegon (mis. jurnal bulanan "Biaya ADM"/"Bunga Simpanan"
-- yang menggabungkan SEMUA nasabah dalam satu nomor) TIDAK dipindah: jurnal itu dan baris Cilegon yang
-- menempel padanya tetap di Pusat sampai tutup buku per cabang dipasang (bulan-bulan berikutnya sudah terpisah).
DROP TEMPORARY TABLE IF EXISTS tmp_no_jurnal_bersama;
CREATE TEMPORARY TABLE tmp_no_jurnal_bersama (no_jurnal VARCHAR(25) PRIMARY KEY);
INSERT IGNORE INTO tmp_no_jurnal_bersama
  SELECT no_jurnal FROM tmpinjaman WHERE no_jurnal IN (SELECT no_jurnal FROM tmp_no_jurnal_clg)
    AND id_nasabah NOT IN (SELECT id_nasabah FROM trnasabah WHERE kode_resort = @resort);
INSERT IGNORE INTO tmp_no_jurnal_bersama
  SELECT no_jurnal FROM tmpembayaran WHERE no_jurnal IN (SELECT no_jurnal FROM tmp_no_jurnal_clg)
    AND id_pinjaman NOT IN (SELECT id_pinjaman FROM tmpinjaman WHERE id_nasabah IN (SELECT id_nasabah FROM trnasabah WHERE kode_resort = @resort));
INSERT IGNORE INTO tmp_no_jurnal_bersama
  SELECT no_jurnal FROM tmsimpanan WHERE no_jurnal IN (SELECT no_jurnal FROM tmp_no_jurnal_clg)
    AND id_rekening NOT IN (SELECT id_rekening FROM tmrekening WHERE id_nasabah IN (SELECT id_nasabah FROM trnasabah WHERE kode_resort = @resort));
DELETE FROM tmp_no_jurnal_clg WHERE no_jurnal IN (SELECT no_jurnal FROM tmp_no_jurnal_bersama);

SELECT (SELECT COUNT(*) FROM tmp_no_jurnal_clg) AS nomor_jurnal_pindah,
       (SELECT COUNT(*) FROM tmjurnal WHERE no_jurnal IN (SELECT no_jurnal FROM tmp_no_jurnal_clg)) AS baris_jurnal_pindah,
       (SELECT COUNT(*) FROM tmp_no_jurnal_bersama) AS nomor_jurnal_bersama_tetap_di_pusat,
       (SELECT COUNT(*) FROM tmjurnal WHERE no_jurnal IN (SELECT no_jurnal FROM tmp_no_jurnal_bersama)) AS baris_jurnal_bersama;

-- ======================= BAGIAN B: PEMINDAHAN =======================
START TRANSACTION;

UPDATE trnasabah SET id_cabang = @cab WHERE kode_resort = @resort;
UPDATE users     SET id_cabang = @cab WHERE kode_resort = @resort;

UPDATE tmpengajuan SET id_cabang = @cab WHERE id_rekening IN
  (SELECT id_rekening FROM tmrekening WHERE id_nasabah IN (SELECT id_nasabah FROM trnasabah WHERE kode_resort = @resort))
  AND id_pengajuan NOT IN (SELECT id_pengajuan FROM tmpinjaman WHERE id_cabang <> @cab);
UPDATE tmpinjaman SET id_cabang = @cab WHERE id_nasabah IN (SELECT id_nasabah FROM trnasabah WHERE kode_resort = @resort)
  AND (no_jurnal IS NULL OR no_jurnal = '' OR no_jurnal IN (SELECT no_jurnal FROM tmp_no_jurnal_clg));
UPDATE tmpembayaran SET id_cabang = @cab WHERE id_pinjaman IN
  (SELECT id_pinjaman FROM tmpinjaman WHERE id_nasabah IN (SELECT id_nasabah FROM trnasabah WHERE kode_resort = @resort))
  AND (no_jurnal IS NULL OR no_jurnal = '' OR no_jurnal IN (SELECT no_jurnal FROM tmp_no_jurnal_clg));
UPDATE tmsimpanan SET id_cabang = @cab WHERE id_rekening IN
  (SELECT id_rekening FROM tmrekening WHERE id_nasabah IN (SELECT id_nasabah FROM trnasabah WHERE kode_resort = @resort))
  AND (no_jurnal IS NULL OR no_jurnal = '' OR no_jurnal IN (SELECT no_jurnal FROM tmp_no_jurnal_clg));
UPDATE tmjurnal SET id_cabang = @cab WHERE no_jurnal IN (SELECT no_jurnal FROM tmp_no_jurnal_clg);

-- ---- PEMERIKSAAN HASIL (semua harus sesuai sebelum COMMIT) ----
-- 1. Jurnal tiap cabang harus seimbang (selisih 0)
SELECT id_cabang, SUM(v_debet) AS debet, SUM(v_kredit) AS kredit, SUM(v_debet) - SUM(v_kredit) AS selisih
FROM tmjurnal GROUP BY id_cabang;

-- 2. Tidak boleh ada nomor jurnal yang terbelah di dua cabang (harus 0 baris)
SELECT no_jurnal, COUNT(DISTINCT id_cabang) AS jumlah_cabang FROM tmjurnal GROUP BY no_jurnal HAVING jumlah_cabang > 1;

-- 3. Konsistensi: tidak boleh ada transaksi di satu cabang yang jurnalnya di cabang lain (harus semua 0)
SELECT 'pembayaran dg jurnal di cabang berbeda' AS pemeriksaan, COUNT(*) AS jumlah
FROM tmpembayaran b JOIN tmjurnal j ON j.no_jurnal = b.no_jurnal WHERE b.id_cabang <> j.id_cabang
UNION ALL SELECT 'pinjaman dg jurnal di cabang berbeda', COUNT(*)
FROM tmpinjaman p JOIN tmjurnal j ON j.no_jurnal = p.no_jurnal WHERE p.id_cabang <> j.id_cabang
UNION ALL SELECT 'simpanan dg jurnal di cabang berbeda', COUNT(*)
FROM tmsimpanan s JOIN tmjurnal j ON j.no_jurnal = s.no_jurnal WHERE s.id_cabang <> j.id_cabang;

-- 3b. Informasi: baris simpanan nasabah Cilegon yang tetap di Pusat karena jurnalnya dipakai bersama
--     (jurnal bulanan gabungan). Ini wajar dan tidak perlu diapa-apakan.
SELECT 'simpanan nasabah Cilegon tetap di Pusat' AS informasi, COUNT(*) AS jumlah FROM tmsimpanan
WHERE id_cabang <> @cab AND id_rekening IN
  (SELECT id_rekening FROM tmrekening WHERE id_nasabah IN (SELECT id_nasabah FROM trnasabah WHERE kode_resort = @resort));

-- 4. Posisi kas, bank, dan piutang Cilegon setelah pindah. Kas/bank negatif = modal dari Pusat
--    belum dicatat: catat lewat menu Transfer Modal (boleh bertanggal mundur).
SELECT a.kode_akun, a.nama_akun, SUM(j.v_debet - j.v_kredit) AS saldo
FROM tmjurnal j JOIN trakun a ON a.id_akun = j.id_akun
WHERE j.id_cabang = @cab AND a.id_akun IN (1, 5, 9)
GROUP BY a.kode_akun, a.nama_akun;

-- 5. Jurnal MANUAL yang diinput user Cilegon tetapi masih di Pusat (perlu ditinjau satu per satu)
SELECT j.no_jurnal, j.tanggal_transaksi, j.keterangan, j.v_debet, j.v_kredit, j.id_entry
FROM tmjurnal j
WHERE j.id_cabang <> @cab AND j.id_entry IN (SELECT id FROM users WHERE id_cabang = @cab)
ORDER BY j.tanggal_transaksi;

-- Bila semua benar:   COMMIT;
-- Bila ada yang janggal:   ROLLBACK;
