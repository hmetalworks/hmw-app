@extends('layouts.app')
@section('titel', 'Gestopt')
@section('mainklasse', 'klok')
@include('klokken.stijl')
@section('inhoud')
@include('klokken.kop', ['opdracht' => $klok->opdracht, 'onder' => auth()->user()->name])

<div class="gestopt"><span class="vink">✓</span> Gestopt</div>
<div class="klokkaart">
    <div class="rij"><span>Gewerkt</span><strong>{{ $klok->start->format('H:i') }} – {{ $klok->stop->format('H:i') }} · {{ \App\Support\Bedrag::getal($klok->minuten() / 60) }} u</strong></div>
    <div class="rij"><span>Pauze eraf</span><span>{{ $klok->pauzeMinuten() }} min</span></div>
    @if ($waterjetVandaag > 0)
        <div class="rij"><span>Waterjet vandaag</span><strong>{{ $waterjetVandaag }} min</strong></div>
    @endif
    @if ($vandaag !== $klok->minuten())
        <div class="rij"><span>Vandaag op deze opdracht</span><strong>{{ \App\Support\Bedrag::getal($vandaag / 60) }} u</strong></div>
    @endif
</div>
<a class="groteknop verder" href="{{ route('start') }}">Klaar</a>
<p class="uitleg"><a href="{{ route('klokken.wijzigen', $klok) }}">Tijd klopt niet? Aanpassen</a></p>
@endsection
