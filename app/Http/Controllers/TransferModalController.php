<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Jurnal;
use App\Models\TransferModal;
use App\Services\TransferModalService;
use App\Support\CabangAktif;
use Illuminate\Http\Request;

class TransferModalController extends Controller
{
    public function index()
    {
        $aktif = CabangAktif::id();

        $query = TransferModal::with('asal', 'tujuan')->orderBy('tanggal', 'desc')->orderBy('id_transfer', 'desc');
        if ($aktif !== null) {
            $query->where(function ($w) use ($aktif) {
                $w->where('id_cabang_asal', $aktif)->orWhere('id_cabang_tujuan', $aktif);
            });
        }
        $data = $query->limit(300)->get();

        $pusat      = Cabang::where('jenis', 'pusat')->first();
        $tujuanList = Cabang::aktif()->where('jenis', 'cabang')->orderBy('id_cabang')->get();
        $bolehInput = $this->bolehInput();

        // Saldo kas dan bank Pusat saat ini (sebagai bahan pertimbangan).
        $saldo = [];
        if ($pusat) {
            $saldo = Jurnal::withoutGlobalScopes()
                ->where('id_cabang', $pusat->id_cabang)->whereIn('id_akun', [1, 5])
                ->selectRaw('id_akun, SUM(v_debet - v_kredit) AS saldo')->groupBy('id_akun')
                ->pluck('saldo', 'id_akun')->all();
        }

        return view('transfer.index', compact('data', 'pusat', 'tujuanList', 'bolehInput', 'saldo'));
    }

    public function store(Request $request)
    {
        if (!$this->bolehInput()) {
            abort(403, 'Transfer modal hanya bisa dicatat oleh pimpinan Pusat atau superadmin.');
        }

        try {
            TransferModalService::simpan($request->all(), auth()->id());
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('error', 'Transfer gagal disimpan dan dibatalkan. Tidak ada data yang tersimpan.');
        }

        return redirect()->route('transfer.index')->with('success', 'Transfer modal berhasil dicatat.');
    }

    public function destroy($id)
    {
        try {
            TransferModalService::hapus((int) $id);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            abort(404);
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Transfer gagal dihapus. Tidak ada data yang berubah.');
        }

        return redirect()->route('transfer.index')->with('success', 'Transfer modal dihapus beserta jurnalnya.');
    }

    /** Superadmin, atau pimpinan (kepalaadmin) cabang Pusat. */
    private function bolehInput(): bool
    {
        $u = auth()->user();
        if ($u->role === 'superadmin') {
            return true;
        }
        return $u->role === 'kepalaadmin' && optional($u->cabang)->jenis === 'pusat';
    }
}
