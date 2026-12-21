<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Enums\Soort;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GebruikersTest extends TestCase
{
    use RefreshDatabase;

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    private function nieuweMedewerker(array $extra = []): array
    {
        return array_merge([
            'rol' => 'medewerker',
            'name' => 'Jan Test',
            'gebruikersnaam' => 'Jan',
            'soort' => 'zzp',
            'notitie' => 'montage',
            'wachtwoord' => 'geheim123',
            'wachtwoord_confirmation' => 'geheim123',
        ], $extra);
    }

    public function test_medewerker_mag_niet_bij_gebruikers(): void
    {
        $user = User::factory()->medewerker()->create();

        $this->als($user)->get(route('gebruikers.index'))->assertForbidden();
        $this->als($user)->post(route('gebruikers.store'), $this->nieuweMedewerker())->assertForbidden();
    }

    public function test_werkplaats_maakt_medewerker_aan(): void
    {
        $iwan = User::factory()->werkplaats()->create();

        $this->als($iwan)->post(route('gebruikers.store'), $this->nieuweMedewerker())
            ->assertRedirect(route('gebruikers.index'));

        $jan = User::where('gebruikersnaam', 'jan')->firstOrFail();
        $this->assertSame(Rol::Medewerker, $jan->rol);
        $this->assertSame(Soort::Zzp, $jan->soort);
        $this->assertSame('montage', $jan->notitie);
        $this->assertTrue(Hash::check('geheim123', $jan->password));

        // De nieuwe medewerker kan inloggen
        $this->post(route('uitloggen'));
        $this->post(route('inloggen.verwerken'), ['login' => 'jan', 'wachtwoord' => 'geheim123'])
            ->assertRedirect(route('medewerker.start'));
    }

    public function test_werkplaats_mag_geen_werkplaats_of_kantoor_aanmaken(): void
    {
        $iwan = User::factory()->werkplaats()->create();

        $this->als($iwan)->post(route('gebruikers.store'), $this->nieuweMedewerker(['rol' => 'werkplaats']))
            ->assertSessionHasErrors('rol');
        $this->als($iwan)->post(route('gebruikers.store'), [
            'rol' => 'kantoor', 'name' => 'X', 'email' => 'x@voorbeeld.nl',
            'wachtwoord' => 'lang-genoeg-wachtwoord', 'wachtwoord_confirmation' => 'lang-genoeg-wachtwoord',
        ])->assertSessionHasErrors('rol');

        $this->assertSame(1, User::count());
    }

    public function test_werkplaats_ziet_en_beheert_alleen_medewerkers(): void
    {
        $iwan = User::factory()->werkplaats()->create(['name' => 'Iwan']);
        $baas = User::factory()->kantoor()->create(['name' => 'De Baas']);
        $collega = User::factory()->werkplaats()->create(['name' => 'Andere Werkplaats']);
        $jan = User::factory()->medewerker()->create(['name' => 'Jan']);

        $this->als($iwan)->get(route('gebruikers.index'))
            ->assertOk()->assertSee('Jan')->assertSee('Iwan')
            ->assertDontSee('De Baas')->assertDontSee('Andere Werkplaats');

        $this->als($iwan)->get(route('gebruikers.edit', $jan))->assertOk();
        $this->als($iwan)->get(route('gebruikers.edit', $baas))->assertForbidden();
        $this->als($iwan)->put(route('gebruikers.wachtwoord', $collega), [
            'wachtwoord' => 'nieuw12345', 'wachtwoord_confirmation' => 'nieuw12345',
        ])->assertForbidden();
    }

    public function test_kantoor_maakt_kantoor_aan_met_email_en_lang_wachtwoord(): void
    {
        $baas = User::factory()->kantoor()->create();

        $this->als($baas)->post(route('gebruikers.store'), [
            'rol' => 'kantoor', 'name' => 'Tim', 'email' => 'Tim@Voorbeeld.nl',
            'wachtwoord' => 'kort1234', 'wachtwoord_confirmation' => 'kort1234',
        ])->assertSessionHasErrors('wachtwoord');

        $this->als($baas)->post(route('gebruikers.store'), [
            'rol' => 'kantoor', 'name' => 'Tim', 'email' => 'Tim@Voorbeeld.nl',
            'wachtwoord' => 'lang-genoeg-wachtwoord', 'wachtwoord_confirmation' => 'lang-genoeg-wachtwoord',
        ])->assertRedirect(route('gebruikers.index'));

        $tim = User::where('email', 'tim@voorbeeld.nl')->firstOrFail();
        $this->assertSame(Rol::Kantoor, $tim->rol);
        $this->assertNull($tim->gebruikersnaam);
    }

    public function test_dubbele_gebruikersnaam_wordt_geweigerd(): void
    {
        $iwan = User::factory()->werkplaats()->create();
        User::factory()->medewerker()->create(['gebruikersnaam' => 'jan']);

        $this->als($iwan)->post(route('gebruikers.store'), $this->nieuweMedewerker())
            ->assertSessionHasErrors(['gebruikersnaam' => 'Deze gebruikersnaam wordt al gebruikt.']);
    }

    public function test_wachtwoorden_moeten_gelijk_zijn(): void
    {
        $iwan = User::factory()->werkplaats()->create();

        $this->als($iwan)->post(route('gebruikers.store'), $this->nieuweMedewerker(['wachtwoord_confirmation' => 'anders123']))
            ->assertSessionHasErrors('wachtwoord');
    }

    public function test_account_uitzetten_logt_uit(): void
    {
        $iwan = User::factory()->werkplaats()->create();
        $jan = User::factory()->medewerker()->create(['soort' => Soort::Vast]);

        $this->als($iwan)->put(route('gebruikers.update', $jan), [
            'name' => $jan->name, 'soort' => 'vast', 'notitie' => '', 'actief' => '0',
        ])->assertRedirect(route('gebruikers.index'));

        $this->assertFalse($jan->fresh()->actief);
        $this->als($jan->fresh())->get(route('medewerker.start'))->assertRedirect(route('inloggen'));
    }

    public function test_eigen_account_niet_uitzetten(): void
    {
        $baas = User::factory()->kantoor()->create();

        $this->als($baas)->put(route('gebruikers.update', $baas), [
            'name' => $baas->name, 'actief' => '0',
        ])->assertSessionHasErrors('actief');

        $this->assertTrue($baas->fresh()->actief);
    }

    public function test_nieuw_wachtwoord_zetten(): void
    {
        $iwan = User::factory()->werkplaats()->create();
        $jan = User::factory()->medewerker()->create(['gebruikersnaam' => 'jan']);

        $this->als($iwan)->put(route('gebruikers.wachtwoord', $jan), [
            'wachtwoord' => 'nieuw-wachtwoord', 'wachtwoord_confirmation' => 'nieuw-wachtwoord',
        ])->assertRedirect(route('gebruikers.index'));

        $this->assertTrue(Hash::check('nieuw-wachtwoord', $jan->fresh()->password));
    }

    public function test_kantoor_reset_code_app_van_ander_kantoor(): void
    {
        $baas = User::factory()->kantoor()->create();
        $tim = User::factory()->kantoor()->create();
        $tim->forceFill(['tweestaps_geheim' => 'ABCDEFGHIJKLMNOP', 'tweestaps_bevestigd_op' => now()])->save();
        $this->assertTrue($tim->fresh()->heeftTweestaps());

        $this->als($baas)->post(route('gebruikers.tweestaps-resetten', $tim))->assertRedirect(route('gebruikers.index'));
        $this->assertFalse($tim->fresh()->heeftTweestaps());
    }

    public function test_werkplaats_kan_geen_code_app_resetten(): void
    {
        $iwan = User::factory()->werkplaats()->create();
        $jan = User::factory()->medewerker()->create();

        $this->als($iwan)->post(route('gebruikers.tweestaps-resetten', $jan))->assertForbidden();
    }

    public function test_formulier_nieuwe_gebruiker_toont_alleen_toegestane_rollen(): void
    {
        $iwan = User::factory()->werkplaats()->create();

        $this->als($iwan)->get(route('gebruikers.create'))
            ->assertOk()->assertSee('value="medewerker"', false)
            ->assertDontSee('value="kantoor"', false)->assertDontSee('value="werkplaats"', false);
    }
}
