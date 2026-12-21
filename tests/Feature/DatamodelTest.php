<?php

namespace Tests\Feature;

use App\Enums\DebetCredit;
use App\Enums\FactuurVia;
use App\Enums\GrootboekSoort;
use App\Enums\RelatieSoort;
use App\Models\BtwTarief;
use App\Models\Contactpersoon;
use App\Models\Eenheid;
use App\Models\Grootboekrekening;
use App\Models\Pakket;
use App\Models\Product;
use App\Models\Relatie;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatamodelTest extends TestCase
{
    use RefreshDatabase;

    private function omzet(): Grootboekrekening
    {
        return Grootboekrekening::create([
            'nummer' => '80000', 'naam' => 'Omzet', 'soort' => GrootboekSoort::Resultaat,
            'debet_credit' => DebetCredit::Credit, 'gripp_id' => 20464,
        ]);
    }

    private function product(int $nummer, string $naam, string $eenheid, int $verkoop, int $inkoop = 0): Product
    {
        return Product::create([
            'nummer' => $nummer, 'naam' => $naam,
            'eenheid_id' => Eenheid::metNaam($eenheid)->id,
            'verkoopprijs_cent' => $verkoop, 'inkoopprijs_cent' => $inkoop,
            'btw_tarief_id' => BtwTarief::metCode('hoog')->id,
            'grootboekrekening_id' => Grootboekrekening::firstWhere('nummer', '80000')?->id,
        ]);
    }

    private function relatie(array $extra = []): Relatie
    {
        return Relatie::create(array_merge([
            'klantnummer' => 1000001, 'soort' => RelatieSoort::Bedrijf, 'is_klant' => true,
            'naam' => 'Testbedrijf B.V.', 'straat' => 'Teststraat', 'huisnummer' => '1',
            'postcode' => '1234 AB', 'plaats' => 'Teststad',
        ], $extra));
    }

    public function test_vaste_btw_tarieven_en_eenheden_staan_klaar(): void
    {
        $this->assertSame(21, BtwTarief::metCode('hoog')->percentage);
        $this->assertSame(9, BtwTarief::metCode('laag')->percentage);
        $this->assertSame(0, BtwTarief::metCode('nul')->percentage);
        $this->assertTrue(BtwTarief::metCode('verlegd')->verlegd);
        $this->assertSame(27, BtwTarief::metCode('hoog')->gripp_id);

        foreach (['uur', 'stuks', 'prijs', 'm', 'sets', 'kilo', 'minuten'] as $naam) {
            $this->assertNotNull(Eenheid::firstWhere('naam', $naam), "eenheid {$naam} ontbreekt");
        }
    }

    public function test_product_heeft_grootboek_btw_eenheid_en_prijzen_in_centen(): void
    {
        $this->omzet();
        $product = $this->product(20946, 'Waterjet snijden', 'minuten', 190, 100)->fresh();

        $this->assertSame(190, $product->verkoopprijs_cent);
        $this->assertSame(100, $product->inkoopprijs_cent);
        $this->assertSame('80000 Omzet', $product->grootboekrekening->weergave());
        $this->assertSame(21, $product->btwTarief->percentage);
        $this->assertSame('minuten', $product->eenheid->naam);
        $this->assertFalse($product->gearchiveerd);
    }

    public function test_productnummer_is_uniek(): void
    {
        $this->product(20015, 'Arbeid', 'uur', 8500);

        $this->expectException(QueryException::class);
        $this->product(20015, 'Arbeid dubbel', 'uur', 8500);
    }

    public function test_grootboek_met_producten_kan_niet_weg(): void
    {
        $this->omzet();
        $this->product(20015, 'Arbeid', 'uur', 8500);

        $this->expectException(QueryException::class);
        Grootboekrekening::firstWhere('nummer', '80000')->delete();
    }

    public function test_pakket_regels_staan_in_volgorde_met_aantal_en_prijzen(): void
    {
        $arbeid = $this->product(20015, 'Arbeid', 'uur', 8500);
        $waterjet = $this->product(20946, 'Waterjet snijden', 'minuten', 190, 100);

        $pakket = Pakket::create(['nummer' => 19, 'naam' => 'A-Opdracht / offerte calculeren', 'details_verbergen' => true]);
        // Bewust in omgekeerde volgorde aangemaakt.
        $pakket->regels()->create([
            'volgorde' => 2, 'product_id' => $waterjet->id, 'eenheid_id' => $waterjet->eenheid_id,
            'aantal' => '12.50', 'verkoopprijs_cent' => 190, 'inkoopprijs_cent' => 100,
        ]);
        $pakket->regels()->create([
            'volgorde' => 1, 'product_id' => $arbeid->id, 'eenheid_id' => $arbeid->eenheid_id,
            'omschrijving' => 'Arbeid werkplaats medewerker', 'verkoopprijs_cent' => 8500,
        ]);

        $regels = Pakket::firstWhere('nummer', 19)->regels;

        $this->assertSame(['Arbeid', 'Waterjet snijden'], $regels->map(fn ($r) => $r->product->naam)->all());
        $this->assertSame('12.50', $regels[1]->aantal);
        $this->assertSame('0.00', $regels[0]->korting_procent);
        $this->assertSame(8500, $regels[0]->verkoopprijs_cent);
        $this->assertSame('uur', $regels[0]->eenheid->naam);
    }

    public function test_regels_gaan_mee_weg_met_pakket(): void
    {
        $arbeid = $this->product(20015, 'Arbeid', 'uur', 8500);
        $pakket = Pakket::create(['nummer' => 2, 'naam' => 'Leuning']);
        $pakket->regels()->create(['volgorde' => 1, 'product_id' => $arbeid->id, 'eenheid_id' => $arbeid->eenheid_id]);

        $pakket->delete();

        $this->assertDatabaseCount('pakketregels', 0);
        $this->assertDatabaseHas('producten', ['nummer' => 20015]);
    }

    public function test_relatie_rollen_en_klantnummer(): void
    {
        $this->relatie();
        $this->relatie(['klantnummer' => 1000002, 'naam' => 'Leverancier B.V.', 'is_klant' => false, 'is_leverancier' => true]);
        $this->relatie(['klantnummer' => 1000003, 'naam' => 'J. Particulier', 'soort' => RelatieSoort::Particulier]);

        $this->assertSame(2, Relatie::klanten()->count());
        $this->assertSame(['Leverancier B.V.'], Relatie::leveranciers()->pluck('naam')->all());
        $this->assertSame(RelatieSoort::Particulier, Relatie::firstWhere('klantnummer', 1000003)->soort);

        $this->expectException(QueryException::class);
        $this->relatie(['naam' => 'Zelfde nummer']);
    }

    public function test_factuur_gaat_naar_gewoon_adres_tenzij_apart_factuuradres(): void
    {
        $gewoon = $this->relatie()->fresh();
        $this->assertSame('Teststraat', $gewoon->factuurAdres()['straat']);
        $this->assertSame('NL', $gewoon->factuurAdres()['land']);
        $this->assertSame(FactuurVia::Email, $gewoon->factuur_via);

        $apart = $this->relatie([
            'klantnummer' => 1000002, 'factuuradres_apart' => true, 'factuur_straat' => 'Postbus',
            'factuur_huisnummer' => '99', 'factuur_postcode' => '1000 AA', 'factuur_plaats' => 'Amsterdam',
            'factuur_via' => FactuurVia::Post,
        ])->fresh();
        $this->assertSame('Postbus', $apart->factuurAdres()['straat']);
        $this->assertSame('Amsterdam', $apart->factuurAdres()['plaats']);
        $this->assertSame('NL', $apart->factuurAdres()['land']);
    }

    public function test_contactpersoon_hoort_bij_relatie(): void
    {
        $relatie = $this->relatie();
        $relatie->contactpersonen()->create(['voornaam' => 'Jan', 'tussenvoegsel' => 'van', 'achternaam' => 'Dijk', 'email' => 'jan@voorbeeld.nl']);

        $persoon = Contactpersoon::first();
        $this->assertSame('Jan van Dijk', $persoon->volledigeNaam());
        $this->assertSame('Testbedrijf B.V.', $persoon->relatie->naam);
        $this->assertTrue($persoon->actief);

        // Relatie met contactpersonen kan niet zomaar weg (we zetten op inactief).
        $this->expectException(QueryException::class);
        $relatie->delete();
    }
}
