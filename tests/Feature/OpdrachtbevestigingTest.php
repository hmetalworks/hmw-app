<?php

namespace Tests\Feature;

use App\Enums\FacturerenOp;
use App\Enums\OfferteStatus;
use App\Enums\RelatieSoort;
use App\Models\Contactpersoon;
use App\Models\Offerte;
use App\Models\Opdracht;
use App\Models\Relatie;
use App\Models\User;
use App\Offertes\OffertePdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Stap 3.2: opdrachtbevestiging als PDF en per mail. */
class OpdrachtbevestigingTest extends TestCase
{
    use RefreshDatabase;

    private User $kantoor;

    private Opdracht $opdracht;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-12 10:00');
        $this->kantoor = User::factory()->kantoor()->create(['name' => 'Stefan Test']);
        $relatie = Relatie::create(['soort' => RelatieSoort::Bedrijf, 'naam' => 'Voorbeeld Klant B.V.', 'klantnummer' => 1000001, 'email' => 'algemeen@voorbeeld.nl']);
        $els = Contactpersoon::create(['relatie_id' => $relatie->id, 'voornaam' => 'Els', 'achternaam' => 'Vries', 'email' => 'els@voorbeeld.nl']);
        $offerte = Offerte::create(['nummer' => 20000, 'relatie_id' => $relatie->id, 'relatie_naam' => $relatie->naam,
            'onderwerp' => 'Hekwerk 3 m', 'datum' => '2027-01-05', 'status' => OfferteStatus::Akkoord]);
        $this->opdracht = Opdracht::create(['nummer' => 20000, 'offerte_id' => $offerte->id, 'relatie_id' => $relatie->id, 'relatie_naam' => $relatie->naam,
            'contactpersoon_id' => $els->id, 'contactpersoon_naam' => 'Els Vries', 'onderwerp' => 'Hekwerk 3 m', 'klantreferentie' => 'PO-12',
            'datum' => '2027-01-06', 'leverdatum' => '2027-02-01', 'factureren_op' => FacturerenOp::Vast]);
        $this->opdracht->groepen()->create(['volgorde' => 1, 'naam' => 'Hekwerk', 'omschrijving' => 'Gecoat, RAL 7016', 'aantal' => '2'])
            ->regels()->create(['volgorde' => 1, 'aantal' => '2', 'verkoopprijs_cent' => 8500, 'korting_procent' => '0', 'btw_procent' => 21]);
        config(['services.microsoft' => ['tenant' => 'tenant-x', 'client_id' => 'client-x', 'client_secret' => 'geheim-x',
            'afzender' => 'info@h-metalworks.nl', 'test_aan' => 'test@h-metalworks.nl', 'testmodus' => true]]);
        Cache::forget('microsoft365-token');
        Http::fake(fn (HttpRequest $r) => str_contains($r->url(), 'login.microsoftonline.com')
            ? Http::response(['access_token' => 'token-x']) : Http::response(null, 202));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/private/opdrachten/20000'));
        parent::tearDown();
    }

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    private function versturen(array $velden = []): TestResponse
    {
        return $this->als($this->kantoor)->post(route('opdrachten.versturen.store', 20000), $velden + [
            'aan' => 'els@voorbeeld.nl', 'cc' => '', 'onderwerp' => 'Opdrachtbevestiging 20000 – Hekwerk 3 m', 'tekst' => "Beste Els,\r\n\r\nZie bijlage.", 'taal' => 'nl',
        ]);
    }

    public function test_pdf_met_kenmerken_en_zonder_voor_akkoord(): void
    {
        $this->als($this->kantoor)->get(route('opdrachten.show', 20000))->assertSee(route('opdrachten.bevestiging', 20000));
        $antwoord = $this->als($this->kantoor)->get(route('opdrachten.bevestiging', 20000))->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename="Opdrachtbevestiging_20000.pdf"');
        $this->assertStringStartsWith('%PDF-', $antwoord->getContent());

        $html = view('offertes.pdf', OffertePdf::gegevens($this->opdracht))->render();
        foreach (['OPDRACHTBEVESTIGING', 'Opdrachtnummer', '12-01-2027', 'PO-12', 'Onze offerte', 'Leverdatum', '01-02-2027',
            'Hekwerk', 'Gecoat, RAL 7016', '2 stuks', '€ 85,00', '€ 170,00', 'Totaal exclusief btw', 'Hartelijk dank voor uw opdracht',
            'Metaalunievoorwaarden', 'Stefan de Haan'] as $tekst) {
            $this->assertStringContainsString($tekst, $html);
        }
        $this->assertStringNotContainsString('Voor akkoord', $html);
        $this->assertStringNotContainsString('dagen geldig', $html);

        $this->opdracht->update(['factureren_op' => FacturerenOp::Nacalculatie]);
        $this->assertStringContainsString('nacalculatie', view('offertes.pdf', OffertePdf::gegevens($this->opdracht->fresh()))->render());
    }

    public function test_scherm_en_versturen_met_bijlagen_bewaard(): void
    {
        $this->als($this->kantoor)->get(route('opdrachten.versturen', 20000))->assertOk()
            ->assertSee('value="els@voorbeeld.nl"', false)->assertSee('Opdrachtbevestiging 20000 – Hekwerk 3 m')
            ->assertSee('Beste Els,')->assertSee('Hartelijk dank voor uw opdracht')->assertSee('met leverdatum 01-02-2027')
            ->assertSee('Opdrachtbevestiging_20000.pdf')->assertSee('Metaalunievoorwaarden 2025.pdf')->assertSee('test@h-metalworks.nl');
        $this->als($this->kantoor)->get(route('opdrachten.versturen', [20000, 'taal' => 'en']))
            ->assertSee('Order confirmation 20000')->assertSee('Dear Els,')->assertSee('Metaalunie conditions 2025.pdf');

        $this->versturen()->assertRedirect(route('opdrachten.show', 20000))
            ->assertSessionHas('melding', 'Testomgeving: opdrachtbevestiging 20000 is naar test@h-metalworks.nl gestuurd, niet naar de klant.');
        $mail = collect(Http::recorded())->map(fn ($paar) => $paar[0])->first(fn (HttpRequest $r) => str_contains($r->url(), 'sendMail'))->data()['message'];
        $this->assertSame([['emailAddress' => ['address' => 'test@h-metalworks.nl']]], $mail['toRecipients'], 'testsite mailt nooit de klant');
        $this->assertSame(['Opdrachtbevestiging_20000.pdf', 'Metaalunievoorwaarden 2025.pdf'], array_column($mail['attachments'], 'name'));

        $v = $this->opdracht->verzendingen()->sole();
        $this->assertSame([null, 'els@voorbeeld.nl', true], [$v->offerte_id, $v->aan, $v->test]);
        $this->assertSame(0, $this->opdracht->offerte->verzendingen()->count(), 'niet bij de offerte');
        $this->als($this->kantoor)->get(route('opdrachten.show', 20000))->assertSee('Bevestiging verstuurd')->assertSee('aan els@voorbeeld.nl');
        $pdf = $this->als($this->kantoor)->get(route('opdrachten.verstuurd', [20000, $v->id]))->assertOk();
        $this->assertSame(base64_decode($mail['attachments'][0]['contentBytes']), File::get($pdf->baseResponse->getFile()->getPathname()));

        $this->opdracht->delete();
        $this->assertDirectoryDoesNotExist(storage_path('app/private/opdrachten/20000'));
    }

    public function test_foute_invoer_en_alleen_kantoor_en_geen_gripp(): void
    {
        $this->versturen(['aan' => 'geen-adres'])->assertSessionHasErrors('aan');
        $this->assertSame(0, $this->opdracht->verzendingen()->count());

        Opdracht::create(['nummer' => 18472, 'onderwerp' => 'Uit Gripp', 'datum' => '2026-12-01', 'gripp_id' => 99]);
        $this->als($this->kantoor)->get(route('opdrachten.versturen', 18472))->assertForbidden();
        $this->als($this->kantoor)->get(route('opdrachten.bevestiging', 18472))->assertForbidden();
        foreach ([User::factory()->werkplaats()->create(), User::factory()->medewerker()->create()] as $gebruiker) {
            $this->als($gebruiker)->get(route('opdrachten.bevestiging', 20000))->assertForbidden();
            $this->als($gebruiker)->get(route('opdrachten.versturen', 20000))->assertForbidden();
        }
    }
}
