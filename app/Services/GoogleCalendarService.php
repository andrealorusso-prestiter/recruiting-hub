<?php

namespace App\Services;

use App\Models\Candidato;
use App\Models\User;
use Carbon\Carbon;
use Google\Client;
use Google\Service\Calendar;
use Google\Service\Calendar\Event;
use Google\Service\Calendar\EventAttendee;
use Google\Service\Calendar\EventDateTime;
use Google\Service\Calendar\FreeBusyRequest;
use Google\Service\Calendar\FreeBusyRequestItem;

class GoogleCalendarService
{
    public function isConnected(User $user): bool
    {
        return $user->hasGoogleCalendar();
    }

    public function buildClient(User $user): Client
    {
        $client = new Client();
        $client->setClientId(config('google.client_id'));
        $client->setClientSecret(config('google.client_secret'));
        $client->setRedirectUri(config('google.redirect_uri'));
        $client->addScope(Calendar::CALENDAR);
        $client->setAccessType('offline');

        $client->setAccessToken([
            'access_token'  => $user->google_access_token,
            'refresh_token' => $user->google_refresh_token,
            'expires_in'    => 3600,
            'created'       => $user->google_token_expires_at
                ? $user->google_token_expires_at->copy()->subHour()->timestamp
                : now()->subHour()->timestamp,
        ]);

        return $client;
    }

    public function refreshTokenIfNeeded(User $user): void
    {
        $client = $this->buildClient($user);

        if ($client->isAccessTokenExpired()) {
            $newToken = $client->fetchAccessTokenWithRefreshToken($user->google_refresh_token);

            $user->update([
                'google_access_token'     => $newToken['access_token'],
                'google_token_expires_at' => now()->addSeconds($newToken['expires_in']),
            ]);
        }
    }

    /**
     * @return array<int, array{data: string, ora: string, inizio: string, fine: string, label: string}>
     */
    public function getAvailableSlots(
        User $user,
        Carbon $from,
        Carbon $to,
        int $durationMinutes = 60
    ): array {
        $this->refreshTokenIfNeeded($user);

        $client  = $this->buildClient($user);
        $service = new Calendar($client);
        $tz      = config('app.timezone', 'Europe/Rome');

        $request = new FreeBusyRequest();
        $request->setTimeMin($from->toRfc3339String());
        $request->setTimeMax($to->toRfc3339String());
        $request->setTimeZone($tz);
        $item = new FreeBusyRequestItem();
        $item->setId('primary');
        $request->setItems([$item]);

        $result      = $service->freebusy->query($request);
        $busyPeriods = $result->getCalendars()['primary']->getBusy() ?? [];

        $slots   = [];
        $current = $from->copy()->startOfDay();

        while ($current->lte($to)) {
            if ($current->isWeekend()) {
                $current->addDay();
                continue;
            }

            $dayStart = $current->copy()->setTimeFromTimeString('08:00:00')->setTimezone($tz);
            $dayEnd   = $current->copy()->setTimeFromTimeString('18:00:00')->setTimezone($tz);

            $slotStart = $dayStart->copy();

            while ($slotStart->copy()->addMinutes($durationMinutes)->lte($dayEnd)) {
                $slotEnd  = $slotStart->copy()->addMinutes($durationMinutes);
                $isFree   = true;

                foreach ($busyPeriods as $busy) {
                    $busyStart = Carbon::parse($busy->getStart());
                    $busyEnd   = Carbon::parse($busy->getEnd());

                    if ($slotStart->lt($busyEnd) && $slotEnd->gt($busyStart)) {
                        $isFree = false;
                        break;
                    }
                }

                if ($isFree) {
                    $slots[] = [
                        'data'   => $slotStart->format('Y-m-d'),
                        'ora'    => $slotStart->format('H:i'),
                        'inizio' => $slotStart->toRfc3339String(),
                        'fine'   => $slotEnd->toRfc3339String(),
                        'label'  => $slotStart->translatedFormat('l d F Y') . ' alle ' . $slotStart->format('H:i'),
                    ];
                }

                $slotStart->addMinutes($durationMinutes);
            }

            $current->addDay();
        }

        return $slots;
    }

    public function createEvent(
        User $user,
        string $inizio,
        string $fine,
        Candidato $candidato
    ): string {
        $this->refreshTokenIfNeeded($user);

        $client  = $this->buildClient($user);
        $service = new Calendar($client);
        $tz      = config('app.timezone', 'Europe/Rome');

        $nomeCompleto = $candidato->anonimo
            ? 'Candidato anonimo'
            : trim(($candidato->nome ?? '') . ' ' . ($candidato->cognome ?? ''));

        $event = new Event();
        $event->setSummary('Colloquio – ' . $nomeCompleto);
        $event->setDescription('Email candidato: ' . $candidato->email);

        $start = new EventDateTime();
        $start->setDateTime($inizio);
        $start->setTimeZone($tz);
        $event->setStart($start);

        $end = new EventDateTime();
        $end->setDateTime($fine);
        $end->setTimeZone($tz);
        $event->setEnd($end);

        $recruiterAttendee = new EventAttendee();
        $recruiterAttendee->setEmail($user->email);

        $candidatoAttendee = new EventAttendee();
        $candidatoAttendee->setEmail($candidato->email);

        $event->setAttendees([$recruiterAttendee, $candidatoAttendee]);

        $createdEvent = $service->events->insert('primary', $event, ['sendUpdates' => 'all']);

        return $createdEvent->getId();
    }
}
