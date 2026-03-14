<?php

use App\Models\Agency;
use App\Models\Location;
use App\Services\Ghl\GhlClient;
use Mockery\MockInterface;
use Illuminate\Support\Facades\URL;

test('public dashboard signed link stays valid with extra query params and a different host', function () {
    $agency = Agency::create([
        'name' => 'Agency One',
    ]);

    $location = Location::create([
        'agency_id' => $agency->id,
        'location_id' => 'loc-public',
        'name' => 'Public Location',
        'access_token' => 'token',
        'is_enabled' => true,
    ]);

    $this->mock(GhlClient::class, function (MockInterface $mock) {
        $mock->shouldReceive('listProjectedPaymentsAllPagesCached')->once()->andReturn([]);
    });

    $relative = URL::signedRoute('public.dashboard', [
        'location' => $location->location_id,
    ], absolute: false);

    $response = $this->get('https://example-host.test' . $relative . '&year=2026&contactId=123');

    $response->assertOk();
});

test('custom menu signed link stays valid with extra query params and a different host', function () {
    $agency = Agency::create([
        'name' => 'Agency One',
    ]);

    $location = Location::create([
        'agency_id' => $agency->id,
        'location_id' => 'loc-app',
        'name' => 'App Location',
        'access_token' => 'token',
        'is_enabled' => true,
    ]);

    $this->mock(GhlClient::class, function (MockInterface $mock) {
        $mock->shouldReceive('listProjectedPaymentsAllPagesCached')->once()->andReturn([]);
    });

    $relative = URL::signedRoute('app.cashflow', [
        'location' => $location->location_id,
    ], absolute: false);

    $response = $this->get('https://menu-host.test' . $relative . '&year=2027');

    $response->assertOk();
});
