@extends('layouts.app')
@section('titel', 'Uren controleren')
@section('mainklasse', 'vol')
@php use App\Support\Bedrag; $u = fn (int $min) => Bedrag::getal($min / 60); @endphp
@section('inhoud')
<div class="urenkop">
    <div>
        <h1>Uren controleren</h1>
        <p class="zacht">{{ ucfirst($dag->locale('nl')->isoFormat('dddd D MMMM YYYY')) }} · week {{ $dag->isoWeek() }}
            · werkdag {{ $norm ? $u($norm).' uur' : 'geen (weekend)' }}</p>
    </div>
    <form method="get" action="{{ route('uren.index') }}" class="dagkeuze">
        <a class="knop klein licht" href="{{ route('uren.index', ['dag' => $vorige->toDateString()]) }}" title="Vorige werkdag">‹</a>
        <input type="date" name="dag" value="{{ $dag->toDateString() }}" max="{{ today()->toDateString() }}" onchange="this.form.submit()" aria-label="Dag">
        @if ($volgende)
            <a class="knop klein licht" href="{{ route('uren.index', ['dag' => $volgende->toDateString()]) }}" title="Volgende werkdag">›</a>
        @else
            <span class="knop klein licht" aria-disabled="true" style="opacity:.4">›</span>
        @endif
    </form>
</div>

@php $metSignaal = $rijen->filter(fn ($r) => $r['signalen'])->count(); @endphp
<p class="samenvatting">
    @if ($metSignaal) <span class="signaal">{{ $metSignaal }} {{ $metSignaal === 1 ? 'medewerker' : 'medewerkers' }} met een signaal</span>
    @else <span class="goed">Geen signalen</span> @endif
    · {{ $u($rijen->sum('minuten')) }} uur geklokt in totaal
</p>

<div class="urenlijst">
@forelse ($rijen as $r)
    <section class="urenkaart{{ $r['signalen'] ? ' let-op' : '' }}">
        <div class="urenkaartkop">
            <strong>{{ $r['user']->name }}</strong>
            <span class="totaal">{{ $u($r['minuten']) }} uur @if ($norm) <span class="zacht">/ {{ $u($norm) }}</span>@endif</span>
            @if ($r['waterjet']) <span class="zacht">· waterjet {{ $r['waterjet'] }} min</span> @endif
            <span class="labels">@foreach ($r['signalen'] as $s)<span class="label signaal">{{ $s }}</span>@endforeach</span>
            <a class="toevoegen" href="{{ route('uren.nieuw', ['medewerker' => $r['user']->id, 'dag' => $dag->toDateString()]) }}">+ Regel toevoegen</a>
        </div>
        @if ($r['regels']->isNotEmpty())
            <table class="urentabel">
                <thead><tr><th>Tijd</th><th>Opdracht</th><th class="getal">Uren</th><th>Waterjet</th><th>Opmerking</th><th></th></tr></thead>
                <tbody>
                @foreach ($r['regels'] as $k)
                    <tr class="{{ $k->isLopend() && ! $dag->isToday() ? 'fout-rij' : '' }}">
                        <td class="nowrap">{{ $k->start->format('H:i') }} – {{ $k->isLopend() ? 'loopt' : $k->stop->format($k->stop->isSameDay($k->start) ? 'H:i' : 'd-m H:i') }}
                            @foreach ($k->correcties as $c)<div class="aangepast">{{ $c->tekst() }}</div>@endforeach
                        </td>
                        <td><a href="{{ route('opdrachten.show', $k->opdracht->nummer) }}">{{ $k->opdracht->nummer }}</a> · {{ $k->opdracht->onderwerp }}</td>
                        <td class="getal nowrap">{{ $k->isLopend() && ! $dag->isToday() ? '—' : $u($k->minuten()) }}</td>
                        <td>{!! $k->waterjet->map(fn ($w) => '<span class="nowrap">'.e($w->tekst()).'</span>')->implode('<br>') !!}</td>
                        <td>{{ $k->opmerking }}@if ($k->fotos->isNotEmpty()) <span class="zacht">· {{ $k->fotos->count() }} {{ $k->fotos->count() === 1 ? 'foto' : "foto's" }}</span>@endif</td>
                        <td class="actie">@if ($k->isVastgelegd())<span class="zacht klein" title="Opdracht gereed gemeld: uren goedgekeurd">🔒 gereed</span>@else<a class="knop klein licht" href="{{ route('uren.regel', $k) }}">{{ $k->isLopend() && ! $dag->isToday() ? 'Stop invullen' : 'Aanpassen' }}</a>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>
@empty
    <div class="kaart"><p class="zacht">Er zijn nog geen medewerkers.</p></div>
@endforelse
</div>
<p class="zacht klein">Pauzes (10:00–10:20, 13:00–13:30; vrijdag alleen koffie) zijn eraf. Een signaal voor te weinig of te veel uren komt pas bij meer dan {{ \App\Uren\Dagcontrole::MARGE_MINUTEN }} minuten verschil.
    "Geklokt op een opdracht die niet ingepland was" komt met de planning.</p>
@endsection

@push('stijl')
<style>
    .urenkop { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 12px; }
    .urenkop h1 { margin: 0; }
    .urenkop p { margin: 4px 0 0; }
    .dagkeuze { display: flex; gap: 6px; align-items: center; }
    .dagkeuze input { width: auto; }
    .samenvatting { margin: 14px 0; }
    .signaal { color: #b45309; font-weight: 600; }
    .goed { color: #15803d; font-weight: 600; }
    .urenlijst { display: flex; flex-direction: column; gap: 12px; }
    .urenkaart { background: #fff; border: 1px solid var(--rand); border-radius: 10px; overflow: hidden; }
    .urenkaart.let-op { box-shadow: inset 3px 0 0 #d97706; }
    .urenkaartkop { display: flex; flex-wrap: wrap; gap: 8px 12px; align-items: center; padding: 12px 16px; background: #fafbfc; border-bottom: 1px solid var(--rand); font-size: 15px; }
    .urenkaart:not(:has(table)) .urenkaartkop { border-bottom: 0; }
    .urenkaartkop .labels { display: flex; gap: 6px; flex-wrap: wrap; }
    .label.signaal { background: #fef3c7; color: #92400e; border-radius: 999px; padding: 2px 10px; font-size: 12px; font-weight: 600; }
    .urentabel { font-size: 13px; }
    .urentabel .getal { text-align: right; }
    .urentabel tr.fout-rij td { background: #fff7ed; }
    .urentabel .aangepast { font-size: 12px; color: #b45309; }
    .nowrap { white-space: nowrap; }
    .urenkaartkop .toevoegen { margin-left: auto; font-size: 13px; }
    .urentabel td.actie { text-align: right; width: 1%; white-space: nowrap; }
    .klein { font-size: 12px; }
</style>
@endpush
