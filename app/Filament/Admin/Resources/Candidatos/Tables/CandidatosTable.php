<?php

namespace App\Filament\Admin\Resources\Candidatos\Tables;

use App\Filament\Admin\Actions\InvitaAColloquioAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CandidatosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id_candidato')
                    ->label('ID')
                    ->sortable(),

                TextColumn::make('nome')
                    ->label('Nome')
                    ->placeholder('—')
                    ->searchable(),

                TextColumn::make('cognome')
                    ->label('Cognome')
                    ->placeholder('—')
                    ->searchable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('colloquioAttivo.stato')
                    ->label('Colloquio')
                    ->badge()
                    ->color(fn ($state) => $state?->color())
                    ->formatStateUsing(fn ($state) => $state?->label() ?? '—'),

                TextColumn::make('data_creazione')
                    ->label('Creato il')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('ultimo_aggiornamento')
                    ->label('Ultimo aggiornamento')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id_candidato', 'desc')
            ->recordActions([
                ViewAction::make()->label('Visualizza'),
                EditAction::make()->label('Modifica'),
                InvitaAColloquioAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label('Elimina selezionati'),
                ]),
            ]);
    }
}
