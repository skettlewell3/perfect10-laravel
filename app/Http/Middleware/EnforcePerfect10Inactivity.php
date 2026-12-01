<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class EnforcePerfect10Inactivity
{
    private const SESSION_KEY = 'perfect10_last_meaningful_activity_at';

    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $session = $request->session();

        $now = (int) now()->timestamp;

        $lastActivity = $session->get(self::SESSION_KEY);

        $minutes = (int) config(
            'perfect10.inactivity_minutes',
            4320
        );

        $timeoutSeconds = $minutes * 60;

        if ($minutes <= 0) {
            abort(500, 'Invalid inactivity configuration.');
        }

        if (! is_int($lastActivity) || $lastActivity > $now) {
            /*
             * Initialise sessions created before this
             * feature was introduced.
             *
             * Future OAuth logins will initialise this
             * timestamp during their callback.
             */
            $session->put(self::SESSION_KEY, $now);

            return $next($request);
        }

        if (($now - $lastActivity) >= $timeoutSeconds) {
            $session->invalidate();
            $session->regenerateToken();

            if ($request->header('X-Inertia')) {
                return Inertia::location(
                    route('elsewhere.auth.redirect')
                );
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Perfect10 session expired due to inactivity.',
                ], 401);
            }

            return redirect()->route(
                'elsewhere.auth.redirect'
            );
        }

        return $next($request);
    }
}
