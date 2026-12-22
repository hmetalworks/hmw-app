@extends('layouts.app')
@section('titel', 'Nieuwe offerte')
@section('mainklasse', 'breed')
@section('inhoud')
<div class="kaart">
    <p class="zacht"><a href="{{ route('offertes.index') }}">Offertes</a> / nieuw</p>
    <h1>Nieuwe offerte <span class="zacht">{{ $volgendNummer }}</span></h1>

    <form method="post" action="{{ route('offertes.store') }}">
        @csrf
        @include('offertes.kopvelden', ['offerte' => null])

        <p class="zacht">De offerte start met één groep uit pakket 19 "A-Opdracht / offerte calculeren". Nummer: eigen reeks van de app (vanaf 20000).</p>
        <button type="submit" class="knop">Offerte aanmaken</button>
    </form>
</div>
@endsection
