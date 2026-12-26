@extends('layouts.app')
@section('titel', 'Offerte '.$offerte->nummer.' versturen')
@section('inhoud')
<div class="kruimel"><a href="{{ route('offertes.index') }}">Offertes</a> / <a href="{{ route('offertes.show', $offerte->nummer) }}">{{ $offerte->nummer }}</a> / versturen</div>
<div class="kaart">
    <h1>Offerte {{ $offerte->nummer }} versturen</h1>
    <p class="zacht">{{ $offerte->onderwerp }} · {{ $offerte->relatie_naam }}</p>

    @if (! $ingesteld)
        <p style="background:#fef3c7; color:#92400e; padding:10px 12px; border-radius:8px">Versturen via Microsoft 365 is nog niet ingesteld. Zolang dat zo is, kun je hier alleen kijken.</p>
    @elseif ($test)
        <p class="melding">Testomgeving: de mail gaat naar <strong>{{ $testAdres }}</strong>, niet naar de klant.</p>
    @endif
    @error('versturen') <p class="fout" style="background:#fee2e2; padding:10px 12px; border-radius:8px">{{ $message }}</p> @enderror

    <p class="filters">Taal:
        <a href="{{ route('offertes.versturen', [$offerte->nummer, 'taal' => 'nl']) }}" @class(['aan' => $taal === 'nl'])>Nederlands</a>
        <a href="{{ route('offertes.versturen', [$offerte->nummer, 'taal' => 'en']) }}" @class(['aan' => $taal === 'en'])>Engels</a>
    </p>

    <form method="post" action="{{ route('offertes.versturen.store', $offerte->nummer) }}" onsubmit="this.querySelector('button[type=submit]').disabled = true">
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
            📄 <a href="{{ route('offertes.pdf', $offerte->nummer) }}" target="_blank" rel="noopener">Offerte_{{ $offerte->nummer }}.pdf</a><br>
            📄 {{ $voorwaarden }}</p>
        <p class="zacht">Wordt verstuurd vanaf info@h-metalworks.nl en komt in Verzonden items in Outlook. De PDF wordt bij de offerte bewaard{{ $offerte->status === \App\Enums\OfferteStatus::Concept ? ' en de status wordt Verzonden' : '' }}.</p>

        <a class="knop licht" href="{{ route('offertes.show', $offerte->nummer) }}">Annuleren</a>
        <button type="submit" class="knop" @disabled(! $ingesteld)>Versturen</button>
    </form>
</div>
@endsection
