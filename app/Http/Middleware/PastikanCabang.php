<?php

namespace App\Http\Middleware;

use App\Support\CabangAktif;
use Closure;
use Illuminate\Http\Request;

/**
 * Superadmin yang sedang melihat "Semua cabang" boleh membaca, tetapi untuk menyimpan/mengubah
 * transaksi harus memilih satu cabang dulu (supaya data masuk ke cabang yang benar).
 * Data referensi (user, bunga, akun, cabang), backup, dan sign out tidak butuh cabang.
 */
class PastikanCabang
{
    private const BEBAS = ['cabang.', 'transfer.', 'users.', 'bunga.', 'akun.', 'backup.', 'logout', 'profile'];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && $user->role === 'superadmin'
            && !$request->isMethodSafe()
            && CabangAktif::id() === null) {
            $nama = (string) optional($request->route())->getName();
            foreach (self::BEBAS as $awal) {
                if ($nama === '' || str_starts_with($nama, $awal)) {
                    return $next($request);
                }
            }
            return back()->withInput()->with('error', 'Pilih satu cabang dulu (pilihan cabang di bagian atas layar) sebelum menyimpan data.');
        }

        return $next($request);
    }
}
