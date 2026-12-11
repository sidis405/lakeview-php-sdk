<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\TestAccountData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Lakeview\Sdk\Requests\TestAccounts\CreateTestAccountRequest;
use Saloon\Http\BaseResource;

class TestAccountsResource extends BaseResource
{
    use SendsTypedRequests;

    /**
     * A 12-hour test account, made without a token. Its Videos carry a TEST mark and play only
     * in embeds on localhost, and a person keeps it as a Free Team from the claim link.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response: a 429 once a visitor's
     *                                  or the day's cap is reached, a 503 while test accounts are switched off.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function create(): TestAccountData
    {
        return $this->sendFor(new CreateTestAccountRequest);
    }
}
