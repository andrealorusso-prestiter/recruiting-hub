<?php

namespace App\Filament\Admin\Resources\Candidatos\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class CandidatoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informazioni personali')
                    ->schema([
                        Toggle::make('anonimo')
                            ->label('Anonimo')
                            ->helperText('Se attivo, nome e cognome non saranno richiesti')
                            ->live()
                            ->default(false)
                            ->columnSpanFull(),

                        TextInput::make('nome')
                            ->label('Nome')
                            ->maxLength(100)
                            ->hidden(fn (Get $get): bool => (bool) $get('anonimo')),

                        TextInput::make('cognome')
                            ->label('Cognome')
                            ->maxLength(100)
                            ->hidden(fn (Get $get): bool => (bool) $get('anonimo')),

                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Documenti')
                    ->schema([
                        TextInput::make('path_cv')
                            ->label('Percorso CV')
                            ->placeholder('es. cv/mario_rossi.pdf')
                            ->maxLength(500),

                        TextInput::make('path_foto')
                            ->label('Percorso foto profilo')
                            ->placeholder('es. foto/mario_rossi.jpg')
                            ->maxLength(500),
                    ])
                    ->columns(2),
            ]);
    }
}
