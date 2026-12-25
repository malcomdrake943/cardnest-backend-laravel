<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DeviceInfoEnricher
{
    /**
     * Batch-fetch device_info records from Auth Service and attach each matched
     * record directly onto its corresponding scan model (keyed by session_id).
     */
    public static function attachToScans(Collection $scans, ?string $merchantId): void
    {
        $sessionIds = $scans->pluck('session_id')
            ->filter(fn ($id) => is_string($id) && trim($id) !== '')
            ->unique()
            ->values()
            ->all();

        $deviceInfo = [];
        if (!empty($sessionIds)) {
            try {
                $authBaseUrl = rtrim((string) (config('services.internal.auth') ?: 'http://localhost:8001'), '/');
                $response = Http::withHeaders([
                    'X-Internal-Service-Token' => config('services.internal.token'),
                    'Accept' => 'application/json',
                ])->timeout(5)->post($authBaseUrl . '/api/internal/device-infos', [
                    'merchant_id' => $merchantId,
                    'session_ids' => $sessionIds,
                ]);

                if ($response->successful()) {
                    $deviceInfo = $response->json('data', []) ?? [];
                } else {
                    Log::warning('Auth Service device-infos returned HTTP ' . $response->status() . ': ' . $response->body());
                }
            } catch (\Exception $e) {
                Log::warning('Failed to fetch device_info from Auth Service: ' . $e->getMessage());
            }
        }

        $deviceInfoBySession = collect($deviceInfo)
            ->filter(fn ($item) => is_array($item) && !empty($item['session_id']))
            ->keyBy('session_id');

        $scans->each(function ($item) use ($deviceInfoBySession) {
            $matched = $item->session_id ? $deviceInfoBySession->get($item->session_id) : null;
            if (is_array($matched)) {
                unset($matched['session_id']);
            }
            $item->setAttribute('device_info', $matched);
        });
    }
}
