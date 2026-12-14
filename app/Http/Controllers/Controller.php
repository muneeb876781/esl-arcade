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

    // Date filter for admin pages: ?range=today|yesterday|7d|30d|90d|month|last_month|all|custom (&from=&to= as Y-m-d).
    // Days are Pakistan days (app timezone). Returns:
    //   range: the preset, from / to: 'Y-m-d' (from is null for "all time"),
    //   start / end: Carbon start of the first day and end of the last day (start null for "all time"), label: for headings
    const DATE_RANGES = [
        'today' => 'Today', 'yesterday' => 'Yesterday', '7d' => 'Last 7 days', '30d' => 'Last 30 days', '90d' => 'Last 90 days',
        'month' => 'This month', 'last_month' => 'Last month', 'all' => 'All time', 'custom' => 'Custom dates',
    ];

    protected function dateRange(\Illuminate\Http\Request $request, string $default = '7d'): array
    {
        $range = (string) $request->input('range', $default);
        $range = isset(self::DATE_RANGES[$range]) ? $range : $default;
        $today = now()->startOfDay();

        if ($range === 'custom') {
            try {
                $from = \Carbon\Carbon::createFromFormat('Y-m-d', (string) $request->input('from'))->startOfDay();
                $to = \Carbon\Carbon::createFromFormat('Y-m-d', (string) $request->input('to'))->startOfDay();
            } catch (\Throwable $e) {
                return $this->dateRange($request->merge(['range' => $default]), $default);
            }
            if ($from->gt($to)) {
                [$from, $to] = [$to, $from];
            }
        } else {
            [$from, $to] = match ($range) {
                'today'      => [$today->copy(), $today->copy()],
                'yesterday'  => [$today->copy()->subDay(), $today->copy()->subDay()],
                '30d'        => [$today->copy()->subDays(29), $today->copy()],
                '90d'        => [$today->copy()->subDays(89), $today->copy()],
                'month'      => [$today->copy()->startOfMonth(), $today->copy()],
                'last_month' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()->startOfDay()],
                'all'        => [null, $today->copy()],
                default      => [$today->copy()->subDays(6), $today->copy()],
            };
        }

        $label = $range === 'custom'
            ? ($from->isSameDay($to) ? $from->format('j M Y') : $from->format('j M') . ' – ' . $to->format('j M Y'))
            : self::DATE_RANGES[$range];

        return [
            'range' => $range,
            'from'  => $from?->toDateString(),
            'to'    => $to->toDateString(),
            'start' => $from?->copy(),
            'end'   => $to->copy()->endOfDay(),
            'label' => $label,
        ];
    }
}
