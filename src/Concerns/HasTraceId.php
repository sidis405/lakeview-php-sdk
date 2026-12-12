<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Saloon\Http\PendingRequest;
use Saloon\Http\Request;
use WeakMap;

/**
 * Sends `trace_id` from the caller's Laravel Context, read as each request goes out.
 * A `trace_id` that is missing, null, not a string, or blank (only whitespace, Unicode spaces included)
 * gets a fresh ULID, stored in Context before sending. Storing it means a retry and the caller's own log lines carry the same id.
 *
 * Lakeview only keeps a trace id that is a ULID, and answers any other with an id of its own.
 * An app may keep its own kind of id under `trace_id` for its logs, so such a value must not
 * fail the call. The request gets a fresh ULID instead, and Context stays as the app set it.
 *
 * The connector's boot() must call this. A method named bootHasTraceId would run on its own,
 * but Saloon calls those before it merges request headers, so an X-Trace-Id set by the caller
 * would override the Context id. Called from boot(), the Context id overrides it instead.
 */
trait HasTraceId
{
    /**
     * The ULID sent in place of an app's own kind of trace id, by request. Saloon sends
     * the same Request object again on a retry, so every try carries the same id.
     *
     * @var ?WeakMap<Request, string>
     */
    private ?WeakMap $replacementTraceIds = null;

    protected function addTraceIdHeader(PendingRequest $pendingRequest): void
    {
        $pendingRequest->headers()->add('X-Trace-Id', $this->traceIdFor($pendingRequest->getRequest()));
    }

    private function traceIdFor(Request $request): string
    {
        $traceId = Context::get('trace_id');

        if (! is_string($traceId) || trim($traceId) === '') {
            $traceId = (string) Str::ulid();
            Context::add('trace_id', $traceId);

            return $traceId;
        }

        if (Str::isUlid($traceId)) {
            return $traceId;
        }

        $this->replacementTraceIds ??= new WeakMap;

        return $this->replacementTraceIds[$request] ??= (string) Str::ulid();
    }
}
