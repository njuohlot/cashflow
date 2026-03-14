<?php

namespace App\Services;

use App\Models\Location;
use App\Services\Ghl\GhlClient;
use Carbon\Carbon;

class ProjectedPaymentsService
{
    public function __construct(private GhlClient $ghl) {}

    /**
     * Keep schema key same as V1
     */
    private string $schemaKey = 'custom_objects.projected_payments';

    // Custom field IDs (same as V1)
    private string $CF_DURATION     = 'AMySxBRK4YyLSUjFxo9f';
    private string $CF_MONTHLY_AMT  = 'LSjCPA4pa9CnSn4vY0h0';
    private string $CF_START_DATE   = 'X97YsB23uq7AZd7yIiFP';
    private string $CF_PAYMENT_TYPE = 'XwurQWz5ExMBwQ4K65kb';

    private string $REV_PROJECT = 'project';
    private string $REV_RECURR  = 'recurring';

    private string $STATUS_ACTIVE   = 'active';
    private string $STATUS_INVOICED = 'invoiced';
    private string $STATUS_CANCELED = 'canceled';

    /**
     * V1 behavior:
     * - When Opp becomes WON => cancel all existing projected records for that opp, then rebuild based on Opp custom fields.
     * - If payment type is Project/One-time => create 1 record at start month.
     * - If payment type is Recurring => create N monthly records (duration months) from start month.
     */
    public function rebuildProjectedPaymentsForWon(Location $location, string $opportunityId): array
    {
        $opportunityId = trim($opportunityId);
        if ($opportunityId === '') {
            return ['ok' => false, 'error' => 'Missing opportunityId'];
        }

        $tz = $location->timezone ?: config('app.timezone', 'UTC');

        // NOTE: Your GhlClient must implement getOpportunity()
        // It should return an array containing `customFields` like V1 used.
        $opp = $this->ghl->getOpportunity($location, $opportunityId);
        if (!$opp) {
            return ['ok' => false, 'error' => 'Opportunity not found'];
        }

        // Read CFs
        $durationRaw = (string) ($this->getCF($opp, $this->CF_DURATION) ?? '');
        $amountRaw   = (string) ($this->getCF($opp, $this->CF_MONTHLY_AMT) ?? '');
        $startDate   = (string) ($this->getCF($opp, $this->CF_START_DATE) ?? '');
        $typeRaw     = (string) ($this->getCF($opp, $this->CF_PAYMENT_TYPE) ?? '');

        $duration = (int) preg_replace('/[^0-9\-]/', '', $durationRaw);
        $amount   = $this->parseMoney($amountRaw);
        $typeNorm = strtolower(trim($typeRaw));

        if (trim($startDate) === '') {
            return ['ok' => false, 'error' => 'Start Date is missing on the opportunity.'];
        }
        if ($amount <= 0) {
            return ['ok' => false, 'error' => 'Monthly amount is missing/invalid (must be > 0).'];
        }
        if (trim($typeRaw) === '') {
            return ['ok' => false, 'error' => 'Payment Type is missing on the opportunity.'];
        }

        $start = $this->safeParse($startDate, $tz);
        if (!$start) {
            return ['ok' => false, 'error' => 'Start Date is invalid (cannot parse).'];
        }
        $start = $start->startOfMonth();

        // De-dupe: cancel existing first (matches V1)
        // NOTE: Your GhlClient must implement searchProjectedByOpp() and updateObjectRecordStatus()
        $existing = $this->ghl->searchProjectedByOpp($location, $this->schemaKey, $opportunityId);

        $canceled = 0;
        $cancelErrors = 0;

        foreach ($existing as $r) {
            $id = (string)($r['id'] ?? '');
            if ($id === '') continue;

            $ok = $this->ghl->updateObjectRecordStatus(
                $location,
                $this->schemaKey,
                $id,
                $this->STATUS_CANCELED
            );

            if ($ok) $canceled++;
            else $cancelErrors++;
        }

        // Project / one-time
        if (in_array($typeNorm, ['project', 'one-time', 'one time', 'once', 'one_time'], true)) {
            $payload = [
                'opportunity_id'     => $opportunityId,
                'projected_due_date' => $start->format('Y-m-d'),
                'amount'             => $amount,
                'revenue_type'       => $this->REV_PROJECT,
                'unique_key'         => $this->uniqueKey($opportunityId, $start->format('Y-m')),
                'status'             => $this->STATUS_ACTIVE,
                'sequence'           => 1,
            ];

            // NOTE: Your GhlClient must implement createObjectRecord()
            $created = $this->ghl->createObjectRecord($location, $this->schemaKey, $payload);
            $createdId = $this->extractCreatedRecordId($created);

            return [
                'ok' => (bool) $createdId,
                'action' => 'created',
                'type' => 'project',
                'created' => $createdId ? 1 : 0,
                'createdIds' => $createdId ? [$createdId] : [],
                'canceledExisting' => $canceled,
                'cancelErrors' => $cancelErrors,
            ];
        }

        // Recurring
        if ($typeNorm === 'recurring') {
            if ($duration <= 0) {
                return ['ok' => false, 'error' => 'Duration (months) is missing/invalid for recurring.'];
            }

            $createdIds = [];
            $createErrors = 0;

            for ($i = 0; $i < $duration; $i++) {
                $due = $start->copy()->addMonths($i);

                $payload = [
                    'opportunity_id'     => $opportunityId,
                    'projected_due_date' => $due->format('Y-m-d'),
                    'amount'             => $amount,
                    'revenue_type'       => $this->REV_RECURR,
                    'unique_key'         => $this->uniqueKey($opportunityId, $due->format('Y-m')),
                    'status'             => $this->STATUS_ACTIVE,
                    'sequence'           => $i + 1,
                ];

                $created = $this->ghl->createObjectRecord($location, $this->schemaKey, $payload);
                $id = $this->extractCreatedRecordId($created);

                if ($id) $createdIds[] = $id;
                else $createErrors++;
            }

            return [
                'ok' => count($createdIds) > 0,
                'action' => 'created',
                'type' => 'recurring',
                'created' => count($createdIds),
                'createdIds' => $createdIds,
                'createErrors' => $createErrors,
                'canceledExisting' => $canceled,
                'cancelErrors' => $cancelErrors,
                'duration' => $duration,
            ];
        }

        return [
            'ok' => false,
            'error' => "Unknown Payment Type value '{$typeRaw}'. Expected: project/one-time/recurring.",
        ];
    }

    /**
     * V1 behavior:
     * - When Opp becomes LOST => cancel:
     *   - all "project" records (always)
     *   - recurring records from current month forward (past recurring stays as-is)
     */
    public function cancelProjectedPaymentsForLost(Location $location, string $opportunityId): array
    {
        $opportunityId = trim($opportunityId);
        if ($opportunityId === '') {
            return ['ok' => false, 'error' => 'Missing opportunityId'];
        }

        $tz = $location->timezone ?: config('app.timezone', 'UTC');
        $cutoff = Carbon::now($tz)->startOfMonth();

        $records = $this->ghl->searchProjectedByOpp($location, $this->schemaKey, $opportunityId);

        $canceled = 0;
        $skippedPastRecurring = 0;
        $errors = 0;

        foreach ($records as $r) {
            $id = (string)($r['id'] ?? '');
            if ($id === '') continue;

            $p = $r['properties'] ?? [];
            $revType = strtolower(trim((string)($p['revenue_type'] ?? '')));
            $dueStr  = (string)($p['projected_due_date'] ?? '');
            $due = $dueStr ? $this->safeParse($dueStr, $tz) : null;

            $shouldCancel = false;

            if ($revType === 'project') {
                $shouldCancel = true;
            } elseif ($revType === 'recurring') {
                if ($due) $shouldCancel = $due->greaterThanOrEqualTo($cutoff);
                else $shouldCancel = true; // match V1 “cancel anyway if date missing”
            } else {
                $shouldCancel = true;
            }

            if (!$shouldCancel) {
                $skippedPastRecurring++;
                continue;
            }

            $ok = $this->ghl->updateObjectRecordStatus($location, $this->schemaKey, $id, $this->STATUS_CANCELED);
            if ($ok) $canceled++;
            else $errors++;
        }

        return [
            'ok' => true,
            'action' => 'canceled',
            'canceledCount' => $canceled,
            'skippedPastRecurringCount' => $skippedPastRecurring,
            'errors' => $errors,
            'cutoffMonth' => $cutoff->format('Y-m'),
        ];
    }

    /**
     * Mark a projected payment record as INVOICED for the month of paidDate/invoiceDueDate
     * (same selection rules as your V1: match unique_key first, else match due-date month).
     */
    public function markMonthInvoiced(Location $location, string $opportunityId, string $paidDate, string $invoiceDueDate): array
    {
        $opportunityId = trim($opportunityId);
        if ($opportunityId === '') {
            return ['ok' => false, 'error' => 'Missing opportunityId'];
        }

        $tz = $location->timezone ?: config('app.timezone', 'UTC');

        $dt = $this->safeParse($paidDate, $tz)
            ?: $this->safeParse($invoiceDueDate, $tz)
            ?: Carbon::now($tz);

        $monthKey = $dt->format('Y-m');
        $uniqueKey = $this->uniqueKey($opportunityId, $monthKey);

        $records = $this->ghl->searchProjectedByOpp($location, $this->schemaKey, $opportunityId);
        if (!$records) {
            return ['ok' => false, 'error' => 'No projected payments found for opportunity.'];
        }

        $target = null;

        // 1) exact unique_key match
        foreach ($records as $r) {
            if ((string) data_get($r, 'properties.unique_key', '') === $uniqueKey) {
                $target = $r;
                break;
            }
        }

        // 2) fallback: due-date month match
        if (!$target) {
            foreach ($records as $r) {
                $due = (string) data_get($r, 'properties.projected_due_date', '');
                if (strlen($due) >= 7 && substr($due, 0, 7) === $monthKey) {
                    $target = $r;
                    break;
                }
            }
        }

        if (!$target) {
            return ['ok' => false, 'error' => 'No projected payment record found for that month.'];
        }

        $id = (string)($target['id'] ?? '');
        if ($id === '') {
            return ['ok' => false, 'error' => 'Target record missing id.'];
        }

        $ok = $this->ghl->updateObjectRecordStatus($location, $this->schemaKey, $id, $this->STATUS_INVOICED);

        return [
            'ok' => (bool) $ok,
            'action' => 'marked_invoiced',
            'month' => $monthKey,
            'recordId' => $id,
        ];
    }

    private function uniqueKey(string $oppId, string $ym): string
    {
        return $oppId . ':' . $ym;
    }

    private function safeParse(string $s, string $tz): ?Carbon
    {
        $s = trim($s);
        if ($s === '') return null;

        try {
            return Carbon::parse($s, $tz);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Handles:
     * - "1000"
     * - "1,000"
     * - "$1,000.50"
     */
    private function parseMoney(string $raw): float
    {
        $raw = trim($raw);
        if ($raw === '') return 0.0;

        $clean = preg_replace('/[^0-9.\-]/', '', $raw);
        if ($clean === '' || !is_numeric($clean)) return 0.0;

        return (float) $clean;
    }

    private function getCF(array $opp, string $id): ?string
    {
        foreach (($opp['customFields'] ?? []) as $cf) {
            if (($cf['id'] ?? null) === $id) {
                $v = $cf['fieldValue'] ?? null;
                if (is_array($v)) return null;
                return $v !== null ? (string) $v : null;
            }
        }
        return null;
    }

    private function extractCreatedRecordId(mixed $created): ?string
    {
        if (is_string($created)) {
            return trim($created) !== '' ? $created : null;
        }

        if (! is_array($created)) {
            return null;
        }

        foreach (['id', 'record.id', 'data.id'] as $path) {
            $value = data_get($created, $path);
            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }

        return null;
    }
}
