<?php

namespace Tests\Feature;

use App\Enums\OfferteStatus;
use App\Enums\RelatieSoort;
use App\Models\Offerte;
use App\Models\Relatie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelatiesTest extends TestCase
{
    use RefreshDatabase;

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    /** Verzonnen relaties, geen echte klantdata. */
    private function relaties(): array
    {
        $staal = Relatie::create(['klantnummer' => 1000001, 'soort' => RelatieSoort::Bedrijf, 'is_klant' => true, 'naam' => 'Voorbeeld Staal B.V.',
            'straat' => 'Fabrieksweg', 'huisnummer' => '12', 'postcode' => '1234 AB', 'plaats' => 'Ergenshoven', 'telefoon' => '020 123 45 67',
            'email' => 'info@voorbeeld.test', 'kvk_nummer' => '12345678', 'gripp_id' => 501]);
        $staal->contactpersonen()->create(['voornaam' => 'Els', 'achternaam' => 'Vries', 'functie' => 'Inkoop', 'email' => 'els@voorbeeld.test']);
        $staal->contactpersonen()->create(['voornaam' => 'Oud', 'achternaam' => 'Contact', 'actief' => false]);
        $lev = Relatie::create(['klantnummer' => 1000002, 'soort' => RelatieSoort::Bedrijf, 'is_leverancier' => true, 'naam' => 'Plaatleverancier Test', 'plaats' => 'Anderstad']);
        Relatie::create(['klantnummer' => 1000003, 'soort' => RelatieSoort::Particulier, 'is_klant' => true, 'naam' => 'Gestopte Klant', 'actief' => false]);

        foreach ([[18001, 'Hekwerk'], [18002, 'Trap']] as [$nummer, $onderwerp]) {
            Offerte::create(['nummer' => $nummer, 'relatie_id' => $staal->id, 'relatie_naam' => $staal->naam, 'contactpersoon_naam' => 'Els Vries',
                'onderwerp' => $onderwerp, 'datum' => '2026-12-01', 'status' => OfferteStatus::Verzonden, 'gripp_id' => $nummer]);
        }

        return [$staal, $lev];
    }

    public function test_alleen_kantoor_ziet_relaties(): void
    {
        [$staal] = $this->relaties();
        $this->get(route('relaties.index'))->assertRedirect(route('inloggen'));
        foreach ([User::factory()->werkplaats()->create(), User::factory()->medewerker()->create()] as $gebruiker) {
            $this->als($gebruiker)->get(route('relaties.index'))->assertForbidden();
            $this->als($gebruiker)->get(route('relaties.show', $staal))->assertForbidden();
        }
    }

    public function test_overzicht_zoeken_en_filters(): void
    {
        $this->relaties();
        $kantoor = User::factory()->kantoor()->create();

        // Standaard alleen actieve relaties, op naam; aantal offertes erbij.
        $this->als($kantoor)->get(route('relaties.index'))->assertOk()
            ->assertSeeInOrder(['Plaatleverancier Test', 'Voorbeeld Staal B.V.'])
            ->assertDontSee('Gestopte Klant')
            ->assertSee('Relaties');

        $this->als($kantoor)->get(route('relaties.index', ['zoek' => 'ergens']))->assertSee('Voorbeeld Staal')->assertDontSee('Plaatleverancier');
        $this->als($kantoor)->get(route('relaties.index', ['zoek' => '1000002']))->assertSee('Plaatleverancier')->assertDontSee('Voorbeeld Staal');
        $this->als($kantoor)->get(route('relaties.index', ['zoek' => '12345678']))->assertSee('Voorbeeld Staal');
        $this->als($kantoor)->get(route('relaties.index', ['filter' => 'leverancier']))->assertSee('Plaatleverancier')->assertDontSee('Voorbeeld Staal');
        $this->als($kantoor)->get(route('relaties.index', ['filter' => 'klant']))->assertSee('Voorbeeld Staal')->assertDontSee('Plaatleverancier');
        $this->als($kantoor)->get(route('relaties.index', ['filter' => 'inactief']))->assertSee('Gestopte Klant')->assertDontSee('Voorbeeld Staal');
    }

    public function test_relatiekaart_met_gegevens_contactpersonen_en_offertes(): void
    {
        [$staal, $lev] = $this->relaties();
        $kantoor = User::factory()->kantoor()->create();

        $this->als($kantoor)->get(route('relaties.show', $staal))->assertOk()
            ->assertSee('Voorbeeld Staal B.V.')
            ->assertSee('Fabrieksweg 12, 1234 AB Ergenshoven')
            ->assertSee('href="tel:0201234567"', false)
            ->assertSee('href="mailto:info@voorbeeld.test"', false)
            ->assertSee(route('relaties.edit', $staal))
            ->assertSeeInOrder(['Els Vries', 'Inkoop', 'Oud Contact', 'niet actief'])
            ->assertSee('Contactpersonen <span class="zacht" style="font-weight:400">(1)</span>', false)
            ->assertSeeInOrder(['18002', 'Trap', '18001', 'Hekwerk'])
            ->assertSee('data-href="'.route('offertes.show', 18002).'"', false);

        // Relatie zonder offertes en contactpersonen.
        $this->als($kantoor)->get(route('relaties.show', $lev))->assertOk()
            ->assertSee('Nog geen offertes voor deze relatie.')->assertSee('Geen contactpersonen.');

        $this->als($kantoor)->get(route('relaties.show', 99999))->assertNotFound();
    }

    public function test_relatiekaart_toont_opdrachten_facturen_omzet_en_openstaand(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-30 20:00');
        [$staal, $lev] = $this->relaties();
        \App\Models\Opdracht::create(['nummer' => 18500, 'relatie_id' => $staal->id, 'relatie_naam' => $staal->naam, 'onderwerp' => 'Balustrade test', 'datum' => '2026-11-02', 'leverdatum' => '2026-12-04']);
        $factuur = fn ($nummer, $datum, $verval, $excl, $open, $status = 'verzonden') => \App\Models\Verkoopfactuur::create([
            'nummer' => $nummer, 'datum' => $datum, 'vervaldatum' => $verval, 'relatie_id' => $staal->id, 'relatie_naam' => $staal->naam,
            'onderwerp' => 'Factuur '.$nummer, 'status' => $status, 'excl_cent' => $excl, 'incl_cent' => (int) round($excl * 1.21), 'open_cent' => $open]);
        $factuur(25100, '2025-05-01', '2025-05-31', 100000, 0);              // betaald
        $factuur(26100, '2026-12-07', '2027-01-06', 200000, 242000);         // open
        $factuur(26050, '2026-10-01', '2026-10-31', 50000, 60500);           // te laat
        $factuur(26200, '2026-12-28', null, 999900, 0, 'concept');           // telt niet mee

        $this->als(User::factory()->kantoor()->create())->get(route('relaties.show', $staal))->assertOk()
            ->assertSeeInOrder(['Omzet 2026', '€ 2.500', 'Omzet 2025', '€ 1.000', 'Openstaand', '€ 3.025,00', 'waarvan te laat € 605,00'])
            ->assertSeeInOrder(['Offertes', 'Opdrachten <span class="zacht" style="font-weight:400">(1)</span>', '18500', 'Balustrade test', 'Open'], false)
            ->assertSeeInOrder(['Verkoopfacturen <span class="zacht" style="font-weight:400">(4)</span>', '26200', '26100', '26050', 'Te laat', '25100', 'Betaald'], false)
            ->assertSee('data-href="'.route('verkoopfacturen.show', 26100).'"', false);

        $this->als(User::factory()->kantoor()->create())->get(route('relaties.show', $lev))->assertOk()
            ->assertDontSee('Openstaand')->assertSee('Nog geen opdrachten voor deze relatie.')->assertSee('Nog geen facturen voor deze relatie.');
    }

    public function test_menu_toont_relaties_voor_kantoor(): void
    {
        $kantoor = User::factory()->kantoor()->create();
        $this->als($kantoor)->get(route('offertes.index'))->assertSee('href="'.route('relaties.index').'"', false);
    }

    private function nieuwGegevens(array $extra = []): array
    {
        return $extra + ['soort' => 'bedrijf', 'naam' => 'Nieuwe Klant B.V.', 'is_klant' => '1', 'straat' => 'Industrieweg', 'huisnummer' => '5',
            'postcode' => '1234 cd', 'plaats' => 'Testdorp', 'land' => 'nl', 'telefoon' => '0297 000 000', 'email' => 'info@nieuw.test',
            'iban' => 'nl00 test 0123 4567 89', 'betaaltermijn_dagen' => '30', 'factuur_via' => 'email'];
    }

    public function test_nieuwe_relatie_nummert_door_na_het_hoogste_klantnummer(): void
    {
        $this->relaties();
        $kantoor = User::factory()->kantoor()->create();

        $this->als($kantoor)->get(route('relaties.create'))->assertOk()->assertSee('Krijgt klantnummer <strong>1000004</strong>', false);
        $this->als($kantoor)->post(route('relaties.store'), $this->nieuwGegevens())->assertRedirect();

        $nieuw = Relatie::firstWhere('naam', 'Nieuwe Klant B.V.');
        $this->assertSame(1000004, $nieuw->klantnummer);
        $this->assertNull($nieuw->gripp_id);
        $this->assertTrue($nieuw->actief && $nieuw->is_klant && ! $nieuw->is_leverancier);
        $this->assertSame(['1234 CD', 'NL', 'NL00TEST0123456789'], [$nieuw->postcode, $nieuw->land, $nieuw->iban]);
        $this->assertFalse($nieuw->factuuradres_apart);

        // Volgende: 1000005; direct te kiezen bij een nieuwe offerte.
        $this->als($kantoor)->post(route('relaties.store'), $this->nieuwGegevens(['naam' => 'Tweede B.V.']));
        $this->assertSame(1000005, Relatie::firstWhere('naam', 'Tweede B.V.')->klantnummer);
        $this->als($kantoor)->get(route('offertes.create'))->assertSee('Nieuwe Klant B.V. (1000004)');
    }

    public function test_foute_invoer_bij_nieuwe_relatie(): void
    {
        $kantoor = User::factory()->kantoor()->create();
        $this->als($kantoor)->from(route('relaties.create'))
            ->post(route('relaties.store'), $this->nieuwGegevens(['naam' => '', 'email' => 'geen-mail']))
            ->assertRedirect(route('relaties.create'))
            ->assertSessionHasErrors(['naam' => 'Vul een naam in.', 'email' => 'Dit is geen geldig e-mailadres.']);
        $this->assertSame(0, Relatie::count());
    }

    public function test_relatie_uit_de_app_wijzigen_met_factuuradres(): void
    {
        [, $lev] = $this->relaties();
        $kantoor = User::factory()->kantoor()->create();

        $this->als($kantoor)->get(route('relaties.show', $lev))->assertSee('href="'.route('relaties.edit', $lev).'"', false);
        $this->als($kantoor)->get(route('relaties.edit', $lev))->assertOk()->assertSee('value="Plaatleverancier Test"', false);
        $this->als($kantoor)->put(route('relaties.update', $lev), $this->nieuwGegevens([
            'naam' => 'Plaatleverancier Nieuw', 'is_klant' => null, 'is_leverancier' => '1', 'actief' => '1',
            'factuuradres_apart' => '1', 'factuur_straat' => 'Postbus', 'factuur_huisnummer' => '99', 'factuur_postcode' => '1000 AA', 'factuur_plaats' => 'Stad',
        ]))->assertRedirect(route('relaties.show', $lev));

        $lev->refresh();
        $this->assertSame('Plaatleverancier Nieuw', $lev->naam);
        $this->assertTrue($lev->is_leverancier && ! $lev->is_klant && $lev->actief);
        $this->assertSame('Postbus', $lev->factuurAdres()['straat']);
        $this->assertSame(1000002, $lev->klantnummer, 'klantnummer verandert niet');

        // Niet actief zetten, factuuradres weer uit: velden leeg.
        $this->als($kantoor)->put(route('relaties.update', $lev), $this->nieuwGegevens(['naam' => 'Plaatleverancier Nieuw']));
        $lev->refresh();
        $this->assertFalse($lev->actief);
        $this->assertFalse($lev->factuuradres_apart);
        $this->assertNull($lev->factuur_straat);
    }

    public function test_relatie_uit_gripp_is_in_de_app_te_wijzigen(): void
    {
        [$staal] = $this->relaties();
        $kantoor = User::factory()->kantoor()->create();
        $contact = $staal->contactpersonen()->first();

        $this->als($kantoor)->get(route('relaties.show', $staal))->assertSee(route('relaties.edit', $staal))->assertSee('+ Contactpersoon')
            ->assertSee(route('relaties.contact.edit', [$staal, $contact]));
        $this->als($kantoor)->get(route('relaties.edit', $staal))->assertOk();
        $this->als($kantoor)->put(route('relaties.update', $staal), $this->nieuwGegevens())->assertRedirect(route('relaties.show', $staal));
        $this->als($kantoor)->post(route('relaties.contact.store', $staal), ['voornaam' => 'Nieuw', 'achternaam' => 'Contact'])->assertRedirect();
        $this->assertSame(3, $staal->contactpersonen()->count());
        $this->assertNotSame('Voorbeeld Staal B.V.', $staal->fresh()->naam);
        $this->assertSame(501, $staal->fresh()->gripp_id); // blijft gekoppeld, voor de facturen en opdrachten uit Gripp

        // Weghalen kan nog niet (de sync zou hem terugzetten): eerst op niet actief, opschonen later in één keer.
        $contact->update(['gripp_id' => 601]);
        $this->als($kantoor)->delete(route('relaties.contact.destroy', [$staal, $contact]))->assertForbidden();
        $this->als($kantoor)->get(route('relaties.edit', $staal))->assertSee('kan nog niet weg');
    }

    public function test_relatie_met_facturen_kan_niet_weg(): void
    {
        [, $lev] = $this->relaties();
        \App\Models\Verkoopfactuur::create(['nummer' => 25001, 'datum' => '2025-01-10', 'relatie_id' => $lev->id, 'relatie_naam' => $lev->naam]);

        $this->als(User::factory()->kantoor()->create())->delete(route('relaties.destroy', $lev))->assertSessionHasErrors('verwijderen');
        $this->assertNotNull($lev->fresh());
    }

    public function test_contactpersonen_toevoegen_wijzigen_en_uitzetten(): void
    {
        [$staal, $lev] = $this->relaties();
        $kantoor = User::factory()->kantoor()->create();

        $this->als($kantoor)->get(route('relaties.contact.create', $lev))->assertOk();
        $this->als($kantoor)->from(route('relaties.contact.create', $lev))->post(route('relaties.contact.store', $lev), ['functie' => 'Inkoop'])
            ->assertSessionHasErrors(['achternaam' => 'Vul een voornaam of achternaam in.']);
        $this->als($kantoor)->post(route('relaties.contact.store', $lev), ['aanhef' => 'mevr', 'voornaam' => 'Anna', 'achternaam' => 'Bakker',
            'functie' => 'Inkoop', 'email' => 'anna@lev.test', 'mobiel' => '06 11111111'])->assertRedirect(route('relaties.show', $lev));

        $anna = $lev->contactpersonen()->first();
        $this->assertSame(['Anna Bakker', 'Inkoop', true], [$anna->volledigeNaam(), $anna->functie, $anna->actief]);
        $this->als($kantoor)->get(route('relaties.show', $lev))->assertSee('href="'.route('relaties.contact.edit', [$lev, $anna]).'"', false);

        // Werkt er niet meer: uitzetten (niet weggooien; oude offertes noemen haar nog).
        $this->als($kantoor)->put(route('relaties.contact.update', [$lev, $anna]), ['voornaam' => 'Anna', 'achternaam' => 'Bakker-de Vries'])
            ->assertRedirect(route('relaties.show', $lev));
        $anna->refresh();
        $this->assertSame('Anna Bakker-de Vries', $anna->volledigeNaam());
        $this->assertFalse($anna->actief);

        // Contactpersoon van een andere relatie via deze relatie: 404.
        $vanStaal = $staal->contactpersonen()->first();
        $this->als($kantoor)->get(route('relaties.contact.edit', [$lev, $vanStaal]))->assertNotFound();
    }
}
