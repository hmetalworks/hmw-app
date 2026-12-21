<?php

use App\Http\Controllers\Auth\InloggenController;
use App\Http\Controllers\Auth\TweestapsController;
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
    Route::view('/werkplaats', 'start.werkplaats')->middleware('rol:kantoor,werkplaats')->name('werkplaats.start');
    Route::view('/mijn-dag', 'start.mijn-dag')->name('medewerker.start');
});
