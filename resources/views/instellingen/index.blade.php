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
@endsection
