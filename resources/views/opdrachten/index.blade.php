@extends('layouts.app')
@section('titel', 'Opdrachten')
@section('mainklasse', 'vol')
@section('inhoud')
<div class="kop">
    <h1>Opdrachten</h1>
    <a class="knop klein" href="{{ route('opdrachten.create') }}">+ Nieuwe opdracht</a>
</div>

@include('partials.tabbladen', ['tabbladen' => \App\Models\Opdracht::TABBLADEN, 'actief' => $tab, 'label' => 'Soort opdrachten',
    'link' => fn ($t) => route('opdrachten.index', array_filter(['tab' => $t === 'lopend' ? null : $t, 'zoek' => $zoek]))])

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
