<div class="klokkop">
    <div class="nr">Opdracht {{ $opdracht->nummer }}@if ($opdracht->relatie_naam) · {{ $opdracht->relatie_naam }}@endif</div>
    <h1>{{ $opdracht->onderwerp }}</h1>
    <p>{{ $onder }}</p>
</div>
