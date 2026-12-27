@extends('layouts.app')
@section('titel', 'Pauze '.$opdracht->nummer)
@section('mainklasse', 'klok')
@include('klokken.stijl')
@section('inhoud')
@include('klokken.kop', ['onder' => auth()->user()->name.' · pauze sinds '.$klok->stop->format('H:i')])

<div class="teller">
    <div class="klein">Klok staat op pauze</div>
    <div class="tijd">❚❚</div>
    <div class="klein">Vandaag op deze opdracht: {{ \App\Support\Bedrag::getal($vandaag / 60) }} u</div>
</div>

<form method="post" action="{{ route('klokken.start', $opdracht->nummer) }}">
    @csrf
    <button type="submit" class="groteknop start" style="height:140px">▶&nbsp; VERDER</button>
</form>
<form method="post" action="{{ route('klokken.klaar') }}">
    @csrf
    <button type="submit" class="groteknop pauze">Klaar met deze opdracht</button>
</form>
@endsection
