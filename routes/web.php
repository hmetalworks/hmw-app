<?php

use App\Http\Controllers\Auth\InloggenController;
use App\Http\Controllers\Auth\TweestapsController;
use App\Http\Controllers\CapaciteitController;
use App\Http\Controllers\ControleController;
use App\Http\Controllers\FacturerenController;
use App\Http\Controllers\GebruikersController;
use App\Http\Controllers\InkoopfacturenController;
use App\Http\Controllers\InstellingenController;
use App\Http\Controllers\KlokkenController;
use App\Http\Controllers\MateriaalprijzenController;
use App\Http\Controllers\MijnUrenController;
use App\Http\Controllers\MijnWeekController;
use App\Http\Controllers\MontageController;
use App\Http\Controllers\OfferteAfgewezenController;
use App\Http\Controllers\OfferteInhoudController;
use App\Http\Controllers\OfferteMakenController;
use App\Http\Controllers\OffertesController;
use App\Http\Controllers\OfferteVersturenController;
use App\Http\Controllers\OpdrachtArchiefController;
use App\Http\Controllers\OpdrachtbevestigingController;
use App\Http\Controllers\OpdrachtenController;
use App\Http\Controllers\OpdrachtGereedController;
use App\Http\Controllers\PlanningController;
use App\Http\Controllers\RelatiesController;
use App\Http\Controllers\UrenController;
use App\Http\Controllers\VerdelingController;
use App\Http\Controllers\VerkoopfacturenController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Controle voor het uitrollen: geeft alleen aan dat de app draait.
Route::get('/status', fn () => response('De app draait', 200)->header('Content-Type', 'text/plain; charset=utf-8'))
    ->name('status');

Route::middleware('guest')->group(function () {
    Route::get('/inloggen', [InloggenController::class, 'toon'])->name('inloggen');
    Route::post('/inloggen', [InloggenController::class, 'inloggen'])->name('inloggen.verwerken');

    Route::get('/inloggen/code-instellen', [TweestapsController::class, 'instellenTonen'])->name('tweestaps.instellen');
    Route::post('/inloggen/code-instellen', [TweestapsController::class, 'instellenOpslaan'])->name('tweestaps.instellen.opslaan');
    Route::get('/inloggen/code', [TweestapsController::class, 'codeTonen'])->name('tweestaps.code');
    Route::post('/inloggen/code', [TweestapsController::class, 'codeControleren'])->name('tweestaps.code.controleren');
});

Route::middleware(['auth', 'ingelogd.max'])->group(function () {
    Route::post('/uitloggen', [InloggenController::class, 'uitloggen'])->name('uitloggen');
    Route::get('/inloggen/herstelcodes', [TweestapsController::class, 'herstelcodesTonen'])->name('tweestaps.herstelcodes');

    Route::get('/', fn (Request $request) => redirect()->route($request->user()->rol->startRoute()))->name('start');

    // Stap 4: klokken. QR-code op de opdrachtbon = vaste, korte link /k/{nummer}. Iedere rol mag klokken.
    Route::get('/k/{nummer}', [KlokkenController::class, 'opdracht'])->whereNumber('nummer')->name('klokken.opdracht');
    Route::post('/k/{nummer}/start', [KlokkenController::class, 'start'])->whereNumber('nummer')->name('klokken.start');
    Route::post('/klokken/stop', [KlokkenController::class, 'stop'])->name('klokken.stop');
    Route::post('/klokken/pauze', [KlokkenController::class, 'pauze'])->name('klokken.pauze');
    Route::post('/klokken/klaar', [KlokkenController::class, 'klaar'])->name('klokken.klaar');
    Route::get('/klokken/waterjet', [KlokkenController::class, 'waterjet'])->name('klokken.waterjet');
    Route::post('/klokken/{klokregel}/opmerking', [KlokkenController::class, 'opmerking'])->whereNumber('klokregel')->name('klokken.opmerking');
    Route::get('/klokfotos/{klokfoto}', [KlokkenController::class, 'foto'])->whereNumber('klokfoto')->name('klokken.foto');
    Route::delete('/klokfotos/{klokfoto}', [KlokkenController::class, 'fotoWeg'])->whereNumber('klokfoto')->name('klokken.foto.weg');
    Route::post('/klokken/waterjet', [KlokkenController::class, 'waterjetOpslaan'])->name('klokken.waterjet.opslaan');
    Route::get('/mijn-uren', [MijnUrenController::class, 'index'])->name('klokken.mijn');
    Route::get('/mijn-week', [MijnWeekController::class, 'index'])->name('mijnweek.index');
    Route::get('/mijn-uren/{klokregel}', [MijnUrenController::class, 'edit'])->whereNumber('klokregel')->name('klokken.wijzigen');
    Route::put('/mijn-uren/{klokregel}', [MijnUrenController::class, 'update'])->whereNumber('klokregel')->name('klokken.bijwerken');
    Route::get('/klokken/{klokregel}/gestopt', [KlokkenController::class, 'gestopt'])->whereNumber('klokregel')->name('klokken.gestopt');

    Route::view('/kantoor', 'start.kantoor')->middleware('rol:kantoor')->name('kantoor.start');
    Route::middleware('rol:kantoor')->prefix('controle')->name('controle.')->group(function () {
        Route::get('/', [ControleController::class, 'index'])->name('index');
        Route::get('/pakket/{nummer}', [ControleController::class, 'pakket'])->whereNumber('nummer')->name('pakket');
        Route::get('/offertes', [ControleController::class, 'offertes'])->name('offertes');
    });
    Route::middleware('rol:kantoor')->prefix('instellingen')->name('instellingen.')->group(function () {
        Route::get('/', [InstellingenController::class, 'index'])->name('index');
        Route::put('/', [InstellingenController::class, 'update'])->name('update');
        Route::post('/handtekening', [InstellingenController::class, 'handtekening'])->name('handtekening');
        Route::get('/handtekening', [InstellingenController::class, 'toonHandtekening'])->name('handtekening.toon');
    });
    // Verkoopfacturen: nu het archief uit Gripp (alleen inzien). Alleen Kantoor.
    Route::middleware('rol:kantoor')->prefix('verkoopfacturen')->name('verkoopfacturen.')->group(function () {
        Route::get('/', [VerkoopfacturenController::class, 'index'])->name('index');
        Route::get('/{nummer}', [VerkoopfacturenController::class, 'show'])->whereNumber('nummer')->name('show');
        Route::get('/{nummer}/pdf', [VerkoopfacturenController::class, 'pdf'])->whereNumber('nummer')->name('pdf');
        Route::get('/concept/{factuur}', [VerkoopfacturenController::class, 'concept'])->whereNumber('factuur')->name('concept');
        Route::get('/informer/{factuur}', [VerkoopfacturenController::class, 'informer'])->whereNumber('factuur')->name('informer');
        Route::post('/bijwerken', [VerkoopfacturenController::class, 'bijwerken'])->name('bijwerken');
    });
    // Inkoopfacturen: het archief uit Gripp (alleen inzien), met bijlagen. Alleen Kantoor.
    Route::middleware('rol:kantoor')->prefix('inkoopfacturen')->name('inkoopfacturen.')->group(function () {
        Route::get('/', [InkoopfacturenController::class, 'index'])->name('index');
        Route::get('/{factuur}', [InkoopfacturenController::class, 'show'])->whereNumber('factuur')->name('show');
        Route::get('/bijlage/{bijlage}', [InkoopfacturenController::class, 'bijlage'])->whereNumber('bijlage')->name('bijlage');
    });

    Route::middleware('rol:kantoor')->prefix('offertes')->name('offertes.')->group(function () {
        Route::get('/', [OffertesController::class, 'index'])->name('index');
        Route::get('/nieuw', [OfferteMakenController::class, 'create'])->name('create');
        Route::post('/', [OfferteMakenController::class, 'store'])->name('store');
        Route::get('/{nummer}', [OffertesController::class, 'show'])->whereNumber('nummer')->name('show');
        Route::get('/{nummer}/pdf', [OffertesController::class, 'pdf'])->whereNumber('nummer')->name('pdf');
        Route::post('/{nummer}/afgewezen', [OfferteAfgewezenController::class, 'afwijzen'])->whereNumber('nummer')->name('afgewezen');
        Route::delete('/{nummer}/afgewezen', [OfferteAfgewezenController::class, 'terugzetten'])->whereNumber('nummer')->name('afgewezen.terug');
        Route::get('/{nummer}/versturen', [OfferteVersturenController::class, 'create'])->whereNumber('nummer')->name('versturen');
        Route::post('/{nummer}/versturen', [OfferteVersturenController::class, 'store'])->whereNumber('nummer')->name('versturen.store');
        Route::get('/{nummer}/verstuurd/{verzending}', [OfferteVersturenController::class, 'pdf'])->whereNumber('nummer')->name('verstuurd');
        Route::get('/concept/{token}', [OffertesController::class, 'concept'])->whereAlphaNumeric('token')->name('concept');
        Route::put('/concept/{token}', [OfferteInhoudController::class, 'concept'])->whereAlphaNumeric('token')->name('concept.opslaan');
        Route::get('/concept/{token}/annuleren', [OfferteMakenController::class, 'conceptAnnuleren'])->whereAlphaNumeric('token')->name('concept.annuleren');
        Route::post('/{nummer}/dupliceren', [OfferteMakenController::class, 'dupliceer'])->whereNumber('nummer')->name('dupliceren');
        Route::get('/{nummer}/wijzigen', [OfferteMakenController::class, 'edit'])->whereNumber('nummer')->name('edit');
        Route::put('/{nummer}', [OfferteMakenController::class, 'update'])->whereNumber('nummer')->name('update');
        Route::delete('/{nummer}', [OfferteMakenController::class, 'destroy'])->whereNumber('nummer')->name('destroy');
        Route::put('/{nummer}/inhoud', [OfferteInhoudController::class, 'update'])->whereNumber('nummer')->name('inhoud.update');
        Route::get('/relaties/{relatie}/contactpersonen', [OfferteMakenController::class, 'contactpersonen'])->name('contactpersonen');
    });
    // Stap 3.3b: de werkplaats ziet opdrachten (zonder prijzen), maakt ze aan en print de bon.
    // Stap 5: uren controleren (Werkplaats en Kantoor; geen bedragen).
    Route::middleware('rol:kantoor,werkplaats')->group(function () {
        Route::get('/planning', [PlanningController::class, 'index'])->name('planning.index');
        Route::get('/verdeling', [VerdelingController::class, 'index'])->name('verdeling.index');
        Route::post('/verdeling/toewijzen', [VerdelingController::class, 'toewijzen'])->name('verdeling.toewijzen');
        Route::post('/verdeling/dag', [VerdelingController::class, 'dag'])->name('verdeling.dag');
        Route::delete('/verdeling', [VerdelingController::class, 'weghalen'])->name('verdeling.weghalen');
        Route::post('/planning/capaciteit/dag', [CapaciteitController::class, 'dag'])->name('capaciteit.dag');
        Route::post('/planning/capaciteit/dicht', [CapaciteitController::class, 'dicht'])->name('capaciteit.dicht');
        Route::post('/planning/capaciteit', [CapaciteitController::class, 'store'])->name('capaciteit.store');
        Route::put('/planning/capaciteit/{mens}', [CapaciteitController::class, 'update'])->name('capaciteit.update');
        Route::delete('/planning/capaciteit/{mens}', [CapaciteitController::class, 'destroy'])->name('capaciteit.destroy');
        Route::post('/planning/leverdatum', [PlanningController::class, 'leverdatum'])->name('planning.leverdatum');
        Route::post('/planning/cel', [PlanningController::class, 'cel'])->name('planning.cel');
        Route::post('/opdrachten/{nummer}/gereed', [OpdrachtGereedController::class, 'gereed'])->whereNumber('nummer')->name('opdrachten.gereed');
        Route::delete('/opdrachten/{nummer}/gereed', [OpdrachtGereedController::class, 'heropenen'])->whereNumber('nummer')->name('opdrachten.heropenen');
    });
    Route::middleware('rol:kantoor,werkplaats')->prefix('uren')->name('uren.')->controller(UrenController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/regel/nieuw', 'create')->name('nieuw');
        Route::post('/regel', 'store')->name('toevoegen');
        Route::get('/regel/{klokregel}', 'edit')->whereNumber('klokregel')->name('regel');
        Route::put('/regel/{klokregel}', 'update')->whereNumber('klokregel')->name('bijwerken');
        Route::delete('/regel/{klokregel}', 'destroy')->whereNumber('klokregel')->name('weghalen');
    });

    Route::middleware('rol:kantoor,werkplaats')->prefix('opdrachten')->name('opdrachten.')->group(function () {
        Route::get('/', [OpdrachtenController::class, 'index'])->name('index');
        Route::get('/nieuw', [OpdrachtenController::class, 'create'])->name('create');
        Route::post('/', [OpdrachtenController::class, 'store'])->name('store');
        Route::get('/{nummer}', [OpdrachtenController::class, 'show'])->whereNumber('nummer')->name('show');
        Route::get('/{nummer}/bon', [OpdrachtenController::class, 'bon'])->whereNumber('nummer')->name('bon');
        Route::post('/{nummer}/montage', [MontageController::class, 'update'])->whereNumber('nummer')->name('montage');
        Route::post('/{nummer}/archief', [OpdrachtArchiefController::class, 'archiveren'])->whereNumber('nummer')->name('archiveren');
        Route::delete('/{nummer}/archief', [OpdrachtArchiefController::class, 'terugzetten'])->whereNumber('nummer')->name('terugzetten');
        Route::get('/relaties/{relatie}/contactpersonen', [OfferteMakenController::class, 'contactpersonen'])->name('contactpersonen');
    });
    Route::middleware('rol:kantoor')->prefix('opdrachten')->name('opdrachten.')->group(function () {
        Route::post('/uit-offerte/{nummer}', [OpdrachtenController::class, 'uitOfferte'])->whereNumber('nummer')->name('uit-offerte');
        Route::get('/{nummer}/factureren', [FacturerenController::class, 'show'])->whereNumber('nummer')->name('factureren');
        Route::post('/{nummer}/factureren', [FacturerenController::class, 'store'])->whereNumber('nummer')->name('factureren.store');
        Route::get('/concept/{token}', [OpdrachtenController::class, 'concept'])->whereAlphaNumeric('token')->name('concept');
        Route::put('/concept/{token}', [OpdrachtenController::class, 'conceptOpslaan'])->whereAlphaNumeric('token')->name('concept.opslaan');
        Route::get('/concept/{token}/annuleren', [OpdrachtenController::class, 'conceptAnnuleren'])->whereAlphaNumeric('token')->name('concept.annuleren');
        Route::get('/{nummer}/wijzigen', [OpdrachtenController::class, 'edit'])->whereNumber('nummer')->name('edit');
        Route::put('/{nummer}', [OpdrachtenController::class, 'update'])->whereNumber('nummer')->name('update');
        Route::delete('/{nummer}', [OpdrachtenController::class, 'destroy'])->whereNumber('nummer')->name('destroy');
        Route::get('/{nummer}/bevestiging', [OpdrachtbevestigingController::class, 'pdf'])->whereNumber('nummer')->name('bevestiging');
        Route::get('/{nummer}/versturen', [OpdrachtbevestigingController::class, 'create'])->whereNumber('nummer')->name('versturen');
        Route::post('/{nummer}/versturen', [OpdrachtbevestigingController::class, 'store'])->whereNumber('nummer')->name('versturen.store');
        Route::get('/{nummer}/verstuurd/{verzending}', [OpdrachtbevestigingController::class, 'verstuurd'])->whereNumber('nummer')->name('verstuurd');
        Route::put('/{nummer}/inhoud', [OpdrachtenController::class, 'inhoud'])->whereNumber('nummer')->name('inhoud.update');
    });
    Route::middleware('rol:kantoor')->prefix('materiaalprijzen')->name('materiaalprijzen.')->group(function () {
        Route::get('/', [MateriaalprijzenController::class, 'index'])->name('index');
        Route::post('/inlezen', [MateriaalprijzenController::class, 'inlezen'])->name('inlezen');
    });
    Route::middleware('rol:kantoor')->prefix('relaties')->name('relaties.')->group(function () {
        Route::get('/', [RelatiesController::class, 'index'])->name('index');
        Route::get('/nieuw', [RelatiesController::class, 'create'])->name('create');
        Route::post('/', [RelatiesController::class, 'store'])->name('store');
        Route::get('/{relatie}', [RelatiesController::class, 'show'])->whereNumber('relatie')->name('show');
        Route::get('/{relatie}/wijzigen', [RelatiesController::class, 'edit'])->whereNumber('relatie')->name('edit');
        Route::put('/{relatie}', [RelatiesController::class, 'update'])->whereNumber('relatie')->name('update');
        Route::delete('/{relatie}', [RelatiesController::class, 'destroy'])->whereNumber('relatie')->name('destroy');
        Route::get('/{relatie}/contactpersonen/nieuw', [RelatiesController::class, 'contactCreate'])->whereNumber('relatie')->name('contact.create');
        Route::post('/{relatie}/contactpersonen', [RelatiesController::class, 'contactStore'])->whereNumber('relatie')->name('contact.store');
        Route::get('/{relatie}/contactpersonen/{contact}', [RelatiesController::class, 'contactEdit'])->whereNumber(['relatie', 'contact'])->name('contact.edit');
        Route::put('/{relatie}/contactpersonen/{contact}', [RelatiesController::class, 'contactUpdate'])->whereNumber(['relatie', 'contact'])->name('contact.update');
        Route::delete('/{relatie}/contactpersonen/{contact}', [RelatiesController::class, 'contactDestroy'])->whereNumber(['relatie', 'contact'])->name('contact.destroy');
    });
    Route::view('/werkplaats', 'start.werkplaats')->middleware('rol:kantoor,werkplaats')->name('werkplaats.start');
    Route::view('/mijn-dag', 'start.mijn-dag')->name('medewerker.start');

    // Gebruikers beheren: Kantoor alles, Werkplaats alleen medewerkers (zie User::magBeheren).
    Route::middleware('rol:kantoor,werkplaats')->prefix('gebruikers')->name('gebruikers.')->group(function () {
        Route::get('/', [GebruikersController::class, 'index'])->name('index');
        Route::get('/nieuw', [GebruikersController::class, 'create'])->name('create');
        Route::post('/', [GebruikersController::class, 'store'])->name('store');
        Route::get('/{gebruiker}', [GebruikersController::class, 'edit'])->name('edit');
        Route::put('/{gebruiker}', [GebruikersController::class, 'update'])->name('update');
        Route::put('/{gebruiker}/wachtwoord', [GebruikersController::class, 'wachtwoord'])->name('wachtwoord');
        Route::post('/{gebruiker}/code-app-resetten', [GebruikersController::class, 'tweestapsResetten'])->name('tweestaps-resetten');
    });
});
