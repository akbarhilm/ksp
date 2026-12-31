<?php

namespace Tests\Unit;

use App\Services\AngsuranHitung;
use PHPUnit\Framework\TestCase;

class AngsuranHitungTest extends TestCase
{
    private function input(array $o = []): array
    {
        return AngsuranHitung::normalisasi(array_merge([
            'pokok' => '125.000', 'bunga' => '30.000', 'denda' => '0', 'simpanan' => '10.000',
            'pembulatan' => '0', 'metode' => 'Cash', 'tanggal' => '2026-12-22', 'cicilan_ke' => 1,
        ], $o));
    }

    private $akun = ['kas' => 1, 'bank' => 5, 'piutang' => 9, 'bunga' => 47, 'denda' => 80, 'simpanan' => 36, 'pembulatan' => 87];

    public function test_angka_membuang_pemisah_ribuan()
    {
        $this->assertSame(1250000, AngsuranHitung::angka('1.250.000'));
        $this->assertSame(0, AngsuranHitung::angka(''));
        $this->assertSame(0, AngsuranHitung::angka(null));
    }

    public function test_total_angsuran_termasuk_pembulatan_tanpa_simpanan()
    {
        $d = $this->input(['pembulatan' => '200']);
        $this->assertSame(155200, AngsuranHitung::totalAngsuran($d));
        $this->assertSame(165200, AngsuranHitung::totalKas($d));
    }

    public function test_pembayaran_valid_tanpa_kesalahan()
    {
        $this->assertSame([], AngsuranHitung::validasi($this->input(), 1000000, 100000));
    }

    public function test_pokok_dan_bunga_tidak_boleh_melebihi_sisa()
    {
        $this->assertCount(1, AngsuranHitung::validasi($this->input(['pokok' => '1.000.001']), 1000000, 100000));
        $this->assertCount(1, AngsuranHitung::validasi($this->input(['bunga' => '100.001']), 1000000, 100000));
    }

    public function test_lunasi_membayar_seluruh_sisa_dan_valid()
    {
        $d = $this->input(['pokok' => '1.000.000', 'bunga' => '100.000']);
        $this->assertSame([], AngsuranHitung::validasi($d, 1000000, 100000));
        $this->assertTrue(AngsuranHitung::lunas(1000000 - $d['pokok'], 100000 - $d['bunga']));
    }

    public function test_pembulatan_dibatasi()
    {
        $this->assertSame([], AngsuranHitung::validasi($this->input(['pembulatan' => '1.000']), 1000000, 100000));
        $this->assertCount(1, AngsuranHitung::validasi($this->input(['pembulatan' => '1.001']), 1000000, 100000));
    }

    public function test_pembayaran_nol_metode_dan_tanggal_salah_ditolak()
    {
        $this->assertNotEmpty(AngsuranHitung::validasi($this->input(['pokok' => '0', 'bunga' => '0', 'simpanan' => '0']), 1000000, 100000));
        $this->assertNotEmpty(AngsuranHitung::validasi($this->input(['metode' => 'X']), 1000000, 100000));
        $this->assertNotEmpty(AngsuranHitung::validasi($this->input(['tanggal' => '2026-02-30']), 1000000, 100000));
    }

    public function test_jurnal_selalu_seimbang_dan_kas_sesuai_metode()
    {
        foreach (['Cash' => 1, 'ATM' => 5, 'Auto Debit' => 5] as $metode => $akunKas) {
            $d = $this->input(['metode' => $metode, 'denda' => '5.000', 'pembulatan' => '250']);
            $baris = AngsuranHitung::barisJurnal($d, $this->akun, '00001 / Tes');
            $this->assertSame(array_sum(array_column($baris, 'debet')), array_sum(array_column($baris, 'kredit')));
            $this->assertSame($akunKas, $baris[0]['id_akun']);
            $this->assertSame(AngsuranHitung::totalKas($d), $baris[0]['debet']);
        }
    }

    public function test_baris_denda_dan_pembulatan_hanya_bila_ada()
    {
        $kunci = array_column(AngsuranHitung::barisJurnal($this->input(), $this->akun, 'x'), 'kunci');
        $this->assertSame(['kas', 'pokok', 'bunga', 'simpanan'], $kunci);

        $kunci = array_column(AngsuranHitung::barisJurnal($this->input(['denda' => '5.000', 'pembulatan' => '200']), $this->akun, 'x'), 'kunci');
        $this->assertSame(['kas', 'pokok', 'bunga', 'denda', 'simpanan', 'pembulatan'], $kunci);
    }
}
