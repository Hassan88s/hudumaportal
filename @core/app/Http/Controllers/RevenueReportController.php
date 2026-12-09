<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesReportRange;
use App\Services\RevenueService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

/**
 * Where the platform's money comes from, and who brought it in.
 *
 * The dashboard carries a single earning tile; these two pages are the
 * detail behind it — one by revenue stream, one by seller. Both read the
 * same RevenueService as the tile, so the headline figure and the detail
 * always agree.
 */
class RevenueReportController extends Controller
{
    use ResolvesReportRange;

    /** Columns the seller report can be ordered by. */
    protected const SELLER_SORTS = ['commission', 'gross', 'earned', 'orders', 'owing', 'subscriptions'];

    protected RevenueService $revenue;

    public function __construct(RevenueService $revenue)
    {
        $this->revenue = $revenue;
    }

    /** Revenue by stream. */
    public function index(Request $request)
    {
        $this->authorizeFinance();

        [$preset, $from, $to] = $this->resolveRange($request);

        $sources = $this->revenue->sources($from, $to);
        $total   = array_sum(array_column($sources, 'amount'));

        foreach ($sources as $key => $source) {
            $sources[$key]['share'] = $total > 0 ? round($source['amount'] / $total * 100, 1) : 0;
        }

        // Biggest earner first; a stream with nothing in it still gets a row,
        // so the admin can see it exists and is simply not earning.
        usort($sources, fn ($a, $b) => $b['amount'] <=> $a['amount']);

        // Fixed to the last twelve months whatever the filter says, so the
        // shape of the business is always comparable.
        $chartStart = Carbon::now()->startOfMonth()->subMonths(11);
        $chartEnd   = Carbon::now()->endOfMonth();

        $months = [];
        for ($i = 0; $i < 12; $i++) {
            $months[] = $chartStart->copy()->addMonths($i)->format('M Y');
        }

        return view('backend.pages.revenue.index', [
            'tab'           => 'breakdown',
            'sources'       => $sources,
            'total'         => $total,
            'previous'      => $this->previousTotal($from, $to),
            'earning_count' => count(array_filter($sources, fn ($s) => $s['amount'] > 0)),
            'preset'        => $preset,
            'from'          => $from,
            'to'            => $to,
            'range_query'   => $this->rangeQuery($preset, $from, $to),
            'months'        => $months,
            'series'        => $this->revenue->monthly($chartStart, $chartEnd, true),
            'order_total'   => $this->revenue->orderCommissionOnly(),
        ]);
    }

    /** Revenue by seller. */
    public function sellers(Request $request)
    {
        $this->authorizeFinance();

        [$preset, $from, $to] = $this->resolveRange($request);

        $rows = $this->revenue->sellerEarnings($from, $to);

        if ($search = trim((string) $request->input('search'))) {
            $needle = mb_strtolower($search);
            $rows = $rows->filter(function ($row) use ($needle) {
                return str_contains(mb_strtolower($row->name . ' ' . $row->username . ' ' . $row->email), $needle);
            })->values();
        }

        $sort = in_array($request->input('sort'), self::SELLER_SORTS, true)
            ? $request->input('sort')
            : 'commission';

        $rows = $rows->sortByDesc($sort)->values();

        // Totals cover everyone the filter matched, not only this page —
        // a footer that changed as you paged would be worse than none.
        $totals = [
            'sellers'       => $rows->count(),
            'orders'        => $rows->sum('orders'),
            'gross'         => $rows->sum('gross'),
            'commission'    => $rows->sum('commission'),
            'earned'        => $rows->sum('earned'),
            'paid'          => $rows->sum('paid'),
            'pending'       => $rows->sum('pending'),
            'owing'         => $rows->sum('owing'),
            'subscriptions' => $rows->sum('subscriptions'),
        ];

        $perPage = 25;
        $page    = LengthAwarePaginator::resolveCurrentPage();

        $paginator = new LengthAwarePaginator(
            $rows->forPage($page, $perPage),
            $rows->count(),
            $perPage,
            $page,
            ['path' => route('admin.revenue.sellers'), 'query' => $request->query()]
        );

        return view('backend.pages.revenue.sellers', [
            'tab'         => 'sellers',
            'rows'        => $paginator,
            'totals'      => $totals,
            'sort'        => $sort,
            'search'      => $search,
            'preset'      => $preset,
            'from'        => $from,
            'to'          => $to,
            'range_query' => $this->rangeQuery($preset, $from, $to),
        ]);
    }

    /**
     * Platform revenue is not for every admin. Same gate as the money on
     * the dashboard: this is the detail behind that tile, so it cannot be
     * looser.
     */
    protected function authorizeFinance(): void
    {
        $admin = Auth::guard('admin')->user();

        if (! $admin || ! ($admin->hasRole('Super Admin') || $admin->can('dashboard-finance'))) {
            abort(403);
        }
    }

    /** The same length of period immediately before, or null for all time. */
    protected function previousTotal(?Carbon $from, ?Carbon $to): ?float
    {
        [$prevFrom, $prevTo] = $this->previousRange($from, $to);

        return $prevFrom ? $this->revenue->total($prevFrom, $prevTo) : null;
    }
}
