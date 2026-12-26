@extends('layouts.app')
@section('titel', 'Opdrachtbevestiging '.$opdracht->nummer.' versturen')
@section('inhoud')
<div class="kruimel"><a href="{{ route('opdrachten.index') }}">Opdrachten</a> / <a href="{{ route('opdrachten.show', $opdracht->nummer) }}">{{ $opdracht->nummer }}</a> / opdrachtbevestiging</div>
<div class="kaart">
    <h1>Opdrachtbevestiging {{ $opdracht->nummer }} versturen</h1>
    <p class="zacht">{{ $opdracht->onderwerp }} · {{ $opdracht->relatie_naam }}</p>

    @if (! $ingesteld)
        <p style="background:#fef3c7; color:#92400e; padding:10px 12px; border-radius:8px">Versturen via Microsoft 365 is nog niet ingesteld. Zolang dat zo is, kun je hier alleen kijken.</p>
    @elseif ($test)
        <p class="melding">Testomgeving: de mail gaat naar <strong>{{ $testAdres }}</strong>, niet naar de klant.</p>
    @endif
    @error('versturen') <p class="fout" style="background:#fee2e2; padding:10px 12px; border-radius:8px">{{ $message }}</p> @enderror

    <p class="filters">Taal:
        <a href="{{ route('opdrachten.versturen', [$opdracht->nummer, 'taal' => 'nl']) }}" @class(['aan' => $taal === 'nl'])>Nederlands</a>
        <a href="{{ route('opdrachten.versturen', [$opdracht->nummer, 'taal' => 'en']) }}" @class(['aan' => $taal === 'en'])>Engels</a>
    </p>

    <form method="post" action="{{ route('opdrachten.versturen.store', $opdracht->nummer) }}" onsubmit="this.querySelector('button[type=submit]').disabled = true">
        @csrf
        <input type="hidden" name="taal" value="{{ $taal }}">
        <label for="aan">Aan</label>
        <input type="text" id="aan" name="aan" value="{{ old('aan', $aan) }}" placeholder="naam@bedrijf.nl">
        @error('aan') <p class="fout">{{ $message }}</p> @enderror
        @unless ($aan) <p class="zacht">Geen e-mailadres bij de contactpersoon of relatie gevonden.</p> @endunless

        <label for="cc">Cc (meerdere: met komma)</label>
        <input type="text" id="cc" name="cc" value="{{ old('cc') }}">
        @error('cc') <p class="fout">{{ $message }}</p> @enderror

        <label for="onderwerp">Onderwerp</label>
        <input type="text" id="onderwerp" name="onderwerp" value="{{ old('onderwerp', $onderwerp) }}">
        @error('onderwerp') <p class="fout">{{ $message }}</p> @enderror

        <label for="tekst">Tekst</label>
        <textarea id="tekst" name="tekst" rows="16" style="font-family: inherit">{{ old('tekst', $tekst) }}</textarea>
        @error('tekst') <p class="fout">{{ $message }}</p> @enderror

        <p><strong>Bijlagen</strong><br>
            📄 <a href="{{ route('opdrachten.bevestiging', $opdracht->nummer) }}" target="_blank" rel="noopener">Opdrachtbevestiging_{{ $opdracht->nummer }}.pdf</a><br>
            📄 {{ $voorwaarden }}</p>
        <p class="zacht">Wordt verstuurd vanaf info@h-metalworks.nl en komt in Verzonden items in Outlook. De PDF wordt bij de opdracht bewaard.</p>

        <a class="knop licht" href="{{ route('opdrachten.show', $opdracht->nummer) }}">Annuleren</a>
        <button type="submit" class="knop" @disabled(! $ingesteld)>Versturen</button>
    </form>
</div>
@endsection
