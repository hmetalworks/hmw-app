@extends('layouts.app')
@section('titel', 'Controle')
@section('mainklasse', 'breed')
@section('inhoud')
<div class="kaart">
    <h1>Controle basisgegevens</h1>
    <p class="zacht">Wat er uit Gripp is overgenomen. Leg dit naast Gripp.</p>
    <p><a href="{{ route('controle.offertes') }}">Alle offertes narekenen en naast Gripp leggen →</a></p>

    <div class="blok">
        <h2>Aantallen</h2>
        <table>
            <tbody>
            @foreach ($aantallen as $regel)
                <tr><td>{{ $regel['naam'] }}</td><td class="getal">{{ $regel['aantal'] }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="blok">
        <h2>Laatste sync vanuit Gripp</h2>
        <div class="tabel-scroll">
        <table>
            <thead><tr><th>Onderdeel</th><th>Gelukt op</th><th class="getal">Nieuw</th><th class="getal">Bijgewerkt</th><th class="getal">Overgeslagen</th><th>Meldingen</th></tr></thead>
            <tbody>
            @foreach ($sync as $regel)
                <tr>
                    <td>{{ $regel['onderdeel'] }}</td>
                    @if ($regel['status'])
                        <td>{{ \Illuminate\Support\Carbon::parse($regel['status']->gelukt_op)->format('d-m-Y H:i') }}</td>
                        <td class="getal">{{ $regel['status']->nieuw }}</td>
                        <td class="getal">{{ $regel['status']->bijgewerkt }}</td>
                        <td class="getal">{{ $regel['status']->overgeslagen }}</td>
                        <td style="white-space: pre-line">{{ $regel['status']->melding }}</td>
                    @else
                        <td colspan="5" class="zacht">Nog niet gesynct</td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
    </div>

    <div class="blok">
        <h2>Pakketten</h2>
        <div class="tabel-scroll">
        <table>
            <thead><tr><th class="getal">Nr.</th><th>Naam</th><th class="getal">Regels</th><th></th></tr></thead>
            <tbody>
            @forelse ($pakketten as $pakket)
                <tr class="{{ $pakket->gearchiveerd ? 'uit' : '' }}">
                    <td class="getal">{{ $pakket->nummer }}</td>
                    <td>{{ $pakket->naam }}</td>
                    <td class="getal">{{ $pakket->regels_count }}</td>
                    <td><a href="{{ route('controle.pakket', $pakket->nummer) }}">Bekijken</a></td>
                </tr>
            @empty
                <tr><td colspan="4" class="zacht">Nog geen pakketten.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>

    <div class="blok">
        <h2>Logboek <span class="zacht" style="font-weight:400">(verwijderd, laatste 60 dagen)</span></h2>
        <div class="tabel-scroll">
        <table>
            <thead><tr><th>Wanneer</th><th>Door</th><th>Wat</th></tr></thead>
            <tbody>
            @forelse ($logboek as $regel)
                <tr><td class="zacht" style="white-space:nowrap">{{ $regel->created_at->timezone('Europe/Amsterdam')->format('d-m-Y H:i') }}</td><td>{{ $regel->gebruiker }}</td><td>{{ $regel->omschrijving }}</td></tr>
            @empty
                <tr><td colspan="3" class="zacht">Niets verwijderd in de laatste 60 dagen.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
</div>
@endsection
