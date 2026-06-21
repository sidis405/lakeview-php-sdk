<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * The capability discovery read (`GET /api/v1/capabilities`): the account-aware
 * "what can I do and what does it cost." It is the tracer-bullet read that proves
 * the connector's base URL, Bearer auth, and JSON:API headers all line up against
 * the live API.
 *
 * Envelope flattening to a typed DTO is a later slice; this request returns the raw
 * Saloon response.
 */
class GetCapabilitiesRequest extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/capabilities';
    }
}
