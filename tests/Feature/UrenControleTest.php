<?php

namespace Tests\Feature;

use App\Models\Klokregel;
use App\Models\Opdracht;
use App\Models\User;
use App\Uren\Dagcontrole;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Stap 5a: uren controleren, overzicht per medewerker per dag met signalen (spec 05). */
class UrenControleTest extends TestCase
{
    use RefreshDatabase;

    private User $iwan;

    private Opdracht $walsen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-12 07:45'); // dinsdag; vorige werkdag = maandag 11-1
        $this->iwan = User::factory()->werkplaats()->create(['name' => 'Iwan Test']);
        $this->walsen = Opdracht::create(['nummer' => 20000, 'relatie_naam' => 'Voorbeeld Klant B.V.', 'onderwerp' => 'Walsen koker', 'datum' => '2027-01-06']);
    }

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    private function klok(User $user, string $start, ?string $stop): Klokregel
    {
        return Klokregel::create(['user_id' => $user->id, 'opdracht_id' => $this->walsen->id, 'start' => $start, 'stop' => $stop]);
    }

    public function test_vorige_werkdag(): void
    {
        $this->assertSame('2027-01-11', Dagcontrole::vorigeWerkdag()->toDateString());
        $this->assertSame('2027-01-08', Dagcontrole::vorigeWerkdag(CarbonImmutable::parse('2027-01-11'))->toDateString(), 'maandag → vrijdag');
        $this->assertSame(462, Dagcontrole::werkdagMinuten(CarbonImmutable::parse('2027-01-11')));
        $this->assertSame(342, Dagcontrole::werkdagMinuten(CarbonImmutable::parse('2027-01-15')));
    }

    /** Spec 05, test 1: een vergeten stop verschijnt de volgende ochtend bij Iwan als signaal. */
    public function test_signalen_bij_iwan(): void
    {
        $goed = User::factory()->medewerker()->create(['name' => 'Anna Test']);
        $vergeten = User::factory()->medewerker()->create(['name' => 'Bram Test']);
        $weinig = User::factory()->medewerker()->create(['name' => 'Cor Test']);
        User::factory()->medewerker()->create(['name' => 'Dirk Test']); // niet geklokt
        $this->klok($goed, '2027-01-11 07:30', '2027-01-11 16:00');      // 8,5 u − 50 min pauze = 7,67 u
        $this->klok($vergeten, '2027-01-11 07:30', null);                // loopt nog
        $this->klok($weinig, '2027-01-11 07:30', '2027-01-11 11:00');    // 3,17 u

        $pagina = $this->als($this->iwan)->get(route('uren.index'))->assertOk()
            ->assertSee('Maandag 11 januari 2027')->assertSee('werkdag 7,7 uur')
            ->assertSee('Klok niet gestopt')->assertSee('Minder dan de werkdag')->assertSee('Niet geklokt')
            ->assertSee('3 medewerkers met een signaal')->assertDontSee('€');

        $rijen = Dagcontrole::voor(CarbonImmutable::parse('2027-01-11'));
        $signalen = $rijen->mapWithKeys(fn ($r) => [$r['user']->name => $r['signalen']]);
        $this->assertSame([], $signalen['Anna Test']);
        $this->assertSame(['Klok niet gestopt'], $signalen['Bram Test']);
        $this->assertSame(['Minder dan de werkdag'], $signalen['Cor Test']);
        $this->assertSame(['Niet geklokt'], $signalen['Dirk Test']);
        $this->assertSame(460, $rijen->firstWhere('user.name', 'Anna Test')['minuten']);
    }

    public function test_te_veel_en_doorgelopen_klok(): void
    {
        $eef = User::factory()->medewerker()->create(['name' => 'Eef Test']);
        $this->klok($eef, '2027-01-11 07:00', '2027-01-11 18:00');
        $fien = User::factory()->medewerker()->create(['name' => 'Fien Test']);
        $this->klok($fien, '2027-01-11 07:30', '2027-01-12 07:30');

        $signalen = Dagcontrole::voor(CarbonImmutable::parse('2027-01-11'))->mapWithKeys(fn ($r) => [$r['user']->name => $r['signalen']]);
        $this->assertSame(['Meer dan de werkdag'], $signalen['Eef Test']);
        $this->assertContains('Klok liep door tot di 12-1 7:30', $signalen['Fien Test']);
    }

    public function test_dag_kiezen_en_rechten(): void
    {
        $this->als($this->iwan)->get(route('uren.index', ['dag' => '2027-01-08']))->assertOk()->assertSee('Vrijdag 8 januari 2027')->assertSee('werkdag 5,7 uur');
        // Vrijdag bekijken op zondag: › gaat naar vandaag (maandag ligt nog in de toekomst).
        $this->travelTo('2027-01-10 09:00');
        $this->als($this->iwan)->get(route('uren.index', ['dag' => '2027-01-08']))->assertSee(route('uren.index', ['dag' => '2027-01-10']), false);
        $this->als($this->iwan)->get(route('uren.index', ['dag' => '2027-01-10']))->assertSee('aria-disabled="true"', false);
        $this->travelTo('2027-01-12 07:45');
        $this->als($this->iwan)->get(route('uren.index', ['dag' => '2030-01-01']))->assertOk()->assertSee('Dinsdag 12 januari 2027');
        $this->als(User::factory()->kantoor()->create())->get(route('uren.index'))->assertOk();
        $this->als(User::factory()->medewerker()->create())->get(route('uren.index'))->assertForbidden();
        $this->als($this->iwan)->get(route('werkplaats.start'))->assertSee(route('uren.index'));
    }
}
