<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class Inloggen
{
    /** Gebruiker echt inloggen, na wachtwoord (en zo nodig de code uit de app). */
    public static function voltooi(Request $request, User $user): void
    {
        $request->session()->forget(['tweestaps.gebruiker_id', 'tweestaps.sinds', 'tweestaps.nieuw_geheim']);
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('ingelogd_op', now()->getTimestamp());
    }

    public static function naarStart(User $user): RedirectResponse
    {
        return redirect()->intended(route($user->rol->startRoute()));
    }
}
