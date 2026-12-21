<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TweestapsTest extends TestCase
{
    use RefreshDatabase;

    private function code(string $geheim): string
    {
        return app(Google2FA::class)->getCurrentOtp($geheim);
    }

    private function kantoor(): User
    {
        return User::factory()->kantoor()->create(['email' => 'kantoor@voorbeeld.nl']);
    }

    /** Eerste keer inloggen: code-app instellen. Geeft de herstelcodes terug. */
    private function stelIn(): array
    {
        $this->post(route('inloggen.verwerken'), ['login' => 'kantoor@voorbeeld.nl', 'wachtwoord' => 'wachtwoord-test'])
            ->assertRedirect(route('tweestaps.instellen'));

        $this->get(route('tweestaps.instellen'))->assertOk()->assertSee('Code-app instellen');
        $geheim = session('tweestaps.nieuw_geheim');

        $this->post(route('tweestaps.instellen.opslaan'), ['code' => $this->code($geheim)])
            ->assertRedirect(route('tweestaps.herstelcodes'));

        return session('herstelcodes');
    }

    public function test_kantoor_moet_eerst_code_app_instellen(): void
    {
        $user = $this->kantoor();

        $this->post(route('inloggen.verwerken'), ['login' => 'kantoor@voorbeeld.nl', 'wachtwoord' => 'wachtwoord-test'])
            ->assertRedirect(route('tweestaps.instellen'));

        // Nog niet echt ingelogd zonder code
        $this->assertGuest();
        $this->get(route('kantoor.start'))->assertRedirect(route('inloggen'));
    }

    public function test_code_app_instellen_en_herstelcodes_zien(): void
    {
        $user = $this->kantoor();
        $codes = $this->stelIn();

        $this->assertAuthenticatedAs($user);
        $this->assertCount(8, $codes);
        $this->assertTrue($user->fresh()->heeftTweestaps());
        $this->get(route('tweestaps.herstelcodes'))->assertOk()->assertSee($codes[0]);
    }

    public function test_foute_code_bij_instellen_wordt_geweigerd(): void
    {
        $this->kantoor();
        $this->post(route('inloggen.verwerken'), ['login' => 'kantoor@voorbeeld.nl', 'wachtwoord' => 'wachtwoord-test']);
        $this->get(route('tweestaps.instellen'));

        $this->post(route('tweestaps.instellen.opslaan'), ['code' => '000000'])
            ->assertSessionHasErrors(['code' => 'Deze code klopt niet.']);

        $this->assertGuest();
    }

    public function test_volgende_keer_inloggen_met_code(): void
    {
        $user = $this->kantoor();
        $this->stelIn();
        $this->post(route('uitloggen'));

        // Zelfde code mag geen tweede keer gebruikt worden; voor de test de vorige tijdstap wissen.
        $user->refresh()->forceFill(['tweestaps_laatste_tijdstap' => null])->save();

        $this->post(route('inloggen.verwerken'), ['login' => 'kantoor@voorbeeld.nl', 'wachtwoord' => 'wachtwoord-test'])
            ->assertRedirect(route('tweestaps.code'));
        $this->assertGuest();

        $this->post(route('tweestaps.code.controleren'), ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post(route('tweestaps.code.controleren'), ['code' => $this->code($user->tweestaps_geheim)])
            ->assertRedirect(route('kantoor.start'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_code_kan_niet_twee_keer_gebruikt_worden(): void
    {
        $user = $this->kantoor();
        $this->stelIn();
        $this->post(route('uitloggen'));

        // Doe alsof de huidige code net al gebruikt is.
        $user->refresh()->forceFill(['tweestaps_laatste_tijdstap' => (int) floor(time() / 30) + 1])->save();

        $this->post(route('inloggen.verwerken'), ['login' => 'kantoor@voorbeeld.nl', 'wachtwoord' => 'wachtwoord-test']);
        $this->post(route('tweestaps.code.controleren'), ['code' => $this->code($user->tweestaps_geheim)])
            ->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_herstelcode_werkt_een_keer(): void
    {
        $user = $this->kantoor();
        $codes = $this->stelIn();
        $this->post(route('uitloggen'));

        $this->post(route('inloggen.verwerken'), ['login' => 'kantoor@voorbeeld.nl', 'wachtwoord' => 'wachtwoord-test']);
        $this->post(route('tweestaps.code.controleren'), ['code' => strtolower($codes[0])])
            ->assertRedirect(route('kantoor.start'));
        $this->assertAuthenticatedAs($user);
        $this->assertCount(7, $user->fresh()->tweestaps_herstelcodes);

        $this->post(route('uitloggen'));
        $this->post(route('inloggen.verwerken'), ['login' => 'kantoor@voorbeeld.nl', 'wachtwoord' => 'wachtwoord-test']);
        $this->post(route('tweestaps.code.controleren'), ['code' => $codes[0]])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_werkplaats_heeft_geen_code_nodig(): void
    {
        User::factory()->werkplaats()->create(['gebruikersnaam' => 'iwan']);

        $this->post(route('inloggen.verwerken'), ['login' => 'iwan', 'wachtwoord' => 'wachtwoord-test'])
            ->assertRedirect(route('werkplaats.start'));
    }
}
