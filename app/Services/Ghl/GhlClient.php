<?php

namespace App\Services\Ghl;

use App\Models\Location;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GhlClient
{
    private string $base;
    private string $version;

    public function __construct()
    {
        $this->base = rtrim(config('services.ghl.base_url', 'https://services.leadconnectorhq.com'), '/');
        $this->version = config('services.ghl.version', '2021-07-28');
    }

    private function req(Location $location): PendingRequest
    {
        return Http::acceptJson()
            ->asJson()
            ->withToken((string) $location->access_token)
            ->withHeaders([
                'Version' => $this->version,
                'LocationId' => $location->location_id,
            ])
            ->timeout(30)
            ->connectTimeout(10);
    }

    // =========================================================
    // PROJECTED PAYMENTS — LIST (existing)
    // =========================================================

    public function listProjectedPaymentsAllPagesCached(Location $location, int $ttlSeconds = 180): array
    {
        $key = "ghl:projected:{$location->location_id}";
        return Cache::remember($key, $ttlSeconds, fn() => $this->listProjectedPaymentsAllPages($location));
    }

    public function listProjectedPaymentsAllPages(Location $location): array
    {
        $schema = config('services.ghl.projected_schema', 'custom_objects.projected_payments');
        $limit = 100;

        $all = [];
        $page = 1;
        $hardMax = 2000;
        $expectedTotal = null;
        $lastSig = null;

        while (true) {
            $resp = $this->req($location)->post($this->base . "/objects/{$schema}/records/search", [
                'locationId' => $location->location_id,
                'page' => $page,
                'pageLimit' => $limit,
                'query' => '',
            ]);

            if (!$resp->successful()) {
                throw new \RuntimeException("Projected payments fetch failed: {$resp->status()} {$resp->body()}");
            }

            $json = $resp->json();
            $records = $json['records'] ?? [];
            if (!is_array($records) || count($records) === 0) break;

            if ($expectedTotal === null && isset($json['total']) && is_numeric($json['total'])) {
                $expectedTotal = (int) $json['total'];
            }

            $firstId = $records[0]['id'] ?? '';
            $lastId  = $records[count($records)-1]['id'] ?? '';
            $sig = $firstId . '|' . $lastId . '|' . count($records);

            if ($lastSig !== null && $sig === $lastSig) break;
            $lastSig = $sig;

            foreach ($records as $r) $all[] = $r;

            if ($expectedTotal !== null && count($all) >= $expectedTotal) break;
            if (count($records) < $limit) break;

            $page++;
            if ($page > $hardMax) break;
        }

        return $all;
    }

    // =========================================================
    // OPPORTUNITIES — FULL + LIGHT
    // =========================================================

    /**
     * FULL opportunity payload (includes customFields, etc.)
     * This is what the webhook/service needs.
     */
    public function getOpportunity(Location $location, string $opportunityId): ?array
    {
        $opportunityId = trim($opportunityId);
        if ($opportunityId === '') return null;

        $url = $this->base . "/opportunities/{$opportunityId}?locationId=" . urlencode($location->location_id);
        $resp = $this->req($location)->get($url);

        if (!$resp->successful()) return null;

        $opp = $resp->json('opportunity');
        return is_array($opp) ? $opp : null;
    }

    public function getOpportunityCached(Location $location, string $opportunityId, int $ttlSeconds = 180): ?array
    {
        $opportunityId = trim($opportunityId);
        if ($opportunityId === '') return null;

        $key = "ghl:opp_full:{$location->location_id}:{$opportunityId}";
        return Cache::remember($key, $ttlSeconds, fn() => $this->getOpportunity($location, $opportunityId));
    }

    /**
     * LIGHT opportunity payload (name + contact)
     * Used by dashboard rendering.
     */
    public function fetchOpportunityCached(Location $location, string $opportunityId, int $ttlSeconds = 180): ?array
    {
        $opportunityId = trim($opportunityId);
        if ($opportunityId === '') return null;

        $key = "ghl:opp:{$location->location_id}:{$opportunityId}";
        return Cache::remember($key, $ttlSeconds, fn() => $this->fetchOpportunity($location, $opportunityId));
    }

    public function fetchOpportunity(Location $location, string $opportunityId): ?array
    {
        $url = $this->base . "/opportunities/{$opportunityId}?locationId=" . urlencode($location->location_id);
        $resp = $this->req($location)->get($url);

        if (!$resp->successful()) return null;

        $opp = $resp->json('opportunity');
        if (!is_array($opp)) return null;

        return [
            'opportunity_name' => (string)($opp['name'] ?? ''),
            'contact_name' => (string)($opp['contact']['name'] ?? ''),
            'contact_id' => (string)($opp['contact']['id'] ?? ($opp['contactId'] ?? '')),
        ];
    }

    // =========================================================
    // INVOICES (existing)
    // =========================================================

    public function fetchInvoicesForContactCached(Location $location, string $contactId, int $ttlSeconds = 180): array
    {
        $contactId = trim($contactId);
        if ($contactId === '') return ['ok'=>false, 'error'=>'Missing contactId'];

        $key = "ghl:invoices:{$location->location_id}:{$contactId}";
        return Cache::remember($key, $ttlSeconds, fn() => $this->fetchInvoicesForContact($location, $contactId));
    }

    public function fetchInvoicesForContact(Location $location, string $contactId): array
    {
        $baseInvoices = $this->base . "/invoices/";
        $limit = 100;
        $maxPages = 50;

        $attempts = [];
        $lastErr = null;

        $modes = [
            'standard_headers_with_location' => fn() => [
                'Version' => $this->version,
                'LocationId' => $location->location_id,
                'Accept' => 'application/json',
            ],
            'alt_headers' => fn() => [
                'Version' => $this->version,
                'LocationId' => $location->location_id,
                'Alt-Id' => $location->location_id,
                'Alt-Type' => 'location',
                'Accept' => 'application/json',
            ],
            'docs_minimal' => fn() => [
                'Accept' => 'application/json',
            ],
        ];

        $queryVariants = [
            'contact_plus_alt' => fn($offset) => http_build_query([
                'contactId' => $contactId,
                'altId' => $location->location_id,
                'altType' => 'location',
                'limit' => $limit,
                'offset' => $offset,
            ]),
            'contact_only' => fn($offset) => http_build_query([
                'contactId' => $contactId,
                'limit' => $limit,
                'offset' => $offset,
            ]),
            'alt_only_then_filter' => fn($offset) => http_build_query([
                'altId' => $location->location_id,
                'altType' => 'location',
                'limit' => $limit,
                'offset' => $offset,
            ]),
        ];

        foreach ($modes as $modeName => $headersFn) {
            foreach ($queryVariants as $qName => $qsFn) {
                $allInvoices = [];
                $offset = 0;
                $hadOk = false;

                for ($page = 1; $page <= $maxPages; $page++) {
                    $qs = $qsFn($offset);
                    $url = $baseInvoices . "?" . $qs;

                    $resp = Http::withToken((string) $location->access_token)
                        ->withHeaders($headersFn())
                        ->timeout(30)->connectTimeout(10)
                        ->get($url);

                    $attempts[] = [
                        'mode' => $modeName,
                        'query' => $qName,
                        'url' => $url,
                        'http' => $resp->status(),
                        'snippet' => substr($resp->body(), 0, 350),
                    ];

                    if (!$resp->successful()) {
                        $lastErr = "HTTP {$resp->status()}: " . substr($resp->body(), 0, 350);
                        break;
                    }

                    $hadOk = true;
                    $json = $resp->json();

                    $items = [];
                    if (is_array($json)) {
                        if (isset($json['invoices']) && is_array($json['invoices'])) $items = $json['invoices'];
                        elseif (isset($json['data']) && is_array($json['data'])) $items = $json['data'];
                        elseif (isset($json['items']) && is_array($json['items'])) $items = $json['items'];
                        elseif (array_keys($json) === range(0, count($json)-1)) $items = $json;
                    }

                    $filtered = [];
                    foreach ($items as $inv) {
                        $cid = (string) data_get($inv, 'contactDetails.id', '');
                        if ($cid === '' || $cid === $contactId) $filtered[] = $inv;
                    }

                    foreach ($filtered as $inv) $allInvoices[] = $inv;

                    if (count($items) < $limit) break;
                    $offset += $limit;
                }

                if ($hadOk) {
                    return [
                        'ok' => true,
                        'mode' => $modeName,
                        'query' => $qName,
                        'source_url' => $baseInvoices,
                        'count' => count($allInvoices),
                        'invoices' => $allInvoices,
                        'attempts' => $attempts,
                    ];
                }
            }
        }

        return [
            'ok' => false,
            'error' => $lastErr ?: 'Unknown invoice fetch error',
            'source_url' => $baseInvoices,
            'attempts' => $attempts,
        ];
    }

    // =========================================================
    // PROJECTED PAYMENTS — SEARCH / CREATE / UPDATE (for webhooks)
    // =========================================================

    /**
     * Optional helper: try query search first, fallback to list+filter.
     * Not required by your service, but useful.
     */
    public function searchProjectedByOpportunity(Location $location, string $schema, string $opportunityId, int $ttlSeconds = 60): array
    {
        $opportunityId = trim($opportunityId);
        if ($opportunityId === '') return [];

        $cacheKey = "ghl:projected_by_opp:{$location->location_id}:{$schema}:" . sha1($opportunityId);

        return Cache::remember($cacheKey, $ttlSeconds, function () use ($location, $schema, $opportunityId) {
            $resp = $this->req($location)->post($this->base . "/objects/{$schema}/records/search", [
                'locationId' => $location->location_id,
                'page' => 1,
                'pageLimit' => 100,
                'query' => $opportunityId,
            ]);

            if ($resp->successful()) {
                $records = $resp->json('records') ?? [];
                if (is_array($records) && $records) {
                    return array_values(array_filter($records, fn($r) =>
                        (string) data_get($r, 'properties.opportunity_id', '') === $opportunityId
                    ));
                }
            }

            $all = $this->listProjectedPaymentsAllPagesCached($location, 180);

            return array_values(array_filter($all, fn($r) =>
                (string) data_get($r, 'properties.opportunity_id', '') === $opportunityId
            ));
        });
    }

    /**
     * REQUIRED by ProjectedPaymentsService:
     * Find projected payment records for a specific opportunity (simple + reliable).
     */
    public function searchProjectedByOpp(Location $location, string $schemaKey, string $opportunityId): array
    {
        $opportunityId = trim($opportunityId);
        if ($opportunityId === '') return [];

        // simplest reliable approach: list all pages then filter
        $all = $this->listProjectedPaymentsAllPages($location);

        $out = [];
        foreach ($all as $r) {
            $oppId = (string) data_get($r, 'properties.opportunity_id', '');
            if ($oppId === $opportunityId) $out[] = $r;
        }

        return $out;
    }

    /**
     * REQUIRED by ProjectedPaymentsService:
     * Create a custom object record.
     */
    public function createObjectRecord(Location $location, string $schemaKey, array $properties): array
    {
        $payload = [
            'locationId' => $location->location_id,
            'properties' => $properties,
        ];

        $resp = $this->req($location)->post($this->base . "/objects/{$schemaKey}/records", $payload);

        if (!$resp->successful()) {
            throw new \RuntimeException("Create object record failed: {$resp->status()} {$resp->body()}");
        }

        return is_array($resp->json()) ? $resp->json() : ['raw' => $resp->body()];
    }

    /**
     * Update an object record (properties merge).
     * PATCH first, fallback to PUT (some environments require PUT).
     */
   public function updateObjectRecord(Location $location, string $schemaKey, string $recordId, array $properties): bool
{
    $recordId = trim($recordId);
    if ($recordId === '') return false;

    // locationId MUST go in query string (like V1)
    $url = $this->base
        . "/objects/{$schemaKey}/records/{$recordId}"
        . "?locationId=" . urlencode($location->location_id);

    $payload = [
        'properties' => $properties,
    ];

    $resp = $this->req($location)->put($url, $payload);

    if (!$resp->successful()) {
        logger()->error('GHL update failed', [
            'url' => $url,
            'status' => $resp->status(),
            'body' => $resp->body(),
        ]);
    }

    return $resp->successful();
}
    /**
     * REQUIRED by ProjectedPaymentsService:
     * Convenience: update only status.
     */
    public function updateObjectRecordStatus(Location $location, string $schemaKey, string $recordId, string $status): bool
    {
        return $this->updateObjectRecord($location, $schemaKey, $recordId, [
            'status' => $status,
        ]);
    }
}