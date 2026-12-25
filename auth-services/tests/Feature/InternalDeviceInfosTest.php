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
}
