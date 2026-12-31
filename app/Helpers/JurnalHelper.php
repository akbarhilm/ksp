<?php

namespace App\Helpers;

use Carbon\Carbon;
use DB;
use Illuminate\Database\QueryException;

class JurnalHelper
{
    /**
     * Nomor jurnal: yymmdd + 6 digit urutan (format tidak berubah).
     *
     * Urutan diambil dari tabel tmjurnal_seq dengan kenaikan atomik, sehingga dua
     * proses yang berjalan bersamaan tidak pernah mendapat nomor yang sama.
     * Bila dipanggil di dalam DB::transaction, baris penghitung hari itu terkunci
     * sampai transaksi selesai (transaksi yang dibatalkan tidak meninggalkan lubang).
     */
    public static function noJurnal()
    {
        $today = Carbon::now()->format('ymd');

        try {
            return $today . str_pad(self::urutanBerikutnya($today), 6, '0', STR_PAD_LEFT);
        } catch (QueryException $e) {
            // Tabel tmjurnal_seq belum dibuat (database/sql/tahap2.sql belum dijalankan):
            // pakai cara lama supaya aplikasi tetap jalan, dan catat peringatannya.
            if ($e->getCode() === '42S02') {
                report($e);
                return $today . str_pad(self::urutanCaraLama($today), 6, '0', STR_PAD_LEFT);
            }
            throw $e;
        }
    }

    private static function urutanBerikutnya(string $today): int
    {
        // UPDATE langsung mengunci baris hari ini secara eksklusif, jadi proses yang bersamaan
        // antre satu per satu (INSERT ... ON DUPLICATE KEY UPDATE justru bisa saling buntu).
        $naik = fn () => DB::update(
            'UPDATE tmjurnal_seq SET terakhir = LAST_INSERT_ID(terakhir + 1) WHERE tanggal = ?',
            [$today]
        );

        if ($naik() === 0) {
            // Pertama kali hari ini: buat baris, dimulai dari nomor tertinggi yang sudah ada.
            DB::statement(
                'INSERT IGNORE INTO tmjurnal_seq (tanggal, terakhir) VALUES (?, ?)',
                [$today, self::urutanCaraLama($today) - 1]
            );
            $naik();
        }

        return (int) DB::selectOne('SELECT LAST_INSERT_ID() AS n')->n;
    }

    /** Nomor urut berikutnya menurut isi tmjurnal (hanya nomor 12 digit). */
    private static function urutanCaraLama(string $today): int
    {
        $max = DB::table('tmjurnal')
            ->where('no_jurnal', 'like', $today . '%')
            ->whereRaw('CHAR_LENGTH(no_jurnal) = 12')
            ->max(DB::raw('CAST(SUBSTRING(no_jurnal, 7) AS UNSIGNED)'));

        return ((int) $max) + 1;
    }
}
