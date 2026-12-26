@extends('layouts.app')
@section('titel', 'Opdracht '.$opdracht->nummer)
@section('inhoud')
<div class="kaart">
    <p class="zacht">Opdracht {{ $opdracht->nummer }}</p>
    <h1>{{ $opdracht->onderwerp }}</h1>
    <p>{{ $opdracht->relatie_naam }}</p>
    <p class="zacht">Klokken op deze opdracht komt binnenkort in de app. Schrijf je uren tot dan op de opdrachtbon.</p>
</div>
@endsection
