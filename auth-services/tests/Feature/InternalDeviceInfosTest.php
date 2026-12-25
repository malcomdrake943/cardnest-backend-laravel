<?php

namespace Tests\Feature;

use App\Models\DeviceInfo;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InternalDeviceInfosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.internal.token' => 'test-internal-token']);

        Schema::dropIfExists('device_infos');
        $migration = require database_path('migrations/2026_09_22_085710_create_device_infos_table.php');
        $migration->up();
    }

    public function test_unauthorized_internal_request_returns_401(): void
    {
        $this->postJson('/api/internal/device-infos', [
            'merchant_id' => 'MCH_001',
            'session_ids' => ['sess_1'],
        ])->assertStatus(401);

        $this->withHeader('X-Internal-Service-Token', 'wrong-token')
            ->postJson('/api/internal/device-infos', [
                'merchant_id' => 'MCH_001',
                'session_ids' => ['sess_1'],
            ])->assertStatus(401);
    }

    public function test_returns_filtered_deduplicated_and_formatted_device_infos(): void
    {
        // Older record for sess_1 (should be ignored in favor of latest)
        DeviceInfo::create([
            'device_id' => 'dev_old',
            'merchant_id' => 'MCH_001',
            'session_id' => 'sess_1',
            'device' => ['brand' => 'OldBrand'],
            'network' => [],
            'sims' => [],
            'location' => [],
        ]);

        // Newer record for sess_1 using activeTransports and mccmmc fallback
        DeviceInfo::create([
            'device_id' => 'dev_1',
            'merchant_id' => 'MCH_001',
            'session_id' => 'sess_1',
            'device' => [
                'brand' => 'Samsung',
                'bootCount' => 14,
                'model' => 'SM-S928B',
                'manufacturer' => 'samsung',
                'release' => '14',
                'extraField' => 'ignored',
            ],
            'network' => [
                'activeTransports' => ['WIFI'],
                'dns' => ['8.8.8.8'],
                'ipv4' => ['192.168.1.10'],
                'ipv6' => ['fe80::1'],
            ],
            'sims' => [
                [
                    'carrierName' => 'T-Mobile',
                    'countryIso' => 'us',
                    'mccmmc' => '310260',
                ],
            ],
            'location' => [
                'latitude' => 37.7749,
                'longitude' => -122.4194,
                'timestamp' => '2026-12-25T09:00:00Z',
            ],
        ]);

        // Record for sess_2 using activeTransport, carrierName, explicit mcc
        DeviceInfo::create([
            'device_id' => 'dev_2',
            'merchant_id' => 'MCH_001',
            'session_id' => 'sess_2',
            'device' => [
                'brand' => 'Google',
                'bootCount' => 5,
                'model' => 'Pixel 9',
                'manufacturer' => 'Google',
                'release' => '15',
            ],
            'network' => [
                'activeTransport' => ['CELLULAR'],
                'dns' => ['1.1.1.1'],
                'ipv4' => ['10.0.0.2'],
                'ipv6' => [],
            ],
            'sims' => [
                [
                    'carrierName' => 'Jazz',
                    'countryIso' => 'pk',
                    'mcc' => '410',
                ],
            ],
            'location' => [
                'latitude' => 31.5204,
                'longitude' => 74.3587,
                'timestamp' => 1766653200000,
            ],
        ]);

        // Record for another merchant (must not leak)
        DeviceInfo::create([
            'device_id' => 'dev_other',
            'merchant_id' => 'MCH_999',
            'session_id' => 'sess_1',
        ]);

        // Unrequested session_id for same merchant (must not be included)
        DeviceInfo::create([
            'device_id' => 'dev_unrequested',
            'merchant_id' => 'MCH_001',
            'session_id' => 'sess_other',
        ]);

        $response = $this->withHeader('X-Internal-Service-Token', 'test-internal-token')
            ->postJson('/api/internal/device-infos', [
                'merchant_id' => 'MCH_001',
                'session_ids' => ['sess_1', 'sess_2', 'sess_1', ''],
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonCount(2, 'data');

        $bySession = collect($response->json('data'))->keyBy('session_id');

        $this->assertEquals([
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
        ], $bySession->get('sess_1'));

        $this->assertEquals([
            'session_id' => 'sess_2',
            'device_id' => 'dev_2',
            'device' => [
                'brand' => 'Google',
                'bootCount' => 5,
                'model' => 'Pixel 9',
                'manufacturer' => 'Google',
                'release' => '15',
            ],
            'network' => [
                'activeTransport' => ['CELLULAR'],
                'dns' => ['1.1.1.1'],
                'ipv4' => ['10.0.0.2'],
                'ipv6' => [],
            ],
            'sims' => [
                [
                    'carrierName' => 'Jazz',
                    'countryIso' => 'pk',
                    'mcc' => '410',
                ],
            ],
            'location' => [
                'latitude' => 31.5204,
                'longitude' => 74.3587,
                'timestamp' => 1766653200000,
            ],
        ], $bySession->get('sess_2'));
    }

    public function test_empty_session_ids_returns_empty_array(): void
    {
        $this->withHeader('X-Internal-Service-Token', 'test-internal-token')
            ->postJson('/api/internal/device-infos', [
                'merchant_id' => 'MCH_001',
                'session_ids' => [],
            ])
            ->assertStatus(200)
            ->assertJson([
                'status' => true,
                'data' => [],
            ]);
    }

    public function test_matches_device_info_by_session_id_even_when_merchant_id_differs(): void
    {
        DeviceInfo::create([
            'device_id' => '550e8400-e29b-41d4-a716-446655440000',
            'merchant_id' => 'mer000150',
            'session_id' => 'session_1798096928438',
            'device' => [
                'brand' => 'Samsung',
                'model' => 'Galaxy S23',
                'device' => 'coral',
                'sdkInt' => 33,
                'buildId' => 'QQ3A.200805.001',
                'product' => 'coral',
                'release' => '13',
                'bootCount' => 12,
                'manufacturer' => 'Samsung',
                'securityPatch' => '2023-08-01',
                'buildFingerprint' => 'samsung/coral/coral:10/QQ3A.200805.001/6578210:user/release-keys',
            ],
            'network' => [
                'dns' => ['8.8.8.8', '8.8.4.4'],
                'ipv4' => ['192.168.1.105'],
                'ipv6' => ['2001:0db8:85a3:0000:0000:8a2e:0370:7334'],
                'activeTransports' => ['WIFI', 'VPN'],
            ],
            'sims' => [
                [
                    'sim' => 'READY',
                    'mccmmc' => '310410',
                    'simType' => 'LTE',
                    'carrierId' => 143,
                    'subscriptionId' => 1,
                ],
            ],
            'location' => [
                'lat' => 37.7749,
                'lng' => -122.4194,
            ],
        ]);

        // When both different-merchant (newer) and same-merchant (older) exist, same-merchant wins.
        DeviceInfo::create([
            'device_id' => 'dev_same_merchant',
            'merchant_id' => 'G5536942984B2978',
            'session_id' => 'session_priority',
            'device' => ['brand' => 'PriorityBrand'],
            'network' => [],
            'sims' => [],
            'location' => [],
        ]);
        DeviceInfo::create([
            'device_id' => 'dev_other_merchant_newer',
            'merchant_id' => 'mer999',
            'session_id' => 'session_priority',
            'device' => ['brand' => 'OtherBrand'],
            'network' => [],
            'sims' => [],
            'location' => [],
        ]);

        $response = $this->withHeader('X-Internal-Service-Token', 'test-internal-token')
            ->postJson('/api/internal/device-infos', [
                'merchant_id' => 'G5536942984B2978',
                'session_ids' => ['session_1798096928438', 'session_priority'],
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonCount(2, 'data');

        $bySession = collect($response->json('data'))->keyBy('session_id');

        $this->assertEquals([
            'session_id' => 'session_1798096928438',
            'device_id' => '550e8400-e29b-41d4-a716-446655440000',
            'device' => [
                'brand' => 'Samsung',
                'bootCount' => 12,
                'model' => 'Galaxy S23',
                'manufacturer' => 'Samsung',
                'release' => '13',
            ],
            'network' => [
                'activeTransport' => ['WIFI', 'VPN'],
                'dns' => ['8.8.8.8', '8.8.4.4'],
                'ipv4' => ['192.168.1.105'],
                'ipv6' => ['2001:0db8:85a3:0000:0000:8a2e:0370:7334'],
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
        ], $bySession->get('session_1798096928438'));

        $this->assertSame('dev_same_merchant', $bySession->get('session_priority')['device_id']);
        $this->assertSame('PriorityBrand', $bySession->get('session_priority')['device']['brand']);
    }
}
