<?php

namespace App\Console\Commands;

use App\Services\TutupBukuService;
use Illuminate\Console\Command;

class TutupBukuBulanan extends Command
{
    protected $signature = 'tutupbuku:bulanan {--simulasi : Hitung dan tampilkan hasilnya saja, tidak ada yang disimpan}';
    protected $description = 'Proses tutup buku bulanan otomatis (per cabang)';

    public function handle()
    {
        // Hari terakhir bulan lalu (aman untuk tanggal 29-31).
        $tanggal = now()->startOfMonth()->subDay();
        $simulasi = (bool) $this->option('simulasi');

        try {
            $hasil = TutupBukuService::proses($tanggal, 0, $simulasi);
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
