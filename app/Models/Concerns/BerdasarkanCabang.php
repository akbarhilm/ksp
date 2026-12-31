<?php

namespace App\Models\Concerns;

use App\Support\CabangAktif;
use Illuminate\Database\Eloquent\Builder;

/**
 * Data model ini dipisahkan per cabang:
 *  - setiap query otomatis dibatasi ke cabang aktif pengguna (superadmin: cabang pilihan/semua);
 *  - data baru yang dibuat pengguna otomatis memakai cabang aktif.
 * Untuk melihat lintas cabang pakai ::withoutGlobalScopes() (hanya untuk lock pinjaman, laporan konsolidasi).
 * id_cabang sengaja TIDAK ada di $fillable supaya tidak bisa dipalsukan lewat form.
 */
trait BerdasarkanCabang
{
    protected static function bootBerdasarkanCabang(): void
    {
        static::addGlobalScope('cabang', function (Builder $builder) {
            $id = CabangAktif::id();
            if ($id !== null) {
                $builder->where($builder->getModel()->getTable() . '.id_cabang', $id);
            }
        });

        static::creating(function ($model) {
            // Tanpa login (cron) dibiarkan: kolom memakai nilai bawaan database (1 = Pusat).
            if ($model->id_cabang === null && CabangAktif::login()) {
                $model->id_cabang = CabangAktif::untukTulis();
            }
        });
    }

    /** Simpan dengan cabang yang ditentukan eksplisit (untuk service/proses terjadwal). */
    public static function buatUntukCabang(array $data, int $idCabang)
    {
        $m = new static($data);
        $m->id_cabang = $idCabang;
        $m->save();
        return $m;
    }
}
