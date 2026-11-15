<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects a webhook delivery with 403 unless its `Signature` header is the HMAC-SHA256 of the
 * body under one of the configured secrets. The secret comes from config, so a rotated secret
 * takes effect when the app next boots. With cached config, the old secret stays in use until
 * `config:cache` is run again.
 *
 * The server signs each delivery when it is queued, so a retry sent after a rotation still
 * carries the old signature. Configure a list of secrets, old and new, to keep those deliveries
 * passing until the old secret is removed.
 *
 * The server signs only the body, with no timestamp or nonce, so a captured delivery can be
 * sent again and still pass. Make handlers safe to run twice, e.g. by ignoring an event id
 * you have already handled.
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
