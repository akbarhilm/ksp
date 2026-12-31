<?php
namespace App\Http\Controllers;

use App\Models\Pinjaman;
use App\Models\Pengajuan;

use App\Models\Nasabah;
use Illuminate\Http\Request;
 use Yajra\DataTables\Facades\DataTables;

class PinjamanController extends Controller
{

public function index(Request $request)
{
    if ($request->ajax()) {

        // Status yang ditampilkan: aktif (bawaan), lunas, atau semua.
        $status = in_array($request->input('status'), ['lunas', 'semua'], true) ? $request->input('status') : 'aktif';

        $query = Pinjaman::with('nasabah','pengajuan');
        if ($status !== 'semua') {
            $query->where('status', $status);
        }

        // filter id nasabah
        if ($request->filled('id_nasabah')) {
            $query->where('id_nasabah', $request->id_nasabah);
        }

        // filter nama
        if ($request->filled('nama')) {
            $query->whereHas('nasabah', function($q) use ($request){
                $q->where('nama','like','%'.$request->nama.'%');
            });
        }
        // Daftar aktif tetap urut lama; lunas/semua menampilkan yang terbaru dulu.
        $query->orderBy('id_pinjaman', $status === 'aktif' ? 'asc' : 'desc');

        return DataTables::of($query)

            ->addColumn('nasabah', function($p){
                return str_pad($p->id_nasabah,5,'0',STR_PAD_LEFT).' / '.($p->nasabah->nama ?? '-');
            })

            ->addColumn('resort', function($p){
                return $p->nasabah->kode_resort ?? '-';
            })
            ->addColumn('tgl_cair', function($p){
                return $p->pengajuan->tanggal_pencairan ?? '-';
            })

            ->addColumn('pinjaman', function($p){
                return number_format($p->total_pinjaman,0);
            })

            ->addColumn('sisa_pokok', function($p){
                return number_format($p->sisa_pokok,0);
            })

            ->addColumn('sisa_bunga', function($p){
                return number_format($p->sisa_bunga,0);
            })

            ->addColumn('status', function($p){

    if ($p->status === 'lunas') {
        return '<span class="badge bg-success">Lunas</span>';
    }

    //$info = \App\Helpers\PinjamanHelper::statusJatuhTempo($p->id_pinjaman);
    $denda = \App\Helpers\PinjamanHelper::hitungDenda($p->id_pinjaman);

    // Tooltip jika ada
    $tooltip = '';
    if ($denda['kurang']!=0) {
        $tooltip = 'data-bs-toggle="tooltip" title="'.$denda['kurang'].'"';
    }

    return '
        <span class="badge bg-'.$denda['statusBadge'].'" '.$tooltip.'>
            '.$denda['status'].'
        </span>
        <span class="badge bg-'.$denda['kolekBadge'].'">
            '.$denda['kolek'].'
        </span>
       
    ';
})


            ->addColumn('denda', function($p){
                if ($p->status === 'lunas') {
                    return 'Rp 0';
                }
                $denda = \App\Helpers\PinjamanHelper::hitungDenda($p->id_pinjaman);
                return 'Rp '.number_format($denda['denda'],0,",",".");
            })

            ->addColumn('aksi', function($p){
                $url = route('angsuran.index',$p->id_pinjaman);
                if ($p->status === 'lunas') {
                    return '<a href="'.$url.'" class="btn btn-sm btn-secondary">Riwayat</a>';
                }
                return '<a href="'.$url.'" class="btn btn-sm btn-info">Bayar</a>';
            })

            ->rawColumns(['status','aksi'])
            ->make(true);
    }

    return view('pinjaman.index');
}


}
