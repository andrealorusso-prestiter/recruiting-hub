<?php

namespace App\Filament\Admin\Resources\Candidatos\Pages;

use App\Filament\Admin\Imports\CandidatoImporter;
use App\Filament\Admin\Resources\Candidatos\CandidatoResource;
use Filament\Actions\CreateAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;

class ListCandidatos extends ListRecords
{
    protected static string $resource = CandidatoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ImportAction::make()
                ->importer(CandidatoImporter::class)
                ->csvDelimiter(';')
                ->label('Importa da file'),

            CreateAction::make()
                ->label('Nuovo candidato'),
        ];
    }
}
