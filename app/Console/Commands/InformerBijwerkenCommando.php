<?php

namespace App\Console\Commands;

use App\Facturen\InformerBijwerken;
use App\Informer\InformerClient;
use App\Informer\InformerFout;
use Illuminate\Console\Command;

class InformerBijwerkenCommando extends Command
{
    protected $signature = 'hmw:informer-bijwerken';

    protected $description = 'Haalt nummer, bedragen en betaalstatus van app-facturen op uit Informer (alleen lezen)';

    public function handle(InformerClient $informer): int
    {
        try {
            $t = (new InformerBijwerken($informer))->draai();
        } catch (InformerFout $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Bijgewerkt: {$t['bijgewerkt']}, concept verwijderd: {$t['verwijderd']}.");

        return self::SUCCESS;
    }
}
