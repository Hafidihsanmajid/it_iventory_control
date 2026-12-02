<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSessionIsActive
{
    private const SESSION_KEY = 'last_activity_at';

    /**
     * Log out authenticated users whose session has been idle past the configured timeout.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $timeoutSeconds = (int) config('session.idle_timeout', 300);
        if ($timeoutSeconds <= 0) {
            return $next($request);
        }

        $now = now()->timestamp;
        $lastActivity = $request->session()->get(self::SESSION_KEY);

        if ($lastActivity !== null && ($now - (int) $lastActivity) >= $timeoutSeconds) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $minutes = max(1, (int) round($timeoutSeconds / 60));
            $message = "Sesi login Anda telah berakhir karena tidak ada aktivitas selama {$minutes} menit. Silakan masuk kembali.";

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'redirect' => route('login', ['timeout' => 1]),
                ], 401);
            }

            return redirect()
                ->route('login', ['timeout' => 1])
                ->with('status', $message);
        }

        $request->session()->put(self::SESSION_KEY, $now);

        return $next($request);
    }
}
