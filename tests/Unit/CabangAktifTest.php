<?php

namespace Tests\Unit;

use App\Support\CabangAktif;
use PHPUnit\Framework\TestCase;

class CabangAktifTest extends TestCase
{
    protected function tearDown(): void
    {
        CabangAktif::$resolver = null;
    }

    public function test_cabang_aktif_mengikuti_penentu()
    {
        CabangAktif::$resolver = fn () => 2;
        $this->assertSame(2, CabangAktif::id());
        $this->assertSame(2, CabangAktif::untukTulis());
    }

    public function test_semua_cabang_boleh_dibaca_tetapi_tidak_boleh_menulis()
    {
        CabangAktif::$resolver = fn () => null;
        $this->assertNull(CabangAktif::id());
        $this->expectException(\DomainException::class);
        CabangAktif::untukTulis();
    }
}
