<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

// A person who plays on the site (admins are App\Models\User).
class Player extends Authenticatable
{
    protected $fillable = [
        'name', 'email', 'password', 'status', 'last_seen_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'password'     => 'hashed',
    ];

    // one wallet per app (app_id 0 = TNZ Play)
    public function wallets()
    {
        return $this->hasMany(PlayerWallet::class);
    }

    public function identities()
    {
        return $this->hasMany(PlayerIdentity::class);
    }

    public function transactions()
    {
        return $this->hasMany(CreditTransaction::class);
    }

    public function conversions()
    {
        return $this->hasMany(Conversion::class);
    }

    public function sessions()
    {
        return $this->hasMany(PlaySession::class);
    }

    public function identityFor(int $clientId): ?PlayerIdentity
    {
        return $this->identities->firstWhere('api_client_id', $clientId);
    }

    // Name to show: name, else email, else "Player 1042"
    public function displayName(): string
    {
        return $this->name ?: ($this->email ?: 'Player ' . $this->id);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
