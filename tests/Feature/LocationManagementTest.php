<?php

use App\Models\Agency;
use App\Models\Location;
use App\Models\User;

test('dashboard only shows locations for the signed in agency', function () {
    $agency = Agency::create([
        'name' => 'Agency One',
    ]);

    $otherAgency = Agency::create([
        'name' => 'Agency Two',
    ]);

    $user = User::factory()->create([
        'agency_id' => $agency->id,
    ]);

    $ownedLocation = Location::create([
        'agency_id' => $agency->id,
        'location_id' => 'loc-owned',
        'name' => 'Owned Location',
        'is_enabled' => true,
    ]);

    $foreignLocation = Location::create([
        'agency_id' => $otherAgency->id,
        'location_id' => 'loc-foreign',
        'name' => 'Foreign Location',
        'is_enabled' => true,
    ]);

    $response = $this
        ->actingAs($user)
        ->get(route('dashboard'));

    $response->assertOk();
    $response->assertSee($ownedLocation->location_id);
    $response->assertDontSee($foreignLocation->location_id);
});
