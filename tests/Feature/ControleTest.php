<?php

namespace Tests\Feature;

use App\Enums\DebetCredit;
use App\Enums\GrootboekSoort;
use App\Models\BtwTarief;
use App\Models\Eenheid;
use App\Models\Grootboekrekening;
use App\Models\Pakket;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ControleTest extends TestCase
{
    use RefreshDatabase;

    private function als(User $user): static
    {
        return $this->actingAs($user)->withSession(['ingelogd_op' => now()->getTimestamp()]);
    }

    private function pakket19(): Pakket
    {
        $omzet = Grootboekrekening::create(['nummer' => '80000', 'naam' => 'Omzet', 'soort' => GrootboekSoort::Resultaat, 'debet_credit' => DebetCredit::Credit]);
        $maak = fn ($nummer, $naam, $eenheid, $verkoop) => Product::create([
            'nummer' => $nummer, 'naam' => $naam, 'eenheid_id' => Eenheid::metNaam($eenheid)->id,
            'verkoopprijs_cent' => $verkoop, 'btw_tarief_id' => BtwTarief::metCode('hoog')->id, 'grootboekrekening_id' => $omzet->id,
        ]);
        $arbeid = $maak(20015, 'Arbeid', 'uur', 8500);
        $waterjet = $maak(20946, 'Waterjet snijden', 'minuten', 190);

        $pakket = Pakket::create(['nummer' => 19, 'naam' => 'A-Opdracht / offerte calculeren', 'details_verbergen' => true]);
        $pakket->regels()->create(['volgorde' => 1, 'product_id' => $arbeid->id, 'eenheid_id' => $arbeid->eenheid_id,
            'omschrijving' => 'Arbeid werkplaats medewerker', 'verkoopprijs_cent' => 8500]);
        $pakket->regels()->create(['volgorde' => 2, 'product_id' => $waterjet->id, 'eenheid_id' => $waterjet->eenheid_id,
            'omschrijving' => '<br>', 'aantal' => '1.50', 'verkoopprijs_cent' => 190, 'inkoopprijs_cent' => 100]);

        return $pakket;
    }

    public function test_alleen_kantoor_mag_de_controle_zien(): void
    {
        $this->pakket19();

        foreach ([User::factory()->werkplaats()->create(), User::factory()->medewerker()->create()] as $gebruiker) {
            $this->als($gebruiker)->get(route('controle.index'))->assertForbidden();
            $this->als($gebruiker)->get(route('controle.pakket', 19))->assertForbidden();
        }
    }

    public function test_overzicht_toont_aantallen_sync_en_pakketten(): void
    {
        $this->pakket19();
        DB::table('gripp_sync_status')->insert(['onderdeel' => 'relaties', 'vanaf' => now(), 'gelukt_op' => now(),
            'nieuw' => 923, 'bijgewerkt' => 0, 'overgeslagen' => 0, 'melding' => 'Klantnummer 1000306 dubbel in Gripp']);

        $this->als(User::factory()->kantoor()->create())->get(route('controle.index'))
            ->assertOk()
            ->assertSeeInOrder(['Producten', '2', 'Pakketten', '1', 'Pakketregels', '2'])
            ->assertSee('923')
            ->assertSee('Klantnummer 1000306 dubbel in Gripp')
            ->assertSee('Nog niet gesynct')
            ->assertSee('A-Opdracht / offerte calculeren');
    }

    public function test_pakket_regels_met_prijzen_tot_op_de_cent(): void
    {
        $this->pakket19();

        $this->als(User::factory()->kantoor()->create())->get(route('controle.pakket', 19))
            ->assertOk()
            ->assertSeeInOrder(['Arbeid', 'Arbeid werkplaats medewerker', 'uur', '€ 85,00', '€ 0,00',
                'Waterjet snijden', '1,50', 'minuten', '€ 1,90', '€ 1,00', 'Btw 21%', '80000 Omzet'])
            ->assertDontSee('&lt;br&gt;', false);
    }

    public function test_onbekend_pakket_geeft_404(): void
    {
        $this->als(User::factory()->kantoor()->create())->get(route('controle.pakket', 999))->assertNotFound();
    }
}
