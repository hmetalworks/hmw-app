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
            ->assertSee('Uit Gripp · alleen inzien')
            ->assertSeeInOrder(['Els Vries', 'Inkoop', 'Oud Contact', 'niet actief'])
            ->assertSee('Contactpersonen <span class="zacht" style="font-weight:400">(1)</span>', false)
            ->assertSeeInOrder(['18002', 'Trap', '18001', 'Hekwerk'])
            ->assertSee('data-href="'.route('offertes.show', 18002).'"', false);

        // Relatie uit de app (geen Gripp-id): geen "alleen inzien"; geen offertes.
        $this->als($kantoor)->get(route('relaties.show', $lev))->assertOk()
            ->assertDontSee('alleen inzien')->assertSee('Nog geen offertes voor deze relatie.')->assertSee('Geen contactpersonen.');

        $this->als($kantoor)->get(route('relaties.show', 99999))->assertNotFound();
    }

    public function test_menu_toont_relaties_voor_kantoor(): void
    {
        $kantoor = User::factory()->kantoor()->create();
        $this->als($kantoor)->get(route('offertes.index'))->assertSee('href="'.route('relaties.index').'"', false);
    }
}
