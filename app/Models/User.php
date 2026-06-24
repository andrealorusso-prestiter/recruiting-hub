<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'google_access_token',
        'google_refresh_token',
        'google_token_expires_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'google_access_token',
        'google_refresh_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at'       => 'datetime',
            'password'                => 'hashed',
            'google_access_token'     => 'encrypted',
            'google_refresh_token'    => 'encrypted',
            'google_token_expires_at' => 'datetime',
        ];
    }

    public function colloqui(): HasMany
    {
        return $this->hasMany(Colloquio::class, 'invitato_da');
    }

    public function hasGoogleCalendar(): bool
    {
        return filled($this->google_access_token) && filled($this->google_refresh_token);
    }
}
