<?php

namespace App\Console\Commands;

use App\Informer\InformerClient;
use App\Models\Verkoopfactuur;
use Illuminate\Console\Command;

/** Hulp bij de koppeling: toont welke velden Informer bij een factuur terugstuurt (alleen namen en korte codes, geen bedragen of namen). */
class InformerFactuurVeldenCommando extends Command
{
    protected $signature = 'hmw:informer-velden';

    protected $description = 'Toont de veldnamen die Informer bij de laatste app-factuur terugstuurt';

    public function handle(InformerClient $informer): int
    {
        $factuur = Verkoopfactuur::where('bron', 'app')->whereNotNull('informer_id')->latest('id')->first();
        if (! $factuur) {
            $this->error('Nog geen factuur uit de app in Informer.');

            return self::FAILURE;
        }
        $f = $informer->factuur((int) $factuur->informer_id) ?? [];
        foreach ($f as $veld => $w) {
            $toon = is_string($w) && preg_match('/^[A-Za-z0-9:\/._-]{1,60}$/', $w) && ! str_contains($w, '@') ? $w : gettype($w);
            $this->line("{$veld}: {$toon}");
        }

        return self::SUCCESS;
    }
}
