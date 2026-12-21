<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\WachtwoordRegels;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class WachtwoordWijzigen extends Command
{
    protected $signature = 'hmw:wachtwoord-wijzigen {login : e-mailadres of gebruikersnaam}';

    protected $description = 'Zet een nieuw wachtwoord voor een gebruiker';

    public function handle(): int
    {
        $login = Str::lower(trim($this->argument('login')));
        $user = User::where(str_contains($login, '@') ? 'email' : 'gebruikersnaam', $login)->first();
        if (! $user) {
            $this->error('Gebruiker niet gevonden.');

            return self::FAILURE;
        }

        $wachtwoord = WachtwoordRegels::vraag($this, $user->rol);
        if ($wachtwoord === null) {
            return self::FAILURE;
        }

        $user->password = $wachtwoord;
        $user->save();
        $this->info("Nieuw wachtwoord gezet voor {$user->name}.");

        return self::SUCCESS;
    }
}
