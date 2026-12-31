<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CabangController extends Controller
{
    public function index()
    {
        $data = Cabang::orderBy('id_cabang')->get();
        return view('referensi.cabang.index', compact('data'));
    }

    public function store(Request $request)
    {
        $request->merge(['kode' => strtoupper(trim((string) $request->kode))]);
        $v = $request->validate([
            'kode'   => ['required', 'string', 'max:10', 'alpha_num', 'unique:trcabang,kode'],
            'nama'   => ['required', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:255'],
        ]);

        Cabang::create($v + ['jenis' => 'cabang', 'status' => 'aktif']);

        return redirect()->route('cabang.index')->with('success', 'Cabang berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $cabang = Cabang::findOrFail($id);
        return view('referensi.cabang.edit', compact('cabang'));
    }

    public function update(Request $request, $id)
    {
        $cabang = Cabang::findOrFail($id);
        $request->merge(['kode' => strtoupper(trim((string) $request->kode))]);
        $v = $request->validate([
            'kode'   => ['required', 'string', 'max:10', 'alpha_num', Rule::unique('trcabang', 'kode')->ignore($cabang->id_cabang, 'id_cabang')],
            'nama'   => ['required', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ]);

        if ($cabang->jenis === 'pusat') {
            $v['status'] = 'aktif';   // pusat tidak boleh dinonaktifkan
        }
        $cabang->update($v);

        return redirect()->route('cabang.index')->with('success', 'Cabang berhasil diperbarui.');
    }

    /** Superadmin memilih cabang yang dilihat/dipakai ('' = semua cabang). */
    public function pilih(Request $request)
    {
        if ($request->user()->role !== 'superadmin') {
            abort(403);
        }

        $id = $request->input('id_cabang');
        if ($id === null || $id === '') {
            session()->forget('cabang_aktif');
        } else {
            $cabang = Cabang::aktif()->findOrFail((int) $id);
            session(['cabang_aktif' => $cabang->id_cabang]);
        }

        return back();
    }
}
