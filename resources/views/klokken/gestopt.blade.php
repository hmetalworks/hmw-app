@extends('layouts.app')
@section('titel', 'Gestopt')
@section('mainklasse', 'klok')
@include('klokken.stijl')
@section('inhoud')
@include('klokken.kop', ['opdracht' => $klok->opdracht, 'onder' => auth()->user()->name])

<div class="gestopt"><span class="vink">✓</span> Gestopt</div>
<div class="klokkaart">
    <div class="rij"><span>Gewerkt</span><strong>{{ $klok->start->format('H:i') }} – {{ $klok->stop->format('H:i') }} · {{ \App\Support\Bedrag::getal($klok->minuten() / 60) }} u</strong></div>
    <div class="rij"><span>Pauze eraf</span><span>{{ $klok->pauzeMinuten() }} min</span></div>
    @foreach ($waterjetVandaag as $w)
        <div class="rij"><span>{{ $loop->first ? 'Waterjet vandaag' : '' }}</span><strong>{{ $w->tekst() }}</strong></div>
    @endforeach
    @if ($vandaag !== $klok->minuten())
        <div class="rij"><span>Vandaag op deze opdracht</span><strong>{{ \App\Support\Bedrag::getal($vandaag / 60) }} u</strong></div>
    @endif
</div>
@if ($klok->magOpmerkingDoor(auth()->user()))
<form method="post" action="{{ route('klokken.opmerking', $klok) }}" enctype="multipart/form-data" id="opmerkingform">
    @csrf
    <div class="kieskop">Opmerking <span class="zacht" style="font-weight:400">(mag leeg)</span></div>
    <textarea name="opmerking" id="opmerking" rows="3" maxlength="2000" placeholder="Typ, of tik op de microfoon van je toetsenbord om in te spreken">{{ old('opmerking', $klok->opmerking) }}</textarea>
    @error('opmerking') <p class="fout">{{ $message }}</p> @enderror

    <div class="fotos" id="fotos">
        @foreach ($klok->fotos as $f)
            <div class="foto"><img src="{{ route('klokken.foto', $f) }}" alt="Foto">
                <button type="submit" form="weg-{{ $f->id }}" class="weg" aria-label="Foto weghalen">×</button></div>
        @endforeach
    </div>
    @if ($klok->fotos->count() < 5)
        <label class="groteknop pauze fotoknop">@include('klokken.icoon', ['i' => 'foto']) Foto toevoegen
            <input type="file" name="fotos[]" id="fotoinvoer" accept="image/*" multiple hidden></label>
    @endif
    @foreach (['fotos', 'fotos.0', 'fotos.1', 'fotos.2', 'fotos.3', 'fotos.4'] as $veld) @error($veld) <p class="fout">{{ $message }}</p> @enderror @endforeach

    <button type="submit" class="groteknop verder" id="opslaan">Opslaan</button>
    <p class="uitleg">Stefan en Iwan zien de opmerking bij de opdracht.</p>
</form>
@foreach ($klok->fotos as $f)
    <form method="post" action="{{ route('klokken.foto.weg', $f) }}" id="weg-{{ $f->id }}" hidden>@csrf @method('delete')</form>
@endforeach
<p class="uitleg"><a href="{{ route('klokken.wijzigen', $klok) }}">Tijd klopt niet? Aanpassen</a></p>

<script>
    // Foto's op de telefoon verkleinen (max. 1600 px, jpg) vóór het versturen: snel, en geen last van uploadlimieten.
    (function () {
        var invoer = document.getElementById('fotoinvoer'), vak = document.getElementById('fotos'), knop = document.getElementById('opslaan');
        if (!invoer || !window.DataTransfer) return;
        invoer.addEventListener('change', function () {
            var bestanden = Array.prototype.slice.call(invoer.files, 0, 5 - vak.querySelectorAll('.foto').length);
            vak.querySelectorAll('.nieuw').forEach(function (n) { n.remove(); });
            knop.disabled = true;
            Promise.all(bestanden.map(verklein)).then(function (klein) {
                var dt = new DataTransfer();
                klein.forEach(function (b) {
                    dt.items.add(b);
                    var d = document.createElement('div'); d.className = 'foto nieuw';
                    var img = document.createElement('img'); img.src = URL.createObjectURL(b); d.appendChild(img); vak.appendChild(d);
                });
                invoer.files = dt.files;
            }).finally(function () { knop.disabled = false; });
        });
        function verklein(bestand) {
            return new Promise(function (klaar) {
                var img = new Image(), url = URL.createObjectURL(bestand);
                img.onload = function () {
                    var s = Math.min(1, 1600 / Math.max(img.width, img.height)), c = document.createElement('canvas');
                    c.width = Math.round(img.width * s); c.height = Math.round(img.height * s);
                    c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
                    c.toBlob(function (b) { klaar(b ? new File([b], 'foto.jpg', { type: 'image/jpeg' }) : bestand); }, 'image/jpeg', 0.82);
                    URL.revokeObjectURL(url);
                };
                img.onerror = function () { klaar(bestand); };
                img.src = url;
            });
        }
    })();
</script>
@else
<a class="groteknop verder" href="{{ route('start') }}">Klaar</a>
@endif
@endsection

@push('stijl')
<style>
    .kieskop { font-size: 15px; font-weight: 700; margin: 1rem 0 .4rem; }
    #opmerking { font-size: 16px; padding: .7rem; border-radius: 12px; }
    .fotos { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
    .fotos .foto { position: relative; width: 72px; height: 72px; }
    .fotos img { width: 72px; height: 72px; object-fit: cover; border-radius: 10px; border: 1px solid var(--rand); }
    .fotos .weg { position: absolute; top: -6px; right: -6px; width: 26px; height: 26px; border-radius: 50%; border: 0; background: var(--zwart); color: #fff; font-size: 16px; line-height: 1; cursor: pointer; }
    .fotoknop { margin-top: .75rem; cursor: pointer; }
    .groteknop[disabled] { opacity: .5; }
</style>
@endpush
