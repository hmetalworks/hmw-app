@extends('layouts.app')
@section('titel', $relatie->naam)
@section('mainklasse', 'vol')
@section('inhoud')
@php
    $veld = fn ($label, $waarde) => filled($waarde) ? '<dt>'.e($label).'</dt><dd>'.$waarde.'</dd>' : '';
    $link = fn ($soort, $w) => filled($w) ? '<a href="'.$soort.e(str_replace(' ', '', $w)).'">'.e($w).'</a>' : null;
    $fa = $relatie->factuurAdres();
@endphp
<p class="zacht" style="margin:0 0 .4rem"><a href="{{ route('relaties.index') }}" style="font-weight:400">Relaties</a> / {{ $relatie->klantnummer }}</p>
<div class="kop">
    <div>
        <h1>{{ $relatie->naam }}</h1>
        <p class="zacht" style="margin:.2rem 0 0">
            {{ $relatie->soort?->label() }}@if ($relatie->soorten()) · {{ implode(', ', $relatie->soorten()) }}@endif
            @unless ($relatie->actief) · <strong>niet actief</strong>@endunless
        </p>
    </div>
    <div style="display:flex;gap:.5rem;align-items:center">
        <a class="knop klein licht" href="{{ route('relaties.contact.create', $relatie) }}">+ Contactpersoon</a>
        <a class="knop klein" href="{{ route('relaties.edit', $relatie) }}">Wijzigen</a>
    </div>
</div>

<div class="relatie-raster">
    <section class="kaart">
        <h2>Gegevens</h2>
        <dl class="gegevens">
            {!! $veld('Adres', e(trim($relatie->adresregel().($relatie->postcode || $relatie->plaats ? ', '.trim($relatie->postcode.' '.$relatie->plaats) : ''))).($relatie->land && $relatie->land !== 'NL' ? ' ('.e($relatie->land).')' : '')) !!}
            {!! $veld('Telefoon', $link('tel:', $relatie->telefoon)) !!}
            {!! $veld('Mobiel', $link('tel:', $relatie->mobiel)) !!}
            {!! $veld('E-mail', $link('mailto:', $relatie->email)) !!}
            {!! $veld('Website', filled($relatie->website) ? '<a href="'.e(\Illuminate\Support\Str::startsWith($relatie->website, 'http') ? $relatie->website : 'https://'.$relatie->website).'" target="_blank" rel="noopener">'.e($relatie->website).'</a>' : null) !!}
            {!! $veld('Statutaire naam', e($relatie->statutaire_naam)) !!}
            {!! $veld('KvK', e($relatie->kvk_nummer)) !!}
            {!! $veld('Btw-nummer', e($relatie->btw_nummer)) !!}
            {!! $veld('IBAN', e(trim($relatie->iban.($relatie->iban_tenaamstelling ? ' t.n.v. '.$relatie->iban_tenaamstelling : '')))) !!}
            {!! $veld('Betaaltermijn', $relatie->betaaltermijn_dagen ? e($relatie->betaaltermijn_dagen).' dagen' : null) !!}
        </dl>
        <h2 class="blok">Factuur</h2>
        <dl class="gegevens">
            {!! $veld('Factuur via', e($relatie->factuur_via?->label())) !!}
            {!! $veld('Btw', $relatie->btw_verlegd ? 'Verlegd' : null) !!}
            {!! $veld('Factuur e-mail', $link('mailto:', $relatie->factuur_email)) !!}
            @if ($relatie->factuuradres_apart)
                {!! $veld('Factuuradres', e(implode(', ', array_filter([$fa['tav'] ? 't.a.v. '.$fa['tav'] : null, trim($fa['straat'].' '.$fa['huisnummer']), trim($fa['postcode'].' '.$fa['plaats'])])))) !!}
            @else
                <dt>Factuuradres</dt><dd class="zacht">Zelfde als adres</dd>
            @endif
        </dl>
        @if (filled($relatie->notitie))
            <h2 class="blok">Notitie</h2>
            <p style="white-space:pre-line;margin:0">{{ $relatie->notitie }}</p>
        @endif
    </section>

    <section class="kaart">
        <h2>Contactpersonen <span class="zacht" style="font-weight:400">({{ $contactpersonen->where('actief', true)->count() }})</span></h2>
        @forelse ($contactpersonen as $c)
            <div @class(['contact', 'uit' => ! $c->actief])>
                <a href="{{ route('relaties.contact.edit', [$relatie, $c]) }}" title="Wijzigen">{{ $c->volledigeNaam() }}</a>
                @if ($c->functie) <span class="zacht">· {{ $c->functie }}</span>@endif
                @unless ($c->actief) <span class="zacht">· niet actief</span>@endunless
                <div class="zacht klein">
                    {!! implode(' · ', array_filter([$link('mailto:', $c->email), $link('tel:', $c->telefoon), $link('tel:', $c->mobiel)])) !!}
                </div>
            </div>
        @empty
            <p class="zacht">Geen contactpersonen.</p>
        @endforelse
    </section>
</div>

@if ($omzetPerJaar || $openstaand)
<section class="blok kerngetallen">
    @foreach ($omzetPerJaar as $jaar => $centen)
        <div class="kaart getalblok"><span class="zacht klein">Omzet {{ $jaar }}</span><strong>{{ \App\Support\Bedrag::heleEuros($centen) }}</strong></div>
    @endforeach
    <div class="kaart getalblok"><span class="zacht klein">Openstaand</span><strong>{{ \App\Support\Bedrag::tekst($openstaand) }}</strong>
        @if ($teLaat)<span class="klein telaat">waarvan te laat {{ \App\Support\Bedrag::tekst($teLaat) }}</span>@endif</div>
</section>
@endif

<section class="blok">
    <h2>Offertes <span class="zacht" style="font-weight:400">({{ $aantalOffertes }})</span></h2>
    <div class="kaart tabel">
        <div class="tabel-scroll">
        <table>
            <thead><tr><th>Nummer</th><th>Datum</th><th>Onderwerp</th><th>Contactpersoon</th><th>Status</th><th class="getal">Excl. btw</th></tr></thead>
            <tbody>
            @forelse ($offertes as $offerte)
                <tr class="klikbaar" data-href="{{ route('offertes.show', $offerte->nummer) }}">
                    <td class="nr"><a href="{{ route('offertes.show', $offerte->nummer) }}">{{ $offerte->nummer }}</a></td>
                    <td class="zacht">{{ $offerte->datum->format('d-m-Y') }}</td>
                    <td>{{ $offerte->onderwerp }}</td>
                    <td class="zacht">{{ $offerte->contactpersoon_naam }}</td>
                    <td><span class="label status-{{ $offerte->status->value }}">{{ $offerte->status->label() }}</span></td>
                    <td class="getal">{{ \App\Support\Bedrag::tekst($offerte->totalen()['excl']) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="zacht">Nog geen offertes voor deze relatie.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
    @if ($aantalOffertes > $offertes->count())
        <p class="zacht klein">De laatste {{ $offertes->count() }} van {{ $aantalOffertes }}. <a href="{{ route('offertes.index', ['zoek' => $relatie->naam]) }}">Alle offertes zoeken →</a></p>
    @endif
</section>

<section class="blok">
    <h2>Opdrachten <span class="zacht" style="font-weight:400">({{ $aantalOpdrachten }})</span></h2>
    <div class="kaart tabel">
        <div class="tabel-scroll">
        <table>
            <thead><tr><th>Nummer</th><th>Datum</th><th>Onderwerp</th><th>Leverdatum</th><th>Status</th><th class="getal">Excl. btw</th></tr></thead>
            <tbody>
            @forelse ($opdrachten as $opdracht)
                <tr class="klikbaar" data-href="{{ route('opdrachten.show', $opdracht->nummer) }}">
                    <td class="nr"><a href="{{ route('opdrachten.show', $opdracht->nummer) }}">{{ $opdracht->nummer }}</a></td>
                    <td class="zacht">{{ $opdracht->datum->format('d-m-Y') }}</td>
                    <td>{{ $opdracht->onderwerp }}</td>
                    <td class="zacht">{{ $opdracht->leverdatum?->format('d-m-Y') }}</td>
                    <td class="zacht">{{ $opdracht->gearchiveerd_op ? 'Gearchiveerd' : ($opdracht->isGereed() ? 'Gereed' : 'Open') }}</td>
                    <td class="getal">{{ \App\Support\Bedrag::tekst($opdracht->totalen()['excl']) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="zacht">Nog geen opdrachten voor deze relatie.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
    @if ($aantalOpdrachten > $opdrachten->count())
        <p class="zacht klein">De laatste {{ $opdrachten->count() }} van {{ $aantalOpdrachten }}. <a href="{{ route('opdrachten.index', ['zoek' => $relatie->naam]) }}">Alle opdrachten zoeken →</a></p>
    @endif
</section>

<section class="blok">
    <h2>Verkoopfacturen <span class="zacht" style="font-weight:400">({{ $aantalFacturen }})</span></h2>
    <div class="kaart tabel">
        <div class="tabel-scroll">
        <table>
            <thead><tr><th>Nummer</th><th>Datum</th><th>Onderwerp</th><th>Status</th><th class="getal">Excl. btw</th><th class="getal">Open</th></tr></thead>
            <tbody>
            @forelse ($facturen as $f)
                @php $bs = $f->betaalstatus(); @endphp
                @php $link = $f->url(); @endphp
                <tr class="klikbaar" data-href="{{ $link }}">
                    <td class="nr"><a href="{{ $link }}">{{ $f->nummer ?? 'concept' }}</a></td>
                    <td class="zacht">{{ $f->datum->format('d-m-Y') }}</td>
                    <td>{{ $f->onderwerp }}</td>
                    <td><span class="label betaal-{{ str_replace(' ', '-', $bs) }}">{{ ucfirst($bs) }}</span></td>
                    <td class="getal">{{ \App\Support\Bedrag::tekst($f->excl_cent) }}</td>
                    <td class="getal">{{ $f->open_cent !== 0 && $bs !== 'betaald' ? \App\Support\Bedrag::tekst($f->open_cent) : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="zacht">Nog geen facturen voor deze relatie.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
    @if ($aantalFacturen > $facturen->count())
        <p class="zacht klein">De laatste {{ $facturen->count() }} van {{ $aantalFacturen }}. <a href="{{ route('verkoopfacturen.index', ['zoek' => $relatie->naam]) }}">Alle facturen zoeken →</a></p>
    @endif
</section>

@if ($aantalInkoop > 0)
<section class="blok">
    <h2>Inkoopfacturen <span class="zacht" style="font-weight:400">({{ $aantalInkoop }})</span></h2>
    <div class="kaart tabel">
        <div class="tabel-scroll">
        <table>
            <thead><tr><th>Datum</th><th>Factuurnummer</th><th>Onderwerp</th><th>Status</th><th class="getal">Excl. btw</th><th class="getal">Open</th></tr></thead>
            <tbody>
            @foreach ($inkoop as $f)
                @php $bs = $f->betaalstatus(); $link = route('inkoopfacturen.show', $f); @endphp
                <tr class="klikbaar" data-href="{{ $link }}">
                    <td class="zacht">{{ $f->datum->format('d-m-Y') }}</td>
                    <td><a href="{{ $link }}">{{ $f->nummer ?? '—' }}</a></td>
                    <td>{{ $f->onderwerp }}</td>
                    <td><span class="label betaal-{{ str_replace(' ', '-', $bs) }}">{{ ucfirst($bs) }}</span></td>
                    <td class="getal">{{ \App\Support\Bedrag::tekst($f->excl_cent) }}</td>
                    <td class="getal">{{ $f->open_cent !== 0 && $bs !== 'betaald' ? \App\Support\Bedrag::tekst($f->open_cent) : '' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
    </div>
    @if ($aantalInkoop > $inkoop->count())
        <p class="zacht klein">De laatste {{ $inkoop->count() }} van {{ $aantalInkoop }}. <a href="{{ route('inkoopfacturen.index', ['zoek' => $relatie->naam, 'filter' => 'alle']) }}">Alle inkoopfacturen zoeken →</a></p>
    @endif
</section>
@endif
@endsection

@push('stijl')
<style>
    .relatie-raster { display: grid; grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); gap: 16px; align-items: start; }
    @media (max-width: 900px) { .relatie-raster { grid-template-columns: 1fr; } }
    .klein { font-size: 12px; }
    dl.gegevens { display: grid; grid-template-columns: 9rem 1fr; gap: 6px 12px; margin: 0; }
    dl.gegevens dt { color: var(--zacht); }
    dl.gegevens dd { margin: 0; overflow-wrap: anywhere; }
    .contact { padding: 10px 0; border-bottom: 1px solid #eef0f3; }
    .contact:last-child { border-bottom: 0; }
    .contact.uit { opacity: .6; }
    .contact .klein a { font-weight: 400; }
    .contact > a { font-weight: 700; }
    .kerngetallen { display: flex; gap: 12px; flex-wrap: wrap; }
    .getalblok { display: flex; flex-direction: column; gap: 2px; padding: 12px 16px; min-width: 150px; margin: 0; }
    .getalblok strong { font-size: 20px; font-variant-numeric: tabular-nums; }
    .getalblok .telaat { color: #991b1b; }
    .betaal-betaald { color: #1f6b3a; } .betaal-betaald::before { background: #2e9150; }
    .betaal-open { color: #1d4f8a; } .betaal-open::before { background: #2f6fbf; }
    .betaal-te-laat { color: #991b1b; } .betaal-te-laat::before { background: #c63c3c; }
</style>
@endpush
