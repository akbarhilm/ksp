<x-layout bodyClass="g-sidenav-show  bg-gray-200">

    <x-navbars.sidebar activePage="cabang" menuParent="admin"></x-navbars.sidebar>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
        <x-navbars.navs.auth titlePage="Edit Cabang"></x-navbars.navs.auth>
        <div class="container">

            @if ($errors->any())
                <div class="alert alert-danger text-white">
                    @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
                </div>
            @endif

            <div class="card shadow-sm">
                <div class="card-body">
                    <form method="POST" action="{{ route('cabang.update', $cabang->id_cabang) }}" class="row g-3">
                        @csrf
                        @method('PUT')
                        <div class="col-md-2">
                            <label>Kode</label>
                            <input type="text" name="kode" class="form-control" maxlength="10" value="{{ old('kode', $cabang->kode) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label>Nama Cabang</label>
                            <input type="text" name="nama" class="form-control" value="{{ old('nama', $cabang->nama) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label>Alamat</label>
                            <input type="text" name="alamat" class="form-control" value="{{ old('alamat', $cabang->alamat) }}">
                        </div>
                        <div class="col-md-2">
                            <label>Status</label>
                            <select name="status" class="form-control" @if($cabang->jenis === 'pusat') disabled @endif>
                                <option value="aktif" @selected(old('status', $cabang->status) == 'aktif')>Aktif</option>
                                <option value="nonaktif" @selected(old('status', $cabang->status) == 'nonaktif')>Nonaktif</option>
                            </select>
                            @if($cabang->jenis === 'pusat')
                                <input type="hidden" name="status" value="aktif">
                            @endif
                        </div>
                        <div class="col-12">
                            <button class="btn btn-primary">Simpan</button>
                            <a href="{{ route('cabang.index') }}" class="btn btn-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
</x-layout>
