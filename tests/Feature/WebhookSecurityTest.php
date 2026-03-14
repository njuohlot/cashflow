<?php

use App\Models\Agency;
use App\Models\Location;
use App\Models\WebhookSecret;
use Illuminate\Support\Facades\URL;

test('webhook secret header is required when a secret is configured', function () {
    $agency = Agency::create([
        'name' => 'Agency One',
    ]);

    $location = Location::create([
        'agency_id' => $agency->id,
        'location_id' => 'loc-secret',
        'name' => 'Secure Location',
        'access_token' => 'token',
        'is_enabled' => true,
    ]);

    WebhookSecret::create([
        'location_id' => $location->id,
        'secret_hash' => hash('sha256', 'super-secret'),
        'last_rotated_at' => now(),
    ]);

    $relative = URL::signedRoute('webhooks.projected-payments', [
        'location' => $location->location_id,
    ], absolute: false);

    $response = $this->postJson('https://webhook-host.test' . $relative, [
        'opportunityId' => 'opp-123',
        'status' => 'won',
    ]);

    $response->assertUnauthorized();
});
