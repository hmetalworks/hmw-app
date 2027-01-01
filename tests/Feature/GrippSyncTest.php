<?php

namespace Tests\Feature;

use App\Enums\FactuurVia;
use App\Enums\GrootboekSoort;
use App\Enums\OfferteStatus;
use App\Enums\RelatieSoort;
use App\Models\Contactpersoon;
use App\Models\GrippUur;
use App\Models\Grootboekrekening;
use App\Models\Inkoopfactuur;
use App\Models\Inkoopfactuurbijlage;
use App\Models\Klokregel;
use App\Models\Offerte;
use App\Models\Offertegroep;
use App\Models\Offerteregel;
use App\Models\Opdracht;
use App\Models\Pakket;
use App\Models\Pakketregel;
use App\Models\Product;
use App\Models\Relatie;
use App\Models\User;
use App\Models\Verkoopfactuur;
use App\Offertes\Berekening;
use App\Planning\Weekplanning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Gripp wordt nagebootst met verzonnen gegevens; er gaat geen echt verzoek naar Gripp.
 */
class GrippSyncTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, list<array<string, mixed>>> */
    private array $gripp = [];

    /** Wat de nagebootste Gripp antwoordt; tests kunnen dit vervangen. */
    private \Closure $antwoord;

    protected function setUp(): void
    {
        parent::setUp();
        config(['gripp.token' => 'test-sleutel', 'gripp.pauze_ms' => 0, 'gripp.url' => 'https://gripp.test/api']);
        Carbon::setTestNow(Carbon::parse('2026-12-21 21:00', 'Europe/Amsterdam')); // maandagavond
        $this->gripp = $this->voorbeeld();

        $this->antwoord = function (Request $request) {
            $aanroep = $request->data()[0];
            [$onderdeel] = explode('.', $aanroep['method']);
            $rijen = $this->gripp[$onderdeel] ?? [];

            foreach ($aanroep['params'][0] as $filter) {
                if ($filter['operator'] === 'in') {
                    $veld = str_ends_with($filter['field'], '.offerprojectbase') ? fn ($r) => $r['offerprojectbase']['id'] : fn ($r) => $r['id'];
                    $rijen = array_values(array_filter($rijen, fn ($r) => in_array($veld($r), $filter['value'])));
                }
                if ($filter['operator'] === 'greaterequals' && $onderdeel === 'hour') {
                    $rijen = array_values(array_filter($rijen, fn ($r) => ($r[explode('.', $filter['field'])[1]]['date'] ?? '') >= $filter['value']));
                }
            }

            return Http::response([['id' => $aanroep['id'], 'result' => [
                'rows' => $rijen, 'count' => count($rijen), 'start' => 0,
                'next_start' => count($rijen), 'more_items_in_collection' => false,
            ], 'error' => null]]);
        };
        Http::fake(fn (Request $request) => ($this->antwoord)($request));
    }

    private function voorbeeld(): array
    {
        $eenheid = fn ($id, $naam) => ['id' => $id, 'searchname' => $naam];
        $btw21 = ['id' => 27, 'searchname' => 'BTW 21%'];

        return [
            'ledger' => [
                ['id' => 20464, 'number' => '80000', 'name' => 'Omzet', 'active' => true,
                    'type' => ['id' => 1], 'debitcredit' => ['id' => 2], 'categorie' => ['searchname' => 'Omzet']],
                ['id' => 20386, 'number' => '02100', 'name' => 'Bedrijfsgebouwen', 'active' => false,
                    'type' => ['id' => 2], 'debitcredit' => ['id' => 1], 'categorie' => null],
            ],
            'packet' => [
                ['id' => 19, 'number' => 19, 'name' => 'A-Opdracht / offerte calculeren', 'hidedetails' => true,
                    'archived' => false, 'unit' => $eenheid(3, 'stuks'), 'internalnote' => 'Pakket t.b.v. calculatie',
                    'packetlines' => [
                        ['id' => 124, '_ordering' => 2, 'product' => ['id' => 946], 'amount' => 0, 'sellingprice' => '1.90',
                            'buyingprice' => '1.00', 'discount' => 0, 'description' => '<br>', 'unit' => $eenheid(215, 'Minuten')],
                        ['id' => 123, '_ordering' => 1, 'product' => ['id' => 57], 'amount' => 0, 'sellingprice' => '85.00',
                            'buyingprice' => '0.00', 'discount' => 0, 'description' => '&nbsp;Arbeid werkplaats&nbsp;medewerker<br>Ma&amp;di <b>alleen</b>', 'unit' => $eenheid(1, 'uur')],
                    ]],
                ['id' => 9, 'number' => 9, 'name' => 'Oud pakket', 'archived' => true, 'unit' => $eenheid(3, 'stuks'),
                    'packetlines' => [['id' => 900, '_ordering' => 1, 'product' => ['id' => 500], 'amount' => 1,
                        'sellingprice' => '10.00', 'buyingprice' => '0.00', 'discount' => 0]]],
            ],
            'offerprojectline' => [
                ['id' => 1, 'product' => ['id' => 2, 'discr' => 'dummyproduct']],
                ['id' => 2, 'product' => ['id' => 57, 'discr' => 'verkoopproduct']],
                ['id' => 3, 'product' => ['id' => 700, 'discr' => 'verkoopproduct']],
            ],
            'product' => [
                $this->product(57, 20015, 'Arbeid', '85.00', '0.00', $eenheid(1, 'uur')),
                $this->product(946, 20946, 'Waterjet snijden', '1.90', '1.00', $eenheid(215, 'Minuten')),
                $this->product(700, 20700, 'Lasbocht', '12.5', '7.35', $eenheid(3, 'stuks')),
                $this->product(500, 20500, 'Oud product', '10.00', '0.00', $eenheid(3, 'stuks')),
            ],
            'company' => [
                $this->bedrijf(['id' => 1, 'customernumber' => 1000001, 'companyname' => 'Voorbeeld Staal B.V.',
                    'companyroles' => [['id' => '2']], 'visitingaddress_country' => 'Nederland',
                    'postaddress' => ['id' => 2], 'postaddress_street' => 'Postbus', 'postaddress_streetnumber' => '12',
                    'postaddress_zipcode' => '1000 AA', 'postaddress_city' => 'Amsterdam', 'postaddress_country' => 'NL',
                    'invoicesendby' => ['id' => 1]]),
                $this->bedrijf(['id' => 2, 'customernumber' => 1000001, 'companyname' => 'Dubbel Nummer B.V.',
                    'companyroles' => [['id' => '3']], 'visitingaddress_country' => 'Belgie']),
                $this->bedrijf(['id' => 3, 'customernumber' => 1000003, 'companyname' => 'J. Jansen',
                    'relationtype' => ['id' => 2], 'salutation' => ['id' => 1], 'firstname' => 'Jan', 'lastname' => 'Jansen',
                    'visitingaddress_country' => '', 'postaddress' => ['id' => 2],
                    'postaddress_street' => 'Teststraat ', 'postaddress_zipcode' => '1234ab']),
            ],
            'contact' => [
                ['id' => 11, 'company' => ['id' => 1], 'salutation' => ['id' => 2], 'firstname' => 'Els',
                    'infix' => 'de', 'lastname' => 'Vries', 'email' => 'els@voorbeeld.test', 'active' => true, 'showoncompanycard' => true],
                ['id' => 12, 'company' => ['id' => 999], 'firstname' => 'Zonder', 'lastname' => 'Relatie', 'active' => true],
            ],
            'offer' => [$this->offerte()],
            'project' => [$this->opdracht()],
            'invoice' => [$this->factuur(3763, 26100, '2026-12-07', '229.32', '277.48', '277.48'),
                $this->factuur(3500, 25200, '2025-03-10', '100.00', '121.00', '0.00')],
            // Geschreven uren: twee op opdracht 4266, één op een opdracht die niet in de app staat.
            'hour' => [
                $this->uur(501, 4266, '2026-12-14', 3.5),
                $this->uur(502, 4266, '2026-12-15', 2.25),
                $this->uur(503, 9999, '2026-12-15', 8),
                // Waterjet-tijd: geschreven op de regel Waterjet snijden (eenheid Minuten), telt niet als uren.
                $this->uur(505, 4266, '2026-12-15', 45) + ['offerprojectline' => ['id' => 3]],
            ],
        ];
    }

    /** Verzonnen verkoopfactuur: groepregel + twee regels, op opdracht 4266. */
    private function factuur(int $id, int $nummer, string $datum, string $excl, string $incl, string $open): array
    {
        $d = fn ($x) => ['date' => $x.' 00:00:00.000000'];
        $regel = fn ($volgorde, $type, $product, $aantal, $prijs, $korting, $extra = []) => [
            '_ordering' => $volgorde, 'rowtype' => ['id' => $type], 'amount' => $aantal, 'sellingprice' => $prijs, 'discount' => $korting,
            'product' => ['id' => 1, 'searchname' => $product], 'unit' => ['id' => 1, 'searchname' => 'uur'],
            'vat' => ['id' => 27, 'searchname' => 'BTW 21%'], 'project' => ['id' => 4266],
            'ledger' => ['id' => 20464, 'searchname' => 'Omzet - Omzet geproduceerde goederen (80000)'], 'description' => '',
        ] + $extra;

        return ['id' => $id, 'number' => $nummer, 'date' => $d($datum), 'expirydate' => $d(substr($datum, 0, 8).'28'),
            'subject' => 'Testfactuur '.$nummer, 'clientreference' => 'REF-'.$nummer, 'description' => '<p>Test</p>',
            'status' => ['id' => 3, 'searchname' => 'Verzonden'], 'company' => ['id' => 1, 'searchname' => 'Voorbeeld Staal B.V.'],
            'contact' => ['id' => 11, 'searchname' => 'Voorbeeld Staal B.V. - Els de Vries'],
            'totalincldiscountexclvat' => $excl, 'totalinclvat' => $incl, 'totalopeninclvat' => $open,
            'createdon' => $d($datum), 'updatedon' => null, 'directpdfurl' => 'https://gripp.test/pdf/'.$nummer,
            'invoicelines' => [
                $regel(2, 1, 'Arbeid (20015)', 1.75, '85.00', 10, ['description' => 'Arbeid werkplaats<p>lassen</p>']),
                $regel(1, 2, 'Groep', 1, '0.00', 0, ['additionalsubject' => 'Bak aluminium']),
                $regel(3, 1, 'Materiaal calculatie (20328)', 7.55, '9.90', 0),
            ]];
    }

    private function uur(int $id, int $opdracht, string $datum, float $uren, string $gewijzigd = '2026-12-15 16:00:00'): array
    {
        return ['id' => $id, 'offerprojectbase' => ['id' => $opdracht], 'employee' => ['id' => 7, 'searchname' => 'Test Medewerker'],
            'date' => ['date' => $datum.' 00:00:00.000000'], 'amount' => $uren, 'status' => ['id' => 'DEFINITIVE'],
            'createdon' => ['date' => '2026-12-15 16:00:00.000000'], 'updatedon' => ['date' => $gewijzigd.'.000000']];
    }

    /** Verzonnen opdracht zoals Gripp die geeft (pakket 19, leverdatum in deliverydate). */
    private function opdracht(): array
    {
        $o = $this->offerte();

        return [
            'id' => 4266, 'number' => 18478, 'name' => 'Deurkrukken verlengen', 'clientreference' => 'BEST-1',
            'startdate' => ['date' => '2026-12-24 00:00:00.000000'], 'createdon' => ['date' => '2026-12-24 12:57:26.000000'],
            'deadline' => null, 'deliverydate' => ['date' => '2027-01-15 00:00:00.000000'],
            'archived' => false, 'archivedon' => null,
            'company' => ['id' => 1, 'searchname' => 'Voorbeeld Staal B.V.'],
            'contact' => ['id' => 11, 'searchname' => 'Voorbeeld Staal B.V. - Els de Vries'],
            'description' => '<p>3 paar krukken verlengen.</p>',
            'projectlines' => array_slice($o['offerlines'], 2),
        ];
    }

    /** Verzonnen offerte: twee groepen, regels door elkaar aangeleverd (Gripp-volgorde via _ordering). */
    private function offerte(): array
    {
        $regel = fn ($id, $volgorde, $product, $aantal, $verkoop, $inkoop, $korting, $eenheid, $omschrijving = '') => [
            'id' => $id, '_ordering' => $volgorde, 'rowtype' => ['id' => 1, 'searchname' => 'NORMAAL'],
            'product' => $product, 'amount' => $aantal, 'sellingprice' => $verkoop, 'buyingprice' => $inkoop,
            'discount' => $korting, 'unit' => $eenheid, 'vat' => ['id' => 27, 'searchname' => 'BTW 21%'],
            'description' => $omschrijving, 'additionalsubject' => '',
        ];
        $groep = fn ($id, $volgorde, $naam, $aantal) => [
            'id' => $id, '_ordering' => $volgorde, 'rowtype' => ['id' => 2, 'searchname' => 'GROEPLABEL'],
            'product' => ['id' => 2, 'searchname' => 'Groep', 'discr' => 'dummyproduct'], 'amount' => $aantal,
            'sellingprice' => '0.00', 'buyingprice' => '0.00', 'discount' => 0, 'unit' => ['id' => 3, 'searchname' => 'stuks'],
            'additionalsubject' => $naam, 'description' => '<p>Hek&nbsp;volgens tekening</p>',
        ];
        $arbeid = ['id' => 57, 'searchname' => 'Arbeid (20015)', 'discr' => 'verkoopproduct'];
        $waterjet = ['id' => 946, 'searchname' => 'Waterjet snijden (20946)', 'discr' => 'verkoopproduct'];

        return [
            'id' => 4000, 'number' => 18001, 'name' => 'Hekwerk', 'clientreference' => 'REF-1',
            'date' => ['date' => '2026-11-03 00:00:00.000000'], 'createdon' => ['date' => '2026-11-03 10:00:00.000000'],
            'status' => ['id' => 9, 'searchname' => 'Verzonden'], 'acceptancestatus' => null, 'phase' => ['searchname' => 'Acquisitie'],
            'validity' => ['id' => 1, 'searchname' => 'Standaard (offerte 30 dagen geldig)'],
            'company' => ['id' => 1, 'searchname' => 'Voorbeeld Staal B.V.'],
            'contact' => ['id' => 11, 'searchname' => 'Voorbeeld Staal B.V. - Els de Vries'],
            'description' => '<br>', 'totalexclvat' => '3952.50', 'totalinclvat' => '4782.53',
            'offerlines' => [
                $groep(10, 4, 'Optie: hek 3 stuks', 3),
                $regel(11, 5, $arbeid, 39.666666666667, '85.00', '0.00', 10, ['id' => 1, 'searchname' => 'uur'], 'Lassen 2 u'),
                $groep(1, 1, 'Hek 1 stuk', 1),
                $regel(2, 2, $arbeid, 12, '85.00', '0.00', 10, ['id' => 1, 'searchname' => 'uur']),
                $regel(3, 3, $waterjet, 0, '1.90', '1.00', 0, ['id' => 215, 'searchname' => 'Minuten']),
            ],
        ];
    }

    private function product(int $id, int $nummer, string $naam, string $verkoop, string $inkoop, array $eenheid): array
    {
        return ['id' => $id, 'number' => $nummer, 'name' => $naam, 'sellingprice' => $verkoop, 'buyingprice' => $inkoop,
            'unit' => $eenheid, 'vat' => ['id' => 27, 'searchname' => 'BTW 21%'], 'ledger' => ['id' => 20464],
            'archived' => false, 'discr' => 'verkoopproduct', 'description' => '', 'internalnote' => ''];
    }

    private function bedrijf(array $velden): array
    {
        return array_merge([
            'relationtype' => ['id' => 1], 'companyroles' => [], 'active' => true, 'salutation' => null,
            'visitingaddress_street' => 'Teststraat', 'visitingaddress_streetnumber' => '1',
            'visitingaddress_zipcode' => '1234 AB', 'visitingaddress_city' => 'Teststad',
            'postaddress' => ['id' => 1], 'invoicesendto' => ['id' => 1], 'invoicesendby' => ['id' => 2],
            'notes' => '', 'termofpayment' => null, 'termofpayment_purchaseinvoice' => 30,
        ], $velden);
    }

    public function test_weigert_tijdens_werktijd_zonder_gripp_te_benaderen(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00', 'Europe/Amsterdam')); // dinsdagochtend

        $this->artisan('hmw:gripp-sync')->expectsOutputToContain('werktijd')->assertFailed();
        Http::assertNothingSent();
    }

    public function test_zonder_sleutel_een_nette_melding(): void
    {
        config(['gripp.token' => null]);

        $this->artisan('hmw:gripp-sync')->expectsOutputToContain('GRIPP_API_TOKEN')->assertFailed();
        Http::assertNothingSent();
    }

    public function test_eerste_sync_haalt_alles_goed_binnen(): void
    {
        $this->artisan('hmw:gripp-sync')->assertSuccessful();

        // Grootboek
        $this->assertSame(2, Grootboekrekening::count());
        $this->assertSame(GrootboekSoort::Balans, Grootboekrekening::firstWhere('nummer', '02100')->soort);
        $this->assertFalse(Grootboekrekening::firstWhere('nummer', '02100')->actief);

        // Producten: uit actief pakket + gebruikt sinds 2026; niet uit gearchiveerd pakket, geen dummy.
        $this->assertEqualsCanonicalizing([20015, 20946, 20700], Product::pluck('nummer')->all());
        $lasbocht = Product::firstWhere('nummer', 20700);
        $this->assertSame(1250, $lasbocht->verkoopprijs_cent);
        $this->assertSame(735, $lasbocht->inkoopprijs_cent);
        $this->assertSame('80000', $lasbocht->grootboekrekening->nummer);
        $this->assertSame(21, $lasbocht->btwTarief->percentage);
        $this->assertSame('minuten', Product::firstWhere('nummer', 20946)->eenheid->naam);

        // Pakketten: alleen actief, regels in Gripp-volgorde.
        $this->assertSame([19], Pakket::pluck('nummer')->all());
        $regels = Pakket::firstWhere('nummer', 19)->regels;
        $this->assertSame(['Arbeid', 'Waterjet snijden'], $regels->map(fn ($r) => $r->product->naam)->all());
        $this->assertSame([8500, 190], $regels->pluck('verkoopprijs_cent')->all());
        $this->assertSame(100, $regels[1]->inkoopprijs_cent);
        $this->assertSame("Arbeid werkplaats medewerker\nMa&di alleen", $regels[0]->omschrijving, 'HTML uit Gripp wordt gewone tekst');
        $this->assertNull($regels[1]->omschrijving, 'alleen <br> is leeg');
        $this->assertTrue(Pakket::firstWhere('nummer', 19)->details_verbergen);

        // Relaties
        $staal = Relatie::firstWhere('gripp_id', 1);
        $this->assertSame(1000001, $staal->klantnummer);
        $this->assertTrue($staal->is_klant);
        $this->assertSame('NL', $staal->land);
        $this->assertTrue($staal->factuuradres_apart);
        $this->assertSame('Postbus', $staal->factuurAdres()['straat']);
        $this->assertSame(FactuurVia::Post, $staal->factuur_via);

        $dubbel = Relatie::firstWhere('gripp_id', 2);
        $this->assertNull($dubbel->klantnummer);
        $this->assertStringContainsString('klantnummer 1000001', $dubbel->notitie);
        $this->assertTrue($dubbel->is_leverancier);
        $this->assertSame('BE', $dubbel->land);
        $this->assertSame(30, $dubbel->betaaltermijn_inkoop_dagen);

        $particulier = Relatie::firstWhere('gripp_id', 3);
        $this->assertSame(RelatieSoort::Particulier, $particulier->soort);
        $this->assertSame('Jan', $particulier->voornaam);
        $this->assertSame('NL', $particulier->land);
        $this->assertFalse($particulier->factuuradres_apart, 'zelfde adres, alleen anders geschreven');

        // Contactpersonen: zonder bekende relatie overgeslagen.
        $this->assertSame(1, Contactpersoon::count());
        $this->assertSame('Els de Vries', Contactpersoon::first()->volledigeNaam());
        $this->assertSame('Voorbeeld Staal B.V.', Contactpersoon::first()->relatie->naam);

        // Status per onderdeel bewaard.
        $this->assertSame(1, DB::table('gripp_sync_status')->where('onderdeel', 'contactpersonen')->value('overgeslagen'));
        $this->assertSame(3, DB::table('gripp_sync_status')->where('onderdeel', 'relaties')->value('nieuw'));
        $this->assertStringContainsString('1000001', DB::table('gripp_sync_status')->where('onderdeel', 'relaties')->value('melding'));
    }

    public function test_relatie_uit_de_app_houdt_haar_klantnummer(): void
    {
        // In de app aangemaakt (geen gripp_id) met 1000003; Gripp geeft dat nummer later aan J. Jansen.
        $app = Relatie::create(['klantnummer' => 1000003, 'soort' => RelatieSoort::Bedrijf, 'naam' => 'Nieuw In De App B.V.']);
        $this->artisan('hmw:gripp-sync')->assertSuccessful();

        $this->assertSame(1000003, $app->fresh()->klantnummer);
        $jansen = Relatie::firstWhere('gripp_id', 3);
        $this->assertNull($jansen->klantnummer);
        $this->assertStringContainsString('klantnummer 1000003 is al in gebruik', $jansen->notitie);
        $this->assertStringContainsString('1000003', DB::table('gripp_sync_status')->where('onderdeel', 'relaties')->value('melding'));
    }

    public function test_offertes_met_groepen_en_regels_zoals_in_gripp(): void
    {
        $this->artisan('hmw:gripp-sync')->assertSuccessful();

        $offerte = Offerte::firstWhere('nummer', 18001);
        $this->assertSame('Hekwerk', $offerte->onderwerp);
        $this->assertSame(OfferteStatus::Verzonden, $offerte->status);
        $this->assertSame('Voorbeeld Staal B.V.', $offerte->relatie->naam);
        $this->assertSame('Els de Vries', $offerte->contactpersoon_naam);
        $this->assertSame('2026-11-03', $offerte->datum->toDateString());
        $this->assertSame(30, $offerte->geldig_dagen);
        $this->assertNull($offerte->omschrijving);

        // Groepen en regels in Gripp-volgorde.
        $groepen = $offerte->groepen;
        $this->assertSame(['Hek 1 stuk', 'Optie: hek 3 stuks'], $groepen->pluck('naam')->all());
        $this->assertSame([false, true], $groepen->pluck('is_optie')->all(), 'naam begint met "Optie"');
        $this->assertSame('Hek volgens tekening', $groepen[0]->omschrijving);
        $this->assertSame(['Arbeid', 'Waterjet snijden'], $groepen[0]->regels->pluck('product_naam')->all());
        $this->assertSame([20015, 20946], $groepen[0]->regels->pluck('product_nummer')->all());
        $this->assertSame('minuten', $groepen[0]->regels[1]->eenheid);
        $this->assertSame('39.666666666667', rtrim($groepen[1]->regels[0]->aantal, '0'), 'aantal zo precies als Gripp');
        $this->assertSame('3', rtrim(rtrim($groepen[1]->aantal, '0'), '.'));

        // Totalen tot op de cent gelijk aan Gripp (Gripp telt de optie mee).
        $this->assertSame(['excl' => 395250, 'btw' => 83003, 'incl' => 478253], $offerte->totalen(metOpties: true));
        $this->assertSame(91800, $offerte->totalen()['excl'], 'zonder optie');
        $this->assertTrue($offerte->gelijkAanGripp());
    }

    public function test_offerte_twee_keer_ophalen_geeft_geen_dubbele_regels(): void
    {
        $this->artisan('hmw:gripp-sync')->assertSuccessful();
        $this->gripp['offer'][0]['offerlines'][1]['amount'] = 40;
        Carbon::setTestNow(Carbon::parse('2026-12-22 21:00', 'Europe/Amsterdam'));
        $this->artisan('hmw:gripp-sync')->assertSuccessful();

        $this->assertSame(1, Offerte::count());
        $this->assertSame(3, Offerteregel::whereIn('offertegroep_id', Offertegroep::whereNotNull('offerte_id')->pluck('id'))->count());
        $this->assertSame('40', rtrim(rtrim(Offerte::first()->groepen[1]->regels[0]->aantal, '0'), '.'));
    }

    public function test_verkoopfacturen_archief_alle_jaren_alleen_inzien(): void
    {
        $this->artisan('hmw:gripp-sync')->assertSuccessful();
        $f = Verkoopfactuur::firstWhere('nummer', 26100);
        $this->assertSame([22932, 27748, 27748, 4816], [$f->excl_cent, $f->incl_cent, $f->open_cent, $f->btwCent()]);
        $this->assertSame('Voorbeeld Staal B.V.', $f->relatie->naam);
        $this->assertSame('Els de Vries', $f->contactpersoon_naam);
        $this->assertSame(18478, $f->opdracht->nummer);
        $this->assertSame(['Bak aluminium', 'Arbeid', 'Materiaal calculatie'], $f->regels->pluck('naam')->all());
        $this->assertSame([true, false, false], $f->regels->pluck('is_groep')->all());
        $this->assertSame(['80000', 13388, 7475], [$f->regels[1]->grootboek, $f->regels[1]->totaalCent(), $f->regels[2]->totaalCent()]);
        $this->assertSame('open', $f->betaalstatus()); // vervaldatum 28-12-2026, nu 21-12-2026
        $this->assertSame('betaald', Verkoopfactuur::firstWhere('nummer', 25200)->betaalstatus());

        $kantoor = User::factory()->kantoor()->create();
        $als = fn ($u) => $this->actingAs($u)->withSession(['ingelogd_op' => now()->getTimestamp()]);
        $als($kantoor)->get(route('verkoopfacturen.index', ['filter' => 'alle']))->assertOk()->assertSeeInOrder(['26100', '25200'])->assertSee('2 facturen');
        $als($kantoor)->get(route('verkoopfacturen.index', ['jaar' => 2025, 'filter' => 'alle']))->assertSee('25200')->assertDontSee('Testfactuur 26100');
        $als($kantoor)->get(route('verkoopfacturen.index'))->assertSeeInOrder(['Open', 'Te laat', 'Concept', 'Betaald', '1', 'Alle', '2']);
        $als($kantoor)->get(route('verkoopfacturen.index', ['filter' => 'betaald']))->assertSee('25200')->assertDontSee('Testfactuur 26100');
        $als($kantoor)->get(route('verkoopfacturen.show', 26100))->assertOk()
            ->assertSee('Bak aluminium')->assertSee('€ 133,88')->assertSee('€ 277,48')->assertSee('REF-26100');
        $als($kantoor)->get(route('verkoopfacturen.pdf', 26100))->assertRedirect('https://gripp.test/pdf/26100');

        // Werkplaats ziet nergens bedragen: geen toegang.
        $als(User::factory()->werkplaats()->create())->get(route('verkoopfacturen.index'))->assertForbidden();
    }

    public function test_geschreven_uren_uit_gripp_tellen_mee_bij_geklokt(): void
    {
        $this->artisan('hmw:gripp-sync')->assertSuccessful();
        $opdracht = Opdracht::firstWhere('nummer', 18478);
        $this->assertSame(5.75, $opdracht->grippUrenTotaal());
        $this->assertSame(45, $opdracht->grippWaterjetMinuten(), 'waterjet-minuten tellen niet als uren');
        $this->assertSame(3, GrippUur::count(), 'uren op een onbekende opdracht worden overgeslagen');
        $this->assertNotNull($opdracht->fresh()->gripp_uren_op);
        Http::assertSent(fn (Request $r) => $r->data()[0]['method'] === 'hour.get'
            && ($r->data()[0]['params'][0][0] ?? null) === ['field' => 'hour.offerprojectbase', 'operator' => 'in', 'value' => [4266]]);

        // Telt mee bij Geklokt (opdracht en planning), samen met wat in de app geklokt is.
        $piet = User::factory()->medewerker()->create();
        Klokregel::create(['user_id' => $piet->id, 'opdracht_id' => $opdracht->id, 'start' => '2026-12-21 07:30', 'stop' => '2026-12-21 09:30']);
        $kantoor = User::factory()->kantoor()->create();
        $this->actingAs($kantoor)->withSession(['ingelogd_op' => now()->getTimestamp()])
            ->get(route('opdrachten.show', 18478))->assertOk()->assertSee('7,75')->assertSee('waarvan 5,75 u eerder in Gripp geschreven')->assertSee('waterjet 45 min in Gripp');
        $this->assertEqualsWithDelta(7.75, Weekplanning::klussen()->first()['geklokt'], 0.001);

        // Volgende keer alleen gewijzigde uren; een aangepast uur wordt bijgewerkt, niet dubbel geteld.
        $this->gripp['hour'][1] = $this->uur(502, 4266, '2026-12-15', 4, '2026-12-22 15:00:00');
        $this->gripp['hour'][] = $this->uur(504, 4266, '2026-12-22', 1, '2026-12-22 15:00:00');
        Carbon::setTestNow(Carbon::parse('2026-12-22 21:00', 'Europe/Amsterdam'));
        $this->artisan('hmw:gripp-sync')->assertSuccessful();
        $this->assertSame(8.5, $opdracht->grippUrenTotaal());
        $this->assertSame(4, GrippUur::count());
        Http::assertSent(fn (Request $r) => $r->data()[0]['method'] === 'hour.get'
            && ($r->data()[0]['params'][0][0]['field'] ?? null) === 'hour.updatedon');
    }

    public function test_opdrachten_uit_gripp_alleen_inzien_en_app_gegevens_blijven(): void
    {
        $this->artisan('hmw:gripp-sync')->assertSuccessful();

        $opdracht = Opdracht::firstWhere('nummer', 18478);
        $this->assertSame('Deurkrukken verlengen', $opdracht->onderwerp);
        $this->assertSame('Voorbeeld Staal B.V.', $opdracht->relatie->naam);
        $this->assertSame('Els de Vries', $opdracht->contactpersoon_naam);
        $this->assertSame(['2026-12-24', '2027-01-15'], [$opdracht->datum->toDateString(), $opdracht->leverdatum->toDateString()]);
        $this->assertSame('3 paar krukken verlengen.', $opdracht->omschrijving);
        $this->assertFalse($opdracht->isBewerkbaar());
        $this->assertNull($opdracht->gearchiveerd_op);
        $this->assertSame(['Hek 1 stuk'], $opdracht->groepen->pluck('naam')->all());
        $this->assertSame('12.00', Berekening::uren($opdracht->telbareRegels()));

        // Netjes alleen inzien, zoals een offerte uit Gripp (geen bewerkvelden).
        $kantoor = User::factory()->kantoor()->create();
        $this->actingAs($kantoor)->withSession(['ingelogd_op' => now()->getTimestamp()])
            ->get(route('opdrachten.show', 18478))->assertOk()->assertSee('Hek 1 stuk')->assertSee('Waterjet snijden')
            ->assertDontSee('Omschrijving voor de klant')->assertDontSee('name="regels', false);

        // Eerste keer alleen open opdrachten.
        Http::assertSent(fn (Request $r) => $r->data()[0]['method'] === 'project.get'
            && ($r->data()[0]['params'][0][0] ?? null) === ['field' => 'project.archived', 'operator' => 'equals', 'value' => false]);

        // Klokken en gereed melden in de app blijven staan als Gripp de opdracht wijzigt of archiveert.
        $piet = User::factory()->medewerker()->create();
        Klokregel::create(['user_id' => $piet->id, 'opdracht_id' => $opdracht->id, 'start' => '2026-12-21 07:30', 'stop' => '2026-12-21 12:00']);
        $opdracht->medewerkers()->attach($piet->id);
        $this->gripp['project'][0]['projectlines'][1]['amount'] = 14;
        $this->gripp['project'][0]['archived'] = true;
        $this->gripp['project'][0]['archivedon'] = ['date' => '2026-12-22 00:00:00.000000'];
        Carbon::setTestNow(Carbon::parse('2026-12-22 21:00', 'Europe/Amsterdam'));
        $this->artisan('hmw:gripp-sync')->assertSuccessful();

        $opdracht->refresh();
        $this->assertSame('2027-01-15', $opdracht->leverdatum->toDateString(), 'Gripp bepaalt zolang de app hem niet wijzigde');

        // In de app gewijzigde leverdatum wint van Gripp.
        $opdracht->update(['leverdatum' => '2027-02-05', 'leverdatum_in_app' => true]);
        $this->gripp['project'][0]['deliverydate'] = ['date' => '2027-01-20 00:00:00.000000'];
        $this->gripp['project'][0]['name'] = 'Deurkrukken verlengen (gewijzigd)';
        Carbon::setTestNow(Carbon::parse('2026-12-23 21:00', 'Europe/Amsterdam'));
        $this->artisan('hmw:gripp-sync')->assertSuccessful();
        $opdracht->refresh();
        $this->assertSame('2027-02-05', $opdracht->leverdatum->toDateString());
        $this->assertSame('Deurkrukken verlengen (gewijzigd)', $opdracht->onderwerp);
        $this->assertSame(1, Opdracht::count());
        $this->assertSame('14.00', Berekening::uren($opdracht->telbareRegels()));
        $this->assertSame('2026-12-22', $opdracht->gearchiveerd_op->toDateString());
        $this->assertSame(1, $opdracht->klokregels()->count());
        $this->assertSame(1, $opdracht->medewerkers()->count());
        $this->assertSame(1, Offertegroep::whereNotNull('opdracht_id')->count(), 'geen dubbele groepen');
    }

    public function test_laat_zien_waar_hij_mee_bezig_is(): void
    {
        $this->artisan('hmw:gripp-sync')
            ->expectsOutputToContain('niet onderbreken')
            ->expectsOutputToContain('Producten ophalen')
            ->expectsOutputToContain('Contactpersonen ophalen')
            ->assertSuccessful();
    }

    public function test_alleen_lezen_met_sleutel(): void
    {
        $this->artisan('hmw:gripp-sync')->assertSuccessful();

        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer test-sleutel'));
        Http::assertNotSent(fn (Request $r) => ! str_ends_with($r->data()[0]['method'], '.get'));
    }

    public function test_tweede_keer_alleen_wijzigingen_en_geen_dubbele_regels(): void
    {
        $this->artisan('hmw:gripp-sync')->assertSuccessful();

        $this->gripp['company'][0]['companyname'] = 'Voorbeeld Staal en RVS B.V.';
        Carbon::setTestNow(Carbon::parse('2026-12-22 21:00', 'Europe/Amsterdam'));
        $this->artisan('hmw:gripp-sync')->assertSuccessful();

        // De app is leidend voor relaties: een wijziging in Gripp overschrijft de relatie in de app niet meer.
        $this->assertSame('Voorbeeld Staal B.V.', Relatie::firstWhere('gripp_id', 1)->naam);
        $this->assertSame(3, Relatie::count());
        $this->assertSame(2, Pakketregel::count());
        $this->assertSame(0, DB::table('gripp_sync_status')->where('onderdeel', 'relaties')->value('bijgewerkt'));
        $this->assertSame(0, DB::table('gripp_sync_status')->where('onderdeel', 'relaties')->value('nieuw'));

        // De tweede keer wordt gefilterd op "aangemaakt of gewijzigd sinds".
        Http::assertSent(function (Request $r) {
            $aanroep = $r->data()[0];

            return $aanroep['method'] === 'company.get'
                && ($aanroep['params'][0][0]['field'] ?? null) === 'company.updatedon'
                && $aanroep['params'][0][0]['operator'] === 'greaterequals'
                && $aanroep['params'][0][0]['value'] === '2026-12-21 20:50:00';
        });
    }

    public function test_bladert_door_meerdere_paginas(): void
    {
        $this->antwoord = function (Request $request) {
            $aanroep = $request->data()[0];
            $start = $aanroep['params'][1]['paging']['firstresult'];
            $rijen = $aanroep['method'] === 'ledger.get'
                ? [['id' => 100 + $start, 'number' => (string) (40000 + $start), 'name' => 'Rekening '.$start,
                    'type' => ['id' => 1], 'debitcredit' => ['id' => 1], 'active' => true]]
                : [];

            return Http::response([['id' => 1, 'result' => ['rows' => $rijen, 'next_start' => $start + 1,
                'more_items_in_collection' => $aanroep['method'] === 'ledger.get' && $start < 2], 'error' => null]]);
        };

        $this->artisan('hmw:gripp-sync', ['--onderdeel' => ['grootboek']])->assertSuccessful();

        $this->assertSame(3, Grootboekrekening::count());
    }

    public function test_gripp_fout_wordt_netjes_gemeld(): void
    {
        $this->antwoord = fn () => Http::response([['id' => 1, 'result' => null, 'error' => 'Token ongeldig']]);

        $this->artisan('hmw:gripp-sync')->expectsOutputToContain('Token ongeldig')->assertFailed();
    }

    /** Verzonnen inkoopfactuur van leverancier 1, met twee regels (één op opdracht 4266) en een bijlage. */
    private function inkoopfactuur(int $id, string $nummer, string $datum, string $incl, string $open, array $bestanden = [['id' => '501', 'searchname' => 'Factuur 7788.pdf']]): array
    {
        $d = fn ($x) => ['date' => $x.' 00:00:00.000000'];
        $regel = fn ($id, $naam, $aantal, $prijs, $grootboek, $extra = []) => $extra + ['id' => $id, '_ordering' => null, 'additionalsubject' => $naam,
            'amount' => $aantal, 'sellingprice' => $prijs, 'discount' => 0, 'description' => '', 'vat' => ['id' => 127, 'searchname' => 'BTW 21%'],
            'ledger' => ['id' => 1, 'searchname' => $grootboek], 'project' => null];

        return ['id' => $id, 'number' => $nummer, 'date' => $d($datum), 'expirydate' => $d(substr($datum, 0, 8).'28'), 'reportdate' => $d($datum),
            'subject' => 'Plaatstaal levering', 'description' => 'Betalingskenmerk '.$nummer, 'bookingnumber' => 900000 + $id,
            'phase' => ['id' => 4, 'searchname' => 'Verwerkt'], 'company' => ['id' => 1, 'searchname' => 'Voorbeeld Staal B.V.'],
            'totalinclvat' => $incl, 'totalopeninclvat' => $open, 'createdon' => $d($datum), 'updatedon' => null, 'files' => $bestanden,
            'purchaseinvoicelines' => [
                $regel(2, 'Plaat S235 3 mm', 2, '120.50', 'Inkoop - Materiaal (70000)', ['project' => ['id' => 4266]]),
                $regel(1, 'Transport', 1, '35.00', 'Kosten - Vracht (45100)'),
            ]];
    }

    public function test_inkoopfacturen_archief_met_bijlagen(): void
    {
        Storage::fake('local');
        $this->gripp['purchaseinvoice'] = [
            $this->inkoopfactuur(31, '7788', '2026-12-10', '334.02', '334.02'),
            $this->inkoopfactuur(32, 'A-55', '2025-03-05', '100.00', '0.00', []),
            $this->inkoopfactuur(33, 'A-56', '2025-03-06', '10.00', '0.00'), // zelfde bestand als 7788
        ];
        $this->artisan('hmw:gripp-sync')->assertSuccessful();

        $f = Inkoopfactuur::firstWhere('nummer', '7788');
        $this->assertSame([27600, 33402, 33402, 5802], [$f->excl_cent, $f->incl_cent, $f->open_cent, $f->btwCent()]);
        $this->assertSame('Voorbeeld Staal B.V.', $f->relatie->naam);
        $this->assertSame(['Transport', 'Plaat S235 3 mm'], $f->regels->pluck('naam')->all());
        $this->assertSame(['45100', '70000'], $f->regels->pluck('grootboek')->all());
        $this->assertSame('Inkoop - Materiaal', $f->regels[1]->grootboek_naam);
        $this->assertSame(18478, $f->regels[1]->opdracht->nummer);
        $this->assertSame('open', $f->betaalstatus());
        $this->assertSame('betaald', Inkoopfactuur::firstWhere('nummer', 'A-55')->betaalstatus());
        $this->assertSame(2, Inkoopfactuurbijlage::count());

        // Twee keer ophalen: geen dubbele regels of bijlagen.
        $this->artisan('hmw:gripp-sync', ['--onderdeel' => ['inkoopfacturen'], '--alles' => true])->assertSuccessful();
        $this->assertSame([2, 2], [$f->regels()->count(), Inkoopfactuurbijlage::count()]);

        // Bijlage ophalen (file.getContent, base64) en bewaren op de server.
        $this->antwoord = fn (Request $r) => Http::response([['id' => 1, 'result' => ['content' => base64_encode('%PDF-test 7788')], 'error' => null]]);
        $this->artisan('hmw:gripp-bijlagen')->expectsOutputToContain('Opgehaald: 2')->assertSuccessful();
        $b = Inkoopfactuurbijlage::first();
        $this->assertSame($b->pad, Inkoopfactuurbijlage::latest('id')->first()->pad);
        $this->assertCount(1, Http::recorded(fn (Request $r) => $r->data()[0]['method'] === 'file.getContent')); // één keer uit Gripp, twee facturen
        $this->assertSame('%PDF-test 7788', Storage::disk('local')->get($b->pad));
        $this->assertStringStartsWith('inkoopfacturen/2026/', $b->pad);
        Http::assertSent(fn (Request $r) => $r->data()[0]['method'] === 'file.getContent' && $r->data()[0]['params'] === [501]);
        $this->artisan('hmw:gripp-bijlagen')->expectsOutputToContain('Opgehaald: 0')->assertSuccessful(); // al binnen

        $kantoor = User::factory()->kantoor()->create();
        $als = fn ($u) => $this->actingAs($u)->withSession(['ingelogd_op' => now()->getTimestamp()]);
        $als($kantoor)->get(route('inkoopfacturen.index'))->assertOk()->assertSee('7788')->assertDontSee('A-55')
            ->assertSeeInOrder(['Open', '1', 'Te laat', 'Betaald', '2', 'Alle', '3']);
        $als($kantoor)->get(route('inkoopfacturen.index', ['filter' => 'alle', 'jaar' => 2025]))->assertSee('A-55')->assertDontSee('7788');
        $als($kantoor)->get(route('inkoopfacturen.show', $f))->assertOk()
            ->assertSee('Plaat S235 3 mm')->assertSee('€ 241,00')->assertSee('€ 334,02')->assertSee('Factuur 7788.pdf')->assertSee('18478');
        $als($kantoor)->get(route('inkoopfacturen.bijlage', $b))->assertOk();
        $this->assertSame('%PDF-test 7788', $als($kantoor)->get(route('inkoopfacturen.bijlage', $b))->streamedContent());
        $als($kantoor)->get(route('relaties.show', $f->relatie))->assertSee('Inkoopfacturen')->assertSee('7788');

        $als(User::factory()->werkplaats()->create())->get(route('inkoopfacturen.index'))->assertForbidden();
    }

    public function test_bijlagen_niet_tijdens_werktijd(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00', 'Europe/Amsterdam'));
        $this->artisan('hmw:gripp-bijlagen')->expectsOutputToContain('werktijd')->assertFailed();
        Http::assertNothingSent();
    }
}
