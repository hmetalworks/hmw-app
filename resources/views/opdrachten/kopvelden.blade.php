{{-- Kopvelden van een opdracht: nieuw ($opdracht = null) en wijzigen. $mensen, $standaardMensen. --}}
        @include('offertes.relatievelden', ['doc' => $opdracht, 'contactUrl' => route('opdrachten.contactpersonen', '__ID__')])

        <label for="onderwerp">Naam van de opdracht</label>
        <input type="text" id="onderwerp" name="onderwerp" value="{{ old('onderwerp', $opdracht?->onderwerp) }}" required>
        @error('onderwerp') <p class="fout">{{ $message }}</p> @enderror

        <label for="klantreferentie">Referentie van de klant</label>
        <input type="text" id="klantreferentie" name="klantreferentie" value="{{ old('klantreferentie', $opdracht?->klantreferentie) }}">

        <label for="leverdatum">Leverdatum</label>
        <input type="date" id="leverdatum" name="leverdatum" value="{{ old('leverdatum', $opdracht?->leverdatum?->toDateString()) }}">
        @error('leverdatum') <p class="fout">{{ $message }}</p> @enderror

        <label for="map">Map met tekeningen</label>
        <input type="text" id="map" name="map" value="{{ old('map', $opdracht?->map) }}" placeholder="Link naar de HMW-map in SharePoint, of het pad">

        @if (auth()->user()->rol === \App\Enums\Rol::Kantoor)
        <fieldset class="keuzes">
            <legend>Factureren op</legend>
            @foreach (\App\Enums\FacturerenOp::cases() as $f)
                <label><input type="radio" name="factureren_op" value="{{ $f->value }}" @checked(old('factureren_op', $opdracht?->factureren_op?->value ?? 'vast') === $f->value)> {{ $f->label() }}</label>
            @endforeach
        </fieldset>
        @endif

        <fieldset class="keuzes">
            <legend>Medewerkers</legend>
            @forelse ($mensen as $m)
                <label><input type="checkbox" name="medewerkers[]" value="{{ $m->id }}" @checked(in_array($m->id, old('medewerkers', $standaardMensen)))> {{ $m->name }} <span class="zacht klein">{{ $m->rol->label() }}</span></label>
            @empty
                <p class="zacht">Nog geen medewerkers of werkplaats-accounts (zie Gebruikers).</p>
            @endforelse
        </fieldset>

@once
@push('stijl')
<style>
    fieldset.keuzes { border: 0; padding: 0; margin: 1rem 0 0; display: flex; flex-wrap: wrap; gap: 6px 16px; }
    fieldset.keuzes legend { font-weight: 600; margin-bottom: 6px; padding: 0; width: 100%; }
    fieldset.keuzes label { display: inline-flex; gap: 6px; align-items: center; font-weight: normal; margin: 0; }
    fieldset.keuzes input { width: auto; margin: 0; }
</style>
@endpush
@endonce
