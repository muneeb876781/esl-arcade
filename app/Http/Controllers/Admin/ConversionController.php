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
        $range = $this->dateRange($request, 'all');
        $query = Conversion::query()
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('app'), fn ($q, $a) => $q->where('api_client_id', ApiClient::where('public_id', $a)->value('id') ?? 0))
            ->when($range['start'], fn ($q) => $q->where('created_at', '>=', $range['start']))
            ->where('created_at', '<=', $range['end']);

        // totals for the filters picked (delivered ones only for credits / coins)
        $totals = (clone $query)->selectRaw("COUNT(*) as n, SUM(CASE WHEN status = 'completed' THEN credits ELSE 0 END) as credits,
            SUM(CASE WHEN status = 'completed' THEN coins ELSE 0 END) as coins, SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed")->first();

        $conversions = $query->with(['player', 'client'])
            ->latest('id')
            ->paginate(40)
            ->withQueryString();

        return view('conversions.index', [
            'range'       => $range,
            'totals'      => $totals,
            'conversions' => $conversions,
            'apps'        => ApiClient::orderBy('name')->get(['id', 'public_id', 'name']),
        ]);
    }
}
