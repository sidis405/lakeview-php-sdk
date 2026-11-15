<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Illuminate\Support\Str;
use Saloon\Http\PendingRequest;

/**
 * Each Request instance keeps one key, and Saloon re-sends the same instance on a retry.
 * So a retried write carries the first attempt's key, and for 24 hours the server answers
 * it with the first response instead of applying the write twice.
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
