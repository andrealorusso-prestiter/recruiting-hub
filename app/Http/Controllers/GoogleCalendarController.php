<?php

namespace App\Http\Controllers;

use App\Services\GoogleCalendarService;
use Google\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GoogleCalendarController extends Controller
{
    public function __construct(private readonly GoogleCalendarService $calendarService) {}

    public function redirect(): RedirectResponse
    {
        $client = new Client();
        $client->setClientId(config('google.client_id'));
        $client->setClientSecret(config('google.client_secret'));
        $client->setRedirectUri(config('google.redirect_uri'));
        $client->addScope(\Google\Service\Calendar::CALENDAR);
        $client->setAccessType('offline');
        $client->setPrompt('consent');

        return redirect($client->createAuthUrl());
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->has('error')) {
            return redirect('/admin/google-calendar')
                ->with('error', 'Autorizzazione negata: ' . $request->get('error'));
        }

        $client = new Client();
        $client->setClientId(config('google.client_id'));
        $client->setClientSecret(config('google.client_secret'));
        $client->setRedirectUri(config('google.redirect_uri'));

        $token = $client->fetchAccessTokenWithAuthCode($request->get('code'));

        if (isset($token['error'])) {
            return redirect('/admin/google-calendar')
                ->with('error', 'Errore durante il collegamento: ' . $token['error_description']);
        }

        auth()->user()->update([
            'google_access_token'     => $token['access_token'],
            'google_refresh_token'    => $token['refresh_token'] ?? auth()->user()->google_refresh_token,
            'google_token_expires_at' => now()->addSeconds($token['expires_in']),
        ]);

        return redirect('/admin/google-calendar')
            ->with('success', 'Google Calendar collegato con successo.');
    }

    public function disconnect(): RedirectResponse
    {
        auth()->user()->update([
            'google_access_token'     => null,
            'google_refresh_token'    => null,
            'google_token_expires_at' => null,
        ]);

        return redirect('/admin/google-calendar')
            ->with('success', 'Google Calendar disconnesso.');
    }
}
