@extends('layouts.app')
@section('titel', 'Inkoopfactuur '.($factuur->nummer ?? ''))
@section('mainklasse', 'vol')
@php use App\Support\Bedrag; $bs = $factuur->betaalstatus(); @endphp
@section('inhoud')
<p><a href="{{ route('inkoopfacturen.index') }}">← Inkoopfacturen</a></p>
<div class="kop">
    <div>
        <h1>{{ $factuur->relatie_naam ?? 'Inkoopfactuur' }} · {{ $factuur->nummer }}</h1>
        <div class="zacht">{{ $factuur->onderwerp }}</div>
    </div>
    @if ($factuur->bron === 'informer')
        <a class="knop klein licht" href="{{ $factuur->informer_url ?: config('informer.scherm_inkoop') }}" target="_blank" rel="noopener">Open in Informer</a>
    @endif
</div>

<div class="kaart vfkop">
    <dl>
        <div><dt>Leverancier</dt><dd>@if ($factuur->relatie)<a href="{{ route('relaties.show', $factuur->relatie) }}">{{ $factuur->relatie_naam }}</a>@else{{ $factuur->relatie_naam ?? '—' }}@endif</dd></div>
        <div><dt>Factuurnummer</dt><dd>{{ $factuur->nummer ?? '—' }}</dd></div>
        <div><dt>Datum</dt><dd>{{ $factuur->datum->format('d-m-Y') }}</dd></div>
        <div><dt>Vervaldatum</dt><dd>{{ $factuur->vervaldatum?->format('d-m-Y') ?? '—' }}</dd></div>
        <div><dt>Status</dt><dd><span class="label betaal-{{ str_replace(' ', '-', $bs) }}">{{ ucfirst($bs) }}</span>
            @if ($factuur->open_cent !== 0 && $bs !== 'betaald')<span class="zacht"> · open {{ Bedrag::tekst($factuur->open_cent) }}</span>@endif</dd></div>
        @if ($factuur->boekstuk)<div><dt>Boekstuk</dt><dd>{{ $factuur->boekstuk }}</dd></div>@endif
        @if ($factuur->fase)<div><dt>{{ $factuur->bron === 'informer' ? 'Status in Informer' : 'Fase in Gripp' }}</dt><dd>{{ $factuur->fase }}</dd></div>@endif
    </dl>
    @if ($factuur->omschrijving)<p class="vfoms">{!! nl2br(e($factuur->omschrijving)) !!}</p>@endif
</div>

@if ($factuur->bron === 'informer')
<div class="kaart bijlagen"><h2>Bijlage</h2><p class="zacht">De PDF staat in Informer: <a href="{{ $factuur->informer_url ?: config('informer.scherm_inkoop') }}" target="_blank" rel="noopener">Open in Informer</a>.</p></div>
@else
<div class="kaart bijlagen">
    <h2>Bijlagen</h2>
    @forelse ($factuur->bijlagen as $b)
        <div>
            @if ($b->pad)
                <a href="{{ route('inkoopfacturen.bijlage', $b) }}" target="_blank" rel="noopener">{{ $b->naam }}</a>
                <span class="zacht klein">{{ $b->grootte ? Bedrag::getal($b->grootte / 1024, 0).' kB' : '' }}</span>
            @else
                {{ $b->naam }} <span class="zacht klein">· nog niet uit Gripp opgehaald{{ $b->fout ? ' (fout: '.$b->fout.')' : '' }}</span>
            @endif
        </div>
    @empty
        <p class="zacht">Geen bijlage.</p>
    @endforelse
</div>
@endif

<div class="kaart tabel">
    <div class="tabel-scroll">
    <table class="vfregels">
        <thead><tr><th>Omschrijving</th><th class="getal">Aantal</th><th class="getal">Prijs</th><th class="getal">Korting</th><th class="getal">Btw</th><th>Grootboek</th><th>Opdracht</th><th class="getal">Totaal</th></tr></thead>
        <tbody>
        @foreach ($factuur->regels as $r)
            <tr>
                <td>{{ $r->naam }}@if ($r->omschrijving)<div class="zacht klein">{!! nl2br(e($r->omschrijving)) !!}</div>@endif</td>
                <td class="getal">{{ Bedrag::getal($r->aantal, 4) }}</td>
                <td class="getal">{{ Bedrag::tekst($r->prijs_cent) }}</td>
                <td class="getal">{{ $r->korting_procent ? Bedrag::getal($r->korting_procent).'%' : '' }}</td>
                <td class="getal">{{ Bedrag::getal($r->btw_procent) }}%</td>
                <td class="zacht" title="{{ $r->grootboek_naam }}">{{ $r->grootboek }}@if ($r->grootboek_naam) <span class="klein">{{ $r->grootboek_naam }}</span>@endif</td>
                <td>@if ($r->opdracht)<a href="{{ route('opdrachten.show', $r->opdracht->nummer) }}">{{ $r->opdracht->nummer }}</a>@endif</td>
                <td class="getal">{{ Bedrag::tekst($r->totaalCent()) }}</td>
            </tr>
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
    .bijlagen { margin-top: 1rem; } .bijlagen h2 { font-size: 15px; margin: 0 0 .5rem; }
    .vfregels tfoot td { font-weight: 500; } .vfregels tfoot tr.eind td { font-weight: 700; }
    .betaal-betaald { color: #1f6b3a; } .betaal-betaald::before { background: #2e9150; }
    .betaal-open { color: #1d4f8a; } .betaal-open::before { background: #2f6fbf; }
    .betaal-te-laat { color: #991b1b; } .betaal-te-laat::before { background: #c63c3c; }
    .kaart.tabel { margin-top: 1rem; }
</style>
@endpush
