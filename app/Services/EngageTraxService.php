<?php

namespace App\Services;

use App\Models\ApiClient;
use App\Models\Player;
use App\Models\PlayerIdentity;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

// Sends players and events to EngageTrax (engagetrax.com).
// Each app arcade can have its own EngageTrax keys (ESL arcade -> ESL app), TNZ Play uses the keys in .env.
// Server events are kept in memory and sent in one /batch call after the page has been sent to the browser,
// so a slow EngageTrax never slows the arcade down.
class EngageTraxService
{
    // every arcade event starts with this, so it never mixes with the app's own events (arcade_login, arcade_game_played...)
    const PREFIX = 'arcade_';

    private static array $queue = [];        // server key => records
    private static bool $flushing = false;
    private static array $clients = [];

    // keys for an arcade: the app's own keys, else TNZ Play's
    public function keys(?ApiClient $app): array
    {
        if ($app && $app->etx_web_key) {
            return ['web' => $app->etx_web_key, 'server' => $app->etx_server_key];
        }

        return ['web' => config('gamehub.engagetrax_web_key'), 'server' => config('gamehub.engagetrax_server_key')];
    }

    // who the player is in EngageTrax. App arcades: their app number/id (same as the app sends), TNZ Play: their public id.
    public function user(Player $player, ?ApiClient $app): array
    {
        $user = [];
        if ($app) {
            $identifier = PlayerIdentity::where('player_id', $player->id)->where('api_client_id', $app->id)->value('identifier');
            if ($identifier) {
                $user['identifier'] = $identifier;
                if (($app->identifier_type ?: 'msisdn') === 'msisdn') {
                    $user['phone'] = $identifier;
                }
            }
        }
        if (empty($user['identifier'])) {
            $user['identifier'] = 'tnz_' . $player->getRouteKey();
        }
        if ($player->email) {
            $user['email'] = $player->email;
        }

        return $user;
    }

    // an event from the server (sign-up, credits, conversions...). $appId: 0 = TNZ Play
    public function track(Player $player, int $appId, string $event, array $properties = [], ?string $messageId = null): void
    {
        $app = $this->client($appId);
        $record = ['type' => 'track', 'event' => self::PREFIX . $event, 'properties' => $properties + ['arcade' => $this->arcadeName($app)],
                   'timestamp' => now()->toIso8601String()] + $this->user($player, $app);
        if ($messageId) {
            $record['message_id'] = $messageId;
        }

        $this->push($this->keys($app)['server'], $record);
    }

    // who a player is (after sign-up / sign-in)
    public function identify(Player $player, int $appId): void
    {
        $app = $this->client($appId);
        $traits = ['arcade' => $this->arcadeName($app)];
        if ($player->name) {
            $traits['name'] = $player->name;
        }

        $this->push($this->keys($app)['server'], ['type' => 'identify', 'traits' => $traits] + $this->user($player, $app));
    }

    // what the browser needs for engagetrax.identify (null for guests)
    public function browserUser(?Player $player, ?ApiClient $app): ?array
    {
        if (!$player) {
            return null;
        }
        $user = $this->user($player, $app);
        $info = array_filter(['phone' => $user['phone'] ?? null, 'email' => $user['email'] ?? null, 'name' => $player->name]);

        return ['identifier' => $user['identifier'], 'info' => (object) $info];
    }

    private function push(?string $serverKey, array $record): void
    {
        if (!$serverKey || !config('gamehub.engagetrax_url')) {
            return;   // EngageTrax not set up for this arcade
        }

        self::$queue[$serverKey][] = $record;

        if (!self::$flushing) {
            self::$flushing = true;
            app()->terminating(fn () => $this->flush());   // runs after the response is sent
        }
    }

    // send everything collected in this request: one /batch call per key (100 records max per call)
    public function flush(): void
    {
        $queue = self::$queue;
        self::$queue = [];
        self::$flushing = false;

        foreach ($queue as $key => $records) {
            foreach (array_chunk($records, 100) as $batch) {
                try {
                    $res = Http::withToken($key)->acceptJson()->timeout(3)
                        ->post(rtrim(config('gamehub.engagetrax_url'), '/') . '/batch', ['batch' => $batch]);
                    if (!$res->successful() || !empty($res->json('rejected'))) {
                        Log::warning('EngageTrax batch', ['status' => $res->status(), 'body' => mb_substr($res->body(), 0, 500)]);
                    }
                } catch (\Throwable $e) {
                    Log::warning('EngageTrax not reachable: ' . $e->getMessage());
                }
            }
        }
    }

    private function client(int $appId): ?ApiClient
    {
        if (!$appId) {
            return null;
        }

        return self::$clients[$appId] ??= ApiClient::find($appId);
    }

    private function arcadeName(?ApiClient $app): string
    {
        return $app ? $app->arcadeTitle() : config('gamehub.brand_title');
    }
}
