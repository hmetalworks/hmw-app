<?php

namespace Tests\Feature;

use App\Models\Klokregel;
use App\Models\Opdracht;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Stap 5c: gereed melden = afmelden; de uren zijn dan goedgekeurd en liggen vast. */
class OpdrachtGereedTest extends TestCase
{
    use RefreshDatabase;

    private User $iwan;

    private User $piet;

    private Opdracht $walsen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-12 07:45');
        $this->iwan = User::factory()->werkplaats()->create(['name' => 'Iwan Test']);
        $this->piet = User::factory()->medewerker()->create(['name' => 'Piet Test']);
        $this->walsen = Opdracht::create(['nummer' => 20000, 'onderwerp' => 'Walsen koker', 'datum' => '2027-01-06']);
    }

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    public function test_gereed_melden_legt_de_uren_vast(): void
    {
        $klok = Klokregel::create(['user_id' => $this->piet->id, 'opdracht_id' => $this->walsen->id, 'start' => '2027-01-11 07:30']);
        $this->als($this->iwan)->get(route('opdrachten.show', 20000))->assertSee('Gereed melden');

        // Klok loopt nog: eerst stoppen.
        $this->als($this->iwan)->from(route('opdrachten.show', 20000))->post(route('opdrachten.gereed', 20000))->assertSessionHasErrors('gereed');
        $this->assertNull($this->walsen->fresh()->gereed_op);

        $klok->update(['stop' => '2027-01-11 16:00']);
        $this->assertTrue($klok->fresh()->magWijzigenDoor($this->piet));
        $this->als($this->iwan)->from(route('opdrachten.show', 20000))->post(route('opdrachten.gereed', 20000))->assertSessionHas('melding');
        $this->walsen->refresh();
        $this->assertSame($this->iwan->id, $this->walsen->gereed_door);

        $this->als($this->iwan)->get(route('opdrachten.show', 20000))->assertSee('Gereed gemeld')->assertSee('door Iwan Test')->assertSee('Heropenen');
        $this->als($this->iwan)->get(route('uren.index'))->assertSee('🔒 gereed')->assertDontSee(route('uren.regel', $klok));

        // Vast: medewerker en Iwan kunnen niet meer wijzigen, niemand kan nog klokken.
        $klok->refresh();
        $this->assertFalse($klok->magWijzigenDoor($this->piet));
        $this->als($this->piet)->get(route('klokken.wijzigen', $klok))->assertForbidden();
        $this->als($this->piet)->get(route('klokken.mijn'))->assertSee('goedgekeurd');
        $this->als($this->iwan)->put(route('uren.bijwerken', $klok), ['start' => '07:30', 'stop' => '15:00', 'opdracht_id' => $this->walsen->id])->assertForbidden();
        $this->als($this->iwan)->delete(route('uren.weghalen', $klok))->assertForbidden();
        $this->als($this->iwan)->post(route('uren.toevoegen'), ['medewerker' => $this->piet->id, 'dag' => '2027-01-10', 'start' => '08:00', 'stop' => '09:00', 'opdracht_id' => $this->walsen->id])->assertSessionHasErrors('opdracht_id');
        $this->als($this->piet)->post(route('klokken.start', 20000))->assertRedirect(route('klokken.opdracht', 20000));
        $this->assertSame(0, Klokregel::lopend()->count());
        $this->als($this->piet)->get('/k/20000')->assertOk()->assertSee('Reeds afgerond')->assertDontSee('START');
        $this->walsen->medewerkers()->attach($this->piet->id);
        $this->als($this->piet)->get(route('medewerker.start'))->assertDontSee('Walsen koker');

        // Heropenen.
        $this->als($this->iwan)->from(route('opdrachten.show', 20000))->delete(route('opdrachten.heropenen', 20000))->assertSessionHas('melding');
        $this->assertNull($this->walsen->fresh()->gereed_op);
        $this->assertTrue($klok->fresh()->magWijzigenDoor($this->piet));
    }

    public function test_alleen_kantoor_en_werkplaats(): void
    {
        $this->als($this->piet)->post(route('opdrachten.gereed', 20000))->assertForbidden();
        $this->als(User::factory()->kantoor()->create())->post(route('opdrachten.gereed', 20000))->assertRedirect();
        $this->assertNotNull($this->walsen->fresh()->gereed_op);
    }
}
