<x-layout bodyClass="g-sidenav-show  bg-gray-200">

    <x-navbars.sidebar activePage="angsuran" menuParent="loan"></x-navbars.sidebar>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
        <!-- Navbar -->
        <x-navbars.navs.auth titlePage="Angsuran"></x-navbars.navs.auth>
<div class="container">
    <h2>Pembayaran Angsuran Pinjaman </h2>
    @if(session('success'))
        <div class="alert alert-success text-white">{{ session('success') }}</div>
    @endif

    <div class="card mb-4">
        <div class="card-body">
            <h5>Informasi Pinjaman</h5>
            <p><strong>Anggota:</strong> {{ str_pad($pinjaman->id_nasabah , 5, '0', STR_PAD_LEFT).' / '.$pinjaman->nasabah->nama}}</p>
            <p><strong>Total Pinjaman:</strong> {{ number_format($pinjaman->total_pinjaman,0) }}</p>
            <p><strong>Sisa Pokok:</strong> {{ number_format($pinjaman->sisa_pokok,0) }}</p>
            <p><strong>Sisa Bunga:</strong> {{ number_format($pinjaman->sisa_bunga,0) }}</p>
            <p><strong>Status:</strong> {{ ucfirst($pinjaman->status) }}</p>
            <p><strong>Tenor:</strong> {{ $pinjaman->pengajuan->tenor }}</p>

        </div>
    </div>

    @if($pinjaman->status === 'aktif')
    <!-- Form Pembayaran -->
    <div class="card mb-4">
    <div class="card-body">
        <h5>Input Pembayaran Angsuran</h5>

        {{-- Data dari backend --}}
        @php
            $jumlahPinjaman = $pinjaman->total_pinjaman;
            $sukuBunga = $pinjaman->pengajuan->bunga; // persen
             $tenor = $pinjaman->pengajuan->tenor;    // bulan
        @endphp

        <form action="{{ route('angsuran.store', $pinjaman->id_pinjaman) }}" method="POST">
            @csrf
            <div class='row'>
            <div class="mb-3 col-md-6">
                <label>Total Bayar</label>
                <input type="text" id="total_bayar" name="total_bayar" class="form-control input-jumlah" required readonly>
            </div>

            <div class="mb-3 col-md-6">
                <label>Pokok Dibayar</label>
                <input type="text" name="pokok" id="pokok" class="form-control input-jumlah" onchange="adddenda()"  required>
            </div>
            </div>
            <div class='row'>
            <div class="mb-3 col-md-6">
                <label>Bunga Dibayar</label>
                <input type="text" name="bunga" id="bunga" class="form-control input-jumlah" onchange="adddenda()" required>
            </div>
            <div class="mb-3 col-md-6">
                <label>Denda</label>
                 @php
                                        $denda = \App\Helpers\PinjamanHelper::hitungDenda($pinjaman->id_pinjaman);
                                    @endphp
                <input type="text" name="denda" id="denda" value={{number_format($denda['denda'],0,',','.')}} class="form-control input-jumlah" onchange="adddenda()" >
            </div>
            </div>
            <div class='row'>
             <div class="mb-3 col-md-6">
                <label>Pembulatan <small class="text-muted">(maks Rp 1.000, dicatat sebagai pendapatan)</small></label>
                <input type="text" name="pembulatan" id="pembulatan" value="{{ old('pembulatan', 0) }}" class="form-control input-jumlah" onchange="adddenda()">
            </div>
            <div class="mb-3 col-md-6 d-flex align-items-end">
                <button type="button" class="btn btn-outline-info mb-0" onclick="lunasi()">Lunasi (isi seluruh sisa pokok dan bunga)</button>
            </div>
            </div>
            <div class='row'>
             <div class="mb-3 col-md-6">
                <label>Simpanan Wajib</label>
                <input type="text" name="simpanan" id="simpanan" class="form-control input-jumlah" onchange="adddenda()" required >
            </div>

            <div class="mb-3 col-md-6">
                <label>Tanggal Bayar</label>
                <input type="date" name="tanggal" class="form-control" value="{{ date('Y-m-d') }}" required>
            </div>
            </div>
            <div class='row'>
            <div class="mb-3 col-md-6">
        <label>Metode Pembayaran</label>
        <select name="metode" class="form-control" required>
            <option value="">-- Pilih Metode --</option>
            <option value="ATM">ATM</option>
            <option value="Auto Debit">Auto Debit</option>
            <option value="Cash">Cash</option>
        </select>
            </div>
        <div class="mb-3 col-md-6">
                <label>Cicilan Ke</label>
                <input type="number" name="cicilan_ke" class="form-control" required >
            </div>
    </div>
            
            @php
    // cek apakah sudah ada pembayaran bulan ini
    $bulanIni = date('Y-m');
    $sudahBayarBulanIni = $history->contains(function($h) use ($bulanIni) {
        return date('Y-m', strtotime($h->tanggal)) === $bulanIni;
    });
@endphp
@if(auth()->user()->role != 'kepalaadmin')
            <button type="submit" class="btn btn-info" >Simpan Pembayaran</button>
            @endif
        </form>
    </div>
</div>
    @else
    <div class="alert alert-success text-white">
        Pinjaman ini sudah <strong>lunas</strong>. Pembayaran baru tidak bisa dicatat. Riwayat di bawah masih bisa dikoreksi oleh superadmin (Edit/Hapus).
    </div>
    @endif

    <!-- History Pembayaran -->
    <div class="card">
        <div class="card-body  overflow-auto">
            <h5>History Pembayaran</h5>
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Total Bayar</th>
                        <th>Pokok</th>
                        <th>Bunga</th>
                        <th>Denda</th>
                        <th>Pembulatan</th>
                        <th>Simpanan</th>
                        <th>Keterangan</th>
            @if(auth()->user()->role == 'superadmin')

                        <th>Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                   @php
    $total = 0;
    $pokok = 0;
    $bunga = 0;
    $denda = 0;
    $pembulatan = 0;
    $simpanan = 0;
    $last = null;
@endphp

@forelse($history as $h)

    {{-- JIKA CICILAN BERUBAH, CETAK TOTAL CICILAN SEBELUMNYA --}}
    @if($last !== null && $h->cicilan_ke != $last)
        <tr class="table-warning fw-bold">
            <td class="text-end">TOTAL CICILAN KE {{ $last }}</td>
            <td class="text-end">{{ number_format($total,0) }}</td>
            <td class="text-end">{{ number_format($pokok,0) }}</td>
            <td class="text-end">{{ number_format($bunga,0) }}</td>
            <td class="text-end">{{ number_format($denda,0) }}</td>
            <td class="text-end">{{ number_format($pembulatan,0) }}</td>
            <td class="text-end">{{ number_format($simpanan,0) }}</td>
            <td></td>
            @if(auth()->user()->role == 'superadmin')
            <td></td>
            @endif
        </tr>

        {{-- RESET HITUNGAN --}}
        @php
            $total = 0;
            $pokok = 0;
            $bunga = 0;
            $denda = 0;
            $pembulatan = 0;
            $simpanan = 0;
        @endphp
    @endif

    {{-- TAMPIL DATA --}}
    <tr>
        <td>{{ $h->tanggal }}</td>
        <td class="text-end">{{ number_format($h->total_bayar,0) }}</td>
        <td class="text-end">{{ number_format($h->bayar_pokok,0) }}</td>
        <td class="text-end">{{ number_format($h->bayar_bunga,0) }}</td>
        <td class="text-end">{{ number_format($h->bayar_denda,0) }}</td>
        <td class="text-end">{{ number_format($h->bayar_pembulatan ?? 0,0) }}</td>
        <td class="text-end">{{ number_format($h->simpanan,0) }}</td>
        <td>Pembayaran Angsuran ke {{ $h->cicilan_ke }}</td>
        @if(auth()->user()->role == 'superadmin')
        <td class=''>
            <a href='{{ route('angsuran.edit',$h->id_pembayaran) }}' class='btn btn-warning'>Edit</a>
        </td>
        @endif

    </tr>

    {{-- AKUMULASI --}}
    @php
        $total += $h->total_bayar;
        $pokok += $h->bayar_pokok;
        $bunga += $h->bayar_bunga;
        $denda += $h->bayar_denda;
        $pembulatan += ($h->bayar_pembulatan ?? 0);
        $simpanan += $h->simpanan;
        $last = $h->cicilan_ke;
    @endphp

@empty
<tr>
    <td colspan="8" class="text-center">Belum ada pembayaran</td>
</tr>
@endforelse

{{-- TOTAL CICILAN TERAKHIR --}}
@if($last !== null)
<tr class="table-warning fw-bold">
    <td class="text-end">TOTAL CICILAN KE {{ $last }}</td>
    <td class="text-end">{{ number_format($total,0) }}</td>
    <td class="text-end">{{ number_format($pokok,0) }}</td>
    <td class="text-end">{{ number_format($bunga,0) }}</td>
    <td class="text-end">{{ number_format($denda,0) }}</td>
    <td class="text-end">{{ number_format($pembulatan,0) }}</td>
    <td class="text-end">{{ number_format($simpanan,0) }}</td>
    <td></td>
        @if(auth()->user()->role == 'superadmin')

    <td></td>
    @endif

</tr>
@endif

                </tbody>
            </table>
        </div>
    </div>
</div>
    </main>
            @if($pinjaman->status === 'aktif')
@push('js')
<script>

    function angka(angka) {
    if (!angka) return "";
    angka = angka.toString().replace(/[^0-9]/g, ""); // hilangkan non-angka

    return angka.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}
    function addtototal(){
       let simpanan =  toNumber($("#simpanan").val());
        let total = toNumber(document.getElementById('total_bayar').value) 
        document.getElementById('total_bayar').value  = angka(total + simpanan)
    }

   function adddenda() {

    // Ambil denda baru dari input user
    let dendaBaru = toNumber($("#denda").val());
    let simpanan =  toNumber($("#simpanan").val());
    let pokokBaru = toNumber($("#pokok").val());
    let bungaBaru = toNumber($("#bunga").val());
    let pembulatanBaru = toNumber($("#pembulatan").val());

    // Jika kosong → pakai denda default dari server
   if (!dendaBaru) {
        dendaBaru = 0;
    }
     if (!simpanan) {
        simpanan = 0;
     }
     if(!pokokBaru){
        pokokBaru =0;
     }
     if(!bungaBaru){
        bungaBaru =0;
     }
     if(!pembulatanBaru){
        pembulatanBaru =0;
     }

    // Hitung total baru (TANPA memakai total lama)
    let totalBaru = pokokBaru + bungaBaru + dendaBaru + simpanan + pembulatanBaru;

    // Set ulang total
    document.getElementById('total_bayar').value = angka(totalBaru);
}

     const jumlahPinjaman = {{ $jumlahPinjaman }};  
    const sukuBunga = {{ $sukuBunga }};  
    const tenor = {{ $tenor }}; 
    const dendaDefault = {{$denda}};          
    // Hitung bunga bulanan
    const bungaPerBulan = jumlahPinjaman * (sukuBunga / 100);

    // Hitung pokok per bulan
    const pokokPerBulan = jumlahPinjaman / tenor;
    // Total bayar bulanan
    const totalBulanan = pokokPerBulan + bungaPerBulan + dendaDefault ;

    // Sisa yang masih boleh dibayar (nilai default tidak boleh melebihi sisa).
    const sisaPokok = {{ (int) $pinjaman->sisa_pokok }};
    const sisaBunga = {{ (int) $pinjaman->sisa_bunga }};

    // Set otomatis ke form
    document.getElementById('pokok').value = angka(Math.min(Math.ceil(pokokPerBulan), Math.max(sisaPokok, 0)));
    document.getElementById('bunga').value = angka(Math.min(Math.ceil(bungaPerBulan), Math.max(sisaBunga, 0)));
    $(document).ready(function() { adddenda(); });

    // Pelunasan lebih cepat: bayar seluruh sisa pokok dan sisa bunga.
    function lunasi() {
        document.getElementById('pokok').value = angka(Math.max(sisaPokok, 0));
        document.getElementById('bunga').value = angka(Math.max(sisaBunga, 0));
        adddenda();
    }
</script>
@endpush
@endif
</x-layout>
