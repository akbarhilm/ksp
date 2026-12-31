<x-layout bodyClass="g-sidenav-show  bg-gray-200">

    <x-navbars.sidebar activePage="transfer" menuParent="admin"></x-navbars.sidebar>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
        <x-navbars.navs.auth titlePage="Transfer Modal"></x-navbars.navs.auth>
        <div class="container">

            @if (session('success'))
                <div class="alert alert-success text-white">{{ session('success') }}</div>
            @endif

            @if ($bolehInput)
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h6>Transfer Modal dari {{ optional($pusat)->nama ?? 'Pusat' }} ke Cabang</h6>
                    <p class="text-muted mb-3">
                        Saldo {{ optional($pusat)->nama ?? 'Pusat' }} saat ini:
                        Kas Rp {{ number_format($saldo[1] ?? 0, 0, ',', '.') }},
                        Bank Rp {{ number_format($saldo[5] ?? 0, 0, ',', '.') }}.
                        Tanggal boleh mundur untuk mencatat modal yang sudah dikirim sebelumnya.
                    </p>
                    <form method="POST" action="{{ route('transfer.store') }}" class="row g-3">
                        @csrf
                        <div class="col-md-2">
                            <label>Tanggal</label>
                            <input type="date" name="tanggal" class="form-control" value="{{ old('tanggal', date('Y-m-d')) }}" required>
                        </div>
                        <div class="col-md-2">
                            <label>Cabang Tujuan</label>
                            <select name="id_cabang_tujuan" class="form-control" required>
                                @foreach ($tujuanList as $c)
                                    <option value="{{ $c->id_cabang }}" @selected(old('id_cabang_tujuan') == $c->id_cabang)>{{ $c->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label>Jumlah (Rp)</label>
                            <input type="text" name="jumlah" class="form-control input-jumlah" value="{{ old('jumlah') }}" required>
                        </div>
                        <div class="col-md-2">
                            <label>Keluar dari (Pusat)</label>
                            <select name="akun_asal" class="form-control">
                                <option value="1" @selected(old('akun_asal') == 1)>Kas</option>
                                <option value="5" @selected(old('akun_asal') == 5)>Bank</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label>Masuk ke (Cabang)</label>
                            <select name="akun_tujuan" class="form-control">
                                <option value="1" @selected(old('akun_tujuan') == 1)>Kas</option>
                                <option value="5" @selected(old('akun_tujuan') == 5)>Bank</option>
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label>Keterangan (opsional)</label>
                            <input type="text" name="keterangan" class="form-control" maxlength="200" value="{{ old('keterangan') }}">
                        </div>
                        <div class="col-12">
                            <button class="btn btn-primary mb-0" onclick="return confirm('Simpan transfer modal ini?')">Simpan Transfer</button>
                        </div>
                    </form>
                </div>
            </div>
            @endif

            <div class="card shadow-sm">
                <div class="card-body p-0">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Tanggal</th>
                                <th>Dari</th>
                                <th>Ke</th>
                                <th class="text-end">Jumlah</th>
                                <th>Keluar dari</th>
                                <th>Masuk ke</th>
                                <th>Keterangan</th>
                                <th>No. Jurnal</th>
                                @if(auth()->user()->role == 'superadmin')<th width="80">Aksi</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($data as $row)
                                <tr>
                                    <td>{{ date('d-m-Y', strtotime($row->tanggal)) }}</td>
                                    <td>{{ optional($row->asal)->nama }}</td>
                                    <td>{{ optional($row->tujuan)->nama }}</td>
                                    <td class="text-end">{{ number_format($row->jumlah, 0, ',', '.') }}</td>
                                    <td>{{ $row->akun_asal == 1 ? 'Kas' : 'Bank' }}</td>
                                    <td>{{ $row->akun_tujuan == 1 ? 'Kas' : 'Bank' }}</td>
                                    <td>{{ $row->keterangan }}</td>
                                    <td>{{ $row->no_jurnal }}</td>
                                    @if(auth()->user()->role == 'superadmin')
                                    <td>
                                        <form method="POST" action="{{ route('transfer.destroy', $row->id_transfer) }}" onsubmit="return confirm('Hapus transfer ini beserta jurnalnya?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-danger btn-sm mb-0">Hapus</button>
                                        </form>
                                    </td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-center">Belum ada transfer modal.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</x-layout>
