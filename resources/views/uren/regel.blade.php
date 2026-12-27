@extends('layouts.app')
@section('titel', $klok ? 'Regel aanpassen' : 'Regel toevoegen')
@section('inhoud')
<p class="zacht"><a href="{{ route('uren.index', ['dag' => $dag->toDateString()]) }}">‹ Uren controleren</a></p>
<div class="kaart regelkaart">
    <h1>{{ $klok ? 'Regel aanpassen' : 'Regel toevoegen' }}</h1>
    <p class="zacht">{{ $medewerker->name }} · {{ ucfirst($dag->locale('nl')->isoFormat('dddd D MMMM YYYY')) }}
        @if ($klok?->isLopend()) · <strong class="signaal">klok loopt nog</strong>@endif</p>

    <form method="post" action="{{ $klok ? route('uren.bijwerken', $klok) : route('uren.toevoegen') }}">
        @csrf
        @if ($klok) @method('put') @else
            <input type="hidden" name="medewerker" value="{{ $medewerker->id }}">
            <input type="hidden" name="dag" value="{{ $dag->toDateString() }}">
        @endif
        <div class="tijden">
            <div><label for="start">Van</label><input type="time" id="start" name="start" value="{{ old('start', $klok?->start->format('H:i') ?? '07:30') }}" required></div>
            <div><label for="stop">Tot</label><input type="time" id="stop" name="stop" value="{{ old('stop', $klok?->stop?->format('H:i') ?? ($klok ? '' : '16:00')) }}" required></div>
        </div>
        @foreach (['start', 'stop'] as $veld) @error($veld) <p class="fout">{{ $message }}</p> @enderror @endforeach

        <label for="opdracht_id">Opdracht</label>
        <select id="opdracht_id" name="opdracht_id" required>
            @unless ($klok)<option value="">Kies een opdracht…</option>@endunless
            @foreach ($opdrachten as $o)
                <option value="{{ $o->id }}" @selected((int) old('opdracht_id', $klok?->opdracht_id) === $o->id)>{{ $o->nummer }} · {{ $o->onderwerp }}@if ($o->relatie_naam) ({{ $o->relatie_naam }})@endif</option>
            @endforeach
        </select>
        @error('opdracht_id') <p class="fout">{{ $message }}</p> @enderror

        <label for="reden">Waarom? <span class="zacht">(mag leeg)</span></label>
        <input type="text" id="reden" name="reden" maxlength="500" value="{{ old('reden') }}" placeholder="{{ $klok ? 'Bijv. vergeten te stoppen' : 'Bijv. vergeten te klokken' }}">
        <p class="zacht klein">Pauzes gaan er vanzelf af. De oude tijd blijft bewaard en is zichtbaar bij de opdracht.</p>
        <div class="knoppen">
            <button type="submit" class="knop">{{ $klok ? 'Opslaan' : 'Toevoegen' }}</button>
            <a class="knop licht" href="{{ route('uren.index', ['dag' => $dag->toDateString()]) }}">Annuleren</a>
        </div>
    </form>
</div>

@if ($klok)
    <div class="kaart regelkaart">
        <h2>Weghalen</h2>
        <p class="zacht klein">Bijv. per ongeluk gestart. De regel telt dan niet meer mee, maar blijft bewaard.</p>
        <form method="post" action="{{ route('uren.weghalen', $klok) }}" onsubmit="return confirm('Deze regel weghalen?')" class="wegform">
            @csrf @method('delete')
            <input type="text" name="reden_weg" maxlength="500" placeholder="Waarom? (mag leeg)">
            <button type="submit" class="knop gevaar">Weghalen</button>
        </form>
    </div>

    @if ($klok->correcties->isNotEmpty())
        <div class="kaart regelkaart">
            <h2>Eerder aangepast</h2>
            @foreach ($klok->correcties as $c)<div class="zacht klein">{{ $c->tekst() }}</div>@endforeach
        </div>
    @endif
@endif
@endsection

@push('stijl')
<style>
    .regelkaart { max-width: 560px; }
    .regelkaart h1 { margin-bottom: 0; }
    .regelkaart label { display: block; margin-top: 12px; }
    .regelkaart .tijden { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 12px; }
    .regelkaart .tijden input { width: 100%; box-sizing: border-box; font-size: 18px; font-weight: 600; font-family: inherit; padding: .55rem .7rem; border: 1px solid #cfd4db; border-radius: 6px; }
    .regelkaart .knoppen { display: flex; gap: 8px; margin-top: 14px; }
    .regelkaart .wegform { display: flex; gap: 8px; }
    .regelkaart .wegform input { flex: 1; }
    .regelkaart .knoppen .knop, .regelkaart .wegform .knop { width: auto; margin-top: 0; }
    .signaal { color: #b45309; }
    .klein { font-size: 12px; }
</style>
@endpush
