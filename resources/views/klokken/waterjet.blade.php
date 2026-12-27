@extends('layouts.app')
@section('titel', 'Waterjet-tijd')
@section('mainklasse', 'klok')
@include('klokken.stijl')
@section('inhoud')
<div class="klokkop compact">
    <div class="nr"><a href="{{ route('klokken.opdracht', $opdracht->nummer) }}">‹ Annuleren</a> · opdracht {{ $opdracht->nummer }} · klok loopt door</div>
    <h1>Waterjet-tijd</h1>
</div>

@php
    use App\Models\Waterjettijd;
    $materiaal = old('materiaal', $vorige?->materiaal);
    $dikteNu = old('dikte') === 'anders' ? 'anders' : (old('dikte') ?? ($vorige?->dikte_mm !== null ? rtrim(rtrim((string) $vorige->dikte_mm, '0'), '.') : null));
    $anders = old('dikte_anders') ?? ($dikteNu && $dikteNu !== 'anders' && ! in_array($dikteNu, Waterjettijd::DIKTES, true) ? str_replace('.', ',', $dikteNu) : '');
    if ($anders !== '' && $dikteNu !== 'anders') { $dikteNu = 'anders'; }
@endphp
<form method="post" action="{{ route('klokken.waterjet.opslaan') }}" id="waterjetform">
    @csrf
    <div class="kieskop">Materiaal</div>
    <div class="kiezen vier">
        @foreach (Waterjettijd::MATERIALEN as $m)
            <label><input type="radio" name="materiaal" value="{{ $m }}" @checked($materiaal === $m)><span>{{ $m }}</span></label>
        @endforeach
    </div>
    @error('materiaal') <p class="fout">{{ $message }}</p> @enderror

    <div class="kieskop">Dikte <span class="zacht">(mm)</span></div>
    <div class="kiezen dikte">
        @foreach (Waterjettijd::DIKTES as $d)
            <label><input type="radio" name="dikte" value="{{ $d }}" @checked($dikteNu === $d)><span>{{ str_replace('.', ',', $d) }}</span></label>
        @endforeach
        <label class="anders"><input type="radio" name="dikte" value="anders" @checked($dikteNu === 'anders')><span>Anders</span></label>
    </div>
    <input type="text" name="dikte_anders" id="dikte_anders" inputmode="decimal" value="{{ $anders }}" placeholder="Dikte in mm, bijv. 25" aria-label="Andere dikte in mm" @if ($dikteNu !== 'anders') hidden @endif>
    @error('dikte') <p class="fout">{{ $message }}</p> @enderror

    <div class="kieskop">Minuten</div>
    <div class="teller" style="margin-top:0">
        <input type="number" name="minuten" id="minuten" inputmode="numeric" min="1" max="600" value="{{ old('minuten', 0) }}" aria-label="Minuten" required>
        <div class="klein">minuten · tik op het getal om te typen</div>
    </div>
    @error('minuten') <p class="fout">{{ $message }}</p> @enderror
    <div class="plusmin">
        @foreach ([1, 5, 15, -1, -5] as $stap)
            <button type="button" data-stap="{{ $stap }}">{{ $stap > 0 ? '+'.$stap : '−'.abs($stap) }}</button>
        @endforeach
        <button type="button" data-wis>Wis</button>
    </div>
    <button type="submit" class="groteknop verder">Opslaan</button>
</form>

<script>
    (function () {
        var veld = document.getElementById('minuten');
        document.querySelectorAll('.plusmin button').forEach(function (k) {
            k.addEventListener('click', function () {
                var n = parseInt(veld.value, 10) || 0;
                n = k.hasAttribute('data-wis') ? 0 : Math.min(600, Math.max(0, n + parseInt(k.dataset.stap, 10)));
                veld.value = n;
            });
        });
        veld.addEventListener('focus', function () { if (veld.value === '0') veld.value = ''; });
        var anders = document.getElementById('dikte_anders');
        document.querySelectorAll('input[name=dikte]').forEach(function (r) {
            r.addEventListener('change', function () { anders.hidden = r.value !== 'anders'; if (!anders.hidden) anders.focus(); });
        });
    })();
</script>
@endsection

@push('stijl')
<style>
    #minuten { width: 100%; border: 0; text-align: center; font: 700 48px Inter, system-ui, sans-serif; font-variant-numeric: tabular-nums; background: transparent; color: var(--tekst); padding: 0; -moz-appearance: textfield; }
    #minuten::-webkit-outer-spin-button, #minuten::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    #minuten:focus { outline: none; }
    .klokkop.compact h1 { font-size: 20px; margin: 0; }
    .kieskop { font-size: 14px; font-weight: 700; margin: .7rem 0 .4rem; }
    .kiezen { display: grid; gap: 8px; }
    .kiezen.vier { grid-template-columns: repeat(4, 1fr); }
    .kiezen.dikte { grid-template-columns: repeat(4, 1fr); }
    .kiezen.dikte .anders { grid-column: span 2; }
    .kiezen label { margin: 0; display: block; }
    .kiezen input { position: absolute; opacity: 0; pointer-events: none; }
    .kiezen span { display: flex; align-items: center; justify-content: center; height: 46px; border: 1.5px solid #c5cbd3; border-radius: 12px; background: #fff;
        font: 700 18px Inter, system-ui, sans-serif; cursor: pointer; user-select: none; }
    .kiezen input:checked + span { background: var(--zwart); border-color: var(--zwart); color: #fff; }
    .kiezen input:focus-visible + span { outline: 2px solid #1d4ed8; outline-offset: 2px; }
    #dikte_anders { margin-top: 8px; font-size: 18px; padding: .55rem .7rem; }
    #waterjetform .teller { padding: 6px 12px 8px; }
    .plusmin { display: grid; grid-template-columns: repeat(6, 1fr); gap: 6px; margin-top: .6rem; }
    #waterjetform .groteknop.verder { margin-top: .8rem; }
    .plusmin button { height: 50px; border: 1.5px solid #c5cbd3; border-radius: 12px; background: #fff; font: 700 17px Inter, system-ui, sans-serif; color: var(--zwart); cursor: pointer; }
    .plusmin button:active { background: var(--hover); }
</style>
@endpush
