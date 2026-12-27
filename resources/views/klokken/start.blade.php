@extends('layouts.app')
@section('titel', 'Klokken '.$opdracht->nummer)
@section('mainklasse', 'klok')
@include('klokken.stijl')
@section('inhoud')
@include('klokken.kop', ['onder' => 'Hoi '.auth()->user()->name.($opdracht->leverdatum ? ' · leverdatum '.$opdracht->leverdatum->locale('nl')->isoFormat('dd DD-MM') : '')])

@if ($opdracht->gearchiveerd_op)
    <div class="klokkaart waarschuwing">Deze opdracht is afgerond. Klokken kan niet meer.</div>
    <a class="groteknop pauze" href="{{ route('start') }}">Naar Mijn dag</a>
@elseif ($opdracht->isGereed())
    <div class="klokkaart waarschuwing"><strong>Reeds afgerond.</strong> Deze opdracht is gereed gemeld op {{ $opdracht->gereed_op->format('d-m') }}. Klokken kan niet meer.
        <div class="klein" style="margin-top:6px">Moet er toch nog aan gewerkt worden? Vraag Iwan om de opdracht te heropenen.</div></div>
    <a class="groteknop pauze" href="{{ route('start') }}">Naar Mijn dag</a>
@else
    @if ($lopend)
        <div class="klokkaart waarschuwing">Je klok loopt nog op <strong>{{ $lopend->opdracht->nummer }} · {{ $lopend->opdracht->onderwerp }}</strong>
            (sinds {{ $lopend->start->format('H:i') }}). Met Start stop je die en begin je hier.</div>
    @endif
    <form method="post" action="{{ route('klokken.start', $opdracht->nummer) }}">
        @csrf
        <button type="submit" class="groteknop start">@include('klokken.icoon', ['i' => 'start']) START</button>
    </form>
    <p class="uitleg">Tik op start als je begint aan deze opdracht</p>
@endif
@endsection
