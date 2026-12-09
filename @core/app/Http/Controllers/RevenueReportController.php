<?php

namespace App\Http\Controllers;

use App\Services\RevenueService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Where the platform's money actually comes from.
 *
 * The dashboard carries a single earning tile; this is the detail behind
 * it — every stream named, totalled over a chosen period, and stacked
 * month by month. Both read the same RevenueService, so the headline
 * figure and this page always agree.
 */
class RevenueReportController extends Controller
{
    /** Presets offered beside the custom date boxes. */
    protected const PRESETS = ['this_month', 'last_month', 'this_year', 'last_year', 'all'];

    protected RevenueService $revenue;

    public function __construct(RevenueService $revenue)
    {
        $this->revenue = $revenue;
    }

    public function index(Request $request)
    {
        $admin = Auth::guard('admin')->user();

        // Same gate as the money on the dashboard: this is the detail
        // behind that tile, so it cannot be looser.
        if (! $admin || ! ($admin->hasRole('Super Admin') || $admin->can('dashboard-finance'))) {
            abort(403);
        }

        [$preset, $from, $to] = $this->resolveRange($request);

        $sources = $this->revenue->sources($from, $to);
        $total   = array_sum(array_column($sources, 'amount'));

        foreach ($sources as $key => $source) {
            $sources[$key]['share'] = $total > 0 ? round($source['amount'] / $total * 100, 1) : 0;
        }

        // Biggest earner first; a stream with nothing in it still gets a
        // row, so the admin can see it exists and is simply not earning.
        usort($sources, fn ($a, $b) => $b['amount'] <=> $a['amount']);

        // Fixed to the last twelve months whatever the filter above says,
        // so the shape of the business is always comparable.
        $chartStart = Carbon::now()->startOfMonth()->subMonths(11);
        $chartEnd   = Carbon::now()->endOfMonth();

        $months = [];
        for ($i = 0; $i < 12; $i++) {
            $months[] = $chartStart->copy()->addMonths($i)->format('M Y');
        }

        return view('backend.pages.revenue.index', [
            'sources'     => $sources,
            'total'       => $total,
            'preset'      => $preset,
            'from'        => $from,
            'to'          => $to,
            'months'      => $months,
            'series'      => $this->revenue->monthly($chartStart, $chartEnd, true),
            'order_total' => $this->revenue->orderCommissionOnly(),
        ]);
    }

    /**
     * The period the figures cover. A custom from/to beats the preset, and
     * anything unparseable falls back to all time rather than erroring.
     */
    protected function resolveRange(Request $request): array
    {
        $from = $this->parseDate($request->input('from'));
        $to   = $this->parseDate($request->input('to'));

        if ($from || $to) {
            return ['custom', $from ? $from->startOfDay() : null, $to ? $to->endOfDay() : null];
        }

        $preset = in_array($request->input('preset'), self::PRESETS, true)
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

    protected function parseDate($value): ?Carbon
    {
        if (empty($value)) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
