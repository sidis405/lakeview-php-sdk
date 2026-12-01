<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\ApiTokenData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Lakeview\Sdk\Requests\ApiTokens\DeleteApiTokenRequest;
use Lakeview\Sdk\Requests\ApiTokens\ListApiTokensRequest;
use Saloon\Http\BaseResource;

class ApiTokensResource extends BaseResource
{
    use SendsTypedRequests;

    /**
     * Returns every token in one response; this endpoint has no pages. Tokens are made
     * in the dashboard, so no response includes the token text itself.
     *
     * @return list<ApiTokenData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function list(): array
    {
        return $this->sendFor(new ListApiTokensRequest);
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response,
     *                                  including a 404 for another Team's token id.
     */
    public function revoke(string $tokenId): void
    {
        $this->sendForNoContent(new DeleteApiTokenRequest($tokenId));
    }
}
