<?php

namespace App\Filament\Admin\Resources\Colloquios;

use App\Filament\Admin\Resources\Colloquios\Pages\ListColloquios;
use App\Filament\Admin\Resources\Colloquios\Tables\ColloquiosTable;
use App\Models\Colloquio;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ColloquioResource extends Resource
{
    protected static ?string $model = Colloquio::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $slug = "colloqui";

    protected static ?string $navigationLabel = "Colloqui";

    protected static ?string $modelLabel = "Colloquio";

    protected static ?string $pluralModelLabel = "Colloqui";

    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return ColloquiosTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            "index" => ListColloquios::route("/"),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }
}
