@extends('layouts.app')
@section('titel', 'Groep wijzigen')
@section('mainklasse', 'breed')
@section('inhoud')
<div class="kaart">
    <p class="zacht"><a href="{{ route('offertes.index') }}">Offertes</a> / <a href="{{ route('offertes.show', $offerte->nummer) }}">{{ $offerte->nummer }}</a> / groep wijzigen</p>
    <h1>Groep wijzigen</h1>

    <form method="post" action="{{ route('offertes.groepen.update', [$offerte->nummer, $groep->id]) }}">
        @csrf
        @method('put')

        <label for="naam">Naam (staat vet op de offerte)</label>
        <input type="text" id="naam" name="naam" value="{{ old('naam', $groep->naam) }}">

        <label for="omschrijving">Omschrijving voor de klant</label>
        <textarea id="omschrijving" name="omschrijving" rows="8">{{ old('omschrijving', $groep->omschrijving) }}</textarea>
        <p class="zacht">Dit ziet de klant onder de naam op de offerte. Een nieuwe regel (Enter) blijft een nieuwe regel.</p>

        <label for="aantal">Aantal (stuks)</label>
        <input type="text" id="aantal" name="aantal" inputmode="decimal" value="{{ old('aantal', \App\Support\Bedrag::getal((string) $groep->aantal, 10)) }}">
        @error('aantal') <p class="fout">{{ $message }}</p> @enderror
        <label class="vinkje"><input type="checkbox" name="schalen" value="1" @checked(old('schalen', true))> Aantallen van de regels mee laten schalen (zoals Gripp)</label>
        <p class="zacht">De regels zijn totalen voor de hele groep. Van 1 naar 17 stuks: 12 uur arbeid wordt 204 uur, 93,2 kg wordt 1.584,4 kg.
            Daarna pas je de regels zelf aan (bijv. minder uren per stuk bij een grotere serie). Uitvinken: alleen het aantal op de offerte verandert.</p>

        <button type="submit" class="knop">Opslaan</button>
    </form>
</div>
@endsection
