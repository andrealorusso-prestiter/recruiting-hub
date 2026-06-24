<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; }
        .btn { display: inline-block; padding: 12px 28px; background: #f59e0b; color: #fff; text-decoration: none; border-radius: 6px; font-weight: bold; margin: 20px 0; }
        .footer { font-size: 12px; color: #888; margin-top: 30px; border-top: 1px solid #eee; padding-top: 16px; }
    </style>
</head>
<body>
    @if($candidatoNome)
        <p>Gentile {{ $candidatoNome }},</p>
    @else
        <p>Gentile candidato/a,</p>
    @endif

    <p>
        Siamo lieti di invitarti a un colloquio conoscitivo con il nostro team.
        Clicca il pulsante qui sotto per scegliere uno degli slot disponibili:
    </p>

    <a href="{{ $linkPrenotazione }}" class="btn">Prenota il tuo colloquio</a>

    <p>
        Il link è personale e scadrà il <strong>{{ $scadenza }}</strong>.
        Se non riesci ad accedere, contatta il recruiter che ti ha inviato questo messaggio.
    </p>

    <div class="footer">
        <p>{{ config('app.name') }} — {{ $recruiterNome }}</p>
        <p style="font-size:11px; color:#aaa;">
            Se non hai richiesto questo invito, ignora questa email.
        </p>
    </div>
</body>
</html>
