<?php

use App\Http\Controllers\Auth\InloggenController;
use App\Http\Controllers\Auth\TweestapsController;
use App\Http\Controllers\ControleController;
use App\Http\Controllers\GebruikersController;
use App\Http\Controllers\InstellingenController;
use App\Http\Controllers\OfferteMakenController;
use App\Http\Controllers\OfferteRegelsController;
use App\Http\Controllers\OffertesController;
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

    Route::view('/kantoor', 'start.kantoor')->middleware('rol:kantoor')->name('kantoor.start');
    Route::middleware('rol:kantoor')->prefix('controle')->name('controle.')->group(function () {
        Route::get('/', [ControleController::class, 'index'])->name('index');
        Route::get('/pakket/{nummer}', [ControleController::class, 'pakket'])->whereNumber('nummer')->name('pakket');
        Route::get('/offertes', [ControleController::class, 'offertes'])->name('offertes');
    });
    Route::middleware('rol:kantoor')->prefix('instellingen')->name('instellingen.')->group(function () {
        Route::get('/', [InstellingenController::class, 'index'])->name('index');
        Route::put('/', [InstellingenController::class, 'update'])->name('update');
    });
    Route::middleware('rol:kantoor')->prefix('offertes')->name('offertes.')->group(function () {
        Route::get('/', [OffertesController::class, 'index'])->name('index');
        Route::get('/nieuw', [OfferteMakenController::class, 'create'])->name('create');
        Route::post('/', [OfferteMakenController::class, 'store'])->name('store');
        Route::get('/{nummer}', [OffertesController::class, 'show'])->whereNumber('nummer')->name('show');
        Route::post('/{nummer}/groepen', [OfferteMakenController::class, 'groepToevoegen'])->whereNumber('nummer')->name('groepen.store');
        Route::get('/{nummer}/wijzigen', [OfferteMakenController::class, 'edit'])->whereNumber('nummer')->name('edit');
        Route::put('/{nummer}', [OfferteMakenController::class, 'update'])->whereNumber('nummer')->name('update');
        Route::get('/{nummer}/groepen/{groep}/wijzigen', [OfferteMakenController::class, 'groepEdit'])->whereNumber(['nummer', 'groep'])->name('groepen.edit');
        Route::put('/{nummer}/groepen/{groep}', [OfferteMakenController::class, 'groepUpdate'])->whereNumber(['nummer', 'groep'])->name('groepen.update');
        Route::patch('/{nummer}/regels/{regel}', [OfferteRegelsController::class, 'update'])->whereNumber(['nummer', 'regel'])->name('regels.update');
        Route::post('/{nummer}/regels/{regel}/dupliceren', [OfferteRegelsController::class, 'dupliceer'])->whereNumber(['nummer', 'regel'])->name('regels.dupliceren');
        Route::delete('/{nummer}/regels/{regel}', [OfferteRegelsController::class, 'destroy'])->whereNumber(['nummer', 'regel'])->name('regels.destroy');
        Route::post('/{nummer}/groepen/{groep}/dupliceren', [OfferteRegelsController::class, 'dupliceerGroep'])->whereNumber(['nummer', 'groep'])->name('groepen.dupliceren');
        Route::delete('/{nummer}/groepen/{groep}', [OfferteRegelsController::class, 'destroyGroep'])->whereNumber(['nummer', 'groep'])->name('groepen.destroy');
        Route::post('/{nummer}/groepen/{groep}/regels', [OfferteRegelsController::class, 'store'])->whereNumber(['nummer', 'groep'])->name('regels.store');
        Route::get('/relaties/{relatie}/contactpersonen', [OfferteMakenController::class, 'contactpersonen'])->name('contactpersonen');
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
