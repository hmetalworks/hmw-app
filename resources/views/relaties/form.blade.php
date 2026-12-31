@extends('layouts.app')
@php $nieuw = ! $relatie->exists; @endphp
@section('titel', $nieuw ? 'Nieuwe relatie' : $relatie->naam.' wijzigen')
@section('mainklasse', 'vol')
@section('inhoud')
@php
    $w = fn ($veld) => old($veld, $relatie->{$veld} instanceof \BackedEnum ? $relatie->{$veld}->value : $relatie->{$veld});
    $vak = function ($veld, $label, $type = 'text', $extra = '') use ($w) {
        $fout = session('errors')?->first($veld);
        return '<div class="veld"><label for="'.$veld.'">'.e($label).'</label><input id="'.$veld.'" name="'.$veld.'" type="'.$type.'" value="'.e($w($veld)).'" '.$extra.'>'
            .($fout ? '<p class="fout">'.e($fout).'</p>' : '').'</div>';
    };
@endphp
<p class="zacht" style="margin:0 0 .4rem"><a href="{{ route('relaties.index') }}" style="font-weight:400">Relaties</a> / {{ $nieuw ? 'nieuw' : $relatie->klantnummer }}</p>
<h1>{{ $nieuw ? 'Nieuwe relatie' : $relatie->naam }}</h1>
@if ($nieuw) <p class="zacht">Krijgt klantnummer <strong>{{ $volgendNummer }}</strong> (doornummeren na het hoogste klantnummer).</p> @endif

<form method="post" action="{{ $nieuw ? route('relaties.store') : route('relaties.update', $relatie) }}" class="relatieform">
    @csrf
    @unless ($nieuw) @method('put') @endunless

    <section class="kaart">
        <h2>Algemeen</h2>
        <div class="raster">
            <div class="veld">
                <label for="soort">Soort</label>
                <select id="soort" name="soort">
                    @foreach (\App\Enums\RelatieSoort::cases() as $s)
                        <option value="{{ $s->value }}" @selected($w('soort') === $s->value)>{{ $s->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="veld breed">
                <label for="naam">Naam (zoals op offerte en factuur)</label>
                <input id="naam" name="naam" type="text" value="{{ $w('naam') }}" required autofocus>
                @error('naam')<p class="fout">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="vinkjes">
            <label class="vinkje"><input type="checkbox" name="is_klant" value="1" @checked(old('is_klant', $relatie->is_klant))> Klant</label>
            <label class="vinkje"><input type="checkbox" name="is_leverancier" value="1" @checked(old('is_leverancier', $relatie->is_leverancier))> Leverancier</label>
            <label class="vinkje"><input type="checkbox" name="is_prospect" value="1" @checked(old('is_prospect', $relatie->is_prospect))> Prospect</label>
            @unless ($nieuw)
                <label class="vinkje"><input type="checkbox" name="actief" value="1" @checked(old('actief', $relatie->actief))> Actief</label>
            @endunless
        </div>
        <div class="raster">
            {!! $vak('statutaire_naam', 'Statutaire naam') !!}
            {!! $vak('kvk_nummer', 'KvK-nummer') !!}
            {!! $vak('btw_nummer', 'Btw-nummer') !!}
        </div>
    </section>

    <section class="kaart">
        <h2>Adres en contact</h2>
        <div class="raster">
            {!! $vak('straat', 'Straat') !!}
            {!! $vak('huisnummer', 'Huisnummer') !!}
            {!! $vak('postcode', 'Postcode') !!}
            {!! $vak('plaats', 'Plaats') !!}
            {!! $vak('land', 'Land (NL, BE, DE…)', 'text', 'maxlength="2" required') !!}
        </div>
        <div class="raster">
            {!! $vak('telefoon', 'Telefoon', 'tel') !!}
            {!! $vak('mobiel', 'Mobiel', 'tel') !!}
            {!! $vak('email', 'E-mail', 'email') !!}
            {!! $vak('website', 'Website') !!}
        </div>
    </section>

    <section class="kaart">
        <h2>Factuur en betaling</h2>
        <div class="raster">
            <div class="veld">
                <label for="factuur_via">Factuur versturen via</label>
                <select id="factuur_via" name="factuur_via">
                    @foreach (\App\Enums\FactuurVia::cases() as $f)
                        <option value="{{ $f->value }}" @selected($w('factuur_via') === $f->value)>{{ $f->label() }}</option>
                    @endforeach
                </select>
            </div>
            {!! $vak('factuur_email', 'Factuur e-mail (als anders)', 'email') !!}
            {!! $vak('betaaltermijn_dagen', 'Betaaltermijn (dagen)', 'number', 'min="0" max="365"') !!}
        </div>
        <div class="raster">
            {!! $vak('iban', 'IBAN') !!}
            {!! $vak('iban_tenaamstelling', 'Ten name van') !!}
            {!! $vak('bic', 'BIC') !!}
        </div>
        <label class="vinkje"><input type="checkbox" name="btw_verlegd" value="1" @checked(old('btw_verlegd', $relatie->btw_verlegd))> Btw verlegd (standaard bij factureren)</label>
        <label class="vinkje"><input type="checkbox" name="factuuradres_apart" value="1" id="apart" @checked(old('factuuradres_apart', $relatie->factuuradres_apart))> Apart factuuradres</label>
        <div class="raster" id="factuuradres">
            {!! $vak('factuur_tav', 'T.a.v.') !!}
            {!! $vak('factuur_straat', 'Straat') !!}
            {!! $vak('factuur_huisnummer', 'Huisnummer') !!}
            {!! $vak('factuur_postcode', 'Postcode') !!}
            {!! $vak('factuur_plaats', 'Plaats') !!}
        </div>
    </section>

    <section class="kaart">
        <h2>Notitie</h2>
        <textarea name="notitie" rows="3" aria-label="Notitie">{{ $w('notitie') }}</textarea>
    </section>

    <div class="knoppen">
        <a class="knop klein licht" href="{{ $nieuw ? route('relaties.index') : route('relaties.show', $relatie) }}">Annuleren</a>
        <button class="knop klein" type="submit">{{ $nieuw ? 'Relatie aanmaken' : 'Opslaan' }}</button>
    </div>
</form>

@unless ($nieuw)
    <div style="max-width:980px">
    @include('verwijderen', [
        'actie' => route('relaties.destroy', $relatie),
        'vraag' => "Relatie {$relatie->klantnummer} – {$relatie->naam} echt verwijderen, met de contactpersonen?\n\nDit kan niet ongedaan worden gemaakt.",
        'knop' => 'Relatie verwijderen',
        'geblokkeerd' => match (true) {
            $relatie->uitGripp() => 'Deze relatie komt uit Gripp en kan nog niet weg. Zet hem hierboven op niet actief; het opschonen doen we later in één keer.',
            ($n = $relatie->offertes()->count()) > 0 => "Deze relatie heeft {$n} ".($n === 1 ? 'offerte' : 'offertes').'. Verwijder die eerst, of zet de relatie hierboven op niet actief.',
            ($n = $relatie->opdrachten()->count()) > 0 => "Deze relatie heeft {$n} ".($n === 1 ? 'opdracht' : 'opdrachten').'. Verwijder die eerst, of zet de relatie hierboven op niet actief.',
            ($n = $relatie->verkoopfacturen()->count()) > 0 => "Deze relatie heeft {$n} ".($n === 1 ? 'factuur' : 'facturen').'. Zet de relatie hierboven op niet actief.',
            default => null,
        },
    ])
    </div>
@endunless
@endsection

@push('stijl')
<style>
    .relatieform { display: grid; gap: 16px; max-width: 980px; }
    .relatieform h2 { margin-bottom: .25rem; }
    .raster { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0 14px; }
    .raster .breed { grid-column: span 2; }
    .veld label { margin-top: .8rem; font-size: 13px; }
    .vinkjes { display: flex; gap: 1.25rem; flex-wrap: wrap; }
    .knoppen { display: flex; gap: .5rem; justify-content: flex-end; }
    #factuuradres[hidden] { display: none; }
</style>
@endpush

@push('script')
<script>
    (function () {
        var vink = document.getElementById('apart'), vak = document.getElementById('factuuradres');
        function toon() { vak.hidden = !vink.checked; }
        vink.addEventListener('change', toon); toon();
    })();
</script>
@endpush
