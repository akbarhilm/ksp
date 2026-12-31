<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cabang extends Model
{
    protected $table = 'trcabang';
    protected $primaryKey = 'id_cabang';
    protected $fillable = ['kode', 'nama', 'alamat', 'jenis', 'status'];

    public function scopeAktif($q)
    {
        return $q->where('status', 'aktif');
    }
}
