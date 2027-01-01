@extends('layouts.app')
@section('titel', 'Inkoopfacturen')
@section('mainklasse', 'vol')
@php use App\Support\Bedrag; @endphp
@section('inhoud')
<div class="kop">
    <h1>Inkoopfacturen</h1>
    <span class="zacht klein">Tot en met 2026 uit Gripp · vanaf 2027 uit Informer (elk uur bijgewerkt)</span>
</div>

@include('partials.tabbladen', ['tabbladen' => \App\Http\Controllers\InkoopfacturenController::FILTERS, 'actief' => $filter, 'label' => 'Betaalstatus',
    'link' => fn ($f) => route('inkoopfacturen.index', array_filter(['filter' => $f === 'open' ? null : $f, 'zoek' => $zoek, 'jaar' => $jaar]))])

<form method="get" action="{{ route('inkoopfacturen.index') }}" class="zoekbalk" role="search">
    <input type="search" name="zoek" value="{{ $zoek }}" placeholder="Zoek op leverancier, factuurnummer, onderwerp of boekstuk" aria-label="Zoeken">
    <select name="jaar" aria-label="Jaar" onchange="this.form.submit()">
        <option value="">Alle jaren</option>
        @foreach ($jaren as $j)<option value="{{ $j }}" @selected($jaar === $j)>{{ $j }}</option>@endforeach
    </select>
    @if ($filter !== 'open') <input type="hidden" name="filter" value="{{ $filter }}"> @endif
</form>

<p class="zacht klein vftotaal">{{ $totalen->aantal }} facturen · {{ Bedrag::tekst((int) $totalen->excl) }} excl. btw @if ((int) $totalen->open !== 0) · nog open {{ Bedrag::tekst((int) $totalen->open) }} incl. btw @endif</p>

<div class="kaart tabel">
    <div class="tabel-scroll">
    <table>
        <thead><tr><th>Datum</th><th>Leverancier</th><th>Factuurnummer</th><th>Onderwerp</th><th>Status</th><th class="getal">Excl. btw</th><th class="getal">Incl. btw</th><th class="getal">Open</th><th></th></tr></thead>
        <tbody>
        @forelse ($facturen as $f)
            @php $bs = $f->betaalstatus(); $link = route('inkoopfacturen.show', $f); @endphp
            <tr class="klikbaar" data-href="{{ $link }}">
                <td class="zacht">{{ $f->datum->format('d-m-Y') }}</td>
                <td><a href="{{ $link }}">{{ $f->relatie_naam ?? '—' }}</a></td>
                <td>{{ $f->nummer }}</td>
                <td>{{ $f->onderwerp }}</td>
                <td><span class="label betaal-{{ str_replace(' ', '-', $bs) }}">{{ ucfirst($bs) }}</span></td>
                <td class="getal">{{ Bedrag::tekst($f->excl_cent) }}</td>
                <td class="getal">{{ Bedrag::tekst($f->incl_cent) }}</td>
                <td class="getal">{{ $f->open_cent !== 0 && $bs !== 'betaald' ? Bedrag::tekst($f->open_cent) : '' }}</td>
                <td class="zacht klein" title="{{ $f->bron === 'informer' ? 'Uit Informer; PDF staat daar' : 'Bijlagen' }}">{{ $f->bron === 'informer' ? 'Informer' : ($f->bijlagen_count ? '📎'.($f->bijlagen_count > 1 ? $f->bijlagen_count : '') : '') }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="zacht">Geen inkoopfacturen gevonden.</td></tr>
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
