<?php

namespace App\Http\Controllers;

use App\Admin;
use App\AdminActivityLog;
use App\Services\AdminActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The Super Admin's view of what other admins have been doing.
 *
 * Super Admin only, checked here as well as in the route and the sidebar:
 * the log names who did what from which IP, so a lesser admin seeing it
 * would be a privacy problem as much as a security one.
 */
class AdminActivityLogController extends Controller
{
    const BASE_PATH = 'backend.admin-activity-log.';

    /** Filters are applied server-side; this table outgrows client paging fast. */
    const PER_PAGE = 50;

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $admin = Auth::guard('admin')->user();

            if (! $admin || ! $admin->hasRole('Super Admin')) {
                abort(403);
            }

            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $query = AdminActivityLog::query()->orderByDesc('id');

        if ($request->filled('admin_id')) {
            $query->where('admin_id', $request->admin_id);
        }

        if ($request->filled('event')) {
            $query->where('event', $request->event);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('q')) {
            $term = '%' . $request->q . '%';
            $query->where(function ($q) use ($term) {
                $q->where('description', 'like', $term)
                  ->orWhere('route_name', 'like', $term)
                  ->orWhere('admin_name', 'like', $term)
                  ->orWhere('admin_email', 'like', $term)
                  ->orWhere('ip', 'like', $term);
            });
        }

        $logs = $query->paginate(self::PER_PAGE)->withQueryString();

        // Only admins that actually appear in the log, so the filter does not
        // list accounts with nothing to show.
        $admins = AdminActivityLog::query()
            ->selectRaw('MIN(admin_id) as admin_id, admin_name')
            ->whereNotNull('admin_id')
            ->groupBy('admin_name')
            ->orderBy('admin_name')
            ->get();

        $events = AdminActivityLog::query()
            ->select('event')
            ->distinct()
            ->orderBy('event')
            ->pluck('event');

        return view(self::BASE_PATH . 'index', compact('logs', 'admins', 'events'));
    }

    public function show($id)
    {
        $log = AdminActivityLog::findOrFail($id);

        return view(self::BASE_PATH . 'show', compact('log'));
    }

    /**
     * Drop rows older than the chosen number of days.
     *
     * The log grows with every admin action and nothing else trims it, so a
     * busy panel will fill the table indefinitely. Deleting is itself logged,
     * which keeps a Super Admin from quietly clearing their own trail.
     */
    public function prune(Request $request)
    {
        $request->validate([
            'days' => 'required|integer|min:7|max:3650',
        ]);

        $cutoff  = now()->subDays((int) $request->days);
        $deleted = AdminActivityLog::where('created_at', '<', $cutoff)->delete();

        AdminActivityLogger::log(
            'delete',
            __('Pruned the admin activity log'),
            ['older_than_days' => (int) $request->days, 'rows_deleted' => $deleted]
        );

        return redirect()->route('admin.activity.log')->with([
            'msg'  => sprintf(__('Removed %d log entries older than %d days.'), $deleted, (int) $request->days),
            'type' => 'success',
        ]);
    }
}
