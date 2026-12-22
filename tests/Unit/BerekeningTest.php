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

        // Gripp toont op het scherm 1.798,95 en 16.010,39 (onafgeronde regels opgeteld), maar het
        // offertetotaal rekent met afgeronde regels; de app doet dat overal, zodat alles optelt.
        $this->assertSame([179896, 1601038, 145500, 1610112], $prijzen);
    }

    public function test_wat_levert_groep_a_op_zoals_in_het_ontwerp(): void
    {
        $a = Berekening::opbrengst($this->offerte18454()[0]['regels']);

        $this->assertSame(179896, $a['prijs']);
        $this->assertSame(39360, $a['kosten'], 'materiaal, inkoop en waterjet € 393,60');
        $this->assertSame(140536, $a['over'], 'over voor loon en winst € 1.405,36');
        $this->assertSame('12.00', $a['uren']);
        $this->assertSame(11711, $a['per_uur'], '€ 117 per werkuur');
    }

    public function test_winst_na_loonkosten(): void
    {
        $a = Berekening::opbrengst($this->offerte18454()[0]['regels'], 5300);

        $this->assertSame(63600, $a['loonkosten'], '12 u × € 53');
        $this->assertSame(140536 - 63600, $a['winst']);

        // Groep B: 41,555… uur; loonkosten van de exacte uren.
        $b = Berekening::opbrengst($this->offerte18454()[1]['regels'], 5300);
        $this->assertSame('41.56', $b['uren']);
        $this->assertSame(220244, $b['loonkosten'], '41,5555… × € 53 = € 2.202,44');
        $this->assertSame(795988 - 220244, $b['winst']);
    }

    public function test_regel_met_korting_en_precies_aantal(): void
    {
        $regel = ['aantal' => '39.666666666667', 'verkoopprijs_cent' => 8500, 'korting_procent' => '10', 'inkoopprijs_cent' => 0];

        $this->assertSame(303450, Berekening::regelTotaal($regel));
    }

    /** Gevonden bij het narekenen: 0,75 × € 85,00 = € 63,75; 10% korting = € 6,375 → € 6,38; regel € 57,37. */
    public function test_korting_wordt_apart_afgerond_zoals_gripp(): void
    {
        $this->assertSame(5737, Berekening::regelTotaal(['aantal' => '0.75', 'verkoopprijs_cent' => 8500, 'korting_procent' => '10']));
        $this->assertSame(3442, Berekening::regelTotaal(['aantal' => '0.5', 'verkoopprijs_cent' => 7650, 'korting_procent' => '10']));
    }

    /** Gevonden bij het narekenen: 1,6 × € 42,26 = € 67,616 → € 67,62 per regel, niet pas aan het eind. */
    public function test_elke_regel_wordt_afgerond_voor_het_optellen(): void
    {
        $regels = [
            ['aantal' => '1.6', 'verkoopprijs_cent' => 4226, 'korting_procent' => '0'],
            ['aantal' => '3.8', 'verkoopprijs_cent' => 4226, 'korting_procent' => '0'],
        ];

        $this->assertSame(6762 + 16059, Berekening::prijs($regels));
    }

    public function test_hoeveel_boven_of_onder_het_doel(): void
    {
        $a = Berekening::opbrengst($this->offerte18454()[0]['regels'], 5300, 12000, 2);

        $this->assertSame(140536 - 144000, $a['tov_doel'], '€ 34,64 onder € 120/u (12 u)');
        $this->assertSame(11711 - 12000, $a['tov_doel_per_uur']);
    }

    public function test_onder_2_arbeidsuren_geen_score(): void
    {
        $regels = [
            ['aantal' => '1.5', 'verkoopprijs_cent' => 8500, 'inkoopprijs_cent' => 0, 'eenheid' => 'uur'],
            ['aantal' => '1', 'verkoopprijs_cent' => 10000, 'inkoopprijs_cent' => 4000, 'eenheid' => 'stuks'],
        ];
        $o = Berekening::opbrengst($regels, 5300, 12000, 2);

        $this->assertSame(12750 + 10000 - 4000, $o['over']);
        $this->assertNull($o['per_uur']);
        $this->assertNull($o['tov_doel']);

        $this->assertNotNull(Berekening::opbrengst([['aantal' => '2', 'verkoopprijs_cent' => 8500, 'inkoopprijs_cent' => 0, 'eenheid' => 'uur']], 5300, 12000, 2)['per_uur']);
    }

    public function test_arbeid_telt_niet_als_kosten_ook_zzp_niet(): void
    {
        $regels = [
            ['aantal' => '10', 'verkoopprijs_cent' => 8500, 'inkoopprijs_cent' => 5500, 'eenheid' => 'uur', 'arbeid' => true],
            ['aantal' => '1', 'verkoopprijs_cent' => 50000, 'inkoopprijs_cent' => 20000, 'eenheid' => 'uur', 'arbeid' => false], // bijv. "Stalen pui" met eenheid uur
        ];
        $o = Berekening::opbrengst($regels);

        $this->assertSame(20000, $o['kosten']);
        $this->assertSame('10.00', $o['uren']);
    }

    public function test_zonder_uren_geen_bedrag_per_uur(): void
    {
        $o = Berekening::opbrengst([['aantal' => '1', 'verkoopprijs_cent' => 5000, 'inkoopprijs_cent' => 2000, 'eenheid' => 'stuks']]);

        $this->assertSame(3000, $o['over']);
        $this->assertNull($o['per_uur']);
    }
}
