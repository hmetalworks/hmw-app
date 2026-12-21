<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logt uit als je langer ingelogd bent dan je rol toestaat
 * (Kantoor 7 dagen, Werkplaats 30 dagen, Medewerker 365 dagen) of als je account uit staat.
 */
class MaxIngelogdDuur
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user) {
            $ingelogdOp = (int) $request->session()->get('ingelogd_op', 0);
            $maxSeconden = $user->rol->maxIngelogdDagen() * 86400;

            if (! $user->actief || $ingelogdOp === 0 || now()->getTimestamp() - $ingelogdOp > $maxSeconden) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('inloggen')->with('melding', 'Je bent automatisch uitgelogd. Log opnieuw in.');
            }
        }

        return $next($request);
    }
}
