@extends('layouts.app')
@section('titel', 'Offertes')
@section('mainklasse', 'vol')
@section('inhoud')
<div class="kop">
    <h1>Offertes</h1>
    <a class="knop klein" href="{{ route('offertes.create') }}">+ Nieuwe offerte</a>
</div>

<form method="get" action="{{ route('offertes.index') }}" class="zoekbalk" role="search">
    <input type="search" name="zoek" value="{{ $zoek }}" placeholder="Zoek op nummer, relatie, onderwerp of referentie" aria-label="Zoeken">
    @if ($status) <input type="hidden" name="status" value="{{ $status->value }}"> @endif
    <nav class="filters" aria-label="Filter op status">
        <a href="{{ route('offertes.index', array_filter(['zoek' => $zoek])) }}" @class(['aan' => ! $status])>Alle</a>
        @foreach ($statussen as $s)
            <a href="{{ route('offertes.index', array_filter(['zoek' => $zoek, 'status' => $s->value])) }}" @class(['aan' => $status === $s])>{{ $s->label() }}</a>
        @endforeach
    </nav>
</form>

<div class="kaart tabel">
    <div class="tabel-scroll">
    <table>
        <thead><tr><th>Nummer</th><th>Datum</th><th>Relatie</th><th>Onderwerp</th><th>Status</th><th class="getal">Excl. btw</th></tr></thead>
        <tbody>
        @forelse ($offertes as $offerte)
            <tr class="klikbaar" data-href="{{ route('offertes.show', $offerte->nummer) }}">
                <td class="nr"><a href="{{ route('offertes.show', $offerte->nummer) }}">{{ $offerte->nummer }}</a></td>
                <td class="zacht">{{ $offerte->datum->format('d-m-Y') }}</td>
                <td>{{ $offerte->relatie_naam }}</td>
                <td>{{ $offerte->onderwerp }}</td>
                <td><span class="label status-{{ $offerte->status->value }}">{{ $offerte->status->label() }}</span></td>
                <td class="getal">{{ \App\Support\Bedrag::tekst($offerte->totalen()['excl']) }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="zacht">Geen offertes gevonden.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>

@if ($offertes->hasPages())
    <p class="bladeren">
        @if ($offertes->onFirstPage()) <span class="zacht">← Vorige</span> @else <a href="{{ $offertes->previousPageUrl() }}">← Vorige</a> @endif
        <span class="zacht">Pagina {{ $offertes->currentPage() }} van {{ $offertes->lastPage() }} · {{ $offertes->total() }} offertes</span>
        @if ($offertes->hasMorePages()) <a href="{{ $offertes->nextPageUrl() }}">Volgende →</a> @else <span class="zacht">Volgende →</span> @endif
    </p>
@endif
@endsection
