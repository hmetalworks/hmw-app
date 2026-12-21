@extends('layouts.app')
@php($nieuw = ! $gebruiker->exists)
@section('titel', $nieuw ? 'Nieuwe gebruiker' : $gebruiker->name)
@section('inhoud')
<div class="kaart">
    <h1>{{ $nieuw ? 'Nieuwe gebruiker' : $gebruiker->name }}</h1>

    <form method="post" action="{{ $nieuw ? route('gebruikers.store') : route('gebruikers.update', $gebruiker) }}">
        @csrf
        @unless ($nieuw) @method('put') @endunless

        @if ($nieuw)
            <label for="rol">Rol</label>
            <select id="rol" name="rol" onchange="toonVelden()">
                @foreach ($rollen as $rol)
                    <option value="{{ $rol->value }}" @selected(old('rol', $gebruiker->rol->value) === $rol->value)>{{ $rol->label() }}</option>
                @endforeach
            </select>
            @error('rol')<p class="fout">{{ $message }}</p>@enderror
        @else
            <p class="zacht">Rol: <strong>{{ $gebruiker->rol->label() }}</strong> · Inloggen met: <strong>{{ $gebruiker->inlognaam() }}</strong></p>
        @endif

        <label for="name">Naam</label>
        <input id="name" name="name" type="text" value="{{ old('name', $gebruiker->name) }}" required>
        @error('name')<p class="fout">{{ $message }}</p>@enderror

        @if ($nieuw)
            <div data-voor="email">
                <label for="email">E-mailadres (om mee in te loggen)</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocapitalize="none">
                @error('email')<p class="fout">{{ $message }}</p>@enderror
            </div>
            <div data-voor="gebruikersnaam">
                <label for="gebruikersnaam">Gebruikersnaam (om mee in te loggen)</label>
                <input id="gebruikersnaam" name="gebruikersnaam" type="text" value="{{ old('gebruikersnaam') }}" autocapitalize="none" autocomplete="off">
                @error('gebruikersnaam')<p class="fout">{{ $message }}</p>@enderror
            </div>
        @endif

        <div data-voor="soort">
            <label for="soort">Soort</label>
            <select id="soort" name="soort">
                <option value="">–</option>
                @foreach (\App\Enums\Soort::cases() as $soort)
                    <option value="{{ $soort->value }}" @selected(old('soort', $gebruiker->soort?->value) === $soort->value)>{{ $soort->label() }}</option>
                @endforeach
            </select>
            @error('soort')<p class="fout">{{ $message }}</p>@enderror
        </div>

        <label for="notitie">Notitie <span class="zacht">(bijv. "montage", "start 4 jan")</span></label>
        <input id="notitie" name="notitie" type="text" value="{{ old('notitie', $gebruiker->notitie) }}" maxlength="255">
        @error('notitie')<p class="fout">{{ $message }}</p>@enderror

        @if ($nieuw)
            <label for="wachtwoord">Wachtwoord <span class="zacht" data-voor="minkort">(minimaal 8 tekens)</span><span class="zacht" data-voor="minlang">(minimaal 12 tekens)</span></label>
            <input id="wachtwoord" name="wachtwoord" type="password" autocomplete="new-password" required>
            @error('wachtwoord')<p class="fout">{{ $message }}</p>@enderror
            <label for="wachtwoord_confirmation">Wachtwoord nog een keer</label>
            <input id="wachtwoord_confirmation" name="wachtwoord_confirmation" type="password" autocomplete="new-password" required>
        @else
            <label class="vinkje">
                <input type="hidden" name="actief" value="0">
                <input type="checkbox" name="actief" value="1" @checked(old('actief', $gebruiker->actief))>
                Account actief (uitzetten = kan niet meer inloggen en wordt direct uitgelogd)
            </label>
            @error('actief')<p class="fout">{{ $message }}</p>@enderror
        @endif

        <button class="knop" type="submit">{{ $nieuw ? 'Aanmaken' : 'Opslaan' }}</button>
    </form>

    @unless ($nieuw)
        <div class="blok">
            <h2>Nieuw wachtwoord</h2>
            <form method="post" action="{{ route('gebruikers.wachtwoord', $gebruiker) }}">
                @csrf
                @method('put')
                <label for="nieuw_wachtwoord">Nieuw wachtwoord <span class="zacht">(minimaal {{ \App\Support\WachtwoordRegels::minimaleLengte($gebruiker->rol) }} tekens)</span></label>
                <input id="nieuw_wachtwoord" name="wachtwoord" type="password" autocomplete="new-password" required>
                @error('wachtwoord')<p class="fout">{{ $message }}</p>@enderror
                <label for="nieuw_wachtwoord_confirmation">Nog een keer</label>
                <input id="nieuw_wachtwoord_confirmation" name="wachtwoord_confirmation" type="password" autocomplete="new-password" required>
                <button class="knop licht" type="submit">Wachtwoord opslaan</button>
            </form>
        </div>

        @if (auth()->user()->rol === \App\Enums\Rol::Kantoor && $gebruiker->rol === \App\Enums\Rol::Kantoor)
            <div class="blok">
                <h2>Code-app</h2>
                <p class="zacht">Nieuwe telefoon? Reset de code-app; bij de volgende keer inloggen wordt hij opnieuw ingesteld.</p>
                <form method="post" action="{{ route('gebruikers.tweestaps-resetten', $gebruiker) }}" onsubmit="return confirm('Code-app resetten voor {{ $gebruiker->name }}?')">
                    @csrf
                    <button class="knop licht" type="submit">Code-app resetten</button>
                </form>
            </div>
        @endif
    @endunless

    <p class="blok"><a href="{{ route('gebruikers.index') }}">← Terug naar gebruikers</a></p>
</div>

@if ($nieuw)
<script>
    function toonVelden() {
        const rol = document.getElementById('rol').value;
        const kantoor = rol === 'kantoor';
        const zichtbaar = { email: kantoor, gebruikersnaam: !kantoor, soort: !kantoor, minkort: !kantoor, minlang: kantoor };
        for (const [naam, toon] of Object.entries(zichtbaar)) {
            document.querySelectorAll('[data-voor="' + naam + '"]').forEach(el => {
                el.style.display = toon ? '' : 'none';
                el.querySelectorAll('input, select').forEach(i => { if (!toon) i.value = ''; });
            });
        }
    }
    toonVelden();
</script>
@endif
@endsection
