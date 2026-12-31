<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Models\Bunga;
use App\Models\Nasabah;
use App\Models\Rekening;
use Yajra\DataTables\Facades\DataTables;

class RekeningController extends Controller
{
    //

    public function index(){
         $nasabah = Nasabah::paginate(10);
        
        return view('rekening.index', compact('nasabah'));

    }

    public function datatableindexrekening(Request $request)
{
    if($request->ajax()){
    $query = Nasabah::select([
        'id_nasabah',
        'nik',
        'nama',
        'alamat',
        'tgl_lahir',
        'no_telp',
    ]);
     if ($request->filled('id_nasabah')) {
            $query->where('id_nasabah', $request->id_nasabah);
        }

        // filter nama
        if ($request->filled('nama')) {
            $query->where('nama','like','%'.$request->nama.'%');
            }
    
    $query->orderBy('id_nasabah','desc');

    return DataTables::of($query)
        ->addIndexColumn()
        ->editColumn('id_nasabah', function ($row) {
            return str_pad($row->id_nasabah, 5, '0', STR_PAD_LEFT);
        })
        ->addColumn('aksi', function ($row) {
             $user = auth()->user();
            $create = route('rekening.create', ['id_nasabah' => $row->id_nasabah]);
            $edit = route('rekening.edit', $row->id_nasabah);
            $btnEdit = '';

 if (!$user || $user->role != 'kepalaadmin') {
        $btnEdit = '<a href="'.$edit.'" class="btn  btn-sm btn-success btn-link" title="edit">
                    <i class="material-icons">edit</i>
                </a>';
 }
            return $btnEdit;
        })
        ->rawColumns(['aksi'])
        ->make(true);
    }
    return view('rekening.index');
}

    public function cari(Request $request)
    {
        if($request->get('param')){
            $query = $request->get('param');
        $nasabah = Nasabah::where('nik','=',$request->get('param'))->orWhere('nama','like',"{$query}%")->orWhere('id_nasabah','=',ltrim($request->get('param'),'0'))->paginate(5);
    }
        else{
            $nasabah = Nasabah::paginate(10);
        }
        return view('rekening.index', compact('nasabah'));
    }

     public function create(Request $request)
    {
        $nasabah = Session()->get('nasabah')? Session()->get('nasabah') : Nasabah::find($request->get('id_nasabah'));
        $bunga = Bunga::all();
        return view('rekening.create', compact('nasabah','bunga'));
        
    }

     public function store(Request $request)
    {
        return DB::transaction(function () use ($request) {
        //return view('nasabah.create');
         $request->validate([
            
            'id_nasabah' => 'required',
            'no_rekening'=>'required',
            'no_tabungan'=>'required',
            'id_bunga' => 'required',
            'kode_insentif' => 'required',
            'jenis_rekening'=> 'required',
            'jenis_jaminan' => 'required',
            'kode_resort' => 'required',
            'tabungan_wajib' => 'required',
            'tabungan_rutin' => 'required',
            
        ]);
        //$request->request->get('tabungan_wajib');
        //$request->request->get('tabungan_rutin');
        $request->request->add(['id_entry' => auth()->user()->id]);
       Rekening::create($request->all());
        //  flash()
        //     ->success('Data Nasabah berhasil disimpan');
        //return view('rekening.create',compact('nasabah'));
        return redirect()->route('rekening.index')->with('success', 'Rekening Nasabah berhasil.');
    
        }, 3);
    }

     public function edit($id)
    {
        $nasabah = Nasabah::find($id);
        $rekening = Rekening::where('id_nasabah',$id)->get();
        $bunga = Bunga::all();
        return view('rekening.edit', compact('nasabah','rekening','bunga'));
    }

    public function aktifrekening(Request $request){
        Rekening::find($request->get('id_rekening'))->update(['status'=>'aktif']);
        return redirect()->back()->with('success','rekening telah aktif');
    }
}
