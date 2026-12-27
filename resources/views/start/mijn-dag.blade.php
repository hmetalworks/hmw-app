@extends('layouts.app')
@section('titel', 'Mijn dag')
@section('mainklasse', 'klok')
@include('klokken.stijl')
@section('inhoud')
@php $lopend = auth()->user()->lopendeKlok(); $pauze = $lopend ? null : auth()->user()->gepauzeerdeKlok(); @endphp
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
@else
    <div class="klokkaart">
        <strong>Scan de QR-code op de opdrachtbon</strong> met de camera van je telefoon om te starten.
        <div class="klein" style="margin-top:6px">Later staan hier ook de klussen waarop Iwan je heeft ingedeeld.</div>
    </div>
@endif

<a class="groteknop pauze" href="{{ route('klokken.mijn') }}">Mijn uren</a>
@endsection
