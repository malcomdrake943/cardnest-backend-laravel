<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Cookie;

class ControlPanelAuthService
{
    public const SESSION_COOKIE = 'cn_cp_session';
    public const CSRF_COOKIE = 'cn_cp_csrf';

    protected function secret(): string
    {
        $configured = (string) (config('app.key') ?: config('services.internal.token') ?: '');
        if ($configured !== '') {
            return $configured;
        }

        return hash('sha256', __DIR__ . '|cn_control_panel');
    }

    protected function cookiePath(): string
    {
        $path = trim((string) config('control_panel.path', '_cn-ops-7f9a3c'), '/');
        return '/' . $path;
    }

    protected function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    protected function base64UrlDecode(string $value): ?string
    {
        $remainder = strlen($value) % 4;
        if ($remainder > 0) {
            $value .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($value, '-_', '+/'), true);
        return $decoded === false ? null : $decoded;
    }

    protected function sign(string $payload): string
    {
        return hash_hmac('sha256', $payload, $this->secret());
    }

    public function hasConfiguredPassword(): bool
    {
        return (string) config('control_panel.password', '') !== '';
    }

    public function verifyPassword(string $input): bool
    {
        $stored = (string) config('control_panel.password', '');
        if ($stored === '' || $input === '') {
            return false;
        }

        if (
            str_starts_with($stored, '$2y$') ||
            str_starts_with($stored, '$2b$') ||
            str_starts_with($stored, '$2a$') ||
            str_starts_with($stored, '$argon2')
        ) {
            return Hash::check($input, $stored);
        }

        return hash_equals($stored, $input);
    }

    public function createSessionCookie(Request $request): Cookie
    {
        $ttlMinutes = max(1, (int) config('control_panel.session_ttl_minutes', 120));
        $expiresAt = time() + ($ttlMinutes * 60);

        $payloadJson = json_encode([
            'exp' => $expiresAt,
            'nonce' => bin2hex(random_bytes(16)),
        ]);

        $payload = $this->base64UrlEncode((string) $payloadJson);
        $token = $payload . '.' . $this->sign($payload);

        return Cookie::create(
            self::SESSION_COOKIE,
            $token,
            $expiresAt,
            $this->cookiePath(),
            null,
            $request->isSecure(),
            true,
            false,
            Cookie::SAMESITE_STRICT
        );
    }

    public function expireSessionCookie(Request $request): Cookie
    {
        return Cookie::create(
            self::SESSION_COOKIE,
            '',
            time() - 3600,
            $this->cookiePath(),
            null,
            $request->isSecure(),
            true,
            false,
            Cookie::SAMESITE_STRICT
        );
    }

    public function isAuthenticated(Request $request): bool
    {
        $token = (string) $request->cookie(self::SESSION_COOKIE, '');
        if ($token === '' || !str_contains($token, '.')) {
            return false;
        }

        $parts = explode('.', $token, 2);
        if (count($parts) !== 2) {
            return false;
        }

        [$payload, $signature] = $parts;
        if (!hash_equals($this->sign($payload), $signature)) {
            return false;
        }

        $decodedJson = $this->base64UrlDecode($payload);
        if ($decodedJson === null) {
            return false;
        }

        $data = json_decode($decodedJson, true);
        if (!is_array($data) || !isset($data['exp'])) {
            return false;
        }

        return ((int) $data['exp']) > time();
    }

    /**
     * Issue a signed CSRF token paired with a cookie for double-submit verification.
     *
     * @return array{token: string, cookie: Cookie}
     */
    public function issueCsrfToken(Request $request): array
    {
        $existing = (string) $request->cookie(self::CSRF_COOKIE, '');
        if ($this->isValidCsrfTokenFormat($existing)) {
            $token = $existing;
        } else {
            $nonce = bin2hex(random_bytes(24));
            $token = $nonce . '.' . $this->sign('csrf:' . $nonce);
        }

        $ttlMinutes = max(1, (int) config('control_panel.session_ttl_minutes', 120));
        $cookie = Cookie::create(
            self::CSRF_COOKIE,
            $token,
            time() + ($ttlMinutes * 60),
            $this->cookiePath(),
            null,
            $request->isSecure(),
            false,
            false,
            Cookie::SAMESITE_STRICT
        );

        return [
            'token' => $token,
            'cookie' => $cookie,
        ];
    }

    protected function isValidCsrfTokenFormat(string $token): bool
    {
        if ($token === '' || !str_contains($token, '.')) {
            return false;
        }

        $parts = explode('.', $token, 2);
        if (count($parts) !== 2) {
            return false;
        }

        [$nonce, $signature] = $parts;
        if ($nonce === '' || $signature === '') {
            return false;
        }

        return hash_equals($this->sign('csrf:' . $nonce), $signature);
    }

    public function verifyCsrf(Request $request): bool
    {
        $cookieToken = (string) $request->cookie(self::CSRF_COOKIE, '');
        $provided = (string) ($request->header('X-CSRF-Token') ?: $request->input('_token', ''));

        if ($cookieToken === '' || $provided === '') {
            return false;
        }

        if (!$this->isValidCsrfTokenFormat($cookieToken)) {
            return false;
        }

        return hash_equals($cookieToken, $provided);
    }

    /*
    |--------------------------------------------------------------------------
    | File-Backed IP Rate Limiter (Zero DB / Cache Dependency)
    |--------------------------------------------------------------------------
    */

    protected function rateLimitPath(): string
    {
        return (string) config('control_panel.rate_limit_path', storage_path('app/control_panel_rate_limit.json'));
    }

    protected function withRateLimitStore(callable $callback)
    {
        $path = $this->rateLimitPath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $fp = fopen($path, 'c+');
        if ($fp === false) {
            return $callback([], false);
        }

        try {
            @flock($fp, LOCK_EX);
            rewind($fp);
            $contents = stream_get_contents($fp);
            $data = ($contents !== false && trim($contents) !== '') ? json_decode($contents, true) : [];
            if (!is_array($data)) {
                $data = [];
            }

            $now = time();
            foreach ($data as $key => $entry) {
                $lockedUntil = (int) ($entry['locked_until'] ?? 0);
                $lastAttempt = (int) ($entry['last_attempt'] ?? 0);
                $window = max(60, (int) config('control_panel.lockout_minutes', 15) * 60);
                if ($lockedUntil < $now && ($now - $lastAttempt) > $window) {
                    unset($data[$key]);
                }
            }

            $result = $callback($data, true);

            if (is_array($result) && array_key_exists('store', $result)) {
                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, json_encode($result['store'], JSON_PRETTY_PRINT));
                fflush($fp);
                return $result['value'] ?? null;
            }

            return $result;
        } finally {
            @flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    protected function ipKey(string $ip): string
    {
        return hash('sha256', $ip);
    }

    public function isRateLimited(string $ip): bool
    {
        return $this->retryAfterSeconds($ip) > 0;
    }

    public function retryAfterSeconds(string $ip): int
    {
        $key = $this->ipKey($ip);

        return (int) $this->withRateLimitStore(function (array $store) use ($key) {
            $lockedUntil = (int) ($store[$key]['locked_until'] ?? 0);
            $remaining = $lockedUntil - time();
            return $remaining > 0 ? $remaining : 0;
        });
    }

    public function recordFailedAttempt(string $ip): void
    {
        $key = $this->ipKey($ip);
        $maxAttempts = max(1, (int) config('control_panel.max_login_attempts', 5));
        $lockoutSeconds = max(60, (int) config('control_panel.lockout_minutes', 15) * 60);

        $this->withRateLimitStore(function (array $store) use ($key, $maxAttempts, $lockoutSeconds) {
            $now = time();
            $entry = $store[$key] ?? ['attempts' => 0, 'last_attempt' => $now, 'locked_until' => 0];
            $entry['attempts'] = ((int) ($entry['attempts'] ?? 0)) + 1;
            $entry['last_attempt'] = $now;

            if ($entry['attempts'] >= $maxAttempts) {
                $entry['locked_until'] = $now + $lockoutSeconds;
            }

            $store[$key] = $entry;

            return ['store' => $store, 'value' => null];
        });
    }

    public function clearAttempts(string $ip): void
    {
        $key = $this->ipKey($ip);

        $this->withRateLimitStore(function (array $store) use ($key) {
            unset($store[$key]);
            return ['store' => $store, 'value' => null];
        });
    }
}
