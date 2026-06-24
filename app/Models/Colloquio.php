<?php

namespace App\Models;

use App\Enums\EsitoColloquio;
use App\Enums\StatoColloquio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Colloquio extends Model
{
    protected $table = 'colloqui';

    protected $fillable = [
        'id_candidato',
        'invitato_da',
        'token',
        'stato',
        'esito',
        'slot_data',
        'slot_ora',
        'google_event_id',
        'token_scade_il',
        'inviato_il',
        'prenotato_il',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'stato'          => StatoColloquio::class,
            'esito'          => EsitoColloquio::class,
            'slot_data'      => 'date',
            'token_scade_il' => 'date',
            'inviato_il'     => 'datetime',
            'prenotato_il'   => 'datetime',
        ];
    }

    public function candidato(): BelongsTo
    {
        return $this->belongsTo(Candidato::class, 'id_candidato', 'id_candidato');
    }

    public function recruiter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invitato_da');
    }

    public function isTokenScaduto(): bool
    {
        return $this->token_scade_il->isPast();
    }

    public static function calcolaScadenza(): \Carbon\Carbon
    {
        $data = now();
        $gg = 0;
        while ($gg < 5) {
            $data->addDay();
            if (! $data->isWeekend()) {
                $gg++;
            }
        }
        return $data->endOfDay();
    }
}
