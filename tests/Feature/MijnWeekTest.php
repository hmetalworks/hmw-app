<?php

namespace Tests\Feature;

use App\Models\CapaciteitDag;
use App\Models\CapaciteitMens;
use App\Models\GeslotenDag;
use App\Models\Opdracht;
use App\Models\User;
use App\Planning\Verdeler;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Stap 6d: Mijn week (spec 01 §5). */
class MijnWeekTest extends TestCase
{
    use RefreshDatabase;

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    public function test_medewerker_ziet_eigen_klussen_per_dag_met_vrij_en_dicht(): void
    {
        $this->travelTo('2027-01-12 09:00');
        $piet = User::factory()->medewerker()->create(['name' => 'Piet Test']);
        $mens = CapaciteitMens::create(['naam' => 'Piet Test', 'user_id' => $piet->id]);
        $ander = CapaciteitMens::create(['naam' => 'Jan Test']);
        $hek = Opdracht::create(['nummer' => 20001, 'relatie_naam' => 'Voorbeeld Klant B.V.', 'onderwerp' => 'Hekwerk', 'datum' => '2027-01-04',
            'leverdatum' => '2027-01-22', 'montage_datum' => '2027-01-13', 'montage_tijd' => '08:00']);
        $trap = Opdracht::create(['nummer' => 20002, 'relatie_naam' => 'Test B.V.', 'onderwerp' => 'Trap', 'datum' => '2027-01-04']);
        $maandag = CarbonImmutable::parse('2027-01-11');
        Verdeler::zet($hek->id, $mens->id, '2027-01-13', 6);
        Verdeler::zet($trap->id, $mens->id, '2027-01-11', 7.7);
        Verdeler::zet($trap->id, $ander->id, '2027-01-12', 5);
        CapaciteitDag::create(['capaciteit_mens_id' => $mens->id, 'datum' => '2027-01-14', 'uren' => 0]);
        GeslotenDag::create(['datum' => '2027-01-15', 'omschrijving' => 'Studiedag']);

        $this->als($piet)->get(route('start'))->assertRedirect(route('medewerker.start'));
        $this->als($piet)->get(route('medewerker.start'))->assertSee('Mijn week');
        $this->als($piet)->get(route('mijnweek.index'))->assertOk()
            ->assertSee('Mijn week 2')->assertSee('Hekwerk')->assertSee('🔧 Montage 08:00', false)->assertSee('Trap')->assertSee('7,7 u')
            ->assertSee('Vrij')->assertSee('Dicht · Studiedag')->assertSee('vandaag')->assertDontSee('5 u')
            ->assertSee(route('klokken.opdracht', 20001))->assertDontSee('€');

        $this->als($piet)->get(route('mijnweek.index', ['week' => '2027-03']))->assertOk()->assertSee('Mijn week 3')->assertDontSee('Hekwerk');
    }

    public function test_zonder_koppeling_een_uitleg_en_koppelen_in_capaciteit(): void
    {
        $klaas = User::factory()->medewerker()->create();
        $this->als($klaas)->get(route('mijnweek.index'))->assertOk()->assertSee('Je staat nog niet in de planning');

        $kantoor = User::factory()->kantoor()->create();
        $mens = CapaciteitMens::create(['naam' => 'Klaas Test']);
        $velden = ['naam' => 'Klaas Test', 'soort' => 'vast', 'standaard_1' => '7,7', 'standaard_2' => '7,7', 'standaard_3' => '7,7', 'standaard_4' => '7,7', 'standaard_5' => '5,7'];
        $this->als($kantoor)->put(route('capaciteit.update', $mens), $velden + ['user_id' => $klaas->id])->assertRedirect();
        $this->assertSame($klaas->id, $mens->fresh()->user_id);

        $tweede = CapaciteitMens::create(['naam' => 'Nog Iemand']);
        $this->als($kantoor)->put(route('capaciteit.update', $tweede), ['naam' => 'Nog Iemand'] + $velden + ['user_id' => $klaas->id])
            ->assertSessionHasErrors('user_id');

        $this->als($kantoor)->put(route('capaciteit.update', $mens), $velden + ['user_id' => ''])->assertRedirect();
        $this->assertNull($mens->fresh()->user_id);
    }
}
