@extends('layouts.app')
@section('titel', 'Mijn week')
@section('mainklasse', 'klok')
@include('klokken.stijl')
@php
    $g = fn ($u) => rtrim(rtrim(number_format((float) $u, 1, ',', '.'), '0'), ',');
    $vandaag = today()->toDateString();
@endphp
@section('inhoud')
<div class="klokkop">
    <div class="nr">{{ $maandag->locale('nl')->isoFormat('D MMM') }} – {{ $maandag->addDays(4)->locale('nl')->isoFormat('D MMM') }}</div>
    <h1>Mijn week {{ $maandag->isoWeek() }}</h1>
</div>
<div class="weeknav">
    <a href="{{ route('mijnweek.index', ['week' => $vorige]) }}">‹ Week {{ $maandag->subWeek()->isoWeek() }}</a>
    <a href="{{ route('mijnweek.index', ['week' => $volgende]) }}">Week {{ $maandag->addWeek()->isoWeek() }} ›</a>
</div>

@if (! $mens)
    <div class="klokkaart">Je staat nog niet in de planning. Vraag op kantoor of ze je inlog koppelen bij Planning › Capaciteit.</div>
@else
    @foreach ($dagen as $d)
        @php $k = $d['dag']->toDateString(); @endphp
        <section @class(['wkdag', 'vandaag' => $k === $vandaag])>
            <div class="wkdag-kop">
                <strong>{{ ucfirst($d['dag']->locale('nl')->isoFormat('dddd D MMM')) }}</strong>
                @if ($k === $vandaag) <span class="label">vandaag</span> @endif
                @if ($d['klussen']->isNotEmpty()) <span class="wkdag-uren">{{ $g($d['klussen']->sum('uren')) }} u</span> @endif
            </div>
            @if ($d['dicht'] !== null)
                <div class="wkdag-leeg dicht">Dicht{{ $d['dicht'] ? ' · '.$d['dicht'] : '' }}</div>
            @elseif ($d['vrij'])
                <div class="wkdag-leeg">Vrij</div>
            @elseif ($d['klussen']->isEmpty())
                <div class="wkdag-leeg">Nog niets ingepland</div>
            @endif
            @foreach ($d['klussen'] as $v)
                @php $o = $v->opdracht; $montageHier = $o->montage_datum?->toDateString() === $k; @endphp
                <div class="wkklus">
                    <div class="wkklus-kop"><span>{{ $o->nummer }}@if ($o->relatie_naam) · {{ $o->relatie_naam }}@endif</span><strong>{{ $g($v->uren) }} u</strong></div>
                    <div class="naam">{{ $o->onderwerp }}</div>
                    <div class="wkklus-data">
                        @if ($montageHier) <span class="mont">🔧 Montage{{ $o->montage_tijd ? ' '.$o->montage_tijd : '' }}</span> @endif
                        @if ($o->leverdatum) <span>Lever {{ $o->leverdatum->locale('nl')->isoFormat('dd D-M') }}</span> @endif
                    </div>
                    <a class="wkstart" href="{{ route('klokken.opdracht', $o->nummer) }}">Start klokken</a>
                </div>
            @endforeach
        </section>
    @endforeach
@endif

<a class="groteknop pauze" href="{{ route('start') }}">Terug naar Mijn dag</a>
@endsection

@push('stijl')
<style>
    .weeknav { display: flex; justify-content: space-between; margin: .25rem 0 1rem; font-weight: 600; }
    .wkdag { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 12px; margin-bottom: 10px; }
    .wkdag.vandaag { border: 2px solid #1d4ed8; }
    .wkdag-kop { display: flex; align-items: center; gap: 8px; font-size: 16px; }
    .wkdag-kop .label { background: #dbeafe; color: #1e3a8a; border-radius: 999px; padding: 1px 8px; font-size: 12px; font-weight: 600; }
    .wkdag-uren { margin-left: auto; font-weight: 700; }
    .wkdag-leeg { color: #6b7280; margin-top: 6px; }
    .wkdag-leeg.dicht { color: #991b1b; font-weight: 600; }
    .wkklus { border-top: 1px solid #eef0f3; margin-top: 10px; padding-top: 10px; }
    .wkklus-kop { display: flex; justify-content: space-between; gap: 8px; font-size: 13px; color: #4b5563; }
    .wkklus-kop strong { color: #111827; font-size: 15px; white-space: nowrap; }
    .wkklus .naam { font-size: 17px; font-weight: 700; line-height: 1.25; margin-top: 2px; }
    .wkklus-data { display: flex; flex-wrap: wrap; gap: 10px; font-size: 13px; color: #b45309; font-weight: 600; margin-top: 4px; }
    .wkklus-data .mont { color: #6d28d9; }
    .wkstart { display: flex; align-items: center; justify-content: center; height: 48px; margin-top: 10px; border-radius: 10px; background: #15803d; color: #fff; font-weight: 700; font-size: 17px; }
    .groteknop.pauze + .groteknop.pauze { margin-top: .5rem; }
</style>
@endpush
