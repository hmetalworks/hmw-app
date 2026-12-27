<?php

namespace Tests\Feature;

use App\Models\Klokcorrectie;
use App\Models\Klokregel;
use App\Models\Opdracht;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Stap 4a: de medewerker wijzigt zijn eigen tijd (laatste 7 dagen); de oude tijd blijft bewaard. */
class MijnUrenTest extends TestCase
{
    use RefreshDatabase;

    private User $piet;

    private Opdracht $walsen;

    private Klokregel $klok;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-12 15:00');
        $this->piet = User::factory()->medewerker()->create(['name' => 'Piet Test']);
        $this->walsen = Opdracht::create(['nummer' => 20000, 'relatie_naam' => 'Voorbeeld Klant B.V.', 'onderwerp' => 'Walsen koker', 'datum' => '2027-01-06']);
        $this->klok = Klokregel::create(['user_id' => $this->piet->id, 'opdracht_id' => $this->walsen->id, 'start' => '2027-01-12 07:30', 'stop' => '2027-01-12 14:30']);
    }

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    public function test_tijd_wijzigen_en_oude_tijd_bewaard(): void
    {
        $this->als($this->piet)->get(route('klokken.mijn'))->assertOk()->assertSee('07:30 – 14:30')->assertSee('20000 · Walsen koker');
        $this->als($this->piet)->get(route('klokken.wijzigen', $this->klok))->assertOk()->assertSee('value="07:30"', false);

        $this->als($this->piet)->put(route('klokken.bijwerken', $this->klok), ['start' => '07:30', 'stop' => '12:00', 'reden' => 'vergeten te stoppen'])
            ->assertRedirect(route('klokken.mijn'));
        $this->assertSame('2027-01-12 12:00:00', $this->klok->fresh()->stop->format('Y-m-d H:i:s'));
        $c = Klokcorrectie::sole();
        $this->assertSame($this->piet->id, $c->user_id);
        $this->assertSame('14:30', $c->oud_stop->format('H:i'));
        $this->assertSame('vergeten te stoppen', $c->reden);

        $this->als($this->piet)->get(route('klokken.mijn'))->assertSee('aangepast')->assertDontSee('Iwan ziet');
        $this->als($this->piet)->get(route('klokken.wijzigen', $this->klok))->assertDontSee('Iwan ziet');
        $iwan = User::factory()->werkplaats()->create();
        $this->als($iwan)->get(route('opdrachten.show', 20000))->assertSee('Aangepast')->assertSee('was 07:30–14:30')->assertSee('vergeten te stoppen');
    }

    public function test_controles(): void
    {
        $wijzig = fn ($start, $stop) => $this->als($this->piet)->from(route('klokken.wijzigen', $this->klok))
            ->put(route('klokken.bijwerken', $this->klok), ['start' => $start, 'stop' => $stop]);

        $wijzig('12:00', '11:00')->assertSessionHasErrors('stop');
        $wijzig('07:30', '16:00')->assertSessionHasErrors('stop'); // toekomst (nu 15:00)
        Klokregel::create(['user_id' => $this->piet->id, 'opdracht_id' => $this->walsen->id, 'start' => '2027-01-12 14:40', 'stop' => '2027-01-12 14:50']);
        $wijzig('07:30', '14:45')->assertSessionHasErrors('start'); // overlap
        $this->assertSame(0, Klokcorrectie::count());
        $wijzig('07:30', '14:30')->assertSessionHasNoErrors(); // niets gewijzigd
        $this->assertSame(0, Klokcorrectie::count());
    }

    public function test_alleen_eigen_gestopte_tijd_van_de_laatste_7_dagen(): void
    {
        $ander = User::factory()->medewerker()->create();
        $this->als($ander)->get(route('klokken.wijzigen', $this->klok))->assertForbidden();
        $this->als($ander)->put(route('klokken.bijwerken', $this->klok), ['start' => '08:00', 'stop' => '09:00'])->assertForbidden();

        $oud = Klokregel::create(['user_id' => $this->piet->id, 'opdracht_id' => $this->walsen->id, 'start' => '2027-01-05 07:30', 'stop' => '2027-01-05 16:00']);
        $this->als($this->piet)->get(route('klokken.wijzigen', $oud))->assertForbidden();
        $zesDagen = Klokregel::create(['user_id' => $this->piet->id, 'opdracht_id' => $this->walsen->id, 'start' => '2027-01-06 07:30', 'stop' => '2027-01-06 16:00']);
        $this->als($this->piet)->get(route('klokken.wijzigen', $zesDagen))->assertOk();

        $lopend = Klokregel::create(['user_id' => $this->piet->id, 'opdracht_id' => $this->walsen->id, 'start' => '2027-01-12 14:45']);
        $this->als($this->piet)->get(route('klokken.wijzigen', $lopend))->assertForbidden();
    }
}
