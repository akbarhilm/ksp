<?php

namespace App\Http\Controllers;

use App\Models\Angsuran;
use App\Models\Pinjaman;
use App\Services\AngsuranService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;

class AngsuranController extends Controller
{
    public function index($id_pinjaman)
    {
        $pinjaman = Pinjaman::with('pengajuan', 'nasabah')->where('id_pinjaman', $id_pinjaman)->firstOrFail();
        $history = Angsuran::where('id_pinjaman', $id_pinjaman)
            ->orderBy('cicilan_ke', 'desc')
            ->get();

        return view('angsuran.index', compact('pinjaman', 'history'));
    }

    public function edit($id)
    {
        $angsuran = Angsuran::findOrFail($id);
        $pinjaman = Pinjaman::findOrFail($angsuran->id_pinjaman);
        return view('angsuran.edit', compact('angsuran', 'pinjaman'));
    }

    public function store(Request $request, $id_pinjaman)
    {
        try {
            AngsuranService::simpan((int) $id_pinjaman, $request->all(), auth()->id());
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (ModelNotFoundException $e) {
            abort(404);   // pinjaman/pembayaran milik cabang lain tidak terlihat
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('error', 'Pembayaran gagal disimpan dan dibatalkan. Tidak ada data yang tersimpan.');
        }

        return redirect()->route('pinjaman.index')->with('success', 'Angsuran berhasil dicatat!');
    }

    public function update(Request $request, $id)
    {
        try {
            $a = AngsuranService::ubah((int) $id, [
                'pokok'      => $request->bayar_pokok,
                'bunga'      => $request->bayar_bunga,
                'denda'      => $request->bayar_denda,
                'simpanan'   => $request->simpanan,
                'pembulatan' => $request->bayar_pembulatan,
                'metode'     => $request->metode,
                'tanggal'    => $request->tanggal,
                'cicilan_ke' => $request->cicilan_ke,
            ]);
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (ModelNotFoundException $e) {
            abort(404);   // pinjaman/pembayaran milik cabang lain tidak terlihat
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('error', 'Perubahan gagal disimpan dan dibatalkan. Tidak ada data yang berubah.');
        }

        return redirect()->route('angsuran.index', $a->id_pinjaman)->with('success', 'Angsuran Berhasil Di Edit');
    }

    public function destroy($id)
    {
        try {
            $idPinjaman = AngsuranService::hapus((int) $id);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (ModelNotFoundException $e) {
            abort(404);   // pinjaman/pembayaran milik cabang lain tidak terlihat
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Penghapusan gagal dan dibatalkan. Tidak ada data yang berubah.');
        }

        return redirect()->route('angsuran.index', $idPinjaman)->with('success', 'Angsuran Berhasil Di Hapus');
    }
}
