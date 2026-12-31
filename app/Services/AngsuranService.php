<?php

namespace App\Services;

use App\Helpers\JurnalHelper;
use App\Models\Akun;
use App\Models\Angsuran;
use App\Models\Jurnal;
use App\Models\Pinjaman;
use App\Models\Rekening;
use App\Models\Simpanan;
use Illuminate\Support\Facades\DB;

/**
 * Simpan, ubah, dan hapus pembayaran angsuran.
 * Semua langkah (jurnal, pembayaran, simpanan, sisa pinjaman) berjalan dalam satu
 * transaksi database: bila ada yang gagal, tidak ada yang tersimpan.
 * Transaksi diulang otomatis (maks 3x) bila terjadi deadlock dengan transaksi lain.
 */
class AngsuranService
{
    // id akun (tetap seperti sebelumnya)
    const AKUN_KAS             = 1;
    const AKUN_BANK            = 5;
    const AKUN_PIUTANG         = 9;
    const AKUN_BUNGA           = 47;
    const AKUN_DENDA           = 80;
    const AKUN_SIMPANAN_WAJIB  = 36;   // sisi jurnal
    const AKUN_SIMPANAN_REK    = 14;   // sisi tmsimpanan (rekening tabungan)
    const KODE_PEMBULATAN      = '425';

    /** @throws \DomainException pesan aman ditampilkan ke pengguna */
    public static function simpan(int $idPinjaman, array $in, $userId): Angsuran
    {
        return DB::transaction(function () use ($idPinjaman, $in, $userId) {
            $p = Pinjaman::with('nasabah')->lockForUpdate()->findOrFail($idPinjaman);
            if ($p->status !== 'aktif') {
                throw new \DomainException('Pinjaman ini sudah lunas, tidak bisa menerima pembayaran lagi.');
            }

            $d = AngsuranHitung::normalisasi($in);
            self::pastikanValid($d, (int) $p->sisa_pokok, (int) $p->sisa_bunga);
            $rek = self::rekeningTabungan($p);

            $no = JurnalHelper::noJurnal();

            $a = self::catat($p, $d, $rek, $no, $userId, null);
            self::terapkanSisa($p, (int) $p->sisa_pokok - $d['pokok'], (int) $p->sisa_bunga - $d['bunga']);

            return $a;
        }, 3);
    }

    /** @throws \DomainException */
    public static function ubah(int $idPembayaran, array $in): Angsuran
    {
        return DB::transaction(function () use ($idPembayaran, $in) {
            $a = Angsuran::lockForUpdate()->findOrFail($idPembayaran);
            $p = Pinjaman::with('nasabah')->lockForUpdate()->findOrFail($a->id_pinjaman);
            self::pastikanPembayaranBiasa($a);

            $d = AngsuranHitung::normalisasi($in);

            // Sisa yang tersedia = sisa sekarang + pembayaran lama (karena akan diganti).
            $sisaPokok = (int) $p->sisa_pokok + (int) $a->bayar_pokok;
            $sisaBunga = (int) $p->sisa_bunga + (int) $a->bayar_bunga;
            self::pastikanValid($d, $sisaPokok, $sisaBunga);
            $rek = self::rekeningTabungan($p);

            // Hapus jurnal dan simpanan lama, lalu tulis ulang dengan nilai baru (nomor jurnal tetap).
            $no = $a->no_jurnal ?: JurnalHelper::noJurnal();
            if ($a->no_jurnal) {
                JurnalService::hapus($a->no_jurnal, 'angsuran');
                Simpanan::where('no_jurnal', $a->no_jurnal)->delete();
            }

            // Pencatat tetap penginput awal (laporan harian per petugas memakai id_entry).
            self::catat($p, $d, $rek, $no, $a->id_entry, $a);
            self::terapkanSisa($p, $sisaPokok - $d['pokok'], $sisaBunga - $d['bunga']);

            return $a->fresh();
        }, 3);
    }

    /** @return int id pinjaman (untuk redirect) @throws \DomainException */
    public static function hapus(int $idPembayaran): int
    {
        return DB::transaction(function () use ($idPembayaran) {
            $a = Angsuran::lockForUpdate()->findOrFail($idPembayaran);
            $p = Pinjaman::lockForUpdate()->findOrFail($a->id_pinjaman);
            self::pastikanPembayaranBiasa($a);

            if ($a->no_jurnal) {
                JurnalService::hapus($a->no_jurnal, 'angsuran');
                Simpanan::where('no_jurnal', $a->no_jurnal)->delete();
            }

            // Kembalikan sisa pinjaman dan status.
            self::terapkanSisa($p, (int) $p->sisa_pokok + (int) $a->bayar_pokok, (int) $p->sisa_bunga + (int) $a->bayar_bunga);
            $a->delete();

            return (int) $p->id_pinjaman;
        }, 3);
    }

    // ------------------------------------------------------------------

    private static function pastikanValid(array $d, int $sisaPokok, int $sisaBunga): void
    {
        $salah = AngsuranHitung::validasi($d, $sisaPokok, $sisaBunga);
        if ($salah) {
            throw new \DomainException(implode(' ', $salah));
        }
    }

    private static function rekeningTabungan(Pinjaman $p): Rekening
    {
        $rek = Rekening::where('id_nasabah', $p->id_nasabah)->where('jenis_rekening', 'Tabungan')->first();
        if (!$rek) {
            throw new \DomainException('Rekening tabungan anggota belum ada, simpanan angsuran tidak bisa dicatat.');
        }
        return $rek;
    }

    /**
     * Pembayaran yang jurnalnya dipakai bersama transaksi lain (pelunasan lewat top up)
     * tidak boleh diubah/dihapus dari sini, karena akan merusak jurnal pencairan.
     */
    private static function pastikanPembayaranBiasa(Angsuran $a): void
    {
        if (!$a->no_jurnal) {
            return;
        }
        $bersama = Pinjaman::where('no_jurnal', $a->no_jurnal)->exists()
            || Jurnal::where('no_jurnal', $a->no_jurnal)
                ->where(function ($q) {
                    $q->whereIn('jenis', ['pinjaman', 'simpanan']);
                })->exists();
        if ($bersama) {
            throw new \DomainException(
                'Pembayaran ini adalah pelunasan lewat top up dan jurnalnya dipakai bersama pencairan. '
                . 'Tidak bisa diubah atau dihapus dari sini.'
            );
        }
    }

    /** Tulis jurnal, pembayaran, dan simpanan. $angsuran != null berarti memperbarui baris yang ada. */
    private static function catat(Pinjaman $p, array $d, Rekening $rek, string $no, $userId, ?Angsuran $angsuran): Angsuran
    {
        $label = str_pad($p->id_nasabah, 5, '0', STR_PAD_LEFT) . ' / ' . $p->nasabah->nama;

        $baris = AngsuranHitung::barisJurnal($d, self::akun($d), $label);
        $j = JurnalService::post($no, $d['tanggal'], $baris, $userId, 'angsuran', (int) $p->id_cabang);

        $data = [
            'id_pinjaman'      => $p->id_pinjaman,
            'no_jurnal'        => $no,
            'id_jurnal'        => $j['pokok']->id_jurnal,
            'tanggal'          => $d['tanggal'],
            'total_bayar'      => AngsuranHitung::totalAngsuran($d),
            'bayar_pokok'      => $d['pokok'],
            'bayar_bunga'      => $d['bunga'],
            'bayar_denda'      => $d['denda'],
            'bayar_pembulatan' => $d['pembulatan'],
            'simpanan'         => $d['simpanan'],
            'metode'           => $d['metode'],
            'cicilan_ke'       => $d['cicilan_ke'],
            'id_entry'         => $userId,
        ];

        if ($angsuran) {
            $angsuran->update($data);
            $a = $angsuran;
        } else {
            $a = Angsuran::buatUntukCabang($data, (int) $p->id_cabang);
        }

        Simpanan::buatUntukCabang([
            'id_rekening' => $rek->id_rekening,
            'id_akun'     => self::AKUN_SIMPANAN_REK,
            'no_jurnal'   => $no,
            'id_jurnal'   => $j['simpanan']->id_jurnal,
            'tanggal'     => $d['tanggal'],
            'v_debit'     => 0,
            'v_kredit'    => $d['simpanan'],
            'keterangan'  => 'Simpanan dari angsuran ' . $label,
            'id_entry'    => $userId,
        ], (int) $p->id_cabang);

        return $a;
    }

    private static function akun(array $d): array
    {
        $akun = [
            'kas'        => self::AKUN_KAS,
            'bank'       => self::AKUN_BANK,
            'piutang'    => self::AKUN_PIUTANG,
            'bunga'      => self::AKUN_BUNGA,
            'denda'      => self::AKUN_DENDA,
            'simpanan'   => self::AKUN_SIMPANAN_WAJIB,
            'pembulatan' => null,
        ];

        if ($d['pembulatan'] > 0) {
            $id = Akun::where('kode_akun', self::KODE_PEMBULATAN)->where('status', 'aktif')->value('id_akun');
            if (!$id) {
                throw new \DomainException('Akun Pendapatan Pembulatan (kode 425) belum dibuat. Jalankan database/sql/tahap2.sql.');
            }
            $akun['pembulatan'] = $id;
        }

        return $akun;
    }

    private static function terapkanSisa(Pinjaman $p, int $sisaPokok, int $sisaBunga): void
    {
        $p->update([
            'sisa_pokok' => $sisaPokok,
            'sisa_bunga' => $sisaBunga,
            'status'     => AngsuranHitung::lunas($sisaPokok, $sisaBunga) ? 'lunas' : 'aktif',
        ]);
    }
}
