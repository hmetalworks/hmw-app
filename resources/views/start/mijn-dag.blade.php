@extends('layouts.app')
@section('titel', 'Mijn dag')
@section('inhoud')
<div class="kaart">
    <h1>Mijn dag</h1>
    <p>Hoi {{ auth()->user()->name }}. Hier komt later je planning en het klokken.</p>
</div>
@endsection
