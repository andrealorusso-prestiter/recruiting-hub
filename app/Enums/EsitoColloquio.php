<?php

namespace App\Enums;

enum EsitoColloquio: string
{
    case Positivo  = 'positivo';
    case Negativo  = 'negativo';
    case Annullato = 'annullato';

    public function label(): string
    {
        return match($this) {
            self::Positivo  => 'Positivo',
            self::Negativo  => 'Negativo',
            self::Annullato => 'Annullato',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::Positivo  => 'success',
            self::Negativo  => 'danger',
            self::Annullato => 'gray',
        };
    }
}
