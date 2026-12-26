<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['soort', 'materiaal', 'groep', 'omschrijving', 'dimensies', 'dikte_mm', 'prijs', 'datum', 'leverancier', 'ordernummer'])]
class Materiaalprijs extends Model
{
    protected $table = 'materiaalprijzen';

    protected function casts(): array
    {
        return ['datum' => 'date', 'dikte_mm' => 'float', 'prijs' => 'float'];
    }

    /** "€ 3,22" of "€ 2,4798": minstens 2 decimalen, meer alleen als ze er zijn (zoals in de Excel). */
    public function prijsTekst(): string
    {
        $tekst = rtrim(number_format($this->prijs, 4, ',', '.'), '0');
        [$heel, $deel] = explode(',', $tekst);

        return '€ '.$heel.','.str_pad($deel, 2, '0');
    }

    public static function dikteTekst(?float $dikte): string
    {
        return $dikte === null ? 'dikte onbekend' : rtrim(rtrim(number_format($dikte, 2, ',', ''), '0'), ',').' mm';
    }

    /** Link die de orderbevestiging in SharePoint zoekt (het ordernummer staat in de bestandsnaam). */
    public function orderLink(): ?string
    {
        $basis = config('services.sharepoint.zoeken');

        return $this->ordernummer && $basis ? $basis.rawurlencode('"'.$this->ordernummer.'"') : null;
    }

    /** Label: "> 1 jaar" (oud) of "nieuw" (laatste 30 dagen). */
    public function leeftijd(): ?string
    {
        return match (true) {
            $this->datum === null => null,
            $this->datum->lt(now()->subYear()->startOfDay()) => 'oud',
            $this->datum->gte(now()->subDays(30)->startOfDay()) => 'nieuw',
            default => null,
        };
    }
}
