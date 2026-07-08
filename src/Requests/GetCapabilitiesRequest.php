<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * The capability discovery read (`GET /api/v1/capabilities`): the account-aware
 * "what can I do and what does it cost."
 */
class GetCapabilitiesRequest extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/capabilities';
    }
}
