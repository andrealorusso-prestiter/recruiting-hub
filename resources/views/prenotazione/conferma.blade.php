<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Colloquio confermato – {{ config('app.name') }}</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; color: #333; margin: 0; padding: 20px; }
        .card { max-width: 520px; margin: 60px auto; background: #fff; border-radius: 10px; padding: 36px; box-shadow: 0 2px 12px rgba(0,0,0,.08); text-align: center; }
        .icon { font-size: 48px; margin-bottom: 12px; }
        h1 { font-size: 22px; color: #059669; }
        .detail { background: #f0fdf4; border-radius: 8px; padding: 16px; margin: 20px 0; font-size: 18px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon">✅</div>
        <h1>Colloquio confermato!</h1>
        <p>Il tuo colloquio è stato prenotato con successo.</p>
        <div class="detail">
            {{ $colloquio->slot_data->translatedFormat('l d F Y') }}
            alle {{ \Carbon\Carbon::parse($colloquio->slot_ora)->format('H:i') }}
        </div>
        <p style="color:#888; font-size:14px;">
            Riceverai una conferma sulla tua email. A presto!
        </p>
    </div>
</body>
</html>
