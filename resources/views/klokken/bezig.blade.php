@extends('layouts.app')
@section('titel', 'Bezig '.$opdracht->nummer)
@section('mainklasse', 'klok')
@include('klokken.stijl')
@section('inhoud')
@include('klokken.kop', ['onder' => auth()->user()->name.' · bezig sinds '.$klok->start->format($klok->start->isToday() ? 'H:i' : 'd-m H:i')])

<div class="teller">
    @php $totaal = intdiv($teller['basis'], 60) + $klok->minuten(); @endphp
    <div class="klein">{{ $teller['basis'] > 0 ? 'Vandaag op deze opdracht' : 'Je werkt al' }}</div>
    <div class="tijd" id="teller" data-teller='@json($teller)'>{{ intdiv($totaal, 60) }}:{{ str_pad((string) ($totaal % 60), 2, '0', STR_PAD_LEFT) }}:00</div>
    <div class="klein">uur : min : sec · pauzes gaan er automatisch af</div>
    @if ($waterjetVandaag->isNotEmpty())
        <div class="waterjetregel">Waterjet vandaag <strong>{{ $waterjetVandaag->sum('minuten') }} min</strong>
            <div class="klein">{{ $waterjetVandaag->map->tekst()->implode(' · ') }}</div></div>
    @endif
</div>

<a class="groteknop waterjet" href="{{ route('klokken.waterjet') }}">@include('klokken.icoon', ['i' => 'waterjet']) WATERJET-TIJD</a>

<form method="post" action="{{ route('klokken.pauze') }}">
    @csrf
    <button type="submit" class="groteknop pauze">@include('klokken.icoon', ['i' => 'pauze']) PAUZE</button>
</form>

<form method="post" action="{{ route('klokken.stop') }}">
    @csrf
    <button type="submit" class="groteknop stop">@include('klokken.icoon', ['i' => 'stop']) STOP</button>
</form>

<script>
    // Teller (per seconde, zodat je ziet dat hij loopt): tijd sinds start min de pauzes van vandaag (en die van eerdere dagen, door de server meegegeven).
    (function () {
        var el = document.getElementById('teller'), t = JSON.parse(el.dataset.teller);
        function tik() {
            var nu = Date.now(), ms = nu - t.start;
            t.pauzes.forEach(function (p) { var b = Math.max(p[0], t.start), e = Math.min(p[1], nu); if (e > b) ms -= e - b; });
            var sec = Math.max(0, Math.floor(ms / 1000) - t.eerder * 60) + t.basis;
            el.textContent = Math.floor(sec / 3600) + ':' + String(Math.floor(sec / 60) % 60).padStart(2, '0') + ':' + String(sec % 60).padStart(2, '0');
        }
        tik(); setInterval(tik, 1000);
        // Na wegschuiven/ontgrendelen meteen bijwerken.
        document.addEventListener('visibilitychange', function () { if (!document.hidden) tik(); });
    })();
</script>
<p class="uitleg">De tijd loopt door, ook als je de telefoon wegschuift of vergrendelt.</p>
@endsection
