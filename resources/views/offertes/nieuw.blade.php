@extends('layouts.app')
@section('titel', 'Nieuwe offerte')
@section('mainklasse', 'breed')
@section('inhoud')
<div class="kaart">
    <p class="zacht"><a href="{{ route('offertes.index') }}">Offertes</a> / nieuw</p>
    <h1>Nieuwe offerte <span class="zacht">{{ $volgendNummer }}</span></h1>

    <form method="post" action="{{ route('offertes.store') }}">
        @csrf
        <label for="relatie">Relatie</label>
        <input type="text" id="relatie" name="relatie" list="relaties" value="{{ old('relatie') }}" autocomplete="off" placeholder="Begin te typen…" required>
        <datalist id="relaties">
            @foreach ($relaties as $r)
                <option value="{{ $r->naam }}{{ $r->klantnummer ? ' ('.$r->klantnummer.')' : '' }}" data-id="{{ $r->id }}"></option>
            @endforeach
        </datalist>
        @error('relatie') <p class="fout">{{ $message }}</p> @enderror

        <label for="contactpersoon_id">Contactpersoon (t.a.v.)</label>
        <select id="contactpersoon_id" name="contactpersoon_id" data-url="{{ route('offertes.contactpersonen', '__ID__') }}">
            <option value="">— eerst een relatie kiezen —</option>
        </select>

        <label for="onderwerp">Onderwerp</label>
        <input type="text" id="onderwerp" name="onderwerp" value="{{ old('onderwerp') }}" required>
        @error('onderwerp') <p class="fout">{{ $message }}</p> @enderror

        <label for="klantreferentie">Referentie van de klant</label>
        <input type="text" id="klantreferentie" name="klantreferentie" value="{{ old('klantreferentie') }}">

        <label for="datum">Datum</label>
        <input type="date" id="datum" name="datum" value="{{ old('datum', now()->toDateString()) }}" required>

        <label for="geldig_dagen">Geldig (dagen)</label>
        <input type="text" inputmode="numeric" id="geldig_dagen" name="geldig_dagen" value="{{ old('geldig_dagen', 30) }}" required>
        @error('geldig_dagen') <p class="fout">{{ $message }}</p> @enderror

        <p class="zacht">De offerte start met één groep uit pakket 19 "A-Opdracht / offerte calculeren". Nummer: eigen reeks van de app (vanaf 20000).</p>
        <button type="submit" class="knop">Offerte aanmaken</button>
    </form>
</div>
@endsection

@push('script')
<script>
    (function () {
        var invoer = document.getElementById('relatie');
        var keuze = document.getElementById('contactpersoon_id');
        var laatste = null;
        function laad() {
            var optie = Array.prototype.find.call(document.querySelectorAll('#relaties option'), function (o) { return o.value === invoer.value; });
            var id = optie ? optie.dataset.id : null;
            if (id === laatste) return;
            laatste = id;
            keuze.innerHTML = '<option value="">' + (id ? '— geen —' : '— eerst een relatie kiezen —') + '</option>';
            if (!id) return;
            fetch(keuze.dataset.url.replace('__ID__', id), { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (lijst) {
                    lijst.forEach(function (c) {
                        var o = document.createElement('option');
                        o.value = c.id; o.textContent = c.naam;
                        keuze.appendChild(o);
                    });
                    if (lijst.length === 1) keuze.value = lijst[0].id;
                });
        }
        invoer.addEventListener('change', laad);
        invoer.addEventListener('input', laad);
        laad();
    })();
</script>
@endpush
