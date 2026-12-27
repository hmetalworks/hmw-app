@extends('layouts.app')
@section('titel', 'Werkplaats')
@section('mainklasse', 'breed')
@section('inhoud')
<div class="kaart">
    <h1>Werkplaats</h1>
    <p><a href="{{ route('opdrachten.index') }}">Opdrachten</a> · <a href="{{ route('uren.index') }}">Uren controleren</a> · later ook planning en verdeling (zonder prijzen).</p>
</div>
@endsection
