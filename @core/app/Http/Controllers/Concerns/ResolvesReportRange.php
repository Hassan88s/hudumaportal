<?php

namespace App\Http\Controllers\Concerns;

use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * The period picker shared by the revenue reports, so every page in the
 * section reads the same presets and the same ?from/?to pair, and a link
 * from one to another keeps the period the admin had chosen.
 */
trait ResolvesReportRange
{
    protected array $rangePresets = ['this_month', 'last_month', 'this_year', 'last_year', 'all'];

    /**
     * @return array{0:string,1:?Carbon,2:?Carbon} preset name, start, end.
     *         A null start or end means unbounded in that direction.
     */
    protected function resolveRange(Request $request): array
    {
        $from = $this->parseDate($request->input('from'));
        $to   = $this->parseDate($request->input('to'));

        // A custom pair beats the preset, so editing the dates simply works
        // without the admin having to clear the chip first.
        if ($from || $to) {
            return ['custom', $from ? $from->startOfDay() : null, $to ? $to->endOfDay() : null];
        }

        $preset = in_array($request->input('preset'), $this->rangePresets, true)
            ? $request->input('preset')
            : 'all';

        $now = Carbon::now();

        return match ($preset) {
            'this_month' => [$preset, $now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'last_month' => [$preset, $now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            'this_year'  => [$preset, $now->copy()->startOfYear(), $now->copy()->endOfYear()],
            'last_year'  => [$preset, $now->copy()->subYear()->startOfYear(), $now->copy()->subYear()->endOfYear()],
            default      => [$preset, null, null],
        };
    }

    /**
     * The same length of time immediately before the chosen period, for a
     * like-for-like comparison. All time has nothing to compare against.
     */
    protected function previousRange(?Carbon $from, ?Carbon $to): array
    {
        if (! $from || ! $to) {
            return [null, null];
        }

        $length = $from->diffInSeconds($to);

        return [
            $from->copy()->subSeconds($length + 1),
            $from->copy()->subSecond(),
        ];
    }

    /** The current period's filter, for links that should keep it. */
    protected function rangeQuery(string $preset, ?Carbon $from, ?Carbon $to): array
    {
        if ($preset !== 'custom') {
            return ['preset' => $preset];
        }

        return array_filter([
            'from' => $from ? $from->format('Y-m-d') : null,
            'to'   => $to ? $to->format('Y-m-d') : null,
        ]);
    }

    protected function parseDate($value): ?Carbon
    {
        if (empty($value)) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable $e) {
            return null;   // a typed-in date that makes no sense falls back to no bound
        }
    }
}
