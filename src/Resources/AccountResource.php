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

/**
 * The Account resource grouping.
 *
 * Reached via `Lakeview::account()`. Surfaces the account telemetry (the storage
 * sync status and the billed-capacity usage meters), the self-set overage budget and
 * the embed-origin allowlist.
 */
class AccountResource extends BaseResource
{
    /**
     * Fetch the account storage sync status.
     *
     * Returns a flat {@see StorageStatsData} exposing the denormalized level, the
     * authoritative ledger sum, their drift, and whether they agree.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function storage(): StorageStatsData
    {
        /** @var StorageStatsData */
        return $this->connector->send(new GetAccountStorageRequest)->throw()->dto();
    }

    /**
     * Fetch the account usage meters.
     *
     * Returns a flat {@see UsageStatsData} exposing the billed-capacity meter
     * lines with their plan caps and the declared entitlement flags.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function usage(): UsageStatsData
    {
        /** @var UsageStatsData */
        return $this->connector->send(new GetAccountUsageRequest)->throw()->dto();
    }

    /**
     * Fetch the self-set monthly overage budget and the projected overage against it.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function overageBudget(): AccountOverageBudgetData
    {
        /** @var AccountOverageBudgetData */
        return $this->connector->send(new GetAccountOverageBudgetRequest)->throw()->dto();
    }

    /**
     * Set the monthly overage budget in dollars, or clear it with `null`.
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
     * Fetch the account-wide origins allowed to embed the account's videos, newest first.
     *
     * A video with its own origin list uses that list instead.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function embedOrigins(): AccountEmbedOriginsData
    {
        /** @var AccountEmbedOriginsData */
        return $this->connector->send(new GetAccountEmbedOriginsRequest)->throw()->dto();
    }
}
