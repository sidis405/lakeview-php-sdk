<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifies inbound Lakeview webhook requests using HMAC-SHA256 (public-api-contract §3.4).
 *
 * Lakeview stamps `hash_hmac('sha256', $rawBody, $secret)` in a `Signature` header; this
 * middleware recomputes the expected digest under the consumer's configured secret and uses
 * `hash_equals` for a constant-time comparison. Missing header, missing secret, or digest
 * mismatch → 403. Reading the secret at verify time (not construction time) means rotating
 * `LAKEVIEW_SDK_WEBHOOK_SECRET` rejects old-secret replays immediately without a redeploy.
 */
class VerifyWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = config('lakeview-sdk.webhook.secret');
        $received = $request->header('Signature');

        if ($secret === null || $secret === '' || $received === null || $received === '') {
            abort(403);
        }

        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        if (! hash_equals($expected, $received)) {
            abort(403);
        }

        return $next($request);
    }
}
