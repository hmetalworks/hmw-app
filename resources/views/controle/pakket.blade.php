@extends('layouts.app')
@section('titel', 'Pakket '.$pakket->nummer)
@section('mainklasse', 'breed')
@section('inhoud')
<div class="kaart">
    <p><a href="{{ route('controle.index') }}">← Controle</a></p>
    <h1>Pakket {{ $pakket->nummer }}: {{ $pakket->naam }}</h1>
    <p class="zacht">
        Eenheid: {{ $pakket->eenheid?->naam ?? '–' }} ·
        Details verbergen: {{ $pakket->details_verbergen ? 'ja' : 'nee' }}
        @if ($pakket->gearchiveerd) · <strong>Gearchiveerd</strong> @endif
        @if ($pakket->interne_notitie) <br>Interne notitie: {{ $pakket->interne_notitie }} @endif
    </p>

    <div class="tabel-scroll">
    <table>
        <thead>
            <tr>
                <th class="getal">#</th>
                <th>Product</th>
                <th>Omschrijving</th>
                <th class="getal">Aantal</th>
                <th>Eenheid</th>
                <th class="getal">Verkoopprijs</th>
                <th class="getal">Inkoopprijs</th>
                <th class="getal">Korting</th>
                <th>Btw</th>
                <th>Grootboek</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($pakket->regels as $regel)
            <tr>
                <td class="getal">{{ $regel->volgorde }}</td>
                <td>{{ $regel->product->naam }} <span class="zacht">({{ $regel->product->nummer }})</span></td>
                <td style="white-space: pre-line">{{ $regel->omschrijving }}</td>
                <td class="getal">{{ str_replace('.', ',', $regel->aantal) }}</td>
                <td>{{ $regel->eenheid->naam }}</td>
                <td class="getal">{{ \App\Support\Bedrag::tekst($regel->verkoopprijs_cent) }}</td>
                <td class="getal">{{ \App\Support\Bedrag::tekst($regel->inkoopprijs_cent) }}</td>
                <td class="getal">{{ str_replace('.', ',', $regel->korting_procent) }}%</td>
                <td>{{ $regel->product->btwTarief->naam }}</td>
                <td>{{ $regel->product->grootboekrekening?->weergave() ?? '–' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
@endsection
