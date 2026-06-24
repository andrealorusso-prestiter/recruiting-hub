<?php

namespace App\Notifications;

use App\Models\Colloquio;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SlotPrenotatoNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly Colloquio $colloquio) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $candidato = $this->colloquio->candidato;
        $nome = $candidato->anonimo
            ? 'Il candidato'
            : trim(($candidato->nome ?? '') . ' ' . ($candidato->cognome ?? ''));

        return (new MailMessage())
            ->subject('Colloquio prenotato – ' . config('app.name'))
            ->markdown('mail.slot-prenotato', [
                'nomeCompleto' => $nome,
                'data'         => $this->colloquio->slot_data->translatedFormat('l d F Y'),
                'ora'          => \Carbon\Carbon::parse($this->colloquio->slot_ora)->format('H:i'),
            ]);
    }

    public function toDatabase(object $notifiable): array
    {
        $candidato = $this->colloquio->candidato;
        $nome = $candidato->anonimo
            ? 'Candidato anonimo'
            : trim(($candidato->nome ?? '') . ' ' . ($candidato->cognome ?? ''));

        return [
            'title'   => 'Colloquio prenotato',
            'body'    => $nome . ' ha prenotato il colloquio per il ' .
                $this->colloquio->slot_data->translatedFormat('d F Y') .
                ' alle ' . \Carbon\Carbon::parse($this->colloquio->slot_ora)->format('H:i'),
            'colloquio_id' => $this->colloquio->id,
        ];
    }
}
