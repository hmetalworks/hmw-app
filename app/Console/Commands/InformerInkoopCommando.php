<?php

namespace App\Console\Commands;

use App\Facturen\InformerInkoop;
use App\Informer\InformerClient;
use App\Informer\InformerFout;
use Illuminate\Console\Command;

/** Stap 8c: inkoopfacturen uit Informer in de app zetten (alleen lezen in Informer). */
class InformerInkoopCommando extends Command
{
    protected $signature = 'hmw:informer-inkoop {--velden : Alleen de veldnamen van de nieuwste inkoopfactuur tonen (hulp bij de koppeling)}';

    protected $description = 'Inkoopfacturen uit Informer ophalen (nieuwe en gewijzigde, met regels en betaalstatus)';

    public function handle(): int
    {
        $informer = InformerClient::uitConfig();
        try {
            if ($this->option('velden')) {
                return $this->velden($informer);
            }
            $t = (new InformerInkoop($informer))->draai();
        } catch (InformerFout $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Inkoopfacturen uit Informer: {$t['nieuw']} nieuw, {$t['bijgewerkt']} bijgewerkt.");

        return self::SUCCESS;
    }

    /** Alleen veldnamen en het soort waarde, geen bedragen, nummers of namen. */
    private function velden(InformerClient $informer): int
    {
        $id = null;
        $samenvatting = [];
        foreach ($informer->inkoopfacturen() as $i => $f) {
            [$id, $samenvatting] = [$i, $f];
        }
        if (! $id) {
            $this->error('Nog geen inkoopfactuur in Informer.');

            return self::FAILURE;
        }
        $toon = function (array $f, string $voor = '') use (&$toon) {
            foreach ($f as $veld => $w) {
                if (is_array($w)) {
                    $this->line("{$voor}{$veld}: [".(array_is_list($w) ? count($w).' stuks' : 'velden').']');
                    $toon(array_is_list($w) ? (array) ($w[0] ?? []) : $w, $voor.'  ');

                    continue;
                }
                // Alleen het soort waarde; een adres in Informer wel helemaal (om de factuur te kunnen openen).
                $kort = is_string($w) && str_starts_with($w, 'https://app.informer.eu/') ? $w : gettype($w);
                $this->line("{$voor}{$veld}: {$kort}");
            }
        };
        $this->info('Lijst:');
        $toon($samenvatting, '  ');
        $this->info('Factuur:');
        $toon($informer->inkoopfactuur($id) ?? [], '  ');

        return self::SUCCESS;
    }
}
