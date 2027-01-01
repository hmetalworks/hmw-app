@extends('layouts.app')
@section('titel', $factuur->nummer ? 'Factuur '.$factuur->nummer : 'Conceptfactuur')
@section('mainklasse', 'vol')
@php use App\Support\Bedrag; $bs = $factuur->betaalstatus(); @endphp
@section('inhoud')
<p><a href="{{ route('verkoopfacturen.index') }}">← Verkoopfacturen</a></p>
<div class="kop">
    <div>
        <h1>{{ $factuur->nummer ? 'Factuur '.$factuur->nummer : 'Conceptfactuur' }}</h1>
        <div class="zacht">{{ $factuur->onderwerp }}</div>
    </div>
    @if ($factuur->bron === 'app' && $factuur->informer_id)
        <a class="knop klein licht" href="{{ route('verkoopfacturen.informer', $factuur) }}" target="_blank" rel="noopener">Open in Informer</a>
    @elseif ($factuur->pdf_url && $factuur->nummer)
        <a class="knop klein licht" href="{{ route('verkoopfacturen.pdf', $factuur->nummer) }}" target="_blank" rel="noopener">PDF (uit Gripp)</a>
    @endif
</div>

<div class="kaart vfkop">
    <dl>
        <div><dt>Klant</dt><dd>@if ($factuur->relatie)<a href="{{ route('relaties.show', $factuur->relatie) }}">{{ $factuur->relatie_naam }}</a>@else{{ $factuur->relatie_naam ?? '—' }}@endif
            @if ($factuur->contactpersoon_naam)<span class="zacht"> · {{ $factuur->contactpersoon_naam }}</span>@endif</dd></div>
        <div><dt>Datum</dt><dd>{{ $factuur->datum->format('d-m-Y') }}</dd></div>
        <div><dt>Vervaldatum</dt><dd>{{ $factuur->vervaldatum?->format('d-m-Y') ?? '—' }}</dd></div>
        <div><dt>Status</dt><dd><span class="label betaal-{{ str_replace(' ', '-', $bs) }}">{{ ucfirst($bs) }}</span>
            @if ($factuur->open_cent !== 0 && $bs !== 'betaald')<span class="zacht"> · open {{ Bedrag::tekst($factuur->open_cent) }}</span>@endif</dd></div>
        @if ($factuur->klantreferentie)<div><dt>Uw referentie</dt><dd>{{ $factuur->klantreferentie }}</dd></div>@endif
        @if ($factuur->opdracht)<div><dt>Opdracht</dt><dd><a href="{{ route('opdrachten.show', $factuur->opdracht->nummer) }}">{{ $factuur->opdracht->nummer }}</a></dd></div>@endif
    </dl>
    @if ($factuur->omschrijving)<p class="vfoms">{!! nl2br(e($factuur->omschrijving)) !!}</p>@endif
</div>

<div class="kaart tabel">
    <div class="tabel-scroll">
    <table class="vfregels">
        <thead><tr><th>Omschrijving</th><th class="getal">Aantal</th><th>Eenheid</th><th class="getal">Prijs</th><th class="getal">Korting</th><th class="getal">Btw</th><th>Grootboek</th><th class="getal">Totaal</th></tr></thead>
        <tbody>
        @foreach ($factuur->regels as $r)
            @if ($r->is_groep)
                <tr class="groep"><td colspan="8"><strong>{{ $r->naam }}</strong>@if ($r->omschrijving)<div class="zacht klein">{!! nl2br(e($r->omschrijving)) !!}</div>@endif</td></tr>
            @else
                <tr>
                    <td>{{ $r->naam }}@if ($r->omschrijving)<div class="zacht klein">{!! nl2br(e($r->omschrijving)) !!}</div>@endif</td>
                    <td class="getal">{{ Bedrag::getal($r->aantal, 4) }}</td>
                    <td class="zacht">{{ $r->eenheid }}</td>
                    <td class="getal">{{ Bedrag::tekst($r->prijs_cent) }}</td>
                    <td class="getal">{{ $r->korting_procent ? Bedrag::getal($r->korting_procent).'%' : '' }}</td>
                    <td class="getal">{{ Bedrag::getal($r->btw_procent) }}%</td>
                    <td class="zacht">{{ $r->grootboek }}</td>
                    <td class="getal">{{ Bedrag::tekst($r->totaalCent()) }}</td>
                </tr>
            @endif
        @endforeach
        </tbody>
        <tfoot>
            <tr><td colspan="7">Totaal excl. btw</td><td class="getal">{{ Bedrag::tekst($factuur->excl_cent) }}</td></tr>
            <tr><td colspan="7">Btw</td><td class="getal">{{ Bedrag::tekst($factuur->btwCent()) }}</td></tr>
            <tr class="eind"><td colspan="7">Totaal incl. btw</td><td class="getal">{{ Bedrag::tekst($factuur->incl_cent) }}</td></tr>
        </tfoot>
    </table>
    </div>
</div>
@endsection

@push('stijl')
<style>
    .vfkop dl { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: .75rem 1.5rem; margin: 0; }
    .vfkop dt { font-size: 12px; color: var(--zacht); } .vfkop dd { margin: 2px 0 0; font-weight: 500; }
    .vfoms { margin: 1rem 0 0; color: #374151; }
    .vfregels tr.groep td { background: #f9fafb; }
    .vfregels tfoot td { font-weight: 500; } .vfregels tfoot tr.eind td { font-weight: 700; }
    .betaal-betaald { color: #1f6b3a; } .betaal-betaald::before { background: #2e9150; }
    .betaal-open { color: #1d4f8a; } .betaal-open::before { background: #2f6fbf; }
    .betaal-te-laat { color: #991b1b; } .betaal-te-laat::before { background: #c63c3c; }
    .kaart.tabel { margin-top: 1rem; }
</style>
@endpush
