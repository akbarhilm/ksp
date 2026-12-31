<?php
namespace App\Services;

use App\Helpers\JurnalHelper;
use App\Models\Cabang;
use App\Models\Jurnal;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Tutup buku TAHUNAN tahap 2: memindahkan saldo SHU Tahun Berjalan (id 43)
 * ke SHU Tahun Lalu (id 85), untuk SETIAP cabang aktif. Pendapatan dan beban
 * tidak dipindahkan di sini (itu tugas tutupbuku:pindah). Cabang yang saldo
 * akun 43-nya nol tidak mendapat jurnal.
 */
class TutupBukuTahunanService
{
    /**
     * @param  Carbon|string $tanggal   31 Desember tahun yang ditutup
     * @param  bool          $simulasi  true = hitung lalu batalkan
     * @return array ringkasan per kode cabang
     * @throws \DomainException
     */
    public static function proses($tanggal, $userId = null, bool $simulasi = false): array
    {
        $year = Carbon::parse($tanggal)->year;

        $hasil = [];
        $gagal = [];
        foreach (Cabang::where('status', 'aktif')->orderBy('id_cabang')->get() as $c) {
            try {
                $hasil[$c->kode] = self::prosesCabang($c, $year, $userId, $simulasi);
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

    private static function prosesCabang(Cabang $c, int $year, $userId, bool $simulasi): array
    {
        $idCabang = (int) $c->id_cabang;
        $akhir    = Carbon::create($year, 12, 31)->toDateString();

        DB::beginTransaction();

        try {
            // Seluruh saldo akun 43 cabang ini sampai 31 Desember (bukan hanya mutasi tahun itu),
            // supaya jurnal pemindahan tahun-tahun sebelumnya ikut menetralkan saldo.
            // Proses kedua kali untuk tahun yang sama mendapat saldo nol, jadi tidak memindahkan laba lagi.
            $saldoShu = Jurnal::withoutGlobalScopes()
                ->where('id_cabang', $idCabang)->where('id_akun', 43)
                ->where('tanggal_transaksi', '<=', $akhir)
                ->sum(DB::raw('v_kredit - v_debet'));

            if (round($saldoShu) == 0) {
                $simulasi ? DB::rollBack() : DB::commit();
                return ['saldo_shu' => 0, 'status' => 'nol'];
            }

            $nojurnal = JurnalHelper::noJurnal();
            $laba = $saldoShu > 0;
            $abs  = abs($saldoShu);

            // Laba: Dr SHU Berjalan / Cr SHU Tahun Lalu.  Rugi: sisi dibalik, nilai selalu positif.
            Jurnal::buatUntukCabang([
                'tanggal_transaksi' => $akhir,   // 31 Desember tahun yang ditutup (sama dengan jurnal pindah)
                'id_akun' => $laba ? 43 : 85, 'no_jurnal' => $nojurnal,
                'v_debet' => $abs, 'v_kredit' => 0,
                'keterangan' => 'Pemindahan SHU Tahun ' . $year, 'id_entry' => 1,
            ], $idCabang);
            Jurnal::buatUntukCabang([
                'tanggal_transaksi' => $akhir,
                'id_akun' => $laba ? 85 : 43, 'no_jurnal' => $nojurnal,
                'v_debet' => 0, 'v_kredit' => $abs,
                'keterangan' => 'Saldo SHU Tahun Lalu dari ' . $year, 'id_entry' => 1,
            ], $idCabang);

            $simulasi ? DB::rollBack() : DB::commit();

            return ['saldo_shu' => $saldoShu, 'status' => 'selesai'];
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
