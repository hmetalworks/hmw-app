<?php

namespace Tests\Feature;

use App\Enums\OfferteStatus;
use App\Enums\RelatieSoort;
use App\Models\Offerte;
use App\Models\Relatie;
use App\Models\User;
use App\Offertes\OffertePdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class OffertePdfTest extends TestCase
{
    use RefreshDatabase;

    private User $kantoor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->kantoor = User::factory()->kantoor()->create();
        File::delete(OffertePdf::handtekeningPad());
    }

    protected function tearDown(): void
    {
        File::delete(OffertePdf::handtekeningPad());
        parent::tearDown();
    }

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    /** Twee vaste groepen (B met aantal 17) en een optie, zoals 18454 in het klein. */
    private function offerte(bool $alleenOpties = false): Offerte
    {
        $relatie = Relatie::create(['soort' => RelatieSoort::Bedrijf, 'naam' => 'Voorbeeld Klant B.V.', 'klantnummer' => 1000001,
            'straat' => 'Voorbeeldweg', 'huisnummer' => '8a', 'postcode' => '1118 AB', 'plaats' => 'Schiphol', 'land' => 'NL']);
        $offerte = Offerte::create(['nummer' => 20000, 'relatie_id' => $relatie->id, 'relatie_naam' => $relatie->naam,
            'contactpersoon_naam' => 'Piet Test', 'onderwerp' => 'Trolley bouwpakket', 'klantreferentie' => 'REF-51',
            'datum' => '2027-01-05', 'geldig_dagen' => 30, 'status' => OfferteStatus::Concept]);
        foreach ([['Afname 1 stuk', '1', 179896, false], ['Afname 17 stuks', '17', 1601038, false], ['Optie: gelast', '1', 145500, true]] as $i => [$naam, $aantal, $prijs, $optie]) {
            $groep = $offerte->groepen()->create(['volgorde' => $i + 1, 'naam' => $naam, 'aantal' => $aantal,
                'is_optie' => $optie || $alleenOpties, 'omschrijving' => "Regel één\nRegel twee"]);
            $groep->regels()->create(['volgorde' => 1, 'product_naam' => 'Arbeid', 'aantal' => '1', 'eenheid' => 'stuks',
                'verkoopprijs_cent' => $prijs, 'inkoopprijs_cent' => 0, 'korting_procent' => '0', 'btw_procent' => 21]);
        }

        return $offerte;
    }

    public function test_gegevens_zoals_gripp_met_opties_apart(): void
    {
        $g = OffertePdf::gegevens($this->offerte());

        $this->assertSame(['Voorbeeld Klant B.V.', 'T.a.v. Piet Test', 'Voorbeeldweg 8a', '1118 AB  Schiphol'], $g['aan']);
        $this->assertSame(['Afname 1 stuk', 'Afname 17 stuks'], array_column($g['vast'], 'naam'));
        $this->assertSame([179896, 94179], array_column($g['vast'], 'prijs_per_stuk'), '€ 16.010,38 / 17 = € 941,79, zoals Gripp');
        $this->assertSame([179896, 1601038], array_column($g['vast'], 'totaal'));
        $this->assertSame(['Optie: gelast'], array_column($g['opties'], 'naam'));
        $this->assertSame(176055, $g['opties'][0]['incl']);
        $this->assertSame(['excl' => 1780934, 'btw' => 373996, 'incl' => 2154930], $g['totalen'], 'optie telt niet mee');
        $this->assertSame('BTW 21%', $g['btwLabel']);
        $this->assertNull($g['handtekening']);
    }

    public function test_regels_tonen_aan_klant_per_groep(): void
    {
        $offerte = $this->offerte();
        $groep = $offerte->groepen()->first();
        $groep->regels()->create(['volgorde' => 2, 'product_naam' => 'Materiaal calculatie', 'omschrijving' => 'RVS 2 mm', 'aantal' => '7.55',
            'eenheid' => 'kg', 'verkoopprijs_cent' => 990, 'inkoopprijs_cent' => 0, 'korting_procent' => '10', 'btw_procent' => 21]);
        $groep->regels()->create(['volgorde' => 3, 'product_naam' => 'Correctie', 'aantal' => '1', 'eenheid' => 'stuks',
            'verkoopprijs_cent' => 0, 'inkoopprijs_cent' => 0, 'korting_procent' => '0', 'btw_procent' => 21]);

        // Standaard uit: alleen de groep.
        $html = view('offertes.pdf', OffertePdf::gegevens($offerte->fresh()))->render();
        $this->assertStringNotContainsString('Materiaal calculatie', $html);

        $groep->update(['regels_tonen' => true]);
        $g = OffertePdf::gegevens($offerte->fresh());
        $this->assertSame(['Arbeid', 'Materiaal calculatie'], array_column($g['vast'][0]['regels'], 'naam'), 'lege regel niet');
        $this->assertSame([], $g['vast'][1]['regels']);
        $html = view('offertes.pdf', $g)->render();
        $this->assertStringContainsString('Materiaal calculatie', $html);
        $this->assertStringContainsString('7,55 kg', $html);
        $this->assertStringContainsString('-10%', $html);
        $this->assertStringContainsString('€ 67,27', $html); // 7,55 × 9,90 − 10%
    }

    public function test_pdf_bekijken(): void
    {
        $this->offerte();
        $this->als($this->kantoor)->get(route('offertes.show', 20000))->assertSee(route('offertes.pdf', 20000));

        $antwoord = $this->als($this->kantoor)->get(route('offertes.pdf', 20000))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="Offerte_20000.pdf"');
        $this->assertStringStartsWith('%PDF-', $antwoord->getContent());

        $html = view('offertes.pdf', OffertePdf::gegevens(Offerte::first()))->render();
        foreach (['OFFERTE', 'Trolley bouwpakket', 'REF-51', '05-01-2027', '30 dagen na datum', 'Afname 17 stuks', '17 stuks', '€ 941,79',
            'Regel één<br />', 'Opties (niet in het totaal)', 'incl. btw € 1.760,55', 'Totaal exclusief btw', '€ 17.809,34', 'BTW 21%',
            '€ 21.549,30', 'Voor akkoord', 'Stefan de Haan'] as $tekst) {
            $this->assertStringContainsString($tekst, $html);
        }
    }

    public function test_alleen_opties_geen_totaal(): void
    {
        $html = view('offertes.pdf', OffertePdf::gegevens($this->offerte(alleenOpties: true)))->render();

        $this->assertStringContainsString('Kies uw optie', $html);
        $this->assertStringNotContainsString('Totaal exclusief btw', $html);
        $this->assertStringNotContainsString('€ 0,00', $html);
    }

    public function test_alleen_kantoor_en_geen_pdf_van_een_concept(): void
    {
        $this->offerte();
        foreach ([User::factory()->werkplaats()->create(), User::factory()->medewerker()->create()] as $gebruiker) {
            $this->als($gebruiker)->get(route('offertes.pdf', 20000))->assertForbidden();
        }
        $this->als($this->kantoor)->get(route('offertes.pdf', 29999))->assertNotFound();
    }

    public function test_naam_en_handtekening_bij_instellingen(): void
    {
        $this->als($this->kantoor)->get(route('instellingen.index'))->assertSee('Offerte-PDF')->assertSee('Nog geen handtekening');

        $this->als($this->kantoor)->post(route('instellingen.handtekening'), [
            'ondertekenaar' => 'Tim Test', 'handtekening' => UploadedFile::fake()->image('krabbel.png', 300, 100),
        ])->assertRedirect(route('instellingen.index'));
        $this->assertFileExists(OffertePdf::handtekeningPad());
        $this->als($this->kantoor)->get(route('instellingen.handtekening.toon'))->assertOk();

        $g = OffertePdf::gegevens($this->offerte());
        $this->assertSame('Tim Test', $g['ondertekenaar']);
        $this->assertSame(OffertePdf::handtekeningPad(), $g['handtekening']);
        $this->assertStringStartsWith('%PDF-', OffertePdf::maak(Offerte::first()), 'PDF met handtekening');

        $this->als($this->kantoor)->post(route('instellingen.handtekening'), ['ondertekenaar' => 'Tim Test', 'handtekening' => UploadedFile::fake()->create('virus.exe', 10)])
            ->assertSessionHasErrors('handtekening');
        $this->als($this->kantoor)->post(route('instellingen.handtekening'), ['ondertekenaar' => 'Tim Test', 'handtekening_weg' => '1']);
        $this->assertFileDoesNotExist(OffertePdf::handtekeningPad());

        $this->als(User::factory()->werkplaats()->create())->post(route('instellingen.handtekening'), ['ondertekenaar' => 'X'])->assertForbidden();
    }
}
