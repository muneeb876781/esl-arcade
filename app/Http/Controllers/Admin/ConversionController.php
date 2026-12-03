<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use App\Models\Conversion;
use Illuminate\Http\Request;

// Admin > Conversions: credits sent to apps
class ConversionController extends Controller
{
    public function index(Request $request)
    {
        $conversions = Conversion::with(['player', 'client'])
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('app'), fn ($q, $a) => $q->where('api_client_id', $a))
            ->latest('id')
            ->paginate(40)
            ->withQueryString();

        return view('conversions.index', [
            'conversions' => $conversions,
            'apps'        => ApiClient::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
