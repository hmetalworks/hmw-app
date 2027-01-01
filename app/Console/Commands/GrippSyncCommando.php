<?php

namespace App\Console\Commands;

use App\Gripp\GrippClient;
use App\Gripp\GrippFout;
use App\Gripp\GrippSync;
use App\Gripp\Werktijd;
use Illuminate\Console\Command;

class GrippSyncCommando extends Command
{
    protected $signature = 'hmw:gripp-sync
        {--onderdeel=* : Alleen deze onderdelen (grootboek, producten, pakketten, relaties, contactpersonen, offertes, opdrachten, uren, verkoopfacturen, inkoopfacturen)}
        {--alles : Alles opnieuw ophalen, niet alleen wat sinds de vorige keer veranderd is}';

    protected $description = 'Haalt basisgegevens uit Gripp (alleen lezen, buiten werktijd)';

    public function handle(): int
    {
        if (Werktijd::is(now())) {
            $this->error('Het is werktijd (ma–do 07:30–16:00, vr 07:30–13:30). De Gripp-sync draait alleen daarbuiten.');

            return self::FAILURE;
        }

        $onderdelen = $this->option('onderdeel') ?: GrippSync::ONDERDELEN;
        $onbekend = array_diff($onderdelen, GrippSync::ONDERDELEN);
        if ($onbekend) {
            $this->error('Onbekend onderdeel: '.implode(', ', $onbekend));

            return self::FAILURE;
        }

        $client = GrippClient::uitConfig();
        $this->line('Gripp-sync gestart. Dit kan een paar minuten duren; niet onderbreken.');

        try {
            $tellers = (new GrippSync($client, fn (string $tekst) => $this->line('  '.$tekst)))->draai($onderdelen, (bool) $this->option('alles'));
        } catch (GrippFout $e) {
            $this->error($e->getMessage());
            report($e);

            return self::FAILURE;
        }

        $this->table(
            ['Onderdeel', 'Nieuw', 'Bijgewerkt', 'Overgeslagen'],
            collect($tellers)->map(fn ($t, $naam) => [$naam, $t['nieuw'], $t['bijgewerkt'], $t['overgeslagen']])->values()->all(),
        );
        foreach ($tellers as $t) {
            foreach ($t['meldingen'] as $melding) {
                $this->warn($melding);
            }
        }
        $this->info("Klaar. Verzoeken aan Gripp: {$client->aantalVerzoeken()}.");

        return self::SUCCESS;
    }
}
