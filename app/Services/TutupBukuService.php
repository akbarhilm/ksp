<?php

namespace App\Services;

use App\Helpers\AssetHelper;
use App\Helpers\JurnalHelper;
use App\Models\Bunga;
use App\Models\Cabang;
use App\Models\Jurnal;
use App\Models\Rekening;
use App\Models\Simpanan;
use App\Models\TutupBuku;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Tutup buku BULANAN, dijalankan untuk setiap cabang aktif:
 *   - penyusutan inventaris cabang itu,
 *   - administrasi dan bunga simpanan dari saldo simpanan di cabang itu.
 * Setiap cabang punya nomor jurnal, transaksi database, dan penanda tutup buku sendiri,
 * sehingga cabang yang sudah selesai tidak diproses ulang dan satu cabang yang gagal
 * tidak membatalkan cabang lain.
 */
class TutupBukuService
{
    const PERSEN_PENYUSUTAN = 25;

    /**
     * @param  bool $simulasi  true = hitung semuanya lalu batalkan (tidak ada yang tersimpan)
     * @return array ringkasan per kode cabang
     * @throws \DomainException
     */
    public static function proses($tanggal, $userId = null, bool $simulasi = false): array
    {
        $tgl = Carbon::parse($tanggal)->toDateString();

        $bunga = Bunga::where('jenis_bunga', 'simpanan')->first();
        if (!$bunga) {
            throw new \DomainException('Aturan bunga simpanan belum diatur');
        }

        $hasil = [];
        $gagal = [];
        foreach (Cabang::where('status', 'aktif')->orderBy('id_cabang')->get() as $c) {
            if (TutupBuku::where('id_cabang', $c->id_cabang)->whereDate('tanggal', $tgl)->exists()) {
                $hasil[$c->kode] = ['status' => 'sudah'];   // cabang ini sudah ditutup, dilewati
                continue;
            }
            try {
                $hasil[$c->kode] = self::prosesCabang($c, $tgl, $bunga, $simulasi);
            } catch (\Throwable $e) {
                report($e);
                $gagal[] = $c->nama . ': ' . $e->getMessage();
            }
        }

        if ($gagal) {
            throw new \DomainException('Tutup buku gagal untuk ' . implode('; ', $gagal));
        }
        if ($hasil && !array_filter($hasil, fn ($h) => $h['status'] === 'selesai')) {
            throw new \DomainException('Tutup buku bulan ' . Carbon::parse($tgl)->format('Y-m') . ' sudah pernah dilakukan untuk semua cabang.');
        }

        return $hasil;
    }

    private static function prosesCabang(Cabang $c, string $tgl, Bunga $bunga, bool $simulasi): array
    {
        $idCabang = (int) $c->id_cabang;

        DB::beginTransaction();
        try {
            $no = JurnalHelper::noJurnal();

            [$jmlAset, $totalSusut] = AssetHelper::susutGlobalTahunan(self::PERSEN_PENYUSUTAN, $no, $tgl, $idCabang);

            // Saldo simpanan per rekening di cabang ini (yang positif saja).
            $saldoRek = Simpanan::withoutGlobalScopes()
                ->where('id_cabang', $idCabang)
                ->selectRaw('id_rekening, SUM(v_kredit - v_debit) AS saldo')
                ->groupBy('id_rekening')
                ->havingRaw('SUM(v_kredit - v_debit) > 0')
                ->orderBy('id_rekening')
                ->get();

            $rekening = Rekening::with('nasabah')
                ->where('jenis_rekening', 'Tabungan')
                ->whereIn('id_rekening', $saldoRek->pluck('id_rekening')->all() ?: [0])
                ->get()
                ->keyBy('id_rekening');

            $jmlRek = 0; $totalAdm = 0; $totalBunga = 0;

            foreach ($saldoRek as $row) {
                $r = $rekening[$row->id_rekening] ?? null;
                if (!$r) {
                    continue;   // bukan rekening Tabungan
                }
                $saldo = $row->saldo;
                $label = str_pad($r->id_nasabah, 5, '0', STR_PAD_LEFT) . ' / ' . $r->nasabah[0]->nama;
                $jmlRek++;

                // Administrasi: saldo <= 10.000 diambil seluruhnya, selain itu 2.000.
                $adm = $saldo <= 10000 ? $saldo : 2000;
                if ($adm > 0) {
                    Jurnal::buatUntukCabang([
                        'tanggal_transaksi' => $tgl, 'id_akun' => 49, 'no_jurnal' => $no,
                        'v_debet' => 0, 'v_kredit' => $adm,
                        'keterangan' => 'Pendapatan ADM Simpanan ' . $label, 'id_entry' => 0,
                    ], $idCabang);

                    $j = Jurnal::buatUntukCabang([
                        'tanggal_transaksi' => $tgl, 'id_akun' => 36, 'no_jurnal' => $no,
                        'v_debet' => $adm, 'v_kredit' => 0, 'jenis' => 'simpanan',
                        'keterangan' => 'Biaya ADM Simpanan ' . $label, 'id_entry' => 0,
                    ], $idCabang);

                    Simpanan::buatUntukCabang([
                        'id_rekening' => $r->id_rekening, 'tanggal' => $tgl, 'id_akun' => 0,
                        'v_debit' => $adm, 'keterangan' => 'Biaya ADM', 'v_kredit' => 0,
                        'id_jurnal' => $j->id_jurnal, 'no_jurnal' => $no, 'id_entry' => 0,
                    ], $idCabang);
                    $totalAdm += $adm;
                }

                // Bunga simpanan bila saldo melewati ambang.
                if ($saldo <= $bunga->threshold) {
                    continue;
                }
                $nilaiBunga = $saldo * ($bunga->persentase / 100);
                if ($nilaiBunga <= 0) {
                    continue;
                }

                Jurnal::buatUntukCabang([
                    'tanggal_transaksi' => $tgl, 'id_akun' => 72, 'no_jurnal' => $no,
                    'v_debet' => $nilaiBunga, 'v_kredit' => 0,
                    'keterangan' => 'Beban bunga simpanan ' . $label, 'id_entry' => 0,
                ], $idCabang);

                $j = Jurnal::buatUntukCabang([
                    'tanggal_transaksi' => $tgl, 'id_akun' => 36, 'no_jurnal' => $no,
                    'v_debet' => 0, 'v_kredit' => $nilaiBunga, 'jenis' => 'simpanan',
                    'keterangan' => 'Bunga simpanan ' . $label, 'id_entry' => 0,
                ], $idCabang);

                Simpanan::buatUntukCabang([
                    'id_rekening' => $r->id_rekening, 'tanggal' => $tgl, 'id_akun' => 0,
                    'v_debit' => 0, 'v_kredit' => $nilaiBunga, 'keterangan' => 'Bunga Simpanan',
                    'id_jurnal' => $j->id_jurnal, 'no_jurnal' => $no, 'id_entry' => 0,
                ], $idCabang);
                $totalBunga += $nilaiBunga;
            }

            TutupBuku::create(['tanggal' => $tgl, 'id_cabang' => $idCabang]);

            if ($simulasi) {
                DB::rollBack();
            } else {
                DB::commit();
            }

            return [
                'status' => 'selesai', 'rekening' => $jmlRek, 'adm' => $totalAdm,
                'bunga' => round($totalBunga), 'aset_disusutkan' => $jmlAset, 'penyusutan' => $totalSusut,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
