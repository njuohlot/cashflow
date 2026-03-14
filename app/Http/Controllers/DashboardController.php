<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class DashboardController extends Controller
{
    public function show(Request $request)
    {
        $agencyId = (int) (auth()->user()?->agency_id ?: config('services.cashflow.demo_agency_id'));
        abort_unless($agencyId > 0, 500, 'Missing agency id. Set DEMO_AGENCY_ID or attach agency_id to the user.');

        $locations = Location::query()
            ->where('agency_id', $agencyId)
            ->orderBy('name')
            ->get();

        $selectedLocationId = trim((string) $request->query('location', ''));
        $selectedLocation = $selectedLocationId !== ''
            ? $locations->firstWhere('location_id', $selectedLocationId)
            : null;

        if (! $selectedLocation) {
            $selectedLocation = $locations->first();
        }

        $appUrl = null;
        $publicUrl = null;
        $webhookUrl = null;
        $hasWebhookSecret = false;

        if ($selectedLocation) {
            $appUrl = $this->signedUrl('app.cashflow', ['location' => $selectedLocation->location_id]);
            $publicUrl = $this->signedUrl('public.dashboard', ['location' => $selectedLocation->location_id]);
            $webhookUrl = $this->signedUrl('webhooks.projected-payments', ['location' => $selectedLocation->location_id]);
            $hasWebhookSecret = $selectedLocation->webhookSecret()->exists();
        }

        return view('dashboard', [
            'connectedCount' => $locations->whereNotNull('access_token')->count(),
            'locations' => $locations,
            'selectedLocation' => $selectedLocation,
            'appUrl' => $appUrl,
            'publicUrl' => $publicUrl,
            'webhookUrl' => $webhookUrl,
            'snapshotUrl' => config('services.ghl.snapshot_url'),
            'hasWebhookSecret' => $hasWebhookSecret,
        ]);
    }

    private function signedUrl(string $route, array $parameters): string
    {
        $relative = URL::signedRoute($route, $parameters, expiration: null, absolute: false);

        return url($relative);
    }
}
