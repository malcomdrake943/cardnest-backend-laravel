<?php

namespace App\Services;

use App\Support\FeatureSwitchRegistry;
use Illuminate\Http\Request;
use InvalidArgumentException;

class FeatureSwitchService
{
    public const ALLOWED_STATUS_CODES = [503, 404, 204, 410];
    private const MAX_HISTORY = 20;

    protected function storagePath(): string
    {
        return (string) config('control_panel.storage_path', storage_path('app/feature_switches.json'));
    }

    protected function defaultState(): array
    {
        $endpoints = [];
        foreach (FeatureSwitchRegistry::allEndpointKeys() as $key) {
            $endpoints[$key] = true;
        }

        $defaultStatus = (int) config('control_panel.default_disabled_status', 503);
        if (!in_array($defaultStatus, self::ALLOWED_STATUS_CODES, true)) {
            $defaultStatus = 503;
        }

        return [
            'master_enabled' => true,
            'disabled_status_code' => $defaultStatus,
            'updated_at' => null,
            'endpoints' => $endpoints,
            'history' => [],
        ];
    }

    /**
     * Normalize any loaded state array against the current registry.
     */
    protected function normalizeState(array $raw): array
    {
        $defaults = $this->defaultState();

        $masterEnabled = array_key_exists('master_enabled', $raw)
            ? (bool) $raw['master_enabled']
            : $defaults['master_enabled'];

        $statusCode = isset($raw['disabled_status_code']) ? (int) $raw['disabled_status_code'] : $defaults['disabled_status_code'];
        if (!in_array($statusCode, self::ALLOWED_STATUS_CODES, true)) {
            $statusCode = $defaults['disabled_status_code'];
        }

        $rawEndpoints = is_array($raw['endpoints'] ?? null) ? $raw['endpoints'] : [];
        $endpoints = [];
        foreach (FeatureSwitchRegistry::allEndpointKeys() as $key) {
            $endpoints[$key] = array_key_exists($key, $rawEndpoints)
                ? (bool) $rawEndpoints[$key]
                : true;
        }

        $history = is_array($raw['history'] ?? null) ? array_values(array_slice($raw['history'], 0, self::MAX_HISTORY)) : [];

        return [
            'master_enabled' => $masterEnabled,
            'disabled_status_code' => $statusCode,
            'updated_at' => is_string($raw['updated_at'] ?? null) ? $raw['updated_at'] : null,
            'endpoints' => $endpoints,
            'history' => $history,
        ];
    }

    /**
     * Read current toggle state from the local JSON file.
     * Defaults to all ON if missing or unreadable.
     */
    public function getState(): array
    {
        $path = $this->storagePath();

        if (!is_file($path) || !is_readable($path)) {
            return $this->defaultState();
        }

        $fp = @fopen($path, 'rb');
        if ($fp === false) {
            return $this->defaultState();
        }

        try {
            @flock($fp, LOCK_SH);
            $contents = stream_get_contents($fp);
        } finally {
            @flock($fp, LOCK_UN);
            fclose($fp);
        }

        if ($contents === false || trim($contents) === '') {
            return $this->defaultState();
        }

        $decoded = json_decode($contents, true);
        if (!is_array($decoded)) {
            return $this->defaultState();
        }

        return $this->normalizeState($decoded);
    }

    /**
     * Lock-safe atomic read-modify-write against the JSON file.
     */
    protected function mutateState(callable $mutator): array
    {
        $path = $this->storagePath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $fp = fopen($path, 'c+');
        if ($fp === false) {
            throw new \RuntimeException("Unable to open feature switch storage file: {$path}");
        }

        try {
            if (!flock($fp, LOCK_EX)) {
                throw new \RuntimeException("Unable to acquire lock on feature switch storage file: {$path}");
            }

            rewind($fp);
            $contents = stream_get_contents($fp);
            $decoded = ($contents !== false && trim($contents) !== '') ? json_decode($contents, true) : [];
            $state = $this->normalizeState(is_array($decoded) ? $decoded : []);

            $state = $mutator($state);
            $state['updated_at'] = gmdate('Y-m-d\TH:i:s\Z');
            $state = $this->normalizeState($state);
            $state['updated_at'] = gmdate('Y-m-d\TH:i:s\Z');

            $encoded = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, $encoded);
            fflush($fp);

            return $state;
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    protected function pushHistory(array &$state, string $action, string $target, ?bool $enabled = null): void
    {
        $entry = [
            'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
            'action' => $action,
            'target' => $target,
            'enabled' => $enabled,
        ];

        $history = is_array($state['history'] ?? null) ? $state['history'] : [];
        array_unshift($history, $entry);
        $state['history'] = array_slice($history, 0, self::MAX_HISTORY);
    }

    public function isRequestEnabled(Request $request): bool
    {
        $state = $this->getState();

        if (!$state['master_enabled']) {
            return false;
        }

        $match = FeatureSwitchRegistry::matchRequest($request);
        if ($match === null) {
            return true;
        }

        return (bool) ($state['endpoints'][$match['endpoint']] ?? true);
    }

    public function getDisabledStatusCode(): int
    {
        $state = $this->getState();
        $code = (int) ($state['disabled_status_code'] ?? 503);

        return in_array($code, self::ALLOWED_STATUS_CODES, true) ? $code : 503;
    }

    public function setEndpoint(string $endpointKey, bool $enabled): array
    {
        $labels = FeatureSwitchRegistry::endpointLabels();
        if (!array_key_exists($endpointKey, $labels)) {
            throw new InvalidArgumentException("Unknown endpoint key: {$endpointKey}");
        }

        return $this->mutateState(function (array $state) use ($endpointKey, $enabled, $labels) {
            $state['endpoints'][$endpointKey] = $enabled;
            $this->pushHistory($state, 'endpoint', $labels[$endpointKey] . " ({$endpointKey})", $enabled);
            return $state;
        });
    }

    public function setGroup(string $groupKey, bool $enabled): array
    {
        $endpointKeys = FeatureSwitchRegistry::endpointKeysForGroup($groupKey);
        if (empty($endpointKeys)) {
            throw new InvalidArgumentException("Unknown group key: {$groupKey}");
        }

        $groupLabels = FeatureSwitchRegistry::groupLabels();

        return $this->mutateState(function (array $state) use ($groupKey, $endpointKeys, $enabled, $groupLabels) {
            foreach ($endpointKeys as $key) {
                $state['endpoints'][$key] = $enabled;
            }
            $this->pushHistory($state, 'group', $groupLabels[$groupKey] ?? $groupKey, $enabled);
            return $state;
        });
    }

    public function setMaster(bool $enabled): array
    {
        return $this->mutateState(function (array $state) use ($enabled) {
            $state['master_enabled'] = $enabled;
            $this->pushHistory($state, 'master', 'Master Traffic Switch', $enabled);
            return $state;
        });
    }

    public function setAllEndpoints(bool $enabled): array
    {
        return $this->mutateState(function (array $state) use ($enabled) {
            foreach (FeatureSwitchRegistry::allEndpointKeys() as $key) {
                $state['endpoints'][$key] = $enabled;
            }
            if ($enabled) {
                $state['master_enabled'] = true;
            }
            $this->pushHistory($state, 'bulk', 'All Endpoints', $enabled);
            return $state;
        });
    }

    public function setDisabledStatusCode(int $statusCode): array
    {
        if (!in_array($statusCode, self::ALLOWED_STATUS_CODES, true)) {
            throw new InvalidArgumentException("Unsupported disabled status code: {$statusCode}");
        }

        return $this->mutateState(function (array $state) use ($statusCode) {
            $state['disabled_status_code'] = $statusCode;
            $this->pushHistory($state, 'setting', "Disabled HTTP Status -> {$statusCode}", null);
            return $state;
        });
    }

    /**
     * Build enriched view/API payload with group ratios, overall KPIs, and history.
     */
    public function getStructuredViewData(): array
    {
        $state = $this->getState();
        $groups = [];
        $totalEndpoints = 0;
        $activeEndpoints = 0;

        foreach (FeatureSwitchRegistry::groups() as $group) {
            $groupEndpoints = [];
            $groupActive = 0;
            $groupTotal = count($group['endpoints']);

            foreach ($group['endpoints'] as $endpoint) {
                $isEnabled = (bool) ($state['endpoints'][$endpoint['key']] ?? true);
                if ($isEnabled) {
                    $groupActive++;
                }

                $groupEndpoints[] = [
                    'key' => $endpoint['key'],
                    'label' => $endpoint['label'],
                    'method' => $endpoint['method'],
                    'route' => $endpoint['route'],
                    'enabled' => $isEnabled,
                ];
            }

            $totalEndpoints += $groupTotal;
            $activeEndpoints += $groupActive;

            $status = 'partial';
            if ($groupActive === $groupTotal) {
                $status = 'on';
            } elseif ($groupActive === 0) {
                $status = 'off';
            }

            $groups[] = [
                'key' => $group['key'],
                'label' => $group['label'],
                'description' => $group['description'],
                'service' => $group['service'],
                'active_count' => $groupActive,
                'total_count' => $groupTotal,
                'status' => $status,
                'endpoints' => $groupEndpoints,
            ];
        }

        return [
            'master_enabled' => (bool) $state['master_enabled'],
            'disabled_status_code' => (int) $state['disabled_status_code'],
            'allowed_status_codes' => self::ALLOWED_STATUS_CODES,
            'updated_at' => $state['updated_at'],
            'summary' => [
                'total_endpoints' => $totalEndpoints,
                'active_endpoints' => $activeEndpoints,
                'disabled_endpoints' => $totalEndpoints - $activeEndpoints,
                'total_groups' => count($groups),
            ],
            'groups' => $groups,
            'history' => $state['history'],
        ];
    }
}
