<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GhlOAuthController extends Controller
{
    public function connect()
    {
        $installUrl = config('services.ghl.install_url');
        abort_unless($installUrl, 500, 'Missing GHL_INSTALL_URL');

        return redirect()->away($installUrl);
    }

    public function callback(Request $request)
    {
        $code = (string) $request->query('code', '');
        abort_unless($code !== '', 400, 'Missing OAuth code');

        $agencyId = $this->resolveAgencyId();
        $base = rtrim((string) config('services.ghl.base_url', 'https://services.leadconnectorhq.com'), '/');

        $resp = Http::asForm()
            ->acceptJson()
            ->post($base . '/oauth/token', [
                'client_id' => config('services.ghl.client_id'),
                'client_secret' => config('services.ghl.client_secret'),
                'grant_type' => 'authorization_code',
                'code' => $code,
                'user_type' => 'Location',
                'redirect_uri' => config('services.ghl.redirect_uri'),
            ]);

        if (! $resp->successful()) {
            abort(500, 'Token exchange failed: ' . $resp->status() . ' ' . $resp->body());
        }

        $data = $resp->json();

        $accessToken = (string) ($data['access_token'] ?? '');
        $refreshToken = (string) ($data['refresh_token'] ?? '');
        $locationId = (string) ($data['locationId'] ?? '');

        abort_unless($accessToken !== '', 500, 'OAuth token response missing access_token.');
        abort_unless($locationId !== '', 500, 'OAuth token response missing locationId.');

        $expiresAt = isset($data['expires_in'])
            ? Carbon::now()->addSeconds((int) $data['expires_in'])
            : null;

        $details = $this->fetchLocationDetails($accessToken, $locationId);

        Location::updateOrCreate(
            [
                'agency_id' => $agencyId,
                'location_id' => $locationId,
            ],
            [
                'name' => $details['name'] ?? null,
                'timezone' => $details['timezone'] ?? null,
                'access_token' => $accessToken,
                'refresh_token' => $refreshToken ?: null,
                'expires_at' => $expiresAt,
                'is_enabled' => true,
            ]
        );

        return redirect()
            ->route('locations.index')
            ->with('status', "Location connected ({$locationId}). You can connect another location anytime.");
    }

    public function disconnect(Request $request)
    {
        $agencyId = $this->resolveAgencyId();

        Location::where('agency_id', $agencyId)->delete();

        $request->session()->forget('active_location_id');

        return redirect()
            ->route('dashboard')
            ->with('status', 'Disconnected. All locations and tokens were removed.');
    }

    private function resolveAgencyId(): int
    {
        $user = auth()->user();
        abort_unless($user, 401);

        if ($user->agency_id) {
            return (int) $user->agency_id;
        }

        $demoAgencyId = (int) config('services.cashflow.demo_agency_id');
        if ($demoAgencyId > 0) {
            $agency = Agency::unguarded(function () use ($demoAgencyId) {
                return Agency::updateOrCreate(
                    ['id' => $demoAgencyId],
                    [
                        'name' => config('app.name', 'Cashflow') . ' Demo Agency',
                        'status' => 'active',
                    ]
                );
            });

            $user->forceFill(['agency_id' => $agency->id])->save();

            return (int) $agency->id;
        }

        $agency = Agency::create([
            'name' => trim((string) $user->name) !== '' ? trim((string) $user->name) . ' Agency' : 'Agency',
        ]);

        $user->forceFill(['agency_id' => $agency->id])->save();

        return (int) $agency->id;
    }

    private function fetchLocationDetails(string $accessToken, string $locationId): array
    {
        $base = rtrim((string) config('services.ghl.base_url', 'https://services.leadconnectorhq.com'), '/');

        try {
            $resp = Http::withToken($accessToken)
                ->acceptJson()
                ->withHeaders([
                    'Version' => '2021-07-28',
                    'LocationId' => $locationId,
                ])
                ->get($base . '/locations/' . urlencode($locationId));
        } catch (\Throwable $e) {
            Log::warning('Location details fetch failed', [
                'locationId' => $locationId,
                'message' => $e->getMessage(),
            ]);

            return [];
        }

        if (! $resp->successful()) {
            Log::warning('Location details fetch failed', [
                'http' => $resp->status(),
                'body' => $resp->body(),
                'locationId' => $locationId,
            ]);

            return [];
        }

        $json = $resp->json();
        $location = $json['location'] ?? $json['data'] ?? $json ?? [];

        return [
            'name' => $location['name'] ?? $location['businessName'] ?? $location['companyName'] ?? null,
            'timezone' => $location['timezone'] ?? $location['timeZone'] ?? null,
        ];
    }
}
