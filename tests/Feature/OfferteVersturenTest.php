<?php

namespace Tests\Feature;

use App\Enums\OfferteStatus;
use App\Enums\RelatieSoort;
use App\Models\Contactpersoon;
use App\Models\Offerte;
use App\Models\Relatie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OfferteVersturenTest extends TestCase
{
    use RefreshDatabase;

    private User $kantoor;

    private Offerte $offerte;

    private bool $tokenFout = false;

    private bool $graphFout = false;

    private string $token = 'token-x';

    protected function setUp(): void
    {
        parent::setUp();
        $this->kantoor = User::factory()->kantoor()->create(['name' => 'Stefan Test']);
        $relatie = Relatie::create(['soort' => RelatieSoort::Bedrijf, 'naam' => 'Voorbeeld Klant B.V.', 'klantnummer' => 1000001, 'email' => 'algemeen@voorbeeld.nl']);
        $els = Contactpersoon::create(['relatie_id' => $relatie->id, 'voornaam' => 'Els', 'achternaam' => 'Vries', 'email' => 'els@voorbeeld.nl']);
        $this->offerte = Offerte::create(['nummer' => 20000, 'relatie_id' => $relatie->id, 'relatie_naam' => $relatie->naam,
            'contactpersoon_id' => $els->id, 'contactpersoon_naam' => 'Els Vries', 'onderwerp' => 'Hekwerk 3 m',
            'datum' => '2027-01-05', 'geldig_dagen' => 30, 'status' => OfferteStatus::Concept]);
        $this->offerte->groepen()->create(['volgorde' => 1, 'naam' => 'Hekwerk', 'aantal' => '1'])
            ->regels()->create(['volgorde' => 1, 'aantal' => '2', 'verkoopprijs_cent' => 8500, 'korting_procent' => '0', 'btw_procent' => 21]);
        config(['services.microsoft' => ['tenant' => 'tenant-x', 'client_id' => 'client-x', 'client_secret' => 'geheim-x',
            'afzender' => 'info@h-metalworks.nl', 'test_aan' => 'test@h-metalworks.nl', 'testmodus' => true]]);
        Cache::forget('microsoft365-token');
        Http::fake(fn (HttpRequest $r) => str_contains($r->url(), 'login.microsoftonline.com')
            ? ($this->tokenFout ? Http::response(['error' => 'invalid_client'], 401) : Http::response(['access_token' => $this->token]))
            : ($this->graphFout ? Http::response(['error' => ['code' => 'ErrorAccessDenied', 'message' => 'Access is denied. Check credentials and try again.']], 403) : Http::response(null, 202)));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/private/offertes/20000'));
        parent::tearDown();
    }

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    private function versturen(array $velden = []): \Illuminate\Testing\TestResponse
    {
        return $this->als($this->kantoor)->post(route('offertes.versturen.store', 20000), $velden + [
            'aan' => 'els@voorbeeld.nl', 'cc' => '', 'onderwerp' => 'Offerte 20000 – Hekwerk 3 m', 'tekst' => "Beste Els,\r\n\r\nZie bijlage.", 'taal' => 'nl',
        ]);
    }

    /** @return array{0: HttpRequest, 1: array} de sendMail-aanroep */
    private function verzonden(): array
    {
        $mail = collect(Http::recorded())->map(fn ($paar) => $paar[0])->first(fn (HttpRequest $r) => str_contains($r->url(), 'sendMail'));
        $this->assertNotNull($mail, 'mail naar Microsoft gestuurd');

        return [$mail, $mail->data()];
    }

    public function test_scherm_met_standaardtekst_en_bijlagen(): void
    {
        $this->als($this->kantoor)->get(route('offertes.show', 20000))->assertSee(route('offertes.versturen', 20000));
        $this->als($this->kantoor)->get(route('offertes.versturen', 20000))->assertOk()
            ->assertSee('value="els@voorbeeld.nl"', false)->assertSee('Offerte 20000 – Hekwerk 3 m')
            ->assertSee('Beste Els,')->assertSee('In de bijlage vindt u onze offerte 20000 voor Hekwerk 3 m')
            ->assertSee('Offerte_20000.pdf')->assertSee('Metaalunievoorwaarden 2025.pdf')
            ->assertSee('Testomgeving: de mail gaat naar')->assertSee('test@h-metalworks.nl');

        $this->als($this->kantoor)->get(route('offertes.versturen', [20000, 'taal' => 'en']))
            ->assertSee('Quotation 20000 – Hekwerk 3 m')->assertSee('Dear Els,')->assertSee('Metaalunie conditions 2025.pdf');
    }

    public function test_testomgeving_stuurt_nooit_naar_de_klant(): void
    {
        $this->versturen(['cc' => 'baas@voorbeeld.nl'])->assertRedirect(route('offertes.show', 20000))
            ->assertSessionHas('melding', 'Testomgeving: offerte 20000 is naar test@h-metalworks.nl gestuurd, niet naar de klant.');

        [$verzoek, $data] = $this->verzonden();
        $this->assertSame('https://graph.microsoft.com/v1.0/users/info%40h-metalworks.nl/sendMail', $verzoek->url());
        $this->assertSame(['Bearer token-x'], $verzoek->header('Authorization'));
        $this->assertSame([['emailAddress' => ['address' => 'test@h-metalworks.nl']]], $data['message']['toRecipients']);
        $this->assertSame([], $data['message']['ccRecipients']);
        $this->assertSame('[TEST, was aan: els@voorbeeld.nl, baas@voorbeeld.nl] Offerte 20000 – Hekwerk 3 m', $data['message']['subject']);
        $this->assertTrue($data['saveToSentItems']);
        $this->assertTrue($this->offerte->verzendingen()->sole()->test);
    }

    public function test_versturen_in_productie_met_bijlagen_bewaren_en_status(): void
    {
        config(['services.microsoft.testmodus' => false]); // zoals in productie
        $this->versturen(['cc' => 'baas@voorbeeld.nl; inkoop@voorbeeld.nl'])
            ->assertSessionHas('melding', 'Offerte 20000 verstuurd aan els@voorbeeld.nl.');

        [, $data] = $this->verzonden();
        $m = $data['message'];
        $this->assertSame('Offerte 20000 – Hekwerk 3 m', $m['subject']);
        $this->assertSame(['contentType' => 'Text', 'content' => "Beste Els,\n\nZie bijlage."], $m['body']);
        $this->assertSame([['emailAddress' => ['address' => 'els@voorbeeld.nl']]], $m['toRecipients']);
        $this->assertSame(['baas@voorbeeld.nl', 'inkoop@voorbeeld.nl'], array_column(array_column($m['ccRecipients'], 'emailAddress'), 'address'));
        $this->assertSame(['Offerte_20000.pdf', 'Metaalunievoorwaarden 2025.pdf'], array_column($m['attachments'], 'name'));
        $this->assertStringStartsWith('%PDF-', base64_decode($m['attachments'][0]['contentBytes']));
        $this->assertSame(File::get(resource_path('pdf/voorwaarden/Metaalunievoorwaarden 2025.pdf')), base64_decode($m['attachments'][1]['contentBytes']));

        $offerte = $this->offerte->fresh();
        $this->assertSame(OfferteStatus::Verzonden, $offerte->status);
        $v = $offerte->verzendingen()->sole();
        $this->assertSame(['els@voorbeeld.nl', 'baas@voorbeeld.nl, inkoop@voorbeeld.nl', 'Stefan Test', false], [$v->aan, $v->cc, $v->verzonden_door, $v->test]);

        // Verstuurde PDF bewaard en te openen vanaf de offerte.
        $this->als($this->kantoor)->get(route('offertes.show', 20000))->assertSee('Verstuurd')->assertSee('aan els@voorbeeld.nl');
        $pdf = $this->als($this->kantoor)->get(route('offertes.verstuurd', [20000, $v->id]))->assertOk();
        $this->assertSame(base64_decode($m['attachments'][0]['contentBytes']), $pdf->streamedContent() ?: File::get($pdf->baseResponse->getFile()->getPathname()));

        // Engels: Engelse voorwaarden. Status blijft verzonden.
        $this->versturen(['taal' => 'en']);
        $engels = collect(Http::recorded())->map(fn ($paar) => $paar[0])->filter(fn ($r) => str_contains($r->url(), 'sendMail'))->last()->data();
        $this->assertSame('Metaalunie conditions 2025.pdf', $engels['message']['attachments'][1]['name']);
        $this->assertSame(2, $offerte->verzendingen()->count());

        // Offerte verwijderen: ook de bewaarde PDF's weg.
        $offerte->delete();
        $this->assertDirectoryDoesNotExist(storage_path('app/private/offertes/20000'));
    }

    public function test_foute_invoer_en_fout_van_microsoft(): void
    {
        $this->versturen(['aan' => 'els@voorbeeld.nl, geen-adres'])->assertSessionHasErrors(['aan' => '"geen-adres" is geen geldig e-mailadres.']);
        $this->versturen(['aan' => ''])->assertSessionHasErrors('aan');

        $this->tokenFout = true;
        Cache::forget('microsoft365-token');
        $this->versturen()->assertSessionHasErrors('versturen');
        $this->assertSame(OfferteStatus::Concept, $this->offerte->fresh()->status, 'niet verstuurd = niets veranderd');
        $this->assertSame(0, $this->offerte->verzendingen()->count());
    }

    public function test_testmodus_staat_standaard_aan_buiten_productie(): void
    {
        $config = require base_path('config/services.php');
        $this->assertTrue($config['microsoft']['testmodus'], 'in de testsuite (APP_ENV=testing) dus aan');
    }

    public function test_geen_toestemming_om_te_mailen_geeft_duidelijke_uitleg(): void
    {
        $this->token = 'kop.'.rtrim(strtr(base64_encode(json_encode(['roles' => []])), '+/', '-_'), '=').'.handtekening';
        $this->graphFout = true;

        $this->versturen()->assertSessionHasErrors(['versturen' => 'Niet verstuurd: Microsoft 365 weigerde de mail (403: Access is denied. Check credentials and try again.).'
            .' De app heeft nog geen toestemming om te mailen: in Entra bij HMW app › API-machtigingen moet Mail.Send staan als type "Toepassing"'
            .' met status "Verleend". Probeer het daarna opnieuw.']);
        $this->assertFalse(Cache::has('microsoft365-token'), 'volgende poging haalt een nieuwe sleutel op');
        $this->assertSame(['Mail.Send'], \App\Verzenden\Microsoft365::rollen('kop.'.base64_encode(json_encode(['roles' => ['Mail.Send']])).'.x'));
    }

    public function test_niet_ingesteld(): void
    {
        config(['services.microsoft.client_secret' => null]);
        $this->als($this->kantoor)->get(route('offertes.versturen', 20000))->assertSee('nog niet ingesteld')->assertSee('disabled', false);
        $this->versturen()->assertSessionHasErrors('versturen');
        Http::assertNothingSent();
    }

    public function test_alleen_kantoor_en_geen_gripp_offertes(): void
    {
        Offerte::create(['nummer' => 18454, 'onderwerp' => 'Uit Gripp', 'datum' => '2026-12-08', 'gripp_id' => 4232]);
        $this->als($this->kantoor)->get(route('offertes.versturen', 18454))->assertForbidden();
        $this->als($this->kantoor)->get(route('offertes.show', 18454))->assertDontSee('Versturen per mail');
        foreach ([User::factory()->werkplaats()->create(), User::factory()->medewerker()->create()] as $gebruiker) {
            $this->als($gebruiker)->get(route('offertes.versturen', 20000))->assertForbidden();
            $this->als($gebruiker)->post(route('offertes.versturen.store', 20000), [])->assertForbidden();
        }
        Http::assertNothingSent();
    }
}
