<?php

namespace App\Http\Middleware;

use App\Models\ApiClient;
use Closure;
use Illuminate\Http\Request;

class ApiKeyMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $key = $request->header('X-API-KEY');

        if (!$key) {
            return response()->json([
                'success' => false,
                'message' => 'API key missing.',
            ], 401);
        }

        $client = ApiClient::where('api_key', $key)->where('is_active', true)->first();

        if (!$client) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid API key.',
            ], 401);
        }

        // browser calls send Origin; if the client has a list, the origin must be in it
        $origin  = rtrim((string) $request->header('Origin'), '/');
        $origins = $client->originList();

        if ($origin && $origins && !in_array($origin, $origins, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Origin not allowed for this API key.',
            ], 403);
        }

        // don't write to DB on every request
        if (!$client->last_used_at || $client->last_used_at->lt(now()->subMinutes(5))) {
            $client->last_used_at = now();
            $client->save();
        }

        $request->attributes->set('api_client', $client);

        return $next($request);
    }
}
