<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Account;

use Lakeview\Sdk\Data\AccountEmbedOriginsData;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

final class GetAccountEmbedOriginsRequest extends Request
{
    #[Override]
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/account/embed-origins';
    }

    public function createDtoFromResponse(Response $response): AccountEmbedOriginsData
    {
        return AccountEmbedOriginsData::fromJsonApi((array) $response->json('data'));
    }
}
