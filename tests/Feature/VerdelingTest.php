<?php

namespace Tests\Feature;

use App\Models\CapaciteitMens;
use App\Models\GeslotenDag;
use App\Models\Opdracht;
use App\Models\Planning;
use App\Models\User;
use App\Models\Verdeling;
use App\Planning\Verdeler;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Stap 6c: verdeling per medewerker (spec 01 §4). */
class VerdelingTest extends TestCase
{
    use RefreshDatabase;

    private User $iwan;

    private CapaciteitMens $piet;

    private CapaciteitMens $jan;

    private Opdracht $hek;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-12 09:00'); // week 2
        $this->iwan = User::factory()->werkplaats()->create();
        $this->piet = CapaciteitMens::create(['naam' => 'Piet Test']);
        $this->jan = CapaciteitMens::create(['naam' => 'Jan Test', 'standaard_1' => 4, 'standaard_2' => 4, 'standaard_3' => 4, 'standaard_4' => 4, 'standaard_5' => 3]);
        $this->hek = Opdracht::create(['nummer' => 20001, 'relatie_naam' => 'Voorbeeld Klant B.V.', 'onderwerp' => 'Hekwerk', 'datum' => '2027-01-04', 'leverdatum' => '2027-01-22']);
        Planning::create(['opdracht_id' => $this->hek->id, 'jaar' => 2027, 'week' => 2, 'uren' => 20]);
    }

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    private function dagen(CapaciteitMens $mens): array
    {
        return Verdeling::where('capaciteit_mens_id', $mens->id)->orderBy('datum')->get()
            ->mapWithKeys(fn ($v) => [$v->datum->format('D') => $v->uren])->all();
    }

    public function test_toewijzen_vult_de_dagen_met_ruimte_en_rest_blijft_te_verdelen(): void
    {
        $this->als($this->iwan)->get(route('verdeling.index'))->assertOk()
            ->assertSee('Verdeling week 2')->assertSee('Nog te verdelen')->assertSee('20 u')->assertSee('Piet Test')->assertDontSee('€');

        $this->als($this->iwan)->post(route('verdeling.toewijzen'), ['opdracht' => $this->hek->id, 'mens' => $this->piet->id, 'week' => '2027-02', 'uren' => '12'])
            ->assertRedirect(route('verdeling.index', ['week' => '2027-02']));
        $this->assertSame(['Mon' => 7.7, 'Tue' => 4.3], $this->dagen($this->piet));

        $week = Verdeler::week(CarbonImmutable::parse('2027-01-11'));
        $this->assertSame(8.0, $week['teVerdelen']->first()['uren']);
        $this->assertSame(12.0, $week['kolommen']->firstWhere('mens.id', $this->piet->id)['ingepland']);

        // Tweede klus bij Piet: begint waar nog ruimte is (dinsdag 3,4 over).
        $b = Opdracht::create(['nummer' => 20002, 'relatie_naam' => 'Test B.V.', 'onderwerp' => 'Trap', 'datum' => '2027-01-04']);
        Verdeler::toewijzen($b, $this->piet, CarbonImmutable::parse('2027-01-11'), 5);
        $this->assertSame([3.4, 1.6], Verdeling::where('opdracht_id', $b->id)->orderBy('datum')->pluck('uren')->all());
    }

    public function test_montagedag_eerst_dichte_dag_overslaan_en_te_veel(): void
    {
        $this->hek->update(['montage_datum' => '2027-01-13']);
        Verdeler::toewijzen($this->hek, $this->jan, CarbonImmutable::parse('2027-01-11'), 6);
        $this->assertSame(['Wed' => 6.0], $this->dagen($this->jan), 'alles op de montagedag');

        $this->hek->update(['montage_datum' => null]);
        GeslotenDag::create(['datum' => '2027-01-11', 'omschrijving' => 'Dicht']);
        $c = Opdracht::create(['nummer' => 20003, 'relatie_naam' => 'Test B.V.', 'onderwerp' => 'Poort', 'datum' => '2027-01-04']);
        Verdeler::toewijzen($c, $this->jan, CarbonImmutable::parse('2027-01-11'), 20);
        $uren = Verdeling::where('opdracht_id', $c->id)->orderBy('datum')->get()->mapWithKeys(fn ($v) => [$v->datum->format('D') => $v->uren])->all();
        $this->assertSame(['Tue' => 4.0, 'Thu' => 4.0, 'Fri' => 12.0], $uren, 'ma dicht, wo vol, rest op vrijdag');

        $kolom = Verdeler::week(CarbonImmutable::parse('2027-01-11'))['kolommen']->firstWhere('mens.id', $this->jan->id);
        $this->assertSame(26.0, $kolom['ingepland']);
        $this->assertSame(15.0, $kolom['beschikbaar']);
        $this->als($this->iwan)->get(route('verdeling.index'))->assertSee('11 u te veel ingepland');
    }

    public function test_dag_aanpassen_en_weghalen(): void
    {
        Verdeler::toewijzen($this->hek, $this->piet, CarbonImmutable::parse('2027-01-11'), 10);
        $this->als($this->iwan)->postJson(route('verdeling.dag'), ['opdracht' => $this->hek->id, 'mens' => $this->piet->id, 'datum' => '2027-01-14', 'uren' => '2,5'])
            ->assertOk()->assertJson(['uren' => 2.5]);
        $this->als($this->iwan)->postJson(route('verdeling.dag'), ['opdracht' => $this->hek->id, 'mens' => $this->piet->id, 'datum' => '2027-01-11', 'uren' => ''])->assertOk();
        $this->assertSame(['Tue' => 2.3, 'Thu' => 2.5], $this->dagen($this->piet));

        $this->als($this->iwan)->delete(route('verdeling.weghalen'), ['opdracht' => $this->hek->id, 'mens' => $this->piet->id, 'week' => '2027-02'])->assertRedirect();
        $this->assertSame(0, Verdeling::count());
    }

    public function test_verdeeld_blijft_staan_en_extra_uren_veranderen_de_weekplanning_niet(): void
    {
        $maandag = CarbonImmutable::parse('2027-01-11');
        Verdeler::toewijzen($this->hek, $this->piet, $maandag, 20);
        $week = Verdeler::week($maandag);
        $this->assertCount(0, $week['teVerdelen']);
        $this->assertSame(20.0, $week['verdeeld']->first()['verdeeld']);
        $this->als($this->iwan)->get(route('verdeling.index'))->assertSee('Verdeeld (1)')->assertSee('20 / 20 u verdeeld');

        $this->als($this->iwan)->post(route('verdeling.toewijzen'), ['opdracht' => $this->hek->id, 'mens' => $this->jan->id, 'week' => '2027-02', 'uren' => '4'])
            ->assertRedirect();
        $this->als($this->iwan)->get(route('verdeling.index'))->assertSee('24 / 20 u verdeeld')->assertSee('meer dan gepland');
        $this->assertSame(20.0, (float) Planning::where('opdracht_id', $this->hek->id)->value('uren'));
    }

    public function test_afgeronde_opdracht_en_medewerker_zonder_toegang(): void
    {
        $this->hek->forceFill(['gereed_op' => now()])->save();
        $this->assertCount(0, Verdeler::week(CarbonImmutable::parse('2027-01-11'))['teVerdelen']);
        $this->als($this->iwan)->post(route('verdeling.toewijzen'), ['opdracht' => $this->hek->id, 'mens' => $this->piet->id, 'week' => '2027-02', 'uren' => 2])->assertStatus(422);
        $this->als(User::factory()->medewerker()->create())->get(route('verdeling.index'))->assertForbidden();
    }
}
