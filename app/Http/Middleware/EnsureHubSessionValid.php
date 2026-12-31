<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\HubKonstruktoAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class EnsureHubSessionValid
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            return $next($request);
        }

        if (empty($user->hub_user_id)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        $sessionVerifiedAt = (int) $request->session()->get('hub_session_verified_at', 0);
        $ttl = (int) config('services.hub.session_lifetime_seconds', 300);
        $isExpired = ((int) now()->timestamp - $sessionVerifiedAt) > $ttl;
        $isSensitiveAction = in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true);

        if ($isExpired || $isSensitiveAction) {
            $hubConfig = config('services.hub', []);
            $hubUrl = rtrim((string) ($hubConfig['internal_url'] ?? $hubConfig['url'] ?? ''), '/');
            $clientId = (string) ($hubConfig['client_id'] ?? 'konstrukto');
            $clientSecret = (string) ($hubConfig['client_secret'] ?? '');

            if (empty($clientSecret)) {
                abort(503, 'Hub authentication is not configured.');
            }

            try {
                $response = Http::timeout(3)->asForm()->post("{$hubUrl}/oauth/introspect", [
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'hub_user_id' => $user->hub_user_id,
                ]);

                if ($response->successful()) {
                    $data = (array) $response->json();

                    if (! ($data['active'] ?? false) || ($data['status'] ?? '') !== 'active') {
                        Auth::logout();
                        $request->session()->invalidate();
                        $request->session()->regenerateToken();
                        Log::warning("Hub Session revoked: user {$user->hub_user_id} is inactive/suspended.");
                        abort(403, 'Your account has been suspended or deactivated by Hub.');
                    }

                    $currentVersion = (int) ($data['credentials_version'] ?? 1);
                    $sessionVersion = (int) $request->session()->get('hub_credentials_version', 0);
                    if ($currentVersion !== $sessionVersion) {
                        Auth::logout();
                        $request->session()->invalidate();
                        $request->session()->regenerateToken();
                        Log::warning("Hub Session revoked: user {$user->hub_user_id} credentials version mismatch.");
                        abort(401, 'Your credentials have changed or you were logged out everywhere. Please log in again.');
                    }

                    $canAccess = (bool) ($data['can_access_konstrukto'] ?? false);
                    if (! $canAccess) {
                        Auth::logout();
                        $request->session()->invalidate();
                        $request->session()->regenerateToken();
                        Log::warning("Hub Session revoked: user {$user->hub_user_id} lost Konstrukto access.");
                        abort(403, 'Your permissions for Konstrukto have been revoked by Hub.');
                    }

                    $hubRoles = array_values(array_map('strval', (array) ($data['roles'] ?? [])));
                    $hubDepartments = HubKonstruktoAccess::extractDepartments($data);

                    $request->session()->put('hub_session_verified_at', now()->timestamp);
                    $request->session()->put('hub_roles', $hubRoles);
                    $request->session()->put('hub_departments', $hubDepartments);
                    $request->session()->put('hub_department', $hubDepartments[0] ?? '');
                    $request->session()->put('hub_credentials_version', $currentVersion);

                    $resolvedRole = HubKonstruktoAccess::resolveRole($hubRoles, $hubDepartments);
                    if ($user->role !== $resolvedRole || $user->hub_roles !== $hubRoles) {
                        $user->update([
                            'role' => $resolvedRole,
                            'hub_roles' => $hubRoles,
                        ]);
                    }
                    HubKonstruktoAccess::syncStaffPosition($user, $hubDepartments);
                } elseif ($response->status() === 404) {
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                    abort(403, 'User identity not recognized by Hub.');
                } else {
                    abort(503, 'Unable to verify authorization with Hub. Please try again.');
                }
            } catch (HttpExceptionInterface $e) {
                throw $e;
            } catch (\Throwable $e) {
                Log::warning("Hub Session introspection network warning: {$e->getMessage()}");
                abort(503, 'Unable to verify authorization with Hub. Please try again.');
            }
        }

        $request->attributes->set('hub_portal_authorized', true);

        return $next($request);
    }
}
