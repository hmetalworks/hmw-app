@extends('layouts.app')
@section('titel', 'Nieuwe opdracht')
@section('mainklasse', 'breed')
@section('inhoud')
<div class="kaart">
    <p class="zacht"><a href="{{ route('opdrachten.index') }}">Opdrachten</a> / nieuw</p>
    <h1>Nieuwe opdracht <span class="zacht">{{ $volgendNummer }}</span></h1>

    <form method="post" action="{{ route('opdrachten.store') }}">
        @csrf
        @include('opdrachten.kopvelden', ['opdracht' => null])

        <p class="zacht">De opdracht start met één groep uit pakket 19 "A-Opdracht / offerte calculeren". Het nummer komt uit dezelfde reeks als de offertes en wordt pas vastgelegd bij Opslaan.</p>
        <button type="submit" class="knop">Opdracht aanmaken</button>
    </form>
</div>
@endsection
