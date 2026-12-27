@extends('layouts.app')
@section('titel', 'Klokken '.$opdracht->nummer)
@section('mainklasse', 'klok')
@include('klokken.stijl')
@section('inhoud')
@include('klokken.kop', ['onder' => 'Hoi '.auth()->user()->name.($opdracht->leverdatum ? ' · leverdatum '.$opdracht->leverdatum->locale('nl')->isoFormat('dd DD-MM') : '')])

@if ($opdracht->gearchiveerd_op)
    <div class="klokkaart waarschuwing">Deze opdracht is afgerond. Klokken kan niet meer.</div>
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
