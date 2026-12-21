<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RollenTest extends TestCase
{
    use RefreshDatabase;

    private function alsIngelogd(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    public function test_kantoor_mag_overal_in(): void
    {
        $user = User::factory()->kantoor()->create();

        $this->alsIngelogd($user)->get(route('kantoor.start'))->assertOk();
        $this->alsIngelogd($user)->get(route('werkplaats.start'))->assertOk();
        $this->alsIngelogd($user)->get(route('medewerker.start'))->assertOk();
        $this->alsIngelogd($user)->get('/')->assertRedirect(route('kantoor.start'));
    }

    public function test_werkplaats_mag_niet_in_kantoor(): void
    {
        $user = User::factory()->werkplaats()->create();

        $this->alsIngelogd($user)->get(route('werkplaats.start'))->assertOk();
        $this->alsIngelogd($user)->get(route('kantoor.start'))->assertForbidden();
        $this->alsIngelogd($user)->get('/')->assertRedirect(route('werkplaats.start'));
    }

    public function test_medewerker_alleen_mijn_dag(): void
    {
        $user = User::factory()->medewerker()->create();

        $this->alsIngelogd($user)->get(route('medewerker.start'))->assertOk();
        $this->alsIngelogd($user)->get(route('werkplaats.start'))->assertForbidden();
        $this->alsIngelogd($user)->get(route('kantoor.start'))->assertForbidden();
        $this->alsIngelogd($user)->get('/')->assertRedirect(route('medewerker.start'));
    }
}
