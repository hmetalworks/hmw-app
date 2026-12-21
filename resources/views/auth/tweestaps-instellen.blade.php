@extends('layouts.app')
@section('titel', 'Code-app instellen')
@section('inhoud')
<div class="kaart">
    <h1>Code-app instellen</h1>
    <p>Voor Kantoor is een extra code nodig. Dit stel je één keer in:</p>
    <ol>
        <li>Open op je telefoon een code-app, zoals <strong>Microsoft Authenticator</strong>.</li>
        <li>Kies <em>Account toevoegen</em> en scan deze QR-code.</li>
        <li>Vul hieronder de 6 cijfers in die de app laat zien.</li>
    </ol>
    <div class="qr">{!! $qr !!}</div>
    <p class="zacht">Lukt scannen niet? Typ deze sleutel in de app:</p>
    <p class="geheim">{{ $geheim }}</p>
    <form method="post" action="{{ route('tweestaps.instellen.opslaan') }}">
        @csrf
        <label for="code">Code uit de app</label>
        <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus required>
        @error('code')<p class="fout">{{ $message }}</p>@enderror
        <button class="knop" type="submit">Bevestigen</button>
    </form>
</div>
@endsection
