@extends('layouts.app')
@section('titel', 'Code invullen')
@section('inhoud')
<div class="kaart">
    <h1>Code uit de app</h1>
    <p>Vul de 6 cijfers in uit je code-app (bijv. Microsoft Authenticator).</p>
    <form method="post" action="{{ route('tweestaps.code.controleren') }}">
        @csrf
        <label for="code">Code</label>
        <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="20" autofocus required>
        @error('code')<p class="fout">{{ $message }}</p>@enderror
        <button class="knop" type="submit">Inloggen</button>
    </form>
    <p class="zacht">Telefoon kwijt? Vul dan een van je herstelcodes in (bijv. K7QM-2XPA).</p>
</div>
@endsection
