<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Account;

use Lakeview\Sdk\Data\AccountEmbedOriginsData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Fetch the account embed origins: `GET /api/v1/account/embed-origins`.
 *
 * Maps to operationId `v1.account.embed-origins`.
 */
class GetAccountEmbedOriginsRequest extends Request
{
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
