<?php

namespace Tests\Feature;

use App\Models\Opdracht;
use App\Models\Planning;
use App\Models\User;
use App\Planning\Weekplanning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Stap 6a: planning per werkweek (spec 01 §3). */
class PlanningTest extends TestCase
{
    use RefreshDatabase;

    private User $iwan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-12 09:00'); // dinsdag week 2
        $this->iwan = User::factory()->werkplaats()->create(['name' => 'Iwan Test']);
        User::factory()->medewerker()->count(2)->create();
    }

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    private function opdracht(int $nummer, ?string $lever, string $onderwerp = 'Klus'): Opdracht
    {
        return Opdracht::create(['nummer' => $nummer, 'relatie_naam' => 'Voorbeeld Klant B.V.', 'onderwerp' => $onderwerp,
            'datum' => '2027-01-04', 'leverdatum' => $lever]);
    }

    public function test_volgorde_te_laat_bovenaan_zonder_leverdatum_onderaan_en_afgerond_niet(): void
    {
        $this->opdracht(20003, null, 'Zonder datum');
        $this->opdracht(20002, '2027-01-20', 'Later');
        $this->opdracht(20001, '2027-01-08', 'Te laat');
        $this->opdracht(20004, '2027-01-14', 'Eerst');
        $this->opdracht(20005, '2027-01-13')->forceFill(['gereed_op' => now()])->save();
        $this->opdracht(20006, '2027-01-13')->update(['gearchiveerd_op' => now()]);

        $this->assertSame([20001, 20004, 20002, 20003], Weekplanning::klussen()->map(fn ($k) => $k['opdracht']->nummer)->all());
        $this->assertTrue(Weekplanning::klussen()->first()['te_laat']);

        $this->als($this->iwan)->get(route('planning.index'))->assertOk()
            ->assertSeeInOrder(['Te laat', 'te laat', 'Eerst', 'Later', 'Zonder datum'])
            ->assertSee('Wk 2')->assertSee('title="Leverweek">▲', false)
            ->assertDontSee('€');
    }

    public function test_uren_in_een_week_opslaan_wijzigen_en_weghalen(): void
    {
        $o = $this->opdracht(20001, '2027-01-22');

        $this->als($this->iwan)->postJson(route('planning.cel'), ['opdracht' => $o->id, 'week' => '2027-02', 'uren' => '7,5'])
            ->assertOk()->assertJson(['uren' => 7.5, 'gepland' => 7.5]);
        $this->als($this->iwan)->postJson(route('planning.cel'), ['opdracht' => $o->id, 'week' => '2027-03', 'uren' => '4'])
            ->assertJson(['gepland' => 11.5]);
        $this->als($this->iwan)->postJson(route('planning.cel'), ['opdracht' => $o->id, 'week' => '2027-02', 'uren' => '6'])
            ->assertJson(['gepland' => 10]);
        $this->assertSame(2, Planning::count());

        $this->als($this->iwan)->postJson(route('planning.cel'), ['opdracht' => $o->id, 'week' => '2027-02', 'uren' => ''])
            ->assertJson(['uren' => 0, 'gepland' => 4]);
        $this->assertSame(1, Planning::count());

        $this->als($this->iwan)->postJson(route('planning.cel'), ['opdracht' => $o->id, 'week' => '2027-03', 'uren' => 'veel'])
            ->assertStatus(422);
    }

    public function test_benodigd_beschikbaar_en_bezetting(): void
    {
        $a = $this->opdracht(20001, '2027-01-22');
        $b = $this->opdracht(20002, '2027-01-22');
        Planning::create(['opdracht_id' => $a->id, 'jaar' => 2027, 'week' => 2, 'uren' => 40]);
        Planning::create(['opdracht_id' => $b->id, 'jaar' => 2027, 'week' => 2, 'uren' => 20]);
        $b->forceFill(['gereed_op' => now()])->save(); // telt niet meer mee

        $weken = Weekplanning::weken(now()->toImmutable());
        $this->assertSame('2027-01-11', $weken[0]->toDateString());
        $this->assertSame(40.0, Weekplanning::benodigd($weken)['2027-02']);
        // Capaciteit (6b): 2 mensen × standaard (4 × 7,7 + 5,7) = 73 u.
        \App\Models\CapaciteitMens::create(['naam' => 'Piet']);
        \App\Models\CapaciteitMens::create(['naam' => 'Klaas', 'soort' => 'zzp']);
        $this->assertSame(73.0, Weekplanning::beschikbaar($weken)['2027-02']);

        $this->assertSame('Rustig', Weekplanning::bezetting(40, 72.8)['label']);
        $this->assertSame('Goed bezet', Weekplanning::bezetting(60, 72.8)['label']);
        $this->assertSame('Vol', Weekplanning::bezetting(70, 72.8)['label']);
        $this->assertSame('Dicht', Weekplanning::bezetting(5, 0)['label']);
    }

    public function test_inzoomen_en_blokken_zodat_een_late_leverdatum_niet_wegzakt(): void
    {
        $nu = $this->opdracht(20001, '2027-02-26', 'Hek eind februari'); // calc 0, maar deze week gepland
        $inplannen = $this->opdracht(20002, '2027-01-15', 'Nog niet gepland');
        $later = $this->opdracht(20003, '2027-01-20', 'Volgende maand');
        Planning::create(['opdracht_id' => $nu->id, 'jaar' => 2027, 'week' => 2, 'uren' => 8]);
        Planning::create(['opdracht_id' => $later->id, 'jaar' => 2027, 'week' => 6, 'uren' => 3]);

        $blokken = Weekplanning::blokken(Weekplanning::klussen(), array_slice(Weekplanning::weken(now()->toImmutable()), 0, 2));
        $nummers = fn ($b) => $blokken[$b]->map(fn ($k) => $k['opdracht']->nummer)->all();
        $this->assertSame([20001], $nummers('nu'));
        $this->assertSame([20002], $nummers('inplannen'));
        $this->assertSame([20003], $nummers('anders'));

        $this->als($this->iwan)->get(route('planning.index'))->assertOk()
            ->assertSeeInOrder(['Gepland in deze 2 weken', 'Hek eind februari', 'Nog in te plannen', 'Nog niet gepland', 'Gepland in andere weken', 'Volgende maand'])
            ->assertSee('Wk 3')->assertDontSee('Wk 4');
        $this->als($this->iwan)->get(route('planning.index', ['zoom' => 1]))->assertSee('Gepland deze week')->assertDontSee('Wk 3');
        $this->als($this->iwan)->get(route('planning.index', ['zoom' => 5]))->assertSee('Wk 6')->assertDontSee('Wk 7');
        // Week 6 ingezoomd: de klus van volgende maand staat dan bij "nu".
        $this->als($this->iwan)->get(route('planning.index', ['vanaf' => '2027-06', 'zoom' => 1]))
            ->assertSeeInOrder(['Gepland deze week', 'Volgende maand', 'Nog in te plannen']);
    }

    public function test_leverdatum_direct_wijzigen_ook_leeg(): void
    {
        $o = $this->opdracht(20001, null);
        $this->als($this->iwan)->postJson(route('planning.leverdatum'), ['opdracht' => $o->id, 'leverdatum' => '2027-01-08'])
            ->assertOk()->assertJson(['leverdatum' => '08-01-2027', 'te_laat' => true]);
        $this->assertTrue($o->fresh()->leverdatum_in_app);
        $this->als($this->iwan)->postJson(route('planning.leverdatum'), ['opdracht' => $o->id, 'leverdatum' => null])
            ->assertJson(['leverdatum' => null, 'te_laat' => false]);
        $this->assertNull($o->fresh()->leverdatum);
        $this->als($this->iwan)->postJson(route('planning.leverdatum'), ['opdracht' => $o->id, 'leverdatum' => 'morgen'])->assertStatus(422);
    }

    public function test_montage_op_een_vaste_dag(): void
    {
        $o = $this->opdracht(20001, '2027-01-22', 'Hek plaatsen');
        $this->als($this->iwan)->postJson(route('opdrachten.montage', 20001), ['montage_datum' => '2027-01-13', 'montage_tijd' => '08:00'])
            ->assertOk()->assertJson(['tekst' => 'wo 13-01-2027 08:00', 'kort' => 'wo 13 08:00', 'week' => '2027-02']);

        $this->als($this->iwan)->get(route('planning.index'))->assertSee('🔧 wo 13 08:00');
        $this->als($this->iwan)->get(route('opdrachten.show', 20001))->assertOk()->assertSee('Montage op')->assertSee('value="08:00"', false);
        $this->assertStringContainsString('Wo 13-01-2027 08:00', view('opdrachten.bon', \App\Opdrachten\OpdrachtbonPdf::gegevens($o->fresh()))->render());

        $this->als($this->iwan)->postJson(route('opdrachten.montage', 20001), ['montage_datum' => null, 'montage_tijd' => '08:00'])
            ->assertJson(['tekst' => null]);
        $this->assertNull($o->fresh()->montage_tijd, 'zonder datum geen tijd');
        $this->als($this->iwan)->postJson(route('opdrachten.montage', 20001), ['montage_datum' => '2027-01-13', 'montage_tijd' => '8 uur'])->assertStatus(422);
    }

    public function test_weeknummer_op_de_bon_is_de_eerste_geplande_week(): void
    {
        $o = $this->opdracht(20001, '2027-01-29'); // leverweek 4
        $this->assertSame(4, $o->weeknummer());
        Planning::create(['opdracht_id' => $o->id, 'jaar' => 2027, 'week' => 3, 'uren' => 5]);
        Planning::create(['opdracht_id' => $o->id, 'jaar' => 2027, 'week' => 2, 'uren' => 5]);
        $this->assertSame(2, $o->weeknummer());
    }

    public function test_afgeronde_opdracht_niet_te_plannen_en_medewerker_mag_niet(): void
    {
        $o = $this->opdracht(20001, '2027-01-22');
        $o->forceFill(['gereed_op' => now()])->save();
        $this->als($this->iwan)->postJson(route('planning.cel'), ['opdracht' => $o->id, 'week' => '2027-02', 'uren' => 3])->assertStatus(422);

        $piet = User::factory()->medewerker()->create();
        $this->als($piet)->get(route('planning.index'))->assertForbidden();
    }
}
