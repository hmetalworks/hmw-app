@extends('layouts.app')
@section('titel', 'Inloggen')
@section('inhoud')
<div class="kaart">
    <h1>{{ config('app.name') }}</h1>
    <p class="zacht">Haan Metal Works B.V.</p>
    <form method="post" action="{{ route('inloggen.verwerken') }}">
        @csrf
        <label for="login">E-mailadres of gebruikersnaam</label>
        <input id="login" name="login" type="text" value="{{ old('login') }}" autocomplete="username" autocapitalize="none" autofocus required>
        @error('login')<p class="fout">{{ $message }}</p>@enderror

        <label for="wachtwoord">Wachtwoord</label>
        <input id="wachtwoord" name="wachtwoord" type="password" autocomplete="current-password" required>
        @error('wachtwoord')<p class="fout">{{ $message }}</p>@enderror

        <button class="knop" type="submit">Inloggen</button>
    </form>
</div>
@endsection
