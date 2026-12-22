<?php

namespace Tests\Unit;

use App\Offertes\Berekening;
use PHPUnit\Framework\TestCase;

/**
 * Rekenregels van Gripp, getoetst aan offerte 18454 (alleen de getallen, zie tests/Fixtures).
 */
class BerekeningTest extends TestCase
{
    /** @return list<array{aantal: string, regels: list<array>}> */
    private function offerte18454(): array
    {
        $groepen = require __DIR__.'/../Fixtures/Offerte18454.php';

        return array_map(fn ($g) => [
            'aantal' => $g['aantal'],
            'regels' => array_map(fn ($r) => [
                'aantal' => $r[0], 'verkoopprijs_cent' => $r[1], 'inkoopprijs_cent' => $r[2],
                'korting_procent' => $r[3], 'eenheid' => $r[4], 'btw_procent' => 21,
            ], $g['regels']),
        ], $groepen);
    }

    public function test_totalen_offerte_18454_tot_op_de_cent_gelijk_aan_gripp(): void
    {
        $alle = array_merge(...array_column($this->offerte18454(), 'regels'));

        $this->assertSame(3536546, Berekening::prijs($alle), 'Gripp: € 35.365,46 excl. btw');
        $this->assertSame(742680, Berekening::btw($alle), 'Gripp: € 7.426,80 btw');
    }

    public function test_groepsprijzen_offerte_18454(): void
    {
        $prijzen = array_map(fn ($g) => Berekening::prijs($g['regels']), $this->offerte18454());

        $this->assertSame([179895, 1601039, 145500, 1610113], $prijzen);
    }

    public function test_wat_levert_groep_a_op_zoals_in_het_ontwerp(): void
    {
        $a = Berekening::opbrengst($this->offerte18454()[0]['regels']);

        $this->assertSame(179895, $a['prijs']);
        $this->assertSame(39360, $a['kosten'], 'materiaal, inkoop en waterjet € 393,60');
        $this->assertSame(140535, $a['over'], 'over voor loon en winst € 1.405,35');
        $this->assertSame('12.00', $a['uren']);
        $this->assertSame(11711, $a['per_uur'], '€ 117 per werkuur');
    }

    public function test_regel_met_korting_en_precies_aantal(): void
    {
        $regel = ['aantal' => '39.666666666667', 'verkoopprijs_cent' => 8500, 'korting_procent' => '10', 'inkoopprijs_cent' => 0];

        $this->assertSame(303450, Berekening::regelTotaal($regel));
    }

    public function test_zonder_uren_geen_bedrag_per_uur(): void
    {
        $o = Berekening::opbrengst([['aantal' => '1', 'verkoopprijs_cent' => 5000, 'inkoopprijs_cent' => 2000, 'eenheid' => 'stuks']]);

        $this->assertSame(3000, $o['over']);
        $this->assertNull($o['per_uur']);
    }
}
