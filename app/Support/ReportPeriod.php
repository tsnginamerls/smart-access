<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * The date ranges offered by the Reports and Commission pages. Dates are in
 * the site timezone; `end` is never in the future. "all" has no start.
 */
class ReportPeriod
{
    public const PRESETS = ['today', 'this_week', 'this_month', 'last_month', 'last_30', 'this_year', 'all', 'custom'];

    /**
     * @return array{0: ?Carbon, 1: Carbon, 2: string}  [start, end, human label]
     */
    public static function resolve(string $period, ?string $from = null, ?string $to = null, ?string $locale = 'en'): array
    {
        $now = now();

        [$start, $end] = match ($period) {
            'today' => [$now->copy()->startOfDay(), $now],
            'this_week' => [$now->copy()->startOfWeek(), $now],
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            'last_30' => [$now->copy()->startOfDay()->subDays(29), $now],
            'this_year' => [$now->copy()->startOfYear(), $now],
            'all' => [null, $now],
            'custom' => self::custom($from, $to, $now),
            default => [$now->copy()->startOfMonth(), $now],
        };

        $name = __('reports.period_' . (in_array($period, self::PRESETS, true) ? $period : 'this_month'), [], $locale);
        $label = $start
            ? $name . ' (' . $start->translatedFormat('M j, Y') . ' – ' . $end->translatedFormat('M j, Y') . ')'
            : $name;

        return [$start, $end, $label];
    }

    /** A custom range; missing or reversed dates fall back to something sensible. */
    private static function custom(?string $from, ?string $to, Carbon $now): array
    {
        try {
            $start = $from ? Carbon::parse($from)->startOfDay() : $now->copy()->startOfMonth();
            $end = $to ? Carbon::parse($to)->endOfDay() : $now;
        } catch (\Throwable) {
            return [$now->copy()->startOfMonth(), $now];
        }

        if ($end->greaterThan($now)) {
            $end = $now;
        }
        if ($start->greaterThan($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return [$start, $end];
    }
}
