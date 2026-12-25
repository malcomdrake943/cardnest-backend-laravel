<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Scan;
use App\Models\Subscription;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GetCardScansDeviceInfoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.internal.auth' => 'http://auth.local',
            'services.internal.token' => 'test-internal-token',
        ]);

        Schema::dropIfExists('scans');
        Schema::dropIfExists('scan_sessions');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('packages');

        (require database_path('migrations/2026_05_08_085710_create_packages_table.php'))->up();
        (require database_path('migrations/2026_05_08_085720_create_subscriptions_table.php'))->up();
        (require database_path('migrations/2026_05_13_105200_create_scan_sessions_table.php'))->up();
        (require database_path('migrations/2026_05_13_105219_create_scans_table.php'))->up();

        $package = Package::create([
            'package_name' => 'Starter',
            'package_price' => 49.99,
            'package_period' => 'monthly',
            'monthly_limit' => 1000,
        ]);

        Subscription::create([
            'user_id' => '42',
            'merchant_id' => 'MCH_001',
            'package_id' => $package->id,
            'status' => 'active',
            'api_call_limit' => '1000',
            'api_calls_used' => '2',
            'renewal_date' => now()->addMonth()->toDateString(),
        ]);
    }

    public function test_get_card_scans_fetches_and_returns_device_info_array(): void
    {
        Scan::create([
            'user_id' => '42',
            'merchant_id' => 'MCH_001',
            'card_number_masked' => '411111******1111',
            'status' => 'success',
            'scan_id' => 'scan_1',
            'session_id' => 'sess_1',
        ]);
        Scan::create([
            'user_id' => '42',
            'merchant_id' => 'MCH_001',
            'card_number_masked' => '550000******0004',
            'status' => 'success',
            'scan_id' => 'scan_2',
            'session_id' => 'sess_1', // duplicate session_id
        ]);
        Scan::create([
            'user_id' => '42',
            'merchant_id' => 'MCH_001',
            'card_number_masked' => '424242******4242',
            'status' => 'failure',
            'scan_id' => 'scan_3',
            'session_id' => 'sess_2',
        ]);

        $expectedDeviceInfo = [
            [
                'session_id' => 'sess_1',
                'device_id' => 'dev_1',
                'device' => [
                    'brand' => 'Samsung',
                    'bootCount' => 14,
                    'model' => 'SM-S928B',
                    'manufacturer' => 'samsung',
                    'release' => '14',
                ],
                'network' => [
                    'activeTransport' => ['WIFI'],
                    'dns' => ['8.8.8.8'],
                    'ipv4' => ['192.168.1.10'],
                    'ipv6' => ['fe80::1'],
                ],
                'sims' => [
                    [
                        'carrierName' => 'T-Mobile',
                        'countryIso' => 'us',
                        'mcc' => '310',
                    ],
                ],
                'location' => [
                    'latitude' => 37.7749,
                    'longitude' => -122.4194,
                    'timestamp' => '2026-12-25T09:00:00Z',
                ],
            ],
        ];

        Http::fake([
            'http://auth.local/api/internal/verify-user*' => Http::response([
                'status' => true,
                'data' => [
                    'id' => 42,
                    'merchant_id' => 'MCH_001',
                    'role' => 'BUSINESS_USER',
                ],
            ], 200),
            'http://auth.local/api/internal/device-infos' => Http::response([
                'status' => true,
                'data' => $expectedDeviceInfo,
            ], 200),
        ]);

        $response = $this->withHeaders([
            'X-User-ID' => '42',
            'X-Merchant-ID' => 'MCH_001',
            'X-User-Role' => 'BUSINESS_USER',
        ])->getJson('/api/merchant/getCardScans');

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonCount(3, 'data')
            ->assertJsonMissingPath('device_info');

        $expectedNested = $expectedDeviceInfo[0];
        unset($expectedNested['session_id']);

        $byScan = collect($response->json('data'))->keyBy('scan_id');
        $this->assertEquals($expectedNested, $byScan->get('scan_1')['device_info']);
        $this->assertEquals($expectedNested, $byScan->get('scan_2')['device_info']);
        $this->assertNull($byScan->get('scan_3')['device_info']);

        Http::assertSent(function (ClientRequest $request) {
            if ($request->url() !== 'http://auth.local/api/internal/device-infos') {
                return false;
            }
            $data = $request->data();
            sort($data['session_ids']);
            return $request->hasHeader('X-Internal-Service-Token', 'test-internal-token')
                && $data['merchant_id'] === 'MCH_001'
                && $data['session_ids'] === ['sess_1', 'sess_2'];
        });
    }

    public function test_get_card_scans_returns_empty_device_info_when_auth_service_fails(): void
    {
        Scan::create([
            'user_id' => '42',
            'merchant_id' => 'MCH_001',
            'card_number_masked' => '411111******1111',
            'status' => 'success',
            'scan_id' => 'scan_1',
            'session_id' => 'sess_1',
        ]);

        Http::fake([
            'http://auth.local/api/internal/verify-user*' => Http::response([
                'status' => true,
                'data' => [
                    'id' => 42,
                    'merchant_id' => 'MCH_001',
                    'role' => 'BUSINESS_USER',
                ],
            ], 200),
            'http://auth.local/api/internal/device-infos' => Http::response([
                'status' => false,
                'message' => 'Internal error',
            ], 500),
        ]);

        $response = $this->withHeaders([
            'X-User-ID' => '42',
            'X-Merchant-ID' => 'MCH_001',
            'X-User-Role' => 'BUSINESS_USER',
        ])->getJson('/api/merchant/getCardScans');

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonMissingPath('device_info')
            ->assertJsonPath('data.0.device_info', null);
    }

    public function test_get_card_scans_skips_device_info_call_when_scans_have_no_session_ids(): void
    {
        Scan::create([
            'user_id' => '42',
            'merchant_id' => 'MCH_001',
            'card_number_masked' => '411111******1111',
            'status' => 'success',
            'scan_id' => 'scan_1',
            'session_id' => null,
        ]);

        Http::fake([
            'http://auth.local/api/internal/verify-user*' => Http::response([
                'status' => true,
                'data' => [
                    'id' => 42,
                    'merchant_id' => 'MCH_001',
                    'role' => 'BUSINESS_USER',
                ],
            ], 200),
        ]);

        $response = $this->withHeaders([
            'X-User-ID' => '42',
            'X-Merchant-ID' => 'MCH_001',
            'X-User-Role' => 'BUSINESS_USER',
        ])->getJson('/api/merchant/getCardScans');

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonMissingPath('device_info')
            ->assertJsonPath('data.0.device_info', null);

        Http::assertNotSent(fn (ClientRequest $request) => str_contains($request->url(), '/api/internal/device-infos'));
    }

    public function test_superadmin_scan_detail_attaches_device_info_to_each_scan(): void
    {
        Scan::create([
            'user_id' => '42',
            'merchant_id' => 'MCH_001',
            'card_number_masked' => '411111******1111',
            'status' => 'success',
            'scan_id' => 'sa_scan_1',
            'session_id' => 'sess_1',
        ]);
        Scan::create([
            'user_id' => '42',
            'merchant_id' => 'MCH_001',
            'card_number_masked' => '424242******4242',
            'status' => 'failed',
            'scan_id' => 'sa_scan_2',
            'session_id' => 'sess_2',
        ]);

        $deviceRecord = [
            'session_id' => 'sess_1',
            'device_id' => 'dev_sa_1',
            'device' => [
                'brand' => 'Samsung',
                'bootCount' => 12,
                'model' => 'Galaxy S23',
                'manufacturer' => 'Samsung',
                'release' => '13',
            ],
            'network' => [
                'activeTransport' => ['WIFI', 'VPN'],
                'dns' => ['8.8.8.8'],
                'ipv4' => ['192.168.1.105'],
                'ipv6' => [],
            ],
            'sims' => [
                [
                    'carrierName' => null,
                    'countryIso' => null,
                    'mcc' => '310',
                ],
            ],
            'location' => [
                'latitude' => 37.7749,
                'longitude' => -122.4194,
                'timestamp' => null,
            ],
        ];

        Http::fake([
            'http://auth.local/api/internal/verify-user*' => Http::response([
                'status' => true,
                'data' => [
                    'id' => 1,
                    'merchant_id' => 'ADMIN_001',
                    'role' => 'SUPER_ADMIN',
                ],
            ], 200),
            'http://auth.local/api/internal/device-infos' => Http::response([
                'status' => true,
                'data' => [$deviceRecord],
            ], 200),
        ]);

        $response = $this->withHeaders([
            'X-User-ID' => '1',
            'X-Merchant-ID' => 'ADMIN_001',
            'X-User-Role' => 'SUPER_ADMIN',
        ])->getJson('/api/superadmin/access-all-scans/MCH_001');

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.total_scans', 2)
            ->assertJsonPath('data.total_success', 1)
            ->assertJsonPath('data.total_failure', 1);

        $expectedNested = $deviceRecord;
        unset($expectedNested['session_id']);

        $byScan = collect($response->json('data.scans'))->keyBy('scan_id');
        $this->assertEquals($expectedNested, $byScan->get('sa_scan_1')['device_info']);
        $this->assertNull($byScan->get('sa_scan_2')['device_info']);

        Http::assertSent(function (ClientRequest $request) {
            if ($request->url() !== 'http://auth.local/api/internal/device-infos') {
                return false;
            }
            $data = $request->data();
            sort($data['session_ids']);
            return $request->hasHeader('X-Internal-Service-Token', 'test-internal-token')
                && $data['merchant_id'] === 'MCH_001'
                && $data['session_ids'] === ['sess_1', 'sess_2'];
        });
    }
}
