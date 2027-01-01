<?php

namespace App\Models;

use App\Enums\FacturerenOp;
use App\Offertes\HeeftGroepen;
use App\Offertes\Nummering;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\File;

/**
 * Stap 3: opdracht. Calculeren zoals een offerte (zelfde groepen, regels en rekenwerk). Geen statussen:
 * open, of gefactureerd en gearchiveerd.
 */
#[Fillable(['nummer', 'offerte_id', 'relatie_id', 'relatie_naam', 'contactpersoon_id', 'contactpersoon_naam', 'onderwerp',
    'klantreferentie', 'datum', 'leverdatum', 'leverdatum_in_app', 'montage_datum', 'montage_tijd', 'map', 'factureren_op', 'omschrijving', 'gearchiveerd_op', 'gripp_id'])]
// gereed_op / gereed_door alleen via OpdrachtGereedController (forceFill).
class Opdracht extends Model
{
    use HeeftGroepen;

    protected $table = 'opdrachten';

    protected static function booted(): void
    {
        static::created(function (Opdracht $opdracht) {
            if ($opdracht->nummer >= Nummering::START) {
                Nummering::onthoud($opdracht->nummer);
            }
        });
        static::deleted(fn (Opdracht $opdracht) => File::deleteDirectory($opdracht->pdfMap()));
    }

    protected function casts(): array
    {
        return [
            'nummer' => 'integer',
            'datum' => 'date',
            'leverdatum' => 'date',
            'leverdatum_in_app' => 'boolean',
            'montage_datum' => 'date',
            'factureren_op' => FacturerenOp::class,
            'gearchiveerd_op' => 'datetime',
            'gereed_op' => 'datetime',
        ];
    }

    /** Opdrachten uit de app; die uit Gripp (stap 3b) alleen inzien. */
    public function isBewerkbaar(): bool
    {
        return $this->gripp_id === null;
    }

    /** Stap 6a: geplande uren per werkweek. */
    public function planningen(): HasMany
    {
        return $this->hasMany(Planning::class)->orderBy('jaar')->orderBy('week');
    }

    /** Montage op een vaste dag, bijv. "wo 13-01-2027 08:00" (kort: "wo 13 08:00"). */
    public function montageTekst(bool $kort = false): ?string
    {
        if ($this->montage_datum === null) {
            return null;
        }
        $datum = $this->montage_datum->locale('nl')->isoFormat($kort ? 'dd D' : 'dd DD-MM-YYYY');

        return trim($datum.' '.($this->montage_tijd ?? ''));
    }

    /** Weeknummer voor de bon (Stefan, 27-12-2026): eerste geplande week; niet gepland → week van de leverdatum. */
    public function weeknummer(): ?int
    {
        $eerste = $this->planningen()->where('uren', '>', 0)->first();

        return $eerste?->week ?? $this->leverdatum?->isoWeek();
    }

    /** Stap 5c: gereed gemeld (afgemeld); de uren zijn dan goedgekeurd en liggen vast. */
    public function isGereed(): bool
    {
        return $this->gereed_op !== null;
    }

    public function gereedDoor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'gereed_door');
    }

    public function groepen(): HasMany
    {
        return $this->hasMany(Offertegroep::class)->orderBy('volgorde');
    }

    /** Map met de opdrachtbevestigingen zoals ze verstuurd zijn (storage, niet in git). */
    public function pdfMap(): string
    {
        return storage_path('app/private/opdrachten/'.$this->nummer);
    }

    public function verzendingen(): HasMany
    {
        return $this->hasMany(OfferteVerzending::class)->latest('id');
    }

    /** Stap 4: geklokte tijd op deze opdracht. */
    public function klokregels(): HasMany
    {
        return $this->hasMany(Klokregel::class)->orderByDesc('start');
    }

    /** Netto geklokte minuten (pauzes eraf), lopende klokken tot nu. */
    public function geklokteMinuten(): int
    {
        return $this->klokregels->sum(fn (Klokregel $k) => $k->minuten());
    }

    /** Uren die al in Gripp op deze opdracht zijn geschreven (vóór de app). */
    public function grippUren(): HasMany
    {
        return $this->hasMany(GrippUur::class);
    }

    public function grippUrenTotaal(): float
    {
        return round((float) $this->grippUren()->where('soort', 'uren')->sum('uren'), 2);
    }

    /** Waterjet-minuten die in Gripp zijn geschreven (op de regel Waterjet snijden). */
    public function grippWaterjetMinuten(): int
    {
        return (int) round((float) $this->grippUren()->where('soort', 'waterjet')->sum('uren'));
    }

    /** Stap 4b: waterjet-minuten op deze opdracht (alle klokregels). */
    public function waterjetMinuten(): int
    {
        return (int) Waterjettijd::whereIn('klokregel_id', $this->klokregels()->select('id'))->sum('minuten');
    }

    public function offerte(): BelongsTo
    {
        return $this->belongsTo(Offerte::class);
    }

    public function relatie(): BelongsTo
    {
        return $this->belongsTo(Relatie::class);
    }

    public function contactpersoon(): BelongsTo
    {
        return $this->belongsTo(Contactpersoon::class);
    }

    public function medewerkers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'opdracht_medewerker')->orderBy('name');
    }

    /** Link naar de map met tekeningen, als het een webadres is. */
    public function mapLink(): ?string
    {
        return $this->map && preg_match('#^https?://#i', $this->map) ? $this->map : null;
    }

    /** Tabbladen op Opdrachten (zoals Gripp): lopend, afgerond (gereed gemeld, nog niet gefactureerd), archief. */
    public const TABBLADEN = ['lopend' => 'Lopend', 'afgerond' => 'Afgerond', 'archief' => 'Archief', 'alle' => 'Alle'];

    public function scopeTabblad(Builder $query, string $tab): void
    {
        match ($tab) {
            'lopend' => $query->whereNull('gearchiveerd_op')->whereNull('gereed_op'),
            'afgerond' => $query->whereNull('gearchiveerd_op')->whereNotNull('gereed_op'),
            'archief' => $query->whereNotNull('gearchiveerd_op'),
            default => null,
        };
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
}
