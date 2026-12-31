<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use App\Services\TutupBukuTahunanService;
use Illuminate\Console\Command;

class TutupBukuTahunan extends Command
{
    protected $signature = 'tutupbuku:tahunan {tahun? : Tahun buku yang ditutup (default: tahun lalu, bila dijalankan di Januari)} {--simulasi : Hitung dan tampilkan hasilnya saja, tidak ada yang disimpan}';
    protected $description = 'Tutup buku tahunan tahap 2: SHU berjalan ke SHU tahun lalu (per cabang)';

    public function handle()
    {
        $tahun = $this->argument('tahun');
        if (!$tahun) {
            if (now()->month !== 1) {
                $this->error('Di luar bulan Januari, isi tahunnya, contoh: php artisan tutupbuku:tahunan 2026');
                return self::FAILURE;
            }
            $tahun = now()->year - 1;
        }
        $tanggal = Carbon::create((int) $tahun, 12, 31);
        $simulasi = (bool) $this->option('simulasi');

        try {
            $hasil = TutupBukuTahunanService::proses($tanggal, 0, $simulasi);
        } catch (\DomainException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;   // kode keluar != 0 supaya cron/hosting tahu gagal
        }

        foreach ($hasil as $kode => $h) {
            $this->line($kode . ': ' . json_encode($h));
        }
        $this->info(($simulasi ? 'SIMULASI (tidak ada data yang disimpan) ' : '') . 'Tutup buku '.$tanggal->format('Y-m-d').' selesai');
        return self::SUCCESS;
    }
}
