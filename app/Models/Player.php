<?php

namespace App\Models;

use Illuminate\Support\Str;
use Illuminate\Foundation\Auth\User as Authenticatable;

// A person who plays on the site (admins are App\Models\User).
class Player extends Authenticatable
{
    protected $fillable = [
        'name', 'email', 'password', 'status', 'last_seen_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    // URLs use a random public id, never the database id
    protected static function booted(): void
    {
        static::creating(function ($model) {
            $model->public_id = $model->public_id ?: Str::lower(Str::random(12));
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    // rows added by raw SQL get their public id the first time a URL is made
    public function getRouteKey()
    {
        if (!$this->public_id && $this->exists) {
            $this->public_id = Str::lower(Str::random(12));
            $this->saveQuietly();
        }

        return $this->public_id;
    }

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
    // name, else their app number (923...), else email
    public function displayName(): string
    {
        return $this->name ?: ($this->identities->first()?->identifier ?: ($this->email ?: 'Player'));
    }

    // the player's own link back into an app (from the handoff), else the app's link
    public function returnUrlFor(ApiClient $client): ?string
    {
        return $this->identities->firstWhere('api_client_id', $client->id)?->return_url ?: $client->app_url;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
