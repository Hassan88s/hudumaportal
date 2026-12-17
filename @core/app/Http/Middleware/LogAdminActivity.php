<?php

namespace App\Http\Middleware;

use App\Services\AdminActivityLogger;
use Closure;
use Illuminate\Support\Facades\Auth;

/**
 * Records what admins change in the panel.
 *
 * Sits in the 'web' group rather than on the admin route group, for the same
 * reason AdminRoutePermission does: JobPost, LiveChat, Subscription and Wallet
 * declare their own 'admin-home/...' groups and never inherit the group's
 * middleware, so anything registered there alone would miss those screens.
 * Non-admin requests are returned untouched before any work is done.
 *
 * Only state-changing requests are logged. Every GET is a page view, and
 * logging those would bury the real changes under thousands of rows a day
 * while making the table grow without bound.
 */
class LogAdminActivity
{
    /**
     * Route names that change something but say nothing worth keeping - UI
     * preferences and polling endpoints that would otherwise dominate the log.
     */
    protected array $skipRoutes = [
        'admin.dark.mode.toggle',
        'admin.upload.media.images.page',
    ];

    /** Path fragments of endpoints the panel polls or calls per keystroke. */
    protected array $skipPathFragments = [
        'admin-home/notification',
        'admin-home/chat',
        'admin-home/media-upload/page',
        /*
         * Logged explicitly in AdminDashboardController@admin_password_chagne,
         * which knows it was a password change; the generic row here would be
         * a second, vaguer copy of the same event (that POST has no route name).
         */
        'admin-home/password-change',
    ];

    public function handle($request, Closure $next)
    {
        $response = $next($request);

        try {
            $this->record($request, $response);
        } catch (\Throwable $e) {
            // The audit trail must never cost the admin their request.
            \Log::warning('[Admin activity log] middleware failed', ['error' => $e->getMessage()]);
        }

        return $response;
    }

    protected function record($request, $response): void
    {
        // Judge by the matched route where there is one; the request path can
        // differ from the route URI.
        $route = $request->route();
        $uri   = $route ? ltrim($route->uri(), '/') : null;

        $isAdminArea = $uri !== null
            ? str_starts_with($uri, 'admin-home')
            : $request->is('admin-home', 'admin-home/*');

        if (! $isAdminArea) {
            return;
        }

        // Page views are not changes.
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }

        if (! Auth::guard('admin')->check()) {
            return;
        }

        $routeName = $route?->getName();

        if ($routeName && in_array($routeName, $this->skipRoutes, true)) {
            return;
        }

        foreach ($this->skipPathFragments as $fragment) {
            if (str_contains($request->path(), $fragment)) {
                return;
            }
        }

        $status = method_exists($response, 'getStatusCode') ? $response->getStatusCode() : null;

        // An expired CSRF token is a browser problem, not an admin action.
        if ($status === 419) {
            return;
        }

        AdminActivityLogger::log(
            $this->eventFor($request, $routeName),
            $this->describe($routeName, $request),
            array_filter([
                'status'  => $status,
                'payload' => $request->except(['_token', '_method']) ?: null,
            ], fn ($v) => $v !== null)
        );
    }

    /** Classify the action from the route name, falling back to the verb. */
    protected function eventFor($request, ?string $routeName): string
    {
        if ($request->isMethod('DELETE')) {
            return 'delete';
        }

        $name = strtolower((string) $routeName);

        foreach (['delete' => 'delete', 'destroy' => 'delete', 'remove' => 'delete'] as $needle => $event) {
            if (str_contains($name, $needle)) {
                return $event;
            }
        }

        foreach (['store' => 'create', 'create' => 'create', '.new' => 'create', 'add' => 'create'] as $needle => $event) {
            if (str_contains($name, $needle)) {
                return $event;
            }
        }

        foreach (['update' => 'update', 'edit' => 'update', 'save' => 'update', 'settings' => 'update'] as $needle => $event) {
            if (str_contains($name, $needle)) {
                return $event;
            }
        }

        return 'action';
    }

    /**
     * A readable sentence for the log screen. Route names in this codebase are
     * descriptive ('admin.user.role.update'), so they make a better summary
     * than anything guessable from the payload.
     */
    protected function describe(?string $routeName, $request): string
    {
        if (! $routeName) {
            return $request->method() . ' ' . $request->path();
        }

        $name = preg_replace('/^admin\./', '', $routeName);
        $name = str_replace(['.', '-', '_'], ' ', $name);

        return ucfirst(trim($name));
    }
}
