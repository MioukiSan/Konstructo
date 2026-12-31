<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');

        if ($request->isSecure() || app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $hubUrl = \App\Http\Controllers\Auth\HubSsoController::hubUrl($request);
        $isLocal = app()->isLocal();

        $defaultSrc = $isLocal
            ? "default-src 'self' https: http: data: 'unsafe-inline' 'unsafe-eval';"
            : "default-src 'self' https: data: 'unsafe-inline' 'unsafe-eval';";

        $localVite = $isLocal ? ' http://localhost:5173' : '';
        $localWsHosts = ['127.0.0.1', 'localhost'];
        try {
            $requestHost = $request->getHost();
        } catch (\Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException) {
            $requestHost = '';
        }
        if ($isLocal && $requestHost !== '' && preg_match('/^[a-zA-Z0-9.\-:\[\]]+$/', $requestHost)) {
            $formattedHost = str_contains($requestHost, ':') && ! str_starts_with($requestHost, '[')
                ? "[{$requestHost}]"
                : $requestHost;
            if (! in_array($formattedHost, $localWsHosts, true)) {
                $localWsHosts[] = $formattedHost;
            }
        }
        $localWsSources = implode(' ', array_map(
            static fn (string $host): string => "ws://{$host}:8086 wss://{$host}:8086",
            $localWsHosts,
        ));
        $localConnect = $isLocal
            ? " http://localhost:5173 ws://localhost:5173 wss://localhost:5173 {$localWsSources}"
            : ' wss:';

        $response->headers->set('Content-Security-Policy',
            "{$defaultSrc} " .
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.tailwindcss.com https://cdnjs.cloudflare.com https://unpkg.com https://cdn.jsdelivr.net https://fonts.googleapis.com{$localVite}; " .
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://fonts.bunny.net https://cdnjs.cloudflare.com https://cdn.tailwindcss.com{$localVite}; " .
            "font-src 'self' https://fonts.gstatic.com https://fonts.googleapis.com https://fonts.bunny.net data:; " .
            "img-src 'self' data: blob: https: http:; " .
            "connect-src 'self'{$localConnect} https: https://cdn.jsdelivr.net; " .
            "frame-ancestors 'none'; " .
            "base-uri 'self'; " .
            "form-action 'self' {$hubUrl};"
        );

        return $response;
    }
}