<?php

namespace App\Filament\Admin\Resources\Candidatos\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CandidatoInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informazioni personali')
                    ->schema([
                        IconEntry::make('anonimo')
                            ->label('Anonimo')
                            ->boolean(),

                        TextEntry::make('nome')
                            ->label('Nome')
                            ->placeholder('—'),

                        TextEntry::make('cognome')
                            ->label('Cognome')
                            ->placeholder('—'),

                        TextEntry::make('email')
                            ->label('Email'),
                    ])
                    ->columns(2),

                Section::make('Documenti')
                    ->schema([
                        TextEntry::make('path_cv')
                            ->label('Percorso CV')
                            ->placeholder('—'),

                        TextEntry::make('path_foto')
                            ->label('Percorso foto profilo')
                            ->placeholder('—'),
                    ])
                    ->columns(2),

                Section::make('Date')
                    ->schema([
                        TextEntry::make('data_creazione')
                            ->label('Creato il')
                            ->date('d/m/Y'),

                        TextEntry::make('ora_creazione')
                            ->label('Ora creazione')
                            ->time('H:i'),

                        TextEntry::make('ultimo_aggiornamento')
                            ->label('Ultimo aggiornamento')
                            ->date('d/m/Y'),

                        TextEntry::make('ora_ultimo_aggiornamento')
                            ->label('Ora aggiornamento')
                            ->time('H:i'),
                    ])
                    ->columns(2),
            ]);
    }
}
