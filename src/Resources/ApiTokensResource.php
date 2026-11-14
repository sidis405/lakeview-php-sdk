<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\ApiTokenData;
use Lakeview\Sdk\Data\PaginatedCollection;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\ApiTokens\CreateApiTokenRequest;
use Lakeview\Sdk\Requests\ApiTokens\DeleteApiTokenRequest;
use Lakeview\Sdk\Requests\ApiTokens\ListApiTokensRequest;
use Saloon\Http\BaseResource;

class ApiTokensResource extends BaseResource
{
    use SendsTypedRequests;

    /**
     * Always a single complete page: the server does not paginate. Listed tokens never carry the plaintext.
     *
     * @return PaginatedCollection<ApiTokenData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function list(): PaginatedCollection
    {
        return $this->sendForCollection(new ListApiTokensRequest, ApiTokenData::class);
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
        return $this->sendFor(new CreateApiTokenRequest($payload), ApiTokenData::class);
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
