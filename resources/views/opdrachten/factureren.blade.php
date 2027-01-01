@extends('layouts.app')
@section('titel', 'Factureren '.$opdracht->nummer)
@section('mainklasse', 'vol')
@php use App\Support\Bedrag; $t = $factuur->totalen(); @endphp
@section('inhoud')
<p><a href="{{ route('opdrachten.show', $opdracht->nummer) }}">← Opdracht {{ $opdracht->nummer }}</a></p>
<div class="kop">
    <div>
        <h1>Factureren</h1>
        <div class="zacht">{{ $opdracht->onderwerp }} · {{ $opdracht->relatie_naam }}@if ($opdracht->klantreferentie) · referentie {{ $opdracht->klantreferentie }}@endif</div>
    </div>
</div>

@if ($errors->has('informer'))
    <div class="fout-blok">{{ $errors->first('informer') }}</div>
@endif
@unless ($ingesteld)
    <div class="fout-blok">De koppeling met Informer is nog niet ingesteld (API-sleutel). Het voorbeeld klopt wel.</div>
@endunless
@if ($factuur->btwVerlegd && $opdracht->relatie && blank($opdracht->relatie->btw_nummer))
    <div class="let-op">Btw verlegd: de klant heeft nog geen btw-nummer. Dat moet op de factuur;
        vul het eerst in bij <a href="{{ route('relaties.show', $opdracht->relatie) }}">{{ $opdracht->relatie->naam }}</a>.</div>
@endif
@if ($eerder->isNotEmpty())
    <div class="let-op">Op deze opdracht staat al
        @foreach ($eerder as $f){{ $loop->first ? '' : ', ' }}{{ $f->nummer ? 'factuur '.$f->nummer : 'een concept' }} ({{ $f->datum->format('d-m-Y') }}, {{ Bedrag::tekst($f->excl_cent) }})@endforeach.
        Nog een factuur maken kan (bijvoorbeeld een deelfactuur).</div>
@endif

<div class="factuurvak">
    <div class="kaart tabel">
        <div class="tabel-scroll">
        <table class="vfregels">
            <thead><tr><th>Omschrijving</th><th class="getal">Aantal</th><th class="getal">Prijs</th><th class="getal">Korting</th><th class="getal">Totaal</th></tr></thead>
            <tbody>
            @forelse ($factuur->regels as $r)
                @php [$naam, $oms] = array_pad(explode("\n", $r['omschrijving'], 2), 2, null); @endphp
                @if ($r['soort'] === 'groep')
                    <tr class="groep"><td colspan="5"><strong>{{ $naam }}</strong>@if ($oms)<div class="zacht klein">{!! nl2br(e($oms)) !!}</div>@endif</td></tr>
                @else
                    <tr>
                        <td>{{ $naam }}@if ($oms)<div class="zacht klein">{!! nl2br(e($oms)) !!}</div>@endif</td>
                        <td class="getal">{{ Bedrag::getal($r['aantal']) }} {{ $r['eenheid'] }}</td>
                        <td class="getal">{{ Bedrag::tekst($r['prijs_cent']) }}</td>
                        <td class="getal">{{ $r['korting'] ? Bedrag::getal($r['korting']).'%' : '' }}</td>
                        <td class="getal">{{ Bedrag::tekst($r['totaal_cent']) }}</td>
                    </tr>
                @endif
            @empty
                <tr><td colspan="5" class="zacht">Niets te factureren (alleen opties of lege regels).</td></tr>
            @endforelse
            </tbody>
            <tfoot>
                <tr><td colspan="4">Totaal excl. btw</td><td class="getal">{{ Bedrag::tekst($t['excl']) }}</td></tr>
                <tr><td colspan="4">{{ $factuur->btwVerlegd ? 'Btw verlegd' : 'Btw 21%' }}</td><td class="getal">{{ Bedrag::tekst($t['btw']) }}</td></tr>
                <tr class="eind"><td colspan="4">Totaal incl. btw</td><td class="getal">{{ Bedrag::tekst($t['incl']) }}</td></tr>
            </tfoot>
        </table>
        </div>
    </div>

    <form method="post" action="{{ route('opdrachten.factureren.store', $opdracht->nummer) }}" class="kaart factuurform">
        @csrf
        <label>Factuurdatum<input type="date" name="datum" value="{{ old('datum', today()->toDateString()) }}" required></label>
        <label class="vinkje" style="margin-top:.5rem"><input type="checkbox" name="btw_verlegd" value="1" @checked(old('btw_verlegd', $factuur->btwVerlegd))
            onchange="location.href='{{ route('opdrachten.factureren', $opdracht->nummer) }}?verlegd='+(this.checked?1:0)"> Btw verlegd</label>
        <label class="vinkje" style="margin-top:.5rem"><input type="hidden" name="archiveren" value="0"><input type="checkbox" name="archiveren" value="1" @checked(old('archiveren', $eerder->isEmpty()))> Opdracht archiveren</label>
        <p class="zacht klein">Uitvinken bij een deelfactuur: dan blijft de opdracht lopen.</p>
        <p class="zacht klein">Alles op grootboek 8000 (omzet hoge btw); bij btw verlegd op 8200 (omzet 0% btw). Opties tellen niet mee. Groepen zonder "Regels tonen aan klant" staan als één regel.</p>
        <button class="knop" type="submit" @disabled(! $ingesteld || $factuur->regels === [])>Conceptfactuur naar Informer</button>
        <p class="zacht klein">Daarna open je hem in Informer, controleer je hem en verstuur je hem. Dan krijgt hij zijn nummer.</p>
    </form>
</div>
@endsection

@push('stijl')
<style>
    .factuurvak { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 16px; align-items: start; }
    @media (max-width: 900px) { .factuurvak { grid-template-columns: 1fr; } }
    .factuurform label { display: block; font-weight: 600; }
    .factuurform input[type=date] { margin-top: 4px; }
    .vfregels tr.groep td { background: #f9fafb; }
    .vfregels tfoot td { font-weight: 500; } .vfregels tfoot tr.eind td { font-weight: 700; }
    .fout-blok { background: #fee2e2; color: #991b1b; padding: .6rem .8rem; border-radius: 6px; margin-bottom: 1rem; }
    .let-op { background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412; padding: .6rem .8rem; border-radius: 6px; margin-bottom: 1rem; }
</style>
@endpush
