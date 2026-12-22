@use('App\Support\Bedrag')
@use('App\Models\Instelling')
@php
    $opties = $groepen->filter(fn ($g) => $g['groep']->is_optie);
@endphp
@extends('layouts.app')
@section('titel', 'Offerte '.$offerte->nummer)
@section('mainklasse', 'vol')
@section('inhoud')
<div class="kruimel"><a href="{{ route('offertes.index') }}">Offertes</a> / {{ $offerte->nummer }} · {{ mb_strtolower($offerte->status->label()) }} {{ $offerte->datum->format('j-n-Y') }}</div>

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
        @if ($offerte->isBewerkbaar())
            <a class="knop klein licht" href="{{ route('offertes.edit', $offerte->nummer) }}">Wijzigen</a>
        @endif
        <button type="button" class="knop klein licht" disabled title="Komt in stap 2c">PDF bekijken</button>
        <button type="button" class="knop klein licht" disabled title="Komt in stap 2d">Versturen per mail</button>
        <button type="button" class="knop klein" disabled title="Komt in stap 3">Akkoord → opdracht</button>
    </div>
</div>

@if ($gelijkAanGripp === true)
    <p class="gripp goed">✓ Gelijk aan Gripp, tot op de cent{{ $opties->isNotEmpty() ? ' (Gripp telt de opties mee)' : '' }}.</p>
@elseif ($gelijkAanGripp === false)
    <p class="gripp fout-blok">Let op: Gripp gaf {{ Bedrag::tekst($offerte->gripp_totaal_excl_cent) }} excl. btw, de app rekent {{ Bedrag::tekst($offerte->totalen(metOpties: true)['excl']) }} (alle groepen, ook opties).</p>
@endif

@if ($errors->any())
    <div class="gripp fout-blok">@foreach ($errors->all() as $fout)<div>{{ $fout }}</div>@endforeach</div>
@endif

<div class="tweekoloms">
    <div class="links">
        <div class="groepenkop">
            <h2>Groepen</h2>
            <div class="knoppen">
                <button type="button" class="knop klein licht" data-alles="dicht">Alles inklappen</button>
                <button type="button" class="knop klein licht" data-alles="open">Alles uitklappen</button>
            </div>
        </div>

        @forelse ($groepen as $i => $g)
            @php
                $groep = $g['groep'];
                $o = $g['opbrengst'];
                $zichtbaar = $groep->regels->reject->isLeeg();
                $leeg = $groep->regels->filter->isLeeg();
            @endphp
            <details class="groep" id="groep-{{ $groep->id }}" data-groep="{{ $groep->id }}" @if ($groep->is_optie) data-optie @endif @if ($i === 0 || $offerte->isBewerkbaar()) open @endif>
                <summary>
                    <span class="pijl" aria-hidden="true"></span>
                    <span class="letter">{{ $g['letter'] }}</span>
                    <div class="groepnaam">
                        <div class="naam">{{ $groep->naam ?? 'Groep '.$g['letter'] }}</div>
                        <div class="zacht klein" data-ververs="groep-{{ $groep->id }}-meta">
                            @if ($groep->pakket_nummer) Pakket {{ $groep->pakket_nummer }} · @endif
                            aantal {{ Bedrag::getal((string) $groep->aantal) }} · {{ Bedrag::getal($o['uren']) }} werkuren
                            @if ($groep->is_optie) <span class="optie">Optie</span> @endif
                        </div>
                    </div>
                    <div class="cijfers" data-ververs="groep-{{ $groep->id }}-cijfers">
                        <div><div class="klein zacht">Prijs</div><strong data-groep-prijs>{{ Bedrag::tekst($o['prijs']) }}</strong></div>
                        <div class="intern"><div class="klein zacht">Over</div>{{ Bedrag::tekst($o['over']) }}</div>
                        <div class="intern"><div class="klein zacht">Winst</div><span @class(['negatief' => $o['winst'] < 0])>{{ Bedrag::tekst($o['winst']) }}</span></div>
                        @if ($o['per_uur'] !== null)
                            <div class="intern"><div class="klein zacht">Per werkuur</div><strong class="nowrap"><span class="bol {{ Instelling::kleur($o['per_uur']) }}"></span> {{ Bedrag::heleEuros($o['per_uur']) }}</strong></div>
                        @endif
                    </div>
                    @if ($offerte->isBewerkbaar())
                        <div class="groepknoppen">
                            <a class="icoon" href="{{ route('offertes.groepen.edit', [$offerte->nummer, $groep->id]) }}" title="Naam, omschrijving en aantal wijzigen" aria-label="Groep wijzigen">✎</a>
                            <button type="submit" class="icoon" form="dup-groep-{{ $groep->id }}" title="Groep dupliceren" aria-label="Groep dupliceren">⧉</button>
                            <button type="submit" class="icoon" form="weg-groep-{{ $groep->id }}" title="Groep verwijderen" aria-label="Groep verwijderen">🗑</button>
                        </div>
                    @endif
                </summary>
                @if ($offerte->isBewerkbaar())
                    <form id="dup-groep-{{ $groep->id }}" method="post" action="{{ route('offertes.groepen.dupliceren', [$offerte->nummer, $groep->id]) }}" hidden>@csrf</form>
                    <form id="weg-groep-{{ $groep->id }}" method="post" action="{{ route('offertes.groepen.destroy', [$offerte->nummer, $groep->id]) }}" hidden
                          data-bevestig="Groep {{ $g['letter'] }} '{{ $groep->naam }}' met alle regels verwijderen?">@csrf @method('delete')</form>
                @endif
                @if ($groep->omschrijving)
                    <div class="groepomschrijving">{{ $groep->omschrijving }}</div>
                @elseif ($offerte->isBewerkbaar())
                    <div class="groepomschrijving"><a class="zacht" href="{{ route('offertes.groepen.edit', [$offerte->nummer, $groep->id]) }}">+ Omschrijving voor de klant toevoegen</a></div>
                @endif
                @if ($offerte->isBewerkbaar())
                    @include('offertes.regels-bewerken', ['groep' => $groep])
                @else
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
                @endif
            </details>
        @empty
            <p class="zacht">Deze offerte heeft nog geen groepen.</p>
        @endforelse

        @if ($offerte->isBewerkbaar())
            <form method="post" action="{{ route('offertes.groepen.store', $offerte->nummer) }}" class="groepform">
                @csrf
                <input type="text" name="naam" placeholder="Naam van de nieuwe groep" aria-label="Naam van de nieuwe groep">
                <select name="pakket" aria-label="Pakket">
                    @foreach ($pakketten as $p)
                        <option value="{{ $p->nummer }}" @selected($p->nummer === \App\Http\Controllers\OfferteMakenController::BASISPAKKET)>Pakket {{ $p->nummer }} – {{ $p->naam }}</option>
                    @endforeach
                </select>
                <button type="submit" class="knop klein">+ Groep</button>
            </form>
        @else
            <p class="zacht klein">Offerte uit Gripp: alleen inzien. Dupliceren naar een nieuwe offerte komt in een volgende stap.</p>
        @endif
    </div>

    <div class="rechts">
        <section class="kaart klein-kaart" data-ververs="totalen">
            <div class="regel"><span class="zacht">Totaal excl. btw{{ $opties->isNotEmpty() ? ' (zonder opties)' : '' }}</span><strong data-totaal-excl>{{ Bedrag::tekst($totalen['excl']) }}</strong></div>
            <div class="regel"><span class="zacht">Btw</span><span>{{ Bedrag::tekst($totalen['btw']) }}</span></div>
            <div class="regel"><strong>Totaal incl. btw</strong><strong>{{ Bedrag::tekst($totalen['incl']) }}</strong></div>
            @foreach ($opties as $g)
                <div class="regel optietekst"><span>Optie {{ $g['letter'] }}: {{ $g['groep']->naam }}</span><span>{{ Bedrag::tekst($g['opbrengst']['prijs']) }}</span></div>
            @endforeach
        </section>

        {{-- Standaard dicht: klanten die meekijken zien geen marge. Open/dicht wordt per computer onthouden. --}}
        <details class="kaart klein-kaart opbrengst" id="opbrengst">
            <summary><span class="pijl" aria-hidden="true"></span> Wat levert het op?</summary>
            <div data-ververs="opbrengst">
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
            </div>
            <p class="zacht klein">Score = (prijs − materiaal, inkoop/uitbesteed, waterjet) ÷ arbeidsuren. Kleuren: rood onder {{ Bedrag::heleEuros(Instelling::meter()['oranje']) }}, oranje tot {{ Bedrag::heleEuros(Instelling::meter()['groen']) }}, groen tot {{ Bedrag::heleEuros(Instelling::meter()['donkergroen']) }}, daarboven donkergroen. Aan te passen bij <a href="{{ route('instellingen.index') }}">Instellingen</a>.</p>
        </details>

        @if ($offerte->omschrijving)
            <section class="kaart klein-kaart"><h2>Omschrijving</h2><div class="voorgevormd">{{ $offerte->omschrijving }}</div></section>
        @endif
    </div>
</div>
@endsection

@push('stijl')
<style>
    .kruimel { font-size: 13px; color: var(--zacht); margin-bottom: .75rem; }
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
    details.groep > summary { list-style: none; cursor: pointer; display: flex; flex-wrap: wrap; align-items: center; gap: 12px; padding: 12px 16px; background: #f8fafc; }
    details.groep[open] > summary { border-bottom: 1px solid var(--rand); }
    details.groep > summary::-webkit-details-marker { display: none; }
    .pijl::before { content: "▸"; display: inline-block; width: 14px; color: #374151; }
    details[open] > summary .pijl::before { content: "▾"; }
    .letter { width: 26px; height: 26px; border-radius: 6px; background: #0f172a; color: #fff; font-weight: 700; font-size: 13px; display: flex; align-items: center; justify-content: center; flex: none; }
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
    .linkknop { background: none; border: 0; padding: 0; color: #1d4ed8; cursor: pointer; font: inherit; }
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
