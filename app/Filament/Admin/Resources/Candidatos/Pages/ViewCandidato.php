<?php

namespace App\Filament\Admin\Resources\Candidatos\Pages;

use App\Filament\Admin\Resources\Candidatos\CandidatoResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCandidato extends ViewRecord
{
    protected static string $resource = CandidatoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
