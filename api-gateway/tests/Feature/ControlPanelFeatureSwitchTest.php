<?php

namespace Tests\Feature;

use App\Http\Controllers\GatewayController;
use App\Services\ControlPanelAuthService;
use App\Services\FeatureSwitchService;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ControlPanelFeatureSwitchTest extends TestCase
{
    private string $storageFile;
    private string $rateLimitFile;
    private string $panelPath = '_cn-ops-7f9a3c';

    protected function setUp(): void
    {
        parent::setUp();

        $suffix = bin2hex(random_bytes(6));
        $this->storageFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "cn_switches_{$suffix}.json";
        $this->rateLimitFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "cn_ratelimit_{$suffix}.json";

        config([
            'app.key' => 'base64:' . base64_encode(str_repeat('k', 32)),
            'jwt.secret' => str_repeat('b', 64),
            'control_panel.enabled' => true,
            'control_panel.path' => $this->panelPath,
            'control_panel.password' => 'secret-pass-123',
            'control_panel.storage_path' => $this->storageFile,
            'control_panel.rate_limit_path' => $this->rateLimitFile,
            'control_panel.max_login_attempts' => 3,
            'control_panel.lockout_minutes' => 15,
            'control_panel.default_disabled_status' => 503,
            'services.internal.token' => 'test-internal-token',
            'services.auth.url' => 'http://auth.local',
            'services.subscriptions.url' => 'http://subs.local',
        ]);
    }

    protected function tearDown(): void
    {
        if (is_file($this->storageFile)) {
            @unlink($this->storageFile);
        }
        if (is_file($this->rateLimitFile)) {
            @unlink($this->rateLimitFile);
        }

        parent::tearDown();
    }

    /**
     * @return array{csrf: string, sessionCookie: string}
     */
    private function loginAndGetCookies(string $password = 'secret-pass-123'): array
    {
        $page = $this->get('/' . $this->panelPath);
        $page->assertStatus(200);

        $csrfCookie = $page->getCookie(ControlPanelAuthService::CSRF_COOKIE, false);
        $this->assertNotNull($csrfCookie);
        $csrf = $csrfCookie->getValue();

        $login = $this
            ->withUnencryptedCookie(ControlPanelAuthService::CSRF_COOKIE, $csrf)
            ->post('/' . $this->panelPath . '/login', [
                '_token' => $csrf,
                'password' => $password,
            ]);

        $login->assertRedirect('/' . $this->panelPath);

        $sessionCookie = $login->getCookie(ControlPanelAuthService::SESSION_COOKIE, false);
        $this->assertNotNull($sessionCookie);
        $this->assertTrue($sessionCookie->isHttpOnly());

        return [
            'csrf' => $csrf,
            'sessionCookie' => $sessionCookie->getValue(),
        ];
    }

    private function postPanelJson(string $subPath, array $payload, array $cookies)
    {
        return $this
            ->withCredentials()
            ->withUnencryptedCookies([
                ControlPanelAuthService::SESSION_COOKIE => $cookies['sessionCookie'],
                ControlPanelAuthService::CSRF_COOKIE => $cookies['csrf'],
            ])
            ->withHeader('X-CSRF-Token', $cookies['csrf'])
            ->postJson('/' . $this->panelPath . $subPath, $payload);
    }

    public function test_hidden_panel_renders_login_and_hides_sub_endpoints_when_unauthenticated(): void
    {
        $response = $this->get('/' . $this->panelPath);
        $response->assertStatus(200);
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $response->assertSee('Restricted Access');
        $response->assertDontSee('CardNest');

        $stateResp = $this->get('/' . $this->panelPath . '/state');
        $stateResp->assertStatus(404);
        $this->assertSame('', $stateResp->getContent());

        $toggleResp = $this->postJson('/' . $this->panelPath . '/toggle-endpoint', [
            'endpoint' => 'auth.signup',
            'enabled' => false,
        ]);
        $toggleResp->assertStatus(404);
        $this->assertSame('', $toggleResp->getContent());
    }

    public function test_password_authentication_supports_plaintext_bcrypt_and_rate_limiting(): void
    {
        $page = $this->get('/' . $this->panelPath);
        $csrf = $page->getCookie(ControlPanelAuthService::CSRF_COOKIE, false)->getValue();

        // Wrong password attempts hit lockout after 3 attempts
        for ($i = 0; $i < 3; $i++) {
            $fail = $this
                ->withUnencryptedCookie(ControlPanelAuthService::CSRF_COOKIE, $csrf)
                ->post('/' . $this->panelPath . '/login', [
                    '_token' => $csrf,
                    'password' => 'wrong-' . $i,
                ]);
            $fail->assertStatus(401);
        }

        // Even valid password is blocked while rate-limited
        $locked = $this
            ->withUnencryptedCookie(ControlPanelAuthService::CSRF_COOKIE, $csrf)
            ->post('/' . $this->panelPath . '/login', [
                '_token' => $csrf,
                'password' => 'secret-pass-123',
            ]);
        $locked->assertStatus(429);

        // Clear rate-limit file and test bcrypt password
        @unlink($this->rateLimitFile);
        config(['control_panel.password' => Hash::make('bcrypt-secret-999')]);

        $cookies = $this->loginAndGetCookies('bcrypt-secret-999');

        // Dashboard renders while authenticated
        $dashboard = $this
            ->withUnencryptedCookies([
                ControlPanelAuthService::SESSION_COOKIE => $cookies['sessionCookie'],
                ControlPanelAuthService::CSRF_COOKIE => $cookies['csrf'],
            ])
            ->get('/' . $this->panelPath);
        $dashboard->assertStatus(200);
        $dashboard->assertSee('Gateway Switchboard');

        // Logout expires session cookie
        $logout = $this
            ->withUnencryptedCookies([
                ControlPanelAuthService::SESSION_COOKIE => $cookies['sessionCookie'],
                ControlPanelAuthService::CSRF_COOKIE => $cookies['csrf'],
            ])
            ->post('/' . $this->panelPath . '/logout', [
                '_token' => $cookies['csrf'],
            ]);
        $logout->assertRedirect('/' . $this->panelPath);

        $expired = $logout->getCookie(ControlPanelAuthService::SESSION_COOKIE, false);
        $this->assertNotNull($expired);
        $this->assertLessThan(time(), $expired->getExpiresTime());

        // Empty password fails closed
        config(['control_panel.password' => '']);
        $unavailable = $this
            ->withUnencryptedCookie(ControlPanelAuthService::CSRF_COOKIE, $csrf)
            ->post('/' . $this->panelPath . '/login', [
                '_token' => $csrf,
                'password' => '',
            ]);
        $unavailable->assertStatus(503);
    }

    public function test_toggling_individual_endpoint_off_returns_empty_response_without_calling_downstream(): void
    {
        $history = [];
        $mock = new MockHandler([
            new GuzzleResponse(200, ['Content-Type' => 'application/json'], json_encode(['status' => true])),
            new GuzzleResponse(200, ['Content-Type' => 'application/json'], json_encode(['status' => true])),
        ]);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));
        $this->app->instance(GatewayController::class, new GatewayController(new Client(['handler' => $stack])));

        $cookies = $this->loginAndGetCookies();

        // Turn OFF auth.signup, scan.decode_token, and iam.list_admins
        $this->postPanelJson('/toggle-endpoint', ['endpoint' => 'auth.signup', 'enabled' => false], $cookies)->assertStatus(200);
        $this->postPanelJson('/toggle-endpoint', ['endpoint' => 'scan.decode_token', 'enabled' => false], $cookies)->assertStatus(200);
        $this->postPanelJson('/toggle-endpoint', ['endpoint' => 'iam.list_admins', 'enabled' => false], $cookies)->assertStatus(200);

        // Disabled endpoints return strictly empty 503 response even WITHOUT JWT on protected routes
        $signupResp = $this->postJson('/api/auth/signup', ['email' => 'a@b.com']);
        $signupResp->assertStatus(503);
        $this->assertSame('', $signupResp->getContent());

        $decodeResp = $this->postJson('/api/scan/decodeToken', ['authToken' => 'abc']);
        $decodeResp->assertStatus(503);
        $this->assertSame('', $decodeResp->getContent());

        $adminsResp = $this->getJson('/api/merchant/admins');
        $adminsResp->assertStatus(503);
        $this->assertSame('', $adminsResp->getContent());

        // Zero downstream calls were made while disabled
        $this->assertCount(0, $history);

        // Turning auth.signup back ON resumes proxying
        $this->postPanelJson('/toggle-endpoint', ['endpoint' => 'auth.signup', 'enabled' => true], $cookies)->assertStatus(200);
        $resumed = $this->postJson('/api/auth/signup', ['email' => 'a@b.com']);
        $resumed->assertStatus(200);
        $this->assertCount(1, $history);
    }

    public function test_toggling_group_and_master_switch_and_status_code_persists_to_json(): void
    {
        $history = [];
        $mock = new MockHandler([
            new GuzzleResponse(200, ['Content-Type' => 'application/json'], json_encode(['status' => true])),
        ]);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));
        $this->app->instance(GatewayController::class, new GatewayController(new Client(['handler' => $stack])));

        $cookies = $this->loginAndGetCookies();

        // Turn OFF encryption_scan_tokens group
        $this->postPanelJson('/toggle-group', ['group' => 'encryption_scan_tokens', 'enabled' => false], $cookies)
            ->assertStatus(200);

        // All 5 encryption/scan token routes return empty 503
        foreach ([
            ['POST', '/api/merchantscan/generateToken'],
            ['POST', '/api/scan/token'],
            ['POST', '/api/scan/submitEncryptedData'],
            ['POST', '/api/scan/getEncryptedData'],
            ['POST', '/api/scan/decodeToken'],
        ] as [$method, $uri]) {
            $resp = $this->json($method, $uri);
            $resp->assertStatus(503);
            $this->assertSame('', $resp->getContent(), "Expected empty body for {$method} {$uri}");
        }

        // auth.signup remains active and forwards
        $this->postJson('/api/auth/signup', [])->assertStatus(200);
        $this->assertCount(1, $history);

        // Switch disabled status code to 404
        $this->postPanelJson('/settings', ['disabled_status_code' => 404], $cookies)->assertStatus(200);
        $resp404 = $this->postJson('/api/scan/token');
        $resp404->assertStatus(404);
        $this->assertSame('', $resp404->getContent());

        // Turn master switch OFF (silences even active routes)
        $this->postPanelJson('/toggle-master', ['enabled' => false], $cookies)->assertStatus(200);
        $masterBlocked = $this->postJson('/api/auth/signup');
        $masterBlocked->assertStatus(404);
        $this->assertSame('', $masterBlocked->getContent());

        // Reload fresh service instance to verify JSON persistence & preserved individual states
        $fresh = new FeatureSwitchService();
        $persisted = $fresh->getState();
        $this->assertFalse($persisted['master_enabled']);
        $this->assertSame(404, $persisted['disabled_status_code']);
        $this->assertFalse($persisted['endpoints']['scan.decode_token']);
        $this->assertTrue($persisted['endpoints']['auth.signup']);
        $this->assertFileExists($this->storageFile);
    }

    public function test_route_matching_precedence_distinguishes_overlapping_prefixes(): void
    {
        $service = new FeatureSwitchService();

        // Disable iam.list_admins -> must NOT disable merchant/getCardScans or merchant/card-preferences
        $service->setEndpoint('iam.list_admins', false);

        $adminsResp = $this->getJson('/api/merchant/admins');
        $adminsResp->assertStatus(503);
        $this->assertSame('', $adminsResp->getContent());

        // Unauthenticated requests to other /api/merchant/* routes pass FeatureSwitchMiddleware and reach auth.jwt (401)
        $this->getJson('/api/merchant/getCardScans')->assertStatus(401);
        $this->getJson('/api/merchant/card-preferences')->assertStatus(401);

        // Disable feat.store_feature (/api/scan/storeFeature) -> must NOT disable /api/scan/token
        $history = [];
        $mock = new MockHandler([
            new GuzzleResponse(200, ['Content-Type' => 'application/json'], json_encode(['status' => true])),
        ]);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));
        $this->app->instance(GatewayController::class, new GatewayController(new Client(['handler' => $stack])));

        $service->setEndpoint('feat.store_feature', false);

        $storeFeatureResp = $this->postJson('/api/scan/storeFeature');
        $storeFeatureResp->assertStatus(503);
        $this->assertSame('', $storeFeatureResp->getContent());

        $this->postJson('/api/scan/token')->assertStatus(200);
        $this->assertCount(1, $history);
    }

    public function test_merchant_blocked_ips_routes_are_public_proxy_to_auth_and_support_switches(): void
    {
        $getRoute = \Illuminate\Support\Facades\Route::getRoutes()->match(
            \Illuminate\Http\Request::create('/api/merchant/blocked-ips', 'GET')
        );
        $this->assertSame(
            GatewayController::class . '@proxyToAuthService',
            ltrim($getRoute->getActionName(), '\\')
        );

        $postRoute = \Illuminate\Support\Facades\Route::getRoutes()->match(
            \Illuminate\Http\Request::create('/api/merchant/blocked-ips', 'POST')
        );
        $this->assertSame(
            GatewayController::class . '@proxyToAuthService',
            ltrim($postRoute->getActionName(), '\\')
        );

        $history = [];
        $mock = new MockHandler([
            new GuzzleResponse(200, ['Content-Type' => 'application/json'], json_encode(['status' => true])),
            new GuzzleResponse(200, ['Content-Type' => 'application/json'], json_encode(['status' => true])),
            new GuzzleResponse(200, ['Content-Type' => 'application/json'], json_encode(['status' => true])),
        ]);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));
        $this->app->instance(GatewayController::class, new GatewayController(new Client(['handler' => $stack])));

        // Both succeed without JWT authentication
        $this->getJson('/api/merchant/blocked-ips?merchant_id=MCH_001')->assertStatus(200);
        $this->postJson('/api/merchant/blocked-ips', [
            'merchant_id' => 'MCH_001',
            'ipv4' => '192.168.1.10',
        ])->assertStatus(200);
        $this->assertCount(2, $history);

        // Disabling dev.save_blocked_ip blocks POST with empty 503 while GET still forwards (200)
        $service = new FeatureSwitchService();
        $service->setEndpoint('dev.save_blocked_ip', false);

        $blockedPost = $this->postJson('/api/merchant/blocked-ips');
        $blockedPost->assertStatus(503);
        $this->assertSame('', $blockedPost->getContent());

        $this->getJson('/api/merchant/blocked-ips?merchant_id=MCH_001')->assertStatus(200);
        $this->assertCount(3, $history);
    }
}
