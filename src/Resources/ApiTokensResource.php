<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Data\ApiTokenData;
use Lakeview\Sdk\Data\PaginatedCollection;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\ApiTokens\CreateApiTokenRequest;
use Lakeview\Sdk\Requests\ApiTokens\DeleteApiTokenRequest;
use Lakeview\Sdk\Requests\ApiTokens\ListApiTokensRequest;
use Saloon\Http\BaseResource;

/**
 * The ApiTokens resource grouping.
 *
 * Reached via `Lakeview::apiTokens()`. Lists, issues, and revokes the tenant's
 * personal access tokens. The plaintext value is revealed exactly once, at issue
 * time, on {@see ApiTokenData::$plainTextToken}.
 */
class ApiTokensResource extends BaseResource
{
    /**
     * List the caller's API tokens.
     *
     * The endpoint returns the full collection without server-side pagination, so
     * the returned {@see PaginatedCollection} is always a single complete page.
     * Listed tokens never carry the plaintext.
     *
     * @return PaginatedCollection<ApiTokenData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function list(): PaginatedCollection
    {
        /** @var PaginatedCollection<ApiTokenData> */
        return $this->connector->send(new ListApiTokensRequest)->throw()->dto();
    }

    /**
     * Issue an API token scoped to a preset or an explicit list of abilities.
     *
     * Pass either a `preset` (`read-only`, `full`) or an `abilities` list, never
     * both. The returned {@see ApiTokenData} carries the one-time plaintext value
     * on `$plainTextToken`; capture it now because it cannot be read again.
     *
     * @param  array{name: string, preset?: string, abilities?: array<string>}  $payload  The issue body.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function create(array $payload): ApiTokenData
    {
        /** @var ApiTokenData */
        return $this->connector->send(new CreateApiTokenRequest($payload))->throw()->dto();
    }

    /**
     * Revoke one of the caller's API tokens.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response,
     *                                  including the not-found returned for a token id
     *                                  that belongs to another user or never existed.
     */
    public function revoke(string $tokenId): void
    {
        $this->connector->send(new DeleteApiTokenRequest($tokenId))->throw();
    }
}
