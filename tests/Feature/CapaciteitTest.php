<?php

namespace Tests\Feature;

use App\Models\CapaciteitDag;
use App\Models\CapaciteitMens;
use App\Models\GeslotenDag;
use App\Models\User;
use App\Planning\Capaciteit;
use App\Planning\Weekplanning;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Stap 6b: capaciteit per medewerker per dag (spec 01 §3), los van de inlog. */
class CapaciteitTest extends TestCase
{
    use RefreshDatabase;

    private User $iwan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-12 09:00'); // dinsdag week 2
        $this->iwan = User::factory()->werkplaats()->create();
    }

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    public function test_medewerker_toevoegen_zonder_inlog_wijzigen_en_weghalen(): void
    {
        $this->als($this->iwan)->post(route('capaciteit.store'), ['naam' => 'Klaas Test', 'soort' => 'zzp', 'notitie' => 'montage',
            'standaard_1' => '7,7', 'standaard_2' => '7,7', 'standaard_3' => '7,7', 'standaard_4' => '7,7', 'standaard_5' => '0'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $klaas = CapaciteitMens::firstWhere('naam', 'Klaas Test');
        $this->assertSame('zzp', $klaas->soort);
        $this->assertSame(0.0, $klaas->standaard(5));
        $this->assertSame(1, User::count(), 'geen inlog aangemaakt');

        $this->als($this->iwan)->put(route('capaciteit.update', $klaas), ['naam' => 'Klaas Test', 'soort' => 'zzp',
            'standaard_1' => '4', 'standaard_2' => '4', 'standaard_3' => '4', 'standaard_4' => '4', 'standaard_5' => '3'])->assertRedirect();
        $this->assertSame(4.0, $klaas->fresh()->standaard(1));

        $this->als($this->iwan)->post(route('capaciteit.store'), ['naam' => '', 'soort' => 'vast',
            'standaard_1' => 'x', 'standaard_2' => 1, 'standaard_3' => 1, 'standaard_4' => 1, 'standaard_5' => 1])->assertSessionHasErrors(['naam', 'standaard_1']);

        $this->als($this->iwan)->delete(route('capaciteit.destroy', $klaas))->assertRedirect();
        $this->assertFalse($klaas->fresh()->actief);
        $this->assertCount(0, Capaciteit::mensen());
    }

    public function test_dag_overtypen_geel_en_terug_naar_standaard(): void
    {
        $piet = CapaciteitMens::create(['naam' => 'Piet Test']);
        $this->als($this->iwan)->postJson(route('capaciteit.dag'), ['mens' => $piet->id, 'datum' => '2027-01-12', 'uren' => '4,5'])
            ->assertOk()->assertJson(['uren' => 4.5, 'afwijkend' => true]);
        $this->assertSame(1, CapaciteitDag::count());

        $r = Capaciteit::rooster([CarbonImmutable::parse('2027-01-11')]);
        $this->assertSame(['uren' => 4.5, 'afwijkend' => true], $r['uren'][$piet->id]['2027-01-12']);
        $this->assertSame(33.3, $r['week']['2027-02'], '36,5 − 3,2');

        // Leeg of gelijk aan de standaard: afwijking weg.
        $this->als($this->iwan)->postJson(route('capaciteit.dag'), ['mens' => $piet->id, 'datum' => '2027-01-12', 'uren' => '7,7'])
            ->assertJson(['uren' => 7.7, 'afwijkend' => false]);
        $this->assertSame(0, CapaciteitDag::count());
        $this->als($this->iwan)->postJson(route('capaciteit.dag'), ['mens' => $piet->id, 'datum' => '2027-01-12', 'uren' => '30'])->assertStatus(422);
    }

    public function test_dag_dicht_is_nul_voor_iedereen_en_hele_week_dicht_is_grijs(): void
    {
        CapaciteitMens::create(['naam' => 'Piet Test']);
        CapaciteitMens::create(['naam' => 'Jan Test']);
        $this->als($this->iwan)->postJson(route('capaciteit.dicht'), ['datum' => '2027-01-15', 'dicht' => true, 'omschrijving' => 'Vrije dag'])->assertOk();
        $weken = [CarbonImmutable::parse('2027-01-11'), CarbonImmutable::parse('2027-01-18')];
        $this->assertSame(['2027-02' => 61.6, '2027-03' => 73.0], Capaciteit::rooster($weken)['week'], 'vrijdag 2 × 5,7 eraf');

        foreach (range(18, 22) as $d) {
            GeslotenDag::create(['datum' => "2027-01-{$d}", 'omschrijving' => 'Vakantie']);
        }
        $this->assertSame(0.0, Weekplanning::beschikbaar($weken)['2027-03']);
        $this->assertSame('Dicht', Weekplanning::bezetting(0, 0)['label']);

        $this->als($this->iwan)->get(route('planning.index'))->assertOk()->assertSee('Vrije dag')->assertSee('Piet Test')->assertDontSee('€');

        $this->als($this->iwan)->postJson(route('capaciteit.dicht'), ['datum' => '2027-01-15', 'dicht' => false])->assertOk();
        $this->assertSame(73.0, Capaciteit::rooster($weken)['week']['2027-02']);
    }

    public function test_zonder_mensen_uitleg_en_medewerker_heeft_geen_toegang(): void
    {
        $this->als($this->iwan)->get(route('planning.index'))->assertSee('Nog niemand in de capaciteit');
        $piet = User::factory()->medewerker()->create();
        $this->als($piet)->postJson(route('capaciteit.dicht'), ['datum' => '2027-01-15', 'dicht' => true])->assertForbidden();
    }
}
