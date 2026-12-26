{{-- Kopvelden van een offerte: nieuw ($offerte = null) en wijzigen. --}}
        @include('offertes.relatievelden', ['doc' => $offerte])

        <label for="onderwerp">Onderwerp</label>
        <input type="text" id="onderwerp" name="onderwerp" value="{{ old('onderwerp', $offerte?->onderwerp) }}" required>
        @error('onderwerp') <p class="fout">{{ $message }}</p> @enderror

        <label for="klantreferentie">Referentie van de klant</label>
        <input type="text" id="klantreferentie" name="klantreferentie" value="{{ old('klantreferentie', $offerte?->klantreferentie) }}">

        <label for="datum">Datum</label>
        <input type="date" id="datum" name="datum" value="{{ old('datum', $offerte?->datum?->toDateString() ?? now()->toDateString()) }}" required>

        <label for="geldig_dagen">Geldig (dagen)</label>
        <input type="text" inputmode="numeric" id="geldig_dagen" name="geldig_dagen" value="{{ old('geldig_dagen', $offerte?->geldig_dagen ?? 30) }}" required>
        @error('geldig_dagen') <p class="fout">{{ $message }}</p> @enderror


