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
use Tests\TestCase;

class OfferteMakenTest extends TestCase
{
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

    private function maak(array $velden = []): \Illuminate\Testing\TestResponse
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

        $this->maak(['contactpersoon_id' => $contact->id])->assertRedirect(route('offertes.show', 20000));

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
        $this->maak()->assertRedirect(route('offertes.show', 20001));
    }

    public function test_pakket_is_een_kopie(): void
    {
        $this->maak();
        Pakket::firstWhere('nummer', 19)->regels()->update(['verkoopprijs_cent' => 9999]);

        $this->assertSame([8500, 190], Offerte::firstWhere('nummer', 20000)->groepen->sole()->regels->pluck('verkoopprijs_cent')->all());
    }

    public function test_relatie_moet_bestaan_en_contact_moet_bij_relatie_horen(): void
    {
        $this->maak(['relatie' => 'Bestaat Niet B.V.'])->assertSessionHasErrors('relatie');
        $this->assertSame(0, Offerte::count());

        $ander = Relatie::create(['soort' => RelatieSoort::Bedrijf, 'naam' => 'Ander B.V.']);
        $vreemd = Contactpersoon::create(['relatie_id' => $ander->id, 'voornaam' => 'Piet', 'achternaam' => 'Vreemd']);
        $this->maak(['relatie' => 'Voorbeeld Staal B.V.', 'contactpersoon_id' => $vreemd->id])->assertRedirect();

        $this->assertNull(Offerte::first()->contactpersoon_id);
        $this->assertSame($this->klant->id, Offerte::first()->relatie_id, 'ook te vinden op alleen de naam');
    }

    public function test_groep_toevoegen_met_ander_pakket(): void
    {
        $this->maak();

        $this->als($this->kantoor)->post(route('offertes.groepen.store', 20000), ['pakket' => 16, 'naam' => 'Optie: montage'])
            ->assertRedirect(route('offertes.show', 20000));

        $groepen = Offerte::firstWhere('nummer', 20000)->groepen;
        $this->assertSame([19, 16], $groepen->pluck('pakket_nummer')->all());
        $this->assertSame([1, 2], $groepen->pluck('volgorde')->all());
        $this->assertSame('Optie: montage', $groepen[1]->naam);

        $this->als($this->kantoor)->get(route('offertes.show', 20000))
            ->assertOk()->assertSee('+ Groep')->assertSee('Pakket 16 – Ander pakket');
    }

    public function test_gripp_offerte_kun_je_niet_wijzigen(): void
    {
        Offerte::create(['nummer' => 18480, 'onderwerp' => 'Uit Gripp', 'datum' => '2026-12-20', 'gripp_id' => 5000]);

        $this->als($this->kantoor)->post(route('offertes.groepen.store', 18480), ['pakket' => 19])->assertForbidden();
        $this->als($this->kantoor)->get(route('offertes.show', 18480))->assertOk()->assertSee('alleen inzien')->assertDontSee('+ Groep');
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

    public function test_groep_naam_omschrijving_en_aantal_met_meeschalen(): void
    {
        $this->maak();
        $groep = Offerte::firstWhere('nummer', 20000)->groepen->sole();
        $groep->regels[0]->update(['aantal' => '12']);
        $groep->regels[1]->update(['aantal' => '183']);

        $this->als($this->kantoor)->get(route('offertes.groepen.edit', [20000, $groep->id]))->assertOk()->assertSee('Hekwerk 3 m');

        $this->als($this->kantoor)->put(route('offertes.groepen.update', [20000, $groep->id]), [
            'naam' => 'Trolley – afname 17 stuks', 'omschrijving' => "17x trolley\r\nPrijs per stuk.", 'aantal' => '17', 'schalen' => '1',
        ])->assertRedirect(route('offertes.show', 20000));

        $groep->refresh()->load('regels');
        $this->assertSame('Trolley – afname 17 stuks', $groep->naam);
        $this->assertSame("17x trolley\nPrijs per stuk.", $groep->omschrijving);
        $this->assertSame('17', rtrim(rtrim($groep->aantal, '0'), '.'));
        $this->assertSame(['204', '3111'], $groep->regels->map(fn ($r) => rtrim(rtrim($r->aantal, '0'), '.'))->all());

        // Terug naar 3 zonder meeschalen: regels blijven.
        $this->als($this->kantoor)->put(route('offertes.groepen.update', [20000, $groep->id]), ['naam' => 'X', 'aantal' => '3']);
        $this->assertSame(['204', '3111'], $groep->fresh()->regels->map(fn ($r) => rtrim(rtrim($r->aantal, '0'), '.'))->all());

        // Ongeldig aantal.
        $this->als($this->kantoor)->put(route('offertes.groepen.update', [20000, $groep->id]), ['aantal' => '0'])->assertSessionHasErrors('aantal');
        $this->als($this->kantoor)->put(route('offertes.groepen.update', [20000, $groep->id]), ['aantal' => 'veel'])->assertSessionHasErrors('aantal');
    }

    public function test_aantal_met_komma(): void
    {
        $this->maak();
        $groep = Offerte::firstWhere('nummer', 20000)->groepen->sole();

        $this->als($this->kantoor)->put(route('offertes.groepen.update', [20000, $groep->id]), ['aantal' => '2,5']);

        $this->assertSame('2.5', rtrim(rtrim($groep->fresh()->aantal, '0'), '.'));
    }

    public function test_gripp_offerte_kop_en_groep_niet_wijzigen(): void
    {
        $offerte = Offerte::create(['nummer' => 18480, 'onderwerp' => 'Uit Gripp', 'datum' => '2026-12-20', 'gripp_id' => 5000]);
        $groep = $offerte->groepen()->create(['volgorde' => 1, 'aantal' => '1']);

        $this->als($this->kantoor)->get(route('offertes.edit', 18480))->assertForbidden();
        $this->als($this->kantoor)->put(route('offertes.update', 18480), [])->assertForbidden();
        $this->als($this->kantoor)->get(route('offertes.groepen.edit', [18480, $groep->id]))->assertForbidden();
        $this->als($this->kantoor)->put(route('offertes.groepen.update', [18480, $groep->id]), ['aantal' => '2'])->assertForbidden();
        $this->als($this->kantoor)->get(route('offertes.show', 18480))->assertDontSee('Wijzigen</a>', false);
    }

    public function test_groep_van_andere_offerte_geeft_404(): void
    {
        $this->maak();
        $this->maak();
        $vreemd = Offerte::firstWhere('nummer', 20001)->groepen->sole();

        $this->als($this->kantoor)->get(route('offertes.groepen.edit', [20000, $vreemd->id]))->assertNotFound();
    }

    public function test_regels_invullen_zoals_gripp_tot_op_de_cent(): void
    {
        $this->maak();
        $groep = Offerte::firstWhere('nummer', 20000)->groepen->sole();
        [$arbeid, $waterjet] = $groep->regels->all();

        $this->als($this->kantoor)->put(route('offertes.regels.update', [20000, $groep->id]), ['regels' => [
            $arbeid->id => ['omschrijving' => "Snijden 1,5 u\r\nZetten 4 u", 'aantal' => '0,75', 'eenheid' => 'uur', 'inkoop' => '0', 'verkoop' => '85,00', 'korting' => '10'],
            $waterjet->id => ['omschrijving' => '', 'aantal' => '183', 'eenheid' => 'minuten', 'inkoop' => '€ 1,00', 'verkoop' => '1,90', 'korting' => ''],
        ]])->assertRedirect();

        $groep->refresh()->load('regels');
        $this->assertSame("Snijden 1,5 u\nZetten 4 u", $groep->regels[0]->omschrijving);
        $this->assertSame(5737, $groep->regels[0]->totaalCent(), '0,75 × 85 − 10% = € 57,37, zoals Gripp');
        $this->assertSame(34770, $groep->regels[1]->totaalCent());
        $this->assertSame(100, $groep->regels[1]->inkoopprijs_cent);
        $this->assertSame(5737 + 34770, Offerte::firstWhere('nummer', 20000)->totalen()['excl']);
    }

    public function test_foute_invoer_wordt_niet_opgeslagen(): void
    {
        $this->maak();
        $groep = Offerte::firstWhere('nummer', 20000)->groepen->sole();
        [$arbeid, $waterjet] = $groep->regels->all();

        $this->als($this->kantoor)->put(route('offertes.regels.update', [20000, $groep->id]), ['regels' => [
            $arbeid->id => ['aantal' => '12', 'verkoop' => '85'],
            $waterjet->id => ['aantal' => 'veel', 'verkoop' => '1,905', 'korting' => '120'],
        ]])->assertSessionHasErrors(["regels.{$waterjet->id}.aantal", "regels.{$waterjet->id}.verkoop", "regels.{$waterjet->id}.korting"]);

        $this->assertSame('0', rtrim(rtrim($arbeid->fresh()->aantal, '0'), '.'), 'niets opgeslagen bij een fout');
    }

    public function test_regel_toevoegen_en_verwijderen(): void
    {
        $this->maak();
        $groep = Offerte::firstWhere('nummer', 20000)->groepen->sole();

        $this->als($this->kantoor)->post(route('offertes.regels.store', [20000, $groep->id]), ['product' => 20946])->assertRedirect();
        $this->als($this->kantoor)->post(route('offertes.regels.store', [20000, $groep->id]), [])->assertRedirect();

        $regels = $groep->fresh()->regels;
        $this->assertCount(4, $regels);
        $this->assertSame('Waterjet snijden', $regels[2]->product_naam);
        $this->assertSame(190, $regels[2]->verkoopprijs_cent);
        $this->assertSame('minuten', $regels[2]->eenheid);
        $this->assertNull($regels[3]->product_naam, 'vrije regel');

        $this->als($this->kantoor)->put(route('offertes.regels.update', [20000, $groep->id]), ['verwijder' => [$regels[0]->id, $regels[2]->id]])->assertRedirect();

        $over = $groep->fresh()->regels;
        $this->assertSame([$regels[1]->id, $regels[3]->id], $over->pluck('id')->all());
        $this->assertSame([1, 2], $over->pluck('volgorde')->all(), 'opnieuw genummerd');
    }

    public function test_regels_van_gripp_offerte_niet_wijzigen(): void
    {
        $offerte = Offerte::create(['nummer' => 18480, 'onderwerp' => 'Uit Gripp', 'datum' => '2026-12-20', 'gripp_id' => 5000]);
        $groep = $offerte->groepen()->create(['volgorde' => 1, 'aantal' => '1']);

        $this->als($this->kantoor)->put(route('offertes.regels.update', [18480, $groep->id]), [])->assertForbidden();
        $this->als($this->kantoor)->post(route('offertes.regels.store', [18480, $groep->id]), [])->assertForbidden();
    }

    public function test_bewerkbare_offerte_toont_invulvelden(): void
    {
        $this->maak();

        $this->als($this->kantoor)->get(route('offertes.show', 20000))
            ->assertOk()->assertSee('Regels opslaan')->assertSee('+ Product')->assertSee('Waterjet snijden (20946)')
            ->assertSee('name="regels[', false);
    }
}
