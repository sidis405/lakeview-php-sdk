<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\AccountEmbedOriginsData;
use Lakeview\Sdk\Data\AccountOverageBudgetData;
use Lakeview\Sdk\Data\StorageStatsData;
use Lakeview\Sdk\Data\UsageStatsData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\Account\GetAccountEmbedOriginsRequest;
use Lakeview\Sdk\Requests\Account\GetAccountOverageBudgetRequest;
use Lakeview\Sdk\Requests\Account\GetAccountStorageRequest;
use Lakeview\Sdk\Requests\Account\GetAccountUsageRequest;
use Lakeview\Sdk\Requests\Account\UpdateAccountOverageBudgetRequest;
use Saloon\Http\BaseResource;

class AccountResource extends BaseResource
{
    use SendsTypedRequests;

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function storage(): StorageStatsData
    {
        return $this->sendFor(new GetAccountStorageRequest, StorageStatsData::class);
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function usage(): UsageStatsData
    {
        return $this->sendFor(new GetAccountUsageRequest, UsageStatsData::class);
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function overageBudget(): AccountOverageBudgetData
    {
        return $this->sendFor(new GetAccountOverageBudgetRequest, AccountOverageBudgetData::class);
    }

    /**
     * The budget is in dollars; `null` removes it.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function updateOverageBudget(?float $budgetDollars): AccountOverageBudgetData
    {
        return $this->sendFor(
            new UpdateAccountOverageBudgetRequest(['budget_dollars' => $budgetDollars]),
            AccountOverageBudgetData::class,
        );
    }

    /**
     * The account-wide origins allowed to embed your Videos, newest first. A Video
     * with its own origin list uses that list instead.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function embedOrigins(): AccountEmbedOriginsData
    {
        return $this->sendFor(new GetAccountEmbedOriginsRequest, AccountEmbedOriginsData::class);
    }
}
