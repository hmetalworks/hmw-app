<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GebruikerCommandoTest extends TestCase
{
    use RefreshDatabase;

    public function test_medewerker_aanmaken(): void
    {
        $this->artisan('hmw:gebruiker-aanmaken')
            ->expectsChoice('Rol', 'medewerker', array_keys(Rol::keuzes()))
            ->expectsQuestion('Naam (zoals hij in de app verschijnt)', 'Jan Test')
            ->expectsQuestion('Gebruikersnaam (om mee in te loggen, zonder spaties)', 'Jan')
            ->expectsQuestion('Wachtwoord (minimaal 8 tekens, je ziet niet wat je typt)', 'geheim123')
            ->expectsQuestion('Wachtwoord nog een keer', 'geheim123')
            ->assertSuccessful();

        $user = User::where('gebruikersnaam', 'jan')->firstOrFail();
        $this->assertSame(Rol::Medewerker, $user->rol);
        $this->assertTrue(Hash::check('geheim123', $user->password));
    }

    public function test_kantoor_aanmaken_met_email_en_lang_wachtwoord(): void
    {
        $this->artisan('hmw:gebruiker-aanmaken')
            ->expectsChoice('Rol', 'kantoor', array_keys(Rol::keuzes()))
            ->expectsQuestion('Naam (zoals hij in de app verschijnt)', 'Kantoor Test')
            ->expectsQuestion('E-mailadres (om mee in te loggen)', 'Kantoor@Voorbeeld.nl')
            ->expectsQuestion('Wachtwoord (minimaal 12 tekens, je ziet niet wat je typt)', 'kort')
            ->expectsQuestion('Wachtwoord nog een keer', 'kort')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'kantoor@voorbeeld.nl']);
    }
}
