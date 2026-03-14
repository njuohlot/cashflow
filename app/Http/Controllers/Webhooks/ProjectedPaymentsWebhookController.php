<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Services\ProjectedPaymentsService;
use Illuminate\Http\Request;

class ProjectedPaymentsWebhookController extends Controller
{
    public function handle(Request $request, Location $location, ProjectedPaymentsService $svc)
    {
        abort_if(!$location->is_enabled, 403, 'Location disabled');
        abort_if(!$location->access_token, 500, 'Location missing access token');

        $payload = $request->all();

        $opportunityId = (string) data_get($payload, 'opportunityId', data_get($payload, 'opportunity_id', ''));
        $status = strtolower(trim((string) data_get($payload, 'status', 'won')));
        $event  = strtolower(trim((string) data_get($payload, 'event', '')));

        if ($opportunityId === '') {
            return response()->json(['ok' => false, 'error' => 'Missing opportunityId'], 400);
        }

        // Optional payment mode (matches V1)
        if (in_array($event, ['payment', 'invoice_paid', 'paid'], true)) {
            $paidDate = (string) data_get($payload, 'paidDate', data_get($payload, 'paymentDate', data_get($payload, 'datePaid', '')));
            $dueDate  = (string) data_get($payload, 'dueDate', data_get($payload, 'invoiceDueDate', ''));

            $res = $svc->markMonthInvoiced($location, $opportunityId, $paidDate, $dueDate);
            return response()->json($res, ($res['ok'] ?? false) ? 200 : 422);
        }

        if (in_array($status, ['lost', 'abandoned'], true)) {
            $res = $svc->cancelProjectedPaymentsForLost($location, $opportunityId);
            return response()->json($res);
        }

        // Default: won
        if ($status === 'won') {
            $res = $svc->rebuildProjectedPaymentsForWon($location, $opportunityId);
            return response()->json($res);
        }

        // If other statuses are sent, accept but do nothing
        return response()->json(['ok' => true, 'message' => 'No action for this status', 'status' => $status]);
    }
}