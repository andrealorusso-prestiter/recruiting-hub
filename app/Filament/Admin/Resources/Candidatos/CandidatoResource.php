<?php

namespace App\Filament\Admin\Resources\Candidatos;

use App\Filament\Admin\Resources\Candidatos\Pages\CreateCandidato;
use App\Filament\Admin\Resources\Candidatos\Pages\EditCandidato;
use App\Filament\Admin\Resources\Candidatos\Pages\ListCandidatos;
use App\Filament\Admin\Resources\Candidatos\Pages\ViewCandidato;
use App\Filament\Admin\Resources\Candidatos\Schemas\CandidatoForm;
use App\Filament\Admin\Resources\Candidatos\Schemas\CandidatoInfolist;
use App\Filament\Admin\Resources\Candidatos\Tables\CandidatosTable;
use App\Models\Candidato;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CandidatoResource extends Resource
{
    protected static ?string $model = Candidato::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $slug = 'candidati';

    protected static ?string $navigationLabel = 'Candidati';

    protected static ?string $modelLabel = 'Candidato';

    protected static ?string $pluralModelLabel = 'Candidati';

    protected static ?string $recordTitleAttribute = 'cognome';

    public static function form(Schema $schema): Schema
    {
        return CandidatoForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CandidatoInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CandidatosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListCandidatos::route('/'),
            'create' => CreateCandidato::route('/crea'),
            'view'   => ViewCandidato::route('/{record}'),
            'edit'   => EditCandidato::route('/{record}/modifica'),
        ];
    }
}
