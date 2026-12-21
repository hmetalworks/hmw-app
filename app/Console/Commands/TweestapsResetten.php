<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class TweestapsResetten extends Command
{
    protected $signature = 'hmw:tweestaps-resetten {email}';

    protected $description = 'Code-app opnieuw laten instellen (bijv. bij een nieuwe telefoon)';

    public function handle(): int
    {
        $user = User::where('email', Str::lower(trim($this->argument('email'))))->first();
        if (! $user) {
            $this->error('Gebruiker niet gevonden.');

            return self::FAILURE;
        }

        $user->forceFill([
            'tweestaps_geheim' => null,
            'tweestaps_herstelcodes' => null,
            'tweestaps_bevestigd_op' => null,
            'tweestaps_laatste_tijdstap' => null,
        ])->save();

        $this->info("Code-app gereset voor {$user->name}. Bij de volgende keer inloggen stel je hem opnieuw in.");

        return self::SUCCESS;
    }
}
