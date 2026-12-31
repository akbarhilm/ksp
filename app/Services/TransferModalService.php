<?php

namespace App\Services;

use App\Helpers\JurnalHelper;
use App\Models\Akun;
use App\Models\Cabang;
use App\Models\Jurnal;
use App\Models\TransferModal;
use Illuminate\Support\Facades\DB;

/**
 * Transfer modal dari Pusat ke Cabang (satu-satunya transaksi antar cabang).
 *
 *   Pusat : Dr Rekening Antar Kantor - Aktiva (190)  /  Cr Kas atau Bank
 *   Cabang: Dr Kas atau Bank                         /  Cr Rekening Antar Kantor - Pasiva (290)
 *
 * Kedua sisi memakai satu nomor jurnal. Di laporan konsolidasi akun 190 dan 290 saling meniadakan.
 * Tanggal boleh mundur (untuk mencatat modal yang sebenarnya sudah dikirim).
 */
class TransferModalService
{
    const KODE_RAK_AKTIVA = '190';
    const KODE_RAK_PASIVA = '290';
    const AKUN_KAS  = 1;
    const AKUN_BANK = 5;

    /** @throws \DomainException pesan aman ditampilkan ke pengguna */
    public static function simpan(array $in, $userId): TransferModal
    {
        return DB::transaction(function () use ($in, $userId) {
            $d = self::normalisasi($in);

            $asal = Cabang::where('jenis', 'pusat')->first();
            if (!$asal) {
                throw new \DomainException('Cabang pusat belum ditetapkan di Data Cabang.');
            }
            $tujuan = Cabang::where('status', 'aktif')->where('jenis', 'cabang')
                ->where('id_cabang', $d['id_cabang_tujuan'])->first();
            if (!$tujuan) {
                throw new \DomainException('Cabang tujuan tidak valid atau tidak aktif.');
            }

            self::pastikanValid($d);

            $rakAktiva = Akun::where('kode_akun', self::KODE_RAK_AKTIVA)->where('status', 'aktif')->value('id_akun');
            $rakPasiva = Akun::where('kode_akun', self::KODE_RAK_PASIVA)->where('status', 'aktif')->value('id_akun');
            if (!$rakAktiva || !$rakPasiva) {
                throw new \DomainException('Akun Rekening Antar Kantor (190 dan 290) belum dibuat. Jalankan database/sql/tahap3b.sql.');
            }

            $no   = JurnalHelper::noJurnal();
            $ket  = $d['keterangan'] !== '' ? ' - ' . $d['keterangan'] : '';
            $j    = $d['jumlah'];
            $cA   = (int) $asal->id_cabang;
            $cT   = (int) $tujuan->id_cabang;

            JurnalService::post($no, $d['tanggal'], [
                ['kunci' => 'rak_aktiva', 'id_akun' => $rakAktiva,        'id_cabang' => $cA, 'debet' => $j, 'kredit' => 0,
                 'keterangan' => 'Transfer modal ke ' . $tujuan->nama . $ket],
                ['kunci' => 'sumber',     'id_akun' => $d['akun_asal'],   'id_cabang' => $cA, 'debet' => 0,  'kredit' => $j,
                 'keterangan' => 'Transfer modal ke ' . $tujuan->nama . $ket],
                ['kunci' => 'tujuan',     'id_akun' => $d['akun_tujuan'], 'id_cabang' => $cT, 'debet' => $j, 'kredit' => 0,
                 'keterangan' => 'Terima modal dari ' . $asal->nama . $ket],
                ['kunci' => 'rak_pasiva', 'id_akun' => $rakPasiva,        'id_cabang' => $cT, 'debet' => 0,  'kredit' => $j,
                 'keterangan' => 'Terima modal dari ' . $asal->nama . $ket],
            ], $userId, null, $cA);

            return TransferModal::create([
                'no_jurnal'        => $no,
                'tanggal'          => $d['tanggal'],
                'id_cabang_asal'   => $cA,
                'id_cabang_tujuan' => $cT,
                'jumlah'           => $j,
                'akun_asal'        => $d['akun_asal'],
                'akun_tujuan'      => $d['akun_tujuan'],
                'keterangan'       => $d['keterangan'] !== '' ? $d['keterangan'] : null,
                'id_entry'         => $userId,
            ]);
        }, 3);
    }

    /** Hapus transfer beserta kedua sisi jurnalnya. */
    public static function hapus(int $idTransfer): void
    {
        DB::transaction(function () use ($idTransfer) {
            $t = TransferModal::lockForUpdate()->findOrFail($idTransfer);
            // Jurnal ada di dua cabang, jadi dibaca lintas cabang.
            Jurnal::withoutGlobalScopes()->where('no_jurnal', $t->no_jurnal)->delete();
            $t->delete();
        }, 3);
    }

    // ------------------------------------------------------------------

    public static function normalisasi(array $in): array
    {
        return [
            'tanggal'          => (string) ($in['tanggal'] ?? ''),
            'id_cabang_tujuan' => (int) ($in['id_cabang_tujuan'] ?? 0),
            'jumlah'           => AngsuranHitung::angka($in['jumlah'] ?? 0),
            'akun_asal'        => (int) ($in['akun_asal'] ?? 0),
            'akun_tujuan'      => (int) ($in['akun_tujuan'] ?? 0),
            'keterangan'       => trim((string) ($in['keterangan'] ?? '')),
        ];
    }

    private static function pastikanValid(array $d): void
    {
        $salah = [];
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d['tanggal'], $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $salah[] = 'Tanggal tidak valid.';
        }
        if ($d['jumlah'] < 1) {
            $salah[] = 'Jumlah transfer harus lebih dari nol.';
        }
        if (!in_array($d['akun_asal'], [self::AKUN_KAS, self::AKUN_BANK], true)
            || !in_array($d['akun_tujuan'], [self::AKUN_KAS, self::AKUN_BANK], true)) {
            $salah[] = 'Sumber dan tujuan harus Kas atau Bank.';
        }
        if (strlen($d['keterangan']) > 200) {
            $salah[] = 'Keterangan maksimal 200 karakter.';
        }
        if ($salah) {
            throw new \DomainException(implode(' ', $salah));
        }
    }
}
