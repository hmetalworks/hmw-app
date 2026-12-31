{{-- Groep van een offerte uit de app, Gripp-indeling. $g: groep (of null = sjabloon), letter, opbrengst; $open. --}}
@use('App\Support\Bedrag')
@use('App\Models\Instelling')
@php
    $groep = $g['groep'] ?? null;
    $o = $g['opbrengst'] ?? null;
@endphp
<details class="groep" data-groep data-id="{{ $groep?->id }}" data-pakket="{{ $groep?->pakket_nummer }}" @if ($groep?->is_optie) data-optie @endif @if ($open ?? true) open @endif
         @if ($groep) id="groep-{{ $groep->id }}" @endif>
    <summary>
        <span class="pijl" aria-hidden="true"></span>
        <span class="letter" data-letter>{{ $g['letter'] ?? '' }}</span>
        <div class="groepnaam">
            <input type="text" name="naam" class="stil naam" readonly placeholder="Naam van de groep" aria-label="Naam van de groep" value="{{ $groep?->naam }}">
            <div class="zacht klein">
                @if ($groep?->pakket_nummer) Pakket {{ $groep->pakket_nummer }} · @endif
                <span data-uren>{{ $o ? Bedrag::getal($o['uren']) : '0' }}</span> werkuren
                <span class="optie" data-optie-label @if (! $groep?->is_optie) hidden @endif>Optie</span>
            </div>
        </div>
        <div class="groepaantal">
            <button type="button" class="pm" data-min aria-label="Aantal min 1">−</button>
            <input type="text" name="aantal" inputmode="decimal" class="stil getal" readonly aria-label="Aantal van de groep" value="{{ Bedrag::invoer($groep?->aantal ?? '1') }}">
            <button type="button" class="pm" data-plus aria-label="Aantal plus 1">+</button>
            <span class="zacht klein">stuks</span>
        </div>
        <div class="cijfers">
            <div><div class="klein zacht">Prijs</div><strong data-groep-prijs>{{ Bedrag::tekst($o['prijs'] ?? 0) }}</strong></div>
            @if ($o)
                <div class="intern alleen-lezen"><div class="klein zacht">Over</div>{{ Bedrag::tekst($o['over']) }}</div>
                <div class="intern alleen-lezen"><div class="klein zacht">Winst</div><span @class(['negatief' => $o['winst'] < 0])>{{ Bedrag::tekst($o['winst']) }}</span></div>
                @if ($o['per_uur'] !== null)
                    <div class="intern alleen-lezen"><div class="klein zacht">Per werkuur</div><strong class="nowrap"><span class="bol {{ Instelling::kleur($o['per_uur']) }}"></span> {{ Bedrag::heleEuros($o['per_uur']) }}</strong></div>
                @endif
            @endif
        </div>
        <div class="groepknoppen">
            <button type="button" class="icoon" data-dupliceer-groep title="Groep dupliceren" aria-label="Groep dupliceren">⧉</button>
            <button type="button" class="icoon" data-verwijder-groep title="Groep verwijderen" aria-label="Groep verwijderen">🗑</button>
        </div>
    </summary>
    <div class="groepomschrijving">
        <textarea name="omschrijving" rows="1" class="stil" readonly placeholder="Omschrijving voor de klant…" aria-label="Omschrijving voor de klant">{{ $groep?->omschrijving }}</textarea>
        <label class="optievink alleen-bewerken"><input type="checkbox" name="is_optie" @checked($groep?->is_optie)> Optie (telt niet mee in het totaal)</label>
        <label class="optievink alleen-bewerken"><input type="checkbox" name="regels_tonen" @checked($groep?->regels_tonen)> Regels tonen aan klant</label>
    </div>
    <div class="kolomkop">
        <span>Product</span><span class="r">Aantal</span><span></span><span class="r">Prijs p.e.</span><span class="r">Korting</span><span class="r">Subtotaal</span><span></span>
    </div>
    <div class="regellijst">
        @foreach ($groep?->regels ?? [] as $regel)
            @include('offertes.rij', ['r' => $regel->voorScherm()])
        @endforeach
    </div>
    <div class="regelknoppen alleen-bewerken">
        <select data-productkeuze aria-label="Product">
            <option value="">Product kiezen…</option>
            @foreach ($bewerkbaar['producten'] as $i => $p)
                <option value="{{ $i }}">{{ $p['product_naam'] }} ({{ $p['product_nummer'] }})</option>
            @endforeach
        </select>
        <button type="button" class="knop klein licht" data-product-toevoegen>+ Product</button>
        <button type="button" class="knop klein licht" data-vrije-regel>+ Vrije regel</button>
    </div>
</details>
