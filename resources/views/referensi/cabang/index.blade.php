<x-layout bodyClass="g-sidenav-show  bg-gray-200">

    <x-navbars.sidebar activePage="cabang" menuParent="admin"></x-navbars.sidebar>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
        <x-navbars.navs.auth titlePage="Referensi Cabang"></x-navbars.navs.auth>
        <div class="container">

            @if (session('success'))
                <div class="alert alert-success text-white">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger text-white">
                    @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
                </div>
            @endif

            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h6>Tambah Cabang</h6>
                    <form method="POST" action="{{ route('cabang.store') }}" class="row g-3">
                        @csrf
                        <div class="col-md-2">
                            <label>Kode</label>
                            <input type="text" name="kode" class="form-control" maxlength="10" value="{{ old('kode') }}" placeholder="mis. SRG" required>
                        </div>
                        <div class="col-md-4">
                            <label>Nama Cabang</label>
                            <input type="text" name="nama" class="form-control" value="{{ old('nama') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label>Alamat</label>
                            <input type="text" name="alamat" class="form-control" value="{{ old('alamat') }}">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button class="btn btn-primary mb-0 w-100">Tambah</button>
                        </div>
                    </form>
                    <small class="text-muted">Setelah cabang ditambahkan, buat user admin dan resort cabang itu lewat menu Data Karyawan (pilih cabangnya).</small>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-body p-0">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th width="50">#</th>
                                <th>Kode</th>
                                <th>Nama</th>
                                <th>Alamat</th>
                                <th>Jenis</th>
                                <th>Status</th>
                                <th width="100">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data as $row)
                                <tr>
                                    <td>{{ $row->id_cabang }}</td>
                                    <td>{{ $row->kode }}</td>
                                    <td>{{ $row->nama }}</td>
                                    <td>{{ $row->alamat }}</td>
                                    <td>{{ ucfirst($row->jenis) }}</td>
                                    <td>{{ ucfirst($row->status) }}</td>
                                    <td><a href="{{ route('cabang.edit', $row->id_cabang) }}" class="btn btn-warning btn-sm">Edit</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</x-layout>
