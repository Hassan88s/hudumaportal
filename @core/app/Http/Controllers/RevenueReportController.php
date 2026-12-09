<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Where the platform's money actually comes from.
 *
 * The dashboard carries a single "Total Earning" tile and nothing behind
 * it, and that tile only counts commission on completed orders — a site
 * running subscriptions, promoted services or rides earns money that
 * never appears anywhere in the admin panel. This page names every
 * stream, totals each one over a chosen period, and shows how they move
 * month to month.
 *
 * Every stream is guarded by a table check, because the ride tables only
 * exist where that feature has been installed.
 */
class RevenueReportController extends Controller
{
    /** Presets offered beside the custom date boxes. */
    protected const PRESETS = ['this_month', 'last_month', 'this_year', 'last_year', 'all'];

    public function index(Request $request)
    {
        $admin = Auth::guard('admin')->user();

        // Same gate as the money on the dashboard: this is the detail
        // behind that tile, so it cannot be looser.
        if (! $admin || ! ($admin->hasRole('Super Admin') || $admin->can('dashboard-finance'))) {
            abort(403);
        }

        [$preset, $from, $to] = $this->resolveRange($request);

        $sources = $this->sources($from, $to);
        $total   = array_sum(array_column($sources, 'amount'));

        foreach ($sources as $key => $source) {
            $sources[$key]['share'] = $total > 0 ? round($source['amount'] / $total * 100, 1) : 0;
        }

        // Biggest earner first; a stream with nothing in it still gets a
        // row, so the admin can see it exists and is simply not earning.
        usort($sources, fn ($a, $b) => $b['amount'] <=> $a['amount']);

        [$months, $series] = $this->lastTwelveMonths();

        return view('backend.pages.revenue.index', [
            'sources'     => $sources,
            'total'       => $total,
            'preset'      => $preset,
            'from'        => $from,
            'to'          => $to,
            'months'      => $months,
            'series'      => $series,
            'order_total' => $this->orderCommissionTotal(),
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

    /**
     * Every way the platform takes money, as [label, note, amount, count].
     *
     * Each entry declares the table, the money column, the date column to
     * filter on and any conditions, so adding a new stream later is one
     * array entry rather than another hand-written query.
     */
    protected function streams(): array
    {
        return [
            [
                'key'    => 'service_commission',
                'label'  => __('Service order commission'),
                'note'   => __('Your cut of completed service orders'),
                'table'  => 'orders',
                'amount' => 'commission_amount',
                'date'   => 'created_at',
                'where'  => fn ($q) => $q->where('status', 2)->whereNull('job_post_id'),
                'route'  => 'admin.orders',
            ],
            [
                'key'    => 'job_commission',
                'label'  => __('Job order commission'),
                'note'   => __('Your cut of completed job orders'),
                'table'  => 'orders',
                'amount' => 'commission_amount',
                'date'   => 'created_at',
                'where'  => fn ($q) => $q->where('status', 2)->whereNotNull('job_post_id'),
                'route'  => 'admin.orders',
            ],
            [
                'key'    => 'subscriptions',
                'label'  => __('Seller subscriptions'),
                'note'   => __('Plans sellers have paid for'),
                'table'  => 'subscription_histories',
                // A discounted purchase stores what was actually charged
                // in its own column and leaves it at 0 otherwise.
                'amount' => DB::raw('IF(price_with_discount > 0, price_with_discount, price)'),
                'date'   => 'created_at',
                'where'  => fn ($q) => $q->where('payment_status', 'complete'),
                'route'  => 'admin.seller.subscription',
            ],
            [
                'key'    => 'promoted_services',
                'label'  => __('Promoted services'),
                'note'   => __('Sellers paying to feature a service'),
                'table'  => 'feature_service',
                'amount' => DB::raw('CAST(price AS DECIMAL(16,2))'),
                'date'   => 'Created_at',
                'where'  => fn ($q) => $q->whereRaw('LOWER(Payment_status) = ?', ['complete']),
                'route'  => null,
            ],
            [
                'key'    => 'ride_commission',
                'label'  => __('Ride commission'),
                'note'   => __('Your cut of completed rides'),
                'table'  => 'rides',
                'amount' => 'commission',
                // A ride earns on the day it finished, not the day it was booked.
                'date'   => 'completed_at',
                'where'  => fn ($q) => $q->where('status', 4),
                'route'  => null,
            ],
            [
                'key'    => 'ride_cancellation',
                'label'  => __('Ride cancellation fees'),
                'note'   => __('Charged when a trip is called off late'),
                'table'  => 'rides',
                'amount' => 'cancellation_fee',
                'date'   => 'created_at',
                'where'  => fn ($q) => $q->where('cancellation_fee', '>', 0),
                'route'  => null,
            ],
            [
                'key'    => 'rider_packages',
                'label'  => __('Rider packages'),
                'note'   => __('Riders paying for a bundle of trips'),
                'table'  => 'rider_subscriptions',
                'amount' => 'price_paid',
                'date'   => 'created_at',
                'where'  => null,
                'route'  => null,
            ],
        ];
    }

    /** Totals per stream for the chosen period. */
    protected function sources(?Carbon $from, ?Carbon $to): array
    {
        $out = [];

        foreach ($this->streams() as $stream) {
            if (! Schema::hasTable($stream['table'])) {
                continue;   // feature not installed on this site
            }

            $row = $this->query($stream, $from, $to)
                ->selectRaw('COALESCE(SUM(' . $this->amountSql($stream) . '), 0) as amount, COUNT(*) as entries')
                ->first();

            $out[] = [
                'key'     => $stream['key'],
                'label'   => $stream['label'],
                'note'    => $stream['note'],
                'amount'  => (float) ($row->amount ?? 0),
                'entries' => (int) ($row->entries ?? 0),
                'route'   => $stream['route'] && \Route::has($stream['route']) ? route($stream['route']) : null,
            ];
        }

        return $out;
    }

    /**
     * Twelve months of each stream, oldest first, for the stacked chart.
     * One query per stream rather than one per month.
     */
    protected function lastTwelveMonths(): array
    {
        $start = Carbon::now()->startOfMonth()->subMonths(11);

        $months = [];
        $keys   = [];
        for ($i = 0; $i < 12; $i++) {
            $month    = $start->copy()->addMonths($i);
            $months[] = $month->format('M Y');
            $keys[]   = $month->format('Y-m');
        }

        $series = [];

        foreach ($this->streams() as $stream) {
            if (! Schema::hasTable($stream['table'])) {
                continue;
            }

            $byMonth = $this->query($stream, $start, Carbon::now()->endOfMonth())
                ->selectRaw("DATE_FORMAT({$stream['date']}, '%Y-%m') as bucket")
                ->selectRaw('COALESCE(SUM(' . $this->amountSql($stream) . '), 0) as amount')
                ->groupBy('bucket')
                ->pluck('amount', 'bucket');

            $series[] = [
                'label' => $stream['label'],
                'data'  => array_map(fn ($k) => round((float) $byMonth->get($k, 0), 2), $keys),
            ];
        }

        return [$months, $series];
    }

    /** A stream's rows, filtered to the period. */
    protected function query(array $stream, ?Carbon $from, ?Carbon $to)
    {
        $query = DB::table($stream['table']);

        if ($stream['where']) {
            ($stream['where'])($query);
        }

        if ($from) {
            $query->where($stream['date'], '>=', $from);
        }
        if ($to) {
            $query->where($stream['date'], '<=', $to);
        }

        return $query;
    }

    protected function amountSql(array $stream): string
    {
        return $stream['amount'] instanceof \Illuminate\Database\Query\Expression
            ? (string) $stream['amount']->getValue(DB::connection()->getQueryGrammar())
            : '`' . $stream['amount'] . '`';
    }

    /**
     * What the dashboard's "Total Earning" tile shows, so this page can say
     * plainly how much of the business that one figure leaves out.
     */
    protected function orderCommissionTotal(): float
    {
        return (float) DB::table('orders')->where('status', 2)->sum('commission_amount');
    }
}
