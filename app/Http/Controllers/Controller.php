<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    // the app whose arcade this is (ESL, ZVL...), or null for TNZ Play. Set by Middleware\ArcadeApp.
    protected function arcadeApp(): ?\App\Models\ApiClient
    {
        return request()->attributes->get('arcade_app');
    }

    // wallet / app id for the economy: 0 = TNZ Play
    protected function appId(): int
    {
        return (int) $this->arcadeApp()?->id;
    }
}
