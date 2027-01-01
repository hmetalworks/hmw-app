<?php

namespace App\Models;

use App\Enums\Aanhef;
use App\Enums\FactuurVia;
use App\Enums\RelatieSoort;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['klantnummer', 'soort', 'is_klant', 'is_leverancier', 'is_prospect', 'naam', 'statutaire_naam',
    'aanhef', 'voornaam', 'tussenvoegsel', 'achternaam',
    'straat', 'huisnummer', 'postcode', 'plaats', 'land',
    'factuuradres_apart', 'factuur_tav', 'factuur_straat', 'factuur_huisnummer', 'factuur_postcode',
    'factuur_plaats', 'factuur_land', 'factuur_via', 'factuur_email',
    'kvk_nummer', 'btw_nummer', 'iban', 'iban_tenaamstelling', 'bic', 'telefoon', 'mobiel', 'email', 'website',
    'betaaltermijn_dagen', 'betaaltermijn_inkoop_dagen', 'notitie', 'actief', 'gripp_id', 'informer_id', 'btw_verlegd'])]
class Relatie extends Model
{
    protected $table = 'relaties';

    protected function casts(): array
    {
        return [
            'klantnummer' => 'integer',
            'soort' => RelatieSoort::class,
            'aanhef' => Aanhef::class,
            'factuur_via' => FactuurVia::class,
            'is_klant' => 'boolean',
            'btw_verlegd' => 'boolean',
            'is_leverancier' => 'boolean',
            'is_prospect' => 'boolean',
            'factuuradres_apart' => 'boolean',
            'actief' => 'boolean',
            'betaaltermijn_dagen' => 'integer',
            'betaaltermijn_inkoop_dagen' => 'integer',
        ];
    }

    public function contactpersonen(): HasMany
    {
        return $this->hasMany(Contactpersoon::class);
    }

    public function offertes(): HasMany
    {
        return $this->hasMany(Offerte::class);
    }

    public function opdrachten(): HasMany
    {
        return $this->hasMany(Opdracht::class);
    }

    public function verkoopfacturen(): HasMany
    {
        return $this->hasMany(Verkoopfactuur::class);
    }

    public function inkoopfacturen(): HasMany
    {
        return $this->hasMany(Inkoopfactuur::class);
    }

    /** Uit Gripp gekomen. Sinds eind 2026 is de app leidend: wijzigen in de app, de sync overschrijft niets meer. */
    public function uitGripp(): bool
    {
        return $this->gripp_id !== null;
    }

    /** Zoeken op naam, klantnummer, plaats, e-mail of KvK. */
    public function scopeZoek(Builder $query, ?string $zoek): void
    {
        $zoek = trim((string) $zoek);
        if ($zoek === '') {
            return;
        }
        $query->where(function (Builder $q) use ($zoek) {
            if (ctype_digit($zoek)) {
                $q->orWhere('klantnummer', (int) $zoek)->orWhere('kvk_nummer', $zoek);
            }
            foreach (['naam', 'statutaire_naam', 'plaats', 'email'] as $veld) {
                $q->orWhere($veld, 'like', '%'.$zoek.'%');
            }
        });
    }

    /** "Konnetlaantje 32" */
    public function adresregel(): string
    {
        return trim(implode(' ', array_filter([$this->straat, $this->huisnummer])));
    }

    /** Klant / Leverancier / Prospect */
    public function soorten(): array
    {
        return array_keys(array_filter(['Klant' => $this->is_klant, 'Leverancier' => $this->is_leverancier, 'Prospect' => $this->is_prospect]));
    }

    public function scopeKlanten(Builder $query): void
    {
        $query->where('is_klant', true);
    }

    public function scopeLeveranciers(Builder $query): void
    {
        $query->where('is_leverancier', true);
    }

    /**
     * Het adres voor de factuur: het aparte factuuradres als dat er is, anders het gewone adres.
     *
     * @return array{tav: ?string, straat: ?string, huisnummer: ?string, postcode: ?string, plaats: ?string, land: string}
     */
    public function factuurAdres(): array
    {
        if ($this->factuuradres_apart) {
            return [
                'tav' => $this->factuur_tav,
                'straat' => $this->factuur_straat,
                'huisnummer' => $this->factuur_huisnummer,
                'postcode' => $this->factuur_postcode,
                'plaats' => $this->factuur_plaats,
                'land' => $this->factuur_land ?? $this->land,
            ];
        }

        return [
            'tav' => null,
            'straat' => $this->straat,
            'huisnummer' => $this->huisnummer,
            'postcode' => $this->postcode,
            'plaats' => $this->plaats,
            'land' => $this->land,
        ];
    }
}
