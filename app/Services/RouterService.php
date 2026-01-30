<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class RouterService
{
    public function authorizeDevice(string $macAddress, int $durationSeconds): bool
    {
        if (!config('services.router.enabled', false)) {
            return true;
        }

        $driver = config('services.router.driver', 'mikrotik');

        return match ($driver) {
            'mikrotik' => $this->authorizeMikrotik($macAddress, $durationSeconds),
            'unifi' => $this->authorizeUnifi($macAddress, $durationSeconds),
            default => throw new RuntimeException('Unsupported router driver.'),
        };
    }

    protected function authorizeMikrotik(string $macAddress, int $durationSeconds): bool
    {
        $host = config('services.router.host');
        $user = config('services.router.username');
        $pass = config('services.router.password');

        if (!$host || !$user || !$pass) {
            throw new RuntimeException('Router credentials are not configured.');
        }

        $limitUptime = $this->formatMikrotikDuration($durationSeconds);

        // Pseudo (RouterOS API) - replace with your client library implementation:
        // $client = new \RouterOS\Client([
        //     'host' => $host,
        //     'user' => $user,
        //     'pass' => $pass,
        //     'timeout' => config('services.router.timeout', 5),
        // ]);
        // $query = (new \RouterOS\Query('/ip/hotspot/ip-binding/add'))
        //     ->equal('mac-address', $macAddress)
        //     ->equal('type', 'bypassed')
        //     ->equal('comment', 'CAPTIVE-PORTAL')
        //     ->equal('timeout', $limitUptime);
        // $client->query($query)->read();

        return true;
    }

    protected function authorizeUnifi(string $macAddress, int $durationSeconds): bool
    {
        $baseUrl = config('services.router.base_url');
        $apiKey = config('services.router.api_key');

        if (!$baseUrl || !$apiKey) {
            throw new RuntimeException('UniFi credentials are not configured.');
        }

        $response = Http::withToken($apiKey)
            ->timeout(config('services.router.timeout', 5))
            ->post(rtrim($baseUrl, '/').'/api/s/default/cmd/stamgr', [
                'cmd' => 'authorize-guest',
                'mac' => $macAddress,
                'minutes' => max(1, (int) ceil($durationSeconds / 60)),
            ]);

        if (!$response->successful()) {
            throw new RuntimeException('UniFi API returned an error.');
        }

        return true;
    }

    protected function formatMikrotikDuration(int $durationSeconds): string
    {
        if ($durationSeconds < 60) {
            return $durationSeconds.'s';
        }

        $minutes = (int) ceil($durationSeconds / 60);

        return $minutes.'m';
    }
}
