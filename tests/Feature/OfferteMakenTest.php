<?php

namespace Tests\Feature;

use App\Enums\DebetCredit;
use App\Enums\GrootboekSoort;
use App\Enums\OfferteStatus;
use App\Enums\RelatieSoort;
use App\Models\BtwTarief;
use App\Models\Contactpersoon;
use App\Models\Eenheid;
use App\Models\Grootboekrekening;
use App\Models\Offerte;
use App\Models\Pakket;
use App\Models\Product;
use App\Models\Relatie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MaaktConcepten;
use Tests\TestCase;

class OfferteMakenTest extends TestCase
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
        $this->pakket(19, 'A-Opdracht / offerte calculeren');
        $this->pakket(16, 'Ander pakket');
    }

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    private function pakket(int $nummer, string $naam): Pakket
    {
        $omzet = Grootboekrekening::firstOrCreate(['nummer' => '80000'], ['naam' => 'Omzet', 'soort' => GrootboekSoort::Resultaat, 'debet_credit' => DebetCredit::Credit]);
        $product = fn ($nr, $naam, $eenheid, $verkoop, $inkoop = 0) => Product::firstOrCreate(['nummer' => $nr], [
            'naam' => $naam, 'eenheid_id' => Eenheid::metNaam($eenheid)->id, 'verkoopprijs_cent' => $verkoop, 'inkoopprijs_cent' => $inkoop,
            'btw_tarief_id' => BtwTarief::metCode('hoog')->id, 'grootboekrekening_id' => $omzet->id,
        ]);
        $arbeid = $product(20015, 'Arbeid', 'uur', 8500);
        $waterjet = $product(20946, 'Waterjet snijden', 'minuten', 190, 100);

        $pakket = Pakket::create(['nummer' => $nummer, 'naam' => $naam]);
        $pakket->regels()->create(['volgorde' => 1, 'product_id' => $arbeid->id, 'eenheid_id' => $arbeid->eenheid_id,
            'omschrijving' => 'Arbeid werkplaats', 'aantal' => '0', 'verkoopprijs_cent' => 8500]);
        $pakket->regels()->create(['volgorde' => 2, 'product_id' => $waterjet->id, 'eenheid_id' => $waterjet->eenheid_id,
            'aantal' => '0', 'verkoopprijs_cent' => 190, 'inkoopprijs_cent' => 100]);

        return $pakket;
    }

    /** + Nieuwe offerte en meteen Opslaan (zoals in de browser). */
    private function maak(array $velden = []): Offerte
    {
        return $this->conceptOpslaan($this->nieuwConcept($velden)->assertRedirect(), $this->kantoor);
    }

    private function nieuwConcept(array $velden = []): \Illuminate\Testing\TestResponse
    {
        return $this->als($this->kantoor)->post(route('offertes.store'), $velden + [
            'relatie' => 'Voorbeeld Staal B.V. (1000001)', 'onderwerp' => 'Hekwerk 3 m',
            'klantreferentie' => 'PO-12', 'datum' => '2027-01-05', 'geldig_dagen' => '30',
        ]);
    }

    public function test_alleen_kantoor_maakt_offertes(): void
    {
        foreach ([User::factory()->werkplaats()->create(), User::factory()->medewerker()->create()] as $gebruiker) {
            $this->als($gebruiker)->get(route('offertes.create'))->assertForbidden();
            $this->als($gebruiker)->post(route('offertes.store'), [])->assertForbidden();
        }
    }

    public function test_formulier_toont_het_volgende_nummer(): void
    {
        $this->als($this->kantoor)->get(route('offertes.create'))
            ->assertOk()->assertSee('Nieuwe offerte')->assertSee('20000')->assertSee('Voorbeeld Staal B.V. (1000001)');
    }

    public function test_nieuwe_offerte_eigen_reeks_vanaf_20000_met_pakket_19(): void
    {
        Offerte::create(['nummer' => 18480, 'onderwerp' => 'Uit Gripp', 'datum' => '2026-12-20', 'gripp_id' => 5000]);
        $contact = Contactpersoon::create(['relatie_id' => $this->klant->id, 'voornaam' => 'Els', 'achternaam' => 'Vries', 'tussenvoegsel' => 'de']);

        $this->maak(['contactpersoon_id' => $contact->id]);

        $offerte = Offerte::firstWhere('nummer', 20000);
        $this->assertSame(OfferteStatus::Concept, $offerte->status);
        $this->assertSame('Voorbeeld Staal B.V.', $offerte->relatie_naam);
        $this->assertSame('Els de Vries', $offerte->contactpersoon_naam);
        $this->assertSame('PO-12', $offerte->klantreferentie);
        $this->assertTrue($offerte->isBewerkbaar());

        // Eén groep, kopie van pakket 19.
        $groep = $offerte->groepen->sole();
        $this->assertSame(19, $groep->pakket_nummer);
        $this->assertSame('Hekwerk 3 m', $groep->naam);
        $this->assertSame(['Arbeid', 'Waterjet snijden'], $groep->regels->pluck('product_naam')->all());
        $this->assertSame([20015, 20946], $groep->regels->pluck('product_nummer')->all());
        $this->assertSame(['uur', 'minuten'], $groep->regels->pluck('eenheid')->all());
        $this->assertSame([8500, 190], $groep->regels->pluck('verkoopprijs_cent')->all());
        $this->assertSame(100, $groep->regels[1]->inkoopprijs_cent);
        $this->assertSame(21, $groep->regels[0]->btw_procent);

        // Volgende krijgt 20001.
        $this->assertSame(20001, $this->maak()->nummer);
    }

    public function test_pakket_is_een_kopie(): void
    {
        $this->maak();
        Pakket::firstWhere('nummer', 19)->regels()->update(['verkoopprijs_cent' => 9999]);

        $this->assertSame([8500, 190], Offerte::firstWhere('nummer', 20000)->groepen->sole()->regels->pluck('verkoopprijs_cent')->all());
    }

    public function test_relatie_moet_bestaan_en_contact_moet_bij_relatie_horen(): void
    {
        $this->nieuwConcept(['relatie' => 'Bestaat Niet B.V.'])->assertSessionHasErrors('relatie');
        $this->assertSame(0, Offerte::count());

        $ander = Relatie::create(['soort' => RelatieSoort::Bedrijf, 'naam' => 'Ander B.V.']);
        $vreemd = Contactpersoon::create(['relatie_id' => $ander->id, 'voornaam' => 'Piet', 'achternaam' => 'Vreemd']);
        $this->maak(['relatie' => 'Voorbeeld Staal B.V.', 'contactpersoon_id' => $vreemd->id]);

        $this->assertNull(Offerte::first()->contactpersoon_id);
        $this->assertSame($this->klant->id, Offerte::first()->relatie_id, 'ook te vinden op alleen de naam');
    }

    public function test_contactpersonen_van_een_relatie(): void
    {
        Contactpersoon::create(['relatie_id' => $this->klant->id, 'voornaam' => 'Els', 'achternaam' => 'Vries']);
        Contactpersoon::create(['relatie_id' => $this->klant->id, 'voornaam' => 'Oud', 'achternaam' => 'Contact', 'actief' => false]);

        $this->als($this->kantoor)->getJson(route('offertes.contactpersonen', $this->klant))
            ->assertOk()->assertExactJson([['id' => Contactpersoon::firstWhere('voornaam', 'Els')->id, 'naam' => 'Els Vries']]);
    }

    public function test_kop_wijzigen_andere_relatie_en_contactpersoon(): void
    {
        $this->maak();
        $ander = Relatie::create(['soort' => RelatieSoort::Bedrijf, 'naam' => 'Andere B.V.', 'klantnummer' => 1000002]);
        $piet = Contactpersoon::create(['relatie_id' => $ander->id, 'voornaam' => 'Piet', 'achternaam' => 'Jansen']);

        $this->als($this->kantoor)->get(route('offertes.edit', 20000))
            ->assertOk()->assertSee('Voorbeeld Staal B.V. (1000001)')->assertSee('Hekwerk 3 m');

        $this->als($this->kantoor)->put(route('offertes.update', 20000), [
            'relatie' => 'Andere B.V. (1000002)', 'contactpersoon_id' => $piet->id, 'onderwerp' => 'Hekwerk 4 m',
            'klantreferentie' => '', 'datum' => '2027-01-06', 'geldig_dagen' => '14',
        ])->assertRedirect(route('offertes.show', 20000));

        $offerte = Offerte::firstWhere('nummer', 20000);
        $this->assertSame('Andere B.V.', $offerte->relatie_naam);
        $this->assertSame('Piet Jansen', $offerte->contactpersoon_naam);
        $this->assertSame('Hekwerk 4 m', $offerte->onderwerp);
        $this->assertNull($offerte->klantreferentie);
        $this->assertSame(14, $offerte->geldig_dagen);
        $this->assertSame(1, $offerte->groepen()->count(), 'groepen blijven staan');
    }

    private function inhoud(Offerte $offerte): array
    {
        return $this->inhoudVan($offerte);
    }

    private function opslaan(int $nummer, array $inhoud): \Illuminate\Testing\TestResponse
    {
        return $this->als($this->kantoor)->putJson(route('offertes.inhoud.update', $nummer), $inhoud);
    }

    private function aantallen($regels): array
    {
        return $regels->map(fn ($r) => rtrim(rtrim((string) $r->aantal, '0'), '.'))->all();
    }

    public function test_opslaan_zoals_gripp_tot_op_de_cent(): void
    {
        $this->maak();
        $offerte = Offerte::firstWhere('nummer', 20000);
        $inhoud = $this->inhoud($offerte);
        $inhoud['groepen'][0]['naam'] = 'Trolley – afname 1 stuk';
        $inhoud['groepen'][0]['omschrijving'] = "1x trolley\r\nAfgebraamd blank.";
        $inhoud['groepen'][0]['regels'][0] = ['aantal' => '0,75', 'korting' => '10', 'verkoop' => '85,00', 'omschrijving' => "Snijden 1,5 u\r\nZetten 4 u"] + $inhoud['groepen'][0]['regels'][0];
        $inhoud['groepen'][0]['regels'][1] = ['aantal' => '1584', 'verkoop' => '€ 1,90', 'inkoop' => '1,00', 'korting' => ''] + $inhoud['groepen'][0]['regels'][1];

        $this->opslaan(20000, $inhoud)->assertOk()->assertJson(['ok' => true]);

        $groep = $offerte->fresh()->groepen->sole();
        $this->assertSame('Trolley – afname 1 stuk', $groep->naam);
        $this->assertSame("1x trolley\nAfgebraamd blank.", $groep->omschrijving);
        $this->assertSame("Snijden 1,5 u\nZetten 4 u", $groep->regels[0]->omschrijving);
        $this->assertSame(['0.75', '1584'], $this->aantallen($groep->regels), '1584 blijft 1584 (geen 1,584)');
        $this->assertSame(5737, $groep->regels[0]->totaalCent(), '0,75 × € 85 − 10% = € 57,37, zoals Gripp');
        $this->assertSame(300960, $groep->regels[1]->totaalCent());
        $this->assertSame(5737 + 300960, $offerte->fresh()->totalen()['excl']);
    }

    public function test_groepsaantal_en_optie(): void
    {
        $this->maak();
        $offerte = Offerte::firstWhere('nummer', 20000);
        $inhoud = $this->inhoud($offerte);
        $inhoud['groepen'][0]['aantal'] = '17';
        $inhoud['groepen'][0]['regels'][0]['aantal'] = '204';
        $inhoud['groepen'][0]['is_optie'] = true;

        $this->opslaan(20000, $inhoud)->assertOk();

        $groep = $offerte->fresh()->groepen->sole();
        $this->assertTrue($groep->is_optie);
        $this->assertSame('17', rtrim(rtrim((string) $groep->aantal, '0'), '.'));
        $this->assertSame(0, $offerte->fresh()->totalen()['excl'], 'optie telt niet mee');
        $this->als($this->kantoor)->get(route('offertes.show', 20000))->assertSee('Optie A: Hekwerk 3 m');

        // Naam begint al met "Optie": niet dubbel.
        $offerte->groepen()->update(['naam' => 'Optie: montage']);
        $this->als($this->kantoor)->get(route('offertes.show', 20000))->assertSee('Optie: montage')->assertDontSee('Optie A: Optie');
    }

    public function test_dupliceren_toevoegen_en_verwijderen_in_een_keer(): void
    {
        $this->maak();
        $offerte = Offerte::firstWhere('nummer', 20000);
        $offerte->groepen->sole()->regels[0]->update(['aantal' => '12', 'omschrijving' => 'Zetten']);
        $inhoud = $this->inhoud($offerte);
        [$arbeid, $waterjet] = $inhoud['groepen'][0]['regels'];

        // Groep A: arbeid gedupliceerd, waterjet weg, product en vrije regel erbij.
        $kopieArbeid = ['id' => null, 'kopie_van' => $arbeid['id'], 'aantal' => '2'] + $arbeid;
        $product = ['id' => null, 'product_nummer' => 20946, 'aantal' => '30', 'eenheid' => 'minuten', 'verkoop' => '1,90', 'inkoop' => '1,00', 'korting' => '0'];
        $vrij = ['id' => null, 'omschrijving' => 'Transport', 'aantal' => '1', 'eenheid' => 'stuks', 'verkoop' => '75', 'inkoop' => '', 'korting' => ''];
        $groepA = $inhoud['groepen'][0];
        $groepA['regels'] = [$arbeid, $kopieArbeid, $product, $vrij];
        // Groep B: kopie van A (nieuw), als optie.
        $groepB = ['id' => null, 'naam' => 'Optie: montage', 'is_optie' => true, 'regels_tonen' => true, 'pakket_nummer' => 19, 'aantal' => '1',
            'regels' => [['id' => null, 'kopie_van' => $arbeid['id']] + $arbeid]];

        $this->opslaan(20000, ['groepen' => [$groepA, $groepB]])->assertOk();

        $groepen = $offerte->fresh()->groepen;
        $this->assertSame(['Hekwerk 3 m', 'Optie: montage'], $groepen->pluck('naam')->all());
        $this->assertSame([1, 2], $groepen->pluck('volgorde')->all());
        $a = $groepen[0]->regels;
        $this->assertSame(['Arbeid', 'Arbeid', 'Waterjet snijden', null], $a->pluck('product_naam')->all());
        $this->assertSame([20015, 20015, 20946, null], $a->pluck('product_nummer')->all());
        $this->assertSame([1, 2, 3, 4], $a->pluck('volgorde')->all());
        $this->assertSame('Zetten', $a[1]->omschrijving);
        $this->assertSame([102000, 17000, 5700, 7500], $a->map->totaalCent()->all());
        $this->assertSame('Transport', $a[3]->omschrijving);
        $this->assertSame(21, $a[3]->btw_procent);
        $this->assertSame(['Arbeid'], $groepen[1]->regels->pluck('product_naam')->all());
        $this->assertTrue($groepen[1]->is_optie);
        $this->assertSame([false, true], $groepen->pluck('regels_tonen')->all());
        $this->assertSame(102000 + 17000 + 5700 + 7500, $offerte->fresh()->totalen()['excl']);

        // Groep A weg: alleen B blijft over, met volgorde 1.
        $this->opslaan(20000, ['groepen' => [$this->inhoud($offerte)['groepen'][1]]])->assertOk();
        $this->assertSame(['Optie: montage'], $offerte->fresh()->groepen->pluck('naam')->all());
        $this->assertSame(1, $offerte->fresh()->groepen[0]->volgorde);
        $this->assertSame(1, \App\Models\Offerteregel::count());
    }

    public function test_foute_invoer_slaat_niets_op(): void
    {
        $this->maak();
        $offerte = Offerte::firstWhere('nummer', 20000);
        $inhoud = $this->inhoud($offerte);
        $inhoud['groepen'][0]['naam'] = 'Nieuw';
        $inhoud['groepen'][0]['regels'][0]['aantal'] = 'veel';
        $inhoud['groepen'][0]['regels'][1]['verkoop'] = '1,905';
        $inhoud['groepen'][0]['regels'][1]['korting'] = '120';

        $this->opslaan(20000, $inhoud)->assertStatus(422)
            ->assertJsonValidationErrors(['groepen.0.regels.0.aantal', 'groepen.0.regels.1.verkoop', 'groepen.0.regels.1.korting'])
            ->assertJsonFragment(['groepen.0.regels.0.aantal' => ['Groep A, regel 1: aantal is geen getal.']]);

        $this->assertSame('Hekwerk 3 m', $offerte->fresh()->groepen->sole()->naam, 'niets opgeslagen');

        $inhoud = $this->inhoud($offerte);
        $inhoud['groepen'][0]['aantal'] = '0';
        $this->opslaan(20000, $inhoud)->assertStatus(422)->assertJsonValidationErrors('groepen.0.aantal');
    }

    public function test_regels_of_groepen_van_een_andere_offerte_geven_404(): void
    {
        $this->maak();
        $this->maak();
        $vreemd = $this->inhoud(Offerte::firstWhere('nummer', 20001));

        $this->opslaan(20000, $vreemd)->assertNotFound();

        $inhoud = $this->inhoud(Offerte::firstWhere('nummer', 20000));
        $inhoud['groepen'][0]['regels'][] = $vreemd['groepen'][0]['regels'][0];
        $this->opslaan(20000, $inhoud)->assertNotFound();
        $this->assertSame(2, Offerte::firstWhere('nummer', 20001)->groepen->sole()->regels->count());
    }

    public function test_gripp_offerte_is_alleen_lezen(): void
    {
        $offerte = Offerte::create(['nummer' => 18480, 'onderwerp' => 'Uit Gripp', 'datum' => '2026-12-20', 'gripp_id' => 5000]);
        $offerte->groepen()->create(['volgorde' => 1, 'aantal' => '1']);

        $this->opslaan(18480, ['groepen' => []])->assertForbidden();
        $this->als($this->kantoor)->get(route('offertes.edit', 18480))->assertForbidden();
        $this->als($this->kantoor)->put(route('offertes.update', 18480), [])->assertForbidden();
        $this->als($this->kantoor)->get(route('offertes.show', 18480))->assertOk()->assertSee('alleen inzien')
            ->assertDontSee('data-bewerken', false)->assertDontSee('+ Groep');
        $this->assertSame(1, $offerte->groepen()->count());
    }

    public function test_offerte_uit_de_app_toont_bewerken_zoals_gripp(): void
    {
        $this->maak();

        $this->als($this->kantoor)->get(route('offertes.show', 20000))->assertOk()
            ->assertSee('data-bewerken', false)->assertSee('data-opslaan', false)->assertSee('data-annuleren', false)
            ->assertSee('name="aantal"', false)->assertSee('Prijs p.e.')->assertSee('Groep dupliceren')->assertSee('Regel verwijderen')
            ->assertSee('Waterjet snijden (20946)')->assertSee('Pakket 19 – A-Opdracht / offerte calculeren')
            ->assertSee('id="bewerkgegevens"', false)->assertSee('data-factor', false)->assertSee('value="1,9"', false);
    }

    public function test_nieuwe_offerte_krijgt_pas_een_nummer_bij_opslaan(): void
    {
        $concept = $this->nieuwConcept();
        $token = $this->conceptToken($concept);
        $this->assertSame(0, Offerte::count(), 'nog geen offerte');

        $this->als($this->kantoor)->get(route('offertes.concept', $token))->assertOk()
            ->assertSee('Nieuwe offerte')->assertSee('nummer bij opslaan')->assertSee('Hekwerk 3 m')
            ->assertSee('Waterjet snijden (20946)')->assertSee('data-opslaan', false)->assertDontSee('Dupliceren</button>', false)
            ->assertDontSee('20000');

        // Annuleren: niets achter, nummer niet verbruikt, concept weg.
        $this->als($this->kantoor)->get(route('offertes.concept.annuleren', $token))->assertRedirect(route('offertes.index'));
        $this->assertSame(0, Offerte::count());
        $this->als($this->kantoor)->get(route('offertes.concept', $token))->assertNotFound();
        $this->als($this->kantoor)->get(route('offertes.create'))->assertSee('20000');

        // Opslaan met wijzigingen: pas nu 20000, met wat er op het scherm stond.
        $token = $this->conceptToken($this->nieuwConcept());
        $inhoud = $this->inhoudVan(\App\Offertes\Concept::alsOfferte(session('offerteconcepten')[$token]));
        $inhoud['groepen'][0]['regels'][0]['aantal'] = '2';
        $inhoud['groepen'][0]['regels'][] = ['id' => null, 'kopie_van' => $inhoud['groepen'][0]['regels'][1]['id'], 'aantal' => '10']
            + $inhoud['groepen'][0]['regels'][1];
        $inhoud['groepen'][] = ['id' => null, 'naam' => 'Optie', 'is_optie' => true, 'aantal' => '1', 'regels' => [
            ['id' => null, 'omschrijving' => 'Transport', 'aantal' => '1', 'verkoop' => '75']]];
        $this->als($this->kantoor)->putJson(route('offertes.concept.opslaan', $token), $inhoud)
            ->assertOk()->assertJson(['nummer' => 20000, 'url' => route('offertes.show', 20000)]);

        $offerte = Offerte::firstWhere('nummer', 20000);
        $this->assertSame('Hekwerk 3 m', $offerte->onderwerp);
        $this->assertSame(['Arbeid', 'Waterjet snijden', 'Waterjet snijden'], $offerte->groepen[0]->regels->pluck('product_naam')->all());
        $this->assertSame([17000, 0, 1900], $offerte->groepen[0]->regels->map->totaalCent()->all());
        $this->assertSame(21, $offerte->groepen[0]->regels[2]->btw_procent);
        $this->assertTrue($offerte->groepen[1]->is_optie);
        $this->assertSame(17000 + 1900, $offerte->totalen()['excl']);

        // Nogmaals opslaan van hetzelfde concept kan niet (geen dubbele offerte bij dubbelklik).
        $this->als($this->kantoor)->putJson(route('offertes.concept.opslaan', $token), $inhoud)->assertNotFound();
        $this->assertSame(1, Offerte::count());
    }

    public function test_foute_invoer_in_concept_maakt_niets_aan(): void
    {
        $token = $this->conceptToken($this->nieuwConcept());
        $inhoud = $this->inhoudVan(\App\Offertes\Concept::alsOfferte(session('offerteconcepten')[$token]));
        $inhoud['groepen'][0]['regels'][0]['aantal'] = 'veel';

        $this->als($this->kantoor)->putJson(route('offertes.concept.opslaan', $token), $inhoud)->assertStatus(422)
            ->assertJsonValidationErrors('groepen.0.regels.0.aantal');
        $this->assertSame(0, Offerte::count());
        $this->als($this->kantoor)->get(route('offertes.concept', $token))->assertOk(); // concept blijft, je kunt verbeteren
    }

    public function test_concept_alleen_voor_kantoor(): void
    {
        $token = $this->conceptToken($this->nieuwConcept());
        foreach ([User::factory()->werkplaats()->create(), User::factory()->medewerker()->create()] as $gebruiker) {
            $this->als($gebruiker)->get(route('offertes.concept', $token))->assertForbidden();
            $this->als($gebruiker)->putJson(route('offertes.concept.opslaan', $token), ['groepen' => []])->assertForbidden();
        }
        $this->assertSame(0, Offerte::count());
    }
}
