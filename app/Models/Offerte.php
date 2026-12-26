<?php

namespace App\Models;

use App\Enums\OfferteStatus;
use App\Offertes\Berekening;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nummer', 'relatie_id', 'relatie_naam', 'contactpersoon_id', 'contactpersoon_naam', 'onderwerp',
    'klantreferentie', 'datum', 'geldig_dagen', 'status', 'omschrijving',
    'gripp_totaal_excl_cent', 'gripp_totaal_incl_cent', 'gripp_status', 'gripp_id'])]
class Offerte extends Model
{
    /** Elk uitgegeven app-nummer onthouden, zodat het na verwijderen niet terugkomt. */
    protected static function booted(): void
    {
        static::created(function (Offerte $offerte) {
            if ($offerte->nummer >= \App\Offertes\Nummering::START) {
                \App\Offertes\Nummering::onthoud($offerte->nummer);
            }
        });
        // Verwijderd: ook de verstuurde PDF's weg.
        static::deleted(fn (Offerte $offerte) => \Illuminate\Support\Facades\File::deleteDirectory($offerte->pdfMap()));
    }

    protected $table = 'offertes';

    protected function casts(): array
    {
        return [
            'nummer' => 'integer',
            'datum' => 'date',
            'geldig_dagen' => 'integer',
            'status' => OfferteStatus::class,
            'gripp_totaal_excl_cent' => 'integer',
            'gripp_totaal_incl_cent' => 'integer',
        ];
    }

    /** Alleen offertes die in de app zijn gemaakt; Gripp-offertes worden elke nacht overschreven. */
    public function isBewerkbaar(): bool
    {
        return $this->gripp_id === null;
    }

    public function groepen(): HasMany
    {
        return $this->hasMany(Offertegroep::class)->orderBy('volgorde');
    }

    /** Map met de PDF's zoals ze verstuurd zijn (storage, niet in git). */
    public function pdfMap(): string
    {
        return storage_path('app/private/offertes/'.$this->nummer);
    }

    public function verzendingen(): HasMany
    {
        return $this->hasMany(OfferteVerzending::class)->latest('id');
    }

    public function relatie(): BelongsTo
    {
        return $this->belongsTo(Relatie::class);
    }

    public function contactpersoon(): BelongsTo
    {
        return $this->belongsTo(Contactpersoon::class);
    }

    public function scopeZoek(Builder $query, ?string $zoek): void
    {
        $zoek = trim((string) $zoek);
        if ($zoek === '') {
            return;
        }

        $query->where(function (Builder $q) use ($zoek) {
            if (ctype_digit($zoek)) {
                $q->orWhere('nummer', (int) $zoek);
            }
            foreach (['onderwerp', 'relatie_naam', 'klantreferentie', 'contactpersoon_naam'] as $veld) {
                $q->orWhere($veld, 'like', '%'.$zoek.'%');
            }
        });
    }

    /** @return list<array> regels van de groepen die meetellen (geen opties) */
    public function telbareRegels(bool $metOpties = false): array
    {
        return $this->groepen->reject(fn (Offertegroep $g) => $g->is_optie && ! $metOpties)
            ->flatMap(fn (Offertegroep $g) => $g->regels->map->rekenwaarden())
            ->values()->all();
    }

    /**
     * Totalen zonder opties; met $metOpties alle groepen (zoals Gripp, dat geen opties kent).
     *
     * @return array{excl: int, btw: int, incl: int}
     */
    public function totalen(bool $metOpties = false): array
    {
        $regels = $this->telbareRegels($metOpties);
        $excl = Berekening::prijs($regels);
        $btw = Berekening::btw($regels);

        return ['excl' => $excl, 'btw' => $btw, 'incl' => $excl + $btw];
    }

    /** Klopt het met de totalen die Gripp gaf (alle groepen, ook opties)? (null = geen Gripp-totaal) */
    public function gelijkAanGripp(): ?bool
    {
        if ($this->gripp_totaal_excl_cent === null) {
            return null;
        }
        $t = $this->totalen(metOpties: true);

        return $t['excl'] === $this->gripp_totaal_excl_cent
            && ($this->gripp_totaal_incl_cent === null || $t['incl'] === $this->gripp_totaal_incl_cent);
    }
}
