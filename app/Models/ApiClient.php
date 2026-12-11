<?php

namespace App\Models;

use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;

class ApiClient extends Model
{
    protected $fillable = [
        'name',
        'api_key',
        'allowed_origins',
        'all_games',
        'api_fields',
        'is_active',
        'last_used_at',
        // app integration (sign in, handoff, conversions)
        'identifier_label',
        'identifier_type',
        'identifier_pattern',
        'app_url',
        'otp_send_url',
        'otp_verify_url',
        'credit_url',
        'app_secret',
        'handoff_enabled',
        'login_enabled',
        'convert_enabled',
        'coin_name',
        'rate_credits',
        'rate_coins',
        'min_credits',
        'max_credits_day',
        'otp_on_convert',
        'session_only',
        'signup_url',
        'guest_mode',
        'guest_minutes',
        'etx_web_key',
        'etx_server_key',
        // the app's own arcade (skin)
        'arcade_name',
        'arcade_host',
        'arcade_logo',
        'theme_mode',
        'theme_accent',
        'theme_on_accent',
        'theme_highlight',
        'theme_bg',
        'theme_card',
        'theme_header',
        'theme_header_text',
        'theme_font',
        'theme_caps',
    ];

    protected $hidden = ['app_secret', 'etx_server_key'];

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
        'is_active'       => 'boolean',
        'all_games'       => 'boolean',
        'api_fields'      => 'array',
        'last_used_at'    => 'datetime',
        'handoff_enabled' => 'boolean',
        'login_enabled'   => 'boolean',
        'convert_enabled' => 'boolean',
        'otp_on_convert'  => 'boolean',
        'session_only'    => 'boolean',
        'guest_minutes'   => 'integer',
        'etx_server_key'  => 'encrypted',
        'rate_credits'    => 'integer',
        'rate_coins'      => 'integer',
        'min_credits'     => 'integer',
        'max_credits_day' => 'integer',
        'theme_caps'      => 'boolean',
    ];

    // heading fonts the admin can pick for an app's arcade (Google Fonts name => css family)
    const FONTS = [
        ''                 => 'Same as body',
        'Oswald'           => 'Oswald — tall, condensed',
        'Barlow Condensed' => 'Barlow Condensed — sporty',
        'Teko'             => 'Teko — esports, very condensed',
        'Rajdhani'         => 'Rajdhani — techy',
        'Kanit'            => 'Kanit — round, friendly',
        'Poppins'          => 'Poppins — clean, round',
    ];

    // the app's sign-up page, with where to come back to: https://app/signup?next=/game/pipe-pals
    public function signupLink(?string $next = null): ?string
    {
        if (!$this->signup_url) {
            return null;
        }
        if (!$next || !preg_match('#^/(?![/\\\\])[^\s\\\\]{0,300}$#', $next)) {
            return $this->signup_url;
        }

        return $this->signup_url . (str_contains($this->signup_url, '?') ? '&' : '?') . 'next=' . rawurlencode($next);
    }

    // name shown in the app's arcade header and tab: "ESL Arcade"
    public function arcadeTitle(): string
    {
        return $this->arcade_name ?: $this->name;
    }

    public function arcadeLogoUrl(): ?string
    {
        return Game::mediaUrl($this->arcade_logo);
    }

    // Games this key may use (only checked when all_games = false)
    public function games()
    {
        return $this->belongsToMany(Game::class, 'api_client_game');
    }

    // Game fields the games API can send. slug and name are always sent.
    const API_FIELDS = [
        'description'  => 'Description',
        'category'     => 'Category',
        'orientation'  => 'Orientation',
        'featured'     => 'Featured',
        'thumbnail'    => 'Thumbnail',
        'banner'       => 'Banner',
        'version'      => 'Version',
        'single_file'  => 'Single file',
        'engine'       => 'Engine',
        'plays'        => 'Plays',
        'likes'        => 'Likes',
        'launch_api'   => 'Launch link (launch_api)',
        'page_url'     => 'Arcade page (page_url)',
        'content_url'  => 'Game HTML (content_url)',
        'download_url' => 'Zip download (download_url)',
    ];

    // smallest number of credits that gives whole coins: 100:10 -> 10, 100:100 -> 1, 3:2 -> 3
    public function creditStep(): int
    {
        $a = max(1, (int) $this->rate_credits);
        $b = max(1, (int) $this->rate_coins);
        $g = $a;
        for ($r = $b; $r; [$g, $r] = [$r, $g % $r]) {
        }

        return intdiv($a, $g);
    }

    // fields this app gets; empty setting = all of them
    public function apiFields(): array
    {
        return $this->api_fields === null ? array_keys(self::API_FIELDS) : array_values(array_intersect(array_keys(self::API_FIELDS), $this->api_fields));
    }

    public function canAccess(Game $game): bool
    {
        return $this->all_games || $this->games()->where('games.id', $game->id)->exists();
    }

    // "https://a.pk, https://b.pk" -> ['https://a.pk', 'https://b.pk']
    public function originList(): array
    {
        return array_values(array_filter(array_map(
            fn ($o) => rtrim(trim($o), '/'),
            explode(',', (string) $this->allowed_origins)
        )));
    }
}
