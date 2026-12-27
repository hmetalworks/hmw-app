<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Stap 6a: geplande uren van een opdracht in één werkweek (ISO-week). */
#[Fillable(['opdracht_id', 'jaar', 'week', 'uren'])]
class Planning extends Model
{
    protected $table = 'planningen';

    protected function casts(): array
    {
        return ['jaar' => 'integer', 'week' => 'integer', 'uren' => 'float'];
    }

    public function opdracht(): BelongsTo
    {
        return $this->belongsTo(Opdracht::class);
    }

    /** Sleutel zoals "2027-01" (ISO-weekjaar en week). */
    public static function sleutel(\DateTimeInterface $dag): string
    {
        $d = CarbonImmutable::instance($dag);

        return sprintf('%04d-%02d', $d->isoWeekYear(), $d->isoWeek());
    }

    public function maandag(): CarbonImmutable
    {
        return CarbonImmutable::now()->setISODate($this->jaar, $this->week)->startOfDay();
    }
}
