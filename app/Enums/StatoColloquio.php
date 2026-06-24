<?php

namespace App\Enums;

enum StatoColloquio: string
{
    case Invitato   = 'invitato';
    case Prenotato  = 'prenotato';
    case Presentato = 'presentato';

    public function label(): string
    {
        return match($this) {
            self::Invitato   => 'In attesa',
            self::Prenotato  => 'Prenotato',
            self::Presentato => 'Presentato',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::Invitato   => 'warning',
            self::Prenotato  => 'success',
            self::Presentato => 'info',
        };
    }
}
