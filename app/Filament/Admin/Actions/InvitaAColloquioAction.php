<?php

namespace App\Filament\Admin\Actions;

use App\Mail\InvitoColloquioMail;
use App\Models\Candidato;
use App\Models\Colloquio;
use App\Services\GoogleCalendarService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class InvitaAColloquioAction
{
    public static function make(): Action
    {
        return Action::make('invita_a_colloquio')
            ->label('Invita a colloquio')
            ->icon('heroicon-o-envelope')
            ->color('primary')
            ->requiresConfirmation()
            ->modalHeading('Invia invito a colloquio')
            ->modalDescription(fn (Candidato $record) => 'Inviare un invito a colloquio a ' .
                ($record->anonimo ? 'questo candidato' : ($record->nome . ' ' . $record->cognome)) . '?')
            ->modalSubmitActionLabel('Invia invito')
            ->visible(fn (Candidato $record) => $record->colloquioAttivo === null)
            ->action(function (Candidato $record) {
                $recruiter = auth()->user();
                $service   = app(GoogleCalendarService::class);

                if (! $service->isConnected($recruiter)) {
                    Notification::make()
                        ->title('Google Calendar non collegato')
                        ->body('Vai in Impostazioni → Google Calendar per collegare il tuo account.')
                        ->warning()
                        ->send();
                    return;
                }

                $token = Str::random(64);

                $colloquio = Colloquio::create([
                    'id_candidato'   => $record->id_candidato,
                    'invitato_da'    => $recruiter->id,
                    'token'          => $token,
                    'stato'          => 'invitato',
                    'token_scade_il' => Colloquio::calcolaScadenza()->toDateString(),
                    'inviato_il'     => now(),
                ]);

                $colloquio->load(['candidato', 'recruiter']);

                Mail::to($record->email)->send(new InvitoColloquioMail($colloquio));

                Notification::make()
                    ->title('Invito inviato')
                    ->body('Email di invito inviata a ' . $record->email)
                    ->success()
                    ->send();
            });
    }
}
