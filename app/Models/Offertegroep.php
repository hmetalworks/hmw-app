<?php

namespace App\Models;

use App\Offertes\Berekening;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['offerte_id', 'opdracht_id', 'volgorde', 'naam', 'omschrijving', 'aantal', 'is_optie', 'regels_tonen', 'pakket_nummer', 'gripp_id'])]
class Offertegroep extends Model
{
    protected $table = 'offertegroepen';

    protected function casts(): array
    {
        return [
            'volgorde' => 'integer',
            'aantal' => 'decimal:12',
            'is_optie' => 'boolean',
            'regels_tonen' => 'boolean',
            'pakket_nummer' => 'integer',
        ];
    }

    /** "Optie: trolley gelast", "Optioneel …" → optie. */
    public static function isOptieNaam(?string $naam): bool
    {
        return $naam !== null && str_starts_with(mb_strtolower(ltrim($naam)), 'optie');
    }

    public function offerte(): BelongsTo
    {
        return $this->belongsTo(Offerte::class);
    }

    public function opdracht(): BelongsTo
    {
        return $this->belongsTo(Opdracht::class);
    }

    public function regels(): HasMany
    {
        return $this->hasMany(Offerteregel::class)->orderBy('volgorde');
    }

    /** A, B, C … Z, AA … */
    public function letter(int $index): string
    {
        $letter = '';
        $index++;
        while ($index > 0) {
            $rest = ($index - 1) % 26;
            $letter = chr(65 + $rest).$letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    /** @return array<string, mixed> zie Berekening::opbrengst */
    public function opbrengst(): array
    {
        return Berekening::opbrengst($this->regels->map->rekenwaarden()->all(), Instelling::kostprijsPerUur(),
            Instelling::doelPerUur(), Instelling::MINIMUM_UREN_VOOR_METER);
    }
}
