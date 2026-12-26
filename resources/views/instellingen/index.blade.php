@extends('layouts.app')
@section('titel', 'Instellingen')
@section('mainklasse', 'breed')
@section('inhoud')
@php($euro = fn (int $c) => number_format($c / 100, 2, ',', ''))
<div class="kaart">
    <h1>Instellingen</h1>
    <form method="post" action="{{ route('instellingen.update') }}">
        @csrf
        @method('put')

        <h2 class="blok">Loonkosten</h2>
        <label for="kostprijs">Kostprijs per werkuur (€)</label>
        <input type="text" id="kostprijs" name="kostprijs" inputmode="decimal" value="{{ old('kostprijs', $euro($waarden['kostprijs'])) }}">
        <p class="zacht">Wat een werkuur je kost: loon, werkgeverslasten en eventueel een deel van huur, machines en verzekeringen.
            Op de offerte: winst = over − arbeidsuren × kostprijs.</p>
        @error('kostprijs') <p class="fout">{{ $message }}</p> @enderror

        <h2 class="blok">Graadmeter per werkuur</h2>
        <p class="zacht">Score = (prijs − materiaal, inkoop/uitbesteed werk, waterjet) ÷ arbeidsuren. Onder dit bedrag is de meter rood.</p>
        @foreach (['oranje' => 'Oranje vanaf (€ per uur)', 'groen' => 'Groen vanaf (€ per uur) – ook je doel: "€ x boven/onder"', 'donkergroen' => 'Donkergroen vanaf (€ per uur)', 'max' => 'Meter vol bij (€ per uur)'] as $veld => $tekst)
            <label for="{{ $veld }}">{{ $tekst }}</label>
            <input type="text" id="{{ $veld }}" name="{{ $veld }}" inputmode="decimal" value="{{ old($veld, $euro($waarden[$veld])) }}">
            @error($veld) <p class="fout">{{ $message }}</p> @enderror
        @endforeach

        <button type="submit" class="knop">Opslaan</button>
    </form>
</div>

<div class="kaart">
    <h2>Offerte-PDF</h2>
    <form method="post" action="{{ route('instellingen.handtekening') }}" enctype="multipart/form-data">
        @csrf
        <label for="ondertekenaar">Naam onder de offerte</label>
        <input type="text" id="ondertekenaar" name="ondertekenaar" value="{{ old('ondertekenaar', $ondertekenaar) }}">
        @error('ondertekenaar') <p class="fout">{{ $message }}</p> @enderror

        <label for="handtekening">Handtekening (PNG of JPG, liefst met witte of doorzichtige achtergrond)</label>
        @if ($heeftHandtekening)
            <p><img src="{{ route('instellingen.handtekening.toon') }}" alt="Handtekening" style="height:60px; background:#fff; border:1px solid var(--rand, #ddd); padding:4px"></p>
            <label class="vink"><input type="checkbox" name="handtekening_weg" value="1"> Handtekening weghalen</label>
        @else
            <p class="zacht">Nog geen handtekening: de PDF heeft dan alleen de naam.</p>
        @endif
        <input type="file" id="handtekening" name="handtekening" accept="image/png,image/jpeg">
        @error('handtekening') <p class="fout">{{ $message }}</p> @enderror
        <p class="zacht">De handtekening staat alleen op de server, niet in de broncode.</p>

        <button type="submit" class="knop">Opslaan</button>
    </form>
</div>
@endsection
