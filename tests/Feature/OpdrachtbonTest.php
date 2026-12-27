<?php

namespace Tests\Feature;

use App\Models\Opdracht;
use App\Models\User;
use App\Opdrachten\OpdrachtbonPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Stap 3.3: opdrachtbon (A4) zonder prijzen, met QR om te klokken. */
class OpdrachtbonTest extends TestCase
{
    use RefreshDatabase;

    private User $kantoor;

    private Opdracht $opdracht;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-12 10:00');
        $this->kantoor = User::factory()->kantoor()->create();
        $this->opdracht = Opdracht::create(['nummer' => 20000, 'relatie_naam' => 'Voorbeeld Klant B.V.', 'contactpersoon_naam' => 'Els Vries',
            'onderwerp' => 'Walsen koker', 'klantreferentie' => 'PO-12', 'datum' => '2027-01-06', 'leverdatum' => '2027-01-14', 'map' => 'https://voorbeeld.test/map']);
        $this->opdracht->medewerkers()->attach([User::factory()->werkplaats()->create(['name' => 'Iwan Test'])->id]);
        $a = $this->opdracht->groepen()->create(['volgorde' => 1, 'naam' => 'Walsen', 'omschrijving' => "6 ringen\n2 st. 200 cm", 'aantal' => '3']);
        $a->regels()->create(['volgorde' => 1, 'product_naam' => 'Arbeid', 'aantal' => '6', 'eenheid' => 'uur', 'verkoopprijs_cent' => 8765]);
        $a->regels()->create(['volgorde' => 2, 'product_naam' => 'Materiaal', 'aantal' => '4', 'eenheid' => 'kilo', 'verkoopprijs_cent' => 1234, 'inkoopprijs_cent' => 999]);
        $this->opdracht->groepen()->create(['volgorde' => 2, 'naam' => 'Optie: poedercoaten', 'aantal' => '1', 'is_optie' => true])
            ->regels()->create(['volgorde' => 1, 'product_naam' => 'Inkoop', 'aantal' => '1', 'eenheid' => 'stuks', 'verkoopprijs_cent' => 4321]);
    }

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    public function test_bon_met_alle_gegevens_en_nergens_een_prijs(): void
    {
        $html = view('opdrachten.bon', OpdrachtbonPdf::gegevens($this->opdracht))->render();
        foreach (['WEEK', '>2<', 'Opdracht 20000', 'Walsen koker', 'Voorbeeld Klant B.V.', 'do 14-01-2027', 'Els Vries', 'PO-12',
            'Referentie', 'Uren', '6 uur', 'A · Walsen', '3×', '6 ringen<br />', 'Materiaal intern', 'Overig / opmerkingen',
            'Uren (alleen als klokken niet lukt)', 'data:image/svg+xml;base64,'] as $tekst) {
            $this->assertStringContainsString($tekst, $html);
        }
        // Geen prijzen, ook niet van de optie (die staat niet op de bon).
        $this->assertDoesNotMatchRegularExpression('/€|87,65|12,34|9,99|43,21|EUR/', $html);
        $this->assertStringNotContainsString('poedercoaten', $html);
        $this->assertStringNotContainsString('Iwan Test', $html, 'geen medewerkers op de bon');
        $this->assertStringContainsString('<div class="naam">Voorbeeld Klant B.V.</div>', $html, 'klantnaam eerst en dik');
        $this->assertStringNotContainsString('Ref. klant', $html);
        $this->assertStringNotContainsString('Tekeningen', $html, 'tekeningen komen vaak later; niet op de bon');
        $this->assertStringContainsString('Ja&nbsp;&nbsp;&nbsp; <span class="hokje"></span> Nee', $html);
        $this->assertStringContainsString(route('klokken.opdracht', 20000), OpdrachtbonPdf::klokLink($this->opdracht));
    }

    public function test_bij_nacalculatie_geen_gecalculeerde_uren(): void
    {
        $this->opdracht->update(['factureren_op' => \App\Enums\FacturerenOp::Nacalculatie]);
        $html = view('opdrachten.bon', OpdrachtbonPdf::gegevens($this->opdracht->fresh()))->render();
        $this->assertStringContainsString('Nacalculatie', $html);
        $this->assertStringNotContainsString('<b>Nacalculatie', $html, 'niet vetgedrukt');
        $this->assertStringNotContainsString('6 uur', $html);

        $this->opdracht->update(['factureren_op' => \App\Enums\FacturerenOp::Delen]);
        $this->assertStringContainsString('6 uur', view('opdrachten.bon', OpdrachtbonPdf::gegevens($this->opdracht->fresh()))->render());
    }

    public function test_telefoon_bij_voorkeur_06_anders_vaste_lijn(): void
    {
        $relatie = \App\Models\Relatie::create(['soort' => \App\Enums\RelatieSoort::Bedrijf, 'naam' => 'Voorbeeld Klant B.V.', 'klantnummer' => 1000001, 'telefoon' => '0297-123456']);
        $els = \App\Models\Contactpersoon::create(['relatie_id' => $relatie->id, 'voornaam' => 'Els', 'achternaam' => 'Vries', 'telefoon' => '020-7654321']);
        $this->opdracht->update(['relatie_id' => $relatie->id, 'contactpersoon_id' => $els->id]);
        $telefoon = fn () => OpdrachtbonPdf::telefoon($this->opdracht->fresh());

        $this->assertSame('020-7654321', $telefoon(), 'geen 06: vaste lijn van de contactpersoon');
        $relatie->update(['mobiel' => '06-11112222']);
        $this->assertSame('06-11112222', $telefoon(), '06 van de relatie gaat voor een vaste lijn');
        $els->update(['telefoon' => '+31 6 3333 4444']);
        $this->assertSame('+31 6 3333 4444', $telefoon(), '06 van de contactpersoon eerst, ook in het veld telefoon');
        $this->opdracht->update(['contactpersoon_id' => null]);
        $this->assertSame('06-11112222', $telefoon());
        $relatie->update(['mobiel' => null]);
        $this->assertSame('0297-123456', $telefoon());

        $html = view('opdrachten.bon', OpdrachtbonPdf::gegevens($this->opdracht->fresh()))->render();
        $this->assertStringContainsString('Telefoon', $html);
        $this->assertStringContainsString('0297-123456', $html);
    }

    public function test_bon_printen_en_qr_link(): void
    {
        $this->als($this->kantoor)->get(route('opdrachten.show', 20000))->assertSee(route('opdrachten.bon', 20000));
        $pdf = $this->als($this->kantoor)->get(route('opdrachten.bon', 20000))->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename="Opdrachtbon_20000.pdf"');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        // QR gescand door een medewerker: hij ziet welke opdracht het is, geen prijzen.
        $piet = User::factory()->medewerker()->create();
        $this->als($piet)->get(route('klokken.opdracht', 20000))->assertOk()->assertSee('Walsen koker')->assertDontSee('€');
        $this->get('/k/20000')->assertOk();
        auth()->logout();
        $this->get('/k/20000')->assertRedirect(route('inloggen'));
    }
}
