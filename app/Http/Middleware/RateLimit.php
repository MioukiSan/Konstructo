<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class RateLimit
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, int $maxAttempts = 60, int $decaySeconds = 60): Response
    {
        $key = 'rate_limit:'.($request->user()?->getAuthIdentifier() ?? $request->ip()).':'.$request->path();

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $retryAfter = RateLimiter::availableIn($key);

            return $request->expectsJson()
                ? response()->json(['message' => 'Too many requests. Please try again later.'], 429)
                    ->header('Retry-After', (string) $retryAfter)
                : response('Too many requests.', 429)
                    ->header('Retry-After', (string) $retryAfter);
        }

        RateLimiter::hit($key, $decaySeconds);

        return $next($request);
    }
}
