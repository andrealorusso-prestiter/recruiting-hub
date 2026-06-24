<?php

namespace App\Http\Controllers;

use App\Enums\StatoColloquio;
use App\Models\Colloquio;
use App\Notifications\SlotPrenotatoNotification;
use App\Services\GoogleCalendarService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PrenotazioneController extends Controller
{
    public function __construct(private readonly GoogleCalendarService $calendarService) {}

    public function show(string $token): View|\Illuminate\Http\RedirectResponse
    {
        $colloquio = Colloquio::where('token', $token)
            ->with(['candidato', 'recruiter'])
            ->first();

        if (! $colloquio) {
            return view('prenotazione.show', ['errore' => 'Link non valido.']);
        }

        if ($colloquio->stato !== StatoColloquio::Invitato) {
            return view('prenotazione.show', ['errore' => 'Questo link è già stato utilizzato.']);
        }

        if ($colloquio->isTokenScaduto()) {
            return view('prenotazione.show', ['errore' => 'Il link è scaduto. Contatta il recruiter.']);
        }

        $from  = now()->startOfDay();
        $to    = Colloquio::calcolaScadenza();
        $slots = $this->calendarService->getAvailableSlots($colloquio->recruiter, $from, $to);

        return view('prenotazione.show', compact('colloquio', 'slots'));
    }

    public function store(Request $request, string $token): View|\Illuminate\Http\RedirectResponse
    {
        $colloquio = Colloquio::where('token', $token)
            ->with(['candidato', 'recruiter'])
            ->first();

        if (! $colloquio || $colloquio->stato !== StatoColloquio::Invitato || $colloquio->isTokenScaduto()) {
            return view('prenotazione.show', ['errore' => 'Link non valido o scaduto.']);
        }

        $request->validate([
            'inizio' => ['required', 'string', 'date'],
            'fine'   => ['required', 'string', 'date'],
        ]);

        $inizio = $request->input('inizio');
        $fine   = $request->input('fine');

        // Anti race-condition: ri-verifica disponibilità slot
        $from  = Carbon::parse($inizio)->subMinutes(1);
        $to    = Carbon::parse($fine)->addMinutes(1);
        $slots = $this->calendarService->getAvailableSlots($colloquio->recruiter, $from, $to, 60);

        $slotDisponibile = collect($slots)->first(fn ($s) => $s['inizio'] === $inizio);

        if (! $slotDisponibile) {
            $from  = now()->startOfDay();
            $to    = Colloquio::calcolaScadenza();
            $slots = $this->calendarService->getAvailableSlots($colloquio->recruiter, $from, $to);

            return view('prenotazione.show', [
                'colloquio' => $colloquio,
                'slots'     => $slots,
                'errore'    => 'Lo slot scelto non è più disponibile. Scegline un altro.',
            ]);
        }

        $googleEventId = $this->calendarService->createEvent(
            $colloquio->recruiter,
            $inizio,
            $fine,
            $colloquio->candidato
        );

        $colloquio->update([
            'stato'          => 'prenotato',
            'slot_data'      => Carbon::parse($inizio)->toDateString(),
            'slot_ora'       => Carbon::parse($inizio)->format('H:i:s'),
            'google_event_id' => $googleEventId,
            'prenotato_il'   => now(),
        ]);

        $colloquio->recruiter->notify(new SlotPrenotatoNotification($colloquio));

        return view('prenotazione.conferma', compact('colloquio'));
    }
}
