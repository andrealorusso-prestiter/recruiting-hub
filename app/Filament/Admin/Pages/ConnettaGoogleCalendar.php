<?php

namespace App\Filament\Admin\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ConnettaGoogleCalendar extends Page
{
    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Google Calendar';

    protected static string | UnitEnum | null $navigationGroup = 'Impostazioni';

    protected static ?string $slug = 'google-calendar';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.admin.pages.connetta-google-calendar';

    public function getTitle(): string
    {
        return 'Google Calendar';
    }
}
