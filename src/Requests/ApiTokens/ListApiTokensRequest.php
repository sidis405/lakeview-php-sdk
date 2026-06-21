<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\ApiTokens;

use Lakeview\Sdk\Data\ApiTokenData;
use Lakeview\Sdk\Data\PaginatedCollection;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * List the caller's API tokens: `GET /api/v1/account/tokens`.
 *
 * Maps to operationId `v1.account.tokens.index`. The endpoint returns the full
 * token collection without server-side pagination; the response is projected
 * into a single-page {@see PaginatedCollection} of flat {@see ApiTokenData} DTOs
 * (nextUrl/prevUrl will be null). The plaintext and hashed values are never
 * present on a listed token.
 */
class ListApiTokensRequest extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/account/tokens';
    }

    /**
     * Project the JSON:API list envelope into a paginated collection of flat
     * {@see ApiTokenData} DTOs.
     *
     * @return PaginatedCollection<ApiTokenData>
     */
    public function createDtoFromResponse(Response $response): PaginatedCollection
    {
        return PaginatedCollection::fromJsonApi(
            payload: (array) $response->json(),
            itemFactory: static fn (array $item): ApiTokenData => ApiTokenData::fromJsonApi($item),
        );
    }
}
