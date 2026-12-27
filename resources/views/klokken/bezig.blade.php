@extends('layouts.app')
@section('titel', 'Bezig '.$opdracht->nummer)
@section('mainklasse', 'klok')
@include('klokken.stijl')
@section('inhoud')
@include('klokken.kop', ['onder' => auth()->user()->name.' · bezig sinds '.$klok->start->format($klok->start->isToday() ? 'H:i' : 'd-m H:i')])

<div class="teller">
    <div class="klein">Je werkt al</div>
    <div class="tijd" id="teller" data-teller='@json($teller)'>{{ intdiv($klok->minuten(), 60) }}:{{ str_pad((string) ($klok->minuten() % 60), 2, '0', STR_PAD_LEFT) }}</div>
    <div class="klein">uur : minuten · pauzes gaan er automatisch af</div>
</div>

<form method="post" action="{{ route('klokken.pauze') }}">
    @csrf
    <button type="submit" class="groteknop pauze">@include('klokken.icoon', ['i' => 'pauze']) PAUZE</button>
</form>

<form method="post" action="{{ route('klokken.stop') }}">
    @csrf
    <button type="submit" class="groteknop stop">@include('klokken.icoon', ['i' => 'stop']) STOP</button>
</form>

<script>
    // Teller: tijd sinds start min de pauzes van vandaag (en die van eerdere dagen, door de server meegegeven).
    (function () {
        var el = document.getElementById('teller'), t = JSON.parse(el.dataset.teller);
        function tik() {
            var nu = Date.now(), ms = nu - t.start;
            t.pauzes.forEach(function (p) { var b = Math.max(p[0], t.start), e = Math.min(p[1], nu); if (e > b) ms -= e - b; });
            var min = Math.max(0, Math.floor(ms / 60000) - t.eerder);
            el.textContent = Math.floor(min / 60) + ':' + String(min % 60).padStart(2, '0');
        }
        tik(); setInterval(tik, 15000);
    })();
</script>
@endsection
