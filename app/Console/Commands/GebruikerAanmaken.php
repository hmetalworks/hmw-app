<?php

namespace App\Console\Commands;

use App\Enums\Rol;
use App\Models\User;
use App\Support\WachtwoordRegels;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class GebruikerAanmaken extends Command
{
    protected $signature = 'hmw:gebruiker-aanmaken';

    protected $description = 'Maak een gebruiker aan (Kantoor, Werkplaats of Medewerker)';

    public function handle(): int
    {
        $rol = Rol::from($this->choice('Rol', array_keys(Rol::keuzes()), Rol::Medewerker->value));
        $naam = trim((string) $this->ask('Naam (zoals hij in de app verschijnt)'));

        $email = null;
        $gebruikersnaam = null;
        if ($rol->logtInMetEmail()) {
            $email = Str::lower(trim((string) $this->ask('E-mailadres (om mee in te loggen)')));
            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('email', $email)->exists()) {
                $this->error('Ongeldig e-mailadres of het bestaat al.');

                return self::FAILURE;
            }
        } else {
            $gebruikersnaam = Str::lower(trim((string) $this->ask('Gebruikersnaam (om mee in te loggen, zonder spaties)')));
            if (! preg_match('/^[a-z0-9._-]{2,40}$/', $gebruikersnaam) || User::where('gebruikersnaam', $gebruikersnaam)->exists()) {
                $this->error('Ongeldige gebruikersnaam of hij bestaat al (alleen kleine letters, cijfers, punt, - en _).');

                return self::FAILURE;
            }
        }

        if ($naam === '') {
            $this->error('Naam is verplicht.');

            return self::FAILURE;
        }

        $wachtwoord = WachtwoordRegels::vraag($this, $rol);
        if ($wachtwoord === null) {
            return self::FAILURE;
        }

        User::create([
            'name' => $naam,
            'email' => $email,
            'gebruikersnaam' => $gebruikersnaam,
            'rol' => $rol,
            'actief' => true,
            'password' => $wachtwoord,
        ]);

        $this->info("Gebruiker aangemaakt: {$naam} ({$rol->label()}), inloggen met ".($email ?? $gebruikersnaam).'.');
        if ($rol->vereistTweestaps()) {
            $this->line('Bij de eerste keer inloggen stel je de code-app in.');
        }

        return self::SUCCESS;
    }
}
