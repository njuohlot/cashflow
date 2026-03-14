<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\WebhookSecret;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LocationController extends Controller
{
    public function index()
    {
        return redirect()->route('dashboard');
    }

    public function setActive(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'location_id' => ['required', 'integer', 'exists:locations,id'],
        ]);

        $location = Location::query()
            ->where('agency_id', $this->currentAgencyId())
            ->findOrFail((int) $validated['location_id']);

        session(['active_location_id' => $location->id]);

        return back()->with('status', 'Active location updated.');
    }

    public function toggle(Location $location): RedirectResponse
    {
        $this->authorizeLocation($location);

        $location->is_enabled = ! $location->is_enabled;
        $location->save();

        return back()->with('status', 'Location updated.');
    }

    public function rotateWebhookSecret(Location $location): RedirectResponse
    {
        $this->authorizeLocation($location);

        $raw = bin2hex(random_bytes(24));
        $hash = hash('sha256', $raw);

        WebhookSecret::updateOrCreate(
            ['location_id' => $location->id],
            ['secret_hash' => $hash, 'last_rotated_at' => now()]
        );

        return redirect()
            ->route('dashboard', ['location' => $location->location_id])
            ->with('status', 'Webhook secret generated.')
            ->with('webhook_secret_raw', $raw);
    }

    public function markDeployed(Location $location): RedirectResponse
    {
        $this->authorizeLocation($location);

        $location->update([
            'deployed_at' => now(),
        ]);

        return back()->with('success', 'Location marked as deployed.');
    }

    private function currentAgencyId(): int
    {
        $agencyId = (int) (Auth::user()?->agency_id ?: config('services.cashflow.demo_agency_id'));
        abort_unless($agencyId > 0, 500, 'Missing agency id. Set DEMO_AGENCY_ID or attach agency_id to the user.');

        return $agencyId;
    }

    private function authorizeLocation(Location $location): void
    {
        abort_unless((int) $location->agency_id === $this->currentAgencyId(), 403);
    }
}
