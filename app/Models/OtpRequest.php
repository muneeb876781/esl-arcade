<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// An OTP an app sent for us (sign in, link account, confirm conversion)
class OtpRequest extends Model
{
    protected $fillable = [
        'token', 'api_client_id', 'player_id', 'identifier', 'purpose',
        'app_request_id', 'payload', 'attempts', 'expires_at', 'used_at',
    ];

    protected $casts = [
        'payload'    => 'array',
        'attempts'   => 'integer',
        'expires_at' => 'datetime',
        'used_at'    => 'datetime',
    ];

    public function client()
    {
        return $this->belongsTo(ApiClient::class, 'api_client_id');
    }

    public function isUsable(): bool
    {
        return !$this->used_at && $this->expires_at && $this->expires_at->isFuture() && $this->attempts < 5;
    }
}
