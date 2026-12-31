@props(['titlePage'])

<nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur"
    navbar-scroll="true">
    <div class="container-fluid py-1 px-3 d-flex align-items-center">
<button type="button" class="btn btn-dark d-xl-none me-3" id="sidebarToggle">
    <i class="fas fa-bars"></i>
</button>

        <nav aria-label="breadcrumb">
            <ol class="breadcrumb bg-transparent mb-0 pb-0 pt-1 px-0 me-sm-6 me-5">
                <li class="breadcrumb-item text-sm"><a class="opacity-5 text-dark" href="javascript:;">Pages</a></li>
                <li class="breadcrumb-item text-sm text-dark active" aria-current="page">{{ $titlePage }}</li>
            </ol>
            <h6 class="font-weight-bolder mb-0">{{ $titlePage }}</h6>
        </nav>
        <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
    <form method="POST" action="{{ route('logout') }}" class="d-none" id="logout-form">
        @csrf
    </form>
    
    <ul class="navbar-nav justify-content-end ms-auto"> 
        <li class="nav-item d-flex align-items-center me-3">
            @if(auth()->user()->role === 'superadmin')
                @php
                    $daftarCabang = \App\Models\Cabang::aktif()->orderBy('id_cabang')->get();
                    $cabangDipilih = session('cabang_aktif');
                @endphp
                <form method="POST" action="{{ route('cabang.pilih') }}" class="d-flex align-items-center mb-0">
                    @csrf
                    <select name="id_cabang" class="form-select form-select-sm" style="min-width:150px" onchange="this.form.submit()">
                        <option value="">Semua cabang</option>
                        @foreach($daftarCabang as $c)
                            <option value="{{ $c->id_cabang }}" @selected($cabangDipilih == $c->id_cabang)>{{ $c->nama }}</option>
                        @endforeach
                    </select>
                </form>
            @else
                <span class="badge bg-gradient-info">Cabang {{ optional(auth()->user()->cabang)->nama ?? 'Pusat' }}</span>
            @endif
        </li>
        <li class="nav-item d-flex align-items-center">
           <span class='d-none d-sm-inline mx-4'>{{auth()->user()->nama .' / '. auth()->user()->jabatan}}</span>
    <a href="#" 
       onclick="event.preventDefault();document.getElementById('logout-form').submit()" 
       class="nav-link text-body font-weight-bold px-0">

        <!-- ICON LOGOUT -->
        <i class="fa-solid fa-right-from-bracket me-1"></i>

        <!-- TEXT HANYA MUNCUL DI DESKTOP -->
        <span class="d-none d-sm-inline">
            Sign Out
        </span>

    </a>
</li>


    </ul>
</div>
    </div>
</nav>

@if(session('error'))
    <div class="alert alert-danger text-white mx-4 mt-3" role="alert">{{ session('error') }}</div>
@endif
