<?php

namespace App\Helpers;

use App\Models\Jurnal;

class AssetHelper
{
    /**
     * Penyusutan bulanan inventaris (akun 22) milik SATU cabang.
     *
     * @return array [jumlah aset yang disusutkan, total penyusutan]
     */
    public static function susutGlobalTahunan($persen, $nojurnal, $tanggal, int $idCabang = 1): array
    {
        $listAset = Jurnal::withoutGlobalScopes()
            ->where('id_cabang', $idCabang)
            ->where('id_akun', 22)
            ->where('v_debet', '>=', '2000000')
            ->get();

        $jumlah = 0;
        $total  = 0;

        foreach ($listAset as $la) {
            $nilaiPenyusutan = Jurnal::withoutGlobalScopes()
                ->where('id_cabang', $idCabang)
                ->where('id_akun', 25)
                ->where('keterangan', 'like', '%' . $la->keterangan . '%')
                ->sum('v_kredit');
            if ($nilaiPenyusutan >= $la->v_debet) {
                continue;
            }

            $bebanTahunan = $la->v_debet * ($persen / 100);
            $bebanBulanan = round($bebanTahunan / 12, 0);

            $akunBeban     = 65;
            $akunAkumulasi = 25;

            Jurnal::buatUntukCabang([
                'tanggal_transaksi' => $tanggal,
                'id_akun'     => $akunBeban,
                'no_jurnal'   => $nojurnal,
                'v_debet'     => $bebanBulanan,
                'v_kredit'    => 0,
                'keterangan'  => 'Penyusutan ' . $la->keterangan,
                'id_entry'    => 0,
            ], $idCabang);

            Jurnal::buatUntukCabang([
                'tanggal_transaksi' => $tanggal,
                'id_akun'     => $akunAkumulasi,
                'no_jurnal'   => $nojurnal,
                'v_debet'     => 0,
                'v_kredit'    => $bebanBulanan,
                'keterangan'  => 'Akumulasi Penyusutan ' . $la->keterangan,
                'id_entry'    => 0,
            ], $idCabang);

            $jumlah++;
            $total += $bebanBulanan;
        }

        return [$jumlah, $total];
    }
}
