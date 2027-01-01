<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Stap 7b: facturen uit Informer bijwerken (werkt als de cron-taak van Laravel op de server staat).
Schedule::command('hmw:informer-bijwerken')->hourly()->withoutOverlapping();

// Stap 8c: inkoopfacturen die in Informer zijn ingeboekt, elk uur naar de app.
Schedule::command('hmw:informer-inkoop')->hourlyAt(10)->withoutOverlapping();

// Bijlagen van inkoopfacturen uit Gripp ophalen, 's nachts in porties (slaat over wat al binnen is).
Schedule::command('hmw:gripp-bijlagen --max=300')->hourlyAt(20)->between('20:00', '06:00')->withoutOverlapping();
