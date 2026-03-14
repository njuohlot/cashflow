<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Services\Ghl\GhlClient;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CashflowAppController extends Controller
{
    public function show(Request $request, Location $location, GhlClient $ghl)
    {
        abort_if(!$location->is_enabled, 403, 'Location disabled');

        // Reuse same logic as PublicDashboardController
        $year = (int) $request->query('year', now()->year);
        $tz = $location->timezone ?: config('app.timezone', 'UTC');
        $now = Carbon::now($tz);

        $projected = $ghl->listProjectedPaymentsAllPagesCached($location, 180);

        $yearsMap = [(int) $now->format('Y') => true];
        foreach ($projected as $r) {
            $due = data_get($r, 'properties.projected_due_date');
            if (!$due) continue;
            try {
                $y = (int) Carbon::parse($due, $tz)->format('Y');
                $yearsMap[$y] = true;
            } catch (\Throwable $e) {}
        }
        $years = array_keys($yearsMap);
        sort($years);
        if (!in_array($year, $years, true)) $year = (int) $now->format('Y');

        $sum30 = $sum60 = $sum90 = 0.0;
        $monthly = $monthlyRecurring = $monthlyProject = $projectedByMonth = [];

        foreach ($projected as $r) {
            $p = $r['properties'] ?? [];
            if (strtolower(trim((string)($p['status'] ?? ''))) !== 'active') continue;

            $dueStr = (string)($p['projected_due_date'] ?? '');
            if ($dueStr === '') continue;

            try { $due = Carbon::parse($dueStr, $tz); }
            catch (\Throwable $e) { continue; }

            if ((int) $due->format('Y') !== $year) continue;

            $amt = is_numeric($p['amount'] ?? null) ? (float)$p['amount'] : 0.0;
            if ($amt <= 0) continue;

            $type = strtolower(trim((string)($p['revenue_type'] ?? '')));

            $diffDays = $now->copy()->startOfDay()->diffInDays($due->copy()->startOfDay(), false);
            if ($diffDays >= 0 && $diffDays <= 30) $sum30 += $amt;
            if ($diffDays >= 0 && $diffDays <= 60) $sum60 += $amt;
            if ($diffDays >= 0 && $diffDays <= 90) $sum90 += $amt;

            $k = $due->format('Y-m');
            $monthly[$k] = ($monthly[$k] ?? 0.0) + $amt;

            if ($type === 'recurring') $monthlyRecurring[$k] = ($monthlyRecurring[$k] ?? 0.0) + $amt;
            else $monthlyProject[$k] = ($monthlyProject[$k] ?? 0.0) + $amt;

            $projectedByMonth[$k] = $projectedByMonth[$k] ?? [];
            $projectedByMonth[$k][] = $r;
        }

        $oppCache = [];
        foreach ($projectedByMonth as $recs) {
            foreach ($recs as $rec) {
                $oppId = (string) data_get($rec, 'properties.opportunity_id', '');
                if ($oppId === '') continue;
                if (!array_key_exists($oppId, $oppCache)) {
                    $oppCache[$oppId] = $ghl->fetchOpportunityCached($location, $oppId, 180);
                }
            }
        }

        $monthsWindow = [];
        for ($m = 1; $m <= 12; $m++) {
            $dt = Carbon::create($year, $m, 1, 0, 0, 0, $tz);
            $k = $dt->format('Y-m');
            $monthsWindow[] = [
                'key' => $k,
                'label' => $dt->format('M Y'),
                'total' => $monthly[$k] ?? 0.0,
                'recurring' => $monthlyRecurring[$k] ?? 0.0,
                'project' => $monthlyProject[$k] ?? 0.0,
            ];
        }

        // Signed links for export + invoices inside the app
        $exportUrl = \URL::signedRoute('public.dashboard.export', [
            'location' => $location->location_id,
            'year' => $year,
        ], absolute: false);

        $ajaxUrl = \URL::signedRoute('public.dashboard.invoices', [
            'location' => $location->location_id,
        ], absolute: false);

        return view('app.cashflow', [
            'location' => $location,
            'tz' => $tz,
            'year' => $year,
            'years' => $years,
            'sum30' => $sum30,
            'sum60' => $sum60,
            'sum90' => $sum90,
            'monthsWindow' => $monthsWindow,
            'projectedByMonth' => $projectedByMonth,
            'oppCache' => $oppCache,
            'exportUrl' => $exportUrl,
            'ajaxUrl' => $ajaxUrl,
            'updatedAt' => Carbon::now($tz)->format('Y-m-d H:i'),
        ]);
    }
}
