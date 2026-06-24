<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Candidato extends Model
{
    protected $table = 'candidati';

    protected $primaryKey = 'id_candidato';

    public $timestamps = false;

    protected $fillable = [
        'anonimo',
        'nome',
        'cognome',
        'email',
        'path_cv',
        'path_foto',
        'data_creazione',
        'ora_creazione',
        'ultimo_aggiornamento',
        'ora_ultimo_aggiornamento',
    ];

    protected function casts(): array
    {
        return [
            'anonimo'              => 'boolean',
            'data_creazione'       => 'date',
            'ultimo_aggiornamento' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $candidato) {
            $now = Carbon::now();
            $candidato->data_creazione            = $now->toDateString();
            $candidato->ora_creazione             = $now->toTimeString();
            $candidato->ultimo_aggiornamento      = $now->toDateString();
            $candidato->ora_ultimo_aggiornamento  = $now->toTimeString();
        });

        static::updating(function (self $candidato) {
            $now = Carbon::now();
            $candidato->ultimo_aggiornamento      = $now->toDateString();
            $candidato->ora_ultimo_aggiornamento  = $now->toTimeString();
        });
    }

    public function colloqui(): HasMany
    {
        return $this->hasMany(Colloquio::class, 'id_candidato', 'id_candidato');
    }

    public function colloquioAttivo(): HasOne
    {
        return $this->hasOne(Colloquio::class, 'id_candidato', 'id_candidato')
            ->whereIn('stato', ['invitato', 'prenotato'])
            ->latest();
    }
}
