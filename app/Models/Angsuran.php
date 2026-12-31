<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BerdasarkanCabang;

class Angsuran extends Model
{
    use BerdasarkanCabang;

     protected $table = 'tmpembayaran';
     protected $primaryKey = 'id_pembayaran';
    protected $fillable = ['id_pinjaman', 'no_jurnal','id_jurnal','tanggal', 'total_bayar', 'bayar_bunga', 'bayar_pokok','cicilan_ke','id_entry','metode','bayar_denda','bayar_pembulatan','simpanan_pokok','simpanan'];

    public function pinjaman() {
        return $this->belongsTo(Pinjaman::class, 'id_pinjaman');
    }
     public function entry(){
        return $this->belongsTo(User::class,'id_entry','id');
    }
}
