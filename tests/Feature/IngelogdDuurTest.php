<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IngelogdDuurTest extends TestCase
{
    use RefreshDatabase;

    private function ingelogdSinds(User $user, int $dagenGeleden): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->subDays($dagenGeleden)->getTimestamp()]);
    }

    public function test_kantoor_blijft_7_dagen_ingelogd(): void
    {
        $user = User::factory()->kantoor()->create();

        $this->ingelogdSinds($user, 6)->get(route('kantoor.start'))->assertOk();
        $this->ingelogdSinds($user, 8)->get(route('kantoor.start'))->assertRedirect(route('inloggen'));
    }

    public function test_werkplaats_blijft_30_dagen_ingelogd(): void
    {
        $user = User::factory()->werkplaats()->create();

        $this->ingelogdSinds($user, 29)->get(route('werkplaats.start'))->assertOk();
        $this->ingelogdSinds($user, 31)->get(route('werkplaats.start'))->assertRedirect(route('inloggen'));
    }

    public function test_medewerker_blijft_een_jaar_ingelogd(): void
    {
        $user = User::factory()->medewerker()->create();

        $this->ingelogdSinds($user, 364)->get(route('medewerker.start'))->assertOk();
        $this->ingelogdSinds($user, 366)->get(route('medewerker.start'))->assertRedirect(route('inloggen'));
    }

    public function test_uitgezette_gebruiker_wordt_meteen_uitgelogd(): void
    {
        $user = User::factory()->werkplaats()->create();
        $user->update(['actief' => false]);

        $this->ingelogdSinds($user, 0)->get(route('werkplaats.start'))->assertRedirect(route('inloggen'));
    }
}
