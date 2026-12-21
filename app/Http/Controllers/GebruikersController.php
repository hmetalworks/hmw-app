<?php

namespace App\Http\Controllers;

use App\Enums\Rol;
use App\Enums\Soort;
use App\Models\User;
use App\Support\WachtwoordRegels;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GebruikersController extends Controller
{
    private const MELDINGEN = [
        'name.required' => 'Vul een naam in.',
        'email.required' => 'Vul een e-mailadres in.',
        'email.email' => 'Dit is geen geldig e-mailadres.',
        'email.unique' => 'Dit e-mailadres wordt al gebruikt.',
        'gebruikersnaam.required' => 'Vul een gebruikersnaam in.',
        'gebruikersnaam.regex' => 'Gebruikersnaam: alleen kleine letters, cijfers, punt, - en _ (2 tot 40 tekens).',
        'gebruikersnaam.unique' => 'Deze gebruikersnaam wordt al gebruikt.',
        'soort.required' => 'Kies vast of zzp.',
        'wachtwoord.required' => 'Vul een wachtwoord in.',
        'wachtwoord.min' => 'Het wachtwoord moet minimaal :min tekens hebben.',
        'wachtwoord.confirmed' => 'De twee wachtwoorden zijn niet gelijk.',
    ];

    public function index(Request $request): View
    {
        $ik = $request->user();
        $gebruikers = User::query()
            ->orderByDesc('actief')
            ->orderBy('rol')
            ->orderBy('name')
            ->get()
            ->filter(fn (User $u) => $ik->magBeheren($u) || $u->is($ik));

        return view('gebruikers.index', ['gebruikers' => $gebruikers]);
    }

    public function create(Request $request): View
    {
        return view('gebruikers.form', [
            'gebruiker' => new User(['rol' => Rol::Medewerker, 'soort' => Soort::Vast, 'actief' => true]),
            'rollen' => $request->user()->magRollenAanmaken(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $ik = $request->user();
        $request->merge([
            'email' => $request->filled('email') ? Str::lower(trim($request->input('email'))) : null,
            'gebruikersnaam' => $request->filled('gebruikersnaam') ? Str::lower(trim($request->input('gebruikersnaam'))) : null,
        ]);

        $rolWaarden = array_map(fn (Rol $r) => $r->value, $ik->magRollenAanmaken());
        $request->validate(['rol' => ['required', Rule::in($rolWaarden)]], ['rol.in' => 'Deze rol mag je niet aanmaken.']);
        $rol = Rol::from($request->input('rol'));

        $gegevens = $request->validate(array_merge($this->regelsVoorGegevens($rol), [
            'email' => $rol->logtInMetEmail() ? ['required', 'email', 'max:255', 'unique:users,email'] : ['nullable', 'prohibited'],
            'gebruikersnaam' => $rol->logtInMetEmail() ? ['nullable', 'prohibited'] : ['required', 'regex:/^[a-z0-9._-]{2,40}$/', 'unique:users,gebruikersnaam'],
            'wachtwoord' => ['required', 'string', 'min:'.WachtwoordRegels::minimaleLengte($rol), 'max:255', 'confirmed'],
        ]), self::MELDINGEN);

        $gebruiker = User::create([
            'name' => $gegevens['name'],
            'email' => $gegevens['email'] ?? null,
            'gebruikersnaam' => $gegevens['gebruikersnaam'] ?? null,
            'rol' => $rol,
            'actief' => true,
            'soort' => $gegevens['soort'] ?? null,
            'notitie' => $gegevens['notitie'] ?? null,
            'password' => $gegevens['wachtwoord'],
        ]);

        return redirect()->route('gebruikers.index')
            ->with('melding', "{$gebruiker->name} is aangemaakt. Inloggen met: {$gebruiker->inlognaam()}");
    }

    public function edit(Request $request, User $gebruiker): View
    {
        $this->magBeheren($request, $gebruiker);

        return view('gebruikers.form', ['gebruiker' => $gebruiker, 'rollen' => [$gebruiker->rol]]);
    }

    public function update(Request $request, User $gebruiker): RedirectResponse
    {
        $this->magBeheren($request, $gebruiker);

        $gegevens = $request->validate(array_merge($this->regelsVoorGegevens($gebruiker->rol), [
            'actief' => ['boolean'],
        ]), self::MELDINGEN);

        $actief = $request->boolean('actief');
        if (! $actief && $gebruiker->is($request->user())) {
            return back()->withErrors(['actief' => 'Je kunt je eigen account niet uitzetten.']);
        }

        $gebruiker->update([
            'name' => $gegevens['name'],
            'soort' => $gegevens['soort'] ?? null,
            'notitie' => $gegevens['notitie'] ?? null,
            'actief' => $actief,
        ]);

        return redirect()->route('gebruikers.index')->with('melding', "{$gebruiker->name} is bijgewerkt.");
    }

    public function wachtwoord(Request $request, User $gebruiker): RedirectResponse
    {
        $this->magBeheren($request, $gebruiker);

        $gegevens = $request->validate([
            'wachtwoord' => ['required', 'string', 'min:'.WachtwoordRegels::minimaleLengte($gebruiker->rol), 'max:255', 'confirmed'],
        ], self::MELDINGEN);

        $gebruiker->password = $gegevens['wachtwoord'];
        $gebruiker->save();

        return redirect()->route('gebruikers.index')->with('melding', "Nieuw wachtwoord gezet voor {$gebruiker->name}.");
    }

    public function tweestapsResetten(Request $request, User $gebruiker): RedirectResponse
    {
        $this->magBeheren($request, $gebruiker);
        abort_unless($request->user()->rol === Rol::Kantoor && $gebruiker->rol === Rol::Kantoor, 403);

        $gebruiker->forceFill([
            'tweestaps_geheim' => null,
            'tweestaps_herstelcodes' => null,
            'tweestaps_bevestigd_op' => null,
            'tweestaps_laatste_tijdstap' => null,
        ])->save();

        return redirect()->route('gebruikers.index')
            ->with('melding', "Code-app gereset voor {$gebruiker->name}. Bij de volgende keer inloggen stelt die hem opnieuw in.");
    }

    /** @return array<string, list<mixed>> */
    private function regelsVoorGegevens(Rol $rol): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'soort' => $rol === Rol::Kantoor ? ['nullable', Rule::enum(Soort::class)] : ['required', Rule::enum(Soort::class)],
            'notitie' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function magBeheren(Request $request, User $gebruiker): void
    {
        abort_unless($request->user()->magBeheren($gebruiker), 403, 'Deze gebruiker mag je niet beheren.');
    }
}
