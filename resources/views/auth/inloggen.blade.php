@extends('layouts.app')
@section('titel', 'Inloggen')
@section('inhoud')
<div class="kaart">
    <svg viewBox="0 0 1792 2069" aria-hidden="true" style="width:40px;height:46px;display:block;margin-bottom:12px"><path d="M0 517 895 0l897 517v388h-362V725L1075 520v385H715V520L360 725v180H0zM0 1162h360v181l355 205v-386h360v386l355-205v-181h362v424l-897 483L0 1586z"/></svg>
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
