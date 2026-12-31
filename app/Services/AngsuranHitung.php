<?php

namespace App\Services;

/**
 * Perhitungan dan validasi pembayaran angsuran.
 * Kelas ini murni (tanpa database/framework) supaya mudah diuji.
 */
class AngsuranHitung
{
    /** Pembulatan terbesar yang boleh dicatat sebagai pendapatan pembulatan (Rp). */
    public const BATAS_PEMBULATAN = 1000;

    public const METODE = ['ATM', 'Auto Debit', 'Cash'];

    /** "1.250.000" -> 1250000 ; kosong -> 0 */
    public static function angka($v): int
    {
        return (int) preg_replace('/[^0-9]/', '', (string) $v);
    }

    /** Rapikan input form menjadi angka bulat. */
    public static function normalisasi(array $in): array
    {
        return [
            'pokok'      => self::angka($in['pokok'] ?? 0),
            'bunga'      => self::angka($in['bunga'] ?? 0),
            'denda'      => self::angka($in['denda'] ?? 0),
            'simpanan'   => self::angka($in['simpanan'] ?? 0),
            'pembulatan' => self::angka($in['pembulatan'] ?? 0),
            'metode'     => (string) ($in['metode'] ?? ''),
            'tanggal'    => (string) ($in['tanggal'] ?? ''),
            'cicilan_ke' => (int) ($in['cicilan_ke'] ?? 0),
        ];
    }

    /** Total yang tercatat sebagai total_bayar: pokok + bunga + denda + pembulatan (tanpa simpanan). */
    public static function totalAngsuran(array $d): int
    {
        return $d['pokok'] + $d['bunga'] + $d['denda'] + $d['pembulatan'];
    }

    /** Uang yang diterima di kas/bank: total angsuran + simpanan. */
    public static function totalKas(array $d): int
    {
        return self::totalAngsuran($d) + $d['simpanan'];
    }

    /**
     * @param  int  $sisaPokok  sisa pokok yang masih boleh dibayar
     * @param  int  $sisaBunga  sisa bunga yang masih boleh dibayar
     * @return string[] daftar pesan kesalahan (kosong = valid)
     */
    public static function validasi(array $d, int $sisaPokok, int $sisaBunga): array
    {
        $e = [];

        if (!in_array($d['metode'], self::METODE, true)) {
            $e[] = 'Metode pembayaran tidak valid.';
        }
        if (!self::tanggalValid($d['tanggal'])) {
            $e[] = 'Tanggal bayar tidak valid.';
        }
        if ($d['cicilan_ke'] < 1) {
            $e[] = 'Cicilan ke harus diisi.';
        }
        if ($d['pokok'] > $sisaPokok) {
            $e[] = 'Pokok dibayar (Rp ' . self::rp($d['pokok']) . ') melebihi sisa pokok (Rp ' . self::rp($sisaPokok) . ').';
        }
        if ($d['bunga'] > $sisaBunga) {
            $e[] = 'Bunga dibayar (Rp ' . self::rp($d['bunga']) . ') melebihi sisa bunga (Rp ' . self::rp($sisaBunga) . ').';
        }
        if ($d['pembulatan'] > self::BATAS_PEMBULATAN) {
            $e[] = 'Pembulatan maksimal Rp ' . self::rp(self::BATAS_PEMBULATAN)
                 . '. Untuk pembayaran lebih besar, isi pokok dan bunga (gunakan tombol Lunasi).';
        }
        if (self::totalKas($d) < 1) {
            $e[] = 'Jumlah pembayaran tidak boleh nol.';
        }

        return $e;
    }

    /**
     * Baris jurnal pembayaran angsuran.
     *
     * @param  array  $akun  id akun: kas, bank, piutang, bunga, denda, simpanan, pembulatan
     * @param  string $label "00012 / Nama Anggota"
     * @return array[] tiap baris: kunci, id_akun, keterangan, debet, kredit
     */
    public static function barisJurnal(array $d, array $akun, string $label): array
    {
        $baris = [];

        $baris[] = [
            'kunci' => 'kas',
            'id_akun' => $d['metode'] === 'Cash' ? $akun['kas'] : $akun['bank'],
            'keterangan' => 'Pembayaran angsuran ' . $label,
            'debet' => self::totalKas($d),
            'kredit' => 0,
        ];
        $baris[] = ['kunci' => 'pokok', 'id_akun' => $akun['piutang'],
            'keterangan' => 'Pembayaran angsuran ' . $label, 'debet' => 0, 'kredit' => $d['pokok']];
        $baris[] = ['kunci' => 'bunga', 'id_akun' => $akun['bunga'],
            'keterangan' => 'Pendapatan bunga pinjaman ' . $label, 'debet' => 0, 'kredit' => $d['bunga']];

        if ($d['denda'] > 0) {
            $baris[] = ['kunci' => 'denda', 'id_akun' => $akun['denda'],
                'keterangan' => 'Pendapatan denda pinjaman ' . $label, 'debet' => 0, 'kredit' => $d['denda']];
        }

        $baris[] = ['kunci' => 'simpanan', 'id_akun' => $akun['simpanan'],
            'keterangan' => 'Simpanan dari angsuran ' . $label, 'debet' => 0, 'kredit' => $d['simpanan']];

        if ($d['pembulatan'] > 0) {
            $baris[] = ['kunci' => 'pembulatan', 'id_akun' => $akun['pembulatan'],
                'keterangan' => 'Pembulatan angsuran ' . $label, 'debet' => 0, 'kredit' => $d['pembulatan']];
        }

        return $baris;
    }

    /** Pinjaman lunas bila sisa pokok dan sisa bunga sama-sama habis. */
    public static function lunas(int $sisaPokok, int $sisaBunga): bool
    {
        return $sisaPokok <= 0 && $sisaBunga <= 0;
    }

    private static function tanggalValid(string $t): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $t, $m)) {
            return false;
        }
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    private static function rp(int $n): string
    {
        return number_format($n, 0, ',', '.');
    }
}
