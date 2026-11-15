<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The secret is read per request, so a rotated secret applies on the next boot. With cached
 * config the old secret is accepted until `config:cache` is re-run.
 *
 * The server signs the body alone, with no timestamp or nonce, so a captured delivery can be
 * replayed. Handlers should be idempotent (dedupe on the event id).
 */
final class VerifyWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = config('lakeview-sdk.webhook.secret');
        $received = $request->headers->get('Signature');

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
