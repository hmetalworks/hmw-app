<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Gebruik: ->middleware('rol:kantoor,werkplaats') */
class HeeftRol
{
    public function handle(Request $request, Closure $next, string ...$rollen): Response
    {
        $user = $request->user();
        if (! $user || ! in_array($user->rol->value, $rollen, true)) {
            abort(403, 'Hier heb je geen toegang toe.');
        }

        return $next($request);
    }
}
