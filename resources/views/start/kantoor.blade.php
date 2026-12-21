@extends('layouts.app')
@section('titel', 'Kantoor')
@section('mainklasse', 'breed')
@section('inhoud')
<div class="kaart">
    <h1>Welkom, {{ auth()->user()->name }}</h1>
    <p>Je bent ingelogd als <strong>Kantoor</strong>. Hier komt later de homepagina <em>Vandaag</em>.</p>
    <p><a href="{{ route('werkplaats.start') }}">Bekijk de werkplaats-pagina</a></p>
</div>
@endsection
