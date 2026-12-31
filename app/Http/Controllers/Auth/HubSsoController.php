<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\HubKonstruktoAccess;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class HubSsoController extends Controller
{
    /**
     * Resolve a browser-facing URL, dynamically adapting loopback hosts to the
     * request host only in local/testing environments.
     */
    public static function localUrl(string $url, ?Request $request = null): string
    {
        $trimmed = rtrim(trim($url), '/');
        if ($trimmed === '' || ! app()->environment('local', 'testing')) {
            return $trimmed;
        }

        $request ??= request();

        if ($request instanceof Request && $request->hasHeader('host')) {
            $loopbackHosts = ['localhost', '127.0.0.1', '::1', '[::1]'];
            try {
                $requestHost = $request->getHost();
            } catch (\Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException) {
                return $trimmed;
            }
            $parsed = parse_url($trimmed);
            $configuredHost = strtolower((string) ($parsed['host'] ?? ''));

            if (
                in_array($configuredHost, $loopbackHosts, true)
                && $requestHost !== ''
                && ! in_array(strtolower($requestHost), $loopbackHosts, true)
                && preg_match('/^[a-zA-Z0-9.\-:\[\]]+$/', $requestHost)
            ) {
                $host = str_contains($requestHost, ':') && ! str_starts_with($requestHost, '[')
                    ? "[{$requestHost}]"
                    : $requestHost;
                $scheme = $parsed['scheme'] ?? 'http';
                $port = isset($parsed['port']) ? ":{$parsed['port']}" : '';
                $path = $parsed['path'] ?? '';
                $query = isset($parsed['query']) ? "?{$parsed['query']}" : '';
                $fragment = isset($parsed['fragment']) ? "#{$parsed['fragment']}" : '';

                return "{$scheme}://{$host}{$port}{$path}{$query}{$fragment}";
            }
        }

        return $trimmed;
    }

    public static function hubUrl(?Request $request = null): string
    {
        return self::localUrl((string) config('services.hub.url', 'http://localhost:8001'), $request);
    }

    /** @return array{url: string, internal_url: string, client_id: string, client_secret: string} */
    private function getHubConfig(?Request $request = null): array
    {
        $config = config('services.hub', []);
        $url = self::hubUrl($request);
        $internalUrl = rtrim((string) ($config['internal_url'] ?? $config['url'] ?? 'http://localhost:8001'), '/');
        $clientId = (string) ($config['client_id'] ?? 'konstrukto');
        $clientSecret = (string) ($config['client_secret'] ?? '');

        if ($clientSecret === '') {
            throw new \RuntimeException('HUB_CLIENT_SECRET must be configured.');
        }

        return [
            'url' => $url,
            'internal_url' => $internalUrl,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
        ];
    }

    private function dashboardUrlFor(?User $user): string
    {
        if (! $user) {
            return route('dashboard', [], false);
        }

        return match ($user->role) {
            'admin' => route('admin.dashboard', [], false),
            'staff' => route('staff.dashboard', [], false),
            default => route('applicant.dashboard', [], false),
        };
    }

    private function safeTarget(mixed $target, ?User $user = null, ?Request $request = null): string
    {
        $fallback = $this->dashboardUrlFor($user);
        if (! is_string($target) || preg_match('/[\\\\\x00-\x20]/', $target)) {
            return $fallback;
        }

        if (str_starts_with($target, '/') && ! str_starts_with($target, '//')) {
            return $target;
        }

        $parts = parse_url($target);
        $origin = parse_url(self::localUrl(route('dashboard'), $request));
        if ($parts === false || $origin === false || isset($parts['user']) || isset($parts['pass'])) {
            return $fallback;
        }

        foreach (['scheme', 'host', 'port'] as $part) {
            if (($parts[$part] ?? null) !== ($origin[$part] ?? null)) {
                return $fallback;
            }
        }

        $path = $parts['path'] ?? '/';
        $query = isset($parts['query']) && $parts['query'] !== '' ? "?{$parts['query']}" : '';
        $fragment = isset($parts['fragment']) && $parts['fragment'] !== '' ? "#{$parts['fragment']}" : '';

        return ($path !== '' ? $path : '/').$query.$fragment;
    }

    /**
     * Redirect to the centralized Ligao Hub login/signup portal with PKCE and browser-bound state.
     */
    public function login(Request $request): Response
    {
        if (Auth::check()) {
            return redirect()->to($this->dashboardUrlFor($request->user()));
        }

        $hub = $this->getHubConfig($request);

        $state = bin2hex(random_bytes(24));
        $request->session()->put('oauth_state', $state);

        $codeVerifier = Str::random(64);
        $request->session()->put('oauth_code_verifier', $codeVerifier);
        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        $redirectUrl = $this->safeTarget($request->query('redirect', $request->session()->pull('url.intended', route('dashboard', [], false))), null, $request);
        $request->session()->put('oauth_target_url', $redirectUrl);

        $query = http_build_query([
            'client_id' => $hub['client_id'],
            'redirect_uri' => self::localUrl(route('auth.sso.callback'), $request),
            'response_type' => 'code',
            'screen_hint' => $request->routeIs('register') ? 'signup' : 'login',
            'scope' => 'openid profile email roles',
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]);

        return redirect()->away("{$hub['url']}/oauth/authorize?{$query}");
    }

    /**
     * Consume the OAuth2 authorization code issued by Ligao Hub via server-side exchange.
     */
    public function callback(Request $request): RedirectResponse
    {
        $hub = $this->getHubConfig($request);

        $sessionState = $request->session()->pull('oauth_state');
        $callbackState = (string) $request->query('state');
        if (empty($sessionState) || empty($callbackState) || ! hash_equals($sessionState, $callbackState)) {
            Log::error('Konstrukto SSO: Invalid or mismatched OAuth state parameter.');
            abort(403, 'Invalid or expired state parameter. Please restart login.');
        }

        if ($request->has('error')) {
            $request->session()->forget(['oauth_code_verifier', 'oauth_target_url']);
            $error = (string) $request->query('error');
            $description = (string) $request->query('error_description', 'Access denied.');
            Log::warning("Konstrukto SSO Callback error from Hub: {$error} - {$description}");

            return redirect('/')->with('error', "Access Denied: {$description}");
        }

        $code = (string) $request->query('code');
        if (empty($code)) {
            Log::error('Konstrukto SSO: Missing authorization code.');
            abort(400, 'Missing authorization code from Hub.');
        }

        $codeVerifier = (string) $request->session()->pull('oauth_code_verifier');
        if (empty($codeVerifier)) {
            Log::error('Konstrukto SSO: Missing PKCE code_verifier in session.');
            abort(400, 'Missing PKCE session state. Please restart login.');
        }

        try {
            $response = Http::timeout(10)->asForm()->post("{$hub['internal_url']}/oauth/token", [
                'grant_type' => 'authorization_code',
                'client_id' => $hub['client_id'],
                'client_secret' => $hub['client_secret'],
                'code' => $code,
                'redirect_uri' => self::localUrl(route('auth.sso.callback'), $request),
                'code_verifier' => $codeVerifier,
            ]);
        } catch (ConnectionException $e) {
            Log::warning('Konstrukto SSO: Hub token exchange unavailable.');
            abort(503, 'Ligao login is temporarily unavailable. Please restart login.');
        }

        if (! $response->successful()) {
            $errorMessage = $response->json('error_description') ?? $response->json('error') ?? 'Token exchange failed';
            Log::error("Konstrukto SSO: Server-side token exchange failed: {$errorMessage}", ['status' => $response->status()]);
            abort(400, "Hub authentication failed: {$errorMessage}");
        }

        $payload = (array) $response->json('user', []);
        $user = $this->establishSessionFromHubPayload($request, $payload, isInAppWebView: false);

        $targetUrl = $request->session()->pull('oauth_target_url', $this->dashboardUrlFor($user));

        return redirect()->to($this->safeTarget($targetUrl, $user, $request));
    }

    /**
     * Exchange a one-time Hub SSO ticket from the mobile app's in-app WebView for a local session.
     */
    public function mobileTicketCallback(Request $request): RedirectResponse
    {
        $ticket = trim((string) $request->query('ticket', ''));
        if ($ticket === '') {
            return redirect()->route('login');
        }

        $hub = $this->getHubConfig($request);

        try {
            $response = Http::timeout(10)->asForm()->post("{$hub['internal_url']}/oauth/ticket/exchange", [
                'client_id' => $hub['client_id'],
                'client_secret' => $hub['client_secret'],
                'ticket' => $ticket,
            ]);
        } catch (ConnectionException $e) {
            Log::warning('Konstrukto SSO: Hub ticket exchange unavailable.');
            abort(503, 'Ligao login is temporarily unavailable. Please try again.');
        }

        if (! $response->successful()) {
            $errorMessage = $response->json('error_description') ?? $response->json('error') ?? 'Ticket exchange failed';
            Log::warning("Konstrukto SSO: Mobile ticket exchange failed: {$errorMessage}", ['status' => $response->status()]);

            return redirect('/')->with('error', "Authentication failed: {$errorMessage}");
        }

        $payload = (array) $response->json('user', []);
        $user = $this->establishSessionFromHubPayload($request, $payload, isInAppWebView: true);

        return redirect()->to($this->dashboardUrlFor($user));
    }

    /**
     * Provision or link the local user from Hub identity payload and establish the session.
     */
    private function establishSessionFromHubPayload(Request $request, array $payload, bool $isInAppWebView): User
    {
        $hubUserId = (string) ($payload['sub'] ?? $payload['hub_user_id'] ?? '');
        if (empty($hubUserId) || ! Str::isUuid($hubUserId)) {
            Log::error('Konstrukto SSO: Missing or invalid Hub UUID in userinfo payload.', $payload);
            abort(400, 'Invalid identity payload received from Hub.');
        }

        if (isset($payload['status']) && strtolower((string) $payload['status']) !== 'active') {
            abort(403, 'Your Hub account is not active.');
        }
        if (array_key_exists('can_access_konstrukto', $payload) && ! (bool) $payload['can_access_konstrukto']) {
            abort(403, 'Your Hub account is not authorized for Konstrukto.');
        }

        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        if ($email === '') {
            $email = "{$hubUserId}@konstrukto.ligao.gov.ph";
        }

        $hubRoles = array_values(array_map('strval', (array) ($payload['roles'] ?? [])));
        $hubDepartments = HubKonstruktoAccess::extractDepartments($payload);
        [$firstName, $lastName] = $this->resolveNames($payload);

        $user = User::query()->where('hub_user_id', $hubUserId)->first();

        if ($user !== null) {
            abort_if(
                User::query()->where('email', $email)->whereKeyNot($user->getKey())->exists(),
                409,
                'This email belongs to another local identity. Contact administration to resolve the conflict.'
            );

            $role = HubKonstruktoAccess::resolveRole($hubRoles, $hubDepartments);

            $user->update([
                'first_name' => $firstName ?: $user->first_name,
                'last_name' => $lastName ?: $user->last_name,
                'email' => $email,
                'phone_number' => $payload['mobile'] ?? $user->phone_number,
                'role' => $role,
                'hub_roles' => $hubRoles,
                'email_verified_at' => $user->email_verified_at ?? now(),
                'approval_status' => $user->approval_status === 'rejected' ? 'rejected' : 'approved',
            ]);
        } else {
            $existingByEmail = User::query()->where('email', $email)->first();

            if ($existingByEmail !== null) {
                if ($existingByEmail->hub_user_id !== null || ! $existingByEmail->migration_verified_at) {
                    Log::warning("Konstrukto SSO Account Conflict: Local account for {$email} exists but is not verified for Hub UUID {$hubUserId}.");
                    abort(409, "An existing local account matches {$email}. Account migration verification is required before linking to this Hub identity.");
                }

                $role = HubKonstruktoAccess::resolveRole($hubRoles, $hubDepartments);

                $existingByEmail->update([
                    'hub_user_id' => $hubUserId,
                    'hub_roles' => $hubRoles,
                    'first_name' => $firstName ?: $existingByEmail->first_name,
                    'last_name' => $lastName ?: $existingByEmail->last_name,
                    'role' => $role,
                    'email_verified_at' => $existingByEmail->email_verified_at ?? now(),
                    'approval_status' => $existingByEmail->approval_status === 'rejected' ? 'rejected' : 'approved',
                ]);
                $user = $existingByEmail;
            } else {
                $role = HubKonstruktoAccess::resolveRole($hubRoles, $hubDepartments);

                $user = User::create([
                    'hub_user_id' => $hubUserId,
                    'hub_roles' => $hubRoles,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'username' => $this->generateUniqueUsername((string) ($payload['username'] ?? ''), $email, $hubUserId),
                    'phone_number' => $payload['mobile'] ?? null,
                    'role' => $role,
                    'email_verified_at' => now(),
                    'approval_status' => 'approved',
                    'password' => null,
                ]);
            }
        }

        HubKonstruktoAccess::syncStaffPosition($user, $hubDepartments);

        if ($user->approval_status === 'rejected') {
            abort(403, 'Your account has been rejected. Contact administration.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        $request->session()->put('hub_sso_session', $payload);
        $request->session()->put('hub_user_id', $hubUserId);
        $request->session()->put('hub_credentials_version', (int) ($payload['credentials_version'] ?? 1));
        $request->session()->put('hub_roles', $hubRoles);
        $request->session()->put('hub_departments', $hubDepartments);
        $request->session()->put('hub_department', $hubDepartments[0] ?? '');
        $request->session()->put('hub_session_verified_at', now()->timestamp);
        $request->session()->put('hub_in_app_webview', $isInAppWebView);

        try {
            $user->updateLastLogin();
        } catch (\Throwable $e) {
            // Do not fail SSO login if profile timestamp update fails
        }

        try {
            $user->startSession($request->session()->getId());
        } catch (\Throwable $e) {
            // Do not fail SSO login if session tracking fails
        }

        try {
            ActivityLog::create([
                'user_id' => $user->id,
                'action' => 'sso_login',
                'description' => $isInAppWebView ? 'User logged in via mobile in-app Hub SSO' : 'User logged in via Hub SSO',
                'metadata' => json_encode(['hub_user_id' => $hubUserId, 'in_app_webview' => $isInAppWebView, 'role' => $user->role]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'status' => 'success',
            ]);
        } catch (\Throwable $e) {
            // Do not break login flow
        }

        return $user;
    }

    /** @return array{0: string, 1: string} */
    private function resolveNames(array $payload): array
    {
        $first = trim((string) ($payload['first_name'] ?? ''));
        $last = trim((string) ($payload['last_name'] ?? ''));

        if ($first !== '' && $last !== '') {
            return [$first, $last];
        }

        $fullName = trim((string) ($payload['name'] ?? ''));
        if ($fullName === '') {
            return [$first ?: 'Konstrukto', $last ?: 'User'];
        }

        $parts = preg_split('/\s+/', $fullName, 2);

        return [
            $first ?: ($parts[0] ?? 'Konstrukto'),
            $last ?: ($parts[1] ?? 'User'),
        ];
    }

    private function generateUniqueUsername(string $preferred, string $email, string $hubUserId): string
    {
        $base = preg_replace('/[^a-zA-Z0-9_-]/', '', $preferred !== '' ? $preferred : Str::before($email, '@'));
        if (! is_string($base) || $base === '') {
            $base = 'user_'.substr(str_replace('-', '', $hubUserId), 0, 8);
        }
        $base = substr($base, 0, 88);

        $candidate = $base;
        $counter = 1;
        while (User::query()->where('username', $candidate)->exists()) {
            $candidate = substr($base, 0, 88).'_'.$counter;
            $counter++;
        }

        return $candidate;
    }

    /**
     * End the local session and hand off to Hub to end the central session (unless inside mobile WebView).
     */
    public function logout(Request $request): Response
    {
        $user = $request->user();
        $hubUserId = $user?->hub_user_id;
        $inAppWebView = (bool) $request->session()->get('hub_in_app_webview', false);
        $sessionId = $request->session()->getId();

        if ($user) {
            try {
                $user->tokens()->delete();
            } catch (\Throwable $e) {
            }

            try {
                $user->endSession($sessionId);
            } catch (\Throwable $e) {
            }

            try {
                ActivityLog::create([
                    'user_id' => $user->id,
                    'action' => 'logout',
                    'description' => 'User logged out',
                    'metadata' => json_encode(['method' => $request->method(), 'session_id' => $sessionId]),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'status' => 'success',
                ]);
            } catch (\Throwable $e) {
            }
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($inAppWebView) {
            $redirectUrl = '/';
        } else {
            $hubUrl = self::hubUrl($request);
            $everywhere = $request->boolean('everywhere');
            $secret = (string) config('services.hub.client_secret');

            if (is_string($hubUserId) && Str::isUuid($hubUserId) && $secret !== '') {
                $ticket = base64_encode(json_encode([
                    'client_id' => (string) config('services.hub.client_id', 'konstrukto'),
                    'sub' => $hubUserId,
                    'nonce' => bin2hex(random_bytes(24)),
                    'expires_at' => now()->addSeconds(120)->timestamp,
                    'everywhere' => $everywhere,
                ], JSON_THROW_ON_ERROR));

                $redirectUrl = $hubUrl.'/logout/spoke?'.http_build_query([
                    'ticket' => $ticket,
                    'signature' => hash_hmac('sha256', 'ligao-spoke-logout:'.$ticket, $secret),
                ]);
            } else {
                $redirectUrl = $hubUrl.'/logout'.($everywhere ? '?everywhere=1' : '');
            }
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'message' => 'Logged out successfully',
                'clear_storage' => true,
                'redirect_url' => $redirectUrl,
            ]);
        }

        if ($inAppWebView) {
            return redirect('/')->with('clear_storage', true);
        }

        return redirect()->away($redirectUrl);
    }
}
