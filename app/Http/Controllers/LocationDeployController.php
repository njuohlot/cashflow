<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Http\Request;

class LocationDeployController extends Controller
{
    public function show(Request $request, Location $location)
    {
        $agencyId = auth()->user()->agency_id ?: (int) config('services.cashflow.demo_agency_id');
        abort_unless((int) $location->agency_id === (int) $agencyId, 403);

        return redirect()->route('dashboard', ['location' => $location->location_id]);
    }
}
