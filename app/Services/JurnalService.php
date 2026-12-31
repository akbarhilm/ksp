<?php

namespace App\Services;

use App\Models\Jurnal;

/**
 * Satu pintu untuk menulis baris jurnal: memastikan debet = kredit sebelum disimpan.
 * Panggil di dalam DB::transaction supaya semuanya batal bila ada yang gagal.
 */
class JurnalService
{
    /**
     * @param  array[]     $baris     tiap baris: kunci, id_akun, keterangan, debet, kredit,
     *                                dan (opsional) id_cabang bila berbeda dari $idCabang
     * @param  string|null $jenis     jenis jurnal (angsuran/simpanan/pinjaman) atau null
     * @param  int         $idCabang  cabang bawaan untuk baris yang tidak menyebut cabangnya
     * @return Jurnal[]               diindeks menurut 'kunci'
     * @throws \LogicException bila jurnal tidak seimbang (secara total maupun per cabang)
     */
    public static function post(string $noJurnal, string $tanggal, array $baris, $userId, ?string $jenis, int $idCabang): array
    {
        // Debet harus sama dengan kredit di SETIAP cabang, bukan hanya secara total.
        $per = [];
        foreach ($baris as $b) {
            $c = $b['id_cabang'] ?? $idCabang;
            $per[$c]['d'] = ($per[$c]['d'] ?? 0) + $b['debet'];
            $per[$c]['k'] = ($per[$c]['k'] ?? 0) + $b['kredit'];
        }
        foreach ($per as $c => $x) {
            if ($x['d'] !== $x['k']) {
                throw new \LogicException("Jurnal cabang {$c} tidak seimbang (debet {$x['d']}, kredit {$x['k']}).");
            }
        }

        $hasil = [];
        foreach ($baris as $b) {
            $hasil[$b['kunci']] = Jurnal::buatUntukCabang([
                'no_jurnal'         => $noJurnal,
                'id_akun'           => $b['id_akun'],
                'jenis'             => $jenis,
                'tanggal_transaksi' => $tanggal,
                'keterangan'        => $b['keterangan'],
                'v_debet'           => $b['debet'],
                'v_kredit'          => $b['kredit'],
                'id_entry'          => $userId,
            ], $b['id_cabang'] ?? $idCabang);
        }

        return $hasil;
    }

    /** Hapus baris jurnal sebuah nomor, hanya yang berjenis tertentu. */
    public static function hapus(string $noJurnal, string $jenis): int
    {
        return Jurnal::where('no_jurnal', $noJurnal)->where('jenis', $jenis)->delete();
    }
}
