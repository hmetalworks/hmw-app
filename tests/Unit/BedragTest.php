<?php

namespace Tests\Unit;

use App\Support\Bedrag;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class BedragTest extends TestCase
{
    public function test_gripp_bedragen_worden_centen(): void
    {
        $this->assertSame(8500, Bedrag::naarCenten('85.00'));
        $this->assertSame(190, Bedrag::naarCenten('1.9'));
        $this->assertSame(93, Bedrag::naarCenten('0.93'));
        $this->assertSame(0, Bedrag::naarCenten('0.00'));
        $this->assertSame(-1250, Bedrag::naarCenten('-12.5'));
        $this->assertSame(1500, Bedrag::naarCenten(15));
    }

    public function test_bedrag_met_drie_decimalen_wordt_geweigerd(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Bedrag::naarCenten('1.005');
    }

    public function test_bedrag_als_tekst(): void
    {
        $this->assertSame('€ 85,00', Bedrag::tekst(8500));
        $this->assertSame('€ 1.234,56', Bedrag::tekst(123456));
        $this->assertSame('€ 0,05', Bedrag::tekst(5));
        $this->assertSame('€ - 12,50', Bedrag::tekst(-1250));
    }
}
