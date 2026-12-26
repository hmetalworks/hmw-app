@use('App\Support\Bedrag')
@use('App\Models\Instelling')
@php
    $opties = $groepen->filter(fn ($g) => $g['groep']->is_optie);
    $eenheden = $bewerkbaar['eenheden'] ?? [];
    $concept ??= null;
@endphp
@extends('layouts.app')
@section('titel', $concept ? $concept['titel'] : 'Offerte '.$offerte->nummer)
@section('mainklasse', 'vol')
@section('inhoud')
<div class="kruimel"><a href="{{ route('offertes.index') }}">Offertes</a> /
    @if ($concept)
        <strong>{{ $concept['titel'] }}</strong> · <span class="nognummer">nummer bij opslaan</span> · {{ $offerte->datum->format('j-n-Y') }}
    @else
        {{ $offerte->nummer }} · {{ mb_strtolower($offerte->status->label()) }} {{ $offerte->datum->format('j-n-Y') }}
    @endif
</div>

<div class="offertekop">
    <div>
        <h1>{{ $offerte->onderwerp }}</h1>
        <p class="zacht">
            {{ $offerte->relatie_naam ?? 'Geen relatie' }}
            @if ($offerte->contactpersoon_naam) · t.a.v. {{ $offerte->contactpersoon_naam }} @endif
            @if ($offerte->klantreferentie) · referentie {{ $offerte->klantreferentie }} @endif
        </p>
    </div>
    <div class="knoppen">
        @if ($bewerkbaar)
            <button type="button" class="knop klein licht alleen-bewerken" data-annuleren>Annuleren</button>
            <button type="button" class="knop klein alleen-bewerken" data-opslaan>Opslaan</button>
            @unless ($concept)
            <a class="knop klein licht alleen-lezen" href="{{ route('offertes.edit', $offerte->nummer) }}" title="Klant, contactpersoon, onderwerp, referentie, datum">Gegevens</a>
            <button type="button" class="knop klein alleen-lezen" data-bewerken>Bewerken</button>
            @endunless
        @endif
        @unless ($concept)
        <form method="post" action="{{ route('offertes.dupliceren', $offerte->nummer) }}" class="alleen-lezen" style="margin:0">
            @csrf
            <button type="submit" class="knop klein licht" title="Kopie als nieuwe offerte met nieuw nummer; deze offerte blijft zoals hij is">Dupliceren</button>
        </form>
        <a class="knop klein licht alleen-lezen" href="{{ route('offertes.pdf', $offerte->nummer) }}" target="_blank" rel="noopener">PDF bekijken</a>
        @if ($bewerkbaar)
            <a class="knop klein licht alleen-lezen" href="{{ route('offertes.versturen', $offerte->nummer) }}">Versturen per mail</a>
        @endif
        <button type="button" class="knop klein alleen-lezen" disabled title="Komt in stap 3">Akkoord → opdracht</button>
        @endunless
    </div>
</div>

@if ($gelijkAanGripp === true)
    <p class="gripp goed">✓ Gelijk aan Gripp, tot op de cent{{ $opties->isNotEmpty() ? ' (Gripp telt de opties mee)' : '' }}.</p>
@elseif ($gelijkAanGripp === false)
    <p class="gripp fout-blok">Let op: Gripp gaf {{ Bedrag::tekst($offerte->gripp_totaal_excl_cent) }} excl. btw, de app rekent {{ Bedrag::tekst($offerte->totalen(metOpties: true)['excl']) }} (alle groepen, ook opties).</p>
@endif

<div class="gripp fout-blok" id="fouten" hidden></div>

<div class="tweekoloms">
    <div class="links">
        <div class="groepenkop">
            <h2>Groepen</h2>
            <div class="knoppen">
                <button type="button" class="knop klein licht" data-alles="dicht">Alles inklappen</button>
                <button type="button" class="knop klein licht" data-alles="open">Alles uitklappen</button>
            </div>
        </div>

        <div id="groepen">
        @forelse ($groepen as $i => $g)
            @if ($bewerkbaar)
                @include('offertes.groep-bewerken', ['g' => $g, 'open' => true])
            @else
            @php
                $groep = $g['groep'];
                $o = $g['opbrengst'];
                $zichtbaar = $groep->regels->reject->isLeeg();
                $leeg = $groep->regels->filter->isLeeg();
            @endphp
            <details class="groep" id="groep-{{ $groep->id }}" data-groep="{{ $groep->id }}" @if ($groep->is_optie) data-optie @endif @if ($i === 0) open @endif>
                <summary>
                    <span class="pijl" aria-hidden="true"></span>
                    <span class="letter">{{ $g['letter'] }}</span>
                    <div class="groepnaam">
                        <div class="naam">{{ $groep->naam ?? 'Groep '.$g['letter'] }}</div>
                        <div class="zacht klein">
                            @if ($groep->pakket_nummer) Pakket {{ $groep->pakket_nummer }} · @endif
                            aantal {{ Bedrag::getal((string) $groep->aantal) }} · {{ Bedrag::getal($o['uren']) }} werkuren
                            @if ($groep->is_optie) <span class="optie">Optie</span> @endif
                        </div>
                    </div>
                    <div class="cijfers">
                        <div><div class="klein zacht">Prijs</div><strong data-groep-prijs>{{ Bedrag::tekst($o['prijs']) }}</strong></div>
                        <div class="intern"><div class="klein zacht">Over</div>{{ Bedrag::tekst($o['over']) }}</div>
                        <div class="intern"><div class="klein zacht">Winst</div><span @class(['negatief' => $o['winst'] < 0])>{{ Bedrag::tekst($o['winst']) }}</span></div>
                        @if ($o['per_uur'] !== null)
                            <div class="intern"><div class="klein zacht">Per werkuur</div><strong class="nowrap"><span class="bol {{ Instelling::kleur($o['per_uur']) }}"></span> {{ Bedrag::heleEuros($o['per_uur']) }}</strong></div>
                        @endif
                    </div>
                </summary>
                @if ($groep->omschrijving)
                    <div class="groepomschrijving">{{ $groep->omschrijving }}</div>
                @endif
                <div class="tabel-scroll">
                <table class="regels">
                    <thead><tr><th>Regel</th><th>Omschrijving</th><th class="getal">Aantal</th><th class="getal intern">Inkoop</th><th class="getal">Verkoop</th><th class="getal">Korting</th><th class="getal">Totaal</th></tr></thead>
                    <tbody>
                    @foreach ($zichtbaar as $regel)
                        @include('offertes.regel', ['regel' => $regel])
                    @endforeach
                    </tbody>
                    @if ($leeg->isNotEmpty())
                        <tbody class="lege-regels" hidden>
                        @foreach ($leeg as $regel)
                            @include('offertes.regel', ['regel' => $regel])
                        @endforeach
                        </tbody>
                        <tbody>
                            <tr><td colspan="7" class="zacht klein">
                                ▸ {{ $leeg->count() }} lege {{ $leeg->count() === 1 ? 'regel' : 'regels' }} verborgen
                                ({{ $leeg->map(fn ($r) => mb_strtolower($r->product_naam ?? 'regel'))->unique()->implode(', ') }}) ·
                                <button type="button" class="linkknop" data-lege-regels>tonen</button>
                            </td></tr>
                        </tbody>
                    @endif
                </table>
                </div>
            </details>
            @endif
        @empty
            <p class="zacht" data-geen-groepen>Deze offerte heeft nog geen groepen.</p>
        @endforelse
        </div>

        @if ($bewerkbaar)
            <div class="groepform alleen-bewerken">
                <input type="text" data-nieuwe-groep-naam placeholder="Naam van de nieuwe groep" aria-label="Naam van de nieuwe groep">
                <select data-nieuwe-groep-pakket aria-label="Pakket">
                    @foreach ($bewerkbaar['pakketten'] as $i => $p)
                        <option value="{{ $i }}" @selected($p['nummer'] === \App\Http\Controllers\OfferteMakenController::BASISPAKKET)>Pakket {{ $p['nummer'] }} – {{ $p['naam'] }}</option>
                    @endforeach
                </select>
                <button type="button" class="knop klein" data-groep-toevoegen>+ Groep</button>
            </div>
            <p class="zacht klein alleen-lezen">Klik op <strong>Bewerken</strong> om groepen en regels aan te passen.</p>
            <div class="opslaanbalk alleen-bewerken">
                <span class="zacht klein" data-status>Bewerken: niets wordt bewaard tot je op Opslaan klikt.</span>
                <button type="button" class="knop klein licht" data-annuleren>Annuleren</button>
                <button type="button" class="knop klein" data-opslaan>Opslaan</button>
            </div>
            <template id="sjabloon-groep">@include('offertes.groep-bewerken', ['g' => null, 'open' => true])</template>
            <template id="sjabloon-rij">@include('offertes.rij', ['r' => null, 'eenheden' => $bewerkbaar['eenheden']])</template>
            @php
                $voorBrowser = ['producten' => $bewerkbaar['producten'], 'pakketten' => $bewerkbaar['pakketten'],
                    'opslaan' => $concept ? $concept['opslaan'] : route('offertes.inhoud.update', $offerte->nummer),
                    'terug' => $concept ? $concept['annuleren'] : route('offertes.show', $offerte->nummer),
                    'concept' => (bool) $concept];
            @endphp
            <script type="application/json" id="bewerkgegevens">{!! json_encode($voorBrowser, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
        @else
            <p class="zacht klein">Offerte uit Gripp: alleen inzien. Wil je ermee verder? Klik op <strong>Dupliceren</strong>: dan wordt het een nieuwe offerte in de app.</p>
        @endif
    </div>

    <div class="rechts">
        <section class="kaart klein-kaart">
            <div class="regel"><span class="zacht">Totaal excl. btw{{ $opties->isNotEmpty() ? ' (zonder opties)' : '' }}</span><strong data-totaal-excl>{{ Bedrag::tekst($totalen['excl']) }}</strong></div>
            <div class="regel"><span class="zacht">Btw</span><span data-totaal-btw>{{ Bedrag::tekst($totalen['btw']) }}</span></div>
            <div class="regel"><strong>Totaal incl. btw</strong><strong data-totaal-incl>{{ Bedrag::tekst($totalen['incl']) }}</strong></div>
            @foreach ($opties as $g)
                <div class="regel optietekst"><span>{{ \App\Models\Offertegroep::isOptieNaam($g['groep']->naam) ? $g['groep']->naam : 'Optie '.$g['letter'].': '.$g['groep']->naam }}</span><span>{{ Bedrag::tekst($g['opbrengst']['prijs']) }}</span></div>
            @endforeach
        </section>

        @if (! $concept && $offerte->exists && $offerte->verzendingen->isNotEmpty())
            <section class="kaart klein-kaart">
                <h2 style="margin-top:0">Verstuurd</h2>
                @foreach ($offerte->verzendingen as $v)
                    <div class="regel" style="display:block">
                        <a href="{{ route('offertes.verstuurd', [$offerte->nummer, $v->id]) }}" target="_blank" rel="noopener">{{ $v->created_at->format('d-m-Y H:i') }}</a>
                        <span class="zacht klein">· {{ $v->verzonden_door }}</span>
                        @if ($v->test) <span class="label">test</span> @endif
                        <div class="zacht klein">aan {{ $v->aan }}@if ($v->cc), cc {{ $v->cc }}@endif</div>
                    </div>
                @endforeach
            </section>
        @endif

        {{-- Standaard dicht: klanten die meekijken zien geen marge. Open/dicht wordt per computer onthouden. --}}
        <details class="kaart klein-kaart opbrengst" id="opbrengst">
            <summary><span class="pijl" aria-hidden="true"></span> Wat levert het op?</summary>
            <div class="klein zacht">Hele offerte{{ $opties->isNotEmpty() ? ' (zonder opties)' : '' }}</div>
            @include('offertes.balk', ['opbrengst' => $totaal])
            @foreach ($groepen as $g)
                <div class="opbrengstregel">
                    <span class="letter klein-letter">{{ $g['letter'] }}</span>
                    <div class="groepnaam">
                        <div>{{ Bedrag::getal((string) $g['groep']->aantal) }} {{ (float) $g['groep']->aantal == 1.0 ? 'stuk' : 'stuks' }}@if ($g['groep']->is_optie) · optie @endif</div>
                        <div class="zacht klein">{{ Bedrag::tekst($g['opbrengst']['prijs']) }} · winst <span @class(['negatief' => $g['opbrengst']['winst'] < 0])>{{ Bedrag::tekst($g['opbrengst']['winst']) }}</span></div>
                    </div>
                    @if ($g['opbrengst']['per_uur'] !== null)<strong class="nowrap"><span class="bol {{ Instelling::kleur($g['opbrengst']['per_uur']) }}"></span> {{ Bedrag::heleEuros($g['opbrengst']['per_uur']).'/u' }}</strong>@endif
                </div>
            @endforeach
            <div class="som">
                @foreach ($opties as $g)
                    <div class="regel optieregel"><span>Optie {{ $g['letter'] }} telt niet mee</span><span>{{ Bedrag::tekst($g['opbrengst']['prijs']) }}</span></div>
                @endforeach
                <div class="regel"><span class="zacht">Totaal offerte{{ $opties->isNotEmpty() ? ' (zonder opties)' : '' }}</span><strong>{{ Bedrag::tekst($totaal['prijs']) }}</strong></div>
                <div class="regel"><span class="zacht">Materiaal, inkoop, waterjet</span><span>− {{ Bedrag::tekst($totaal['kosten']) }}</span></div>
                <div class="regel"><span>Over voor loon + winst</span><span>{{ Bedrag::tekst($totaal['over']) }}</span></div>
                <div class="regel"><span class="zacht">Loonkosten {{ Bedrag::getal($totaal['uren']) }} u × {{ Bedrag::tekst(Instelling::kostprijsPerUur()) }}</span><span>− {{ Bedrag::tekst($totaal['loonkosten']) }}</span></div>
                <div class="regel"><strong>Winst</strong><strong @class(['negatief' => $totaal['winst'] < 0])>{{ Bedrag::tekst($totaal['winst']) }}</strong></div>
            </div>
            <p class="zacht klein">Score = (prijs − materiaal, inkoop/uitbesteed, waterjet) ÷ arbeidsuren. Kleuren: rood onder {{ Bedrag::heleEuros(Instelling::meter()['oranje']) }}, oranje tot {{ Bedrag::heleEuros(Instelling::meter()['groen']) }}, groen tot {{ Bedrag::heleEuros(Instelling::meter()['donkergroen']) }}, daarboven donkergroen. Aan te passen bij <a href="{{ route('instellingen.index') }}">Instellingen</a>.</p>
        </details>

        @if ($offerte->omschrijving)
            <section class="kaart klein-kaart"><h2>Omschrijving</h2><div class="voorgevormd">{{ $offerte->omschrijving }}</div></section>
        @endif
    </div>
</div>
@endsection

@if ($bewerkbaar)
    @include('offertes.bewerken')
@endif

@push('stijl')
<style>
    .kruimel { font-size: 13px; color: var(--zacht); margin-bottom: .75rem; }
    .nognummer { display: inline-block; padding: 0 8px; border-radius: 999px; background: #fef3c7; color: #92400e; font-weight: 600; }
    .offertekop { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; align-items: flex-start; }
    .offertekop h1 { margin: 0; font-size: 26px; }
    .offertekop p { margin: 4px 0 0; }
    .knoppen { display: flex; gap: 8px; flex-wrap: wrap; }
    .knop[disabled] { opacity: .5; cursor: not-allowed; }
    .gripp { font-size: 13px; padding: .4rem .7rem; border-radius: 6px; display: inline-block; }
    .gripp.goed { background: #dcfce7; color: #166534; }
    .fout-blok { background: #fee2e2; color: #991b1b; }
    .tweekoloms { display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-start; margin-top: 18px; }
    .links { flex: 999 1 560px; min-width: 0; display: flex; flex-direction: column; gap: 12px; }
    .rechts { flex: 1 1 300px; min-width: 280px; display: flex; flex-direction: column; gap: 14px; }
    .groepenkop { display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; }
    .groepenkop h2 { margin: 0; font-size: 16px; }
    details.groep { background: #fff; border: 1px solid var(--rand); border-radius: 10px; overflow: hidden; }
    details.groep > summary { list-style: none; cursor: pointer; display: flex; flex-wrap: wrap; align-items: center; gap: 12px; padding: 12px 16px; background: #fafbfc; }
    details.groep[open] > summary { border-bottom: 1px solid var(--rand); }
    details.groep > summary::-webkit-details-marker { display: none; }
    .pijl::before { content: "▸"; display: inline-block; width: 14px; color: #374151; }
    details[open] > summary .pijl::before { content: "▾"; }
    .letter { width: 26px; height: 26px; border-radius: 6px; background: #111; color: #fff; font-weight: 700; font-size: 13px; display: flex; align-items: center; justify-content: center; flex: none; }
    .klein-letter { width: 22px; height: 22px; font-size: 12px; }
    .groepnaam { flex: 1 1 260px; min-width: 0; }
    .groepnaam .naam { font-weight: 600; font-size: 15px; }
    .klein { font-size: 12px; }
    .cijfers { display: flex; gap: 18px; font-size: 13px; flex-wrap: wrap; }
    .cijfers > div { text-align: right; }
    .optie { display: inline-block; padding: 1px 8px; border-radius: 999px; border: 1px solid #b45309; background: #fffbeb; color: #92400e; font-weight: 600; }
    .bol { display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: #9ca3af; }
    .bol.groen { background: #22c55e; } .bol.donkergroen { background: #15803d; } .bol.oranje { background: #f59e0b; } .bol.rood { background: #ef4444; }
    .groepomschrijving { padding: 10px 16px 10px 58px; font-size: 13px; color: #374151; line-height: 1.5; border-bottom: 1px solid #eef0f3; white-space: pre-line; }
    table.regels { font-size: 13px; min-width: 860px; }
    table.regels th { background: #f9fafb; font-size: 12px; }
    table.regels th:first-child, table.regels td:first-child { padding-left: 28px; }
    table.regels td.omschrijving { color: #374151; white-space: pre-line; }
    .linkknop { background: none; border: 0; padding: 0; color: #111; font-weight: 600; text-decoration: underline; cursor: pointer; font: inherit; }
    .klein-kaart { padding: 16px; border-radius: 12px; }
    .klein-kaart h2 { font-size: 15px; }
    .opbrengstregel { display: flex; align-items: center; gap: 10px; padding: 8px 0; border-bottom: 1px solid #eef0f3; font-size: 13px; }
    .som { display: flex; flex-direction: column; gap: 6px; padding-top: 10px; font-size: 14px; }
    .regel { display: flex; justify-content: space-between; gap: 8px; padding: 3px 0; font-size: 14px; }
    .optieregel { font-size: 12px; color: #92400e; background: #fffbeb; border-radius: 6px; padding: 6px 8px; }
    .optietekst { color: #92400e; font-size: 13px; }
    .negatief { color: #b91c1c; }
    .groepknoppen { display: flex; gap: 4px; }
    .groepknoppen .icoon { display: inline-flex; align-items: center; justify-content: center; text-decoration: none; color: inherit; }
    .groepform { display: flex; gap: 8px; flex-wrap: wrap; }
    .groepform input { flex: 1 1 14rem; width: auto; }
    .groepform select { flex: 1 1 14rem; width: auto; }
    .intern { display: none; }
    body.intern-open .intern { display: revert; }
    details.opbrengst > summary { list-style: none; cursor: pointer; font-weight: 600; font-size: 15px; }
    details.opbrengst > summary::-webkit-details-marker { display: none; }
    details.opbrengst[open] > summary { margin-bottom: 8px; }
    .nowrap { white-space: nowrap; }
    .voorgevormd { white-space: pre-line; font-size: 13px; }
</style>
@endpush

@push('script')
<script>
    document.querySelectorAll('[data-alles]').forEach(function (knop) {
        knop.addEventListener('click', function () {
            var open = knop.dataset.alles === 'open';
            document.querySelectorAll('details.groep').forEach(function (d) { d.open = open; });
        });
    });
    // "Wat levert het op?" standaard dicht; open/dicht onthouden op deze computer.
    (function () {
        var blok = document.getElementById('opbrengst');
        if (!blok) return;
        var zet = function () { document.body.classList.toggle('intern-open', blok.open); };
        try { blok.open = localStorage.getItem('hmw-opbrengst-open') === '1'; } catch (e) {}
        zet();
        blok.addEventListener('toggle', function () {
            zet();
            try { localStorage.setItem('hmw-opbrengst-open', blok.open ? '1' : '0'); } catch (e) {}
        });
    })();
    // Bevestigen bij verwijderen.
    document.querySelectorAll('form[data-bevestig]').forEach(function (form) {
        form.addEventListener('submit', function (e) { if (!confirm(form.dataset.bevestig)) e.preventDefault(); });
    });
    document.querySelectorAll('[data-lege-regels]').forEach(function (knop) {
        knop.addEventListener('click', function () {
            var lijst = knop.closest('table').querySelector('.lege-regels');
            lijst.hidden = !lijst.hidden;
            knop.textContent = lijst.hidden ? 'tonen' : 'verbergen';
        });
    });
</script>
@endpush
