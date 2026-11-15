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
 * The server signs each delivery when it is queued, so retries after a rotation still carry the
 * old signature. A list of secrets keeps those verifying until the old one is removed.
 *
 * The server signs the body alone, with no timestamp or nonce, so a captured delivery can be
 * replayed. Handlers should be idempotent (dedupe on the event id).
 */
final class VerifyWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secrets = array_filter(
            (array) config('lakeview-sdk.webhook.secret'),
            fn (mixed $secret): bool => is_string($secret) && $secret !== '',
        );
        $received = $request->headers->get('Signature');

        if ($received === null || $received === '') {
            abort(403);
        }

        $body = $request->getContent();

        foreach ($secrets as $secret) {
            $expected = hash_hmac('sha256', $body, $secret);

            if (hash_equals($expected, $received)) {
                return $next($request);
            }
        }

        abort(403);
    }
}
