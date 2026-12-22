<?php

namespace Tests\Feature;

use App\Enums\OfferteStatus;
use App\Models\Offerte;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OffertesTest extends TestCase
{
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
            'status' => OfferteStatus::Verzonden, 'gripp_totaal_excl_cent' => $grippExcl, 'gripp_totaal_incl_cent' => $grippExcl ? 4279226 : null,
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

        $this->als($kantoor)->get(route('offertes.index'))
            ->assertOk()->assertSeeInOrder(['18454', '€ 35.365,46', '17001', 'Akkoord']);

        $this->als($kantoor)->get(route('offertes.index', ['zoek' => 'trap']))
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
            ->assertSee('Totaal gelijk aan Gripp')
            ->assertSeeInOrder(['Afname 1 stuk', '€ 1.798,96', '€ 1.405,36', '€ 769,36', '€ 117'])
            ->assertSee('Loonkosten')
            ->assertSee('Winst')
            ->assertSee('Wat levert het op?')
            ->assertSee('€ 35.365,46')
            ->assertSee('€ 42.792,26')
            ->assertSee('lege regels verborgen');
    }

    public function test_optie_telt_niet_mee(): void
    {
        $offerte = $this->offerte(bAlsOptie: true, grippExcl: null);

        $this->assertSame(3536546 - 1601038, $offerte->totalen()['excl']);

        $this->als(User::factory()->kantoor()->create())->get(route('offertes.show', 18454))
            ->assertOk()
            ->assertSee('Optie B telt niet mee')
            ->assertSee('Totaal offerte (zonder opties)')
            ->assertSee('€ 19.355,08');
    }

    public function test_kleur_volgt_kostprijs_en_tarief(): void
    {
        $this->assertSame('rood', \App\Models\Instelling::kleur(5299));
        $this->assertSame('oranje', \App\Models\Instelling::kleur(5300));
        $this->assertSame('groen', \App\Models\Instelling::kleur(8500));
        $this->assertSame('grijs', \App\Models\Instelling::kleur(null));
    }

    public function test_instellingen_aanpassen(): void
    {
        $kantoor = User::factory()->kantoor()->create();

        $this->als($kantoor)->get(route('instellingen.index'))->assertOk()->assertSee('53,00')->assertSee('85,00');

        $this->als($kantoor)->put(route('instellingen.update'), ['kostprijs' => '55,50', 'tarief' => '€ 90'])
            ->assertRedirect(route('instellingen.index'));
        $this->assertSame(5550, \App\Models\Instelling::kostprijsPerUur());
        $this->assertSame(9000, \App\Models\Instelling::normaalTarief());

        $this->als($kantoor)->put(route('instellingen.update'), ['kostprijs' => 'veel', 'tarief' => '90'])
            ->assertSessionHasErrors('kostprijs');
        $this->als($kantoor)->put(route('instellingen.update'), ['kostprijs' => '95', 'tarief' => '90'])
            ->assertSessionHasErrors('tarief');
        $this->assertSame(5550, \App\Models\Instelling::kostprijsPerUur());
    }

    public function test_alleen_kantoor_ziet_instellingen(): void
    {
        foreach ([User::factory()->werkplaats()->create(), User::factory()->medewerker()->create()] as $gebruiker) {
            $this->als($gebruiker)->get(route('instellingen.index'))->assertForbidden();
            $this->als($gebruiker)->put(route('instellingen.update'), ['kostprijs' => '1', 'tarief' => '2'])->assertForbidden();
        }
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
}
