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
        @php $opdracht = $offerte->exists ? \App\Models\Opdracht::where('offerte_id', $offerte->id)->first() : null; @endphp
        @if ($opdracht)
            <a class="knop klein alleen-lezen" href="{{ route('opdrachten.show', $opdracht->nummer) }}">Opdracht {{ $opdracht->nummer }}</a>
        @else
            <form method="post" action="{{ route('opdrachten.uit-offerte', $offerte->nummer) }}" class="alleen-lezen" style="margin:0">
                @csrf
                <button type="submit" class="knop klein" title="Opdracht maken met alle groepen en regels, zonder de opties. Bij Opslaan wordt de offerte akkoord.">Akkoord → opdracht</button>
            </form>
        @endif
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

        @include('offertes.opbrengst', ['soort' => 'offerte'])

        @if ($offerte->omschrijving)
            <section class="kaart klein-kaart"><h2>Omschrijving</h2><div class="voorgevormd">{{ $offerte->omschrijving }}</div></section>
        @endif
    </div>
</div>
@endsection

@if ($bewerkbaar)
    @include('offertes.bewerken')
@endif

@include('offertes.schermstijl')
