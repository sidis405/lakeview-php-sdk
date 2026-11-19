<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests;

use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;

final class GetCapabilitiesRequest extends Request
{
    #[Override]
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/capabilities';
    }
}
