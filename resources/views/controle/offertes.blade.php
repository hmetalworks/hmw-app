@extends('layouts.app')
@section('titel', 'Offertes naast Gripp')
@section('mainklasse', 'breed')
@section('inhoud')
<div class="kaart">
    <p class="zacht"><a href="{{ route('controle.index') }}">Controle</a> / offertes</p>
    <h1>Offertes nagerekend</h1>
    <p>Elke offerte is door de app opnieuw uitgerekend en naast het totaal uit Gripp gelegd (excl. en incl. btw, tot op de cent).</p>
    <table>
        <tbody>
            <tr><td>Gelijk aan Gripp</td><td class="getal"><strong>{{ $uitkomst['gelijk'] }}</strong></td></tr>
            <tr><td>Afwijkend</td><td class="getal"><strong>{{ count($uitkomst['afwijkend']) }}</strong></td></tr>
            <tr><td>Zonder totaal uit Gripp</td><td class="getal">{{ $uitkomst['zonder_gripp'] }}</td></tr>
        </tbody>
    </table>

    @if ($uitkomst['afwijkend'])
        <div class="blok tabel-scroll">
            <h2>Afwijkend</h2>
            <table>
                <thead><tr><th>Nummer</th><th>Onderwerp</th><th class="getal">App excl.</th><th class="getal">Gripp excl.</th><th class="getal">App incl.</th><th class="getal">Gripp incl.</th></tr></thead>
                <tbody>
                @foreach ($uitkomst['afwijkend'] as $r)
                    <tr>
                        <td><a href="{{ route('offertes.show', $r['nummer']) }}">{{ $r['nummer'] }}</a></td>
                        <td>{{ $r['onderwerp'] }}</td>
                        <td class="getal">{{ \App\Support\Bedrag::tekst($r['app_excl']) }}</td>
                        <td class="getal">{{ \App\Support\Bedrag::tekst($r['gripp_excl']) }}</td>
                        <td class="getal">{{ \App\Support\Bedrag::tekst($r['app_incl']) }}</td>
                        <td class="getal">{{ $r['gripp_incl'] === null ? '—' : \App\Support\Bedrag::tekst($r['gripp_incl']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
