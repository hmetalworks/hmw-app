@extends('layouts.app')
@section('titel', 'Offertes')
@section('mainklasse', 'vol')
@section('inhoud')
<div class="kop">
    <h1>Offertes</h1>
    <a class="knop klein" href="{{ route('offertes.create') }}">+ Nieuwe offerte</a>
</div>

<form method="get" action="{{ route('offertes.index') }}" class="zoekbalk">
    <input type="text" name="zoek" value="{{ $zoek }}" placeholder="Zoek op nummer, relatie, onderwerp of referentie" aria-label="Zoeken">
    <select name="status" aria-label="Status">
        <option value="">Alle statussen</option>
        @foreach ($statussen as $s)
            <option value="{{ $s->value }}" @selected($status === $s)>{{ $s->label() }}</option>
        @endforeach
    </select>
    <button class="knop klein" type="submit">Zoeken</button>
</form>

<div class="kaart" style="padding: 0;">
    <div class="tabel-scroll">
    <table>
        <thead><tr><th>Nummer</th><th>Datum</th><th>Relatie</th><th>Onderwerp</th><th>Status</th><th class="getal">Totaal excl. btw</th></tr></thead>
        <tbody>
        @forelse ($offertes as $offerte)
            <tr>
                <td><a href="{{ route('offertes.show', $offerte->nummer) }}">{{ $offerte->nummer }}</a></td>
                <td>{{ $offerte->datum->format('d-m-Y') }}</td>
                <td>{{ $offerte->relatie_naam }}</td>
                <td><a href="{{ route('offertes.show', $offerte->nummer) }}">{{ $offerte->onderwerp }}</a></td>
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

@push('stijl')
<style>
    .zoekbalk { display: flex; gap: .5rem; flex-wrap: wrap; margin-bottom: 1rem; }
    .zoekbalk input { flex: 1 1 20rem; width: auto; }
    .zoekbalk select { flex: 0 1 12rem; width: auto; }
    .kaart table th:first-child, .kaart table td:first-child { padding-left: 1rem; }
    .kaart table th:last-child, .kaart table td:last-child { padding-right: 1rem; }
    .status-verzonden { background: #e0e7ff; color: #3730a3; }
    .status-akkoord { background: #dcfce7; color: #166534; }
    .status-afgewezen { background: #fee2e2; color: #991b1b; }
    .status-concept { background: #f3f4f6; color: #4b5563; }
    .bladeren { display: flex; gap: 1rem; justify-content: center; align-items: center; }
</style>
@endpush
