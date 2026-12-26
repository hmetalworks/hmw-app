<?php

namespace Tests\Feature;

use App\Enums\OfferteStatus;
use App\Enums\RelatieSoort;
use App\Models\Logregel;
use App\Models\Offerte;
use App\Models\Offertegroep;
use App\Models\Offerteregel;
use App\Models\Relatie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MaaktConcepten;
use Tests\TestCase;

class VerwijderenTest extends TestCase
{
    use MaaktConcepten;
    use RefreshDatabase;

    private User $kantoor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->kantoor = User::factory()->kantoor()->create(['name' => 'Stefan Test']);
    }

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    private function relatie(?int $gripp = null): Relatie
    {
        return Relatie::create(['klantnummer' => 1000000 + Relatie::count() + 1, 'soort' => RelatieSoort::Bedrijf, 'naam' => 'Voorbeeld '.(Relatie::count() + 1), 'gripp_id' => $gripp]);
    }

    private function offerte(int $nummer, OfferteStatus $status, ?Relatie $relatie = null, ?int $gripp = null, ?int $contact = null): Offerte
    {
        $o = Offerte::create(['nummer' => $nummer, 'relatie_id' => $relatie?->id, 'relatie_naam' => $relatie?->naam ?? 'Klant', 'contactpersoon_id' => $contact,
            'onderwerp' => 'Hekwerk', 'datum' => '2026-12-20', 'status' => $status, 'gripp_id' => $gripp]);
        $g = $o->groepen()->create(['volgorde' => 1, 'naam' => 'A', 'aantal' => '1']);
        $g->regels()->create(['volgorde' => 1, 'product_naam' => 'Arbeid', 'aantal' => '2', 'eenheid' => 'uur', 'verkoopprijs_cent' => 8500]);

        return $o;
    }

    public function test_offerte_uit_de_app_verwijderen_in_elke_status_met_logregel(): void
    {
        foreach ([OfferteStatus::Concept, OfferteStatus::Verzonden, OfferteStatus::Akkoord, OfferteStatus::Afgewezen] as $i => $status) {
            $this->offerte(20000 + $i, $status);
        }
        $this->als($this->kantoor)->get(route('offertes.edit', 20002))->assertOk()
            ->assertSee('Offerte verwijderen')->assertSee('deze offerte staat op AKKOORD');

        foreach ([20000, 20001, 20002, 20003] as $nummer) {
            $this->als($this->kantoor)->delete(route('offertes.destroy', $nummer))->assertRedirect(route('offertes.index'));
        }
        $this->assertSame(0, Offerte::count());
        $this->assertSame(0, Offertegroep::count(), 'groepen gaan mee');
        $this->assertSame(0, Offerteregel::count(), 'regels gaan mee');

        $regel = Logregel::latest('id')->first();
        $this->assertSame('Stefan Test', $regel->gebruiker);
        $this->assertSame('Offerte 20003 (Hekwerk, Klant, Afgewezen, € 170,00 excl. btw) verwijderd.', $regel->omschrijving);
        $this->als($this->kantoor)->get(route('controle.index'))->assertSee('Offerte 20003 (Hekwerk')->assertSee('Stefan Test');

        // Nummer wordt niet opnieuw gebruikt; het nummer vooraf tonen legt niets vast.
        $this->als($this->kantoor)->get(route('offertes.create'))->assertSee('20004');
        $this->als($this->kantoor)->get(route('offertes.create'))->assertSee('20004');
        $nieuw = $this->conceptOpslaan($this->als($this->kantoor)->post(route('offertes.store'),
            ['relatie' => $this->relatie()->naam.' (1000001)', 'onderwerp' => 'Nieuw', 'datum' => '2026-12-24', 'geldig_dagen' => 30]), $this->kantoor);
        $this->assertSame(20004, $nieuw->nummer);
    }

    public function test_gripp_offerte_en_andere_rollen_kunnen_niet_verwijderen(): void
    {
        $this->offerte(18454, OfferteStatus::Verzonden, gripp: 4232);
        $this->offerte(20000, OfferteStatus::Concept);
        $this->als($this->kantoor)->delete(route('offertes.destroy', 18454))->assertForbidden();
        foreach ([User::factory()->werkplaats()->create(), User::factory()->medewerker()->create()] as $gebruiker) {
            $this->als($gebruiker)->delete(route('offertes.destroy', 20000))->assertForbidden();
        }
        $this->assertSame(2, Offerte::count());
        $this->assertSame(0, Logregel::count());
    }

    public function test_relatie_alleen_zonder_offertes_verwijderen(): void
    {
        $met = $this->relatie();
        $zonder = $this->relatie();
        $zonder->contactpersonen()->create(['voornaam' => 'Els', 'achternaam' => 'Test']);
        $this->offerte(20000, OfferteStatus::Concept, $met);
        $gripp = $this->relatie(gripp: 77);

        $this->als($this->kantoor)->get(route('relaties.edit', $met))->assertSee('Deze relatie heeft 1 offerte')->assertDontSee('Relatie verwijderen');
        $this->als($this->kantoor)->from(route('relaties.edit', $met))->delete(route('relaties.destroy', $met))
            ->assertRedirect(route('relaties.edit', $met))->assertSessionHasErrors('verwijderen');
        $this->als($this->kantoor)->delete(route('relaties.destroy', $gripp))->assertForbidden();

        $this->als($this->kantoor)->get(route('relaties.edit', $zonder))->assertSee('Relatie verwijderen');
        $this->als($this->kantoor)->delete(route('relaties.destroy', $zonder))->assertRedirect(route('relaties.index'));
        $this->assertNull(Relatie::find($zonder->id));
        $this->assertSame(0, $zonder->contactpersonen()->count(), 'contactpersonen gaan mee');
        $this->assertNotNull(Relatie::find($met->id));
        $this->assertStringContainsString("Relatie {$zonder->klantnummer} ({$zonder->naam}) verwijderd.", Logregel::first()->omschrijving);

        // Klantnummer komt niet terug: hoogste app-relatie verwijderen, volgende krijgt toch een nieuw nummer.
        $this->als($this->kantoor)->post(route('relaties.store'), ['soort' => 'bedrijf', 'naam' => 'Laatste', 'land' => 'NL', 'factuur_via' => 'email']);
        $laatste = Relatie::firstWhere('naam', 'Laatste');
        $this->als($this->kantoor)->delete(route('relaties.destroy', $laatste));
        $this->als($this->kantoor)->post(route('relaties.store'), ['soort' => 'bedrijf', 'naam' => 'Daarna', 'land' => 'NL', 'factuur_via' => 'email']);
        $this->assertSame($laatste->klantnummer + 1, Relatie::firstWhere('naam', 'Daarna')->klantnummer);
    }

    public function test_contactpersoon_alleen_als_hij_op_geen_offerte_staat(): void
    {
        $relatie = $this->relatie();
        $opOfferte = $relatie->contactpersonen()->create(['voornaam' => 'Op', 'achternaam' => 'Offerte']);
        $tikfout = $relatie->contactpersonen()->create(['voornaam' => 'Tik', 'achternaam' => 'Fout']);
        $this->offerte(20000, OfferteStatus::Concept, $relatie, contact: $opOfferte->id);

        $this->als($this->kantoor)->get(route('relaties.contact.edit', [$relatie, $opOfferte]))->assertSee('Staat op 1 offerte');
        $this->als($this->kantoor)->from(route('relaties.show', $relatie))->delete(route('relaties.contact.destroy', [$relatie, $opOfferte]))
            ->assertSessionHasErrors('verwijderen');
        $this->als($this->kantoor)->delete(route('relaties.contact.destroy', [$relatie, $tikfout]))->assertRedirect(route('relaties.show', $relatie));

        $this->assertSame(['Op Offerte'], $relatie->contactpersonen()->get()->map->volledigeNaam()->all());
    }

    public function test_logboek_houdt_60_dagen_bij(): void
    {
        $this->travelTo('2026-10-01 10:00');
        $this->actingAs($this->kantoor);
        Logregel::schrijf('offerte verwijderd', 'Oude regel');
        $this->travelTo('2026-11-15 10:00');
        Logregel::schrijf('offerte verwijderd', 'Middel regel');

        // 61 dagen na de eerste: die is weg zodra er een nieuwe regel komt; de rest blijft.
        $this->travelTo('2026-12-01 10:00');
        $this->assertSame(['Middel regel'], Logregel::recent()->pluck('omschrijving')->all(), 'scherm toont alleen 60 dagen');
        Logregel::schrijf('relatie verwijderd', 'Nieuwe regel');
        $this->assertSame(['Middel regel', 'Nieuwe regel'], Logregel::orderBy('id')->pluck('omschrijving')->all());
    }
}
