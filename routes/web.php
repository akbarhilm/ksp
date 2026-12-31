<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TabunganController;
use App\Http\Controllers\DepositoController;
use App\Http\Controllers\PinjamanController;
use App\Http\Controllers\NasabahController;
use App\Http\Controllers\RekeningController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PengajuanController;
use App\Http\Controllers\NeracaController;
use App\Http\Controllers\JurnalController;
use App\Http\Controllers\LabarugiController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AngsuranController;
use App\Http\Controllers\BungaController;
use App\Http\Controllers\CabangController;
use App\Http\Controllers\TransferModalController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SessionsController;
use App\Http\Controllers\TransaksiHarianController;
use App\Http\Controllers\TutupBukuController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CetakPdfController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\ReportFileController;
use App\Models\User;
use Mpdf\Mpdf;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Halaman tamu (belum login)
|--------------------------------------------------------------------------
| Pendaftaran publik (sign-up) dan reset password lewat email DIHAPUS:
| tabel users tidak punya kolom email, dan akun hanya dibuat oleh admin.
*/
Route::get('sign-in', [SessionsController::class, 'create'])->middleware('guest')->name('login');
Route::post('sign-in', [SessionsController::class, 'store'])->middleware(['guest', 'throttle:10,1']);
Route::post('sign-out', [SessionsController::class, 'destroy'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Semua halaman di bawah ini WAJIB login
|--------------------------------------------------------------------------
| Urutan penting: route spesifik (datatables, cetak, dst.) harus
| didaftarkan SEBELUM Route::resource() agar tidak tertangkap {parameter}.
*/
Route::middleware(['auth', 'cabang.tulis'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ---- Cetak / PDF ----
    Route::get('/perjanjian/cetak/{id}', [CetakPdfController::class, 'cetakPerjanjian'])->name('cetak.perjanjian');
    Route::get('/pencairan/riwayat/{id}/pdf', [CetakPdfController::class, 'cetakRiwayat'])->name('cetak.angsuran');
    Route::get('/pencairan/cetak/{id}', [CetakPdfController::class, 'cetakPencairan'])->name('cetak.pencairan');
    Route::get('/jaminan/cetak/{id}', [CetakPdfController::class, 'cetakJaminan'])->name('cetak.jaminan');
    Route::get('/laporan/labarugi/pdf', [LabarugiController::class, 'labaRugiPdf']);
    Route::get('/laporan/neraca/pdf', [NeracaController::class, 'neracaPdf']);
    Route::get('/laporan/angsuranhari/pdf', [TransaksiHarianController::class, 'cetakAngsuran'])->name('cetak.angsuran.harian');
    Route::get('/laporan/simpanhari/pdf', [TransaksiHarianController::class, 'cetakSimpan'])->name('cetak.simpan.harian');

    Route::get('/pdf/sphutang/{id}', function($id){
        $data = session('pdf_data_'.$id);
        if(!$data) abort(404);
        
        // $pdf = PDF::loadView('pdf.sphutang', ['data'=>$data])
        //     ->setPaper('a4')
        //     ->setOption('enable-local-file-access', true)
        //     ->setOption('no-stop-slow-scripts', true)
        //     ->setOption('disable-smart-shrinking', false);
    	
        //  return $pdf->download('Surat_Pernyataan_Hutang.pdf');
    	$user = User::where('jabatan','Pimpinan')->first();
    	$html = view('pdf.sphutang', ['data'=>$data,'user'=>$user])->render();
    
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-P',
            'margin_top' => 10,
            'margin_bottom' => 20,
            'margin_left' => 10,
            'margin_right' => 10,
            'default_font' => 'dejavusans'
        ]);
    $mpdf->SetFooter('Halaman {PAGENO} dari {nbpg}');
        $mpdf->WriteHTML($html);
    
        return response($mpdf->Output(
            'SPK.pdf',
            'I'
        ))->header('Content-Type', 'application/pdf');
    })->name('pdf.sphutang.download');

    // ---- Pengajuan / pencairan ----
    Route::get('/pinjaman', [PinjamanController::class, 'index'])->name('pinjaman.index');
    Route::get('/pengajuan/cair/{id}', [PengajuanController::class, 'cair'])->name('pengajuan.cair');
    Route::get('/pengajuan/detail/pencairan/{id}', [PengajuanController::class, 'detailPencairan'])->name('pengajuan.detail.pencairan');
    Route::get('/pengajuan/topup', [PengajuanController::class, 'topup'])->name('pengajuan.topup');
    Route::post('/pengajuan/topup/store', [PengajuanController::class, 'storeTopup'])->name('pengajuan.topup.store');
    Route::get('/pengajuan/pencairan', [PengajuanController::class, 'pencairan'])->name('pengajuan.pencairan');
    Route::get('/pengajuan/datatables', [PengajuanController::class, 'datatables'])->name('pengajuan.datatables');

    // ---- Tabungan / deposito / rekening / nasabah ----
    Route::get('/deposito/lihat', [DepositoController::class, 'lihat'])->name('deposito.lihat');
    Route::get('/deposito/cari', [DepositoController::class, 'cari'])->name('deposito.cari');
    Route::get('/tabungan/lihat', [TabunganController::class, 'lihat'])->name('tabungan.lihat');
    Route::get('/rekening/cari', [RekeningController::class, 'cari'])->name('rekening.cari');
    Route::get('/rekening/aktif', [RekeningController::class, 'aktifrekening'])->name('rekening.aktif');
    Route::get('/nasabah/cari', [NasabahController::class, 'cari'])->name('nasabah.cari');
    Route::get('/tabungan/cari', [TabunganController::class, 'cari'])->name('tabungan.cari');
    Route::get('/tabungan/penairkan', [TabunganController::class, 'penarikan'])->name('tabungan.penarikan');
    Route::post('/tabungan/penarikan/store', [TabunganController::class, 'penarikanStore'])->name('tabungan.penarikan.store');
    Route::get('/deposito/penairkan', [DepositoController::class, 'penarikan'])->name('deposito.penarikan');
    Route::post('/deposito/penarikan/store', [DepositoController::class, 'penarikanStore'])->name('deposito.penarikan.store');
    Route::get('/nasabah/datatables', [NasabahController::class, 'datatables'])->name('nasabah.datatables');
    Route::get('/nasabah/datatablesindex', [NasabahController::class, 'datatableindex'])->name('nasabah.datatablesindex');
    Route::get('/history/datatablesindex', [HistoryController::class, 'datatableindex'])->name('history.datatablesindex');
    Route::get('/rekening/datatablesindexrekning', [RekeningController::class, 'datatableindexrekening'])->name('rekening.datatablesindexrekening');
    Route::get('/tabungan/datatablestabungan', [TabunganController::class, 'datatablestabungan'])->name('tabungan.datatablestabungan');
    Route::get('/deposito/datatablesdeposito', [DepositoController::class, 'datatablesdeposito'])->name('deposito.datatablesdeposito');

    // ---- Jurnal / laporan harian ----
    Route::get('/jurnal/cari', [JurnalController::class, 'cari'])->name('jurnal.cari');
    Route::get('/bukubesar', [JurnalController::class, 'bukuBesar'])->name('bukubesar.index');
    Route::post('/jurnal/double-entry', [JurnalController::class, 'storeDouble'])->name('jurnal.storeDouble');
    Route::get('/transaksi/harian', [TransaksiHarianController::class, 'index'])->name('transaksi.harian');
    Route::get('/transaksi/harian/view', [TransaksiHarianController::class, 'view'])->name('transaksi.harian.view');

    // ---- Angsuran / pelunasan ----
    Route::get('/pinjaman/{id}/angsuran', [AngsuranController::class, 'index'])->name('angsuran.index');
    Route::post('/pinjaman/{id}/angsuran', [AngsuranController::class, 'store'])->name('angsuran.store');
    // Edit/hapus angsuran: hanya superadmin (sama dengan tombol Edit yang hanya tampil untuk superadmin).
    Route::middleware(['role:superadmin'])->group(function () {
        Route::get('/pinjaman/{id}/angsuran/edit', [AngsuranController::class, 'edit'])->name('angsuran.edit');
        Route::put('/pinjaman/{id}/angsuran/update', [AngsuranController::class, 'update'])->name('angsuran.update');
        Route::delete('/pinjaman/{id}/angsuran/delete', [AngsuranController::class, 'destroy'])->name('angsuran.destroy');
    });

    // ---- Laporan & ekspor ----
    Route::get('/buku-besar/export/rekap', [ReportFileController::class, 'exportRekap'])->name('bukubesar.export.rekap');
    Route::get('/buku-besar/export/detail', [ReportFileController::class, 'exportDetail'])->name('bukubesar.export.detail');
    Route::get('/export/jurnal', [ReportFileController::class, 'exportJurnal'])->name('export.jurnal');
    Route::get('/npl', [CetakPdfController::class, 'nplPerResort'])->name('npl.resume');
    Route::get('/bukubesar/rekap', [CetakPdfController::class, 'bukuBesarRekap'])->name('bukubesar.rekap');
    Route::get('/bukubesar/akun', [CetakPdfController::class, 'bukuBesarAkun'])->name('bukubesar.akun');
    Route::get('/cetak/penarikan', [CetakPdfController::class, 'cetakPenarikan'])->name('cetak.penarikan');

    // ---- Cabang: pilihan cabang aktif (superadmin) dan referensi cabang ----
    Route::post('/cabang/pilih', [CabangController::class, 'pilih'])->name('cabang.pilih');
    Route::middleware(['role:superadmin'])->group(function () {
        Route::resource('cabang', CabangController::class)->only(['index', 'store', 'edit', 'update']);
        Route::delete('/transfer-modal/{id}', [TransferModalController::class, 'destroy'])->name('transfer.destroy');
    });

    // ---- Khusus superadmin & kepalaadmin (sama dengan menu sidebar sekarang) ----
    Route::middleware(['role:superadmin,kepalaadmin'])->group(function () {
        Route::get('/pengajuan/approval', [PengajuanController::class, 'approval'])->name('pengajuan.approval');
        Route::post('/pengajuan/approv/', [PengajuanController::class, 'approv'])->name('pengajuan.approv');
        Route::get('/pengajuan/decline/{id}', [PengajuanController::class, 'decline'])->name('pengajuan.decline');

        Route::get('/users/datatableindex', [UserController::class, 'datatableindex'])->name('users.datatableindex');
        Route::get('/transfer-modal', [TransferModalController::class, 'index'])->name('transfer.index');
        Route::post('/transfer-modal', [TransferModalController::class, 'store'])->name('transfer.store');
        Route::resource('users', UserController::class);
        Route::resource('bunga', BungaController::class);
        Route::resource('akun', AkunController::class);

    });

    // ---- Backup & tutup buku (akses semua user login, sama seperti sebelumnya) ----
    Route::get('/backup', [BackupController::class, 'index'])->name('backup.index');
    Route::post('/backup/run', [BackupController::class, 'run'])->name('backup.run');
    Route::get('/backup/download/{file}', [BackupController::class, 'download'])->name('backup.download');
    Route::delete('/backup/delete/{file}', [BackupController::class, 'delete'])->name('backup.delete');
    // Form Tutup Buku di web DIKUNCI (tidak ada route). Tutup buku hanya lewat command artisan/cron.

    // ---- Resource umum (semua user yang login) ----
    Route::resource('tabungan', TabunganController::class);
    Route::resource('deposito', DepositoController::class);
    Route::resource('pinjaman', PinjamanController::class);
    Route::resource('pengajuan', PengajuanController::class);
    Route::resource('nasabah', NasabahController::class);
    Route::resource('rekening', RekeningController::class);
    Route::resource('neraca', NeracaController::class);
    Route::resource('labarugi', LabarugiController::class);
    Route::resource('jurnal', JurnalController::class);
    Route::resource('history', HistoryController::class);

    Route::get('profile', [ProfileController::class, 'create'])->name('profile');
    Route::post('user-profile', [ProfileController::class, 'update']);
});
