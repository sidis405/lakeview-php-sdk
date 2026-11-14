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

class ApiTokensResource extends BaseResource
{
    /**
     * Always a single complete page: the server does not paginate. Listed tokens never carry the plaintext.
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
     * Pass a `preset` (`read-only`, `full`) or `abilities`, never both. The plaintext
     * is only on this response's `$plainTextToken` and cannot be read again.
     *
     * @param  array{name: string, preset?: string, abilities?: array<string>}  $payload
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function create(array $payload): ApiTokenData
    {
        /** @var ApiTokenData */
        return $this->connector->send(new CreateApiTokenRequest($payload))->throw()->dto();
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response,
     *                                  including a 404 for another user's token id.
     */
    public function revoke(string $tokenId): void
    {
        $this->connector->send(new DeleteApiTokenRequest($tokenId))->throw();
    }
}
