<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Every way the platform takes money, in one place.
 *
 * The dashboard's earning tile and the Revenue Breakdown page both read
 * from here, so the headline figure and the detail behind it cannot drift
 * apart — which is exactly what had happened when the tile counted order
 * commission alone and nothing else in the panel counted the rest.
 *
 * Each stream declares its table, money column, date column and any
 * conditions, so adding one later is a single array entry rather than
 * another hand-written query in two controllers. Every stream is guarded
 * by a table check, because the ride tables only exist where that feature
 * has been installed.
 */
class RevenueService
{
    /** Streams a site can earn from, in a stable order. */
    public function streams(): array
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
                // A discounted purchase stores what was actually charged in
                // its own column and leaves it at 0 otherwise.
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

    /** Only the streams whose tables this install actually has. */
    public function installedStreams(): array
    {
        return array_values(array_filter(
            $this->streams(),
            fn ($stream) => Schema::hasTable($stream['table'])
        ));
    }

    /** Per-stream totals for a period, as [key, label, note, amount, entries, route]. */
    public function sources(?Carbon $from = null, ?Carbon $to = null): array
    {
        $out = [];

        foreach ($this->installedStreams() as $stream) {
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

    /** Everything the platform earned in a period, across every stream. */
    public function total(?Carbon $from = null, ?Carbon $to = null): float
    {
        $total = 0.0;

        foreach ($this->installedStreams() as $stream) {
            $total += (float) $this->query($stream, $from, $to)
                ->sum(DB::raw($this->amountSql($stream)));
        }

        return $total;
    }

    /**
     * Revenue per calendar month, oldest first, bucketed in SQL rather than
     * one query per month.
     *
     * @param  bool  $split  true returns one series per stream (for a stacked
     *                       chart), false returns a single list of totals.
     */
    public function monthly(Carbon $start, Carbon $end, bool $split = false): array
    {
        $keys = [];
        $cursor = $start->copy()->startOfMonth();
        while ($cursor <= $end) {
            $keys[] = $cursor->format('Y-m');
            $cursor->addMonth();
        }

        $series = [];
        $totals = array_fill(0, count($keys), 0.0);

        foreach ($this->installedStreams() as $stream) {
            $byMonth = $this->query($stream, $start, $end)
                ->selectRaw("DATE_FORMAT({$stream['date']}, '%Y-%m') as bucket")
                ->selectRaw('COALESCE(SUM(' . $this->amountSql($stream) . '), 0) as amount')
                ->groupBy('bucket')
                ->pluck('amount', 'bucket');

            $data = [];
            foreach ($keys as $i => $key) {
                $value = round((float) $byMonth->get($key, 0), 2);
                $data[] = $value;
                $totals[$i] += $value;
            }

            $series[] = ['label' => $stream['label'], 'data' => $data];
        }

        return $split ? $series : array_map(fn ($v) => round($v, 2), $totals);
    }

    /** Revenue per day across a span of days ending today, oldest first. */
    public function daily(int $days): array
    {
        $start = Carbon::now()->subDays($days - 1)->startOfDay();
        $end   = Carbon::now()->endOfDay();

        $keys = [];
        for ($i = 0; $i < $days; $i++) {
            $keys[] = $start->copy()->addDays($i)->format('Y-m-d');
        }

        $totals = array_fill(0, $days, 0.0);

        foreach ($this->installedStreams() as $stream) {
            $byDay = $this->query($stream, $start, $end)
                ->selectRaw("DATE({$stream['date']}) as bucket")
                ->selectRaw('COALESCE(SUM(' . $this->amountSql($stream) . '), 0) as amount')
                ->groupBy('bucket')
                ->pluck('amount', 'bucket');

            foreach ($keys as $i => $key) {
                $totals[$i] += (float) $byDay->get($key, 0);
            }
        }

        return array_map(fn ($v) => round($v, 2), $totals);
    }

    /**
     * What the dashboard used to show on its own: commission on completed
     * orders, and nothing else. Kept so the Revenue page can say how much
     * that one figure left out.
     */
    public function orderCommissionOnly(): float
    {
        return (float) DB::table('orders')->where('status', 2)->sum('commission_amount');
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
}
