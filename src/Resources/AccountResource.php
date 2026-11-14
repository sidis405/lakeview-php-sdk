<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Data\StorageStatsData;
use Lakeview\Sdk\Data\UsageStatsData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\Account\GetAccountStorageRequest;
use Lakeview\Sdk\Requests\Account\GetAccountUsageRequest;
use Saloon\Http\BaseResource;

/**
 * The Account resource grouping.
 *
 * Reached via `Lakeview::account()`. Surfaces the read-only account telemetry:
 * the storage sync status and the billed-capacity usage meters.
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
}
