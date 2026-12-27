@extends('layouts.app')
@section('titel', 'Tijd aanpassen')
@section('mainklasse', 'klok')
@include('klokken.stijl')
@section('inhoud')
<div class="klokkop">
    <div class="nr"><a href="{{ route('klokken.mijn') }}">‹ Mijn uren</a></div>
    <h1>Tijd aanpassen</h1>
    <p>{{ $klok->opdracht->nummer }} · {{ $klok->opdracht->onderwerp }}</p>
    <p>{{ ucfirst($klok->start->locale('nl')->isoFormat('dddd D MMMM')) }}</p>
</div>

<form method="post" action="{{ route('klokken.bijwerken', $klok) }}" class="klokkaart tijdform">
    @csrf
    @method('put')
    <div class="tweetijden">
        <div><label for="start">Van</label><input type="time" id="start" name="start" value="{{ old('start', $klok->start->format('H:i')) }}" required></div>
        <div><label for="stop">Tot</label><input type="time" id="stop" name="stop" value="{{ old('stop', $klok->stop->format('H:i')) }}" required></div>
    </div>
    @foreach (['start', 'stop'] as $veld) @error($veld) <p class="fout">{{ $message }}</p> @enderror @endforeach
    <label for="reden">Waarom? <span class="zacht" style="font-weight:400">(mag leeg)</span></label>
    <input type="text" id="reden" name="reden" maxlength="500" value="{{ old('reden') }}" placeholder="Bijv. vergeten te stoppen">
    <p class="klein">Pauzes gaan er vanzelf af.</p>
    <button type="submit" class="groteknop verder">Opslaan</button>
</form>

<p class="uitleg"><a href="{{ route('klokken.gestopt', $klok) }}">Opmerking of foto toevoegen</a></p>

@if ($klok->correcties->isNotEmpty())
    <div class="klokkaart">
        <strong>Eerder aangepast</strong>
        @foreach ($klok->correcties as $c)
            <div class="klein" style="margin-top:6px">{{ $c->created_at->format('d-m H:i') }} door {{ $c->user->name }}: was {{ $c->oud_start->format('H:i') }}–{{ $c->oud_stop?->format('H:i') ?? 'loopt' }}@if ($c->reden) · {{ $c->reden }}@endif</div>
        @endforeach
    </div>
@endif
@endsection

@push('stijl')
<style>
    .tijdform label { margin-top: .5rem; font-size: 15px; }
    .tweetijden { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 12px; }
    .tweetijden > div { min-width: 0; }
    .tijdform input[type=time] { width: 100%; min-width: 0; box-sizing: border-box; font-size: 22px; font-weight: 700; padding: .5rem .6rem; border: 1px solid #cfd4db; border-radius: 10px; font-family: inherit; }
    .tijdform input[type=text] { font-size: 16px; padding: .7rem; }
</style>
@endpush
