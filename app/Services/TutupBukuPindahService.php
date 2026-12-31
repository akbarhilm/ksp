<?php
namespace App\Services;

use App\Helpers\JurnalHelper;
use App\Models\Akun;
use App\Models\Cabang;
use App\Models\Jurnal;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Tutup buku tahunan tahap 1: memindahkan saldo akun Pendapatan dan Beban
 * ke SHU Tahun Berjalan (id_akun 43) pada 31 Desember tahun yang ditutup,
 * dikerjakan untuk SETIAP cabang aktif dengan jurnal dan nomor jurnal sendiri.
 */
class TutupBukuPindahService
{
    /**
     * @param  Carbon|string  $tanggal  31 Desember tahun yang ditutup
     * @param  bool           $simulasi true = hitung lalu batalkan
     * @return array ringkasan per kode cabang
     * @throws \DomainException bila tanggal bukan 31 Desember atau tahun belum berakhir
     */
    public static function proses($tanggal, $userId = null, bool $simulasi = false): array
    {
        $tanggal = Carbon::parse($tanggal)->startOfDay();

        if (!($tanggal->month === 12 && $tanggal->day === 31)) {
            throw new \DomainException('Tutup buku tahunan harus bertanggal 31 Desember.');
        }
        if (Carbon::today()->lt($tanggal)) {
            throw new \DomainException("Tahun {$tanggal->year} belum berakhir; tutup buku baru bisa dilakukan mulai 31 Desember {$tanggal->year}.");
        }

        $hasil = [];
        $gagal = [];
        foreach (Cabang::where('status', 'aktif')->orderBy('id_cabang')->get() as $c) {
            try {
                $hasil[$c->kode] = self::prosesCabang($c, $tanggal, $simulasi);
            } catch (\Throwable $e) {
                report($e);
                $gagal[] = $c->nama . ': ' . $e->getMessage();
            }
        }
        if ($gagal) {
            throw new \DomainException('Tutup buku tahunan gagal untuk ' . implode('; ', $gagal));
        }

        return $hasil;
    }

    private static function prosesCabang(Cabang $c, Carbon $tanggal, bool $simulasi): array
    {
        $idCabang = (int) $c->id_cabang;
        $tgl      = $tanggal->toDateString();
        $awal     = Carbon::create($tanggal->year, 1, 1)->toDateString();

        DB::beginTransaction();

        try {
            $nojurnal  = JurnalHelper::noJurnal();
            $akunSHU   = Akun::where('id_akun', '43')->first();
            $akunPend  = Akun::where('tipe_akun', 'Pendapatan')->get();
            $akunBeban = Akun::where('tipe_akun', 'Beban')->get();
            $totPend = 0; $totBeban = 0;

            foreach ($akunPend as $p) {
                // Mutasi tahun yang ditutup, hanya milik cabang ini.
                $saldoPendapatan = Jurnal::withoutGlobalScopes()
                    ->where('id_cabang', $idCabang)->where('id_akun', $p->id_akun)
                    ->whereBetween('tanggal_transaksi', [$awal, $tgl])
                    ->sum(DB::raw('v_kredit - v_debet'));

                if (round($saldoPendapatan) > 0) {
                    Jurnal::buatUntukCabang([
                        'tanggal_transaksi' => $tgl, 'id_akun' => $p->id_akun, 'no_jurnal' => $nojurnal,
                        'v_debet' => $saldoPendapatan, 'v_kredit' => 0,
                        'keterangan' => 'Tutup Buku Pendapatan', 'id_entry' => 0,
                    ], $idCabang);
                    Jurnal::buatUntukCabang([
                        'tanggal_transaksi' => $tgl, 'id_akun' => $akunSHU->id_akun, 'no_jurnal' => $nojurnal,
                        'v_debet' => 0, 'v_kredit' => $saldoPendapatan,
                        'keterangan' => 'SHU dari Pendapatan', 'id_entry' => 0,
                    ], $idCabang);
                    $totPend += $saldoPendapatan;
                }
            }

            foreach ($akunBeban as $b) {
                $saldoBeban = Jurnal::withoutGlobalScopes()
                    ->where('id_cabang', $idCabang)->where('id_akun', $b->id_akun)
                    ->whereBetween('tanggal_transaksi', [$awal, $tgl])
                    ->sum(DB::raw('v_debet - v_kredit'));

                if (round($saldoBeban) > 0) {
                    Jurnal::buatUntukCabang([
                        'tanggal_transaksi' => $tgl, 'id_akun' => $akunSHU->id_akun, 'no_jurnal' => $nojurnal,
                        'v_debet' => $saldoBeban, 'v_kredit' => 0,
                        'keterangan' => 'SHU untuk Beban', 'id_entry' => 0,
                    ], $idCabang);
                    Jurnal::buatUntukCabang([
                        'tanggal_transaksi' => $tgl, 'id_akun' => $b->id_akun, 'no_jurnal' => $nojurnal,
                        'v_debet' => 0, 'v_kredit' => $saldoBeban,
                        'keterangan' => 'Tutup Buku Beban', 'id_entry' => 0,
                    ], $idCabang);
                    $totBeban += $saldoBeban;
                }
            }

            $simulasi ? DB::rollBack() : DB::commit();

            return ['pendapatan' => $totPend, 'beban' => $totBeban, 'laba' => $totPend - $totBeban];
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
