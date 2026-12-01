<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Game extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'description',
        'category',
        'orientation',
        'thumbnail',
        'banner',
        'current_version',
        'is_active',
        'is_featured',
        'sort_order',
        'plays_count',
        'likes_count',
    ];

    protected $casts = [
        'is_active'       => 'boolean',
        'is_featured'     => 'boolean',
        'plays_count'     => 'integer',
        'likes_count'     => 'integer',
        'current_version' => 'integer',
        'sort_order'      => 'integer',
    ];

    public function versions()
    {
        return $this->hasMany(GameVersion::class);
    }

    public function likes()
    {
        return $this->hasMany(GameLike::class);
    }

    public function apiClients()
    {
        return $this->belongsToMany(ApiClient::class, 'api_client_game');
    }

    // Only active games with an uploaded version
    public function scopePlayable($query)
    {
        return $query->where('is_active', true)->where('current_version', '>', 0);
    }

    // Media URLs go through the /media route (see routes/play.php)
    public static function mediaUrl(?string $path): ?string
    {
        return $path ? url('media/' . ltrim(str_replace('\\', '/', $path), '/')) : null;
    }

    // $game->thumbnail_url
    public function getThumbnailUrlAttribute(): ?string
    {
        return self::mediaUrl($this->thumbnail);
    }

    // $game->banner_url
    public function getBannerUrlAttribute(): ?string
    {
        return self::mediaUrl($this->banner);
    }

    // 12500 -> 12.5K
    public static function shortNumber($n): string
    {
        $n = (int) $n;
        if ($n >= 1000000) {
            return rtrim(rtrim(number_format($n / 1000000, 1), '0'), '.') . 'M';
        }
        if ($n >= 1000) {
            return rtrim(rtrim(number_format($n / 1000, 1), '0'), '.') . 'K';
        }
        return (string) $n;
    }

    // The version that is live right now (null if nothing uploaded yet)
    public function liveVersion(): ?GameVersion
    {
        if ($this->relationLoaded('versions')) {
            return $this->versions->firstWhere('version', $this->current_version);
        }

        return $this->versions()->where('version', $this->current_version)->first();
    }
}
