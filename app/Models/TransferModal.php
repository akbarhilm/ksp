<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Transfer modal antar kantor. Tidak dibatasi per cabang karena melibatkan dua cabang sekaligus. */
class TransferModal extends Model
{
    protected $table = 'tmtransfer_modal';
    protected $primaryKey = 'id_transfer';
    protected $fillable = ['no_jurnal', 'tanggal', 'id_cabang_asal', 'id_cabang_tujuan', 'jumlah',
                           'akun_asal', 'akun_tujuan', 'keterangan', 'id_entry'];

    public function asal()
    {
        return $this->belongsTo(Cabang::class, 'id_cabang_asal', 'id_cabang');
    }

    public function tujuan()
    {
        return $this->belongsTo(Cabang::class, 'id_cabang_tujuan', 'id_cabang');
    }
}
