<?php

namespace App\Support;

/**
 * Cabang yang sedang dipakai untuk membaca/menulis data.
 *  - admin / kepalaadmin : selalu cabang miliknya (users.id_cabang).
 *  - superadmin          : cabang yang dipilih di bagian atas layar; kosong = semua cabang.
 *  - tanpa login (cron)  : tidak ada pembatasan (null); proses terjadwal menentukan cabang sendiri.
 */
class CabangAktif
{
    /** Pengganti penentu cabang (dipakai pengujian). */
    public static $resolver = null;

    /** @return int|null null = semua cabang / tanpa pembatasan */
    public static function id(): ?int
    {
        if (self::$resolver) {
            return (self::$resolver)();
        }

        $user = auth()->user();
        if (!$user) {
            return null;
        }

        if ($user->role === 'superadmin') {
            $dipilih = session('cabang_aktif');
            return $dipilih ? (int) $dipilih : null;
        }

        return $user->id_cabang ? (int) $user->id_cabang : 1;
    }

    /** Cabang untuk menyimpan data baru. @throws \DomainException bila superadmin belum memilih cabang */
    public static function untukTulis(): int
    {
        $id = self::id();
        if ($id === null) {
            throw new \DomainException('Pilih cabang terlebih dahulu (pilihan cabang di bagian atas layar).');
        }
        return $id;
    }

    public static function login(): bool
    {
        return self::$resolver ? true : auth()->check();
    }
}
