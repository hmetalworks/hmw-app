@extends('layouts.app')
@section('titel', 'Offerte '.$offerte->nummer.' wijzigen')
@section('mainklasse', 'breed')
@section('inhoud')
<div class="kaart">
    <p class="zacht"><a href="{{ route('offertes.index') }}">Offertes</a> / <a href="{{ route('offertes.show', $offerte->nummer) }}">{{ $offerte->nummer }}</a> / wijzigen</p>
    <h1>Offerte {{ $offerte->nummer }} wijzigen</h1>

    <form method="post" action="{{ route('offertes.update', $offerte->nummer) }}">
        @csrf
        @method('put')
        @include('offertes.kopvelden', ['offerte' => $offerte])
        <button type="submit" class="knop">Opslaan</button>
    </form>
</div>
@endsection
