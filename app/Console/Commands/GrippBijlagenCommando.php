<?php

namespace App\Console\Commands;

use App\Gripp\GrippClient;
use App\Gripp\GrippFout;
use App\Gripp\Werktijd;
use App\Models\Inkoopfactuurbijlage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Haalt de bijlagen (PDF/foto) van inkoopfacturen uit Gripp en bewaart ze op de server, zodat ze blijven na het
 * opzeggen van Gripp. Kan steeds opnieuw: slaat over wat al binnen is. Alleen buiten werktijd, rustig (1 per seconde).
 */
class GrippBijlagenCommando extends Command
{
    protected $signature = 'hmw:gripp-bijlagen {--max=500 : Hoeveel bestanden per keer} {--opnieuw : Ook bijlagen die eerder een fout gaven}';

    protected $description = 'Bijlagen van inkoopfacturen uit Gripp ophalen en op de server bewaren (alleen lezen, buiten werktijd)';

    public function handle(): int
    {
        if (Werktijd::is(now())) {
            $this->error('Het is werktijd (ma–do 07:30–16:00, vr 07:30–13:30). Bijlagen ophalen gebeurt alleen daarbuiten.');

            return self::FAILURE;
        }

        $gripp = GrippClient::uitConfig();
        $teDoen = Inkoopfactuurbijlage::whereNull('pad')->when(! $this->option('opnieuw'), fn ($q) => $q->whereNull('fout'))
            ->with('inkoopfactuur')->orderBy('id')->limit((int) $this->option('max'))->get();
        $gelukt = 0;
        $fouten = 0;
        foreach ($teDoen as $bijlage) {
            if (Werktijd::is(now())) {
                $this->warn('Werktijd begonnen: gestopt.');
                break;
            }
            // Hetzelfde bestand al binnen bij een andere factuur: dat bestand gebruiken.
            $zelfde = Inkoopfactuurbijlage::where('gripp_id', $bijlage->gripp_id)->whereNotNull('pad')->first();
            if ($zelfde) {
                $bijlage->update(['pad' => $zelfde->pad, 'grootte' => $zelfde->grootte, 'fout' => null]);
                $gelukt++;

                continue;
            }
            try {
                $inhoud = $gripp->bestand((int) $bijlage->gripp_id);
                $f = $bijlage->inkoopfactuur;
                $pad = 'inkoopfacturen/'.$f->datum->format('Y').'/'.$f->gripp_id.'-'.$bijlage->gripp_id.'-'.Str::slug(pathinfo($bijlage->naam, PATHINFO_FILENAME))
                    .'.'.Str::lower(pathinfo($bijlage->naam, PATHINFO_EXTENSION) ?: 'pdf');
                Storage::disk('local')->put($pad, $inhoud);
                $bijlage->update(['pad' => $pad, 'grootte' => strlen($inhoud), 'fout' => null]);
                $gelukt++;
            } catch (GrippFout $e) {
                $bijlage->update(['fout' => Str::limit($e->getMessage(), 250)]);
                $fouten++;
                $this->warn($e->getMessage());
            }
        }

        $over = Inkoopfactuurbijlage::whereNull('pad')->count();
        $this->info("Opgehaald: {$gelukt}, fout: {$fouten}, nog op te halen: {$over}.");

        return self::SUCCESS;
    }
}
