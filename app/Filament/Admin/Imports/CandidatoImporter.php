<?php

namespace App\Filament\Admin\Imports;

use App\Models\Candidato;
use Carbon\Carbon;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Database\Eloquent\Model;

class CandidatoImporter extends Importer
{
    protected static ?string $model = Candidato::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('id_candidato')
                ->label('ID Candidato')
                ->guess(['ID Candidato', 'id candidato', 'id_candidato'])
                ->numeric()
                ->rules(['required', 'integer', 'min:1']),

            ImportColumn::make('anonimo')
                ->label('Anonimo')
                ->guess(['Anonimo'])
                ->castStateUsing(fn (mixed $state): bool => in_array(
                    mb_strtolower(trim((string) $state)),
                    ['sì', 'si', '1', 'true', 'yes']
                )),

            ImportColumn::make('nome')
                ->label('Nome')
                ->guess(['Nome']),

            ImportColumn::make('cognome')
                ->label('Cognome')
                ->guess(['Cognome']),

            ImportColumn::make('email')
                ->label('Email')
                ->guess(['Email'])
                ->rules(['required', 'email:rfc']),

            ImportColumn::make('path_cv')
                ->label('Percorso CV')
                ->guess(['PathCV', 'Path CV', 'path_cv']),

            ImportColumn::make('path_foto')
                ->label('Percorso foto')
                ->guess(['PathFoto', 'Path Foto', 'path_foto']),

            ImportColumn::make('data_creazione')
                ->label('Data creazione')
                ->guess(['Data creazione', 'data_creazione'])
                ->castStateUsing(fn (mixed $state): ?string => filled($state)
                    ? Carbon::createFromFormat('d/m/Y', trim((string) $state))?->toDateString()
                    : null
                ),

            ImportColumn::make('ora_creazione')
                ->label('Ora creazione')
                ->guess(['Ora Creazione', 'OraCreazione', 'ora_creazione'])
                ->castStateUsing(fn (mixed $state): ?string => filled($state)
                    ? Carbon::parse(trim((string) $state))->format('H:i:s')
                    : null
                ),

            ImportColumn::make('ultimo_aggiornamento')
                ->label('Ultimo aggiornamento')
                ->guess(['Ultimo Aggiornamento', 'ultimo_aggiornamento'])
                ->castStateUsing(fn (mixed $state): ?string => filled($state)
                    ? Carbon::createFromFormat('d/m/Y', trim((string) $state))?->toDateString()
                    : null
                ),

            ImportColumn::make('ora_ultimo_aggiornamento')
                ->label('Ora ultimo aggiornamento')
                ->guess(['OraUltimoAggiornamento', 'Ora Ultimo Aggiornamento', 'ora_ultimo_aggiornamento'])
                ->castStateUsing(fn (mixed $state): ?string => filled($state)
                    ? Carbon::parse(trim((string) $state))->format('H:i:s')
                    : null
                ),
        ];
    }

    /**
     * Cerca il record esistente o ne prepara uno nuovo.
     * Non torna mai null così ogni riga viene elaborata.
     */
    public function resolveRecord(): ?Model
    {
        return Candidato::firstOrNew(['id_candidato' => $this->data['id_candidato']]);
    }

    /**
     * Salva senza eventi del modello per preservare le date dal file.
     */
    public function saveRecord(): void
    {
        $this->record->saveQuietly();
    }

    public static function getCompletedNotificationTitle(Import $import): string
    {
        return 'Importazione candidati completata';
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $righe = $import->successful_rows;
        $body = number_format($righe) . ' ' . ($righe === 1 ? 'candidato importato' : 'candidati importati') . '.';

        if ($fallite = $import->getFailedRowsCount()) {
            $body .= ' ' . number_format($fallite) . ' ' . ($fallite === 1 ? 'riga non importata' : 'righe non importate') . '.';
        }

        return $body;
    }
}
