<?php

namespace App\Http\Controllers;

use App\Services\ControlPanelAuthService;
use App\Services\FeatureSwitchService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class ControlPanelController extends Controller
{
    public function __construct(
        protected ControlPanelAuthService $auth,
        protected FeatureSwitchService $switches
    ) {
    }

    protected function applyStealthHeaders(Response $response): Response
    {
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }

    protected function emptyNotFound(): Response
    {
        $response = response('', 404);
        $response->headers->remove('Content-Type');
        $response->headers->set('Content-Length', '0');

        return $this->applyStealthHeaders($response);
    }

    protected function baseUrl(): string
    {
        $path = trim((string) config('control_panel.path', '_cn-ops-7f9a3c'), '/');
        return '/' . $path;
    }

    protected function isPanelEnabled(): bool
    {
        return (bool) config('control_panel.enabled', true);
    }

    public function index(Request $request): Response
    {
        if (!$this->isPanelEnabled()) {
            return $this->emptyNotFound();
        }

        $csrf = $this->auth->issueCsrfToken($request);

        if (!$this->auth->isAuthenticated($request)) {
            $response = response()->view('control-panel.login', [
                'baseUrl' => $this->baseUrl(),
                'csrfToken' => $csrf['token'],
                'unavailable' => !$this->auth->hasConfiguredPassword(),
                'error' => null,
            ], 200);

            $response->headers->setCookie($csrf['cookie']);
            return $this->applyStealthHeaders($response);
        }

        $response = response()->view('control-panel.dashboard', [
            'baseUrl' => $this->baseUrl(),
            'csrfToken' => $csrf['token'],
            'initialState' => $this->switches->getStructuredViewData(),
        ], 200);

        $response->headers->setCookie($csrf['cookie']);
        return $this->applyStealthHeaders($response);
    }

    public function login(Request $request): Response
    {
        if (!$this->isPanelEnabled()) {
            return $this->emptyNotFound();
        }

        if (!$this->auth->verifyCsrf($request)) {
            return $this->applyStealthHeaders(response()->view('control-panel.login', [
                'baseUrl' => $this->baseUrl(),
                'csrfToken' => $this->auth->issueCsrfToken($request)['token'],
                'unavailable' => !$this->auth->hasConfiguredPassword(),
                'error' => 'Session expired. Please try again.',
            ], 403));
        }

        if (!$this->auth->hasConfiguredPassword()) {
            $csrf = $this->auth->issueCsrfToken($request);
            $response = response()->view('control-panel.login', [
                'baseUrl' => $this->baseUrl(),
                'csrfToken' => $csrf['token'],
                'unavailable' => true,
                'error' => 'Access unavailable.',
            ], 503);
            $response->headers->setCookie($csrf['cookie']);
            return $this->applyStealthHeaders($response);
        }

        $ip = (string) ($request->ip() ?: 'unknown');
        if ($this->auth->isRateLimited($ip)) {
            $retryAfter = $this->auth->retryAfterSeconds($ip);
            $minutes = max(1, (int) ceil($retryAfter / 60));
            $csrf = $this->auth->issueCsrfToken($request);

            $response = response()->view('control-panel.login', [
                'baseUrl' => $this->baseUrl(),
                'csrfToken' => $csrf['token'],
                'unavailable' => false,
                'error' => "Too many attempts. Try again in {$minutes} minute(s).",
            ], 429);

            $response->headers->set('Retry-After', (string) $retryAfter);
            $response->headers->setCookie($csrf['cookie']);
            return $this->applyStealthHeaders($response);
        }

        $password = (string) $request->input('password', '');
        if (!$this->auth->verifyPassword($password)) {
            $this->auth->recordFailedAttempt($ip);
            $csrf = $this->auth->issueCsrfToken($request);

            $response = response()->view('control-panel.login', [
                'baseUrl' => $this->baseUrl(),
                'csrfToken' => $csrf['token'],
                'unavailable' => false,
                'error' => 'Invalid credentials.',
            ], 401);

            $response->headers->setCookie($csrf['cookie']);
            return $this->applyStealthHeaders($response);
        }

        $this->auth->clearAttempts($ip);
        $csrf = $this->auth->issueCsrfToken($request);
        $sessionCookie = $this->auth->createSessionCookie($request);

        $response = redirect($this->baseUrl());
        $response->headers->setCookie($sessionCookie);
        $response->headers->setCookie($csrf['cookie']);

        return $this->applyStealthHeaders($response);
    }

    public function logout(Request $request): Response
    {
        if (!$this->isPanelEnabled() || !$this->auth->isAuthenticated($request)) {
            return $this->emptyNotFound();
        }

        if (!$this->auth->verifyCsrf($request)) {
            return $this->applyStealthHeaders(response()->json(['message' => 'Invalid CSRF token'], 403));
        }

        $response = redirect($this->baseUrl());
        $response->headers->setCookie($this->auth->expireSessionCookie($request));

        return $this->applyStealthHeaders($response);
    }

    protected function authorizeJsonRequest(Request $request, bool $checkCsrf = true): ?Response
    {
        if (!$this->isPanelEnabled() || !$this->auth->isAuthenticated($request)) {
            return $this->emptyNotFound();
        }

        if ($checkCsrf && !$this->auth->verifyCsrf($request)) {
            return $this->applyStealthHeaders(response()->json([
                'status' => false,
                'message' => 'Invalid CSRF token.',
            ], 403));
        }

        return null;
    }

    public function state(Request $request): Response
    {
        if ($denied = $this->authorizeJsonRequest($request, false)) {
            return $denied;
        }

        return $this->applyStealthHeaders(response()->json([
            'status' => true,
            'data' => $this->switches->getStructuredViewData(),
        ]));
    }

    public function toggleEndpoint(Request $request): Response
    {
        if ($denied = $this->authorizeJsonRequest($request, true)) {
            return $denied;
        }

        $validated = $request->validate([
            'endpoint' => ['required', 'string'],
            'enabled' => ['required', 'boolean'],
        ]);

        try {
            $this->switches->setEndpoint($validated['endpoint'], (bool) $validated['enabled']);
        } catch (InvalidArgumentException $e) {
            return $this->applyStealthHeaders(response()->json([
                'status' => false,
                'message' => $e->getMessage(),
            ], 422));
        }

        return $this->applyStealthHeaders(response()->json([
            'status' => true,
            'data' => $this->switches->getStructuredViewData(),
        ]));
    }

    public function toggleGroup(Request $request): Response
    {
        if ($denied = $this->authorizeJsonRequest($request, true)) {
            return $denied;
        }

        $validated = $request->validate([
            'group' => ['required', 'string'],
            'enabled' => ['required', 'boolean'],
        ]);

        try {
            $this->switches->setGroup($validated['group'], (bool) $validated['enabled']);
        } catch (InvalidArgumentException $e) {
            return $this->applyStealthHeaders(response()->json([
                'status' => false,
                'message' => $e->getMessage(),
            ], 422));
        }

        return $this->applyStealthHeaders(response()->json([
            'status' => true,
            'data' => $this->switches->getStructuredViewData(),
        ]));
    }

    public function toggleMaster(Request $request): Response
    {
        if ($denied = $this->authorizeJsonRequest($request, true)) {
            return $denied;
        }

        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $this->switches->setMaster((bool) $validated['enabled']);

        return $this->applyStealthHeaders(response()->json([
            'status' => true,
            'data' => $this->switches->getStructuredViewData(),
        ]));
    }

    public function toggleAll(Request $request): Response
    {
        if ($denied = $this->authorizeJsonRequest($request, true)) {
            return $denied;
        }

        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $this->switches->setAllEndpoints((bool) $validated['enabled']);

        return $this->applyStealthHeaders(response()->json([
            'status' => true,
            'data' => $this->switches->getStructuredViewData(),
        ]));
    }

    public function updateSettings(Request $request): Response
    {
        if ($denied = $this->authorizeJsonRequest($request, true)) {
            return $denied;
        }

        $validated = $request->validate([
            'disabled_status_code' => ['required', 'integer', Rule::in(FeatureSwitchService::ALLOWED_STATUS_CODES)],
        ]);

        $this->switches->setDisabledStatusCode((int) $validated['disabled_status_code']);

        return $this->applyStealthHeaders(response()->json([
            'status' => true,
            'data' => $this->switches->getStructuredViewData(),
        ]));
    }
}
