<?php

namespace App\Filament\Admin\Resources\Colloquios\Tables;

use App\Enums\EsitoColloquio;
use App\Enums\StatoColloquio;
use App\Mail\InvitoColloquioMail;
use App\Models\Colloquio;
use Filament\Actions\Action;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ColloquiosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make("candidato.cognome")
                    ->label("Candidato")
                    ->formatStateUsing(fn ($_state, Colloquio $record): string =>
                        trim(($record->candidato->nome ?? '') . ' ' . ($record->candidato->cognome ?? '')) ?: $record->candidato->email
                    )
                    ->description(fn (Colloquio $record): string => $record->candidato->email)
                    ->searchable(["candidati.nome", "candidati.cognome", "candidati.email"])
                    ->sortable(),

                TextColumn::make("stato")
                    ->label("Stato")
                    ->badge()
                    ->color(fn (StatoColloquio $state) => $state->color())
                    ->formatStateUsing(fn (StatoColloquio $state) => $state->label()),

                SelectColumn::make("esito")
                    ->label("Esito")
                    ->options([
                        EsitoColloquio::Positivo->value  => EsitoColloquio::Positivo->label(),
                        EsitoColloquio::Negativo->value  => EsitoColloquio::Negativo->label(),
                        EsitoColloquio::Annullato->value => EsitoColloquio::Annullato->label(),
                    ])
                    ->placeholder('—')
                    ->extraInputAttributes(fn ($state): array => [
                        'class'        => 'w-32 rounded-md font-medium cursor-pointer ' . match ($state?->value ?? '') {
                            'positivo'  => 'bg-green-50 text-green-700 border-green-400',
                            'negativo'  => 'bg-red-50 text-red-700 border-red-400',
                            'annullato' => 'bg-gray-100 text-gray-500 border-gray-400',
                            default     => 'bg-white text-gray-400 border-gray-300',
                        },
                        'x-on:change' => "
                            const c = {
                                positivo:  'bg-green-50 text-green-700 border-green-400',
                                negativo:  'bg-red-50 text-red-700 border-red-400',
                                annullato: 'bg-gray-100 text-gray-500 border-gray-400',
                            };
                            \$el.className = \$el.className
                                .replace(/bg-\\S+|text-\\S+|border-\\S+/g, '')
                                .trim();
                            (\$el.value && c[\$el.value] ? c[\$el.value] : 'bg-white text-gray-400 border-gray-300')
                                .split(' ')
                                .forEach(cls => \$el.classList.add(cls));
                        ",
                    ]),

                TextColumn::make("slot_data")
                    ->label("Data e ora")
                    ->formatStateUsing(fn ($state, Colloquio $record): string =>
                        $record->slot_data
                            ? $record->slot_data->format('d/m/Y') . ' ' . substr($record->slot_ora ?? '', 0, 5)
                            : '—'
                    )
                    ->sortable(),

                TextColumn::make("recruiter.name")
                    ->label("Recruiter")
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make("inviato_il")
                    ->label("Invitato il")
                    ->dateTime("d/m/Y H:i")
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort("inviato_il", "desc")
            ->filters([
                SelectFilter::make("stato")
                    ->label("Stato")
                    ->options([
                        "invitato"   => "In attesa",
                        "prenotato"  => "Prenotato",
                        "presentato" => "Presentato",
                    ]),
            ])
            ->recordActions([
                Action::make("segna_presentato")
                    ->label("Segna come Presentato")
                    ->icon("heroicon-o-check-badge")
                    ->color("info")
                    ->requiresConfirmation()
                    ->modalHeading("Conferma presenza")
                    ->modalDescription("Il candidato si è presentato al colloquio?")
                    ->visible(fn (Colloquio $record) => $record->stato === StatoColloquio::Prenotato)
                    ->action(fn (Colloquio $record) => $record->update(["stato" => "presentato"])),

                Action::make("reinvia_invito")
                    ->label("Reinvia invito")
                    ->icon("heroicon-o-arrow-path")
                    ->color("warning")
                    ->requiresConfirmation()
                    ->modalHeading("Reinvia invito")
                    ->modalDescription("Verrà generato un nuovo link e inviata una nuova email al candidato.")
                    ->visible(fn (Colloquio $record) => $record->stato === StatoColloquio::Invitato)
                    ->action(function (Colloquio $record) {
                        $record->update([
                            "token"          => Str::random(64),
                            "token_scade_il" => Colloquio::calcolaScadenza()->toDateString(),
                            "inviato_il"     => now(),
                        ]);
                        $record->load(["candidato", "recruiter"]);
                        Mail::to($record->candidato->email)->send(new InvitoColloquioMail($record));
                    }),

                Action::make("visualizza_candidato")
                    ->label("Vai al candidato")
                    ->icon("heroicon-o-arrow-top-right-on-square")
                    ->color("gray")
                    ->url(fn (Colloquio $record) => route("filament.admin.resources.candidati.view", [
                        "record" => $record->id_candidato,
                    ]))
                    ->openUrlInNewTab(),
            ]);
    }
}
