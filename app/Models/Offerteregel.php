<?php

namespace App\Models;

use App\Offertes\Berekening;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['offertegroep_id', 'volgorde', 'product_id', 'product_nummer', 'product_naam', 'omschrijving', 'aantal',
    'eenheid', 'verkoopprijs_cent', 'inkoopprijs_cent', 'korting_procent', 'btw_procent', 'gripp_id'])]
class Offerteregel extends Model
{
    protected $table = 'offerteregels';

    protected function casts(): array
    {
        return [
            'volgorde' => 'integer',
            'aantal' => 'decimal:12',
            'korting_procent' => 'decimal:2',
            'verkoopprijs_cent' => 'integer',
            'inkoopprijs_cent' => 'integer',
            'btw_procent' => 'integer',
        ];
    }

    public function groep(): BelongsTo
    {
        return $this->belongsTo(Offertegroep::class, 'offertegroep_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function rekenwaarden(): array
    {
        return [
            'aantal' => (string) $this->aantal,
            'verkoopprijs_cent' => $this->verkoopprijs_cent,
            'inkoopprijs_cent' => $this->inkoopprijs_cent,
            'korting_procent' => (string) $this->korting_procent,
            'btw_procent' => $this->btw_procent,
            'eenheid' => $this->eenheid,
            'arbeid' => $this->isArbeid(),
        ];
    }

    /**
     * Arbeidsregel: eenheid uur en product "Arbeid…" (of een vrije regel zonder product).
     * Oude offertes hebben ook andere producten met eenheid "uur" (bijv. "Stalen pui"); die tellen niet.
     */
    public function isArbeid(): bool
    {
        return mb_strtolower((string) $this->eenheid) === 'uur'
            && ($this->product_naam === null || str_starts_with(mb_strtolower($this->product_naam), 'arbeid'));
    }

    public function totaalCent(): int
    {
        return Berekening::regelTotaal($this->rekenwaarden());
    }

    /** Leeg: aantal 0, of geen verkoop- en inkoopprijs (zoals "Correctie definitieve prijs" op 0). */
    public function isLeeg(): bool
    {
        return (float) $this->aantal == 0.0 || ($this->verkoopprijs_cent === 0 && $this->inkoopprijs_cent === 0);
    }

    /** Voor het bewerkscherm (en als sjabloon voor nieuwe regels in de browser). */
    public function voorScherm(): array
    {
        return [
            'id' => $this->id,
            'kopie_van' => null,
            'product_nummer' => $this->product_nummer,
            'product_naam' => $this->product_naam,
            'omschrijving' => $this->omschrijving,
            'aantal' => (string) $this->aantal,
            'eenheid' => $this->eenheid,
            'verkoop' => $this->verkoopprijs_cent,
            'inkoop' => $this->inkoopprijs_cent,
            'korting' => (string) $this->korting_procent,
            'btw' => $this->btw_procent,
        ];
    }

    /** Aantal leesbaar: 12 · 93,2 · 39,67 (max 2 decimalen op het scherm). */
    public function aantalTekst(): string
    {
        return \App\Support\Bedrag::getal((string) $this->aantal);
    }
}
