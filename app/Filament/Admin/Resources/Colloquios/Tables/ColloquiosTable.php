<?php

namespace App\Filament\Admin\Resources\Colloquios\Tables;

use App\Enums\EsitoColloquio;
use App\Enums\StatoColloquio;
use App\Mail\InvitoColloquioMail;
use App\Models\Colloquio;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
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
                        'class'        => 'esito-select',
                        'style'        => 'min-width:7rem;cursor:pointer;border-radius:0.375rem;font-weight:500;color:#111827;' . match ($state?->value ?? '') {
                            'positivo'  => 'background-color:#f0fdf4;border-color:#4ade80;',
                            'negativo'  => 'background-color:#fef2f2;border-color:#f87171;',
                            'annullato' => 'background-color:#f3f4f6;border-color:#9ca3af;',
                            default     => 'background-color:#fff;border-color:#d1d5db;',
                        },
                        'x-bind:style' => "
                            'min-width:7rem;cursor:pointer;border-radius:0.375rem;font-weight:500;color:#111827;' +
                            ({
                                positivo:  'background-color:#f0fdf4;border-color:#4ade80;',
                                negativo:  'background-color:#fef2f2;border-color:#f87171;',
                                annullato: 'background-color:#f3f4f6;border-color:#9ca3af;',
                            }[state] ?? 'background-color:#fff;border-color:#d1d5db;')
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

                Action::make("modifica_note")
                    ->label("Modifica note")
                    ->icon("heroicon-o-pencil-square")
                    ->color("gray")
                    ->modalHeading("Note sul colloquio")
                    ->modalSubmitActionLabel("Salva")
                    ->fillForm(fn (Colloquio $record): array => ['note' => $record->note])
                    ->form([
                        Textarea::make('note')
                            ->label('Note')
                            ->rows(5)
                            ->columnSpanFull(),
                    ])
                    ->action(fn (Colloquio $record, array $data) => $record->update(['note' => $data['note']])),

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
