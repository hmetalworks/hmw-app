@extends('layouts.app')
@section('titel', 'Werkplaats')
@section('mainklasse', 'breed')
@section('inhoud')
<div class="kaart">
    <h1>Werkplaats</h1>
    <p><a href="{{ route('opdrachten.index') }}">Opdrachten</a> · later ook planning, verdeling en uren controleren (zonder prijzen).</p>
</div>
@endsection
