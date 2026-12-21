<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Inloggen;
use App\Support\Tweestaps;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TweestapsController extends Controller
{
    /** Na het wachtwoord heb je 10 minuten om de code in te vullen. */
    private const GELDIG_SECONDEN = 10 * 60;

    public function __construct(private Tweestaps $tweestaps) {}

    public function instellenTonen(Request $request): View|RedirectResponse
    {
        $user = $this->wachtendeGebruiker($request);
        if (! $user) {
            return $this->terugNaarInloggen();
        }
        if ($user->heeftTweestaps()) {
            return redirect()->route('tweestaps.code');
        }

        $geheim = $request->session()->get('tweestaps.nieuw_geheim');
        if (! $geheim) {
            $geheim = $this->tweestaps->nieuwGeheim();
            $request->session()->put('tweestaps.nieuw_geheim', $geheim);
        }

        return view('auth.tweestaps-instellen', [
            'qr' => $this->tweestaps->qrSvg($user->inlognaam(), $geheim),
            'geheim' => trim(chunk_split($geheim, 4, ' ')),
        ]);
    }

    public function instellenOpslaan(Request $request): RedirectResponse
    {
        $user = $this->wachtendeGebruiker($request);
        $geheim = $request->session()->get('tweestaps.nieuw_geheim');
        if (! $user || ! $geheim) {
            return $this->terugNaarInloggen();
        }

        $code = $this->codeUitVerzoek($request);
        $this->controleerPogingen($user);

        $tijdstap = $this->tweestaps->controleer($geheim, $code, null);
        if ($tijdstap === null) {
            $this->foutePoging($user);
        }

        $herstelcodes = $this->tweestaps->nieuweHerstelcodes();
        $user->forceFill([
            'tweestaps_geheim' => $geheim,
            'tweestaps_herstelcodes' => $this->tweestaps->hashHerstelcodes($herstelcodes),
            'tweestaps_bevestigd_op' => now(),
            'tweestaps_laatste_tijdstap' => $tijdstap,
        ])->save();

        RateLimiter::clear($this->sleutel($user));
        Inloggen::voltooi($request, $user);

        return redirect()->route('tweestaps.herstelcodes')->with('herstelcodes', $herstelcodes);
    }

    public function codeTonen(Request $request): View|RedirectResponse
    {
        $user = $this->wachtendeGebruiker($request);
        if (! $user) {
            return $this->terugNaarInloggen();
        }
        if (! $user->heeftTweestaps()) {
            return redirect()->route('tweestaps.instellen');
        }

        return view('auth.tweestaps-code');
    }

    public function codeControleren(Request $request): RedirectResponse
    {
        $user = $this->wachtendeGebruiker($request);
        if (! $user || ! $user->heeftTweestaps()) {
            return $this->terugNaarInloggen();
        }

        $code = $this->codeUitVerzoek($request);
        $this->controleerPogingen($user);

        if (str_contains($code, '-')) {
            if (! $this->tweestaps->gebruikHerstelcode($user, $code)) {
                $this->foutePoging($user);
            }
        } else {
            $tijdstap = $this->tweestaps->controleer($user->tweestaps_geheim, $code, $user->tweestaps_laatste_tijdstap);
            if ($tijdstap === null) {
                $this->foutePoging($user);
            }
            $user->forceFill(['tweestaps_laatste_tijdstap' => $tijdstap])->save();
        }

        RateLimiter::clear($this->sleutel($user));
        Inloggen::voltooi($request, $user);

        return Inloggen::naarStart($user);
    }

    public function herstelcodesTonen(Request $request): View|RedirectResponse
    {
        $codes = $request->session()->get('herstelcodes');
        if (! $codes) {
            return redirect()->route('start');
        }

        return view('auth.tweestaps-herstelcodes', ['codes' => $codes]);
    }

    private function wachtendeGebruiker(Request $request): ?User
    {
        $id = $request->session()->get('tweestaps.gebruiker_id');
        $sinds = (int) $request->session()->get('tweestaps.sinds', 0);
        if (! $id || now()->getTimestamp() - $sinds > self::GELDIG_SECONDEN) {
            $request->session()->forget(['tweestaps.gebruiker_id', 'tweestaps.sinds', 'tweestaps.nieuw_geheim']);

            return null;
        }

        $user = User::find($id);

        return $user && $user->actief && $user->rol->vereistTweestaps() ? $user : null;
    }

    private function codeUitVerzoek(Request $request): string
    {
        $gegevens = $request->validate(
            ['code' => ['required', 'string', 'max:20']],
            ['code.required' => 'Vul de code in.'],
        );

        return trim($gegevens['code']);
    }

    private function sleutel(User $user): string
    {
        return 'tweestaps|'.$user->id;
    }

    private function controleerPogingen(User $user): void
    {
        $sleutel = $this->sleutel($user);
        if (RateLimiter::tooManyAttempts($sleutel, InloggenController::MAX_POGINGEN)) {
            $minuten = (int) ceil(RateLimiter::availableIn($sleutel) / 60);
            throw ValidationException::withMessages([
                'code' => "Te veel pogingen. Probeer het over {$minuten} minuten opnieuw.",
            ]);
        }
    }

    private function foutePoging(User $user): never
    {
        RateLimiter::hit($this->sleutel($user), InloggenController::BLOKKADE_SECONDEN);

        throw ValidationException::withMessages(['code' => 'Deze code klopt niet.']);
    }

    private function terugNaarInloggen(): RedirectResponse
    {
        return redirect()->route('inloggen')->with('melding', 'Log opnieuw in.');
    }
}
