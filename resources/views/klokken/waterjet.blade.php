@extends('layouts.app')
@section('titel', 'Waterjet-tijd')
@section('mainklasse', 'klok')
@include('klokken.stijl')
@section('inhoud')
<div class="klokkop">
    <div class="nr">Opdracht {{ $opdracht->nummer }} · klok loopt door</div>
    <h1>Waterjet-tijd</h1>
    <p>{{ $opdracht->onderwerp }}</p>
</div>

<form method="post" action="{{ route('klokken.waterjet.opslaan') }}" id="waterjetform">
    @csrf
    <div class="teller">
        <input type="number" name="minuten" id="minuten" inputmode="numeric" min="1" max="600" value="{{ old('minuten', 0) }}" aria-label="Minuten" required>
        <div class="klein">minuten · tik op het getal om het te typen</div>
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
<p class="uitleg"><a href="{{ route('klokken.opdracht', $opdracht->nummer) }}">Annuleren</a></p>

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
    })();
</script>
@endsection

@push('stijl')
<style>
    #minuten { width: 100%; border: 0; text-align: center; font: 700 64px Inter, system-ui, sans-serif; font-variant-numeric: tabular-nums; background: transparent; color: var(--tekst); padding: 0; -moz-appearance: textfield; }
    #minuten::-webkit-outer-spin-button, #minuten::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    #minuten:focus { outline: none; }
    .plusmin { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-top: 1rem; }
    .plusmin button { height: 60px; border: 1.5px solid #c5cbd3; border-radius: 12px; background: #fff; font: 700 20px Inter, system-ui, sans-serif; color: var(--zwart); cursor: pointer; }
    .plusmin button:active { background: var(--hover); }
</style>
@endpush
