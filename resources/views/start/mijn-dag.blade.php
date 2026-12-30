@extends('layouts.app')
@section('titel', 'Mijn dag')
@section('mainklasse', 'klok')
@include('klokken.stijl')
@section('inhoud')
@php
    $lopend = auth()->user()->lopendeKlok();
    $pauze = $lopend ? null : auth()->user()->gepauzeerdeKlok();
    $bezigMet = ($lopend ?? $pauze)?->opdracht_id;
    $opdrachten = auth()->user()->mijnOpdrachten()->reject(fn ($o) => $o->id === $bezigMet);
@endphp
<div class="klokkop">
    <div class="nr">{{ ucfirst(now()->locale('nl')->isoFormat('dd D MMMM')) }} · week {{ now()->isoWeek() }}</div>
    <h1>Hoi {{ auth()->user()->name }}</h1>
</div>

@if ($lopend)
    <div class="klokkaart">
        <div class="klein">Bezig sinds {{ $lopend->start->format('H:i') }}</div>
        <div style="font-size:18px;font-weight:700">{{ $lopend->opdracht->nummer }} · {{ $lopend->opdracht->onderwerp }}</div>
        <a class="groteknop verder" href="{{ route('klokken.opdracht', $lopend->opdracht->nummer) }}">Naar de klok</a>
    </div>
@elseif ($pauze)
    <div class="klokkaart">
        <div class="klein">Pauze sinds {{ $pauze->stop->format('H:i') }}</div>
        <div style="font-size:18px;font-weight:700">{{ $pauze->opdracht->nummer }} · {{ $pauze->opdracht->onderwerp }}</div>
        <a class="groteknop verder" href="{{ route('klokken.opdracht', $pauze->opdracht->nummer) }}">Naar de klok</a>
    </div>
@endif

@if ($opdrachten->isNotEmpty())
    <div class="kieskop">Jouw opdrachten</div>
    @foreach ($opdrachten as $o)
        <div class="klokkaart opdrachtkaart">
            <div class="klein">{{ $o->nummer }}@if ($o->relatie_naam) · {{ $o->relatie_naam }}@endif @if ($o->leverdatum) · lever {{ $o->leverdatum->locale('nl')->isoFormat('dd D-M') }}@endif</div>
            <div class="naam">{{ $o->onderwerp }}</div>
            <form method="post" action="{{ route('klokken.start', $o->nummer) }}"
                  @if ($lopend) onsubmit="return confirm('Je klok loopt nog op {{ $lopend->opdracht->nummer }}. Die stoppen en hier beginnen?')" @endif>
                @csrf
                <button type="submit" class="groteknop start kort">@include('klokken.icoon', ['i' => 'start']) START</button>
            </form>
        </div>
    @endforeach
@endif

<div class="klokkaart">
    <strong>Andere klus?</strong> Scan de QR-code op de opdrachtbon met de camera van je telefoon.
</div>

<a class="groteknop pauze" href="{{ route('mijnweek.index') }}">Mijn week</a>
<a class="groteknop pauze" href="{{ route('klokken.mijn') }}">Mijn uren</a>
@endsection

@push('stijl')
<style>
    .kieskop { font-size: 15px; font-weight: 700; margin: 1.25rem 0 .25rem; color: #374151; }
    .opdrachtkaart .naam { font-size: 18px; font-weight: 700; line-height: 1.25; margin-top: 2px; }
    .groteknop.start.kort { height: 56px; font-size: 19px; margin-top: .75rem; }
</style>
@endpush
