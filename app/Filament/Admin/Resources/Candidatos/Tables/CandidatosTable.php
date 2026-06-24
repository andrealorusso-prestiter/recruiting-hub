<?php

namespace App\Filament\Admin\Resources\Candidatos\Tables;

use App\Filament\Admin\Actions\InvitaAColloquioAction;
use App\Models\Candidato;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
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
                    ->formatStateUsing(fn ($state, Candidato $record): string => $record->anonimo ? '—' : ($state ?? '—'))
                    ->searchable(),

                TextColumn::make('cognome')
                    ->label('Cognome')
                    ->formatStateUsing(fn ($state, Candidato $record): string => $record->anonimo ? '—' : ($state ?? '—'))
                    ->searchable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable(),

                IconColumn::make('anonimo')
                    ->label('Anonimo')
                    ->boolean(),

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
            ->filters([
                TernaryFilter::make('anonimo')
                    ->label('Anonimo')
                    ->trueLabel('Solo anonimi')
                    ->falseLabel('Solo non anonimi'),
            ])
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
