<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Prenota il tuo colloquio – {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; color: #333; margin: 0; padding: 20px; }
        .card { max-width: 640px; margin: 40px auto; background: #fff; border-radius: 10px; padding: 32px; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
        h1 { font-size: 22px; margin-bottom: 8px; }
        .errore { background: #fee2e2; color: #991b1b; padding: 14px; border-radius: 6px; }
        .slot-list { list-style: none; padding: 0; margin: 20px 0; display: grid; gap: 10px; }
        .slot-btn { width: 100%; padding: 12px 16px; border: 2px solid #f59e0b; border-radius: 6px; background: #fff; cursor: pointer; text-align: left; font-size: 15px; transition: background .15s; }
        .slot-btn:hover { background: #fffbeb; }
        .footer { font-size: 12px; color: #888; margin-top: 24px; }
    </style>
</head>
<body>
    <div class="card">
        <h1>{{ config('app.name') }} — Prenotazione colloquio</h1>

        @if (!empty($errore))
            <div class="errore">{{ $errore }}</div>
        @elseif (empty($slots))
            <p>Nessuno slot disponibile nei prossimi 5 giorni lavorativi. Contatta il recruiter.</p>
        @else
            <p>Scegli uno dei seguenti orari disponibili:</p>
            <ul class="slot-list">
                @foreach ($slots as $slot)
                    <li>
                        <form method="POST" action="{{ route('prenotazione.store', $colloquio->token) }}">
                            @csrf
                            <input type="hidden" name="inizio" value="{{ $slot['inizio'] }}">
                            <input type="hidden" name="fine" value="{{ $slot['fine'] }}">
                            <button type="submit" class="slot-btn">{{ $slot['label'] }}</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <p class="footer">Il link scade il {{ $colloquio->token_scade_il->translatedFormat('d F Y') }}.</p>
        @endif
    </div>
</body>
</html>
