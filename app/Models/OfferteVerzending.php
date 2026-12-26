<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['offerte_id', 'opdracht_id', 'user_id', 'verzonden_door', 'aan', 'cc', 'onderwerp', 'tekst', 'taal', 'pdf_pad', 'test'])]
class OfferteVerzending extends Model
{
    protected $table = 'offerte_verzendingen';

    protected function casts(): array
    {
        return ['test' => 'boolean'];
    }

    public function offerte(): BelongsTo
    {
        return $this->belongsTo(Offerte::class);
    }

    public function opdracht(): BelongsTo
    {
        return $this->belongsTo(Opdracht::class);
    }
}
