<?php

namespace Tests\Feature;

use App\Models\Opdracht;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Opdrachten: tabbladen Lopend / Afgerond / Archief / Alle (zoals Gripp), en archiveren (verzonnen gegevens). */
class OpdrachtTabbladenTest extends TestCase
{
    use RefreshDatabase;

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    private function opdracht(int $nummer, string $onderwerp, array $extra = []): Opdracht
    {
        return Opdracht::forceCreate(['nummer' => $nummer, 'onderwerp' => $onderwerp, 'datum' => '2027-01-04', 'relatie_naam' => 'Voorbeeld B.V.'] + $extra);
    }

    public function test_tabbladen_met_aantallen(): void
    {
        $kantoor = User::factory()->kantoor()->create();
        $this->opdracht(20001, 'Hekwerk lopend');
        $this->opdracht(20002, 'Trap lopend');
        $this->opdracht(20003, 'Bordes gereed', ['gereed_op' => now()]);
        $this->opdracht(18001, 'Oude poort', ['gearchiveerd_op' => now()]);

        $this->als($kantoor)->get(route('opdrachten.index'))->assertOk()
            ->assertSeeInOrder(['Lopend', '2', 'Afgerond', '1', 'Archief', '1', 'Alle', '4'])
            ->assertSee('Hekwerk lopend')->assertSee('Trap lopend')->assertDontSee('Bordes gereed')->assertDontSee('Oude poort');
        $this->als($kantoor)->get(route('opdrachten.index', ['tab' => 'afgerond']))->assertSee('Bordes gereed')->assertDontSee('Hekwerk lopend');
        $this->als($kantoor)->get(route('opdrachten.index', ['tab' => 'archief']))->assertSee('Oude poort')->assertDontSee('Bordes gereed');
        $this->als($kantoor)->get(route('opdrachten.index', ['tab' => 'alle']))->assertSee('Oude poort')->assertSee('Hekwerk lopend');
        // Zoeken telt per tabblad.
        $this->als($kantoor)->get(route('opdrachten.index', ['tab' => 'alle', 'zoek' => 'poort']))
            ->assertSeeInOrder(['Lopend', '0', 'Afgerond', '0', 'Archief', '1', 'Alle', '1'])->assertSee('Oude poort')->assertDontSee('Trap lopend');
    }

    public function test_archiveren_en_terugzetten_ook_werkplaats(): void
    {
        $iwan = User::factory()->werkplaats()->create();
        $o = $this->opdracht(20005, 'Leuning');

        $this->als($iwan)->get(route('opdrachten.show', 20005))->assertSee('Archiveren');
        $this->als($iwan)->post(route('opdrachten.archiveren', 20005))->assertSessionHas('melding', 'Opdracht 20005 staat in het archief.');
        $this->assertNotNull($o->fresh()->gearchiveerd_op);
        $this->als($iwan)->get(route('opdrachten.show', 20005))->assertSee('Uit archief halen')->assertSee('Archief');
        $this->als($iwan)->get(route('opdrachten.index'))->assertDontSee('Leuning');

        $this->als($iwan)->delete(route('opdrachten.terugzetten', 20005));
        $this->assertNull($o->fresh()->gearchiveerd_op);

        $medewerker = User::factory()->medewerker()->create();
        $this->als($medewerker)->post(route('opdrachten.archiveren', 20005))->assertForbidden();
    }
}
