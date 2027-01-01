<?php

namespace Tests\Feature;

use App\Enums\RelatieSoort;
use App\Facturen\FactuurOpbouw;
use App\Facturen\InformerBijwerken;
use App\Models\Opdracht;
use App\Models\Relatie;
use App\Models\User;
use App\Models\Verkoopfactuur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/** Stap 7a: factureren vanuit een opdracht, conceptfactuur in Informer (nep-Informer, verzonnen gegevens). */
class FacturerenTest extends TestCase
{
    use RefreshDatabase;

    private User $kantoor;

    private Relatie $relatie;

    private Opdracht $opdracht;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->travelTo('2027-01-12 10:00');
        config(['informer.api_key' => 'test-sleutel', 'informer.security_code' => 'test-code', 'informer.btw_id' => 21, 'informer.grootboek_id' => 8000, 'informer.btw_verlegd_id' => 99, 'informer.grootboek_verlegd_id' => 8200,
            'informer.sjabloon_id' => 5, 'informer.valuta_id' => 6, 'informer.betaalconditie_standaard' => 30, 'informer.betaalcondities' => [14 => 14, 30 => 30]]);
        $this->kantoor = User::factory()->kantoor()->create(['name' => 'Stefan Test']);
        $this->relatie = Relatie::create(['klantnummer' => 1000001, 'soort' => RelatieSoort::Bedrijf, 'naam' => 'Voorbeeld Staal B.V.',
            'straat' => 'Fabrieksweg', 'huisnummer' => '12a', 'postcode' => '1234 AB', 'plaats' => 'Ergenshoven', 'land' => 'NL',
            'factuur_email' => 'factuur@voorbeeld.test', 'btw_nummer' => 'nl 0000.00.000 B01', 'kvk_nummer' => '1234 5678']);
        $this->opdracht = Opdracht::create(['nummer' => 20010, 'relatie_id' => $this->relatie->id, 'relatie_naam' => $this->relatie->naam,
            'contactpersoon_naam' => 'Els Vries', 'onderwerp' => 'Bak en trap', 'klantreferentie' => 'PO-77', 'datum' => '2027-01-05']);

        $arbeid = ['product_naam' => 'Arbeid', 'omschrijving' => 'Arbeid werkplaats', 'aantal' => '1.75', 'eenheid' => 'uur', 'verkoopprijs_cent' => 8500, 'korting_procent' => '10'];
        $materiaal = ['product_naam' => 'Materiaal calculatie', 'omschrijving' => 'Aluminium 2 mm', 'aantal' => '7.55', 'eenheid' => 'kg', 'verkoopprijs_cent' => 990];
        // A: regels verborgen (zoals meestal): één regel met het groepstotaal, zoals Gripp-factuur 26100 (€ 229,32).
        $a = $this->opdracht->groepen()->create(['volgorde' => 1, 'naam' => 'Bak aluminium', 'omschrijving' => '3 zijden omgezet', 'aantal' => '1']);
        $a->regels()->create(['volgorde' => 1] + $arbeid);
        $a->regels()->create(['volgorde' => 2] + $materiaal);
        $a->regels()->create(['volgorde' => 3, 'product_naam' => 'Waterjet snijden', 'aantal' => '3', 'eenheid' => 'min', 'verkoopprijs_cent' => 190]);
        $a->regels()->create(['volgorde' => 4, 'product_naam' => 'Waterjet starttarief', 'aantal' => '1', 'eenheid' => 'stuks', 'verkoopprijs_cent' => 1500]);
        $a->regels()->create(['volgorde' => 5, 'product_naam' => 'Correctie', 'aantal' => '1', 'eenheid' => 'stuks', 'verkoopprijs_cent' => 0]);
        // B: regels tonen aan klant: kop + losse regels, per regel afgerond zoals Informer (1,75 × 85 − 10% = € 133,88).
        $b = $this->opdracht->groepen()->create(['volgorde' => 2, 'naam' => 'Trap', 'aantal' => '1', 'regels_tonen' => true]);
        $b->regels()->create(['volgorde' => 1] + $arbeid);
        $b->regels()->create(['volgorde' => 2] + $materiaal);
        // C: 17 stuks, € 16.010,38 is niet deelbaar door 17: één regel van het groepstotaal.
        $this->opdracht->groepen()->create(['volgorde' => 3, 'naam' => 'Steunen', 'aantal' => '17'])
            ->regels()->create(['volgorde' => 1, 'product_naam' => 'Arbeid', 'aantal' => '1', 'eenheid' => 'stuks', 'verkoopprijs_cent' => 1601038]);
        // D: optie telt niet mee.
        $this->opdracht->groepen()->create(['volgorde' => 4, 'naam' => 'Optie: coaten', 'aantal' => '1', 'is_optie' => true])
            ->regels()->create(['volgorde' => 1, 'product_naam' => 'Inkoop', 'aantal' => '1', 'eenheid' => 'stuks', 'verkoopprijs_cent' => 50000]);
    }

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    private function nepInformer(): void
    {
        Http::fake([
            'api.informer.eu/v1/relations*' => Http::response(['error' => ['No relations found']]), // zo antwoordt Informer echt
            'api.informer.eu/v1/relation' => Http::response(['id' => 777]),
            'api.informer.eu/v1/relation/*' => Http::response(['id' => 777]),
            'api.informer.eu/v1/invoice/sales' => Http::response(['invoice_id' => 999]),
        ]);
    }

    public function test_factuur_rekent_zoals_informer(): void
    {
        $f = FactuurOpbouw::voor($this->opdracht);

        $this->assertSame(['groep', 'regel', 'groep', 'regel', 'regel', 'regel'], array_column($f->regels, 'soort'));
        $this->assertSame('Bak en trap · HMW20010', $f->regels[0]['omschrijving'], 'kopregel met ons opdrachtnummer');
        $this->assertSame("Bak aluminium\n3 zijden omgezet", $f->regels[1]['omschrijving']);
        $this->assertSame([null, 22932, null, 13388, 7475, 1601038], array_column($f->regels, 'totaal_cent'));
        $this->assertSame('17 stuks – Steunen', $f->regels[5]['omschrijving']);
        $this->assertSame([null, '1.00', null, '1.75', '7.55', '1.00'], array_column($f->regels, 'aantal'));
        $this->assertSame(['excl' => 1644833, 'btw' => 345415, 'incl' => 1990248], $f->totalen());
        $this->assertSame(0, FactuurOpbouw::voor($this->opdracht, true)->totalen()['btw'], 'btw verlegd');
    }

    public function test_voorbeeld_en_conceptfactuur_naar_informer(): void
    {
        $this->nepInformer();
        $this->als($this->kantoor)->get(route('opdrachten.show', 20010))->assertSee(route('opdrachten.factureren', 20010));
        $this->als($this->kantoor)->get(route('opdrachten.factureren', 20010))->assertOk()
            ->assertSeeInOrder(['Bak en trap · HMW20010', 'Bak aluminium', '€ 229,32', 'Trap', 'Arbeid', '€ 133,88', '17 stuks – Steunen', '€ 16.448,33', 'Btw 21%', '€ 19.902,48'])
            ->assertDontSee('Optie: coaten');

        $this->als($this->kantoor)->post(route('opdrachten.factureren.store', 20010), ['datum' => '2027-01-12'])
            ->assertRedirect(route('opdrachten.show', 20010))->assertSessionHas('melding');

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/relation')
            && $r['company_name'] === 'Voorbeeld Staal B.V.' && $r['house_number'] === '12' && $r['house_number_suffix'] === 'a'
            && $r['email_invoice'] === 'factuur@voorbeeld.test' && $r['fax_number'] === '' && $r['bic'] === '' && $r['phone_number'] === ''
            && $r['vat'] === 'NL000000000B01' && $r->header('Apikey') === ['test-sleutel'] && $r->header('Securitycode') === ['test-code']);
        Http::assertSent(function (Request $r) {
            if (! str_ends_with($r->url(), '/invoice/sales')) {
                return false;
            }
            $regels = $r['lines'];

            return $r['relation_id'] === 777 && $r['vat_option'] === 'excl' && $r['reference'] === 'PO-77' && $r['invoice_date'] === '2027-01-12'
                && $r['comment'] === '' && $regels[0]['info'] === true && $regels[0]['description'] === 'Bak en trap · HMW20010'
                && count($regels) === 6 && $regels[2]['info'] === true && $regels[2]['description'] === 'Trap' && $regels[2]['amount'] === '0.00'
                && $r['payment_condition_id'] === 30 && $r['currency_id'] === 6 && $r['template_id'] === 5
                && $regels[1]['amount'] === '229.32' && $regels[1]['qty'] === '1.00' && $regels[1]['description'] === "Bak aluminium\n3 zijden omgezet"
                && $regels[3]['amount'] === '85.00' && $regels[3]['discount'] === '10.00' && $regels[3]['vat_id'] === 21 && $regels[3]['ledger_id'] === 8000;
        });

        $this->assertSame(777, $this->relatie->fresh()->informer_id, 'koppeling bewaard');
        $this->assertNotNull($this->opdracht->fresh()->gearchiveerd_op, 'standaard gearchiveerd na factureren');
        $vf = Verkoopfactuur::firstWhere('informer_id', 999);
        $this->assertSame([null, 'concept', 'app', 1644833, 1990248, 'Stefan Test'], [$vf->nummer, $vf->status, $vf->bron, $vf->excl_cent, $vf->incl_cent, $vf->gemaakt_door]);
        $this->assertSame($this->opdracht->id, $vf->opdracht_id);
        $this->assertSame(['Bak en trap · HMW20010', 'Bak aluminium', 'Trap', 'Arbeid', 'Materiaal calculatie', '17 stuks – Steunen'], $vf->regels->pluck('naam')->all());

        // Op de opdracht en in de lijst: concept, zonder nummer.
        $this->als($this->kantoor)->get(route('opdrachten.show', 20010))->assertSee('Concept')->assertSee($vf->url())->assertSee('€ 16.448,33');
        $this->als($this->kantoor)->get(route('verkoopfacturen.index', ['filter' => 'alle']))->assertSee('concept')->assertSee('Bak en trap')->assertSee($vf->url());
        $this->als($this->kantoor)->get(route('verkoopfacturen.index', ['filter' => 'concept']))->assertSee('Bak en trap');
        $this->als($this->kantoor)->get(route('verkoopfacturen.index', ['filter' => 'open']))->assertDontSee('Bak en trap');
        $this->als($this->kantoor)->get($vf->url())->assertOk()->assertSee('Conceptfactuur')->assertSee('Open in Informer')
            ->assertSeeInOrder(['Bak aluminium', 'Trap', 'Arbeid', '17 stuks – Steunen'])->assertSee('€ 19.902,48');

        // Tweede factuur: relatie al gekoppeld, niet opnieuw zoeken of aanmaken; waarschuwing dat er al een factuur is.
        $this->als($this->kantoor)->get(route('opdrachten.factureren', 20010))->assertSee('Op deze opdracht staat al');
        $vf->update(['informer_id' => 998]); // nep-Informer geeft steeds 999
        $this->opdracht->update(['gearchiveerd_op' => null]);
        $this->als($this->kantoor)->post(route('opdrachten.factureren.store', 20010), ['datum' => '2027-01-13', 'btw_verlegd' => '1', 'archiveren' => '0'])
            ->assertRedirect(route('opdrachten.show', 20010));
        $this->assertNull($this->opdracht->fresh()->gearchiveerd_op, 'deelfactuur: opdracht blijft lopen');
        Http::assertSentCount(5); // 3 bij de eerste; daarna relatie bijwerken + factuur
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && str_ends_with($r->url(), '/relation/777') && $r['vat'] === 'NL000000000B01'
            && $r['company_name'] === 'Voorbeeld Staal B.V.' && ! array_key_exists('firstname', $r->data()) && ! array_key_exists('surname', $r->data()));
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/invoice/sales') && $r['vat_option'] === 'shifted' && $r['relation_id'] === 777
            && $r['lines'][1]['vat_id'] === 99 && $r['lines'][1]['ledger_id'] === 8200);
        $this->assertSame(['8200'], Verkoopfactuur::where('btw_verlegd', true)->sole()->regels->pluck('grootboek')->unique()->values()->all());
    }

    public function test_bestaande_relatie_in_informer_wordt_op_naam_gevonden(): void
    {
        Http::fake([
            'api.informer.eu/v1/relations*' => Http::response(['relation' => ['555' => ['id' => 555, 'company_name' => 'voorbeeld staal b.v.']]]),
            'api.informer.eu/v1/relation/555' => Http::response(['id' => 555]),
            'api.informer.eu/v1/invoice/sales' => Http::response(['invoice_id' => 1000]),
        ]);
        $this->als($this->kantoor)->post(route('opdrachten.factureren.store', 20010), ['datum' => '2027-01-12'])->assertRedirect(route('opdrachten.show', 20010));
        $this->assertSame(555, $this->relatie->fresh()->informer_id);
        Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/relation'));
    }

    public function test_fout_van_informer_netjes_en_niets_bewaard(): void
    {
        Http::fake([
            'api.informer.eu/v1/relation/777' => Http::response(['id' => 777]),
            'api.informer.eu/*' => Http::response(['error' => 'Vat option shifted not allowed']),
        ]);
        $this->relatie->update(['informer_id' => 777]);

        $this->als($this->kantoor)->from(route('opdrachten.factureren', 20010))
            ->post(route('opdrachten.factureren.store', 20010), ['datum' => '2027-01-12', 'btw_verlegd' => '1'])
            ->assertRedirect(route('opdrachten.factureren', 20010))->assertSessionHasErrors(['informer' => 'Informer meldt: Vat option shifted not allowed']);
        $this->assertSame(0, Verkoopfactuur::count());

        $this->assertSame(0, Verkoopfactuur::count());
    }

    public function test_fout_als_lijst_leesbaar(): void
    {
        Http::fake(['api.informer.eu/*' => Http::response(['error' => ['The `SecurityCode` is not set in the header.']])]);
        $this->als($this->kantoor)->post(route('opdrachten.factureren.store', 20010), ['datum' => '2027-01-12'])
            ->assertSessionHasErrors(['informer' => 'Informer meldt: The `SecurityCode` is not set in the header.']);
    }

    public function test_zonder_sleutel_of_klant_geen_factuur(): void
    {
        Http::fake();
        config(['informer.api_key' => null]);
        $this->als($this->kantoor)->get(route('opdrachten.factureren', 20010))->assertSee('nog niet ingesteld');
        $this->als($this->kantoor)->post(route('opdrachten.factureren.store', 20010), ['datum' => '2027-01-12'])->assertSessionHasErrors('informer');

        config(['informer.api_key' => 'test-sleutel']);
        $this->opdracht->update(['relatie_id' => null]);
        $this->als($this->kantoor)->post(route('opdrachten.factureren.store', 20010), ['datum' => '2027-01-12'])
            ->assertSessionHasErrors(['informer' => 'Deze opdracht heeft geen klant uit Relaties. Kies eerst een klant bij Gegevens.']);
        Http::assertNothingSent();
        $this->assertSame(0, Verkoopfactuur::count());
    }

    public function test_alleen_sleutel_zonder_beveiligingscode(): void
    {
        $this->nepInformer();
        config(['informer.security_code' => null]);
        $this->relatie->update(['informer_id' => 777]);
        $this->als($this->kantoor)->post(route('opdrachten.factureren.store', 20010), ['datum' => '2027-01-12'])->assertRedirect(route('opdrachten.show', 20010));
        Http::assertSent(fn (Request $r) => $r->header('Apikey') === ['test-sleutel'] && ! $r->hasHeader('Securitycode'));
    }

    public function test_7b_bijwerken_uit_informer(): void
    {
        $this->nepInformer();
        $this->als($this->kantoor)->post(route('opdrachten.factureren.store', 20010), ['datum' => '2027-01-12']);
        $tweede = Verkoopfactuur::sole();
        $tweede->update(['informer_id' => 1001]);
        $this->als($this->kantoor)->post(route('opdrachten.factureren.store', 20010), ['datum' => '2027-01-13']);
        $eerste = Verkoopfactuur::firstWhere('informer_id', 999);

        // In Informer: de eerste is verstuurd (nummer 27001, € 100 betaald, regel aangepast), de tweede (concept) is verwijderd.
        $betaald = false;
        Http::fake([
            'api.informer.eu/v1/invoice/sales/999' => function () use (&$betaald) {
                return $betaald ? Http::response(['sales' => ['id' => 999, 'number' => '27001', 'concept' => '0',
                    'totals' => ['excl_vat' => '500.00', 'incl_vat' => '605.00', 'paid' => '605.00', 'open' => '0.00']]]) : Http::response(['sales' => ['999' => ['id' => 999, 'number' => '27001', 'concept' => false,
                        'invoice_date' => '2027-01-14', 'expiry_date' => '2027-02-13', 'vat_option' => 'excl', 'reference' => 'PO-77',
                        'url' => 'https://app.informer.eu/invoices/sales/abc', 'totals' => ['excl_vat' => '500.00', 'incl_vat' => '605.00', 'paid' => '100.00', 'open' => '505.00'],
                        'lines' => [['info' => true, 'description' => 'Trap', 'qty' => '0.00', 'amount' => '0.00'],
                            ['info' => false, 'description' => "Bak\nAluminium", 'qty' => '2.00', 'amount' => '250.00', 'discount' => '0.00', 'vat' => ['percentage' => '21.00']]]]]]);
            },
            'api.informer.eu/v1/invoice/sales/1001' => Http::response(['error' => ['No sales invoice found']]),
        ]);

        $this->als($this->kantoor)->from(route('verkoopfacturen.index'))->post(route('verkoopfacturen.bijwerken'))
            ->assertRedirect(route('verkoopfacturen.index'))->assertSessionHas('melding', 'Bijgewerkt uit Informer: 1, 1 verwijderd concept weggehaald.');

        $vf = $eerste->fresh();
        $this->assertSame([27001, 'verzonden', 50000, 60500, 50500, '2027-02-13', 'open'],
            [$vf->nummer, $vf->status, $vf->excl_cent, $vf->incl_cent, $vf->open_cent, $vf->vervaldatum->toDateString(), $vf->betaalstatus()]);
        $this->assertSame([[true, 'Trap', 0], [false, 'Bak', 50000]], $vf->regels->map(fn ($r) => [$r->is_groep, $r->naam, $r->totaalCent()])->all());
        $this->assertNull($tweede->fresh(), 'verwijderd concept weg');
        $this->assertNotNull($this->opdracht->fresh()->gearchiveerd_op, 'nog een factuur over: blijft in het archief');

        $this->als($this->kantoor)->get(route('verkoopfacturen.show', 27001))->assertSee('Open in Informer')->assertSee('€ 605,00');
        $this->als($this->kantoor)->get(route('opdrachten.show', 20010))->assertSee('27001')->assertSee('open');

        // Betaald: daarna wordt hij niet meer opgevraagd.
        $betaald = true;
        $this->artisan('hmw:informer-bijwerken')->assertSuccessful();
        $this->assertSame('betaald', $eerste->fresh()->betaalstatus());
        $this->assertSame(2, $eerste->fresh()->regels()->count(), 'regels blijven als Informer ze niet meestuurt');
        $this->artisan('hmw:informer-bijwerken')->expectsOutput('Bijgewerkt: 0, concept verwijderd: 0.');
        Http::assertSentCount(3); // 2 bij de knop, 1 bij het betalen, daarna niets meer
    }

    public function test_link_naar_de_factuur_in_informer(): void
    {
        $this->assertSame('https://app.informer.eu/invoices/sales/gGCD5pv4', InformerBijwerken::link(['links' => ['web' => 'https://app.informer.eu/invoices/sales/gGCD5pv4']]));
        $this->assertSame('https://app.informer.eu/invoices/sales/abC123', InformerBijwerken::link(['id' => 5, 'hash' => 'abC123']));
        Log::shouldReceive('warning')->once()->with('Informer-factuur zonder webadres; velden: id, number');
        $this->assertNull(InformerBijwerken::link(['id' => 5, 'number' => '3']));
    }

    public function test_klant_bijwerken_mislukt_geeft_melding(): void
    {
        Http::fake([
            'api.informer.eu/v1/relation/777' => Http::response(['error' => ['vat: invalid']]),
            'api.informer.eu/*' => Http::response(['invoice_id' => 1]),
        ]);
        $this->relatie->update(['informer_id' => 777]);
        $this->als($this->kantoor)->post(route('opdrachten.factureren.store', 20010), ['datum' => '2027-01-12'])
            ->assertSessionHasErrors(['informer' => 'Klantgegevens bijwerken in Informer lukte niet. Informer meldt: vat: invalid']);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'invoice'));
    }

    public function test_btw_verlegd_zonder_btw_nummer(): void
    {
        Http::fake();
        $this->relatie->update(['btw_nummer' => null, 'btw_verlegd' => true]);
        $this->als($this->kantoor)->get(route('opdrachten.factureren', 20010))->assertSee('de klant heeft nog geen btw-nummer');
        $this->als($this->kantoor)->post(route('opdrachten.factureren.store', 20010), ['datum' => '2027-01-12', 'btw_verlegd' => '1'])
            ->assertSessionHasErrors(['informer' => 'Voor btw verlegd moet het btw-nummer van de klant op de factuur. Vul het eerst in bij de relatie.']);
        Http::assertNothingSent();
    }

    public function test_open_in_informer_vraagt_adres_op(): void
    {
        $this->nepInformer();
        $this->als($this->kantoor)->post(route('opdrachten.factureren.store', 20010), ['datum' => '2027-01-12']);
        $vf = Verkoopfactuur::sole();
        $this->assertNull($vf->pdf_url);
        $this->als($this->kantoor)->get($vf->url())->assertSee(route('verkoopfacturen.informer', $vf));

        Http::fake(['api.informer.eu/v1/invoice/sales/999' => Http::response(['sales' => ['id' => 999, 'concept' => true,
            'url' => 'https://app.informer.eu/invoices/sales/Xy12ab']])]);
        $this->als($this->kantoor)->get(route('verkoopfacturen.informer', $vf))->assertRedirect('https://app.informer.eu/invoices/sales/Xy12ab');
        $this->assertSame('https://app.informer.eu/invoices/sales/Xy12ab', $vf->fresh()->pdf_url);
        // Tweede keer: niet opnieuw vragen.
        $this->als($this->kantoor)->get(route('verkoopfacturen.informer', $vf))->assertRedirect('https://app.informer.eu/invoices/sales/Xy12ab');
        Http::assertSentCount(1);
    }

    public function test_verwijderd_concept_haalt_opdracht_uit_archief(): void
    {
        $this->nepInformer();
        $this->als($this->kantoor)->post(route('opdrachten.factureren.store', 20010), ['datum' => '2027-01-12']);
        $this->assertNotNull($this->opdracht->fresh()->gearchiveerd_op);

        Http::fake(['api.informer.eu/v1/invoice/sales/999' => Http::response(['error' => ['No sales invoice found']])]);
        $this->als($this->kantoor)->post(route('verkoopfacturen.bijwerken'));
        $this->assertSame(0, Verkoopfactuur::count());
        $this->assertNull($this->opdracht->fresh()->gearchiveerd_op, 'terug uit het archief');
    }

    public function test_werkplaats_kan_niet_factureren(): void
    {
        $werkplaats = User::factory()->werkplaats()->create();
        $this->als($werkplaats)->get(route('opdrachten.factureren', 20010))->assertForbidden();
        $this->als($werkplaats)->post(route('opdrachten.factureren.store', 20010), ['datum' => '2027-01-12'])->assertForbidden();
        $this->als($werkplaats)->get(route('opdrachten.show', 20010))->assertDontSee('Factureren');
        $this->als($werkplaats)->post(route('verkoopfacturen.bijwerken'))->assertForbidden();
    }

    public function test_btw_verlegd_vinkje_bij_relatie(): void
    {
        $this->relatie->update(['btw_verlegd' => true]);
        $this->als($this->kantoor)->get(route('opdrachten.factureren', 20010))->assertSee('Btw verlegd')->assertSeeInOrder(['Totaal incl. btw', '€ 16.448,33']);
        $this->als($this->kantoor)->get(route('relaties.show', $this->relatie))->assertSee('Verlegd');
    }
}
