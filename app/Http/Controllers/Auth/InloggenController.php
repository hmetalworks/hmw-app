<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Inloggen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InloggenController extends Controller
{
    public const MAX_POGINGEN = 5;

    public const BLOKKADE_SECONDEN = 15 * 60;

    public function toon(): View
    {
        return view('auth.inloggen');
    }

    public function inloggen(Request $request): RedirectResponse
    {
        $gegevens = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'wachtwoord' => ['required', 'string', 'max:255'],
        ], [
            'login.required' => 'Vul je e-mailadres of gebruikersnaam in.',
            'wachtwoord.required' => 'Vul je wachtwoord in.',
        ]);

        $login = Str::lower(trim($gegevens['login']));
        $sleutel = 'inloggen|'.$login.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($sleutel, self::MAX_POGINGEN)) {
            $minuten = (int) ceil(RateLimiter::availableIn($sleutel) / 60);
            throw ValidationException::withMessages([
                'login' => "Te veel pogingen. Probeer het over {$minuten} minuten opnieuw.",
            ]);
        }

        $veld = str_contains($login, '@') ? 'email' : 'gebruikersnaam';
        $user = User::where($veld, $login)->first();

        if (! $user || ! $user->actief || ! Hash::check($gegevens['wachtwoord'], $user->password)) {
            RateLimiter::hit($sleutel, self::BLOKKADE_SECONDEN);
            throw ValidationException::withMessages([
                'login' => 'Deze inloggegevens kloppen niet.',
            ])->redirectTo(route('inloggen'));
        }

        RateLimiter::clear($sleutel);

        if ($user->rol->vereistTweestaps()) {
            $request->session()->regenerate();
            $request->session()->put('tweestaps.gebruiker_id', $user->id);
            $request->session()->put('tweestaps.sinds', now()->getTimestamp());

            return redirect()->route($user->heeftTweestaps() ? 'tweestaps.code' : 'tweestaps.instellen');
        }

        Inloggen::voltooi($request, $user);

        return Inloggen::naarStart($user);
    }

    public function uitloggen(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('inloggen')->with('melding', 'Je bent uitgelogd.');
    }
}
