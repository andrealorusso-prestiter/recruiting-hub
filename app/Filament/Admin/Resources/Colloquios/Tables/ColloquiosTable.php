<?php

namespace App\Filament\Admin\Resources\Colloquios\Tables;

use App\Enums\StatoColloquio;
use App\Mail\InvitoColloquioMail;
use App\Models\Colloquio;
use Filament\Actions\Action;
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
                    ->formatStateUsing(fn ($state, Colloquio $record): string => $record->candidato->anonimo
                        ? "Anonimo"
                        : trim(($record->candidato->nome ?? "") . " " . ($record->candidato->cognome ?? ""))
                    )
                    ->searchable(["candidati.nome", "candidati.cognome"])
                    ->sortable(),

                TextColumn::make("candidato.email")
                    ->label("Email")
                    ->searchable()
                    ->copyable(),

                TextColumn::make("stato")
                    ->label("Stato")
                    ->badge()
                    ->color(fn (StatoColloquio $state) => $state->color())
                    ->formatStateUsing(fn (StatoColloquio $state) => $state->label()),

                TextColumn::make("slot_data")
                    ->label("Data colloquio")
                    ->date("d/m/Y")
                    ->placeholder("—")
                    ->sortable(),

                TextColumn::make("slot_ora")
                    ->label("Ora")
                    ->time("H:i")
                    ->placeholder("—"),

                TextColumn::make("recruiter.name")
                    ->label("Recruiter")
                    ->sortable(),

                TextColumn::make("inviato_il")
                    ->label("Invitato il")
                    ->dateTime("d/m/Y H:i")
                    ->sortable(),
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
