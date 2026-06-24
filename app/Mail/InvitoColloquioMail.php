<?php

namespace App\Mail;

use App\Models\Colloquio;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvitoColloquioMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Colloquio $colloquio) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Invito a colloquio – ' . config('app.name'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.invito-colloquio',
            with: [
                'linkPrenotazione' => route('prenotazione.show', $this->colloquio->token),
                'scadenza'         => $this->colloquio->token_scade_il->translatedFormat('d F Y'),
                'recruiterNome'    => $this->colloquio->recruiter->name,
                'candidatoNome'    => $this->colloquio->candidato->anonimo
                    ? null
                    : $this->colloquio->candidato->nome,
            ],
        );
    }
}
