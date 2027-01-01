<?php

namespace Tests\Feature;

use App\Enums\RelatieSoort;
use App\Models\Inkoopfactuur;
use App\Models\Relatie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Stap 8c: inkoopfacturen uit Informer in de app (nagebootste Informer, verzonnen gegevens). */
class InformerInkoopTest extends TestCase
{
    use RefreshDatabase;

    private array $lijst;

    private array $details;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->travelTo('2027-01-12 10:00');
        config(['informer.api_key' => 'test-sleutel', 'informer.security_code' => 'test-code']);
        Relatie::create(['klantnummer' => 2000001, 'soort' => RelatieSoort::Bedrijf, 'naam' => 'Voorbeeld Plaatstaal B.V.', 'informer_id' => 555]);

        $this->lijst = ['purchase' => [
            '701' => ['relation_id' => '555', 'invoice_number' => 'VP-1001', 'invoice_date' => '2027-01-08', 'expiry_date' => '2027-02-07', 'totals' => ['incl_vat' => '302.50', 'open' => '302.50']],
            '702' => ['relation_id' => '777', 'invoice_number' => 'T-9', 'invoice_date' => '2027-01-09', 'expiry_date' => '2027-01-10', 'totals' => ['incl_vat' => '60.50', 'open' => '0.00']],
        ], 'pagination' => ['total_records' => 2, 'next' => null]];
        $regel = fn ($oms, $aantal, $prijs, $ledger) => ['description' => $oms, 'qty' => $aantal, 'amount' => $prijs, 'vat' => ['percentage' => '21'], 'ledger_id' => $ledger];
        $this->details = [
            701 => ['purchase' => ['701' => $this->lijst['purchase']['701'] + ['description' => 'Plaat S235 3 mm', 'totals' => ['excl_vat' => '250.00', 'incl_vat' => '302.50', 'open' => '302.50'],
                'lines' => [$regel("Plaat S235 3 mm\n2000x1000", 2, '100.00', 11), $regel('Transport', 1, '50.00', 12)]]]],
            702 => ['purchase' => ['702' => $this->lijst['purchase']['702'] + ['totals' => ['excl_vat' => '50.00', 'incl_vat' => '60.50', 'open' => '0.00'],
                'lines' => [$regel('Schuurschijven', 1, '50.00', 13)]]]],
        ];

        Http::fake(function (Request $r) {
            $pad = parse_url($r->url(), PHP_URL_PATH);

            return match (true) {
                str_ends_with($pad, '/invoices/purchase') => Http::response($this->lijst),
                (bool) preg_match('#/invoice/purchase/(\d+)$#', $pad, $m) => Http::response($this->details[(int) $m[1]] ?? ['error' => ['No invoice found']]),
                str_ends_with($pad, '/relation/777') => Http::response(['relation' => ['company_name' => 'Voorbeeld Gereedschap']]),
                str_ends_with($pad, '/ledgers') => Http::response(['ledgers' => [
                    '11' => ['number' => '7000', 'description' => 'Inkoop materiaal'], '12' => ['number' => '4510', 'description' => 'Vrachtkosten'],
                    '13' => ['number' => '5010', 'description' => 'Schuurmiddelen']]]),
                default => Http::response(['error' => ['onbekend: '.$pad]], 404),
            };
        });
    }

    public function test_inkoopfacturen_uit_informer_in_de_app(): void
    {
        $this->artisan('hmw:informer-inkoop')->expectsOutputToContain('2 nieuw, 0 bijgewerkt')->assertSuccessful();

        $f = Inkoopfactuur::firstWhere('nummer', 'VP-1001');
        $this->assertSame(['informer', 25000, 30250, 30250], [$f->bron, $f->excl_cent, $f->incl_cent, $f->open_cent]);
        $this->assertSame('Voorbeeld Plaatstaal B.V.', $f->relatie->naam);
        $this->assertSame(['Plaat S235 3 mm', 'Transport'], $f->regels->pluck('naam')->all());
        $this->assertSame(['7000', '4510'], $f->regels->pluck('grootboek')->all());
        $this->assertSame(['2000x1000', 'Inkoop materiaal', 20000], [$f->regels[0]->omschrijving, $f->regels[0]->grootboek_naam, $f->regels[0]->totaalCent()]);
        $g = Inkoopfactuur::firstWhere('nummer', 'T-9');
        $this->assertSame(['Voorbeeld Gereedschap', null, 'betaald'], [$g->relatie_naam, $g->relatie_id, $g->betaalstatus()]);

        // Nog eens: niets veranderd, dus geen detailvragen.
        $voor = count(Http::recorded());
        $this->artisan('hmw:informer-inkoop')->expectsOutputToContain('0 nieuw, 0 bijgewerkt')->assertSuccessful();
        $this->assertSame(1, count(Http::recorded()) - $voor);

        // Betaald in Informer: wordt bijgewerkt.
        $this->lijst['purchase']['701']['totals']['open'] = '0.00';
        $this->details[701]['purchase']['701']['totals']['open'] = '0.00';
        $this->artisan('hmw:informer-inkoop')->expectsOutputToContain('0 nieuw, 1 bijgewerkt')->assertSuccessful();
        $this->assertSame('betaald', $f->fresh()->betaalstatus());
        $this->assertSame(2, $f->regels()->count());

        $kantoor = User::factory()->kantoor()->create();
        $als = fn ($u) => $this->actingAs($u)->withSession(['ingelogd_op' => now()->getTimestamp()]);
        $als($kantoor)->get(route('inkoopfacturen.index', ['filter' => 'alle']))->assertOk()->assertSee('VP-1001')->assertSee('Informer');
        $als($kantoor)->get(route('inkoopfacturen.show', $f))->assertOk()->assertSee('Open in Informer')->assertSee('Inkoop materiaal')->assertSee('€ 302,50');

        // Alleen lezen in Informer.
        Http::assertNotSent(fn (Request $r) => $r->method() !== 'GET');
    }

    public function test_velden_tonen_zonder_namen_of_bedragen(): void
    {
        $this->artisan('hmw:informer-inkoop --velden')->expectsOutputToContain('invoice_number: string')
            ->doesntExpectOutputToContain('Voorbeeld')->assertSuccessful();
    }
}
