<?php

use App\Http\Controllers\GoogleCalendarController;
use App\Http\Controllers\PrenotazioneController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome'));

// Google OAuth — solo utenti autenticati nel pannello
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/google/auth', [GoogleCalendarController::class, 'redirect'])->name('google.auth');
    Route::get('/google/callback', [GoogleCalendarController::class, 'callback'])->name('google.callback');
    Route::post('/google/disconnect', [GoogleCalendarController::class, 'disconnect'])->name('google.disconnect');
});

// Pagina pubblica prenotazione — nessun auth
Route::get('/prenota/{token}', [PrenotazioneController::class, 'show'])->name('prenotazione.show');
Route::post('/prenota/{token}', [PrenotazioneController::class, 'store'])->name('prenotazione.store');
