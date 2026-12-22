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

        <label for="kostprijs">Kostprijs per werkuur (€)</label>
        <input type="text" id="kostprijs" name="kostprijs" inputmode="decimal" value="{{ old('kostprijs', $euro($kostprijs)) }}">
        <p class="zacht">Wat een werkuur je kost: loon, werkgeverslasten en eventueel een deel van huur, machines en verzekeringen.
            Op de offerte: winst = over − uren × kostprijs. Onder dit bedrag per werkuur wordt het bolletje rood.</p>
        @error('kostprijs') <p class="fout">{{ $message }}</p> @enderror

        <label for="tarief">Normaal tarief per werkuur (€)</label>
        <input type="text" id="tarief" name="tarief" inputmode="decimal" value="{{ old('tarief', $euro($tarief)) }}">
        <p class="zacht">Vanaf dit bedrag per werkuur wordt het bolletje groen; daartussen oranje.</p>
        @error('tarief') <p class="fout">{{ $message }}</p> @enderror

        <button type="submit" class="knop">Opslaan</button>
    </form>
</div>
@endsection
