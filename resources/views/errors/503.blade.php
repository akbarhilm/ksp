<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sedang Dalam Perbaikan - {{ config('app.name', 'Aplikasi') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        @keyframes spin-slow {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .animate-spin-slow {
            animation: spin-slow 8s linear infinite;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex items-center justify-center p-4">

    <div class="max-w-lg w-full bg-white rounded-2xl shadow-xl border border-slate-100 p-8 md:p-10 text-center">
        
        <!-- Ikon Animasi -->
        <div class="relative w-20 h-20 mx-auto mb-6 flex items-center justify-center bg-indigo-50 rounded-full text-indigo-600">
            <svg class="w-10 h-10 animate-spin-slow" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
            </svg>
        </div>

        <!-- Badge Status -->
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 mb-4">
            <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
            Pembaruan Sistem
        </span>

        <!-- Judul & Deskripsi -->
        <h1 class="text-2xl md:text-3xl font-bold text-slate-900 mb-3">
            Kami Sedang Melakukan Pembaruan
        </h1>
        <p class="text-slate-600 text-sm md:text-base leading-relaxed mb-8">
            Saat ini kami sedang menambahkan fitur baru dan meningkatkan performa sistem. Mohon maaf atas ketidaknyamanannya, halaman akan segera kembali normal.
        </p>

        <!-- Info Box -->
        <div class="bg-slate-50 rounded-xl p-4 mb-8 border border-slate-100 flex items-center justify-between text-sm">
            <span class="text-slate-500 font-medium">Status</span>
            <span class="font-semibold text-indigo-600">Patching Fitur Baru</span>
        </div>

        <!-- Tombol Refresh -->
        <button onclick="window.location.reload()" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium text-sm rounded-lg transition-colors shadow-sm cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
            </svg>
            Muat Ulang Halaman
        </button>

        <!-- Footer -->
        <p class="mt-8 text-xs text-slate-400">
            &copy; {{ date('Y') }} {{ config('app.name', 'Aplikasi Anda') }}. Terima kasih atas kesabaran Anda.
        </p>
    </div>

</body>
</html>