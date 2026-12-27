<?php

namespace Tests\Feature;

use App\Models\Klokcorrectie;
use App\Models\Klokregel;
use App\Models\Opdracht;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Stap 5b: Iwan of Stefan corrigeert uren; de oude waarde blijft bewaard (spec 05). */
class UrenCorrigerenTest extends TestCase
{
    use RefreshDatabase;

    private User $iwan;

    private User $piet;

    private Opdracht $walsen;

    private Opdracht $trolley;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-12 07:45');
        $this->iwan = User::factory()->werkplaats()->create(['name' => 'Iwan Test']);
        $this->piet = User::factory()->medewerker()->create(['name' => 'Piet Test']);
        $this->walsen = Opdracht::create(['nummer' => 20000, 'onderwerp' => 'Walsen koker', 'datum' => '2027-01-06']);
        $this->trolley = Opdracht::create(['nummer' => 20001, 'onderwerp' => 'Trolley', 'datum' => '2027-01-06']);
    }

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    /** Spec 05, test 1: vergeten stop verschijnt als signaal; Iwan vult de stop in. */
    public function test_vergeten_stop_corrigeren(): void
    {
        $klok = Klokregel::create(['user_id' => $this->piet->id, 'opdracht_id' => $this->walsen->id, 'start' => '2027-01-11 07:30']);
        $this->als($this->iwan)->get(route('uren.index'))->assertSee('Klok niet gestopt')->assertSee('Stop invullen');
        $this->als($this->iwan)->get(route('uren.regel', $klok))->assertOk()->assertSee('klok loopt nog');

        $this->als($this->iwan)->put(route('uren.bijwerken', $klok), ['start' => '07:30', 'stop' => '16:00', 'opdracht_id' => $this->walsen->id, 'reden' => 'vergeten te stoppen'])
            ->assertRedirect(route('uren.index', ['dag' => '2027-01-11']))->assertSessionHas('melding');

        $klok->refresh();
        $this->assertSame('16:00', $klok->stop->format('H:i'));
        $c = Klokcorrectie::sole();
        $this->assertSame([$this->iwan->id, 'gewijzigd', null], [$c->user_id, $c->soort, $c->oud_stop]);
        $this->als($this->iwan)->get(route('uren.index'))->assertDontSee('Klok niet gestopt')
            ->assertSee('Aangepast 12-01 07:45 door Iwan Test: was 07:30–loopt · vergeten te stoppen');
    }

    public function test_andere_opdracht_en_overlap(): void
    {
        $a = Klokregel::create(['user_id' => $this->piet->id, 'opdracht_id' => $this->walsen->id, 'start' => '2027-01-11 07:30', 'stop' => '2027-01-11 12:00']);
        Klokregel::create(['user_id' => $this->piet->id, 'opdracht_id' => $this->walsen->id, 'start' => '2027-01-11 12:00', 'stop' => '2027-01-11 16:00']);

        $this->als($this->iwan)->put(route('uren.bijwerken', $a), ['start' => '07:30', 'stop' => '13:00', 'opdracht_id' => $this->walsen->id])->assertSessionHasErrors('start');
        $this->als($this->iwan)->put(route('uren.bijwerken', $a), ['start' => '07:30', 'stop' => '12:00', 'opdracht_id' => $this->trolley->id])->assertSessionHasNoErrors();

        $this->assertSame($this->trolley->id, $a->fresh()->opdracht_id);
        $this->als($this->iwan)->get(route('opdrachten.show', 20001))->assertSee('was 07:30–12:00 op 20000');
        $this->assertSame(240 - 30, $this->walsen->fresh()->geklokteMinuten());
    }

    public function test_weghalen_en_toevoegen(): void
    {
        $per = Klokregel::create(['user_id' => $this->piet->id, 'opdracht_id' => $this->walsen->id, 'start' => '2027-01-11 07:30', 'stop' => '2027-01-11 07:31']);
        $this->als($this->iwan)->delete(route('uren.weghalen', $per), ['reden_weg' => 'per ongeluk'])->assertRedirect(route('uren.index', ['dag' => '2027-01-11']));
        $this->assertSoftDeleted($per);
        $this->assertSame(0, $this->walsen->fresh()->klokregels()->count());
        $this->assertSame('verwijderd', Klokcorrectie::sole()->soort);

        $this->als($this->iwan)->get(route('uren.nieuw', ['medewerker' => $this->piet->id, 'dag' => '2027-01-11']))->assertOk()->assertSee('Regel toevoegen')->assertSee('Piet Test');
        $this->als($this->iwan)->post(route('uren.toevoegen'), ['medewerker' => $this->piet->id, 'dag' => '2027-01-11', 'start' => '07:30', 'stop' => '16:00', 'opdracht_id' => $this->trolley->id, 'reden' => 'vergeten te klokken'])
            ->assertRedirect(route('uren.index', ['dag' => '2027-01-11']));
        $nieuw = Klokregel::where('opdracht_id', $this->trolley->id)->sole();
        $this->assertSame(460, $nieuw->minuten());
        $this->als($this->iwan)->get(route('uren.index'))->assertSee('Toegevoegd 12-01 07:45 door Iwan Test · vergeten te klokken')->assertDontSee('Minder dan de werkdag');

        // Niet in de toekomst, en geen overlap met de toegevoegde regel.
        $this->als($this->iwan)->post(route('uren.toevoegen'), ['medewerker' => $this->piet->id, 'dag' => '2027-01-12', 'start' => '07:30', 'stop' => '16:00', 'opdracht_id' => $this->trolley->id])->assertSessionHasErrors('stop');
        $this->als($this->iwan)->post(route('uren.toevoegen'), ['medewerker' => $this->piet->id, 'dag' => '2027-01-11', 'start' => '09:00', 'stop' => '10:00', 'opdracht_id' => $this->trolley->id])->assertSessionHasErrors('start');
    }

    /** Alleen uren invullen: de app zet ze achter de laatste regel, met de pauzes erbij. */
    public function test_alleen_uren_toevoegen(): void
    {
        $toevoegen = fn (array $g) => $this->als($this->iwan)->post(route('uren.toevoegen'), $g + ['medewerker' => $this->piet->id, 'dag' => '2027-01-11', 'invoer' => 'uren', 'opdracht_id' => $this->trolley->id]);

        $toevoegen(['uren' => '2,5'])->assertSessionHasNoErrors();
        $eerste = Klokregel::sole();
        $this->assertSame(['07:30', '10:00', 150], [$eerste->start->format('H:i'), $eerste->stop->format('H:i'), $eerste->minuten()]);

        $toevoegen(['uren' => '3'])->assertSessionHasNoErrors();
        $tweede = Klokregel::latest('id')->first();
        $this->assertSame(['10:00', '13:50', 180], [$tweede->start->format('H:i'), $tweede->stop->format('H:i'), $tweede->minuten()]);

        $toevoegen(['uren' => '11'])->assertSessionHasErrors('uren');
        $toevoegen(['uren' => ''])->assertSessionHasErrors('uren');
        $this->assertSame(2, Klokregel::count());
    }

    public function test_rechten(): void
    {
        $klok = Klokregel::create(['user_id' => $this->piet->id, 'opdracht_id' => $this->walsen->id, 'start' => '2027-01-11 07:30', 'stop' => '2027-01-11 12:00']);
        $this->als(User::factory()->kantoor()->create())->get(route('uren.regel', $klok))->assertOk();
        $this->als($this->piet)->get(route('uren.regel', $klok))->assertForbidden();
        $this->als($this->piet)->delete(route('uren.weghalen', $klok))->assertForbidden();
        $this->als($this->piet)->post(route('uren.toevoegen'), [])->assertForbidden();
    }
}
