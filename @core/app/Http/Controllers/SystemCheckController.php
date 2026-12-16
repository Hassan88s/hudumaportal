<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * What this server actually does, as opposed to what it is assumed to do.
 *
 * Written for one question that could not be settled from a laptop: whether a
 * response is released to the client before the work queued to run after it,
 * because a rider reporting their position every five seconds pays the cost of
 * that answer on every ping. The rest is the same kind of fact -- things that
 * differ between this machine and a development copy, and that are cheaper to
 * read than to infer.
 *
 * Read-only. It reports no keys, passwords or connection strings, only whether
 * each is configured, and the one thing it sends is a broadcast to a channel
 * nobody listens on, timed to see what the round trip costs.
 *
 * Reached the same two ways as the upgrade URL and no others: signed in as a
 * Super Admin, or with SYSTEM_UPGRADE_KEY in the URL. Anything else gets a
 * plain 404, so the endpoint never announces that it exists.
 */
class SystemCheckController extends Controller
{
    public function run(Request $request, ?string $key = null)
    {
        if (! $this->allowed($key)) {
            \Log::warning('[System check] refused', [
                'ip'  => $request->ip(),
                'key' => $key ? 'provided but wrong' : 'absent',
            ]);
            abort(404);
        }

        \Log::info('[System check] ran', [
            'ip' => $request->ip(),
            'by' => Auth::guard('admin')->check() ? Auth::guard('admin')->user()->email : 'key',
        ]);

        return response()->json([
            'ok'        => true,
            'php'       => $this->php(),
            'response'  => $this->responseRelease(),
            'broadcast' => $this->broadcast(),
            'queue'     => $this->queue(),
            'rides'     => $this->rides(),
            'clickpesa' => $this->clickpesa(),
        ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    protected function php(): array
    {
        return [
            'version' => PHP_VERSION,
            'sapi'    => PHP_SAPI,
            'opcache' => function_exists('opcache_get_status')
                && is_array(@opcache_get_status(false))
                && ! empty(@opcache_get_status(false)['opcache_enabled']),
        ];
    }

    /**
     * Whether the client gets its response before after-response work runs.
     *
     * This walks the same cascade Symfony walks at the end of sending a
     * response, in its order, because which branch is taken is the whole
     * answer: the first two hand the socket back and the caller is gone
     * before anything queued afterwards begins, while the last only flushes
     * buffers and leaves the caller on the line for all of it.
     *
     * Worth reporting which branch is taken rather than just the verdict:
     * read through the assumption that FastCGI is the only way a response
     * gets released, a LiteSpeed server looks like it blocks when it does
     * not.
     */
    protected function responseRelease(): array
    {
        $fastcgi   = function_exists('fastcgi_finish_request');
        $litespeed = function_exists('litespeed_finish_request');

        $closes = $fastcgi || $litespeed;

        return [
            'sapi'                     => PHP_SAPI,
            'fastcgi_finish_request'   => $fastcgi,
            'litespeed_finish_request' => $litespeed,
            'symfony_calls'            => $fastcgi ? 'fastcgi_finish_request'
                : ($litespeed ? 'litespeed_finish_request' : 'closeOutputBuffers (flush only)'),
            'closes_before_after_response' => $closes,
            'verdict' => $closes
                ? 'Responses are released before after-response work, so a rider ping returns without waiting for the broadcast.'
                : 'Responses are NOT released early, so a rider ping waits for the broadcast on every report.',
        ];
    }

    protected function broadcast(): array
    {
        $cfg = config('broadcasting.connections.pusher');

        $out = [
            'driver'     => config('broadcasting.default'),
            'cluster'    => $cfg['options']['cluster'] ?? null,
            'timeout'    => $cfg['options']['timeout'] ?? null,
            // Configured or not; never the values themselves.
            'app_id_set' => (string) ($cfg['app_id'] ?? '') !== '',
            'key_set'    => (string) ($cfg['key'] ?? '') !== '',
            'secret_set' => (string) ($cfg['secret'] ?? '') !== '',
        ];

        // A channel nobody subscribes to, so this tells us what the round trip
        // to Pusher costs without putting anything on a real trip.
        $t0 = microtime(true);
        try {
            app('Illuminate\Contracts\Broadcasting\Factory')
                ->connection()
                ->broadcast(['system-check'], 'ping', ['at' => now()->toIso8601String()]);

            $out['trigger']    = 'ok';
            $out['trigger_ms'] = (int) round((microtime(true) - $t0) * 1000);
        } catch (\Throwable $e) {
            $out['trigger']    = 'FAILED';
            $out['trigger_ms'] = (int) round((microtime(true) - $t0) * 1000);
            $out['error']      = $e->getMessage();
        }

        return $out;
    }

    /**
     * Anything broadcast through a queue is only as alive as the worker, and a
     * backlog that never drains means those events are not arriving at all.
     */
    protected function queue(): array
    {
        $out = ['connection' => config('queue.default')];

        foreach (['jobs' => 'pending', 'failed_jobs' => 'failed'] as $table => $label) {
            try {
                $out[$label] = \Schema::hasTable($table) ? (int) \DB::table($table)->count() : null;
            } catch (\Throwable $e) {
                $out[$label] = null;
            }
        }

        try {
            $oldest = \Schema::hasTable('jobs') ? \DB::table('jobs')->min('created_at') : null;

            // Stored as a unix timestamp, which says nothing to read as a number.
            $out['oldest_pending'] = is_numeric($oldest) ? date('c', (int) $oldest) : null;
        } catch (\Throwable $e) {
            $out['oldest_pending'] = null;
        }

        return $out;
    }

    protected function rides(): array
    {
        return [
            'enabled'        => get_static_option('ride_enabled') == '1',
            'google_map_key' => (string) get_static_option('service_google_map_api_key') !== '',
        ];
    }

    /**
     * Reports whether ClickPesa accepts the configured credentials.
     * Never returns the key itself - only whether each value is set,
     * and whatever ClickPesa says when it refuses.
     */
    protected function clickpesa(): array
    {
        $out = [
            'base_url'  => (string) env('CLICKPESA_BASE_URL', ''),
            'client_id' => env('CLICKPESA_CLIENT_ID') ? 'set' : 'not set',
            'api_key'   => env('CLICKPESA_API_KEY') ? 'set' : 'not set',
            'currency'  => (string) env('CLICKPESA_CURRENCY', ''),
        ];

        try {
            $svc = new \App\Services\ClickPesaService();

            if (! $svc->isConfigured()) {
                $out['auth'] = 'not configured';
                return $out;
            }

            if ($svc->getToken(true)) {
                $out['auth'] = 'ok';
            } else {
                $out['auth']  = 'failed';
                $out['error'] = $svc->lastError ?: 'no detail';
            }
        } catch (\Throwable $e) {
            $out['auth']  = 'failed';
            $out['error'] = $e->getMessage();
        }

        return $out;
    }

    protected function allowed(?string $key): bool
    {
        if (Auth::guard('admin')->check() && Auth::guard('admin')->user()->hasRole('Super Admin')) {
            return true;
        }

        $expected = (string) config('app.system_upgrade_key', '');

        // No key configured means the URL is simply closed. It must never fall
        // back to "allow", and an empty guess must never match an empty setting.
        return $expected !== '' && is_string($key) && hash_equals($expected, $key);
    }
}
