{{-- Eén regel in de Gripp-indeling. Alleen-lezen tot je op "Bewerken" klikt. $r = Offerteregel::voorScherm() of leeg (sjabloon). --}}
@use('App\Support\Bedrag')
@use('App\Offertes\Berekening')
@php
    $r ??= ['id' => null, 'kopie_van' => null, 'product_nummer' => null, 'product_naam' => null, 'omschrijving' => null,
        'aantal' => '1', 'eenheid' => 'stuks', 'verkoop' => 0, 'inkoop' => 0, 'korting' => '0', 'btw' => 21];
    $totaal = Berekening::regelTotaal(['aantal' => $r['aantal'], 'verkoopprijs_cent' => $r['verkoop'], 'korting_procent' => $r['korting']]);
    $inkoop = (int) round((float) $r['aantal'] * $r['inkoop']);
    $geld = fn (int $c) => number_format($c / 100, 2, ',', '');
@endphp
<div class="rij @if ((float) $r['aantal'] == 0.0) leeg @endif" data-regel data-id="{{ $r['id'] }}" data-kopie="{{ $r['kopie_van'] }}"
     data-product="{{ $r['product_nummer'] }}" data-btw="{{ $r['btw'] }}">
    <div class="c-tekst">
        <div class="rij-naam"><span data-naam>{{ $r['product_naam'] ?? 'Vrije regel' }}</span>@if ($r['product_nummer']) <span class="zacht" data-nummer>({{ $r['product_nummer'] }})</span>@endif</div>
        <textarea name="omschrijving" rows="1" class="stil" readonly placeholder="Omschrijving…" aria-label="Omschrijving">{{ $r['omschrijving'] }}</textarea>
    </div>
    <div class="c-aantal"><input type="text" name="aantal" inputmode="decimal" class="stil getal" readonly aria-label="Aantal" value="{{ Bedrag::invoer($r['aantal']) }}"></div>
    <div class="c-eenheid">
        <select name="eenheid" class="stil" disabled aria-label="Eenheid">
            @foreach (collect($eenheden)->push($r['eenheid'])->filter()->unique() as $e)
                <option value="{{ $e }}" @selected($e === $r['eenheid'])>{{ $e }}</option>
            @endforeach
        </select>
    </div>
    <div class="c-prijs">
        <input type="text" name="verkoop" inputmode="decimal" class="stil getal" readonly aria-label="Prijs per eenheid" value="{{ $geld($r['verkoop']) }}">
        <label class="ink">Ink: <input type="text" name="inkoop" inputmode="decimal" class="stil getal" readonly aria-label="Inkoopprijs" value="{{ $geld($r['inkoop']) }}"></label>
        <label class="factor" @if ($r['inkoop'] <= 0) hidden @endif>× <input type="text" data-factor inputmode="decimal" class="stil getal" readonly aria-label="Factor (prijs = inkoop × factor)" title="Factor: prijs = inkoop × factor"
            value="{{ $r['inkoop'] > 0 ? \App\Support\Bedrag::invoer($r['verkoop'] / $r['inkoop'], 2) : '' }}"></label>
    </div>
    <div class="c-korting"><input type="text" name="korting" inputmode="decimal" class="stil getal" readonly aria-label="Korting in procent" value="{{ Bedrag::invoer($r['korting'], 2) }}"><span>%</span></div>
    <div class="c-totaal">
        <strong data-regel-totaal>{{ Bedrag::tekst($totaal) }}</strong>
        <div class="klein zacht marge" data-marge>@if ($r['inkoop'] !== 0)Inkoop: {{ Bedrag::tekst($inkoop) }}<br>Marge: {{ Bedrag::tekst($totaal - $inkoop) }}@endif</div>
    </div>
    <div class="c-acties">
        <button type="button" class="icoon" data-dupliceer-regel title="Regel dupliceren" aria-label="Regel dupliceren">⧉</button>
        <button type="button" class="icoon" data-verwijder-regel title="Regel verwijderen" aria-label="Regel verwijderen">🗑</button>
    </div>
</div>
