<?php

namespace Tests;

use App\Models\Offerte;
use App\Models\User;
use App\Offertes\Concept;
use Illuminate\Testing\TestResponse;

/** Stap 2b.7: + Nieuwe offerte en Dupliceren geven een concept; pas bij Opslaan een offerte met nummer. */
trait MaaktConcepten
{
    /** Token uit de doorverwijzing naar het concept. */
    protected function conceptToken(TestResponse $response): string
    {
        $url = (string) $response->headers->get('Location');
        $this->assertMatchesRegularExpression('#/offertes/concept/[A-Za-z0-9]+$#', $url, 'doorverwijzing naar een concept');

        return basename($url);
    }

    /** De inhoud zoals de browser hem bij "Opslaan" stuurt (ook voor een concept). */
    protected function inhoudVan(Offerte|\App\Models\Opdracht $offerte): array
    {
        $offerte = $offerte->exists ? $offerte->fresh() : $offerte;

        return ['groepen' => $offerte->groepen->map(fn ($g) => [
            'id' => $g->id, 'naam' => $g->naam, 'omschrijving' => $g->omschrijving, 'aantal' => (string) $g->aantal,
            'is_optie' => (bool) $g->is_optie, 'pakket_nummer' => $g->pakket_nummer,
            'regels' => $g->regels->map(fn ($r) => [
                'id' => $r->id, 'product_nummer' => $r->product_nummer, 'omschrijving' => $r->omschrijving, 'aantal' => (string) $r->aantal,
                'eenheid' => $r->eenheid,
                'verkoop' => number_format($r->verkoopprijs_cent / 100, 2, ',', ''), 'inkoop' => number_format($r->inkoopprijs_cent / 100, 2, ',', ''),
                'korting' => (string) $r->korting_procent,
            ])->values()->all(),
        ])->values()->all()];
    }

    /** Concept ongewijzigd opslaan, zoals op Opslaan klikken; geeft de nieuwe offerte. */
    protected function conceptOpslaan(TestResponse $response, User $gebruiker): Offerte
    {
        $token = $this->conceptToken($response);
        $inhoud = $this->inhoudVan(Concept::alsOfferte(session('offerteconcepten')[$token]));
        $nummer = $this->actingAs($gebruiker)->putJson(route('offertes.concept.opslaan', $token), $inhoud)
            ->assertOk()->json('nummer');

        return Offerte::where('nummer', $nummer)->firstOrFail();
    }
}
