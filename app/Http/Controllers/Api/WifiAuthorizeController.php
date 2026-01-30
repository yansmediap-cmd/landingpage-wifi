<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WifiLog;
use App\Models\WifiSession;
use App\Services\RouterService;
use Illuminate\Http\Request;

class WifiAuthorizeController extends Controller
{
    public function __invoke(Request $request, RouterService $routerService)
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'ip' => ['required', 'ip'],
            'mac' => ['required', 'string', 'max:32', 'regex:/^([0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2}$/'],
            'ap' => ['required', 'string', 'max:100'],
            'campaign' => ['required', 'string', 'max:100'],
        ]);

        $macAddress = $this->normalizeMac($validated['mac']);
        $ipAddress = $validated['ip'];
        $accessMinutes = (int) config('services.router.access_duration_minutes', 60);
        $accessSeconds = max(60, $accessMinutes * 60);

        $activeSession = WifiSession::query()
            ->where('mac_address', $macAddress)
            ->where(function ($query) {
                $query->whereNull('expired_at')
                    ->orWhere('expired_at', '>', now());
            })
            ->latest('started_at')
            ->first();

        if ($activeSession) {
            WifiLog::create([
                'mac_address' => $macAddress,
                'action' => 'already_active',
                'description' => 'Device already authorized.',
            ]);

            return response()->json(['status' => 'success']);
        }

        $session = WifiSession::create([
            'username' => trim($validated['username']),
            'phone' => trim($validated['phone']),
            'mac_address' => $macAddress,
            'ip_address' => $ipAddress,
            'ap_name' => $validated['ap'],
            'campaign' => $validated['campaign'],
            'started_at' => now(),
            'expired_at' => now()->addSeconds($accessSeconds),
        ]);

        try {
            $authorized = $routerService->authorizeDevice($macAddress, $accessSeconds);

            if (!$authorized) {
                throw new \RuntimeException('Router did not authorize device.');
            }
        } catch (\Throwable $exception) {
            $session->update(['expired_at' => now()]);

            WifiLog::create([
                'mac_address' => $macAddress,
                'action' => 'router_error',
                'description' => $exception->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengaktifkan internet',
            ], 500);
        }

        WifiLog::create([
            'mac_address' => $macAddress,
            'action' => 'authorize',
            'description' => 'Authorized via router.',
        ]);

        return response()->json(['status' => 'success']);
    }

    protected function normalizeMac(string $macAddress): string
    {
        return strtoupper(str_replace('-', ':', $macAddress));
    }
}
