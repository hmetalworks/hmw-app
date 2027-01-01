@extends('layouts.app')
@section('titel', 'Opdrachten')
@section('mainklasse', 'vol')
@section('inhoud')
<div class="kop">
    <h1>Opdrachten</h1>
    <a class="knop klein" href="{{ route('opdrachten.create') }}">+ Nieuwe opdracht</a>
</div>

<nav class="tabbladen" aria-label="Soort opdrachten">
    @foreach (\App\Models\Opdracht::TABBLADEN as $t => $naam)
        <a href="{{ route('opdrachten.index', array_filter(['tab' => $t === 'lopend' ? null : $t, 'zoek' => $zoek])) }}" @class(['aan' => $tab === $t]) @if ($tab === $t) aria-current="page" @endif>
            <span>{{ $naam }}</span><strong>{{ $aantallen[$t] }}</strong></a>
    @endforeach
</nav>

<form method="get" action="{{ route('opdrachten.index') }}" class="zoekbalk" role="search">
    @if ($tab !== 'lopend') <input type="hidden" name="tab" value="{{ $tab }}"> @endif
    <input type="search" name="zoek" value="{{ $zoek }}" placeholder="Zoek op nummer, relatie, naam of referentie" aria-label="Zoeken">
</form>

<div class="kaart tabel">
    <div class="tabel-scroll">
    <table>
        <thead><tr><th>Nummer</th><th>Relatie</th><th>Opdracht</th><th>Leverdatum</th>@if ($prijzen)<th>Factureren op</th><th class="getal">Excl. btw</th>@endif</tr></thead>
        <tbody>
        @forelse ($opdrachten as $opdracht)
            <tr class="klikbaar" data-href="{{ route('opdrachten.show', $opdracht->nummer) }}">
                <td class="nr"><a href="{{ route('opdrachten.show', $opdracht->nummer) }}">{{ $opdracht->nummer }}</a></td>
                <td>{{ $opdracht->relatie_naam }}</td>
                <td>{{ $opdracht->onderwerp }}</td>
                <td class="zacht">{{ $opdracht->leverdatum?->format('d-m-Y') }}</td>
                @if ($prijzen)
                    <td class="zacht">{{ $opdracht->factureren_op->label() }}</td>
                    <td class="getal">{{ \App\Support\Bedrag::tekst($opdracht->totalen()['excl']) }}</td>
                @endif
            </tr>
        @empty
            <tr><td colspan="{{ $prijzen ? 6 : 4 }}" class="zacht">{{ $zoek !== '' ? 'Geen opdrachten gevonden.' : 'Geen opdrachten in '.mb_strtolower(\App\Models\Opdracht::TABBLADEN[$tab]).'.' }}</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>

@if ($opdrachten->hasPages())
    <p class="bladeren">
        @if ($opdrachten->onFirstPage()) <span class="zacht">← Vorige</span> @else <a href="{{ $opdrachten->previousPageUrl() }}">← Vorige</a> @endif
        <span class="zacht">Pagina {{ $opdrachten->currentPage() }} van {{ $opdrachten->lastPage() }} · {{ $opdrachten->total() }} opdrachten</span>
        @if ($opdrachten->hasMorePages()) <a href="{{ $opdrachten->nextPageUrl() }}">Volgende →</a> @else <span class="zacht">Volgende →</span> @endif
    </p>
@endif
@endsection

@push('stijl')
<style>
    .tabbladen { display: flex; gap: 0; margin-bottom: 1rem; border-bottom: 1px solid var(--rand); }
    .tabbladen a { display: flex; flex-direction: column; padding: .5rem 1.1rem .6rem; color: var(--zacht); border: 1px solid transparent; border-bottom: 0; border-radius: 6px 6px 0 0; background: #eef0f3; margin-right: 2px; min-width: 6rem; }
    .tabbladen a strong { font-size: 1.35rem; font-weight: 600; color: var(--tekst); }
    .tabbladen a:hover { text-decoration: none; color: var(--tekst); }
    .tabbladen a.aan { background: #fff; border-color: var(--rand); border-top: 2px solid var(--tekst); margin-bottom: -1px; color: var(--tekst); }
</style>
@endpush
