<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Saloon\Http\PendingRequest;

/**
 * Sends `trace_id` from the caller's Laravel Context, read as each request goes out.
 * A `trace_id` that is missing, null, not a string, or blank (only whitespace, Unicode spaces included)
 * gets a fresh ULID, stored in Context before sending. Storing it means a retry and the caller's own log lines carry the same id.
 *
 * The connector's boot() must call this. A method named bootHasTraceId would run on its own,
 * but Saloon calls those before it merges request headers, so an X-Trace-Id set by the caller
 * would override the Context id. Called from boot(), the Context id overrides it instead.
 */
trait HasTraceId
{
    protected function addTraceIdHeader(PendingRequest $pendingRequest): void
    {
        $traceId = Context::get('trace_id');

        if (! is_string($traceId) || $this->isBlankTraceId($traceId)) {
            $traceId = (string) Str::ulid();
            Context::add('trace_id', $traceId);
        }

        $pendingRequest->headers()->add('X-Trace-Id', $traceId);
    }

    /**
     * A non-breaking or ideographic space counts as blank, and so does NUL.
     * preg_match fails on an id that is not valid UTF-8, so such an id counts as not blank and is sent unchanged.
     */
    private function isBlankTraceId(string $traceId): bool
    {
        return preg_match('/^[\s\p{Z}\x00]*$/u', $traceId) === 1;
    }
}
