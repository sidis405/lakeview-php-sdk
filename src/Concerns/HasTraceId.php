<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Saloon\Http\PendingRequest;

/**
 * Sends `trace_id` from the caller's Laravel Context, read as each request goes out.
 * A `trace_id` that is missing, null, empty or not a string gets a fresh ULID, stored in Context
 * before sending. Storing it means a retry and the caller's own log lines carry the same id.
 *
 * Not named boot{Trait}: Saloon runs trait boots before it merges request headers, so a
 * hand-set X-Trace-Id would win. The connector's boot() calls this, which keeps the Context id winning.
 */
trait HasTraceId
{
    protected function addTraceIdHeader(PendingRequest $pendingRequest): void
    {
        $traceId = Context::get('trace_id');

        if (! is_string($traceId) || $traceId === '') {
            $traceId = (string) Str::ulid();
            Context::add('trace_id', $traceId);
        }

        $pendingRequest->headers()->add('X-Trace-Id', $traceId);
    }
}
