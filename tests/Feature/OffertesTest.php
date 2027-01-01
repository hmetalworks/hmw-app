<?php

namespace Tests\Feature;

use App\Enums\OfferteStatus;
use App\Models\Instelling;
use App\Models\Offerte;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MaaktConcepten;
use Tests\TestCase;

class OffertesTest extends TestCase
{
    use MaaktConcepten;
    use RefreshDatabase;

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    /** Offerte 18454 met de echte getallen (verzonnen namen), groep B als optie. */
    private function offerte(bool $bAlsOptie = false, ?int $grippExcl = 3536546): Offerte
    {
        $offerte = Offerte::create([
            'nummer' => 18454, 'relatie_naam' => 'Voorbeeld Klant B.V.', 'contactpersoon_naam' => 'Piet Test',
            'onderwerp' => 'Trolley bouwpakket', 'klantreferentie' => 'REF-51', 'datum' => '2026-12-08',
            'status' => OfferteStatus::Verzonden, 'gripp_id' => 4232, 'gripp_totaal_excl_cent' => $grippExcl, 'gripp_totaal_incl_cent' => $grippExcl ? 4279226 : null,
        ]);

        $namen = ['Afname 1 stuk', 'Afname 17 stuks', 'Montage 1 stuk', 'Montage 17 stuks'];
        foreach (require __DIR__.'/../Fixtures/Offerte18454.php' as $i => $g) {
            $groep = $offerte->groepen()->create([
                'volgorde' => $i + 1, 'naam' => $namen[$i], 'aantal' => $g['aantal'], 'pakket_nummer' => 19,
                'is_optie' => $bAlsOptie && $i === 1,
            ]);
            foreach ($g['regels'] as $j => $r) {
                $groep->regels()->create([
                    'volgorde' => $j + 1, 'product_naam' => $r[4] === 'uur' ? 'Arbeid' : 'Product '.$j,
                    'aantal' => $r[0], 'verkoopprijs_cent' => $r[1], 'inkoopprijs_cent' => $r[2],
                    'korting_procent' => $r[3], 'eenheid' => $r[4],
                ]);
            }
        }

        return $offerte;
    }

    public function test_alleen_kantoor_ziet_offertes(): void
    {
        $this->offerte();

        foreach ([User::factory()->werkplaats()->create(), User::factory()->medewerker()->create()] as $gebruiker) {
            $this->als($gebruiker)->get(route('offertes.index'))->assertForbidden();
            $this->als($gebruiker)->get(route('offertes.show', 18454))->assertForbidden();
            $this->als($gebruiker)->get(route('controle.offertes'))->assertForbidden();
        }
    }

    public function test_overzicht_met_zoeken(): void
    {
        $this->offerte();
        Offerte::create(['nummer' => 17001, 'relatie_naam' => 'Ander Bedrijf', 'onderwerp' => 'Trap', 'datum' => '2025-03-01', 'status' => OfferteStatus::Akkoord]);
        $kantoor = User::factory()->kantoor()->create();

        $this->als($kantoor)->get(route('offertes.index', ['status' => 'alle']))
            ->assertOk()->assertSeeInOrder(['18454', '€ 35.365,46', '17001', 'Akkoord']);
        // Hele rij klikbaar; status filter met één klik (knoppen, geen keuzelijst).
        $this->als($kantoor)->get(route('offertes.index'))
            ->assertSee('data-href="'.route('offertes.show', 18454).'"', false)
            ->assertSee('href="'.route('offertes.index', ['status' => 'akkoord']).'"', false);

        // Tabbladen met aantallen; standaard Verzonden.
        $this->als($kantoor)->get(route('offertes.index'))->assertSeeInOrder(['Concept', 'Verzonden', 'Akkoord', '1', 'Afgewezen', 'Alle', '2'])
            ->assertDontSee('17001');
        $this->als($kantoor)->get(route('offertes.index', ['zoek' => 'trap', 'status' => 'alle']))
            ->assertOk()->assertSee('17001')->assertDontSee('Trolley');
        $this->als($kantoor)->get(route('offertes.index', ['zoek' => '18454']))
            ->assertOk()->assertSee('Trolley')->assertDontSee('17001');
        $this->als($kantoor)->get(route('offertes.index', ['status' => 'akkoord']))
            ->assertOk()->assertSee('17001')->assertDontSee('Trolley');
    }

    public function test_offertepagina_zoals_het_ontwerp(): void
    {
        $this->offerte();

        $this->als(User::factory()->kantoor()->create())->get(route('offertes.show', 18454))
            ->assertOk()
            ->assertSee('Trolley bouwpakket')
            ->assertSee('t.a.v. Piet Test')
            ->assertSee('Gelijk aan Gripp, tot op de cent.')
            ->assertSeeInOrder(['Afname 1 stuk', '€ 1.798,96', '€ 1.405,36', '€ 769,36', '€ 117'])
            ->assertSee('Loonkosten')
            ->assertSee('Winst')
            ->assertSee('€ 98/u')
            ->assertSee('<details class="kaart klein-kaart opbrengst" id="opbrengst">', false) // standaard dicht
            ->assertSee('<th class="getal intern">Inkoop</th>', false)
            ->assertSee('€ 5.971,97 onder € 120 per uur')
            ->assertSee('Wat levert het op?')
            ->assertSee('€ 35.365,46')
            ->assertSee('€ 42.792,26')
            ->assertSee('lege regels verborgen');
    }

    public function test_optie_telt_niet_mee(): void
    {
        $offerte = $this->offerte(bAlsOptie: true);
        $this->assertTrue($offerte->gelijkAanGripp(), 'Gripp telt opties mee; de controle ook');

        $this->assertSame(3536546 - 1601038, $offerte->totalen()['excl']);

        $this->als(User::factory()->kantoor()->create())->get(route('offertes.show', 18454))
            ->assertOk()
            ->assertSee('Optie B telt niet mee')
            ->assertSee('Totaal offerte (zonder opties)')
            ->assertSee('€ 19.355,08');
    }

    public function test_kleur_volgt_kostprijs_en_tarief(): void
    {
        $this->assertSame('rood', Instelling::kleur(7999));
        $this->assertSame('oranje', Instelling::kleur(8000));
        $this->assertSame('oranje', Instelling::kleur(11999));
        $this->assertSame('groen', Instelling::kleur(12000));
        $this->assertSame('donkergroen', Instelling::kleur(15000));
        $this->assertSame('donkergroen', Instelling::kleur(25000));
        $this->assertSame('grijs', Instelling::kleur(null));
    }

    public function test_instellingen_aanpassen(): void
    {
        $kantoor = User::factory()->kantoor()->create();

        $this->als($kantoor)->get(route('instellingen.index'))->assertOk()
            ->assertSeeInOrder(['53,00', '80,00', '120,00', '150,00', '200,00']);

        $goed = ['kostprijs' => '55,50', 'oranje' => '€ 85', 'groen' => '125', 'donkergroen' => '160', 'max' => '220'];
        $this->als($kantoor)->put(route('instellingen.update'), $goed)->assertRedirect(route('instellingen.index'));
        $this->assertSame(5550, Instelling::kostprijsPerUur());
        $this->assertSame(['oranje' => 8500, 'groen' => 12500, 'donkergroen' => 16000, 'max' => 22000], Instelling::meter());

        $this->als($kantoor)->put(route('instellingen.update'), ['kostprijs' => 'veel'] + $goed)
            ->assertSessionHasErrors('kostprijs');
        $this->als($kantoor)->put(route('instellingen.update'), ['groen' => '80'] + $goed)
            ->assertSessionHasErrors('groen');
        $this->assertSame(5550, Instelling::kostprijsPerUur());
        $this->assertSame(12500, Instelling::doelPerUur());
    }

    public function test_alleen_kantoor_ziet_instellingen(): void
    {
        foreach ([User::factory()->werkplaats()->create(), User::factory()->medewerker()->create()] as $gebruiker) {
            $this->als($gebruiker)->get(route('instellingen.index'))->assertForbidden();
            $this->als($gebruiker)->put(route('instellingen.update'), ['kostprijs' => '1'])->assertForbidden();
        }
    }

    public function test_meter_vol_boven_max_maar_echt_getal(): void
    {
        $offerte = Offerte::create(['nummer' => 18500, 'onderwerp' => 'Snel klusje', 'datum' => '2026-12-20']);
        $groep = $offerte->groepen()->create(['volgorde' => 1, 'aantal' => '1']);
        $groep->regels()->create(['volgorde' => 1, 'product_naam' => 'Arbeid', 'aantal' => '2', 'eenheid' => 'uur', 'verkoopprijs_cent' => 25000]);

        $this->als(User::factory()->kantoor()->create())->get(route('offertes.show', 18500))
            ->assertOk()
            ->assertSee('€ 250/u')
            ->assertSee('€ 260,00 boven € 120 per uur')
            ->assertSee('class="streep" style="left: 100%"', false); // streepje helemaal rechts (vol)
    }

    public function test_onder_2_arbeidsuren_alleen_wat_overblijft(): void
    {
        $offerte = Offerte::create(['nummer' => 18501, 'onderwerp' => 'Klein klusje', 'datum' => '2026-12-20']);
        $groep = $offerte->groepen()->create(['volgorde' => 1, 'aantal' => '1']);
        $groep->regels()->create(['volgorde' => 1, 'product_naam' => 'Arbeid', 'aantal' => '1.5', 'eenheid' => 'uur', 'verkoopprijs_cent' => 8500]);
        $groep->regels()->create(['volgorde' => 2, 'product_naam' => 'Inkoop calculatie', 'aantal' => '1', 'eenheid' => 'stuks', 'verkoopprijs_cent' => 5000, 'inkoopprijs_cent' => 3000]);

        $this->als(User::factory()->kantoor()->create())->get(route('offertes.show', 18501))
            ->assertOk()
            ->assertSee('Minder dan 2 arbeidsuren')
            ->assertSee('€ 147,50')
            ->assertDontSee('class="balk"', false);
    }

    public function test_onbekende_offerte_geeft_404(): void
    {
        $this->als(User::factory()->kantoor()->create())->get(route('offertes.show', 99999))->assertNotFound();
    }

    public function test_controle_legt_alle_offertes_naast_gripp(): void
    {
        $this->offerte();
        Offerte::create(['nummer' => 17001, 'onderwerp' => 'Trap', 'datum' => '2025-03-01', 'gripp_totaal_excl_cent' => 100]);

        $this->als(User::factory()->kantoor()->create())->get(route('controle.offertes'))
            ->assertOk()
            ->assertSeeInOrder(['Gelijk aan Gripp', '1', 'Afwijkend', '1'])
            ->assertSee('17001');
    }

    public function test_gripp_offerte_dupliceren_naar_nieuwe_offerte_tot_op_de_cent(): void
    {
        $this->travelTo('2027-01-05 10:00');
        $oud = $this->offerte(bAlsOptie: true);
        $kantoor = User::factory()->kantoor()->create();

        $this->als($kantoor)->get(route('offertes.show', 18454))->assertSee('Dupliceren');
        $concept = $this->als($kantoor)->post(route('offertes.dupliceren', 18454));
        $this->assertSame(1, Offerte::count(), 'nog geen nieuwe offerte');
        $this->als($kantoor)->get(route('offertes.concept', $this->conceptToken($concept)))->assertOk()
            ->assertSee('Kopie van 18454')->assertSee('nummer bij opslaan')->assertSee('Afname 17 stuks');

        // Annuleren laat niets achter en gaat terug naar de oude offerte.
        $this->als($kantoor)->get(route('offertes.concept.annuleren', $this->conceptToken($concept)))
            ->assertRedirect(route('offertes.show', 18454));
        $this->assertSame(1, Offerte::count());

        $nieuw = $this->conceptOpslaan($this->als($kantoor)->post(route('offertes.dupliceren', 18454)), $kantoor);
        $this->assertSame(20000, $nieuw->nummer);
        $this->assertNull($nieuw->gripp_id);
        $this->assertTrue($nieuw->isBewerkbaar());
        $this->assertSame(OfferteStatus::Concept, $nieuw->status);
        $this->assertSame('2027-01-05', $nieuw->datum->toDateString());
        $this->assertSame(['Trolley bouwpakket', 'Voorbeeld Klant B.V.', 'REF-51'], [$nieuw->onderwerp, $nieuw->relatie_naam, $nieuw->klantreferentie]);
        $this->assertSame(['Afname 1 stuk', 'Afname 17 stuks', 'Montage 1 stuk', 'Montage 17 stuks'], $nieuw->groepen->pluck('naam')->all());
        $this->assertSame([false, true, false, false], $nieuw->groepen->pluck('is_optie')->all());
        $this->assertSame($oud->groepen->flatMap->regels->count(), $nieuw->groepen->flatMap->regels->count());

        // Gripp telt alle groepen: € 35.365,46 excl., € 42.792,26 incl. Ook de kopie, tot op de cent.
        $alles = $nieuw->totalen(metOpties: true);
        $this->assertSame([3536546, 4279226], [$alles['excl'], $alles['incl']]);
        $this->assertSame($oud->totalen(), $nieuw->totalen());

        // De oude offerte blijft zoals hij was; de volgende kopie krijgt 20001.
        $this->assertSame(4232, $oud->fresh()->gripp_id);
        $this->assertSame(OfferteStatus::Verzonden, $oud->fresh()->status);
        $this->assertSame(20001, $this->conceptOpslaan($this->als($kantoor)->post(route('offertes.dupliceren', 18454)), $kantoor)->nummer);
        $this->assertSame(3, Offerte::count());
    }

    public function test_alleen_kantoor_mag_dupliceren(): void
    {
        $this->offerte();
        foreach ([User::factory()->werkplaats()->create(), User::factory()->medewerker()->create()] as $gebruiker) {
            $this->als($gebruiker)->post(route('offertes.dupliceren', 18454))->assertForbidden();
        }
        $this->assertSame(1, Offerte::count());
    }

    public function test_offerte_afgewezen_en_terug(): void
    {
        $offerte = $this->offerte();
        $offerte->update(['status' => OfferteStatus::Verzonden]);
        $kantoor = User::factory()->kantoor()->create();

        $this->als($kantoor)->get(route('offertes.show', 18454))->assertSee('Afgewezen</button>', false);
        $this->als($kantoor)->post(route('offertes.afgewezen', 18454))->assertSessionHas('melding', 'Offerte 18454 staat op afgewezen.');
        $this->assertSame(OfferteStatus::Afgewezen, $offerte->fresh()->status);
        $this->als($kantoor)->get(route('offertes.index', ['status' => 'afgewezen']))->assertSee('18454');
        $this->als($kantoor)->get(route('offertes.show', 18454))->assertSee('Niet meer afgewezen');

        $this->als($kantoor)->delete(route('offertes.afgewezen.terug', 18454));
        $this->assertSame(OfferteStatus::Verzonden, $offerte->fresh()->status);

        $this->als(User::factory()->werkplaats()->create())->post(route('offertes.afgewezen', 18454))->assertForbidden();
    }
}
