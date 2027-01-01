{{-- Stap 3.3b: opdracht voor de werkplaats. NERGENS prijzen of bedragen: alleen wat er gemaakt moet worden. --}}
@use('App\Support\Bedrag')
@extends('layouts.app')
@section('titel', 'Opdracht '.$opdracht->nummer)
@section('mainklasse', 'vol')
@section('inhoud')
@php
    $c = $opdracht->contactpersoon;
    $telefoon = $c?->mobiel ?: $c?->telefoon;
    $groepen = $opdracht->groepen->reject->is_optie->values();
    // Bij nacalculatie geen gecalculeerde uren voor de werkplaats (Stefan, 27-12-2026): de werkelijke uren tellen.
    $nacalculatie = $opdracht->factureren_op === \App\Enums\FacturerenOp::Nacalculatie;
@endphp
<div class="kruimel"><a href="{{ route('opdrachten.index') }}">Opdrachten</a> / {{ $opdracht->nummer }}</div>

<div class="offertekop">
    <div>
        <h1>{{ $opdracht->onderwerp }}</h1>
        <p class="zacht">
            {{ $opdracht->relatie_naam ?? 'Geen relatie' }}
            @if ($opdracht->contactpersoon_naam) · {{ $opdracht->contactpersoon_naam }}@if ($telefoon) ({{ $telefoon }})@endif @endif
            @if ($opdracht->klantreferentie) · referentie {{ $opdracht->klantreferentie }} @endif
            @if ($opdracht->gearchiveerd_op) · <span class="label">Archief</span> @endif
        </p>
    </div>
    <div class="knoppen">
        <a class="knop klein" href="{{ route('opdrachten.bon', $opdracht->nummer) }}" target="_blank" rel="noopener">Opdrachtbon printen</a>
        @if ($opdracht->gearchiveerd_op)
            <form method="post" action="{{ route('opdrachten.terugzetten', $opdracht->nummer) }}">@csrf @method('DELETE')
                <button class="knop klein licht" type="submit">Uit archief halen</button></form>
        @else
            <form method="post" action="{{ route('opdrachten.archiveren', $opdracht->nummer) }}">@csrf
                <button class="knop klein licht" type="submit">Archiveren</button></form>
        @endif
    </div>
</div>

<div class="kopgegevens">
    <div><span class="zacht klein">Leverdatum</span><div>{{ $opdracht->leverdatum?->format('d-m-Y') ?? '—' }}</div></div>
    @include('opdrachten.montage')
    @if ($nacalculatie)
        <div><span class="zacht klein">Uren</span><div><strong>Nacalculatie</strong></div></div>
    @else
        <div><span class="zacht klein">Gecalculeerd</span><div>{{ Bedrag::getal(\App\Offertes\Berekening::uren($opdracht->telbareRegels())) }} uur</div></div>
    @endif
    <div><span class="zacht klein">Medewerkers</span><div>{{ $opdracht->medewerkers->pluck('name')->implode(', ') ?: '—' }}</div></div>
    <div><span class="zacht klein">Map met tekeningen</span><div>
        @if ($opdracht->mapLink()) <a href="{{ $opdracht->mapLink() }}" target="_blank" rel="noopener">openen</a>
        @else {{ $opdracht->map ?? '—' }} @endif
    </div></div>
</div>

<div class="werkgroepen">
@forelse ($groepen as $i => $groep)
    <section class="werkgroep">
        <div class="werkgroepkop"><span class="letter">{{ $groep->letter($i) }}</span> <strong>{{ $groep->naam ?: 'Groep '.$groep->letter($i) }}</strong>
            <span class="zacht">{{ Bedrag::getal((string) $groep->aantal) }}×</span></div>
        @if ($groep->omschrijving)<div class="werkoms">{{ $groep->omschrijving }}</div>@endif
        @php $regels = $groep->regels->reject->isLeeg()->reject(fn ($r) => $nacalculatie && $r->isArbeid()); @endphp
        @if ($regels->isNotEmpty())
            <div class="tabel-scroll"><table class="werkregels">
                <thead><tr><th>Wat</th><th>Omschrijving</th><th class="getal">Aantal</th></tr></thead>
                <tbody>
                @foreach ($regels as $regel)
                    <tr><td class="nowrap"><strong>{{ $regel->product_naam ?? 'Regel' }}</strong></td>
                        <td class="oms">{{ $regel->omschrijving }}</td>
                        <td class="getal nowrap">{{ $regel->aantalTekst() }} {{ $regel->eenheid }}</td></tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </section>
@empty
    <p class="zacht">Nog niets gecalculeerd.</p>
@endforelse
</div>

<div style="margin-top:18px">@include('opdrachten.geklokt')</div>
@endsection

@push('stijl')
<style>
    .kruimel { font-size: 13px; color: var(--zacht); margin-bottom: .75rem; }
    .offertekop { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; align-items: flex-start; }
    .offertekop h1 { margin: 0; font-size: 26px; }
    .offertekop p { margin: 4px 0 0; }
    .knoppen { display: flex; gap: 8px; flex-wrap: wrap; }
    .kopgegevens { display: flex; flex-wrap: wrap; gap: 10px 28px; margin-top: 14px; background: #fff; border: 1px solid var(--rand); border-radius: 10px; padding: 10px 16px; font-size: 14px; }
    .werkgroepen { display: flex; flex-direction: column; gap: 12px; margin-top: 18px; }
    .werkgroep { background: #fff; border: 1px solid var(--rand); border-radius: 10px; overflow: hidden; }
    .werkgroepkop { display: flex; gap: 10px; align-items: center; padding: 12px 16px; background: #fafbfc; border-bottom: 1px solid var(--rand); font-size: 15px; }
    .letter { width: 26px; height: 26px; border-radius: 6px; background: #111; color: #fff; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; justify-content: center; }
    .werkoms { padding: 10px 16px; font-size: 14px; white-space: pre-line; border-bottom: 1px solid #eef0f3; }
    table.werkregels { font-size: 13px; }
    table.werkregels td.oms { color: #374151; white-space: pre-line; }
    @media (max-width: 800px) { table.werkregels td.nowrap:first-child { white-space: normal; } }
    .nowrap { white-space: nowrap; }
    .klein { font-size: 12px; }
</style>
@endpush
