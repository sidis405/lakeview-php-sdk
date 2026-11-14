<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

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
    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function storage(): StorageStatsData
    {
        /** @var StorageStatsData */
        return $this->connector->send(new GetAccountStorageRequest)->throw()->dto();
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function usage(): UsageStatsData
    {
        /** @var UsageStatsData */
        return $this->connector->send(new GetAccountUsageRequest)->throw()->dto();
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function overageBudget(): AccountOverageBudgetData
    {
        /** @var AccountOverageBudgetData */
        return $this->connector->send(new GetAccountOverageBudgetRequest)->throw()->dto();
    }

    /**
     * Budget is in dollars; `null` clears it.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function updateOverageBudget(?float $budgetDollars): AccountOverageBudgetData
    {
        /** @var AccountOverageBudgetData */
        return $this->connector
            ->send(new UpdateAccountOverageBudgetRequest(['budget_dollars' => $budgetDollars]))
            ->throw()->dto();
    }

    /**
     * Newest first. A video with its own origin list uses that list instead.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function embedOrigins(): AccountEmbedOriginsData
    {
        /** @var AccountEmbedOriginsData */
        return $this->connector->send(new GetAccountEmbedOriginsRequest)->throw()->dto();
    }
}
