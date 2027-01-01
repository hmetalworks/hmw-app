@extends('layouts.app')
@section('titel', 'Verkoopfacturen')
@section('mainklasse', 'vol')
@php use App\Support\Bedrag; @endphp
@section('inhoud')
<div class="kop">
    <h1>Verkoopfacturen</h1>
    <form method="post" action="{{ route('verkoopfacturen.bijwerken') }}">@csrf
        <button class="knop klein licht" type="submit">Bijwerken uit Informer</button>
    </form>
</div>

<form method="get" action="{{ route('verkoopfacturen.index') }}" class="zoekbalk" role="search">
    <input type="search" name="zoek" value="{{ $zoek }}" placeholder="Zoek op nummer, klant, onderwerp of referentie" aria-label="Zoeken">
    <select name="jaar" aria-label="Jaar" onchange="this.form.submit()">
        <option value="">Alle jaren</option>
        @foreach ($jaren as $j)<option value="{{ $j }}" @selected($jaar === $j)>{{ $j }}</option>@endforeach
    </select>
    @if ($filter) <input type="hidden" name="filter" value="{{ $filter }}"> @endif
    <nav class="filters" aria-label="Filter op betaalstatus">
        <a href="{{ route('verkoopfacturen.index', array_filter(['zoek' => $zoek, 'jaar' => $jaar])) }}" @class(['aan' => ! $filter])>Alle</a>
        @foreach (\App\Http\Controllers\VerkoopfacturenController::FILTERS as $f => $naam)
            <a href="{{ route('verkoopfacturen.index', array_filter(['zoek' => $zoek, 'jaar' => $jaar, 'filter' => $f])) }}" @class(['aan' => $filter === $f])>{{ $naam }}</a>
        @endforeach
    </nav>
</form>

<p class="zacht klein vftotaal">{{ $totalen->aantal }} facturen · {{ Bedrag::tekst((int) $totalen->excl) }} excl. btw @if ((int) $totalen->open !== 0) · nog open {{ Bedrag::tekst((int) $totalen->open) }} incl. btw @endif</p>

<div class="kaart tabel">
    <div class="tabel-scroll">
    <table>
        <thead><tr><th>Nummer</th><th>Datum</th><th>Klant</th><th>Onderwerp</th><th>Status</th><th class="getal">Excl. btw</th><th class="getal">Incl. btw</th><th class="getal">Open</th></tr></thead>
        <tbody>
        @forelse ($facturen as $f)
            @php $bs = $f->betaalstatus(); @endphp
            @php $link = $f->nummer ? route('verkoopfacturen.show', $f->nummer) : ($f->pdf_url ?: ($f->opdracht ? route('opdrachten.show', $f->opdracht->nummer) : config('informer.scherm'))); @endphp
            <tr class="klikbaar" data-href="{{ $link }}">
                <td class="nr"><a href="{{ $link }}">{{ $f->nummer ?? 'concept' }}</a></td>
                <td class="zacht">{{ $f->datum->format('d-m-Y') }}</td>
                <td>{{ $f->relatie_naam }}</td>
                <td>{{ $f->onderwerp }}</td>
                <td><span class="label betaal-{{ str_replace(' ', '-', $bs) }}">{{ ucfirst($bs) }}</span></td>
                <td class="getal">{{ Bedrag::tekst($f->excl_cent) }}</td>
                <td class="getal">{{ Bedrag::tekst($f->incl_cent) }}</td>
                <td class="getal">{{ $f->open_cent !== 0 && $bs !== 'betaald' ? Bedrag::tekst($f->open_cent) : '' }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="zacht">Geen facturen gevonden.@if (! $zoek && ! $jaar && ! $filter) De facturen komen hier na de Gripp-sync (onderdeel verkoopfacturen).@endif</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>

@if ($facturen->hasPages())
    <p class="bladeren">
        @if ($facturen->onFirstPage()) <span class="zacht">← Vorige</span> @else <a href="{{ $facturen->previousPageUrl() }}">← Vorige</a> @endif
        <span class="zacht">Pagina {{ $facturen->currentPage() }} van {{ $facturen->lastPage() }}</span>
        @if ($facturen->hasMorePages()) <a href="{{ $facturen->nextPageUrl() }}">Volgende →</a> @else <span class="zacht">Volgende →</span> @endif
    </p>
@endif
@endsection

@push('stijl')
<style>
    .zoekbalk select { width: auto; }
    .vftotaal { margin: -.25rem 0 .75rem; }
    .betaal-betaald { color: #1f6b3a; } .betaal-betaald::before { background: #2e9150; }
    .betaal-open { color: #1d4f8a; } .betaal-open::before { background: #2f6fbf; }
    .betaal-te-laat { color: #991b1b; } .betaal-te-laat::before { background: #c63c3c; }
</style>
@endpush
