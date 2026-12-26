@extends('layouts.app')
@section('titel', 'Opdracht '.$opdracht->nummer.' wijzigen')
@section('mainklasse', 'breed')
@section('inhoud')
<div class="kaart">
    <p class="zacht"><a href="{{ route('opdrachten.index') }}">Opdrachten</a> / <a href="{{ route('opdrachten.show', $opdracht->nummer) }}">{{ $opdracht->nummer }}</a> / wijzigen</p>
    <h1>Opdracht {{ $opdracht->nummer }} wijzigen</h1>

    <form method="post" action="{{ route('opdrachten.update', $opdracht->nummer) }}">
        @csrf
        @method('put')
        @include('opdrachten.kopvelden', ['opdracht' => $opdracht])
        <button type="submit" class="knop">Opslaan</button>
    </form>

    @include('verwijderen', [
        'actie' => route('opdrachten.destroy', $opdracht->nummer),
        'vraag' => "Opdracht {$opdracht->nummer} – {$opdracht->onderwerp} echt verwijderen?\n\nDit kan niet ongedaan worden gemaakt. Het nummer wordt niet opnieuw gebruikt.",
        'knop' => 'Opdracht verwijderen',
    ])
</div>
@endsection
