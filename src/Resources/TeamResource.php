<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\StorageStatsData;
use Lakeview\Sdk\Data\TeamEmbedOriginsData;
use Lakeview\Sdk\Data\TeamOverageBudgetData;
use Lakeview\Sdk\Data\UsageStatsData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\Team\AddTeamEmbedOriginRequest;
use Lakeview\Sdk\Requests\Team\GetTeamEmbedOriginsRequest;
use Lakeview\Sdk\Requests\Team\GetTeamOverageBudgetRequest;
use Lakeview\Sdk\Requests\Team\GetTeamStorageRequest;
use Lakeview\Sdk\Requests\Team\GetTeamUsageRequest;
use Lakeview\Sdk\Requests\Team\RemoveTeamEmbedOriginRequest;
use Lakeview\Sdk\Requests\Team\UpdateTeamOverageBudgetRequest;
use Saloon\Http\BaseResource;

class TeamResource extends BaseResource
{
    use SendsTypedRequests;

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function storage(): StorageStatsData
    {
        return $this->sendFor(new GetTeamStorageRequest);
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function usage(): UsageStatsData
    {
        return $this->sendFor(new GetTeamUsageRequest);
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function overageBudget(): TeamOverageBudgetData
    {
        return $this->sendFor(new GetTeamOverageBudgetRequest);
    }

    /**
     * The budget is in dollars; `null` removes it.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function updateOverageBudget(?float $budgetDollars): TeamOverageBudgetData
    {
        return $this->sendFor(
            new UpdateTeamOverageBudgetRequest(['budget_dollars' => $budgetDollars]));
    }

    /**
     * The team-wide origins allowed to embed your Videos, newest first. A Video
     * with its own origin list uses that list instead.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function embedOrigins(): TeamEmbedOriginsData
    {
        return $this->sendFor(new GetTeamEmbedOriginsRequest);
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function addEmbedOrigin(string $origin): TeamEmbedOriginsData
    {
        return $this->sendFor(new AddTeamEmbedOriginRequest($origin));
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function removeEmbedOrigin(string $origin): TeamEmbedOriginsData
    {
        return $this->sendFor(new RemoveTeamEmbedOriginRequest($origin));
    }
}
