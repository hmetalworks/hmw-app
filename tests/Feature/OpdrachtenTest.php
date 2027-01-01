<?php

namespace Tests\Feature;

use App\Enums\DebetCredit;
use App\Enums\FacturerenOp;
use App\Enums\GrootboekSoort;
use App\Enums\OfferteStatus;
use App\Enums\RelatieSoort;
use App\Models\BtwTarief;
use App\Models\Eenheid;
use App\Models\Grootboekrekening;
use App\Models\Offerte;
use App\Models\Offertegroep;
use App\Models\Opdracht;
use App\Models\Pakket;
use App\Models\Product;
use App\Models\Relatie;
use App\Models\User;
use App\Offertes\Concept;
use App\Offertes\Nummering;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\MaaktConcepten;
use Tests\TestCase;

/** Stap 3.1: opdrachten aanmaken en calculeren, ook vanuit een offerte (zonder opties). */
class OpdrachtenTest extends TestCase
{
    use MaaktConcepten;
    use RefreshDatabase;

    private User $kantoor;

    private Relatie $klant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->kantoor = User::factory()->kantoor()->create();
        $this->klant = Relatie::create(['soort' => RelatieSoort::Bedrijf, 'naam' => 'Voorbeeld Staal B.V.', 'klantnummer' => 1000001, 'is_klant' => true]);
        $omzet = Grootboekrekening::create(['nummer' => '80000', 'naam' => 'Omzet', 'soort' => GrootboekSoort::Resultaat, 'debet_credit' => DebetCredit::Credit]);
        $arbeid = Product::create(['nummer' => 20015, 'naam' => 'Arbeid', 'eenheid_id' => Eenheid::metNaam('uur')->id, 'verkoopprijs_cent' => 8500,
            'inkoopprijs_cent' => 0, 'btw_tarief_id' => BtwTarief::metCode('hoog')->id, 'grootboekrekening_id' => $omzet->id]);
        Pakket::create(['nummer' => 19, 'naam' => 'A-Opdracht / offerte calculeren'])->regels()->create([
            'volgorde' => 1, 'product_id' => $arbeid->id, 'eenheid_id' => $arbeid->eenheid_id, 'omschrijving' => 'Arbeid werkplaats', 'aantal' => '0', 'verkoopprijs_cent' => 8500]);
    }

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    /** Offerte 18454 met de echte getallen (verzonnen namen), groep B als optie. */
    private function offerte18454(): Offerte
    {
        $offerte = Offerte::create([
            'nummer' => 18454, 'relatie_id' => $this->klant->id, 'relatie_naam' => 'Voorbeeld Staal B.V.', 'contactpersoon_naam' => 'Piet Test',
            'onderwerp' => 'Trolley bouwpakket', 'klantreferentie' => 'REF-51', 'datum' => '2026-12-08',
            'status' => OfferteStatus::Verzonden, 'gripp_id' => 4232, 'gripp_totaal_excl_cent' => 3536546,
        ]);
        $namen = ['Afname 1 stuk', 'Afname 17 stuks', 'Montage 1 stuk', 'Montage 17 stuks'];
        foreach (require __DIR__.'/../Fixtures/Offerte18454.php' as $i => $g) {
            $groep = $offerte->groepen()->create(['volgorde' => $i + 1, 'naam' => $namen[$i], 'aantal' => $g['aantal'], 'pakket_nummer' => 19, 'is_optie' => $i === 1]);
            foreach ($g['regels'] as $j => $r) {
                $groep->regels()->create(['volgorde' => $j + 1, 'product_naam' => $r[4] === 'uur' ? 'Arbeid' : 'Product '.$j,
                    'aantal' => $r[0], 'verkoopprijs_cent' => $r[1], 'inkoopprijs_cent' => $r[2], 'korting_procent' => $r[3], 'eenheid' => $r[4]]);
            }
        }

        return $offerte;
    }

    private function token(TestResponse $response): string
    {
        $url = (string) $response->headers->get('Location');
        $this->assertMatchesRegularExpression('#/opdrachten/concept/[A-Za-z0-9]+$#', $url, 'doorverwijzing naar een concept');

        return basename($url);
    }

    /** Concept ongewijzigd opslaan, zoals op Opslaan klikken. */
    private function opslaan(TestResponse $response): Opdracht
    {
        $token = $this->token($response);
        $inhoud = $this->inhoudVan(Concept::alsOpdracht(session('offerteconcepten')[$token]));
        $nummer = $this->als($this->kantoor)->putJson(route('opdrachten.concept.opslaan', $token), $inhoud)->assertOk()->json('nummer');

        return Opdracht::where('nummer', $nummer)->firstOrFail();
    }

    private function nieuw(array $velden = []): TestResponse
    {
        return $this->als($this->kantoor)->post(route('opdrachten.store'), $velden + [
            'relatie' => 'Voorbeeld Staal B.V. (1000001)', 'onderwerp' => 'Balustrade', 'klantreferentie' => 'PO-7',
            'leverdatum' => '2027-02-01', 'map' => 'https://voorbeeld.test/map', 'factureren_op' => 'nacalculatie',
        ]);
    }

    public function test_medewerker_niet(): void
    {
        $piet = User::factory()->medewerker()->create();
        $this->als($piet)->get(route('opdrachten.index'))->assertForbidden();
        $this->als($piet)->post(route('opdrachten.store'), [])->assertForbidden();
        $this->als($this->kantoor)->get(route('opdrachten.index'))->assertOk()->assertSee('Geen opdrachten in lopend.');
    }

    /** Specificatietest 4: de werkplaats-weergave toont nergens een prijs. */
    public function test_werkplaats_ziet_opdrachten_zonder_prijzen_en_maakt_ze_aan(): void
    {
        $iwan = User::factory()->werkplaats()->create(['name' => 'Iwan Test']);
        $this->offerte18454();
        $uit = $this->opslaan($this->als($this->kantoor)->post(route('opdrachten.uit-offerte', 18454)));
        $uit->groepen->first()->update(['omschrijving' => 'Lasnaden slijpen']);

        $this->als($iwan)->get(route('opdrachten.index'))->assertOk()->assertSee('Trolley bouwpakket')->assertDontSee('€')->assertDontSee('Excl. btw');
        $pagina = $this->als($iwan)->get(route('opdrachten.show', $uit->nummer))->assertOk()
            ->assertSee('Trolley bouwpakket')->assertSee('Afname 1 stuk')->assertSee('Lasnaden slijpen')->assertSee('Arbeid')
            ->assertSee('Opdrachtbon printen')->assertDontSee('Bewerken')->assertDontSee('Wat levert het op')->assertDontSee('Opdrachtbevestiging');
        $this->assertDoesNotMatchRegularExpression('/€|Prijs|Totaal|Inkoop:|Marge|Winst|per werkuur/i', strip_tags($pagina->getContent()));
        $this->als($iwan)->get(route('opdrachten.bon', $uit->nummer))->assertOk();
        $this->als($iwan)->get(route('opdrachten.contactpersonen', $this->klant->id))->assertOk();

        // Bij nacalculatie geen gecalculeerde uren (ook niet de arbeidsregels).
        $uit->update(['factureren_op' => FacturerenOp::Nacalculatie]);
        $this->als($iwan)->get(route('opdrachten.show', $uit->nummer))->assertSee('Nacalculatie')
            ->assertDontSee('Gecalculeerd')->assertDontSee('Arbeid')->assertSee('Lasnaden slijpen');
        $uit->update(['factureren_op' => FacturerenOp::Vast]);

        // Wat alleen kantoor mag.
        $this->als($iwan)->get(route('opdrachten.edit', $uit->nummer))->assertForbidden();
        $this->als($iwan)->putJson(route('opdrachten.inhoud.update', $uit->nummer), ['groepen' => []])->assertForbidden();
        $this->als($iwan)->delete(route('opdrachten.destroy', $uit->nummer))->assertForbidden();
        $this->als($iwan)->get(route('opdrachten.bevestiging', $uit->nummer))->assertForbidden();
        $this->als($iwan)->post(route('opdrachten.uit-offerte', 18454))->assertForbidden();

        // Nieuwe opdracht: geen keuze "factureren op", meteen een nummer met pakket 19.
        $this->als($iwan)->get(route('opdrachten.create'))->assertOk()->assertDontSee('Factureren op');
        $this->als($iwan)->post(route('opdrachten.store'), [
            'relatie' => 'Voorbeeld Staal B.V. (1000001)', 'onderwerp' => 'Spoedklus', 'medewerkers' => [$iwan->id],
        ])->assertRedirect(route('opdrachten.show', 20001));
        $nieuw = Opdracht::where('nummer', 20001)->sole();
        $this->assertSame(['Spoedklus', FacturerenOp::Vast, ['Iwan Test']], [$nieuw->onderwerp, $nieuw->factureren_op, $nieuw->medewerkers->pluck('name')->all()]);
        $this->assertSame([19], $nieuw->groepen->pluck('pakket_nummer')->all());
        $this->assertSame(['Arbeid'], $nieuw->groepen->first()->regels->pluck('product_naam')->all());
        $this->assertSame(8500, $nieuw->groepen->first()->regels->first()->verkoopprijs_cent, 'prijzen uit het pakket, voor kantoor');
    }

    public function test_nieuwe_opdracht_krijgt_pas_bij_opslaan_een_nummer_uit_de_offertereeks(): void
    {
        $iwan = User::factory()->werkplaats()->create(['name' => 'Iwan Test']);
        $piet = User::factory()->medewerker()->create(['name' => 'Piet Test']);
        $this->als($this->kantoor)->get(route('opdrachten.create'))->assertOk()->assertSee('20000')->assertSee('Iwan Test');

        $concept = $this->nieuw(['medewerkers' => [$iwan->id, $piet->id, $this->kantoor->id]]);
        $this->assertSame(0, Opdracht::count());
        $this->als($this->kantoor)->get(route('opdrachten.concept', $this->token($concept)))->assertOk()
            ->assertSee('Nieuwe opdracht')->assertSee('nummer bij opslaan');

        $opdracht = $this->opslaan($this->nieuw(['medewerkers' => [$iwan->id, $piet->id, $this->kantoor->id]]));
        $this->assertSame(20000, $opdracht->nummer);
        $this->assertSame(['Balustrade', 'PO-7', '2027-02-01', FacturerenOp::Nacalculatie], [$opdracht->onderwerp, $opdracht->klantreferentie, $opdracht->leverdatum->toDateString(), $opdracht->factureren_op]);
        $this->assertSame(['Iwan Test', 'Piet Test'], $opdracht->medewerkers->pluck('name')->all(), 'alleen werkplaats en medewerkers');
        $this->als($this->kantoor)->get(route('opdrachten.show', 20000))->assertOk()->assertSee('Balustrade')->assertSee('Nacalculatie');

        // Offertes en opdrachten delen de reeks: de volgende offerte wordt 20001.
        $this->assertSame(20001, Nummering::volgende(false));
    }

    public function test_offerte_18454_naar_opdracht_zonder_optie_b_tot_op_de_cent(): void
    {
        $offerte = $this->offerte18454();
        $this->als($this->kantoor)->get(route('offertes.show', 18454))->assertSee('Akkoord → opdracht');

        $opdracht = $this->opslaan($this->als($this->kantoor)->post(route('opdrachten.uit-offerte', 18454)));
        $this->assertSame(['Afname 1 stuk', 'Montage 1 stuk', 'Montage 17 stuks'], $opdracht->groepen->pluck('naam')->all(), 'optie B gaat niet mee');
        $zonderB = $offerte->groepen->reject->is_optie->flatMap->regels->count();
        $this->assertSame($zonderB, $opdracht->groepen->flatMap->regels->count());
        $this->assertSame($offerte->totalen(), $opdracht->totalen(), 'zelfde bedragen als de offerte zonder opties');
        $this->assertSame([$offerte->id, 'Trolley bouwpakket', 'REF-51'], [$opdracht->offerte_id, $opdracht->onderwerp, $opdracht->klantreferentie]);

        // Gripp-offerte: volgend nummer uit de reeks, Gripp-gegevens onaangeroerd.
        $this->assertSame(20000, $opdracht->nummer);
        $this->assertSame(OfferteStatus::Verzonden, $offerte->fresh()->status);

        // Eén opdracht per offerte.
        $this->als($this->kantoor)->post(route('opdrachten.uit-offerte', 18454))->assertRedirect(route('opdrachten.show', 20000));
        $this->als($this->kantoor)->get(route('offertes.show', 18454))->assertSee('Opdracht 20000');
        $this->assertSame(1, Opdracht::count());
    }

    public function test_offerte_uit_de_app_geeft_zijn_nummer_door_en_wordt_akkoord(): void
    {
        $offerte = Offerte::create(['nummer' => 20000, 'relatie_id' => $this->klant->id, 'relatie_naam' => $this->klant->naam,
            'onderwerp' => 'Hek', 'datum' => '2027-01-05', 'status' => OfferteStatus::Verzonden]);
        $groep = $offerte->groepen()->create(['volgorde' => 1, 'naam' => 'Hek', 'aantal' => '1']);
        $groep->regels()->create(['volgorde' => 1, 'product_naam' => 'Arbeid', 'aantal' => '2', 'eenheid' => 'uur', 'verkoopprijs_cent' => 8500]);

        $token = $this->token($this->als($this->kantoor)->post(route('opdrachten.uit-offerte', 20000)));
        $this->assertSame(OfferteStatus::Verzonden, $offerte->fresh()->status, 'pas akkoord bij Opslaan');
        $this->als($this->kantoor)->get(route('opdrachten.concept.annuleren', $token))->assertRedirect(route('offertes.show', 20000));

        $opdracht = $this->opslaan($this->als($this->kantoor)->post(route('opdrachten.uit-offerte', 20000)));
        $this->assertSame(20000, $opdracht->nummer);
        $this->assertSame(OfferteStatus::Akkoord, $offerte->fresh()->status);
        $this->assertSame(17000, $opdracht->totalen()['excl']);
        $this->assertSame(20001, Nummering::volgende(false));
    }

    public function test_calculatie_en_gegevens_wijzigen_en_verwijderen(): void
    {
        $opdracht = $this->opslaan($this->nieuw());
        $inhoud = $this->inhoudVan(Concept::alsOpdracht(['kop' => [], 'groepen' => []]));
        $inhoud['groepen'][] = ['id' => null, 'naam' => 'Meerwerk', 'aantal' => '1', 'is_optie' => false, 'regels' => [
            ['id' => null, 'omschrijving' => 'Extra leuning', 'aantal' => '3', 'eenheid' => 'stuks', 'verkoop' => '12,50', 'inkoop' => '0', 'korting' => '0'],
        ]];
        $this->als($this->kantoor)->putJson(route('opdrachten.inhoud.update', 20000), $inhoud)->assertOk();
        $this->assertSame(['Meerwerk'], $opdracht->fresh()->groepen->pluck('naam')->all());
        $this->assertSame(3750, $opdracht->fresh()->totalen()['excl']);

        $this->als($this->kantoor)->put(route('opdrachten.update', 20000), [
            'relatie' => 'Voorbeeld Staal B.V.', 'onderwerp' => 'Balustrade trap', 'factureren_op' => 'delen',
        ])->assertRedirect(route('opdrachten.show', 20000));
        $this->assertSame(['Balustrade trap', FacturerenOp::Delen, null], [$opdracht->fresh()->onderwerp, $opdracht->fresh()->factureren_op, $opdracht->fresh()->leverdatum]);

        $this->als($this->kantoor)->delete(route('opdrachten.destroy', 20000))->assertRedirect(route('opdrachten.index'));
        $this->assertSame(0, Opdracht::count());
        $this->assertSame(0, Offertegroep::count(), 'groepen en regels gaan mee');
        $this->assertSame(20001, $this->opslaan($this->nieuw())->nummer, 'nummer wordt niet opnieuw gebruikt');
    }

    public function test_gripp_opdracht_alleen_inzien(): void
    {
        $opdracht = Opdracht::create(['nummer' => 18472, 'onderwerp' => 'Oud', 'datum' => '2026-12-01', 'gripp_id' => 99]);
        $opdracht->groepen()->create(['volgorde' => 1, 'naam' => 'Frame', 'aantal' => '1'])
            ->regels()->create(['volgorde' => 1, 'product_naam' => 'Arbeid', 'aantal' => '2', 'eenheid' => 'uur', 'verkoopprijs_cent' => 8500]);
        $this->als($this->kantoor)->get(route('opdrachten.show', 18472))->assertOk()->assertSee('Frame')->assertSee('€ 170,00')
            ->assertDontSee('data-bewerken', false);
        $this->als($this->kantoor)->putJson(route('opdrachten.inhoud.update', 18472), ['groepen' => []])->assertForbidden();
        $this->als($this->kantoor)->delete(route('opdrachten.destroy', 18472))->assertForbidden();
    }
}
