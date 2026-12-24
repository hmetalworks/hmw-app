@extends('layouts.app')
@section('titel', 'Relaties')
@section('mainklasse', 'vol')
@section('inhoud')
<div class="kop">
    <h1>Relaties</h1>
    <a class="knop klein" href="{{ route('relaties.create') }}">+ Nieuwe relatie</a>
</div>

<form method="get" action="{{ route('relaties.index') }}" class="zoekbalk" role="search">
    <input type="search" name="zoek" value="{{ $zoek }}" placeholder="Zoek op naam, klantnummer, plaats, e-mail of KvK" aria-label="Zoeken">
    @if ($filter) <input type="hidden" name="filter" value="{{ $filter }}"> @endif
    <nav class="filters" aria-label="Filter">
        <a href="{{ route('relaties.index', array_filter(['zoek' => $zoek])) }}" @class(['aan' => ! $filter])>Alle</a>
        @foreach ($filters as $sleutel => $naam)
            <a href="{{ route('relaties.index', array_filter(['zoek' => $zoek, 'filter' => $sleutel])) }}" @class(['aan' => $filter === $sleutel])>{{ $naam }}</a>
        @endforeach
    </nav>
</form>

<div class="kaart tabel">
    <div class="tabel-scroll">
    <table>
        <thead><tr><th>Nummer</th><th>Naam</th><th>Plaats</th><th>Telefoon</th><th>E-mail</th><th>Soort</th><th class="getal">Offertes</th></tr></thead>
        <tbody>
        @forelse ($relaties as $relatie)
            <tr class="klikbaar" data-href="{{ route('relaties.show', $relatie) }}">
                <td class="nr zacht">{{ $relatie->klantnummer }}</td>
                <td><a href="{{ route('relaties.show', $relatie) }}" style="font-weight:600">{{ $relatie->naam }}</a></td>
                <td>{{ $relatie->plaats }}</td>
                <td class="zacht" style="white-space:nowrap">{{ $relatie->telefoon ?: $relatie->mobiel }}</td>
                <td class="zacht">{{ $relatie->email }}</td>
                <td class="zacht">{{ implode(', ', $relatie->soorten()) }}</td>
                <td class="getal">{{ $relatie->offertes_count ?: '' }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="zacht">Geen relaties gevonden.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>

@if ($relaties->hasPages())
    <p class="bladeren">
        @if ($relaties->onFirstPage()) <span class="zacht">← Vorige</span> @else <a href="{{ $relaties->previousPageUrl() }}">← Vorige</a> @endif
        <span class="zacht">Pagina {{ $relaties->currentPage() }} van {{ $relaties->lastPage() }} · {{ $relaties->total() }} relaties</span>
        @if ($relaties->hasMorePages()) <a href="{{ $relaties->nextPageUrl() }}">Volgende →</a> @else <span class="zacht">Volgende →</span> @endif
    </p>
@endif
@endsection
