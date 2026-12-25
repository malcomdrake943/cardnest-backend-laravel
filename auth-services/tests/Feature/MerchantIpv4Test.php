<?php

namespace Tests\Feature;

use App\Models\MerchantBlockedIp;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MerchantIpv4Test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('merchant_blocked_ips');
        $migration = require database_path('migrations/2026_10_01_084241_create_merchant_blocked_ips_table.php');
        $migration->up();
    }

    public function test_save_ipv4_address_creates_and_deduplicates_record(): void
    {
        $create = $this->postJson('/api/merchant/blocked-ips', [
            'merchant_id' => 'MCH_001',
            'ipv4' => '192.168.1.10',
            'reason' => 'Suspicious activity',
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'IPv4 address saved successfully')
            ->assertJsonPath('data.merchant_id', 'MCH_001')
            ->assertJsonPath('data.ipv4', '192.168.1.10')
            ->assertJsonPath('data.ip_address', '192.168.1.10')
            ->assertJsonPath('data.reason', 'Suspicious activity');

        $this->assertDatabaseCount('merchant_blocked_ips', 1);

        // Re-posting same merchant_id + ipv4 returns 200 without duplicating
        $dup = $this->postJson('/api/merchant/blocked-ips', [
            'merchant_id' => 'MCH_001',
            'ipv4' => '192.168.1.10',
            'reason' => 'Updated reason',
        ]);

        $dup->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'IPv4 address already exists for this merchant')
            ->assertJsonPath('data.reason', 'Updated reason');

        $this->assertDatabaseCount('merchant_blocked_ips', 1);

        // IPv6, malformed IPv4, and missing merchant_id fail with 422
        $this->postJson('/api/merchant/blocked-ips', [
            'merchant_id' => 'MCH_001',
            'ipv4' => '2001:db8::1',
        ])->assertStatus(422);

        $this->postJson('/api/merchant/blocked-ips', [
            'merchant_id' => 'MCH_001',
            'ipv4' => '999.999.1.1',
        ])->assertStatus(422);

        $this->postJson('/api/merchant/blocked-ips', [
            'ipv4' => '10.0.0.1',
        ])->assertStatus(422);
    }

    public function test_get_all_ipv4_addresses_for_merchant(): void
    {
        MerchantBlockedIp::create(['merchant_id' => 'MCH_001', 'ip_address' => '192.168.1.10', 'reason' => 'Rule 1']);
        MerchantBlockedIp::create(['merchant_id' => 'MCH_001', 'ip_address' => '10.0.0.5', 'reason' => 'Rule 2']);
        MerchantBlockedIp::create(['merchant_id' => 'MCH_002', 'ip_address' => '172.16.0.9', 'reason' => 'Other']);

        $response = $this->getJson('/api/merchant/blocked-ips?merchant_id=MCH_001');

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('count', 2)
            ->assertJsonCount(2, 'data');

        $ips = collect($response->json('data'))->pluck('ipv4')->sort()->values()->all();
        $this->assertSame(['10.0.0.5', '192.168.1.10'], $ips);
    }

    public function test_get_single_ipv4_address_with_optional_query_param(): void
    {
        MerchantBlockedIp::create(['merchant_id' => 'MCH_001', 'ip_address' => '192.168.1.10', 'reason' => 'Flagged']);
        MerchantBlockedIp::create(['merchant_id' => 'MCH_001', 'ip_address' => '10.0.0.5', 'reason' => 'Other']);

        $found = $this->getJson('/api/merchant/blocked-ips?merchant_id=MCH_001&ipv4=192.168.1.10');
        $found->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.merchant_id', 'MCH_001')
            ->assertJsonPath('data.ipv4', '192.168.1.10')
            ->assertJsonPath('data.reason', 'Flagged');

        $missing = $this->getJson('/api/merchant/blocked-ips?merchant_id=MCH_001&ipv4=203.0.113.5');
        $missing->assertStatus(404)
            ->assertJsonPath('status', false)
            ->assertJsonPath('data', null);

        $invalid = $this->getJson('/api/merchant/blocked-ips?merchant_id=MCH_001&ipv4=not-an-ip');
        $invalid->assertStatus(422);
    }

    public function test_header_fallback_and_ip_address_alias_work(): void
    {
        $create = $this->withHeader('X-Merchant-ID', 'MCH_HDR')
            ->postJson('/api/merchant/blocked-ips', [
                'ip_address' => '198.51.100.42',
            ]);

        $create->assertStatus(201)
            ->assertJsonPath('data.merchant_id', 'MCH_HDR')
            ->assertJsonPath('data.ipv4', '198.51.100.42');

        $get = $this->withHeader('X-Merchant-ID', 'MCH_HDR')
            ->getJson('/api/merchant/blocked-ips?ip_address=198.51.100.42');

        $get->assertStatus(200)
            ->assertJsonPath('data.merchant_id', 'MCH_HDR')
            ->assertJsonPath('data.ipv4', '198.51.100.42');
    }
}
