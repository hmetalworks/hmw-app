@extends('layouts.app')
@php $nieuw = ! $contact->exists; @endphp
@section('titel', $nieuw ? 'Nieuwe contactpersoon' : $contact->volledigeNaam())
@section('mainklasse', 'vol')
@section('inhoud')
@php
    $w = fn ($veld) => old($veld, $contact->{$veld} instanceof \BackedEnum ? $contact->{$veld}->value : $contact->{$veld});
    $vak = function ($veld, $label, $type = 'text') use ($w) {
        $fout = session('errors')?->first($veld);
        return '<div class="veld"><label for="'.$veld.'">'.e($label).'</label><input id="'.$veld.'" name="'.$veld.'" type="'.$type.'" value="'.e($w($veld)).'">'
            .($fout ? '<p class="fout">'.e($fout).'</p>' : '').'</div>';
    };
@endphp
<p class="zacht" style="margin:0 0 .4rem"><a href="{{ route('relaties.index') }}" style="font-weight:400">Relaties</a> / <a href="{{ route('relaties.show', $relatie) }}" style="font-weight:400">{{ $relatie->naam }}</a> / contactpersoon</p>
<h1>{{ $nieuw ? 'Nieuwe contactpersoon' : $contact->volledigeNaam() }}</h1>

<form method="post" action="{{ $nieuw ? route('relaties.contact.store', $relatie) : route('relaties.contact.update', [$relatie, $contact]) }}" class="kaart" style="max-width:760px">
    @csrf
    @unless ($nieuw) @method('put') @endunless
    <div class="raster">
        <div class="veld">
            <label for="aanhef">Aanhef</label>
            <select id="aanhef" name="aanhef">
                <option value="">—</option>
                @foreach (\App\Enums\Aanhef::cases() as $a)
                    <option value="{{ $a->value }}" @selected($w('aanhef') === $a->value)>{{ $a->label() }}</option>
                @endforeach
            </select>
        </div>
        {!! $vak('voornaam', 'Voornaam') !!}
        {!! $vak('tussenvoegsel', 'Tussenvoegsel') !!}
        {!! $vak('achternaam', 'Achternaam') !!}
    </div>
    <div class="raster">
        {!! $vak('functie', 'Functie') !!}
        {!! $vak('afdeling', 'Afdeling') !!}
    </div>
    <div class="raster">
        {!! $vak('email', 'E-mail', 'email') !!}
        {!! $vak('telefoon', 'Telefoon', 'tel') !!}
        {!! $vak('mobiel', 'Mobiel', 'tel') !!}
    </div>
    @unless ($nieuw)
        <label class="vinkje"><input type="checkbox" name="actief" value="1" @checked(old('actief', $contact->actief))> Actief (uitzetten als iemand er niet meer werkt)</label>
    @endunless
    <div class="knoppen" style="margin-top:1.25rem">
        <a class="knop klein licht" href="{{ route('relaties.show', $relatie) }}">Annuleren</a>
        <button class="knop klein" type="submit">{{ $nieuw ? 'Toevoegen' : 'Opslaan' }}</button>
    </div>
</form>

@unless ($nieuw)
    <div style="max-width:760px">
    @include('verwijderen', [
        'actie' => route('relaties.contact.destroy', [$relatie, $contact]),
        'vraag' => "{$contact->volledigeNaam()} echt verwijderen?\n\nDit kan niet ongedaan worden gemaakt.",
        'knop' => 'Contactpersoon verwijderen',
        'geblokkeerd' => $contact->gripp_id ? 'Deze contactpersoon komt uit Gripp en kan nog niet weg. Zet hem hierboven uit; het opschonen doen we later in één keer.'
            : (($n = \App\Models\Offerte::where('contactpersoon_id', $contact->id)->count()) ? "Staat op {$n} ".($n === 1 ? 'offerte' : 'offertes').'. Zet de contactpersoon hierboven uit in plaats van verwijderen.' : null),
    ])
    </div>
@endunless
@endsection

@push('stijl')
<style>
    .raster { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 0 14px; }
    .veld label { margin-top: .8rem; font-size: 13px; }
    .knoppen { display: flex; gap: .5rem; justify-content: flex-end; }
</style>
@endpush
