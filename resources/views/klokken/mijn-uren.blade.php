@extends('layouts.app')
@section('titel', 'Mijn uren')
@section('mainklasse', 'klok')
@include('klokken.stijl')
@section('inhoud')
<div class="klokkop">
    <div class="nr"><a href="{{ route('start') }}">‹ Mijn dag</a></div>
    <h1>Mijn uren</h1>
    <p>De laatste 7 dagen. Klopt een tijd niet? Tik erop om hem aan te passen.</p>
</div>

@forelse ($dagen as $datum => $regels)
    <div class="klokkaart">
        <div class="rij"><strong>{{ ucfirst(\Carbon\Carbon::parse($datum)->locale('nl')->isoFormat('dddd D MMMM')) }}</strong>
            <strong>{{ \App\Support\Bedrag::getal($regels->sum(fn ($k) => $k->minuten()) / 60) }} u</strong></div>
        @foreach ($regels as $k)
            @php $kan = $k->magWijzigenDoor(auth()->user()); @endphp
            <a class="urenregel{{ $kan ? '' : ' uit' }}" @if ($kan) href="{{ route('klokken.wijzigen', $k) }}" @endif>
                <span><span class="tijden">{{ $k->start->format('H:i') }} – {{ $k->isLopend() ? 'loopt' : $k->stop->format('H:i') }}</span>
                    <span class="klein">{{ $k->opdracht->nummer }} · {{ $k->opdracht->onderwerp }}@foreach ($k->waterjet as $w) · waterjet {{ $w->tekst() }} @endforeach @if ($k->opmerking || $k->fotos->isNotEmpty()) · opmerking @endif @if ($k->correcties->isNotEmpty()) · <em>aangepast</em>@endif @if ($k->isVastgelegd()) · goedgekeurd @endif</span></span>
                <span class="uren">{{ \App\Support\Bedrag::getal($k->minuten() / 60) }} u @if ($kan)<span class="pijl">›</span>@endif</span>
            </a>
        @endforeach
    </div>
@empty
    <div class="klokkaart">De laatste 7 dagen heb je niet geklokt.</div>
@endforelse
@endsection

@push('stijl')
<style>
    .urenregel { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 0; border-top: 1px solid #eef0f3; color: inherit; }
    .urenregel:hover { text-decoration: none; }
    .urenregel > span:first-child { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
    .urenregel .tijden { font-size: 18px; font-weight: 700; font-variant-numeric: tabular-nums; }
    .urenregel .uren { font-size: 16px; font-weight: 600; white-space: nowrap; }
    .urenregel .pijl { color: var(--zacht); font-size: 22px; margin-left: 6px; }
    .urenregel.uit { color: var(--zacht); }
</style>
@endpush
