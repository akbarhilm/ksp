<?php

namespace App\Services;

use App\Models\Cabang;
use App\Models\Nasabah;
use App\Models\Pengajuan;
use App\Models\Pinjaman;
use App\Models\Rekening;
use App\Support\CabangAktif;

/**
 * Aturan: satu nasabah hanya boleh punya SATU pinjaman aktif di seluruh cabang,
 * dan tidak boleh punya dua pengajuan yang sedang berjalan sekaligus.
 * Top up hanya di cabang pemilik pinjaman lama.
 *
 * Pemeriksaan membaca lintas cabang (withoutGlobalScopes) dan mengunci baris nasabah,
 * jadi dua cabang yang bertindak bersamaan tidak bisa sama-sama lolos.
 * Panggil di dalam DB::transaction.
 */
class PinjamanLock
{
    /** Status pengajuan yang masih berjalan (belum cair/ditolak). */
    const STATUS_BERJALAN = ['pengajuan', 'approv'];

    /** Pengajuan pinjaman baru (bukan top up). @throws \DomainException */
    public static function pastikanBolehPengajuanBaru(int $idNasabah, ?int $abaikanPengajuan = null): void
    {
        self::kunci($idNasabah);

        $aktif = self::pinjamanAktif($idNasabah);
        if ($aktif) {
            throw new \DomainException(
                'Nasabah masih punya pinjaman aktif di cabang ' . self::namaCabang($aktif->id_cabang)
                . '. Lunasi dulu, atau ajukan top up di cabang tersebut.'
            );
        }

        self::pastikanTidakAdaPengajuanBerjalan($idNasabah, $abaikanPengajuan);
    }

    /** Pengajuan top up. @throws \DomainException */
    public static function pastikanBolehTopup(int $idNasabah, ?int $abaikanPengajuan = null): void
    {
        self::kunci($idNasabah);

        $aktif = self::pinjamanAktif($idNasabah);
        if (!$aktif) {
            throw new \DomainException('Nasabah tidak punya pinjaman aktif untuk di-top up.');
        }
        if ((int) $aktif->id_cabang !== CabangAktif::untukTulis()) {
            throw new \DomainException(
                'Pinjaman aktif nasabah ada di cabang ' . self::namaCabang($aktif->id_cabang)
                . '. Top up hanya bisa dilakukan di cabang tersebut.'
            );
        }

        self::pastikanTidakAdaPengajuanBerjalan($idNasabah, $abaikanPengajuan);
    }

    /**
     * Saat persetujuan atau pencairan: periksa ulang karena keadaan bisa berubah sejak diajukan.
     * @throws \DomainException
     */
    public static function pastikanBisaDilanjutkan(Pengajuan $pengajuan, int $idNasabah): void
    {
        self::kunci($idNasabah);

        $aktif = self::pinjamanAktif($idNasabah);

        if ($pengajuan->jenis === 'topup') {
            if (!$aktif || (int) $aktif->id_cabang !== (int) $pengajuan->id_cabang) {
                throw new \DomainException('Pinjaman lama untuk top up tidak ditemukan di cabang ini.');
            }
        } elseif ($aktif) {
            throw new \DomainException(
                'Nasabah sudah punya pinjaman aktif di cabang ' . self::namaCabang($aktif->id_cabang) . '.'
            );
        }

        // Pengajuan lain milik nasabah yang sama yang sudah disetujui lebih dulu juga menghalangi.
        $lain = self::pengajuanBerjalan($idNasabah, (int) $pengajuan->id_pengajuan)
            ->where('status', 'approv')->first();
        if ($lain && $pengajuan->status !== 'approv') {
            throw new \DomainException(
                'Nasabah punya pengajuan lain yang sudah disetujui di cabang ' . self::namaCabang($lain->id_cabang) . '.'
            );
        }
    }

    // ------------------------------------------------------------------

    private static function kunci(int $idNasabah): void
    {
        Nasabah::lockForUpdate()->find($idNasabah);
    }

    private static function pinjamanAktif(int $idNasabah)
    {
        return Pinjaman::withoutGlobalScopes()
            ->where('id_nasabah', $idNasabah)
            ->where('status', 'aktif')
            ->first();
    }

    private static function pengajuanBerjalan(int $idNasabah, ?int $abaikan)
    {
        $rekening = Rekening::where('id_nasabah', $idNasabah)->pluck('id_rekening')->all();
        $q = Pengajuan::withoutGlobalScopes()->whereIn('id_rekening', $rekening ?: [0])->whereIn('status', self::STATUS_BERJALAN);
        if ($abaikan) {
            $q->where('id_pengajuan', '<>', $abaikan);
        }
        return $q;
    }

    private static function pastikanTidakAdaPengajuanBerjalan(int $idNasabah, ?int $abaikan): void
    {
        $p = self::pengajuanBerjalan($idNasabah, $abaikan)->first();
        if ($p) {
            throw new \DomainException(
                'Nasabah masih punya pengajuan yang belum selesai di cabang ' . self::namaCabang($p->id_cabang)
                . ' (status: ' . $p->status . ').'
            );
        }
    }

    private static function namaCabang($idCabang): string
    {
        return (string) (Cabang::where('id_cabang', $idCabang)->value('nama') ?? 'lain');
    }
}
