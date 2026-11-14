<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Illuminate\Support\Str;
use Saloon\Http\PendingRequest;

/**
 * The key is cached on the Request instance, and Saloon re-sends that same instance on
 * retry, so a retried write carries the original key and the server replays the first
 * response (24h window) instead of mutating twice.
 */
trait HasIdempotencyKey
{
    private ?string $idempotencyKey = null;

    public function bootHasIdempotencyKey(PendingRequest $pendingRequest): void
    {
        $pendingRequest->headers()->add('Idempotency-Key', $this->idempotencyKey());
    }

    public function idempotencyKey(): string
    {
        return $this->idempotencyKey ??= (string) Str::uuid();
    }
}
