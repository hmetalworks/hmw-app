@use('App\Support\Bedrag')
@php
    $opties = $groepen->filter(fn ($g) => $g['groep']->is_optie);
    $concept ??= null;
    $eenheden = $bewerkbaar['eenheden'] ?? [];
    $keuzes = $bewerkbaar ?? ['producten' => [], 'pakketten' => [], 'eenheden' => []]; // Gripp-opdracht: alleen inzien
    $offerte = $opdracht; // de gedeelde onderdelen (groepen, bewerken) noemen het document zo
@endphp
@extends('layouts.app')
@section('titel', $concept ? $concept['titel'] : 'Opdracht '.$opdracht->nummer)
@section('mainklasse', 'vol')
@section('inhoud')
<div class="kruimel"><a href="{{ route('opdrachten.index') }}">Opdrachten</a> /
    @if ($concept)
        <strong>{{ $concept['titel'] }}</strong> · <span class="nognummer">nummer bij opslaan</span>
    @else
        {{ $opdracht->nummer }} · aangemaakt {{ $opdracht->datum->format('j-n-Y') }}
        @if ($opdracht->offerte) · uit <a href="{{ route('offertes.show', $opdracht->offerte->nummer) }}">offerte {{ $opdracht->offerte->nummer }}</a> @endif
    @endif
</div>

<div class="offertekop">
    <div>
        <h1>{{ $opdracht->onderwerp }}</h1>
        <p class="zacht">
            {{ $opdracht->relatie_naam ?? 'Geen relatie' }}
            @if ($opdracht->contactpersoon_naam) · {{ $opdracht->contactpersoon_naam }}@if ($opdracht->contactpersoon?->telefoon ?: $opdracht->contactpersoon?->mobiel) ({{ $opdracht->contactpersoon->telefoon ?: $opdracht->contactpersoon->mobiel }})@endif @endif
            @if ($opdracht->klantreferentie) · referentie {{ $opdracht->klantreferentie }} @endif
            @if ($opdracht->gearchiveerd_op) · <span class="label">Archief</span> @endif
        </p>
    </div>
    <div class="knoppen">
        @if ($bewerkbaar)
            <button type="button" class="knop klein licht alleen-bewerken" data-annuleren>Annuleren</button>
            <button type="button" class="knop klein alleen-bewerken" data-opslaan>Opslaan</button>
            @unless ($concept)
                <a class="knop klein licht alleen-lezen" href="{{ route('opdrachten.edit', $opdracht->nummer) }}" title="Klant, naam, leverdatum, map, medewerkers, factureren op">Gegevens</a>
                <button type="button" class="knop klein alleen-lezen" data-bewerken>Bewerken</button>
            @endunless
        @endif
        @unless ($concept)
            @if ($bewerkbaar)
                <a class="knop klein licht alleen-lezen" href="{{ route('opdrachten.bevestiging', $opdracht->nummer) }}" target="_blank" rel="noopener">Opdrachtbevestiging bekijken</a>
                <a class="knop klein licht alleen-lezen" href="{{ route('opdrachten.versturen', $opdracht->nummer) }}">Bevestiging mailen</a>
            @endif
            <a class="knop klein licht alleen-lezen" href="{{ route('opdrachten.bon', $opdracht->nummer) }}" target="_blank" rel="noopener" title="A4 voor de werkplaats, zonder prijzen">Opdrachtbon printen</a>
            @if (auth()->user()->rol === \App\Enums\Rol::Kantoor)
                <a class="knop klein alleen-lezen" href="{{ route('opdrachten.factureren', $opdracht->nummer) }}">Factureren</a>
            @endif
            @if ($opdracht->gearchiveerd_op)
                <form method="post" action="{{ route('opdrachten.terugzetten', $opdracht->nummer) }}" class="alleen-lezen" style="display:inline">@csrf @method('DELETE')
                    <button class="knop klein licht" type="submit" title="Gearchiveerd op {{ $opdracht->gearchiveerd_op->format('d-m-Y') }}">Uit archief halen</button></form>
            @else
                <form method="post" action="{{ route('opdrachten.archiveren', $opdracht->nummer) }}" class="alleen-lezen" style="display:inline">@csrf
                    <button class="knop klein licht" type="submit">Archiveren</button></form>
            @endif
        @endunless
    </div>
</div>

<div class="kopgegevens">
    <div><span class="zacht klein">Leverdatum</span><div>{{ $opdracht->leverdatum?->format('d-m-Y') ?? '—' }}</div></div>
    @if ($opdracht->exists && ! $concept) @include('opdrachten.montage') @endif
    <div><span class="zacht klein">Factureren op</span><div>{{ $opdracht->factureren_op?->label() ?? 'Vaste prijs' }}</div></div>
    <div><span class="zacht klein">Medewerkers</span><div>{{ $opdracht->medewerkers->pluck('name')->implode(', ') ?: '—' }}</div></div>
    <div><span class="zacht klein">Map met tekeningen</span><div>
        @if ($opdracht->mapLink()) <a href="{{ $opdracht->mapLink() }}" target="_blank" rel="noopener">openen</a>
        @else {{ $opdracht->map ?? '—' }} @endif
    </div></div>
</div>

<div class="gripp fout-blok" id="fouten" hidden></div>

<div class="tweekoloms">
    <div class="links">
        <div class="groepenkop">
            <h2>Calculatie</h2>
            <div class="knoppen">
                <button type="button" class="knop klein licht" data-alles="dicht">Alles inklappen</button>
                <button type="button" class="knop klein licht" data-alles="open">Alles uitklappen</button>
            </div>
        </div>

        <div id="groepen">
        @forelse ($groepen as $i => $g)
            @if ($bewerkbaar)
                @include('offertes.groep-bewerken', ['g' => $g, 'open' => true, 'bewerkbaar' => $keuzes])
            @else
                @include('offertes.groep-inzien', ['g' => $g, 'i' => $i])
            @endif
        @empty
            <p class="zacht" data-geen-groepen>Deze opdracht heeft nog geen groepen.</p>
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
            <p class="zacht klein alleen-lezen">Klik op <strong>Bewerken</strong> om groepen en regels aan te passen. Meer- en minderwerk: voeg regels toe.</p>
            <div class="opslaanbalk alleen-bewerken">
                <span class="zacht klein" data-status>Bewerken: niets wordt bewaard tot je op Opslaan klikt.</span>
                <button type="button" class="knop klein licht" data-annuleren>Annuleren</button>
                <button type="button" class="knop klein" data-opslaan>Opslaan</button>
            </div>
            <template id="sjabloon-groep">@include('offertes.groep-bewerken', ['g' => null, 'open' => true])</template>
            <template id="sjabloon-rij">@include('offertes.rij', ['r' => null, 'eenheden' => $bewerkbaar['eenheden']])</template>
            @php
                $voorBrowser = ['producten' => $bewerkbaar['producten'], 'pakketten' => $bewerkbaar['pakketten'],
                    'opslaan' => $concept ? $concept['opslaan'] : route('opdrachten.inhoud.update', $opdracht->nummer),
                    'terug' => $concept ? $concept['annuleren'] : route('opdrachten.show', $opdracht->nummer),
                    'concept' => (bool) $concept, 'soort' => 'opdracht'];
            @endphp
            <script type="application/json" id="bewerkgegevens">{!! json_encode($voorBrowser, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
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

        @if (! $concept && $opdracht->exists && $opdracht->verzendingen->isNotEmpty())
            <section class="kaart klein-kaart">
                <h2 style="margin-top:0">Bevestiging verstuurd</h2>
                @foreach ($opdracht->verzendingen as $v)
                    <div class="regel" style="display:block">
                        <a href="{{ route('opdrachten.verstuurd', [$opdracht->nummer, $v->id]) }}" target="_blank" rel="noopener">{{ $v->created_at->format('d-m-Y H:i') }}</a>
                        <span class="zacht klein">· {{ $v->verzonden_door }}</span>
                        @if ($v->test) <span class="label">test</span> @endif
                        <div class="zacht klein">aan {{ $v->aan }}@if ($v->cc), cc {{ $v->cc }}@endif</div>
                    </div>
                @endforeach
            </section>
        @endif

        @php $facturen = (! $concept && $opdracht->exists && auth()->user()->rol === \App\Enums\Rol::Kantoor)
            ? \App\Models\Verkoopfactuur::where('opdracht_id', $opdracht->id)->orderBy('datum')->get() : collect(); @endphp
        @if ($facturen->isNotEmpty())
            <section class="kaart klein-kaart">
                <h2 style="margin-top:0">Facturen</h2>
                @foreach ($facturen as $f)
                    <div class="regel">
                        <span><a href="{{ $f->url() }}">{{ $f->nummer ?? 'Concept' }}</a>
                            <span class="zacht klein">· {{ $f->datum->format('d-m-Y') }}@if ($f->status !== 'concept') · {{ $f->betaalstatus() }}@endif</span></span>
                        <span>{{ Bedrag::tekst($f->excl_cent) }}</span>
                    </div>
                @endforeach
                @if ($facturen->contains(fn ($f) => $f->bron === 'app'))
                    <form method="post" action="{{ route('verkoopfacturen.bijwerken') }}" style="margin-top:.5rem">@csrf
                        <input type="hidden" name="opdracht" value="{{ $opdracht->id }}">
                        <button class="knop klein licht" type="submit">Bijwerken uit Informer</button>
                    </form>
                @endif
            </section>
        @endif

        @include('offertes.opbrengst', ['soort' => 'opdracht'])

        @if (! $concept || $opdracht->klokregels()->exists())
            @include('opdrachten.geklokt')
        @endif

        @if ($opdracht->omschrijving)
            <section class="kaart klein-kaart"><h2>Omschrijving</h2><div class="voorgevormd">{{ $opdracht->omschrijving }}</div></section>
        @endif
    </div>
</div>
@endsection

@if ($bewerkbaar)
    @include('offertes.bewerken')
@endif

@include('offertes.schermstijl')

@push('stijl')
<style>
    .kopgegevens { display: flex; flex-wrap: wrap; gap: 10px 28px; margin-top: 14px; background: #fff; border: 1px solid var(--rand); border-radius: 10px; padding: 10px 16px; font-size: 14px; }
</style>
@endpush
