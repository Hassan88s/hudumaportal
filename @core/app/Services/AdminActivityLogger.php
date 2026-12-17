<?php

namespace App\Services;

use App\AdminActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Writes the admin audit trail.
 *
 * Two rules this class exists to keep:
 *
 *  1. Logging never breaks the panel. Every write is wrapped: if the table is
 *     missing or the insert fails, the admin's actual request still completes
 *     and the problem goes to the Laravel log instead.
 *
 *  2. Secrets never reach the table. The request payload is useful for telling
 *     "changed the commission to 12%" from "changed it to 80%", but a raw dump
 *     would also capture passwords, API keys and card fields. Anything whose
 *     key matches REDACT_KEYS is replaced before the row is built, so the
 *     secret is not in the database to leak later.
 */
class AdminActivityLogger
{
    /**
     * Substrings that mark a field as unloggable, matched case-insensitively
     * against the key name. Deliberately broad - a field wrongly redacted
     * costs nothing, a password in an audit table is a breach waiting to be
     * read by anyone who can open the log screen.
     */
    protected const REDACT_KEYS = [
        'password', 'passwd', 'secret', 'token', 'api_key', 'apikey',
        'private_key', 'certificate', 'credential', 'otp', 'pin',
        'card', 'cvv', 'cvc', 'cardnumber', 'card_number',
        'client_secret', 'access_key', 'auth', 'signature', 'salt',
    ];

    /** Keys that are noise in every payload. */
    protected const DROP_KEYS = ['_token', '_method'];

    protected const REDACTED = '[redacted]';

    /** A single value longer than this is truncated before storing. */
    protected const MAX_VALUE_LENGTH = 500;

    /**
     * Record one event.
     *
     * @param  string      $event        login|logout|login_failed|otp_failed|create|update|delete|action
     * @param  string|null $description  Human sentence for the log screen.
     * @param  array       $properties   Extra context; redacted before storing.
     * @param  mixed       $admin        Explicit admin, for login/logout where the
     *                                   guard is not settled yet. Defaults to the
     *                                   signed-in admin.
     */
    public static function log(string $event, ?string $description = null, array $properties = [], $admin = null): void
    {
        try {
            $admin   = $admin ?: Auth::guard('admin')->user();
            $request = request();

            $roles = '';
            if ($admin && method_exists($admin, 'getRoleNames')) {
                $roles = $admin->getRoleNames()->implode(', ');
            }

            AdminActivityLog::create([
                'admin_id'    => $admin->id    ?? null,
                'admin_name'  => $admin->name  ?? null,
                'admin_email' => $admin->email ?? null,
                'admin_roles' => $roles !== '' ? \Illuminate\Support\Str::limit($roles, 180, '') : null,

                'event'       => $event,
                'description' => $description ? \Illuminate\Support\Str::limit($description, 250, '') : null,

                'route_name'  => $request?->route()?->getName(),
                'method'      => $request?->method(),
                'url'         => $request ? \Illuminate\Support\Str::limit($request->fullUrl(), 500, '') : null,

                'ip'          => $request?->ip(),
                'user_agent'  => \Illuminate\Support\Str::limit((string) $request?->userAgent(), 250, ''),

                'properties'  => $properties ? static::sanitize($properties) : null,
                'created_at'  => now(),
            ]);
        } catch (\Throwable $e) {
            // Never let the audit trail take the panel down with it.
            Log::warning('[Admin activity log] could not write', [
                'event' => $event,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Strip secrets, drop noise and shrink anything oversized.
     * Recurses, so a nested settings array is cleaned too.
     */
    public static function sanitize(array $input, int $depth = 0): array
    {
        if ($depth > 4) {
            return ['[truncated]' => 'nesting too deep'];
        }

        $out = [];

        foreach ($input as $key => $value) {
            $name = is_string($key) ? strtolower($key) : (string) $key;

            if (in_array($name, self::DROP_KEYS, true)) {
                continue;
            }

            if (static::isSecret($name)) {
                $out[$key] = self::REDACTED;
                continue;
            }

            if ($value instanceof \Illuminate\Http\UploadedFile) {
                $out[$key] = '[file: ' . $value->getClientOriginalName() . ']';
                continue;
            }

            if (is_array($value)) {
                $out[$key] = static::sanitize($value, $depth + 1);
                continue;
            }

            if (is_object($value)) {
                $out[$key] = '[object: ' . get_class($value) . ']';
                continue;
            }

            if (is_string($value) && mb_strlen($value) > self::MAX_VALUE_LENGTH) {
                $out[$key] = mb_substr($value, 0, self::MAX_VALUE_LENGTH) . '...[truncated]';
                continue;
            }

            $out[$key] = $value;
        }

        return $out;
    }

    /** Does this field name look like it holds something secret? */
    protected static function isSecret(string $name): bool
    {
        foreach (self::REDACT_KEYS as $needle) {
            if (str_contains($name, $needle)) {
                return true;
            }
        }

        return false;
    }
}
