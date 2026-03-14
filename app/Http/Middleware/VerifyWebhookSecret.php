<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Location;

class VerifyWebhookSecret
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Location|null $location */
        $location = $request->route('location');

        if (!$location) {
            abort(404);
        }

        $secret = $location->webhookSecret;
        if (! $secret) {
            return $next($request);
        }

        $incoming = trim((string) $request->header('X-Webhook-Secret', ''));
        if ($incoming === '') {
            abort(401, 'Missing webhook secret');
        }

        $incomingHash = hash('sha256', $incoming);
        if (! hash_equals((string) $secret->secret_hash, $incomingHash)) {
            abort(401, 'Unauthorized');
        }

        return $next($request);
    }
}
