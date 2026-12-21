<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InloggenTest extends TestCase
{
    use RefreshDatabase;

    public function test_gast_gaat_naar_inlogpagina(): void
    {
        $this->get('/')->assertRedirect(route('inloggen'));
        $this->get('/kantoor')->assertRedirect(route('inloggen'));
        $this->get(route('inloggen'))->assertOk()->assertSee('E-mailadres of gebruikersnaam');
    }

    public function test_werkplaats_logt_in_met_gebruikersnaam(): void
    {
        User::factory()->werkplaats()->create(['gebruikersnaam' => 'iwan']);

        $this->post(route('inloggen.verwerken'), ['login' => 'Iwan', 'wachtwoord' => 'wachtwoord-test'])
            ->assertRedirect(route('werkplaats.start'));

        $this->assertAuthenticated();
    }

    public function test_medewerker_logt_in_en_komt_op_mijn_dag(): void
    {
        User::factory()->medewerker()->create(['gebruikersnaam' => 'jan']);

        $this->post(route('inloggen.verwerken'), ['login' => 'jan', 'wachtwoord' => 'wachtwoord-test'])
            ->assertRedirect(route('medewerker.start'));

        $this->get(route('medewerker.start'))->assertOk()->assertSee('Mijn dag');
    }

    public function test_fout_wachtwoord_wordt_geweigerd(): void
    {
        User::factory()->werkplaats()->create(['gebruikersnaam' => 'iwan']);

        $this->from(route('inloggen'))
            ->post(route('inloggen.verwerken'), ['login' => 'iwan', 'wachtwoord' => 'fout'])
            ->assertSessionHasErrors(['login' => 'Deze inloggegevens kloppen niet.']);

        $this->assertGuest();
    }

    public function test_onbekende_gebruiker_krijgt_dezelfde_melding(): void
    {
        $this->post(route('inloggen.verwerken'), ['login' => 'bestaatniet', 'wachtwoord' => 'x'])
            ->assertSessionHasErrors(['login' => 'Deze inloggegevens kloppen niet.']);
    }

    public function test_inactieve_gebruiker_kan_niet_inloggen(): void
    {
        User::factory()->werkplaats()->inactief()->create(['gebruikersnaam' => 'oud']);

        $this->post(route('inloggen.verwerken'), ['login' => 'oud', 'wachtwoord' => 'wachtwoord-test'])
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_na_vijf_foute_pogingen_geblokkeerd(): void
    {
        User::factory()->werkplaats()->create(['gebruikersnaam' => 'iwan']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('inloggen.verwerken'), ['login' => 'iwan', 'wachtwoord' => 'fout']);
        }

        // Ook met het goede wachtwoord nu geblokkeerd
        $antwoord = $this->post(route('inloggen.verwerken'), ['login' => 'iwan', 'wachtwoord' => 'wachtwoord-test']);
        $antwoord->assertSessionHasErrors('login');
        $this->assertStringContainsString('Te veel pogingen', session('errors')->first('login'));
        $this->assertGuest();
    }

    public function test_uitloggen(): void
    {
        $user = User::factory()->werkplaats()->create(['gebruikersnaam' => 'iwan']);
        $this->post(route('inloggen.verwerken'), ['login' => 'iwan', 'wachtwoord' => 'wachtwoord-test']);

        $this->post(route('uitloggen'))->assertRedirect(route('inloggen'));
        $this->assertGuest();
    }

    public function test_ingelogd_naar_inlogpagina_gaat_naar_start(): void
    {
        User::factory()->werkplaats()->create(['gebruikersnaam' => 'iwan']);
        $this->post(route('inloggen.verwerken'), ['login' => 'iwan', 'wachtwoord' => 'wachtwoord-test']);

        $this->get(route('inloggen'))->assertRedirect(route('start'));
    }
}
