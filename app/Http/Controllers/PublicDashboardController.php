<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Services\Ghl\GhlClient;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PublicDashboardController extends Controller
{
    public function show(Request $request, Location $location, GhlClient $ghl)
    {
        abort_if(!$location->is_enabled, 403, 'Location disabled');

        $year = (int) $request->query('year', now()->year);
        $tz = $location->timezone ?: config('app.timezone', 'UTC');
        $now = Carbon::now($tz);

        // 1) Load projected payments (cached)
        $projected = $ghl->listProjectedPaymentsAllPagesCached($location, 180);

        // 2) Compute available years from projected_due_date
        $yearsMap = [(int) $now->format('Y') => true];
        foreach ($projected as $r) {
            $due = data_get($r, 'properties.projected_due_date');
            if (!$due) continue;

            try {
                $y = (int) Carbon::parse($due, $tz)->format('Y');
                $yearsMap[$y] = true;
            } catch (\Throwable $e) {
                // ignore bad dates
            }
        }
        $years = array_keys($yearsMap);
        sort($years);
        if (!in_array($year, $years, true)) {
            $year = (int) $now->format('Y');
        }

        // 3) Forecast calcs (ACTIVE only + selected year)
        $sum30 = 0.0;
        $sum60 = 0.0;
        $sum90 = 0.0;

        $monthly = [];
        $monthlyRecurring = [];
        $monthlyProject = [];
        $projectedByMonth = [];

        foreach ($projected as $r) {
            $p = $r['properties'] ?? [];

            $status = strtolower(trim((string)($p['status'] ?? '')));
            if ($status !== 'active') continue;

            $dueStr = (string)($p['projected_due_date'] ?? '');
            if ($dueStr === '') continue;

            try {
                $due = Carbon::parse($dueStr, $tz);
            } catch (\Throwable $e) {
                continue;
            }

            if ((int) $due->format('Y') !== $year) continue;

            $amt = is_numeric($p['amount'] ?? null) ? (float)$p['amount'] : 0.0;
            if ($amt <= 0) continue;

            $type = strtolower(trim((string)($p['revenue_type'] ?? '')));

            // Same behavior as V1 (diff can be negative; only count future 0..N windows)
            $diffDays = $now->copy()->startOfDay()->diffInDays($due->copy()->startOfDay(), false);
            if ($diffDays >= 0 && $diffDays <= 30) $sum30 += $amt;
            if ($diffDays >= 0 && $diffDays <= 60) $sum60 += $amt;
            if ($diffDays >= 0 && $diffDays <= 90) $sum90 += $amt;

            $k = $due->format('Y-m');

            $monthly[$k] = ($monthly[$k] ?? 0.0) + $amt;

            if ($type === 'recurring') {
                $monthlyRecurring[$k] = ($monthlyRecurring[$k] ?? 0.0) + $amt;
            } else {
                $monthlyProject[$k] = ($monthlyProject[$k] ?? 0.0) + $amt;
            }

            $projectedByMonth[$k] = $projectedByMonth[$k] ?? [];
            $projectedByMonth[$k][] = $r;
        }

        // 4) Build oppCache (IMPORTANT: do this AFTER projectedByMonth exists)
        $oppCache = [];
        foreach ($projectedByMonth as $monthKey => $recs) {
            foreach ($recs as $rec) {
                $oppId = (string) data_get($rec, 'properties.opportunity_id', '');
                if ($oppId === '') continue;

                if (!array_key_exists($oppId, $oppCache)) {
                    $oppCache[$oppId] = $ghl->fetchOpportunityCached($location, $oppId, 180);
                }
            }
        }

        // 5) 12-month window for the selected year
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

       $exportUrl = \URL::signedRoute('public.dashboard.export', [
    'location' => $location->location_id,
    'year' => $year,
], absolute: false);

$ajaxUrl = \URL::signedRoute('public.dashboard.invoices', [
    'location' => $location->location_id,
], absolute: false);

        return view('public.dashboard', [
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

    public function exportForecast(Request $request, Location $location, GhlClient $ghl)
    {
        abort_if(!$location->is_enabled, 403, 'Location disabled');

        $year = (int) $request->query('year', now()->year);
        $tz = $location->timezone ?: config('app.timezone', 'UTC');

        $projected = $ghl->listProjectedPaymentsAllPagesCached($location, 180);

        $monthly = [];
        $monthlyRecurring = [];
        $monthlyProject = [];

        foreach ($projected as $r) {
            $p = $r['properties'] ?? [];
            if (strtolower(trim((string)($p['status'] ?? ''))) !== 'active') continue;

            $dueStr = (string)($p['projected_due_date'] ?? '');
            if ($dueStr === '') continue;

            try { $due = Carbon::parse($dueStr, $tz); }
            catch (\Throwable $e) { continue; }

            if ((int)$due->format('Y') !== $year) continue;

            $amt = is_numeric($p['amount'] ?? null) ? (float)$p['amount'] : 0.0;
            if ($amt <= 0) continue;

            $type = strtolower(trim((string)($p['revenue_type'] ?? '')));
            $k = $due->format('Y-m');

            $monthly[$k] = ($monthly[$k] ?? 0.0) + $amt;
            if ($type === 'recurring') $monthlyRecurring[$k] = ($monthlyRecurring[$k] ?? 0.0) + $amt;
            else $monthlyProject[$k] = ($monthlyProject[$k] ?? 0.0) + $amt;
        }

        $filename = "cashflow-forecast-{$location->location_id}-{$year}.csv";

        return response()->streamDownload(function () use ($year, $tz, $monthly, $monthlyRecurring, $monthlyProject) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Month', 'Total', 'Recurring', 'Project']);

            for ($m=1; $m<=12; $m++) {
                $dt = Carbon::create($year, $m, 1, 0, 0, 0, $tz);
                $k = $dt->format('Y-m');
                fputcsv($out, [
                    $dt->format('M Y'),
                    $monthly[$k] ?? 0,
                    $monthlyRecurring[$k] ?? 0,
                    $monthlyProject[$k] ?? 0,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public function invoices(Request $request, Location $location, GhlClient $ghl)
    {
        abort_if(!$location->is_enabled, 403, 'Location disabled');

        $contactId = (string) $request->query('contactId', '');
        $opportunityId = (string) $request->query('opportunityId', '');
        $opportunityName = (string) $request->query('opportunityName', '');
        $contactName = (string) $request->query('contactName', '');

        $resp = $ghl->fetchInvoicesForContactCached($location, $contactId, 180);

        return response()->json([
            'ok' => (bool)($resp['ok'] ?? false),
            'contactId' => $contactId,
            'opportunityId' => $opportunityId,
            'opportunityName' => $opportunityName,
            'contactName' => $contactName,
            'source_url' => $resp['source_url'] ?? null,
            'mode' => $resp['mode'] ?? null,
            'query' => $resp['query'] ?? null,
            'count' => $resp['count'] ?? 0,
            'invoices' => $resp['invoices'] ?? [],
            'error' => $resp['error'] ?? null,
            'attempts' => $resp['attempts'] ?? [],
        ]);
    }
}
