<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Illuminate\Support\Str;
use Lakeview\Sdk\LakeviewConnector;
use Saloon\Http\PendingRequest;

/**
 * Saloon plugin: stamp a mutating request with an auto-generated Idempotency-Key so the
 * server (HandleIdempotencyKey middleware, public-api-contract §4.1) deduplicates a retried
 * write against the original within the 24h replay window instead of mutating twice.
 *
 * The key is minted once and cached on the Request instance. Saloon re-sends the same
 * Request instance on every retry (see {@see LakeviewConnector::handleRetry}),
 * so the retry carries the exact key minted on the first attempt and the server replays the
 * original response. The caller never supplies a key.
 */
trait HasIdempotencyKey
{
    private ?string $idempotencyKey = null;

    public function bootHasIdempotencyKey(PendingRequest $pendingRequest): void
    {
        $pendingRequest->headers()->add('Idempotency-Key', $this->idempotencyKey());
    }

    /** The key sent on every attempt of this request, minted once and stable across retries. */
    public function idempotencyKey(): string
    {
        return $this->idempotencyKey ??= (string) Str::uuid();
    }
}
